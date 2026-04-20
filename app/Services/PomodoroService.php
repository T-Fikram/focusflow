<?php

namespace App\Services;

use App\Models\PomodoroSession;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PomodoroService
{
    /**
     * Mulai sesi pomodoro baru untuk user.
     * Hanya boleh 1 sesi aktif per user.
     */
    public function startSession(User $user, ?Task $task = null, string $type = 'focus'): PomodoroSession
    {
        return DB::transaction(function () use ($user, $task, $type) {
            // Hentikan sesi aktif yang ada (tandai interrupted)
            $this->interruptActiveSession($user);

            // Hitung nomor sesi hari ini
            $sessionNumber = $this->getTodaySessionCount($user) + 1;

            // Tentukan durasi berdasarkan tipe
            $duration = $this->getDurationForType($type, $sessionNumber);

            $now = Carbon::now();
            $endsAt = $now->copy()->addMinutes($duration);

            $session = PomodoroSession::create([
                'user_id'              => $user->id,
                'task_id'              => $task?->id,
                'type'                 => $type,
                'focus_duration'       => 25,
                'short_break_duration' => 5,
                'long_break_duration'  => 15,
                'status'               => 'active',
                'started_at'           => $now,
                'ends_at'              => $endsAt,
                'session_number'       => $sessionNumber,
            ]);

            // Update status task ke in_progress
            if ($task && $type === 'focus') {
                $task->update(['status' => 'in_progress']);
            }

            return $session;
        });
    }

    /**
     * Selesaikan sesi aktif.
     */
    public function completeSession(User $user): ?PomodoroSession
    {
        return DB::transaction(function () use ($user) {
            $session = $user->activeSession();

            if (!$session) return null;

            $session->update([
                'status'       => 'completed',
                'completed_at' => Carbon::now(),
            ]);

            // Jika sesi fokus selesai, update task
            if ($session->type === 'focus' && $session->task) {
                $task = $session->task;
                $task->increment('completed_sessions');

                // Cek apakah task sudah mencapai target
                if ($task->fresh()->completed_sessions >= $task->estimated_sessions) {
                    $task->update([
                        'status'       => 'completed',
                        'completed_at' => Carbon::now(),
                    ]);
                }
            }

            return $session->fresh();
        });
    }

    /**
     * Interrupt/pause sesi aktif - dianggap gagal, tidak disimpan sebagai completed.
     */
    public function interruptActiveSession(User $user): void
    {
        $session = $user->activeSession();

        if ($session) {
            $session->update([
                'status'       => 'interrupted',
                'completed_at' => Carbon::now(),
            ]);
        }
    }

    /**
     * Cek apakah sesi aktif sudah expired dan proses otomatis.
     */
    public function checkAndProcessExpiredSession(User $user): ?array
    {
        $session = $user->activeSession();

        if (!$session) return null;

        if ($session->is_expired) {
            $completed = $this->completeSession($user);

            // Tentukan tipe sesi berikutnya
            $nextType = $this->getNextSessionType($session);

            return [
                'completed_session' => $completed,
                'next_type'         => $nextType,
                'auto_started'      => false,
            ];
        }

        return null;
    }

    /**
     * Ambil data sesi aktif dengan sisa waktu real-time.
     */
    public function getActiveSessionData(User $user): ?array
    {
        $session = $user->activeSession();

        if (!$session) return null;

        return [
            'id'               => $session->id,
            'type'             => $session->type,
            'task_id'          => $session->task_id,
            'task_title'       => $session->task?->title,
            'status'           => $session->status,
            'started_at'       => $session->started_at->toIso8601String(),
            'ends_at'          => $session->ends_at->toIso8601String(),
            'remaining_seconds'=> $session->remaining_seconds,
            'is_expired'       => $session->is_expired,
            'session_number'   => $session->session_number,
            'duration_minutes' => $session->duration_minutes,
        ];
    }

    /**
     * Statistik harian user.
     */
    public function getDailyStats(User $user): array
    {
        $today = Carbon::today();

        $sessions = PomodoroSession::where('user_id', $user->id)
            ->where('type', 'focus')
            ->where('status', 'completed')
            ->whereDate('completed_at', $today)
            ->get();

        $totalFocusMinutes = $sessions->sum('focus_duration');

        // Hitung streak
        $streak = $this->calculateStreak($user);

        return [
            'sessions_today'      => $sessions->count(),
            'focus_minutes_today' => $totalFocusMinutes,
            'focus_hours_today'   => round($totalFocusMinutes / 60, 1),
            'streak_days'         => $streak,
        ];
    }

    /**
     * Hitung streak harian (berapa hari berturut-turut punya sesi fokus).
     */
    private function calculateStreak(User $user): int
    {
        $streak = 0;
        $date = Carbon::today();

        while (true) {
            $count = PomodoroSession::where('user_id', $user->id)
                ->where('type', 'focus')
                ->where('status', 'completed')
                ->whereDate('completed_at', $date)
                ->count();

            if ($count === 0) break;

            $streak++;
            $date->subDay();
        }

        return $streak;
    }

    /**
     * Jumlah sesi fokus completed hari ini.
     */
    private function getTodaySessionCount(User $user): int
    {
        return PomodoroSession::where('user_id', $user->id)
            ->where('type', 'focus')
            ->whereDate('created_at', Carbon::today())
            ->count();
    }

    /**
     * Tentukan durasi berdasarkan tipe sesi.
     */
    private function getDurationForType(string $type, int $sessionNumber): int
    {
        return match ($type) {
            'focus'       => 25,
            'short_break' => 5,
            'long_break'  => 15,
            default       => 25,
        };
    }

    /**
     * Tentukan tipe sesi berikutnya berdasarkan sesi yang baru selesai.
     */
    public function getNextSessionType(PomodoroSession $completedSession): string
    {
        if ($completedSession->type !== 'focus') {
            return 'focus';
        }

        // Setiap 4 sesi fokus = long break
        $focusCount = PomodoroSession::where('user_id', $completedSession->user_id)
            ->where('type', 'focus')
            ->where('status', 'completed')
            ->whereDate('completed_at', Carbon::today())
            ->count();

        if ($focusCount % 4 === 0) {
            return 'long_break';
        }

        return 'short_break';
    }
}
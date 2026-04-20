<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Services\PomodoroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PomodoroController extends Controller
{
    public function __construct(private PomodoroService $pomodoroService) {}

    /**
     * GET /api/pomodoro/status
     * Sinkronisasi status timer saat reload/kembali ke halaman
     */
    public function status(): JsonResponse
    {
        $user = Auth::user();

        // Auto-complete jika sudah expired
        $expired = $this->pomodoroService->checkAndProcessExpiredSession($user);

        $activeSession = $this->pomodoroService->getActiveSessionData($user);
        $dailyStats    = $this->pomodoroService->getDailyStats($user);

        return response()->json([
            'active_session' => $activeSession,
            'daily_stats'    => $dailyStats,
            'just_completed' => $expired,
            'server_time'    => now()->toIso8601String(),
        ]);
    }

    /**
     * POST /api/pomodoro/start
     * Mulai sesi baru
     */
    public function start(Request $request): JsonResponse
    {
        $request->validate([
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'type'    => ['required', 'in:focus,short_break,long_break'],
        ]);

        $user = Auth::user();
        $task = null;

        if ($request->task_id) {
            $task = Task::where('id', $request->task_id)
                        ->where('user_id', $user->id)
                        ->firstOrFail();
        }

        $session = $this->pomodoroService->startSession($user, $task, $request->type);

        return response()->json([
            'success' => true,
            'session' => [
                'id'               => $session->id,
                'type'             => $session->type,
                'task_id'          => $session->task_id,
                'task_title'       => $session->task?->title,
                'started_at'       => $session->started_at->toIso8601String(),
                'ends_at'          => $session->ends_at->toIso8601String(),
                'remaining_seconds'=> $session->remaining_seconds,
                'duration_minutes' => $session->duration_minutes,
                'session_number'   => $session->session_number,
            ],
        ]);
    }

    /**
     * POST /api/pomodoro/complete
     * Tandai sesi aktif sebagai selesai
     */
    public function complete(): JsonResponse
    {
        $user    = Auth::user();
        $session = $this->pomodoroService->completeSession($user);

        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Tidak ada sesi aktif.'], 404);
        }

        $nextType   = $this->pomodoroService->getNextSessionType($session);
        $dailyStats = $this->pomodoroService->getDailyStats($user);

        return response()->json([
            'success'         => true,
            'completed'       => $session,
            'next_type'       => $nextType,
            'daily_stats'     => $dailyStats,
        ]);
    }

    /**
     * POST /api/pomodoro/interrupt
     * Hentikan/pause sesi — sesi dianggap gagal
     */
    public function interrupt(): JsonResponse
    {
        $user = Auth::user();
        $this->pomodoroService->interruptActiveSession($user);

        return response()->json([
            'success' => true,
            'message' => 'Sesi dihentikan.',
        ]);
    }

    /**
     * GET /api/pomodoro/history
     * Riwayat sesi untuk statistik
     */
    public function history(Request $request): JsonResponse
    {
        $user    = Auth::user();
        $perPage = $request->get('per_page', 20);

        $sessions = $user->pomodoroSessions()
            ->with('task:id,title')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json($sessions);
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PomodoroSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'task_id',
        'type',
        'focus_duration',
        'short_break_duration',
        'long_break_duration',
        'status',
        'started_at',
        'ends_at',
        'completed_at',
        'session_number',
    ];

    protected $casts = [
        'started_at'   => 'datetime',
        'ends_at'      => 'datetime',
        'completed_at' => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * Sisa waktu dalam detik berdasarkan timestamp
     */
    public function getRemainingSecondsAttribute(): int
    {
        if ($this->status !== 'active') return 0;
        $remaining = $this->ends_at->diffInSeconds(now(), false);
        return max(0, -$remaining); // negatif = masih ada waktu
    }

    /**
     * Apakah timer sudah expired (lewat waktu)
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->ends_at->isPast();
    }

    /**
     * Durasi sesi ini dalam menit
     */
    public function getDurationMinutesAttribute(): int
    {
        return match ($this->type) {
            'focus'       => $this->focus_duration,
            'short_break' => $this->short_break_duration,
            'long_break'  => $this->long_break_duration,
            default       => 25,
        };
    }
}
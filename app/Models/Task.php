<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'category',
        'priority',
        'deadline',
        'estimated_sessions',
        'completed_sessions',
        'status',
        'completed_at',
        'sort_order',
    ];

    protected $casts = [
        'deadline'        => 'date',
        'completed_at'    => 'datetime',
        'estimated_sessions' => 'integer',
        'completed_sessions' => 'integer',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pomodoroSessions(): HasMany
    {
        return $this->hasMany(PomodoroSession::class);
    }

    public function completedPomodoros(): HasMany
    {
        return $this->pomodoroSessions()
            ->where('type', 'focus')
            ->where('status', 'completed');
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    public function getProgressPercentageAttribute(): int
    {
        if ($this->estimated_sessions === 0) return 0;
        return min(100, (int) round(($this->completed_sessions / $this->estimated_sessions) * 100));
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->deadline
            && $this->deadline->isPast()
            && $this->status !== 'completed';
    }

    public function getPriorityColorAttribute(): string
    {
        return match ($this->priority) {
            'high'   => '#ef4444',
            'medium' => '#f59e0b',
            'low'    => '#10b981',
            default  => '#6b7280',
        };
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
}
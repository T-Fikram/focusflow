<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TaskService
{
    public function getUserTasks(User $user, array $filters = []): Collection
    {
        return Task::forUser($user->id)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category', $v))
            ->when($filters['priority'] ?? null, fn ($q, $v) => $q->where('priority', $v))
            ->orderByRaw("
                CASE priority
                    WHEN 'high' THEN 1
                    WHEN 'medium' THEN 2
                    WHEN 'low' THEN 3
                    ELSE 4
                END
            ")
            ->orderBy('sort_order')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function createTask(User $user, array $data): Task
    {
        return Task::create([
            'user_id'            => $user->id,
            'title'              => $data['title'],
            'description'        => $data['description'] ?? null,
            'category'           => $data['category'] ?? 'general',
            'priority'           => $data['priority'] ?? 'medium',
            'deadline'           => $data['deadline'] ?? null,
            'estimated_sessions' => $data['estimated_sessions'] ?? 4,
            'status'             => 'pending',
            'sort_order'         => Task::where('user_id', $user->id)->max('sort_order') + 1,
        ]);
    }

    public function updateTask(Task $task, array $data): Task
    {
        $task->update($data);

        return $task->fresh();
    }

    public function deleteTask(Task $task): bool
    {
        return $task->delete();
    }

    public function getTaskStats(User $user): array
    {
        $tasks = Task::forUser($user->id)->get();

        return [
            'total'       => $tasks->count(),
            'pending'     => $tasks->where('status', 'pending')->count(),
            'in_progress' => $tasks->where('status', 'in_progress')->count(),
            'completed'   => $tasks->where('status', 'completed')->count(),
            'overdue'     => $tasks->filter(fn ($t) => $t->is_overdue)->count(),
        ];
    }
}
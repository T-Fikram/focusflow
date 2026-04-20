<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    public function __construct(private TaskService $taskService) {}

    /**
     * Tampilkan form buat task (modal via AJAX atau halaman penuh)
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'title'               => ['required', 'string', 'max:255'],
            'description'         => ['nullable', 'string'],
            'category'            => ['required', 'string', 'max:50'],
            'priority'            => ['required', 'in:low,medium,high'],
            'deadline'            => ['nullable', 'date', 'after_or_equal:today'],
            'estimated_sessions'  => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $task = $this->taskService->createTask(Auth::user(), $data);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'task'    => $task->load('pomodoroSessions'),
                'message' => 'Task berhasil dibuat.',
            ]);
        }

        return back()->with('success', 'Task berhasil dibuat.');
    }

    /**
     * Update task
     */
    public function update(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'title'              => ['sometimes', 'string', 'max:255'],
            'description'        => ['nullable', 'string'],
            'category'           => ['sometimes', 'string', 'max:50'],
            'priority'           => ['sometimes', 'in:low,medium,high'],
            'deadline'           => ['nullable', 'date'],
            'estimated_sessions' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'status'             => ['sometimes', 'in:pending,in_progress,completed'],
        ]);

        $task = $this->taskService->updateTask($task, $data);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'task'    => $task,
                'message' => 'Task berhasil diperbarui.',
            ]);
        }

        return back()->with('success', 'Task berhasil diperbarui.');
    }

    /**
     * Hapus task
     */
    public function destroy(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $task);

        $this->taskService->deleteTask($task);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Task berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Task berhasil dihapus.');
    }

    /**
     * Ambil detail task beserta riwayat sesi
     */
    public function show(Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        return response()->json([
            'task'     => $task->load(['pomodoroSessions' => function ($q) {
                $q->orderBy('created_at', 'desc')->limit(20);
            }]),
            'progress' => $task->progress_percentage,
        ]);
    }
}
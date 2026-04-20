<?php

namespace App\Http\Controllers;

use App\Services\PomodoroService;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(
        private PomodoroService $pomodoroService,
        private TaskService $taskService,
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();

        // Task dengan filter opsional
        $filters = $request->only(['status', 'category', 'priority']);
        $tasks   = $this->taskService->getUserTasks($user, $filters);

        // Statistik
        $dailyStats = $this->pomodoroService->getDailyStats($user);
        $taskStats  = $this->taskService->getTaskStats($user);

        // Sesi aktif
        $activeSession = $this->pomodoroService->getActiveSessionData($user);

        // Kategori unik user untuk filter
        $categories = $user->tasks()->distinct()->pluck('category')->sort()->values();

        return view('dashboard', compact(
            'tasks',
            'dailyStats',
            'taskStats',
            'activeSession',
            'categories',
            'filters'
        ));
    }
}
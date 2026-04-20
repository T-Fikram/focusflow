<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\PomodoroController;
use Illuminate\Support\Facades\Route;

// ─── Guest Routes ─────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/',        [AuthController::class, 'showLogin'])->name('home');
    Route::get('/login',   [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',  [AuthController::class, 'login']);
    Route::get('/register',[AuthController::class, 'showRegister'])->name('register');
    Route::post('/register',[AuthController::class, 'register']);
});

// ─── Authenticated Routes ─────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Task CRUD
    Route::post('/tasks',          [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}',    [TaskController::class, 'show'])->name('tasks.show');
    Route::put('/tasks/{task}',    [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Pomodoro API (JSON)
    Route::prefix('api/pomodoro')->name('pomodoro.')->group(function () {
        Route::get('/status',       [PomodoroController::class, 'status'])->name('status');
        Route::post('/start',       [PomodoroController::class, 'start'])->name('start');
        Route::post('/complete',    [PomodoroController::class, 'complete'])->name('complete');
        Route::post('/interrupt',   [PomodoroController::class, 'interrupt'])->name('interrupt');
        Route::get('/history',      [PomodoroController::class, 'history'])->name('history');
    });
});
<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Task;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo user
        $user = User::create([
            'name'     => 'Demo User',
            'email'    => 'demo@focusflow.app',
            'password' => Hash::make('password123'),
        ]);

        // Sample tasks
        $tasks = [
            ['title' => 'Baca Buku Clean Code', 'category' => 'belajar', 'priority' => 'high', 'estimated_sessions' => 6],
            ['title' => 'Kerjakan Laporan Q4', 'category' => 'kerja', 'priority' => 'high', 'estimated_sessions' => 4, 'deadline' => now()->addDays(3)->format('Y-m-d')],
            ['title' => 'Review Pull Request Tim', 'category' => 'kerja', 'priority' => 'medium', 'estimated_sessions' => 2],
            ['title' => 'Latihan Algoritma LeetCode', 'category' => 'belajar', 'priority' => 'medium', 'estimated_sessions' => 3],
            ['title' => 'Setup Homelab Kubernetes', 'category' => 'proyek', 'priority' => 'low', 'estimated_sessions' => 8],
        ];

        foreach ($tasks as $taskData) {
            Task::create(array_merge($taskData, ['user_id' => $user->id]));
        }
    }
}
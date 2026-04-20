<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pomodoro_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('task_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('type', ['focus', 'short_break', 'long_break'])->default('focus');
            $table->unsignedSmallInteger('focus_duration')->default(25);       // dalam menit
            $table->unsignedSmallInteger('short_break_duration')->default(5);  // dalam menit
            $table->unsignedSmallInteger('long_break_duration')->default(15);  // dalam menit
            $table->enum('status', ['active', 'completed', 'interrupted'])->default('active');
            $table->timestamp('started_at');
            $table->timestamp('ends_at');           // kapan timer seharusnya berakhir
            $table->timestamp('completed_at')->nullable();
            $table->unsignedTinyInteger('session_number')->default(1);         // sesi ke-berapa dalam siklus
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->index('task_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pomodoro_sessions');
    }
};
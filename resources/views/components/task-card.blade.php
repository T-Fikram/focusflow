@php
    $priorityColors = ['high' => '#ef4444', 'medium' => '#f59e0b', 'low' => '#10b981'];
    $priorityColor = $priorityColors[$task->priority] ?? '#6b7280';
    $isOverdue = $task->is_overdue;
    $classes = 'task-card';
    if ($task->status === 'in_progress') $classes .= ' active-task';
    if ($task->status === 'completed')   $classes .= ' completed-task';
    if ($isOverdue)                      $classes .= ' overdue-task';
@endphp

<div
    class="{{ $classes }}"
    id="task-{{ $task->id }}"
    data-task-id="{{ $task->id }}"
    onclick="taskModal.openEdit({{ $task->id }})"
    style="animation-delay: {{ $loop->index * 0.05 }}s"
>
    <div class="task-card-top">
        <div class="task-priority-dot" style="background:{{ $priorityColor }};"></div>

        <div class="task-title-wrap">
            <div class="task-title">{{ $task->title }}</div>
            <span class="task-category-tag">{{ $task->category }}</span>
        </div>

        <div class="task-actions" onclick="event.stopPropagation()">
            {{-- Start Pomodoro --}}
            @if($task->status !== 'completed')
            <button
                class="btn btn-ghost btn-icon"
                title="Mulai Pomodoro untuk task ini"
                onclick="timerApp.startForTask({{ $task->id }}, '{{ addslashes($task->title) }}')"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg>
            </button>
            @endif
            {{-- Delete --}}
            <button
                class="btn btn-ghost btn-icon"
                title="Hapus task"
                onclick="deleteModal.open({{ $task->id }}, '{{ addslashes($task->title) }}')"
                style="color:var(--red);"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            </button>
        </div>
    </div>

    @if($task->description)
        <p class="task-desc">{{ $task->description }}</p>
    @endif

    {{-- Progress bar --}}
    <div class="task-progress-bar">
        <div class="task-progress-fill" style="width:{{ $task->progress_percentage }}%"></div>
    </div>

    <div class="task-meta">
        {{-- Status badge --}}
        <span class="badge badge-{{ $task->status }}">
            @switch($task->status)
                @case('pending')     ⏳ Pending @break
                @case('in_progress') 🔄 Dikerjakan @break
                @case('completed')   ✅ Selesai @break
            @endswitch
        </span>

        {{-- Sesi progress --}}
        <span class="task-meta-item">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>
            {{ $task->completed_sessions }}/{{ $task->estimated_sessions }} sesi
        </span>

        {{-- Deadline --}}
        @if($task->deadline)
            <span class="task-meta-item" style="{{ $isOverdue ? 'color:var(--red);font-weight:600;' : '' }}">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                {{ $task->deadline->format('d M') }}
                @if($isOverdue) (Terlambat) @endif
            </span>
        @endif
    </div>
</div>
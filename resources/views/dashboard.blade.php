@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
{{-- ─── Page Header ────────────────────────────────────────────────────────── --}}
<div class="page-header">
    <h1 class="page-title">
        @php
            $hour = now()->hour;
            $greeting = $hour < 12 ? 'Selamat Pagi' : ($hour < 17 ? 'Selamat Siang' : 'Selamat Malam');
        @endphp
        {{ $greeting }}, {{ explode(' ', auth()->user()->name)[0] }} 👋
    </h1>
    <p class="page-subtitle">{{ now()->translatedFormat('l, d F Y') }} · Tetap fokus, satu sesi dalam satu waktu.</p>
</div>

{{-- ─── Stats Grid ─────────────────────────────────────────────────────────── --}}
<div class="stats-grid">
    <div class="stat-card mint">
        <div class="stat-icon">🍅</div>
        <div class="stat-value" id="statSessions">{{ $dailyStats['sessions_today'] }}</div>
        <div class="stat-label">Sesi Hari Ini</div>
    </div>
    <div class="stat-card amber">
        <div class="stat-icon">⏱️</div>
        <div class="stat-value" id="statFocus">{{ $dailyStats['focus_minutes_today'] }}<span style="font-size:1rem;font-weight:400">m</span></div>
        <div class="stat-label">Menit Fokus</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon">🔥</div>
        <div class="stat-value" id="statStreak">{{ $dailyStats['streak_days'] }}</div>
        <div class="stat-label">Hari Streak</div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon">✅</div>
        <div class="stat-value">{{ $taskStats['completed'] }}<span style="font-size:1rem;font-weight:400">/{{ $taskStats['total'] }}</span></div>
        <div class="stat-label">Task Selesai</div>
    </div>
</div>

{{-- ─── Pomodoro Timer Widget ──────────────────────────────────────────────── --}}
<div class="timer-widget" id="timerWidget">
    <div class="timer-header">
        <div class="timer-title-group">
            <div class="timer-mode-label">Timer Aktif</div>
            <div class="timer-mode-name" id="timerModeName">Siap untuk fokus?</div>
        </div>
        <div class="timer-session-badge" id="timerSessionBadge">Sesi #1</div>
    </div>

    <div class="timer-body">
        {{-- Ring Progress --}}
        <div class="timer-ring-wrapper">
            <svg class="timer-ring-svg" width="120" height="120" viewBox="0 0 120 120">
                <circle class="timer-ring-bg" cx="60" cy="60" r="52" stroke-width="6"/>
                <circle class="timer-ring-progress" id="timerRingProgress"
                    cx="60" cy="60" r="52"
                    stroke-width="6"
                    stroke-dasharray="326.73"
                    stroke-dashoffset="0"
                />
            </svg>
            <div class="timer-display">
                <div class="timer-time" id="timerDisplay">25:00</div>
            </div>
        </div>

        {{-- Controls --}}
        <div class="timer-info">
            <div class="timer-task-name" id="timerTaskLabel" style="display:none;">Task aktif:</div>
            <div class="timer-task-title" id="timerTaskTitle" style="display:none;"></div>

            <div class="timer-controls" id="timerControls">
                {{-- No active session --}}
                <div id="noSessionControls">
                    <select class="timer-select-task" id="timerTaskSelect">
                        <option value="">— Pilih task (opsional) —</option>
                        @foreach($tasks->whereNotIn('status', ['completed']) as $task)
                            <option value="{{ $task->id }}">{{ Str::limit($task->title, 35) }}</option>
                        @endforeach
                    </select>
                    <button class="timer-btn timer-btn-start" id="btnStartFocus" onclick="timerApp.start('focus')">
                        ▶ Mulai Fokus
                    </button>
                </div>

                {{-- Active session controls --}}
                <div id="activeSessionControls" style="display:none;">
                    <button class="timer-btn timer-btn-stop" onclick="timerApp.interrupt()">
                        ⏹ Hentikan
                    </button>
                    <span style="font-size:0.78rem;color:rgba(255,255,255,0.4);margin-left:4px;">
                        Pause = sesi gagal & reset
                    </span>
                </div>

                {{-- Break controls --}}
                <div id="breakControls" style="display:none;">
                    <button class="timer-btn" style="background:rgba(91,143,249,0.2);color:#8bb4ff;border:1px solid rgba(91,143,249,0.3);" onclick="timerApp.start('short_break')">
                        ☕ Istirahat 5m
                    </button>
                    <button class="timer-btn" style="background:rgba(167,139,250,0.2);color:#c4b5fd;border:1px solid rgba(167,139,250,0.3);" onclick="timerApp.start('long_break')">
                        🛋 Istirahat 15m
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ─── Task Section ───────────────────────────────────────────────────────── --}}
<div class="section-header">
    <h2 class="section-title">
        Task
        @if($tasks->count() > 0)
            <span style="font-size:0.85rem;font-weight:400;color:var(--ink-muted);font-family:'DM Sans',sans-serif;">{{ $tasks->count() }} item</span>
        @endif
    </h2>
    <div class="section-actions">
        {{-- Filter chips --}}
        <div class="task-filters">
            <a href="{{ route('dashboard') }}" class="filter-chip {{ empty($filters['status']) ? 'active' : '' }}">Semua</a>
            <a href="{{ route('dashboard', ['status' => 'pending']) }}" class="filter-chip {{ ($filters['status'] ?? '') === 'pending' ? 'active' : '' }}">Pending</a>
            <a href="{{ route('dashboard', ['status' => 'in_progress']) }}" class="filter-chip {{ ($filters['status'] ?? '') === 'in_progress' ? 'active' : '' }}">Dikerjakan</a>
            <a href="{{ route('dashboard', ['status' => 'completed']) }}" class="filter-chip {{ ($filters['status'] ?? '') === 'completed' ? 'active' : '' }}">Selesai</a>
        </div>
        <button class="btn btn-mint" onclick="taskModal.open()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Tambah Task
        </button>
    </div>
</div>

@if($tasks->isEmpty())
    <div class="empty-state">
        <div class="empty-icon">📋</div>
        <div class="empty-title">Belum ada task</div>
        <p class="empty-text">Buat task pertamamu dan mulai sesi pomodoro untuk meningkatkan fokus.</p>
        <button class="btn btn-mint" onclick="taskModal.open()">Buat Task Pertama</button>
    </div>
@else
    <div class="tasks-grid" id="tasksGrid">
        @foreach($tasks as $task)
            @include('components.task-card', ['task' => $task])
        @endforeach
    </div>
@endif

{{-- ═══════════════════════════════════════════════════════════════════════════
    MODALS
    ═══════════════════════════════════════════════════════════════════════════ --}}

{{-- ─── Create/Edit Task Modal ─────────────────────────────────────────────── --}}
<div class="modal-overlay" id="taskModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Tambah Task Baru</h3>
            <button class="modal-close" onclick="taskModal.close()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <form id="taskForm">
                @csrf
                <input type="hidden" id="taskId" name="task_id">
                <input type="hidden" id="taskMethod" name="_method" value="POST">

                <div class="form-group">
                    <label class="form-label">Judul Task *</label>
                    <input type="text" class="form-input" id="taskTitle" name="title" placeholder="Contoh: Baca buku Clean Code" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea class="form-textarea" id="taskDesc" name="description" placeholder="Detail tambahan (opsional)..."></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kategori *</label>
                        <select class="form-select" id="taskCategory" name="category" required>
                            <option value="general">General</option>
                            <option value="belajar">Belajar</option>
                            <option value="kerja">Kerja</option>
                            <option value="personal">Personal</option>
                            <option value="proyek">Proyek</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prioritas *</label>
                        <select class="form-select" id="taskPriority" name="priority" required>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="low">Low</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Deadline</label>
                        <input type="date" class="form-input" id="taskDeadline" name="deadline"
                            min="{{ date('Y-m-d') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Estimasi Sesi 🍅</label>
                        <input type="number" class="form-input" id="taskEstimated" name="estimated_sessions"
                            value="4" min="1" max="20" required>
                    </div>
                </div>

                <div class="form-group" id="statusGroup" style="display:none;">
                    <label class="form-label">Status</label>
                    <select class="form-select" id="taskStatus" name="status">
                        <option value="pending">Pending</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="taskModal.close()">Batal</button>
            <button class="btn btn-primary" id="taskSubmitBtn" onclick="taskModal.submit()">Simpan Task</button>
        </div>
    </div>
</div>

{{-- ─── Delete Confirm Modal ────────────────────────────────────────────────── --}}
<div class="modal-overlay" id="deleteModal">
    <div class="modal" style="max-width:380px;">
        <div class="modal-header">
            <h3 class="modal-title">Hapus Task?</h3>
            <button class="modal-close" onclick="deleteModal.close()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <p style="font-size:0.9rem;color:var(--ink-muted);">
                Task <strong id="deleteTaskTitle"></strong> akan dihapus permanen beserta semua riwayat sesi pomodoro-nya.
            </p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="deleteModal.close()">Batal</button>
            <button class="btn btn-danger" id="deleteConfirmBtn" onclick="deleteModal.confirm()">Hapus</button>
        </div>
    </div>
</div>

{{-- ─── Timer Notification Popup ────────────────────────────────────────────── --}}
<div class="timer-popup" id="timerPopup">
    <div class="timer-popup-icon" id="popupIcon">🎉</div>
    <div class="timer-popup-title" id="popupTitle">Sesi Selesai!</div>
    <div class="timer-popup-msg" id="popupMsg">Saatnya istirahat.</div>
    <div class="timer-popup-actions" id="popupActions"></div>
</div>

{{-- Pass data to JS --}}
<script>
    window.FOCUSFLOW = {
        activeSession: @json($activeSession),
        csrfToken: '{{ csrf_token() }}',
        routes: {
            status:    '{{ route('pomodoro.status') }}',
            start:     '{{ route('pomodoro.start') }}',
            complete:  '{{ route('pomodoro.complete') }}',
            interrupt: '{{ route('pomodoro.interrupt') }}',
        }
    };
</script>
@endsection

@push('scripts')
<script src="{{ asset('js/timer.js') }}"></script>
<script src="{{ asset('js/tasks.js') }}"></script>
@endpush
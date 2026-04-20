/**
 * FocusFlow — Pomodoro Timer Engine
 *
 * Berbasis timestamp server. Timer tetap akurat meski tab ditutup,
 * browser di-reload, atau user berpindah tab.
 *
 * Arsitektur:
 * - Semua state disimpan berdasarkan `ends_at` dari server
 * - Setiap detik, UI dihitung dari selisih `ends_at - Date.now()`
 * - BroadcastChannel memastikan hanya 1 tab yang aktif mengontrol timer
 * - Visibility API mendeteksi saat user kembali ke tab
 */

const timerApp = (() => {
    // ─── State ────────────────────────────────────────────────────────────────
    let state = {
        session:      null,   // data sesi dari server
        tickInterval: null,   // setInterval handle
        isLeader:     false,  // apakah tab ini yang aktif mengontrol
    };

    // ─── BroadcastChannel (multi-tab guard) ───────────────────────────────────
    const channel = typeof BroadcastChannel !== 'undefined'
        ? new BroadcastChannel('focusflow_timer')
        : null;

    // Storage key untuk koordinasi multi-tab
    const LEADER_KEY = 'ff_tab_leader';
    const TAB_ID     = Date.now() + '-' + Math.random();

    function claimLeadership() {
        try { localStorage.setItem(LEADER_KEY, TAB_ID); } catch(e) {}
        state.isLeader = true;
    }

    function checkLeadership() {
        try {
            return localStorage.getItem(LEADER_KEY) === TAB_ID;
        } catch(e) { return true; }
    }

    // Broadcast ke tab lain saat state berubah
    function broadcastState(type, data = {}) {
        channel?.postMessage({ type, data, tabId: TAB_ID });
    }

    // Dengarkan pesan dari tab lain
    if (channel) {
        channel.addEventListener('message', ({ data: msg }) => {
            if (msg.tabId === TAB_ID) return;
            if (msg.type === 'LEADER_CLAIM') {
                // Tab lain klaim leadership, kita mundur
                state.isLeader = false;
            } else if (msg.type === 'SESSION_UPDATE') {
                // Update UI dari tab lain tanpa mulai tick
                applySessionData(msg.data, false);
            } else if (msg.type === 'SESSION_CLEARED') {
                clearTimer();
            }
        });
    }

    // ─── Sound Engine ─────────────────────────────────────────────────────────
    let audioCtx = null;

    function getAudio() {
        if (!audioCtx) {
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }
        return audioCtx;
    }

    function playSound(type) {
        try {
            const ctx  = getAudio();
            const gain = ctx.createGain();
            gain.connect(ctx.destination);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);

            const configs = {
                focus_end: [
                    { freq: 523.25, start: 0,    dur: 0.15 },
                    { freq: 659.25, start: 0.18, dur: 0.15 },
                    { freq: 783.99, start: 0.36, dur: 0.3  },
                ],
                break_end: [
                    { freq: 783.99, start: 0,    dur: 0.15 },
                    { freq: 659.25, start: 0.18, dur: 0.15 },
                    { freq: 523.25, start: 0.36, dur: 0.3  },
                ],
                tick: [
                    { freq: 800, start: 0, dur: 0.05 },
                ],
            };

            (configs[type] || configs.tick).forEach(({ freq, start, dur }) => {
                const osc = ctx.createOscillator();
                osc.type = 'sine';
                osc.frequency.value = freq;
                osc.connect(gain);
                osc.start(ctx.currentTime + start);
                osc.stop(ctx.currentTime + start + dur);
            });
        } catch (e) {
            // AudioContext mungkin perlu user interaction
        }
    }

    // ─── UI References ────────────────────────────────────────────────────────
    const ui = {
        display:          () => document.getElementById('timerDisplay'),
        ringProgress:     () => document.getElementById('timerRingProgress'),
        modeName:         () => document.getElementById('timerModeName'),
        sessionBadge:     () => document.getElementById('timerSessionBadge'),
        noSessionCtrls:   () => document.getElementById('noSessionControls'),
        activeCtrls:      () => document.getElementById('activeSessionControls'),
        breakCtrls:       () => document.getElementById('breakControls'),
        taskLabel:        () => document.getElementById('timerTaskLabel'),
        taskTitle:        () => document.getElementById('timerTaskTitle'),
        widget:           () => document.getElementById('timerWidget'),
        popup:            () => document.getElementById('timerPopup'),
        popupIcon:        () => document.getElementById('popupIcon'),
        popupTitle:       () => document.getElementById('popupTitle'),
        popupMsg:         () => document.getElementById('popupMsg'),
        popupActions:     () => document.getElementById('popupActions'),
        statSessions:     () => document.getElementById('statSessions'),
        statFocus:        () => document.getElementById('statFocus'),
        statStreak:       () => document.getElementById('statStreak'),
        taskSelect:       () => document.getElementById('timerTaskSelect'),
    };

    // ─── Timer Math ───────────────────────────────────────────────────────────
    const CIRCUMFERENCE = 326.73; // 2π × r (r=52)

    function getRemainingSeconds(session) {
        const endsAt = new Date(session.ends_at).getTime();
        return Math.max(0, Math.floor((endsAt - Date.now()) / 1000));
    }

    function formatTime(seconds) {
        const m = Math.floor(seconds / 60).toString().padStart(2, '0');
        const s = (seconds % 60).toString().padStart(2, '0');
        return `${m}:${s}`;
    }

    function getDurationSeconds(session) {
        return session.duration_minutes * 60;
    }

    // ─── Apply session data to UI ─────────────────────────────────────────────
    function applySessionData(session, startTick = true) {
        state.session = session;

        if (!session) {
            showIdleUI();
            return;
        }

        // Mode labels
        const modeLabels = {
            focus:       '🍅 Sesi Fokus',
            short_break: '☕ Istirahat Singkat',
            long_break:  '🛋 Istirahat Panjang',
        };

        const modeColors = {
            focus:       'var(--mint)',
            short_break: '#5B8FF9',
            long_break:  '#A78BFA',
        };

        const el = ui;
        el.modeName().textContent = modeLabels[session.type] || 'Timer';
        el.sessionBadge().textContent = `Sesi #${session.session_number}`;
        el.ringProgress().style.stroke = modeColors[session.type];

        // Task info
        if (session.task_title) {
            el.taskLabel().style.display = 'block';
            el.taskTitle().style.display = 'block';
            el.taskTitle().textContent = session.task_title;
        } else {
            el.taskLabel().style.display = 'none';
            el.taskTitle().style.display = 'none';
        }

        // Controls: show active controls
        el.noSessionCtrls().style.display = 'none';
        el.activeCtrls().style.display = 'flex';
        el.breakCtrls().style.display = 'none';

        el.widget().classList.add('timer-active');

        if (startTick) startTickLoop();
    }

    function showIdleUI() {
        state.session = null;
        stopTickLoop();

        const el = ui;
        el.display().textContent = '25:00';
        el.modeName().textContent = 'Siap untuk fokus?';
        el.sessionBadge().textContent = 'Sesi #1';
        el.ringProgress().style.strokeDashoffset = '0';
        el.taskLabel().style.display = 'none';
        el.taskTitle().style.display = 'none';
        el.noSessionCtrls().style.display = 'flex';
        el.activeCtrls().style.display = 'none';
        el.breakCtrls().style.display = 'none';
        el.widget().classList.remove('timer-active');
    }

    // ─── Tick Loop ────────────────────────────────────────────────────────────
    function startTickLoop() {
        stopTickLoop();
        tick(); // immediate
        state.tickInterval = setInterval(tick, 1000);
    }

    function stopTickLoop() {
        if (state.tickInterval) {
            clearInterval(state.tickInterval);
            state.tickInterval = null;
        }
    }

    function tick() {
        if (!state.session) { stopTickLoop(); return; }

        const remaining = getRemainingSeconds(state.session);
        const total     = getDurationSeconds(state.session);

        // Update display
        ui.display().textContent = formatTime(remaining);

        // Update ring
        const progress = remaining / total;
        const offset   = CIRCUMFERENCE * (1 - progress);
        ui.ringProgress().style.strokeDashoffset = offset;

        // Update page title
        document.title = remaining > 0
            ? `${formatTime(remaining)} — FocusFlow`
            : 'FocusFlow';

        // Timer expired
        if (remaining <= 0 && state.isLeader) {
            handleSessionExpiry();
        }
    }

    // ─── Session Expiry ───────────────────────────────────────────────────────
    async function handleSessionExpiry() {
        stopTickLoop();

        const expiredSession = { ...state.session };
        state.session = null;

        try {
            const resp = await api('complete', 'POST');

            // Play sound
            playSound(expiredSession.type === 'focus' ? 'focus_end' : 'break_end');

            // Update stats
            if (resp.daily_stats) updateStats(resp.daily_stats);

            // Show popup
            showCompletionPopup(expiredSession, resp.next_type);

            // Clear UI
            clearTimer();

            // Show break controls if just finished focus
            if (expiredSession.type === 'focus') {
                showBreakButtons(resp.next_type);
            }

            // Broadcast to other tabs
            broadcastState('SESSION_CLEARED');

            // Refresh task card if relevant
            if (expiredSession.task_id) {
                refreshTaskCard(expiredSession.task_id);
            }

        } catch(e) {
            console.error('Complete session error:', e);
        }
    }

    function showBreakButtons(nextType) {
        ui.noSessionCtrls().style.display = 'none';
        ui.activeCtrls().style.display = 'none';
        ui.breakCtrls().style.display = 'flex';
    }

    function clearTimer() {
        showIdleUI();
        ui.breakCtrls().style.display = 'none';
        ui.noSessionCtrls().style.display = 'flex';
    }

    // ─── Popup Notification ───────────────────────────────────────────────────
    let popupTimeout = null;

    function showCompletionPopup(session, nextType) {
        const popup = ui.popup();
        const isFocus = session.type === 'focus';

        ui.popupIcon().textContent  = isFocus ? '🎉' : '💪';
        ui.popupTitle().textContent = isFocus ? 'Sesi Fokus Selesai!' : 'Istirahat Selesai!';
        ui.popupMsg().textContent   = isFocus
            ? `Hebat! Kamu berhasil fokus ${session.duration_minutes} menit.`
            : 'Waktunya kembali fokus!';

        // Action buttons
        const actions = ui.popupActions();
        actions.innerHTML = '';

        if (isFocus) {
            const breakBtn = document.createElement('button');
            breakBtn.className = 'timer-btn';
            breakBtn.style.cssText = 'background:rgba(91,143,249,0.2);color:#8bb4ff;font-size:0.8rem;padding:7px 14px;border:1px solid rgba(91,143,249,0.3);';
            breakBtn.textContent = nextType === 'long_break' ? '🛋 Mulai Istirahat Panjang' : '☕ Mulai Istirahat';
            breakBtn.onclick = () => { start(nextType); dismissPopup(); };
            actions.appendChild(breakBtn);
        } else {
            const focusBtn = document.createElement('button');
            focusBtn.className = 'timer-btn timer-btn-start';
            focusBtn.style.cssText = 'font-size:0.8rem;padding:7px 14px;';
            focusBtn.textContent = '▶ Mulai Fokus';
            focusBtn.onclick = () => { start('focus'); dismissPopup(); };
            actions.appendChild(focusBtn);
        }

        popup.classList.add('show');

        clearTimeout(popupTimeout);
        popupTimeout = setTimeout(dismissPopup, 8000);
    }

    function dismissPopup() {
        ui.popup().classList.remove('show');
    }

    // ─── Stats Update ─────────────────────────────────────────────────────────
    function updateStats(stats) {
        if (ui.statSessions()) ui.statSessions().textContent = stats.sessions_today;
        if (ui.statFocus())    ui.statFocus().innerHTML = stats.focus_minutes_today + '<span style="font-size:1rem;font-weight:400">m</span>';
        if (ui.statStreak())   ui.statStreak().textContent = stats.streak_days;
    }

    // ─── Refresh Task Card ────────────────────────────────────────────────────
    async function refreshTaskCard(taskId) {
        try {
            const resp = await fetch(`/tasks/${taskId}`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': FOCUSFLOW.csrfToken }
            });
            if (!resp.ok) return;
            const data = await resp.json();
            const task = data.task;

            const card = document.getElementById(`task-${taskId}`);
            if (!card) return;

            // Update progress bar
            const fill = card.querySelector('.task-progress-fill');
            if (fill) fill.style.width = task.progress_percentage + '%';

            // Update session count
            const metaItems = card.querySelectorAll('.task-meta-item');
            metaItems.forEach(item => {
                if (item.textContent.includes('sesi')) {
                    item.innerHTML = `
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>
                        ${task.completed_sessions}/${task.estimated_sessions} sesi
                    `;
                }
            });

            // Update status badge if changed
            if (task.status === 'completed') {
                card.classList.add('completed-task');
            }
        } catch(e) {}
    }

    // ─── Public API ───────────────────────────────────────────────────────────

    async function start(type, taskId = null, taskTitle = null) {
        // Claim leadership
        claimLeadership();
        broadcastState('LEADER_CLAIM');

        // Get task from select if not specified
        if (!taskId) {
            taskId = ui.taskSelect()?.value || null;
        }

        try {
            const resp = await api('start', 'POST', {
                type,
                task_id: taskId || null,
            });

            if (resp.success) {
                // Override task title if provided
                if (taskTitle) resp.session.task_title = taskTitle;
                applySessionData(resp.session);
                broadcastState('SESSION_UPDATE', resp.session);
            }
        } catch(e) {
            showToast('Gagal memulai timer.', 'error');
        }
    }

    async function startForTask(taskId, taskTitle) {
        // Set select value
        const sel = ui.taskSelect();
        if (sel) sel.value = taskId;
        await start('focus', taskId, taskTitle);
    }

    async function interrupt() {
        if (!state.session) return;
        if (!confirm('Hentikan sesi? Sesi dianggap gagal dan harus dimulai ulang.')) return;

        stopTickLoop();

        try {
            await api('interrupt', 'POST');
        } catch(e) {}

        clearTimer();
        broadcastState('SESSION_CLEARED');
        showToast('Sesi dihentikan.', 'info');
    }

    // ─── Sync on page load / focus ────────────────────────────────────────────
    async function syncStatus() {
        try {
            const resp = await api('status', 'GET');

            if (resp.active_session) {
                // Kalau ada sesi aktif, klaim leadership
                claimLeadership();
                applySessionData(resp.active_session);
            } else if (resp.just_completed) {
                // Server sudah auto-complete sesi yang expired
                playSound('focus_end');
                updateStats(resp.daily_stats);
                showCompletionPopup(resp.just_completed.completed_session, resp.just_completed.next_type);
            } else {
                showIdleUI();
            }

            if (resp.daily_stats) updateStats(resp.daily_stats);
        } catch(e) {
            // Offline fallback: gunakan state lokal
            if (state.session) {
                startTickLoop();
            }
        }
    }

    // ─── API Helper ───────────────────────────────────────────────────────────
    async function api(route, method = 'GET', body = null) {
        const url  = FOCUSFLOW.routes[route] || route;
        const opts = {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept':       'application/json',
                'X-CSRF-TOKEN': FOCUSFLOW.csrfToken,
            },
        };
        if (body) opts.body = JSON.stringify(body);

        const resp = await fetch(url, opts);
        if (!resp.ok) {
            const err = await resp.json().catch(() => ({}));
            throw new Error(err.message || `HTTP ${resp.status}`);
        }
        return resp.json();
    }

    // ─── Toast Helper ─────────────────────────────────────────────────────────
    function showToast(msg, type = 'info') {
        const existing = document.querySelector('.toast.dynamic');
        if (existing) existing.remove();

        const icons = { success: '✓', error: '✕', info: 'ℹ' };
        const toast = document.createElement('div');
        toast.className = `toast toast-${type} dynamic`;
        toast.innerHTML = `<span>${icons[type] || 'ℹ'}</span> ${msg}`;
        document.body.appendChild(toast);
        setTimeout(() => { toast.classList.add('fade-out'); setTimeout(() => toast.remove(), 500); }, 3000);
    }

    // ─── Init ─────────────────────────────────────────────────────────────────
    function init() {
        // Sync on load
        syncStatus();

        // Re-sync when tab becomes visible
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) syncStatus();
        });

        // Re-sync when window focused
        window.addEventListener('focus', () => {
            if (state.session) {
                // Recalculate remaining time
                const remaining = getRemainingSeconds(state.session);
                if (remaining <= 0 && state.isLeader) {
                    handleSessionExpiry();
                } else {
                    tick();
                }
            }
        });

        // Dismiss popup on click
        document.getElementById('timerPopup')?.addEventListener('click', (e) => {
            if (e.target === document.getElementById('timerPopup')) dismissPopup();
        });
    }

    // Auto-init
    document.addEventListener('DOMContentLoaded', init);

    // Public
    return { start, startForTask, interrupt, syncStatus };
})();
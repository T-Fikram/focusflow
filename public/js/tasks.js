/**
 * FocusFlow — Task Manager (Client-side)
 * CRUD tasks via JSON API dengan modal form
 */

// ─── Task Modal ────────────────────────────────────────────────────────────────
const taskModal = (() => {
    let editId = null;

    const overlay = () => document.getElementById('taskModal');
    const form = () => document.getElementById('taskForm');

    function open(taskData = null) {
        editId = null;
        document.getElementById('modalTitle').textContent = 'Tambah Task Baru';
        document.getElementById('taskSubmitBtn').textContent = 'Simpan Task';
        document.getElementById('statusGroup').style.display = 'none';
        form().reset();

        if (taskData) {
            fillForm(taskData);
        }

        overlay().classList.add('open');
        document.getElementById('taskTitle')?.focus();
    }

    async function openEdit(taskId) {
        editId = taskId;

        try {
            const resp = await fetch(`/tasks/${taskId}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': FOCUSFLOW.csrfToken
                }
            });

            if (!resp.ok) throw new Error('Gagal memuat task');
            const data = await resp.json();

            document.getElementById('modalTitle').textContent = 'Edit Task';
            document.getElementById('taskSubmitBtn').textContent = 'Simpan Perubahan';
            document.getElementById('statusGroup').style.display = 'block';

            fillForm(data.task);
            document.getElementById('taskId').value = taskId;

            overlay().classList.add('open');
        } catch (e) {
            alert('Gagal memuat data task.');
        }
    }

    function fillForm(task) {
        document.getElementById('taskTitle').value = task.title || '';
        document.getElementById('taskDesc').value = task.description || '';
        document.getElementById('taskCategory').value = task.category || 'general';
        document.getElementById('taskPriority').value = task.priority || 'medium';
        document.getElementById('taskDeadline').value = task.deadline || '';
        document.getElementById('taskEstimated').value = task.estimated_sessions || 4;
        if (document.getElementById('taskStatus')) {
            document.getElementById('taskStatus').value = task.status || 'pending';
        }
    }

    function close() {
        overlay().classList.remove('open');
        editId = null;
    }

    async function submit() {
        const title = document.getElementById('taskTitle').value.trim();
        if (!title) {
            document.getElementById('taskTitle').focus();
            return;
        }

        const isEdit = !!editId;
        const url = isEdit ? `/tasks/${editId}` : '/tasks';
        const method = 'POST';

        const payload = {
            title: document.getElementById('taskTitle').value.trim(),
            description: document.getElementById('taskDesc').value.trim(),
            category: document.getElementById('taskCategory').value,
            priority: document.getElementById('taskPriority').value,
            deadline: document.getElementById('taskDeadline').value || null,
            estimated_sessions: parseInt(document.getElementById('taskEstimated').value),
        };

        if (isEdit) {
            payload._method = 'PUT';
            const statusEl = document.getElementById('taskStatus');
            if (statusEl) payload.status = statusEl.value;
        }

        const btn = document.getElementById('taskSubmitBtn');
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        try {
            const resp = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': FOCUSFLOW.csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const data = await resp.json();

            if (!resp.ok) {
                console.error('FULL ERROR RESPONSE:', data);

                if (data.errors) {
                    showFormErrors(data.errors);
                } else {
                    alert(data.message || 'Terjadi error server');
                }

                return;
            }

            close();

            if (isEdit) {
                updateTaskCardInDOM(data.task);
            } else {
                // Reload halaman untuk tampilkan task baru dengan animasi
                window.location.reload();
            }

        } catch (e) {
            alert('Terjadi kesalahan. Coba lagi.');
        } finally {
            btn.disabled = false;
            btn.textContent = isEdit ? 'Simpan Perubahan' : 'Simpan Task';
        }
    }

    function showFormErrors(errors) {
        // Clear previous errors
        document.querySelectorAll('.form-error-msg').forEach(el => el.remove());
        document.querySelectorAll('.form-input.is-invalid, .form-select.is-invalid')
            .forEach(el => el.classList.remove('is-invalid'));

        const fieldMap = {
            title: 'taskTitle',
            description: 'taskDesc',
            category: 'taskCategory',
            priority: 'taskPriority',
            deadline: 'taskDeadline',
            estimated_sessions: 'taskEstimated',
        };

        for (const [field, inputId] of Object.entries(fieldMap)) {
            if (errors[field]) {
                const input = document.getElementById(inputId);
                if (!input) continue;
                input.classList.add('is-invalid');
                const msg = document.createElement('div');
                msg.className = 'form-error form-error-msg';
                msg.textContent = errors[field][0];
                input.parentNode.appendChild(msg);
            }
        }
    }

    function updateTaskCardInDOM(task) {
        const card = document.getElementById(`task-${task.id}`);
        if (!card) return;

        // Update title
        const titleEl = card.querySelector('.task-title');
        if (titleEl) titleEl.textContent = task.title;

        // Update category
        const catEl = card.querySelector('.task-category-tag');
        if (catEl) catEl.textContent = task.category;

        // Update priority dot
        const priorityColors = { high: '#ef4444', medium: '#f59e0b', low: '#10b981' };
        const dot = card.querySelector('.task-priority-dot');
        if (dot) dot.style.background = priorityColors[task.priority] || '#6b7280';

        // Update desc
        const descEl = card.querySelector('.task-desc');
        if (descEl) {
            descEl.textContent = task.description || '';
            descEl.style.display = task.description ? 'block' : 'none';
        }

        // Update status badge
        const badge = card.querySelector('.badge');
        if (badge) {
            badge.className = `badge badge-${task.status}`;
            const labels = { pending: '⏳ Pending', in_progress: '🔄 Dikerjakan', completed: '✅ Selesai' };
            badge.textContent = labels[task.status] || task.status;
        }

        // Update card classes
        card.classList.toggle('active-task', task.status === 'in_progress');
        card.classList.toggle('completed-task', task.status === 'completed');

        // Animate
        card.style.transform = 'scale(0.98)';
        setTimeout(() => { card.style.transform = ''; card.style.transition = 'transform 0.2s ease'; }, 150);
    }

    // Close on backdrop click
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('taskModal')?.addEventListener('click', (e) => {
            if (e.target.id === 'taskModal') close();
        });

        // ESC key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                close();
                deleteModal.close();
            }
        });
    });

    return { open, openEdit, close, submit };
})();

// ─── Delete Modal ──────────────────────────────────────────────────────────────
const deleteModal = (() => {
    let deleteId = null;

    function open(taskId, taskTitle) {
        deleteId = taskId;
        document.getElementById('deleteTaskTitle').textContent = `"${taskTitle}"`;
        document.getElementById('deleteModal').classList.add('open');
    }

    function close() {
        deleteId = null;
        document.getElementById('deleteModal').classList.remove('open');
    }

    async function confirm() {
        if (!deleteId) return;

        const btn = document.getElementById('deleteConfirmBtn');
        btn.disabled = true;
        btn.textContent = 'Menghapus...';

        try {
            const resp = await fetch(`/tasks/${deleteId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': FOCUSFLOW.csrfToken,
                },
                body: JSON.stringify({ _method: 'DELETE' }),
            });

            if (!resp.ok) throw new Error('Gagal menghapus');

            // Remove card from DOM
            const card = document.getElementById(`task-${deleteId}`);
            if (card) {
                card.style.transition = 'all 0.3s ease';
                card.style.opacity = '0';
                card.style.transform = 'scale(0.9)';
                setTimeout(() => {
                    card.remove();
                    // Check if grid empty
                    const grid = document.getElementById('tasksGrid');
                    if (grid && grid.children.length === 0) {
                        window.location.reload();
                    }
                }, 300);
            }

            close();
        } catch (e) {
            alert('Gagal menghapus task.');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Hapus';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('deleteModal')?.addEventListener('click', (e) => {
            if (e.target.id === 'deleteModal') close();
        });
    });

    return { open, close, confirm };
})();
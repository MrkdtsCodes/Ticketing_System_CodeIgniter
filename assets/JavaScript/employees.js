(() => {
    'use strict';

    const root = document.getElementById('employees-root');
    const seedEl = document.getElementById('employees-seed');
    if (!root || !seedEl) return;

    const createUrl = root.dataset.createUrl || '';
    const updateBaseUrl = root.dataset.updateBaseUrl || '';
    const softDeleteBaseUrl = root.dataset.softDeleteBaseUrl || '';
    const restoreBaseUrl = root.dataset.restoreBaseUrl || '';
    const currentUserId = Number(root.dataset.currentUserId || 0);

    let employees = [];
    let summary = { total: 0, active: 0, inactive: 0, admins: 0, employees: 0 };
    let filterState = {
        statusTab: 'active', // 'active' | 'inactive' | 'all'
        search: '',
        role: '',
        department: '',
    };
    let editingAccountId = null;
    let pendingDeleteId = null;
    let toastTimer = null;

    // ─── Helpers ──────────────────────────────────────────────────────────────

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getInitials(first, last) {
        const a = String(first || '').trim().charAt(0).toUpperCase();
        const b = String(last || '').trim().charAt(0).toUpperCase();
        return (a + b) || '?';
    }

    function formatDate(dateStr) {
        if (!dateStr) return '—';
        const d = new Date(String(dateStr).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return String(dateStr);
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function isInactive(emp) {
        return String(emp.status || 'active').trim().toLowerCase() === 'inactive';
    }

    function showToast(message, tone = 'success') {
        if (window.notify && typeof window.notify[tone === 'error' ? 'error' : 'success'] === 'function') {
            window.notify[tone === 'error' ? 'error' : 'success'](message);
            return;
        }
        const el = document.getElementById('emp-toast');
        const textEl = document.getElementById('emp-toast-text');
        const dotEl = document.getElementById('emp-toast-dot');
        if (!el || !textEl) return;

        textEl.textContent = message;
        if (dotEl) {
            dotEl.className = 'w-2 h-2 rounded-full shrink-0 ' + (tone === 'error' ? 'bg-rose-400' : 'bg-emerald-400');
        }
        el.classList.remove('hidden');

        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.add('hidden'), 3600);
    }

    function recomputeSummary() {
        const s = { total: employees.length, active: 0, inactive: 0, admins: 0, employees: 0 };
        employees.forEach((emp) => {
            if (isInactive(emp)) s.inactive++;
            else s.active++;
            if (String(emp.role_name || '').trim().toLowerCase() === 'admin') s.admins++;
            else s.employees++;
        });
        summary = s;
    }

    // ─── Render Summary & Table ───────────────────────────────────────────────

    function renderSummary() {
        document.getElementById('stat-total').textContent = summary.total.toLocaleString('en-US');
        document.getElementById('stat-active').textContent = summary.active.toLocaleString('en-US');
        document.getElementById('stat-admins').textContent = summary.admins.toLocaleString('en-US');
        document.getElementById('stat-employees').textContent = summary.employees.toLocaleString('en-US');
        document.getElementById('stat-inactive').textContent = summary.inactive.toLocaleString('en-US');

        const activeBadge = document.getElementById('tab-count-active');
        const inactiveBadge = document.getElementById('tab-count-inactive');
        if (activeBadge) activeBadge.textContent = summary.active;
        if (inactiveBadge) inactiveBadge.textContent = summary.inactive;
    }

    function getFilteredEmployees() {
        const q = filterState.search.trim().toLowerCase();
        return employees.filter((emp) => {
            const archived = isInactive(emp);
            if (filterState.statusTab === 'active' && archived) return false;
            if (filterState.statusTab === 'inactive' && !archived) return false;

            if (filterState.role && String(emp.role_id) !== String(filterState.role)) return false;
            if (filterState.department && String(emp.dept_id) !== String(filterState.department)) return false;

            if (q) {
                const hay = `${emp.fullname || ''} ${emp.email || ''} ${emp.dept_name || ''} ${emp.role_name || ''}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }

    function renderTable() {
        const tbody = document.getElementById('emp-table-body');
        const countEl = document.getElementById('emp-table-count');
        if (!tbody) return;

        const rows = getFilteredEmployees();
        if (countEl) {
            countEl.textContent = `Showing ${rows.length} of ${employees.length} accounts`;
        }

        if (!rows.length) {
            const emptyMsg = filterState.statusTab === 'inactive'
                ? 'No soft-deleted employees'
                : 'No employee accounts match these filters';
            const emptySub = filterState.statusTab === 'inactive'
                ? 'Deactivated employee accounts will appear here for audit or restoration.'
                : 'Try adjusting your search or add a new employee account.';
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="px-5 py-16 text-center">
                        <div class="inline-flex items-center justify-center w-11 h-11 rounded-full bg-[#292F38] border border-[#414955] text-[#A1AAB7] mb-3">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="17" x2="22" y1="8" y2="13"/><line x1="22" x2="17" y1="8" y2="13"/></svg>
                        </div>
                        <p class="text-sm font-medium text-[#E6E9EF]">${escapeHtml(emptyMsg)}</p>
                        <p class="text-xs text-[#A1AAB7] mt-1">${escapeHtml(emptySub)}</p>
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = rows.map((emp) => {
            const archived = isInactive(emp);
            const isSelf = Number(emp.id) === currentUserId;
            const isAdminRole = String(emp.role_name || '').trim().toLowerCase() === 'admin';
            const initials = getInitials(emp.firstname, emp.lastname);

            const roleBadge = isAdminRole
                ? 'sd-pill sd-pill--assigned'
                : 'sd-pill sd-pill--neutral';

            const statusBadge = archived
                ? '<span class="sd-pill sd-pill--rejected"><span class="sd-pill-dot"></span>Soft Deleted</span>'
                : '<span class="sd-pill sd-pill--closed"><span class="sd-pill-dot"></span>Active</span>';

            const actionHtml = archived
                ? `<button type="button" class="emp-btn-sm emp-btn-restore" data-action="restore" data-id="${emp.id}">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                        Restore
                   </button>`
                : `<button type="button" class="emp-btn-sm emp-btn-edit" data-action="edit" data-id="${emp.id}">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                        Edit
                   </button>
                   <button type="button" class="emp-btn-sm emp-btn-archive" data-action="soft-delete" data-id="${emp.id}" ${isSelf ? 'disabled title="Cannot soft-delete your own active account"' : ''}>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                        Soft Delete
                   </button>`;

            return `
                <tr class="emp-row ${archived ? 'is-archived' : ''}">
                    <td class="pl-5 pr-4 py-3.5 whitespace-nowrap align-middle">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full text-xs font-semibold flex items-center justify-center shrink-0 ${archived ? 'bg-[#292F38] text-[#8690A0] border border-[#414955]' : 'bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30'}">
                                ${escapeHtml(initials)}
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium ${archived ? 'text-[#8690A0] line-through' : 'text-[#E6E9EF]'}">${escapeHtml(emp.fullname || 'Unnamed')}</span>
                                    ${isSelf ? '<span class="inline-flex items-center rounded-full bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30 px-2 py-0.5 text-[10px] font-semibold">You</span>' : ''}
                                </div>
                                ${emp.address ? `<span class="block text-xs text-[#A1AAB7] truncate max-w-[220px]">${escapeHtml(emp.address)}</span>` : ''}
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap align-middle">
                        <span class="font-code text-xs text-[#A1AAB7]">${escapeHtml(emp.email || '—')}</span>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap text-sm text-[#E6E9EF] align-middle">
                        ${escapeHtml(emp.dept_name || 'Unassigned')}
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap align-middle">
                        <span class="${roleBadge}">
                            ${escapeHtml(emp.role_name || 'Employee')}
                        </span>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap align-middle">
                        ${statusBadge}
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap text-xs text-[#A1AAB7] tabular-nums align-middle">
                        ${escapeHtml(formatDate(emp.created_at))}
                    </td>
                    <td class="pl-4 pr-5 py-3.5 whitespace-nowrap text-right align-middle">
                        <div class="inline-flex items-center justify-end gap-1.5">
                            ${actionHtml}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function renderAll() {
        recomputeSummary();
        renderSummary();
        renderTable();
    }

    // ─── Create / Edit Modal ──────────────────────────────────────────────────

    const formModal = document.getElementById('employeeFormModal');
    const empForm = document.getElementById('employeeForm');
    const formErrorBanner = document.getElementById('emp-form-error');
    const submitBtn = document.getElementById('emp-submit-btn');

    function clearFormErrors() {
        if (formErrorBanner) {
            formErrorBanner.textContent = '';
            formErrorBanner.classList.add('hidden');
        }
        empForm.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        empForm.querySelectorAll('[data-field-error]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
        });
    }

    function showFieldErrors(errors, fallbackMessage) {
        if (errors && typeof errors === 'object') {
            Object.entries(errors).forEach(([field, msg]) => {
                const input = empForm.querySelector(`[name="${field}"]`);
                if (input) input.classList.add('is-invalid');
                const errEl = empForm.querySelector(`[data-field-error="${field}"]`);
                if (errEl) {
                    errEl.textContent = msg;
                    errEl.classList.remove('hidden');
                }
            });
        }
        if (fallbackMessage && formErrorBanner) {
            formErrorBanner.textContent = fallbackMessage;
            formErrorBanner.classList.remove('hidden');
        }
    }

    function openCreateModal() {
        editingAccountId = null;
        empForm.reset();
        clearFormErrors();
        document.getElementById('emp-modal-title').textContent = 'Add Employee';
        document.getElementById('emp-modal-subtitle').textContent = 'Create an active employee account with department and role permissions.';
        submitBtn.textContent = 'Create Employee';
        document.getElementById('emp-password-hint').textContent = 'Minimum 8 characters.';
        document.getElementById('emp-password-req').classList.remove('hidden');
        document.getElementById('field-password').required = true;
        formModal.classList.remove('hidden');
        document.getElementById('field-firstname').focus();
    }

    function openEditModal(accountId) {
        const emp = employees.find((e) => Number(e.id) === Number(accountId));
        if (!emp) return;

        editingAccountId = Number(emp.id);
        empForm.reset();
        clearFormErrors();

        document.getElementById('emp-modal-title').textContent = 'Edit Employee';
        document.getElementById('emp-modal-subtitle').textContent = `Update details and permissions for ${emp.fullname || emp.email}.`;
        submitBtn.textContent = 'Save Changes';
        document.getElementById('emp-password-hint').textContent = 'Leave blank to keep the current password.';
        document.getElementById('emp-password-req').classList.add('hidden');
        document.getElementById('field-password').required = false;

        document.getElementById('field-firstname').value = emp.firstname || '';
        document.getElementById('field-middlename').value = emp.middlename || '';
        document.getElementById('field-lastname').value = emp.lastname || '';
        document.getElementById('field-birthdate').value = emp.birthdate ? String(emp.birthdate).slice(0, 10) : '';
        document.getElementById('field-zipcode').value = emp.zipcode || '';
        document.getElementById('field-address').value = emp.address || '';
        document.getElementById('field-department').value = emp.dept_id || '';
        document.getElementById('field-role').value = emp.role_id || '';
        document.getElementById('field-email').value = emp.email || '';
        document.getElementById('field-password').value = '';

        formModal.classList.remove('hidden');
        document.getElementById('field-firstname').focus();
    }

    function closeFormModal() {
        formModal.classList.add('hidden');
        editingAccountId = null;
    }

    empForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearFormErrors();

        const url = editingAccountId ? `${updateBaseUrl}${editingAccountId}` : createUrl;
        const formData = new FormData(empForm);
        const origLabel = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = editingAccountId ? 'Saving...' : 'Creating...';

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
            const payload = await res.json().catch(() => ({}));

            if (!res.ok || !payload.success) {
                showFieldErrors(payload.errors, payload.message || 'Unable to save employee.');
                return;
            }

            if (payload.employee) {
                if (editingAccountId) {
                    employees = employees.map((item) =>
                        Number(item.id) === Number(payload.employee.id) ? payload.employee : item
                    );
                } else {
                    employees.unshift(payload.employee);
                }
            }

            closeFormModal();
            renderAll();
            showToast(payload.message || 'Saved successfully.');
        } catch (err) {
            showFieldErrors(null, 'Network error while saving employee. Please try again.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = origLabel;
        }
    });

    // ─── Soft Delete & Restore ────────────────────────────────────────────────

    const deleteModal = document.getElementById('softDeleteModal');
    const confirmDeleteBtn = document.getElementById('confirmSoftDeleteBtn');

    function openSoftDeleteModal(accountId) {
        const emp = employees.find((e) => Number(e.id) === Number(accountId));
        if (!emp) return;
        pendingDeleteId = Number(emp.id);
        document.getElementById('delete-emp-name').textContent = emp.fullname || 'this employee';
        document.getElementById('delete-emp-email').textContent = emp.email || '';
        deleteModal.classList.remove('hidden');
    }

    function closeSoftDeleteModal() {
        deleteModal.classList.add('hidden');
        pendingDeleteId = null;
    }

    confirmDeleteBtn.addEventListener('click', async () => {
        if (!pendingDeleteId) return;
        const targetId = pendingDeleteId;
        confirmDeleteBtn.disabled = true;
        confirmDeleteBtn.textContent = 'Deactivating...';

        try {
            const res = await fetch(`${softDeleteBaseUrl}${targetId}`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const payload = await res.json().catch(() => ({}));

            if (!res.ok || !payload.success) {
                showToast(payload.message || 'Could not soft-delete employee.', 'error');
                return;
            }

            if (payload.employee) {
                employees = employees.map((item) =>
                    Number(item.id) === Number(targetId) ? payload.employee : item
                );
            }
            closeSoftDeleteModal();
            renderAll();
            showToast(payload.message || 'Employee soft-deleted.');
        } catch (err) {
            showToast('Network error while soft-deleting employee.', 'error');
        } finally {
            confirmDeleteBtn.disabled = false;
            confirmDeleteBtn.textContent = 'Soft Delete';
        }
    });

    async function handleRestore(accountId, btnEl) {
        const origText = btnEl.innerHTML;
        btnEl.disabled = true;
        btnEl.textContent = 'Restoring...';

        try {
            const res = await fetch(`${restoreBaseUrl}${accountId}`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const payload = await res.json().catch(() => ({}));

            if (!res.ok || !payload.success) {
                showToast(payload.message || 'Could not restore employee.', 'error');
                btnEl.disabled = false;
                btnEl.innerHTML = origText;
                return;
            }

            if (payload.employee) {
                employees = employees.map((item) =>
                    Number(item.id) === Number(accountId) ? payload.employee : item
                );
            }
            renderAll();
            showToast(payload.message || 'Employee account restored.');
        } catch (err) {
            showToast('Network error while restoring employee.', 'error');
            btnEl.disabled = false;
            btnEl.innerHTML = origText;
        }
    }

    // ─── Event Bindings ───────────────────────────────────────────────────────

    document.getElementById('openCreateEmployeeBtn')?.addEventListener('click', openCreateModal);
    document.querySelectorAll('[data-close-form-modal]').forEach((btn) =>
        btn.addEventListener('click', closeFormModal)
    );
    document.querySelectorAll('[data-close-delete-modal]').forEach((btn) =>
        btn.addEventListener('click', closeSoftDeleteModal)
    );

    // Table row action delegation
    document.getElementById('emp-table-body')?.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-action]');
        if (!btn || btn.disabled) return;
        const action = btn.dataset.action;
        const id = Number(btn.dataset.id);
        if (action === 'edit') openEditModal(id);
        else if (action === 'soft-delete') openSoftDeleteModal(id);
        else if (action === 'restore') handleRestore(id, btn);
    });

    // Status tabs
    document.querySelectorAll('[data-status-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            filterState.statusTab = btn.dataset.statusTab;
            document.querySelectorAll('[data-status-tab]').forEach((b) => {
                b.setAttribute('aria-pressed', b.dataset.statusTab === filterState.statusTab ? 'true' : 'false');
            });
            renderTable();
        });
    });

    // Search & filter inputs
    document.getElementById('emp-search')?.addEventListener('input', (e) => {
        filterState.search = e.target.value;
        renderTable();
    });
    document.getElementById('emp-role-filter')?.addEventListener('change', (e) => {
        filterState.role = e.target.value;
        renderTable();
    });
    document.getElementById('emp-dept-filter')?.addEventListener('change', (e) => {
        filterState.department = e.target.value;
        renderTable();
    });
    document.getElementById('emp-filter-reset')?.addEventListener('click', () => {
        filterState.search = '';
        filterState.role = '';
        filterState.department = '';
        document.getElementById('emp-search').value = '';
        document.getElementById('emp-role-filter').value = '';
        document.getElementById('emp-dept-filter').value = '';
        renderTable();
    });

    // Password visibility toggle
    document.getElementById('toggle-emp-pw')?.addEventListener('click', () => {
        const input = document.getElementById('field-password');
        input.type = input.type === 'password' ? 'text' : 'password';
    });

    // Escape closes modals
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (!formModal.classList.contains('hidden')) closeFormModal();
        if (!deleteModal.classList.contains('hidden')) closeSoftDeleteModal();
    });

    // ─── Hydrate Initial Data ─────────────────────────────────────────────────

    try {
        const parsed = JSON.parse(seedEl.textContent || '[]');
        employees = Array.isArray(parsed) ? parsed : [];
        renderAll();
    } catch (err) {
        employees = [];
        renderAll();
    }
})();

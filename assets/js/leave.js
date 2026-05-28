// assets/js/leave.js
function initActiveLeaveTab() {
    const activeTab = document.querySelector('#leaveTabs .nav-link.active');
    const activeHref = activeTab?.getAttribute('href');

    if (activeHref === '#tab-balance') {
        loadBalance();
        if (typeof window.setTabActions === 'function') window.setTabActions('balance');
        return;
    }
    if (activeHref === '#tab-types') {
        loadLT();
        if (typeof window.setTabActions === 'function') window.setTabActions('types');
        return;
    }
    if (activeHref === '#tab-holidays') {
        loadHolidays();
        if (typeof window.setTabActions === 'function') window.setTabActions('holidays');
        return;
    }

    loadLeaves();
    if (typeof window.setTabActions === 'function') window.setTabActions('applications');
}

document.addEventListener('DOMContentLoaded', async () => {
    console.log('[Leave] Page loaded, initializing...');
    const emp = await api('/api/employee.php', { action: 'list', status: 'ACTIVE' });
    if (emp?.success) {
        emp.rows.forEach(e => {
            document.getElementById('lv-emp').innerHTML +=
                `<option value="${e.em_id}">${e.first_name} ${e.last_name}</option>`;
        });
    }
    const types = await api('/api/leave.php', { action: 'types' });
    if (types?.success) {
        types.rows.forEach(t => {
            document.getElementById('lv-type').innerHTML +=
                `<option value="${t.type_id}">${t.name}</option>`;
        });
    }
});

async function loadLeaves() {
    const status = document.getElementById('lv-status').value;
    console.log(`[Leave] Loading leaves — status filter: ${status || 'all'}`);
    const data = await api('/api/leave.php', { action: 'list', status });
    const tbody = document.getElementById('lv-tbody');
    if (!data?.success || !data.rows.length) {
        console.log('[Leave] No leave applications found.');
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No applications found</td></tr>';
        return;
    }
    console.log(`[Leave] Loaded ${data.rows.length} application(s).`);
    tbody.innerHTML = data.rows.map(r => `
        <tr>
          <td>${r.name || '—'}</td>
          <td>${r.leave_type_name || '—'}</td>
          <td>${fmtDate(r.start_date)}</td>
          <td>${fmtDate(r.end_date)}</td>
          <td>${parseInt(r.leave_duration)}</td>
          <td class="text-truncate-2" style="max-width:160px">${r.reason || '—'}</td>
          <td>${statusBadge(r.leave_status)}</td>
          <td class="d-flex gap-1">
            ${r.leave_status === 'Not Approve' ? `
              <button class="btn btn-sm btn-outline-success" onclick="approveLeave(${r.id},'Approve')" title="Approve"><i class="bi bi-check-lg"></i></button>
              <button class="btn btn-sm btn-outline-danger" onclick="approveLeave(${r.id},'Rejected')" title="Reject"><i class="bi bi-x-lg"></i></button>
            ` : ''}
            <button class="btn btn-sm btn-outline-danger" onclick="deleteLeave(${r.id})"><i class="bi bi-trash"></i></button>
          </td>
        </tr>`).join('');
}

function openApplyModal() {
    document.getElementById('lv-emp').value    = '';
    document.getElementById('lv-type').value   = '';
    document.getElementById('lv-start').value  = new Date().toISOString().split('T')[0];
    document.getElementById('lv-end').value    = '';
    document.getElementById('lv-reason').value = '';
    document.getElementById('lv-days-preview').textContent = '';
    openModal('lvModal');
}

function calcLeaveDaysPreview() {
    const start = document.getElementById('lv-start').value;
    const end   = document.getElementById('lv-end').value;
    const el    = document.getElementById('lv-days-preview');
    if (!start || !end) { el.textContent = ''; return; }
    if (end < start) {
        el.textContent = 'End date must be after start date';
        el.style.color = 'var(--danger)';
        return;
    }
    const days = Math.ceil((new Date(end) - new Date(start)) / 86400000) + 1;
    el.textContent = `${days} day${days !== 1 ? 's' : ''}`;
    el.style.color = 'var(--success)';
}

async function applyLeave() {
    if (!validateRequired(['lv-emp', 'lv-type', 'lv-start', 'lv-end'])) return;
    const start = document.getElementById('lv-start').value;
    const end   = document.getElementById('lv-end').value;
    console.log(`[Leave] Applying leave — start=${start}, end=${end}`);
    // Fix BUG-10: Catch reversed date range before calculating duration.
    // Previously, end < start silently produced a 1-day leave with no error.
    if (start && end && end < start) {
        showToast('End date cannot be before start date', 'error');
        return;
    }
    const days  = start && end
        ? Math.ceil((new Date(end) - new Date(start)) / 86400000) + 1
        : 1;
    const res = await apiPost('/api/leave.php?action=apply', {
        em_id:          document.getElementById('lv-emp').value,
        typeid:         document.getElementById('lv-type').value,
        start_date:     start,
        end_date:       end,
        leave_duration: days,
        reason:         document.getElementById('lv-reason').value,
    });
    if (res?.success) {
        console.log('[Leave] Application submitted.');
        showToast('Leave application submitted');
        closeModal('lvModal');
        loadLeaves();
    } else {
        console.error('[Leave] Apply leave failed:', res?.message);
        showToast(res?.message || 'Error submitting leave', 'error');
    }
}

async function approveLeave(id, status) {
    console.log(`[Leave] Setting leave ${id} to status: ${status}`);
    const res = await apiPost('/api/leave.php?action=approve', { id, status });
    if (res?.success) {
        console.log(`[Leave] Leave ${id} ${status}.`);
        showToast(status === 'Approve' ? 'Leave approved' : 'Leave rejected');
        loadLeaves();
    } else {
        console.error('[Leave] Approve/reject failed:', res?.message);
        showToast(res?.message || 'Error', 'error');
    }
}

async function deleteLeave(id) {
    console.log(`[Leave] Deleting leave application ID: ${id}`);
    if (!await confirmDelete('Delete this leave application?')) return;
    const res = await apiPost('/api/leave.php?action=delete', { id });
    if (res?.success) { showToast('Deleted'); loadLeaves(); }
    else showToast('Delete failed', 'error');
}

// ── LEAVE TYPES ───────────────────────────────────────────
async function loadLT() {
    const data  = await api('/api/leave.php', { action: 'types' });
    const tbody = document.getElementById('lt-tbody');
    if (!tbody) return;
    if (!data?.success || !data.rows.length) {
        tbody.innerHTML = '<tr><td colspan="3" class="text-center py-4 text-muted">No leave types found</td></tr>';
        return;
    }
    tbody.innerHTML = data.rows.map(r => `
        <tr>
          <td>${r.name}</td>
          <td>${r.max_days} days</td>
          <td class="d-flex gap-1">
            <button class="btn btn-sm btn-outline-secondary"
                    data-action="edit-lt" data-id="${r.type_id}"
                    data-name="${r.name.replace(/"/g,'&quot;')}" data-days="${r.max_days}">
              <i class="bi bi-pencil"></i>
            </button>
            <button class="btn btn-sm btn-outline-danger"
                    data-action="delete-lt" data-id="${r.type_id}">
              <i class="bi bi-trash"></i>
            </button>
          </td>
        </tr>`).join('');
    // Fix BUG-21: Use delegated listeners on data-* attributes instead of inline
    // onclick strings — prevents XSS if a leave type name contains < > " characters.
    tbody.querySelectorAll('[data-action="edit-lt"]').forEach(btn =>
        btn.addEventListener('click', () =>
            openEditLT(btn.dataset.id, btn.dataset.name, btn.dataset.days)));
    tbody.querySelectorAll('[data-action="delete-lt"]').forEach(btn =>
        btn.addEventListener('click', () => deleteLT(btn.dataset.id)));
}

function openAddLT() {
    document.getElementById('lt-id').value   = '';
    document.getElementById('lt-name').value = '';
    document.getElementById('lt-days').value = '5';
    document.getElementById('ltTitle').textContent = 'Add Leave Type';
    openModal('ltModal');
}

function openEditLT(id, name, days) {
    document.getElementById('lt-id').value   = id;
    document.getElementById('lt-name').value = name;
    document.getElementById('lt-days').value = days;
    document.getElementById('ltTitle').textContent = 'Edit Leave Type';
    openModal('ltModal');
}

async function saveLT() {
    const id   = document.getElementById('lt-id').value;
    const body = { name: document.getElementById('lt-name').value, max_days: document.getElementById('lt-days').value };
    if (id) body.type_id = id;
    const res = await apiPost('/api/leave.php?action=' + (id ? 'update_type' : 'add_type'), body);
    if (res?.success) { showToast('Saved'); closeModal('ltModal'); loadLT(); }
    else showToast(res?.message || 'Error', 'error');
}

async function deleteLT(type_id) {
    if (!await confirmDelete('Delete this leave type?')) return;
    const res = await apiPost('/api/leave.php?action=delete_type', { type_id });
    if (res?.success) { showToast('Deleted'); loadLT(); }
    else showToast(res?.message || 'Error', 'error');
}

// ── HOLIDAYS ─────────────────────────────────────────────
async function loadHolidays() {
    const data  = await api('/api/leave.php', { action: 'holidays' });
    const tbody = document.getElementById('hol-tbody');
    if (!tbody) return;
    if (!data?.success || !data.rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No holidays found</td></tr>';
        return;
    }
    tbody.innerHTML = data.rows.map(r => `
        <tr>
          <td>${r.holiday_name}</td>
          <td>${fmtDate(r.from_date)}</td>
          <td>${fmtDate(r.to_date)}</td>
          <td>${r.number_of_days}</td>
          <td>${r.year}</td>
          <td>
            <button class="btn btn-sm btn-outline-danger" onclick="deleteHoliday(${r.id})">
              <i class="bi bi-trash"></i>
            </button>
          </td>
        </tr>`).join('');
}

function openAddHoliday() {
    document.getElementById('hol-name').value = '';
    document.getElementById('hol-from').value = '';
    document.getElementById('hol-to').value   = '';
    document.getElementById('hol-days').value = '1';
    document.getElementById('hol-year').value = new Date().getFullYear();
    openModal('holModal');
}

// Fix BUG-17: Auto-calculate number_of_days when either date changes,
// preventing the user from entering a value that mismatches the date range.
function calcHolidayDays() {
    const from = document.getElementById('hol-from').value;
    const to   = document.getElementById('hol-to').value;
    if (from && to) {
        if (to < from) {
            showToast('End date cannot be before start date', 'error');
            document.getElementById('hol-to').value = from;
            document.getElementById('hol-days').value = '1';
            return;
        }
        const days = Math.ceil((new Date(to) - new Date(from)) / 86400000) + 1;
        document.getElementById('hol-days').value = days;
        document.getElementById('hol-year').value = new Date(from).getFullYear();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('hol-from')?.addEventListener('change', calcHolidayDays);
    document.getElementById('hol-to')?.addEventListener('change', calcHolidayDays);
});

async function saveHoliday() {
    const res = await apiPost('/api/leave.php?action=add_holiday', {
        holiday_name:    document.getElementById('hol-name').value,
        from_date:       document.getElementById('hol-from').value,
        to_date:         document.getElementById('hol-to').value,
        number_of_days:  document.getElementById('hol-days').value,
        year:            document.getElementById('hol-year').value,
    });
    if (res?.success) { showToast('Holiday added'); closeModal('holModal'); loadHolidays(); }
    else showToast(res?.message || 'Error', 'error');
}

async function deleteHoliday(id) {
    if (!await confirmDelete('Delete this holiday?')) return;
    const res = await apiPost('/api/leave.php?action=delete_holiday', { id });
    if (res?.success) { showToast('Deleted'); loadHolidays(); }
    else showToast(res?.message || 'Error', 'error');
}

// ── LEAVE BALANCE ─────────────────────────────────────────
// Fix BUG-20: Accept a year parameter so admins can view historical balances.
async function loadBalance(year) {
    // Fall back to current year if none provided or no selector exists
    if (!year) {
        const sel = document.getElementById('lb-year');
        year = sel ? parseInt(sel.value) : new Date().getFullYear();
    }
    const data  = await api('/api/leave.php', { action: 'balance', year });
    const tbody = document.getElementById('lb-tbody');
    if (!tbody) return;
    if (!data?.success || !data.rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No balance records found</td></tr>';
        return;
    }
    tbody.innerHTML = data.rows.map(r => `
        <tr>
          <td>${r.name || '—'}</td>
          <td><span class="badge bg-secondary">${r.em_code || '—'}</span></td>
          <td>${r.leave_type_name || '—'}</td>
          <td>${parseInt(r.allocated ?? r.max_days) || '—'}</td>
          <td>${parseInt(r.days_used) || 0}</td>
          <td><strong>${parseInt(r.days_remaining) || '—'}</strong></td>
        </tr>`).join('');
}

// Wire up tab load events
document.addEventListener('DOMContentLoaded', () => {
    document.querySelector('[href="#tab-types"]')?.addEventListener('shown.bs.tab', loadLT);
    document.querySelector('[href="#tab-holidays"]')?.addEventListener('shown.bs.tab', loadHolidays);
    document.querySelector('[href="#tab-balance"]')?.addEventListener('shown.bs.tab', () => loadBalance());

    // Live days preview in Apply Leave modal
    document.getElementById('lv-start')?.addEventListener('change', calcLeaveDaysPreview);
    document.getElementById('lv-end')?.addEventListener('change', calcLeaveDaysPreview);

    initActiveLeaveTab();
});

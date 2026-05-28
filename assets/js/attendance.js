// assets/js/attendance.js

// ── State ────────────────────────────────────────────────────
let allEmployees = [];   // full employee list for clock table
let todayMap     = {};   // em_code → today's attendance row

function localTodayYmd() {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
}

function extractTimeValue(value) {
    if (!value) return '';
    const str = String(value).trim();
    const match = str.match(/(\d{2}:\d{2})(?::\d{2})?$/);
    return match ? match[1] : str.substring(0, 5);
}

function computeAttendanceHours() {
    const date   = document.getElementById('att-date')?.value;
    const signIn = document.getElementById('att-in')?.value;
    const signOut= document.getElementById('att-out')?.value;
    const field  = document.getElementById('att-hours');
    if (!field) return;
    if (!date || !signIn || !signOut) {
        field.value = '—';
        return;
    }
    const start = new Date(`${date}T${signIn}:00`);
    const end   = new Date(`${date}T${signOut}:00`);
    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end <= start) {
        field.value = '—';
        return;
    }
    field.value = `${((end - start) / 3600000).toFixed(2)}h`;
}

// ── Init ─────────────────────────────────────────────────────
function updateManualEntryButtonVisibility() {
    const btn = document.getElementById('btn-att-action');
    if (!btn) return;
    const guardTab     = document.getElementById('tab-guard-att');
    const guardPane    = document.getElementById('section-guards');
    const guardTabActive = guardTab?.classList.contains('active');
    const guardPaneActive = guardPane ? guardPane.classList.contains('active') || guardPane.classList.contains('show') : false;
    btn.style.display = guardTabActive || guardPaneActive ? 'none' : '';
}

document.addEventListener('DOMContentLoaded', async () => {
    console.log('[Attendance] Page loaded, initializing...');
    // Live clock in the header
    const clk = document.getElementById('live-att-clock');
    const tickClock = () => {
        if (clk) clk.textContent = new Date().toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'medium' });
    };
    tickClock();
    setInterval(tickClock, 1000);

    // Load employee list for dropdowns
    console.log('[Attendance] Fetching active employees...');
    const empData = await api('/api/employee.php', { action: 'list', status: 'ACTIVE', employee_type: 'AGENCY' });
    if (empData?.success) {
        console.log(`[Attendance] ${empData.rows.length} employee(s) loaded.`);
        allEmployees = empData.rows;

        // Log tab filter dropdown — FIX: value must be em_id (integer) to match API filter
        const logSel = document.getElementById('filter-emp');
        empData.rows.forEach(e => {
            logSel.innerHTML += `<option value="${e.em_id}">${escHtml(e.first_name)} ${escHtml(e.last_name)} (${escHtml(e.em_code)})</option>`;
        });

        // Manual entry modal dropdown — FIX: value must be em_id for the add action
        const modalSel = document.getElementById('att-emp');
        empData.rows.forEach(e => {
            modalSel.innerHTML += `<option value="${e.em_id}">${escHtml(e.first_name)} ${escHtml(e.last_name)} (${escHtml(e.em_code)})</option>`;
        });

        // Department filter for clock table
        const deps = [...new Map(empData.rows.map(e => [e.dep_id, e.dep_name])).entries()];
        const depSel = document.getElementById('ci-filter-dep');
        deps.forEach(([id, name]) => {
            if (name) depSel.innerHTML += `<option value="${id}">${name}</option>`;
        });
    }

    await loadClockData();
    loadAttendance();

    document.getElementById('att-in')?.addEventListener('input', computeAttendanceHours);
    document.getElementById('att-out')?.addEventListener('input', computeAttendanceHours);
    document.getElementById('att-date')?.addEventListener('change', computeAttendanceHours);

    // Hide manual-entry button on Guard Attendance and keep it for Agency Attendance
    document.querySelectorAll('#attTopTabs a[data-bs-toggle="tab"]').forEach(tab => {
        tab.addEventListener('shown.bs.tab', updateManualEntryButtonVisibility);
    });
    updateManualEntryButtonVisibility();

    // Auto-refresh clock table every 60 s
    setInterval(loadClockData, 60000);
});

// ── CLOCK IN / OUT TABLE ─────────────────────────────────────

async function loadClockData() {
    console.log('[Attendance] Refreshing clock-in/out table...');
    const data = await api('/api/attendance.php', { action: 'today', employee_type: 'AGENCY' });
    todayMap = {};
    if (data?.success) {
        console.log(`[Attendance] Today's records: ${data.rows.length}`);
        data.rows.forEach(r => { todayMap[r.em_code] = r; });
    }
    renderClockTable();
}

function renderClockTable() {
    const tbody  = document.getElementById('clock-tbody');
    const search = (document.getElementById('ci-search')?.value || '').toLowerCase();
    const depId  = document.getElementById('ci-filter-dep')?.value || '';

    let rows = allEmployees;
    if (search) rows = rows.filter(e =>
        `${e.first_name} ${e.last_name}`.toLowerCase().includes(search) ||
        e.em_code.toLowerCase().includes(search)
    );
    if (depId) rows = rows.filter(e => String(e.dep_id) === depId);

    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No employees found</td></tr>';
        return;
    }

    tbody.innerHTML = rows.map(e => {
        const att = todayMap[e.em_code] || null;
        return buildClockRow(e, att);
    }).join('');

    // Attach button listeners
    tbody.querySelectorAll('[data-action="do-clockin"]').forEach(btn =>
        btn.addEventListener('click', () => doClock(btn.dataset.code, 'in', btn))
    );
    tbody.querySelectorAll('[data-action="do-clockout"]').forEach(btn =>
        btn.addEventListener('click', () => doClock(btn.dataset.code, 'out', btn))
    );
    tbody.querySelectorAll('[data-action="edit-clock-att"]').forEach(btn =>
        btn.addEventListener('click', () =>
            openEditModal(
                btn.dataset.id,
                btn.dataset.empid,
                btn.dataset.date,
                btn.dataset.in,
                btn.dataset.out,
                btn.dataset.place
            ))
    );
}

function buildClockRow(emp, att) {
    const name = `${emp.first_name} ${emp.last_name}`;
    const dep  = emp.dep_name || '—';

    let inCell, outCell, hoursCell, statusCell, actionCell;

    if (!att) {
        // Not clocked in yet
        inCell     = `<button class="btn btn-success btn-sm btn-clockin" data-action="do-clockin" data-code="${emp.em_code}"><i class="bi bi-box-arrow-in-right me-1"></i>IN</button>`;
        outCell    = `<span class="time-pending">—</span>`;
        hoursCell  = `<span class="text-muted">—</span>`;
        statusCell = `<span class="badge bg-secondary">Absent</span>`;
        actionCell = `<span class="text-muted">—</span>`;
    } else if (!att.signout_time) {
        // Clocked in, not yet out
        inCell     = `<span class="time-stamp text-success"><i class="bi bi-check-circle me-1"></i>${fmtTime(att.signin_time)}</span>`;
        outCell    = `<button class="btn btn-warning btn-sm btn-clockout" data-action="do-clockout" data-code="${emp.em_code}"><i class="bi bi-box-arrow-right me-1"></i>OUT</button>`;
        hoursCell  = `<span class="text-muted">—</span>`;
        statusCell = `<span class="badge bg-primary">In Office</span>`;
        actionCell = buildClockEditButton(att, emp);
    } else {
        // Fully clocked
        inCell     = `<span class="time-stamp text-success"><i class="bi bi-check-circle me-1"></i>${fmtTime(att.signin_time)}</span>`;
        outCell    = `<span class="time-stamp text-warning"><i class="bi bi-check-circle me-1"></i>${fmtTime(att.signout_time)}</span>`;
        const hrs  = att.working_hours ? parseFloat(att.working_hours).toFixed(1) : calcHours(att.signin_time, att.signout_time);
        hoursCell  = `<span class="fw-semibold">${hrs}h</span>`;
        statusCell = `<span class="badge bg-success">Done</span>`;
        actionCell = buildClockEditButton(att, emp);
    }

    return `<tr id="cr-${emp.em_code.replace(/[^a-z0-9]/gi,'_')}">
        <td><strong>${name}</strong></td>
        <td><span class="badge bg-secondary">${emp.em_code}</span></td>
        <td>${dep}</td>
        <td>${inCell}</td>
        <td>${outCell}</td>
        <td>${hoursCell}</td>
        <td>${statusCell}</td>
        <td>${actionCell}</td>
    </tr>`;
}

function buildClockEditButton(att, emp) {
    const place = String(att.place || '').replace(/"/g, '&quot;');
    return `<button class="btn btn-sm btn-outline-primary"
                data-action="edit-clock-att"
                data-id="${att.id}"
                data-empid="${emp.em_id}"
                data-date="${localTodayYmd()}"
                data-in="${att.signin_time || ''}"
                data-out="${att.signout_time || ''}"
                data-place="${place}">
            <i class="bi bi-pencil"></i>
        </button>`;
}

async function doClock(emCode, direction, btn) {
    console.log(`[Attendance] Clock ${direction.toUpperCase()} for employee: ${emCode}`);
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm"></span>`;

    const action = direction === 'in' ? 'clockin' : 'clockout';
    const res = await apiPost(`/api/attendance.php?action=${action}`, { em_code: emCode });

    if (res?.success) {
        console.log(`[Attendance] Clock ${direction} SUCCESS for ${emCode} at ${res.time}`);
        showFeedback(`✅ ${res.name} — ${direction === 'in' ? 'Signed IN' : 'Signed OUT'} at ${fmtTime(res.time)}`, true);
        // Update local map immediately so UI refreshes without waiting for server
        if (!todayMap[emCode]) todayMap[emCode] = { em_code: emCode, signin_time: null, signout_time: null };
        if (direction === 'in')  todayMap[emCode].signin_time  = res.time;
        if (direction === 'out') { todayMap[emCode].signout_time = res.time; todayMap[emCode].working_hours = res.hours; }

        // Rebuild just this row and flash it
        const emp  = allEmployees.find(e => e.em_code === emCode);
        const rowId = `cr-${emCode.replace(/[^a-z0-9]/gi,'_')}`;
        const oldRow = document.getElementById(rowId);
        if (oldRow && emp) {
            oldRow.outerHTML = buildClockRow(emp, todayMap[emCode]);
            const newRow = document.getElementById(rowId);
            if (newRow) {
                newRow.classList.add('row-flash');
                // Re-attach listeners for the new row's buttons
                newRow.querySelectorAll('[data-action="do-clockin"]').forEach(b =>
                    b.addEventListener('click', () => doClock(b.dataset.code, 'in', b)));
                newRow.querySelectorAll('[data-action="do-clockout"]').forEach(b =>
                    b.addEventListener('click', () => doClock(b.dataset.code, 'out', b)));
                newRow.querySelectorAll('[data-action="edit-clock-att"]').forEach(b =>
                    b.addEventListener('click', () =>
                        openEditModal(b.dataset.id, b.dataset.empid, b.dataset.date, b.dataset.in, b.dataset.out, b.dataset.place)
                    ));
            }
        }
    } else {
        console.error(`[Attendance] Clock ${direction} FAILED for ${emCode}:`, res?.message);
        btn.disabled = false;
        btn.innerHTML = direction === 'in'
            ? '<i class="bi bi-box-arrow-in-right me-1"></i>IN'
            : '<i class="bi bi-box-arrow-right me-1"></i>OUT';
        showFeedback(`❌ ${res?.message || 'Error'}`, false);
    }
}

function showFeedback(msg, ok) {
    const el = document.getElementById('ci-feedback');
    el.textContent = msg;
    // Always remove d-none first so re-triggered toasts are visible
    el.classList.remove('d-none');
    el.className = `rounded px-3 py-2 small fw-semibold ${ok ? 'feedback-ok' : 'feedback-err'}`;
    clearTimeout(el._timer);
    el._timer = setTimeout(() => el.classList.add('d-none'), 5000);
}

function calcHours(inTime, outTime) {
    if (!inTime || !outTime) return '—';
    const diff = Math.abs(new Date(outTime) - new Date(inTime)) / 3600000;
    return diff.toFixed(1);
}

// ── ATTENDANCE LOG ────────────────────────────────────────────

async function loadAttendance() {
    const from = document.getElementById('filter-from')?.value;
    const to   = document.getElementById('filter-to')?.value;
    const emp  = document.getElementById('filter-emp')?.value;
    console.log(`[Attendance] Loading log — from=${from}, to=${to}, emp=${emp}`);
    const data = await api('/api/attendance.php', { action: 'list', from, to, emp_id: emp, employee_type: 'AGENCY' });
    const tbody = document.getElementById('att-tbody');
    if (!data?.success || !data.rows.length) {
        console.log('[Attendance] No attendance log records found.');
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No records found</td></tr>';
        return;
    }
    console.log(`[Attendance] Log loaded: ${data.rows.length} record(s)`);
    tbody.innerHTML = data.rows.map(r => `
        <tr>
          <td>${r.name || '—'}</td>
          <td><span class="badge bg-secondary">${r.em_code}</span></td>
          <td>${fmtDate(r.atten_date)}</td>
          <td>${fmtTime(r.signin_time)}</td>
          <td>${r.signout_time ? fmtTime(r.signout_time) : '<span class="text-muted">—</span>'}</td>
          <td>${r.hours ? r.hours + 'h' : '—'}</td>
          <td>${r.place || '—'}</td>
          <td class="d-flex gap-1">
            <button class="btn btn-sm btn-outline-primary"
                    data-action="edit-att"
                    data-id="${r.id}" data-empid="${r.emp_id}" data-date="${r.atten_date}"
                    data-in="${r.signin_time || ''}" data-out="${r.signout_time || ''}"
                    data-place="${(r.place || '').replace(/"/g,'&quot;')}">
              <i class="bi bi-pencil"></i>
            </button>
            <button class="btn btn-sm btn-outline-danger" data-action="delete-att" data-id="${r.id}">
              <i class="bi bi-trash"></i>
            </button>
          </td>
        </tr>`).join('');

    tbody.querySelectorAll('[data-action="edit-att"]').forEach(btn =>
        btn.addEventListener('click', () =>
            openEditModal(btn.dataset.id, btn.dataset.empid, btn.dataset.date, btn.dataset.in, btn.dataset.out, btn.dataset.place)));
    tbody.querySelectorAll('[data-action="delete-att"]').forEach(btn =>
        btn.addEventListener('click', () => deleteAtt(btn.dataset.id)));
}

// ── MODALS ────────────────────────────────────────────────────

let editAttId = null;

function openAddModal() {
    editAttId = null;
    document.getElementById('attModalTitle').textContent = 'Add Attendance';
    document.getElementById('att-id').value    = '';
    document.getElementById('att-emp').value   = '';
    document.getElementById('att-emp').closest('.mb-3').style.display = '';  // show on add
    document.getElementById('att-date').value  = new Date().toISOString().split('T')[0];
    document.getElementById('att-in').value    = '08:00';
    document.getElementById('att-out').value   = '17:00';
    document.getElementById('att-place').value = '';
    computeAttendanceHours();
    openModal('attModal');
}

function openEditModal(id, empId, attenDate, signIn, signOut, place) {
    editAttId = id;
    document.getElementById('attModalTitle').textContent = 'Edit Attendance';
    document.getElementById('att-id').value   = id;
    document.getElementById('att-emp').value  = empId || '';
    document.getElementById('att-emp').closest('.mb-3').style.display = 'none'; // hide on edit
    document.getElementById('att-date').value = attenDate || '';
    document.getElementById('att-in').value   = extractTimeValue(signIn);
    document.getElementById('att-out').value  = extractTimeValue(signOut);
    document.getElementById('att-place').value = place || '';
    computeAttendanceHours();
    openModal('attModal');
}

async function saveAttendance() {
    const action = editAttId ? 'update' : 'add';
    console.log(`[Attendance] Saving attendance — action=${action}, id=${editAttId}`);
    const payload = editAttId
        ? { id: document.getElementById('att-id').value,
            atten_date:   document.getElementById('att-date').value,
            signin_time:  document.getElementById('att-in').value,
            signout_time: document.getElementById('att-out').value,
            place:        document.getElementById('att-place').value }
        : { emp_id:       document.getElementById('att-emp').value,
            atten_date:   document.getElementById('att-date').value,
            signin_time:  document.getElementById('att-in').value,
            signout_time: document.getElementById('att-out').value,
            place:        document.getElementById('att-place').value };

    const res = await apiPost(`/api/attendance.php?action=${action}`, payload);
    if (res?.success) {
        console.log('[Attendance] Saved successfully.');
        showToast('Saved');
        closeModal('attModal');
        loadAttendance();
        loadClockData(); // refresh clock table too
        if (typeof loadGuardLog === 'function') loadGuardLog();
        if (typeof loadClientRoster === 'function') loadClientRoster();
        if (typeof loadClientLog === 'function') loadClientLog();
    } else {
        console.error('[Attendance] Save failed:', res?.message);
        showToast(res?.message || 'Error', 'error');
    }
}

async function deleteAtt(id) {
    console.log(`[Attendance] Deleting attendance record ID: ${id}`);
    if (!await confirmDelete()) return;
    const res = await apiPost('/api/attendance.php?action=delete', { id });
    if (res?.success) { showToast('Deleted'); loadAttendance(); loadClockData(); }
    else showToast('Delete failed', 'error');
}

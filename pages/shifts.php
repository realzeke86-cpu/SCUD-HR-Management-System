<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
// SEC-FIX CODE-01: Server-side role check
$_pageRole = $_SESSION['user']['role'] ?? '';
if (!in_array($_pageRole, ['ADMIN', 'SUPER ADMIN', 'ADMIN HR', 'OPERATION SUPERVISOR'])) {
    redirectWithContext(appPath('/pages/dashboard.php'));
}
$pageTitle = 'Shift Scheduling';
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="page-header">
  <div>
    <div class="module-badge"><i class="bi bi-calendar-week"></i> Module 3 — Shift Scheduling</div>
  </div>
  <div id="shift-tab-actions"></div>
</div>

<ul class="nav nav-tabs mb-3 sidebar-driven-tabs">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-schedules" onclick="setShiftActions('schedules')"><i class="bi bi-clock-history me-1"></i>Shift Schedules</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-assignments" onclick="setShiftActions('assignments')"><i class="bi bi-person-lines-fill me-1"></i>Assignments</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-replacements" onclick="setShiftActions('replacements')"><i class="bi bi-arrow-left-right me-1"></i>Replacements</a></li>
</ul>

<div class="tab-content">
  <!-- ── SCHEDULES ─────────────────────────────────────── -->
  <div class="tab-pane fade show active" id="tab-schedules">
    <div class="card"><div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead><tr><th>Shift Name</th><th>Type</th><th>Start Time</th><th>End Time</th><th>Break (min)</th><th>Work Days</th><th>Actions</th></tr></thead>
        <tbody id="shift-tbody"><tr><td colspan="7" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div>

  </div>

  <!-- ── ASSIGNMENTS ───────────────────────────────────── -->
  <div class="tab-pane fade" id="tab-assignments">
    <div class="filter-bar">
      <input type="text" id="filter-search" class="form-control form-control-sm" style="width:200px" placeholder="Search employee…" oninput="loadAssignments()">
      <select id="filter-shift" class="form-select form-select-sm" style="width:180px" onchange="loadAssignments()">
        <option value="">All Shifts</option>
      </select>
    </div>
    <div class="card"><div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead><tr><th>Employee</th><th>Department</th><th>Shift</th><th>Effective Date</th><th>End Date</th><th>Actions</th></tr></thead>
        <tbody id="assign-tbody"><tr><td colspan="6" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div>
  </div>

  <!-- ── REPLACEMENTS ──────────────────────────────────── -->
  <div class="tab-pane fade" id="tab-replacements">
    <div class="filter-bar mb-3">
      <input type="date" id="rep-filter-date" class="form-control form-control-sm" style="width:160px" value="<?= date('Y-m-d') ?>">
      <select id="rep-filter-status" class="form-select form-select-sm" style="width:160px" onchange="loadReplacements()">
        <option value="">All Status</option>
        <option value="Pending">Pending</option>
        <option value="Approved">Approved</option>
        <option value="Rejected">Rejected</option>
      </select>
      <button class="btn btn-sm btn-secondary" onclick="loadReplacements()"><i class="bi bi-search me-1"></i>Filter</button>
    </div>
    <div class="card"><div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead><tr><th>Absent Guard</th><th>Replacement Guard</th><th>Shift</th><th>Date</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody id="rep-tbody"><tr><td colspan="7" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div>
  </div>

</div><!-- /tab-content -->

<!-- Shift Modal -->
<div class="modal fade" id="shiftModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="shiftModalTitle">Add Shift</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="shift-id">
      <div class="mb-3"><label class="form-label">Shift Name</label><input type="text" id="shift-name" class="form-control" placeholder="e.g. Morning Shift"></div>
      <div class="mb-3">
        <label class="form-label">Shift Type</label>
        <select id="shift-type" class="form-select">
          <option value="MORNING">🌅 Morning</option>
          <option value="NIGHT">🌙 Night</option>
          <option value="FLEXIBLE" selected>🔄 Flexible</option>
        </select>
      </div>
      <div class="row g-2">
        <div class="col-6"><label class="form-label">Start Time</label><input type="time" id="shift-start" class="form-control"></div>
        <div class="col-6"><label class="form-label">End Time</label><input type="time" id="shift-end" class="form-control"></div>
      </div>
      <div class="mb-3 mt-2"><label class="form-label">Break Duration (minutes)</label><input type="number" id="shift-break" class="form-control" value="60" min="0"></div>
      <div class="mb-3">
        <label class="form-label">Work Days</label>
        <input type="text" class="form-control" value="Mon,Tue,Wed,Thu,Fri,Sat" readonly>
        <input type="hidden" id="shift-work-days" value="Mon,Tue,Wed,Thu,Fri,Sat">
        <div class="form-text">Shift schedules are fixed to 6 days per week.</div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveShift()">Save</button>
    </div>
  </div></div>
</div>

<!-- Assign Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Assign Shift</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Employee</label><select id="as-emp" class="form-select"><option value="">— Select Employee —</option></select></div>
      <div class="mb-3"><label class="form-label">Shift</label><select id="as-shift" class="form-select"><option value="">— Select Shift —</option></select></div>
      <div class="row g-2">
        <div class="col-6"><label class="form-label">Effective Date</label><input type="date" id="as-start" class="form-control"></div>
        <div class="col-6"><label class="form-label">End Date <span class="text-muted">(optional)</span></label><input type="date" id="as-end" class="form-control"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveAssign()">Save</button>
    </div>
  </div></div>
</div>

<script>
const shiftActionBtns = {
  schedules:    `<button class="btn btn-primary btn-sm" onclick="openAddShift()"><i class="bi bi-plus-lg me-1"></i>Add Shift</button>`,
  assignments:  `<button class="btn btn-primary btn-sm" onclick="openAddAssign()"><i class="bi bi-plus-lg me-1"></i>Assign Shift</button>`,
  replacements: `<button class="btn btn-primary btn-sm" onclick="openAddReplacement()"><i class="bi bi-plus-lg me-1"></i>Log Replacement</button>`,
};
function setShiftActions(tab) { document.getElementById('shift-tab-actions').innerHTML = shiftActionBtns[tab] || ''; }

document.addEventListener('DOMContentLoaded', async () => {
  setShiftActions('schedules');
  loadShifts();
  document.querySelector('[href="#tab-assignments"]')?.addEventListener('shown.bs.tab', loadAssignments);

  const emp = await api('/api/employee.php', { action: 'list', status: 'ACTIVE' });
  if (emp?.success) emp.rows.forEach(e => {
    const opt = `<option value="${e.em_id}">${e.first_name} ${e.last_name}</option>`;
    document.getElementById('as-emp').innerHTML += opt;
    document.getElementById('rep-absent').innerHTML += opt;
    document.getElementById('rep-replacement').innerHTML += opt;
  });

  const shifts = await api('/api/shifts.php', { action: 'list' });
  if (shifts?.success) shifts.rows.forEach(s => {
    const o = `<option value="${s.id}">${s.shift_name}</option>`;
    document.getElementById('as-shift').innerHTML += o;
    document.getElementById('filter-shift').innerHTML += o;
    document.getElementById('rep-shift').innerHTML += o;
  });
  const targetHash = window.location.hash;
  if (targetHash) {
    const tabLink = document.querySelector(`[href="${targetHash}"]`);
    if (tabLink && window.bootstrap?.Tab) {
      const tab = new bootstrap.Tab(tabLink);
      tab.show();
    }
  }
});

async function loadShifts() {
  const d = await api('/api/shifts.php', { action: 'list' });
  const tb = document.getElementById('shift-tbody');
  if (!d?.success || !d.rows.length) { tb.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No shifts defined</td></tr>'; return; }
  const typeIcon = { MORNING: '🌅', NIGHT: '🌙', FLEXIBLE: '🔄' };
  tb.innerHTML = d.rows.map(r => `<tr>
    <td><strong>${r.shift_name}</strong></td>
    <td><span class="badge bg-${r.shift_type==='MORNING'?'warning text-dark':r.shift_type==='NIGHT'?'dark':'secondary'}">${typeIcon[r.shift_type]||''} ${r.shift_type||'—'}</span></td>
    <td>${r.start_time ? fmtTime(r.start_time) : '—'}</td><td>${r.end_time ? fmtTime(r.end_time) : '—'}</td>
    <td>${r.break_minutes ?? '—'}</td><td><span class="text-muted small">${r.work_days || 'Mon,Tue,Wed,Thu,Fri,Sat'}</span></td>
    <td class="d-flex gap-1">
      <button class="btn btn-sm btn-outline-primary" onclick="editShift(${r.id})"><i class="bi bi-pencil"></i></button>
      <button class="btn btn-sm btn-outline-danger" onclick="deleteShift(${r.id})"><i class="bi bi-trash"></i></button>
    </td>
  </tr>`).join('');
}
function openAddShift() {
  document.getElementById('shift-id').value = '';
  document.getElementById('shift-name').value = '';
  document.getElementById('shift-type').value = 'MORNING';
  document.getElementById('shift-start').value = '06:00';
  document.getElementById('shift-end').value = '18:00';
  document.getElementById('shift-break').value = '60';
  document.getElementById('shift-work-days').value = 'Mon,Tue,Wed,Thu,Fri,Sat';
  document.getElementById('shiftModalTitle').textContent = 'Add Shift';
  openModal('shiftModal');
}

function applyShiftTypeDefaults() {
  const type = document.getElementById('shift-type').value;
  if (type === 'MORNING') {
    document.getElementById('shift-start').value = '06:00';
    document.getElementById('shift-end').value = '18:00';
  } else if (type === 'NIGHT') {
    document.getElementById('shift-start').value = '18:00';
    document.getElementById('shift-end').value = '06:00';
  }
}
async function editShift(id) {
  const d = await api('/api/shifts.php', { action: 'get', id });
  if (!d?.success) { showToast('Failed to load shift', 'error'); return; }
  const r = d.row;
  document.getElementById('shift-id').value = r.id;
  document.getElementById('shift-name').value = r.shift_name;
  document.getElementById('shift-type').value = r.shift_type || 'FLEXIBLE';
  document.getElementById('shift-start').value = r.start_time ? r.start_time.slice(0, 5) : '';
  document.getElementById('shift-end').value = r.end_time ? r.end_time.slice(0, 5) : '';
  document.getElementById('shift-break').value = r.break_minutes ?? 60;
  document.getElementById('shift-work-days').value = 'Mon,Tue,Wed,Thu,Fri,Sat';
  document.getElementById('shiftModalTitle').textContent = 'Edit Shift';
  openModal('shiftModal');
}
async function saveShift() {
  const id = document.getElementById('shift-id').value;
  const payload = { id, shift_name: document.getElementById('shift-name').value.trim(), shift_type: document.getElementById('shift-type').value, start_time: document.getElementById('shift-start').value, end_time: document.getElementById('shift-end').value, break_minutes: document.getElementById('shift-break').value, work_days: 'Mon,Tue,Wed,Thu,Fri,Sat' };
  if (!payload.shift_name) { showToast('Shift name is required', 'error'); return; }
  if (!payload.start_time || !payload.end_time) { showToast('Start and end times are required', 'error'); return; }
  const r = await apiPost(`/api/shifts.php?action=${id ? 'update' : 'add'}`, payload);
  if (r?.success) { showToast('Shift saved'); closeModal('shiftModal'); loadShifts(); } else showToast(r?.message || 'Error', 'error');
}
async function deleteShift(id) {
  if (!await confirmDelete('Delete this shift?')) return;
  const r = await apiPost('/api/shifts.php?action=delete', { id });
  if (r?.success) { showToast('Deleted'); loadShifts(); }
}

document.getElementById('shift-type')?.addEventListener('change', applyShiftTypeDefaults);

async function loadAssignments() {
  const search = document.getElementById('filter-search').value;
  const shift  = document.getElementById('filter-shift').value;
  const d = await api('/api/shifts.php', { action: 'assign_list', search, shift_id: shift });
  const tb = document.getElementById('assign-tbody');
  if (!d?.success || !d.rows.length) { tb.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No assignments found</td></tr>'; return; }
  tb.innerHTML = d.rows.map(r => `<tr>
    <td><strong>${r.emp_name}</strong></td><td>${r.dep_name || '—'}</td>
    <td><span class="badge bg-primary">${r.shift_name}</span></td>
    <td>${fmtDate(r.effective_date)}</td><td>${r.end_date ? fmtDate(r.end_date) : '<span class="text-muted">—</span>'}</td>
    <td><button class="btn btn-sm btn-outline-danger" onclick="deleteAssign(${r.id})"><i class="bi bi-trash"></i></button></td>
  </tr>`).join('');
}
function openAddAssign() {
  document.getElementById('as-emp').value = '';
  document.getElementById('as-shift').value = '';
  document.getElementById('as-start').value = new Date().toISOString().split('T')[0];
  document.getElementById('as-end').value = '';
  openModal('assignModal');
}
async function saveAssign() {
  const payload = { em_id: document.getElementById('as-emp').value, shift_id: document.getElementById('as-shift').value, effective_date: document.getElementById('as-start').value, end_date: document.getElementById('as-end').value };
  if (!payload.em_id || !payload.shift_id || !payload.effective_date) { showToast('Employee, shift and date required', 'error'); return; }
  const r = await apiPost('/api/shifts.php?action=assign', payload);
  if (r?.success) { showToast('Shift assigned'); closeModal('assignModal'); loadAssignments(); } else showToast(r?.message || 'Error', 'error');
}
async function deleteAssign(id) {
  if (!await confirmDelete('Remove this assignment?')) return;
  const r = await apiPost('/api/shifts.php?action=delete_assign', { id });
  if (r?.success) { showToast('Removed'); loadAssignments(); }
}

// ── REPLACEMENTS ──────────────────────────────────────────
async function loadReplacements() {
  const date   = document.getElementById('rep-filter-date').value;
  const status = document.getElementById('rep-filter-status').value;
  const data   = await api(`/api/shifts.php?action=list_replacements&date=${date}&status=${encodeURIComponent(status)}`);
  const tbody  = document.getElementById('rep-tbody');
  if (!data?.success || !data.rows?.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No replacements found.</td></tr>'; return;
  }
  tbody.innerHTML = data.rows.map(r => `
    <tr>
      <td>${r.absent_name}</td>
      <td>${r.replacement_name}</td>
      <td>${r.shift_name}</td>
      <td>${r.date}</td>
      <td>${r.reason || '—'}</td>
      <td><span class="badge bg-${r.status==='Approved'?'success':r.status==='Rejected'?'danger':'warning'} text-white">${r.status}</span></td>
      <td>
        ${r.status==='Pending'?`<button class="btn btn-xs btn-outline-success me-1" onclick="approveReplacement(${r.id})">Approve</button><button class="btn btn-xs btn-outline-danger" onclick="rejectReplacement(${r.id})">Reject</button>`:''}
        <button class="btn btn-xs btn-outline-secondary ms-1" onclick="deleteReplacement(${r.id})"><i class="bi bi-trash"></i></button>
      </td>
    </tr>`).join('');
}
function openAddReplacement() { document.getElementById('rep-absent').value=''; document.getElementById('rep-replacement').value=''; document.getElementById('rep-shift').value=''; document.getElementById('rep-date').value=new Date().toISOString().slice(0,10); document.getElementById('rep-reason').value=''; openModal('replacementModal'); }
async function saveReplacement() {
  const payload = { absent_em_id: document.getElementById('rep-absent').value, replacement_em_id: document.getElementById('rep-replacement').value, shift_id: document.getElementById('rep-shift').value, date: document.getElementById('rep-date').value, reason: document.getElementById('rep-reason').value };
  if (!payload.absent_em_id || !payload.replacement_em_id || !payload.shift_id || !payload.date) { showToast('All fields except reason are required', 'error'); return; }
  const r = await apiPost('/api/shifts.php?action=add_replacement', payload);
  if (r?.success) { showToast('Replacement logged'); closeModal('replacementModal'); loadReplacements(); } else showToast(r?.message || 'Error', 'error');
}
async function approveReplacement(id) { const r = await apiPost('/api/shifts.php?action=update_replacement_status', { id, status: 'Approved' }); if (r?.success) { showToast('Approved'); loadReplacements(); } }
async function rejectReplacement(id)  { const r = await apiPost('/api/shifts.php?action=update_replacement_status', { id, status: 'Rejected' }); if (r?.success) { showToast('Rejected'); loadReplacements(); } }
async function deleteReplacement(id)  { if (!await confirmDelete('Delete this replacement record?')) return; const r = await apiPost('/api/shifts.php?action=delete_replacement', { id }); if (r?.success) { showToast('Deleted'); loadReplacements(); } }

document.querySelector('[href="#tab-replacements"]')?.addEventListener('shown.bs.tab', loadReplacements);

</script>

<!-- Replacement Modal -->
<div class="modal fade" id="replacementModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Log Replacement</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Absent Guard</label><select id="rep-absent" class="form-select"><option value="">— Select Guard —</option></select></div>
      <div class="mb-3"><label class="form-label">Replacement Guard</label><select id="rep-replacement" class="form-select"><option value="">— Select Guard —</option></select></div>
      <div class="mb-3"><label class="form-label">Shift</label><select id="rep-shift" class="form-select"><option value="">— Select Shift —</option></select></div>
      <div class="mb-3"><label class="form-label">Date</label><input type="date" id="rep-date" class="form-control"></div>
      <div class="mb-3"><label class="form-label">Reason <span class="text-muted">(optional)</span></label><input type="text" id="rep-reason" class="form-control" placeholder="e.g. Sick leave, emergency"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveReplacement()">Save</button>
    </div>
  </div></div>
</div>

<?php include __DIR__ . '/../components/footer.php'; ?>

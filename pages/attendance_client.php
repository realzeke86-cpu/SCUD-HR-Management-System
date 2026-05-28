<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
if (!isClientUser()) {
    redirectWithContext(appPath('/pages/dashboard.php'));
}
$pageTitle = 'Client Attendance';
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="page-header">
  <div>
    <div class="module-badge"><i class="bi bi-building-check"></i> Client Attendance Portal</div>
  </div>
  <div class="text-muted small">Use this page to time in and time out deployed guards for your site.</div>
</div>

<ul class="nav nav-tabs mb-3 sidebar-driven-tabs">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-client-today"><i class="bi bi-clock-history me-1"></i>Today's Guards</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-client-deployed"><i class="bi bi-shield-shaded me-1"></i>Deployed Guards</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-client-schedule"><i class="bi bi-calendar-check me-1"></i>Guard Shift Schedule</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-client-log"><i class="bi bi-list-check me-1"></i>Attendance Log</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-client-matrix"><i class="bi bi-grid-3x3-gap me-1"></i>Attendance Matrix</a></li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="tab-client-today">
    <div class="filter-bar mb-3">
      <input type="date" id="client-roster-date" class="form-control form-control-sm" style="width:160px" value="<?= date('Y-m-d') ?>">
      <button class="btn btn-sm btn-secondary" id="btn-refresh-client-roster"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</button>
    </div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Guard</th><th>Code</th><th>Post</th><th>Time In</th><th>Time Out</th><th>Hours</th><th>Action</th></tr></thead>
        <tbody id="client-roster-tbody"><tr><td colspan="7" class="text-center py-4 text-muted">Loading...</td></tr></tbody>
      </table>
    </div></div></div>
  </div>

  <div class="tab-pane fade" id="tab-client-deployed">
    <div class="filter-bar mb-3">
      <input type="text" id="deployed-guards-search" class="form-control form-control-sm" style="width:250px" placeholder="Search guard name, code, or post...">
      <button class="btn btn-sm btn-secondary" id="btn-refresh-deployed-guards"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</button>
    </div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Guard</th><th>Code</th><th>Post</th><th>Deployed Since</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody id="deployed-guards-tbody"><tr><td colspan="6" class="text-center py-4 text-muted">Loading...</td></tr></tbody>
      </table>
    </div></div></div>
  </div>

  <div class="tab-pane fade" id="tab-client-schedule">
    <div class="filter-bar mb-3">
      <input type="date" id="client-schedule-date" class="form-control form-control-sm" style="width:160px" value="<?= date('Y-m-d') ?>">
      <button class="btn btn-sm btn-secondary" id="btn-refresh-client-schedule"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</button>
      <button class="btn btn-sm btn-outline-primary ms-2" onclick="openClientShiftManageModal()"><i class="bi bi-gear me-1"></i>Manage Shifts</button>
      <span class="text-muted small ms-3">Only guards currently deployed to your site are shown.</span>
    </div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Guard</th><th>Code</th><th>Post</th><th>Shift</th><th>Start</th><th>End</th><th>Action</th></tr></thead>
        <tbody id="client-schedule-tbody"><tr><td colspan="7" class="text-center py-4 text-muted">Loading...</td></tr></tbody>
      </table>
    </div></div></div>
    <div class="card mt-3"><div class="card-body">
      <div class="d-flex flex-column flex-md-row align-items-start gap-2 mb-3">
        <label class="form-label mb-0 fw-semibold">Week of:</label>
        <input type="date" id="client-weekly-date" class="form-control form-control-sm" style="width:165px" value="<?= date('Y-m-d', strtotime('monday this week')) ?>">
        <select id="client-weekly-post" class="form-select form-select-sm" style="width:220px">
          <option value="">— Select Post —</option>
        </select>
        <select id="client-weekly-guard-a" class="form-select form-select-sm" style="width:220px" onchange="updateClientWeeklyAssignState()">
          <option value="">— Guard A —</option>
        </select>
        <select id="client-weekly-guard-b" class="form-select form-select-sm" style="width:220px" onchange="updateClientWeeklyAssignState()">
          <option value="">— Guard B —</option>
        </select>
        <button type="button" id="client-weekly-assign-btn" class="btn btn-sm btn-primary" onclick="assignClientWeeklyRotation()" disabled>Assign</button>
        <button type="button" id="client-weekly-clear-btn" class="btn btn-sm btn-outline-danger" onclick="clearClientWeeklySchedule()">Clear Week</button>
      </div>
      <div id="client-weekly-info-bar" class="alert alert-info py-2 small mb-3 d-none"></div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Guard Code</th><th>Guard Name</th><th>Shift</th><th>Type</th><th>Time</th><th>Post</th><th>Week Of</th><th>Actions</th></tr></thead>
          <tbody id="client-weekly-tbody"><tr><td colspan="8" class="text-center py-4 text-muted">Select a week, post, and guard pair then click Assign to create the weekly rotation.</td></tr></tbody>
        </table>
      </div>
    </div></div>
  </div>

  <div class="tab-pane fade" id="tab-client-log">
    <div class="filter-bar mb-3">
      <input type="date" id="client-log-from" class="form-control form-control-sm" style="width:150px" value="<?= date('Y-m-01') ?>">
      <span class="text-muted small">to</span>
      <input type="date" id="client-log-to" class="form-control form-control-sm" style="width:150px" value="<?= date('Y-m-d') ?>">
      <button class="btn btn-sm btn-secondary" id="btn-filter-client-log"><i class="bi bi-search me-1"></i>Filter</button>
    </div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Guard</th><th>Code</th><th>Date</th><th>Time In</th><th>Time Out</th><th>Hours</th><th>Post</th><th>Source</th></tr></thead>
        <tbody id="client-log-tbody"><tr><td colspan="8" class="text-center py-4 text-muted">Loading...</td></tr></tbody>
      </table>
    </div></div></div>
  </div>

  <div class="tab-pane fade" id="tab-client-matrix">
    <div class="card">
      <div class="card-header d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2">
        <div>
          <strong><i class="bi bi-grid-3x3-gap me-2"></i>Monthly Attendance Matrix</strong>
          <div class="text-muted small">Monthly view of your deployed guards with present, absent, leave, and holiday marks.</div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <input type="month" id="client-matrix-month" class="form-control form-control-sm" style="width:170px" value="<?= date('Y-m') ?>">
          <input type="text" id="client-matrix-search" class="form-control form-control-sm" style="width:220px" placeholder="Search guard, code, or post...">
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 client-matrix-table">
            <thead id="client-matrix-head">
              <tr><th>Guard</th><th>Code</th><th>Post</th><th class="text-center">P</th><th class="text-center">A</th><th class="text-center">L</th><th class="text-center">H</th><th>Loading...</th></tr>
            </thead>
            <tbody id="client-matrix-tbody"><tr><td colspan="8" class="text-center py-4 text-muted">Open this tab to load the attendance matrix.</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="guardProfileModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
    <div class="eprof-header">
      <div class="eprof-avatar" id="gprofAvatar">?</div>
      <div class="eprof-header-info">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h5 class="eprof-fullname mb-0" id="gprofName">Guard Profile</h5>
          <span id="gprofBadge"></span>
        </div>
        <div class="eprof-meta">
          <span id="gprofCode"></span>
          <span id="gprofType"></span>
          <span id="gprofStatus"></span>
        </div>
      </div>
      <button class="btn-close ms-auto" data-bs-dismiss="modal"></button>
    </div>
    <div class="eprof-tabs-bar">
      <ul class="nav nav-tabs eprof-subtabs" id="gprof-subtabs">
        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#gptab-personal"><i class="bi bi-person-vcard me-1"></i>Personal Info</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#gptab-employment"><i class="bi bi-briefcase me-1"></i>Employment History</a></li>
      </ul>
    </div>
    <div class="modal-body eprof-body">
      <div class="tab-content">
        <div class="tab-pane fade show active" id="gptab-personal">
          <div id="guard-profile-content" class="row g-3">
            <div class="col-12 text-center py-4 text-muted">
              <span class="spinner-border spinner-border-sm me-2"></span>Loading profile...
            </div>
          </div>
        </div>
        <div class="tab-pane fade" id="gptab-employment">
          <div id="guard-profile-history-list" class="py-2">
            <p class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading employment history...</p>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-footer py-2">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
    </div>
  </div></div>
</div>

<style>
.eprof-divider { font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:2px; color:var(--gold); border-bottom:1px solid var(--navy-border); padding-bottom:6px; margin-bottom:0; }
.eprof-header { display:flex; align-items:center; gap:16px; padding:20px 24px 0; background:var(--navy-mid); border-bottom:none; }
.eprof-avatar { width:52px; height:52px; border-radius:14px; flex-shrink:0; background:linear-gradient(135deg, var(--gold-light), var(--gold)); color:var(--navy); font-size:20px; font-weight:700; display:flex; align-items:center; justify-content:center; letter-spacing:1px; }
.eprof-header-info { flex:1; min-width:0; }
.eprof-fullname { font-size:18px; font-weight:700; color:var(--cream); letter-spacing:.3px; }
.eprof-meta { display:flex; align-items:center; gap:10px; margin-top:4px; flex-wrap:wrap; font-size:12px; color:var(--cream-dim); }
.eprof-meta span:not(:empty)::before { content:''; }
.eprof-meta span + span:not(:empty) { padding-left:10px; border-left:1px solid var(--navy-border); }
.eprof-tabs-bar { padding:0 24px; background:var(--navy-mid); border-bottom:1px solid var(--navy-border); }
.eprof-tabs-bar .nav-tabs { border-bottom:none !important; margin-bottom:0 !important; }
.eprof-body { padding:20px 24px !important; }
</style>

<div class="modal fade" id="clientAttEditModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Edit Attendance</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="client-att-id">
      <input type="hidden" id="client-att-emp-id">
      <div class="mb-3">
        <label class="form-label">Guard</label>
        <input type="text" id="client-att-name" class="form-control" readonly>
      </div>
      <div class="mb-3">
        <label class="form-label">Date</label>
        <input type="date" id="client-att-date" class="form-control">
      </div>
      <div class="row g-2">
        <div class="col-6">
          <label class="form-label">Time In</label>
          <input type="time" id="client-att-in" class="form-control">
        </div>
        <div class="col-6">
          <label class="form-label">Time Out</label>
          <input type="time" id="client-att-out" class="form-control">
        </div>
      </div>
      <div class="row g-2 mt-3">
        <div class="col-4">
          <label class="form-label">Hours</label>
          <input type="text" id="client-att-hours" class="form-control" readonly placeholder="—">
        </div>
        <div class="col-4">
          <label class="form-label">Late</label>
          <input type="text" id="client-att-late" class="form-control" readonly placeholder="—">
        </div>
        <div class="col-4">
          <label class="form-label">OT</label>
          <input type="text" id="client-att-ot" class="form-control" readonly placeholder="—">
        </div>
      </div>
      <div class="mt-3">
        <label class="form-label">Post</label>
        <input type="text" id="client-att-post" class="form-control" readonly>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" id="btn-save-client-att">Save</button>
    </div>
  </div></div>
</div>

<div class="modal fade" id="clientShiftAssignModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Assign Guard Shift</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="client-shift-emp-id">
      <div class="mb-3">
        <label class="form-label">Guard</label>
        <input type="text" id="client-shift-name" class="form-control" readonly>
      </div>
      <div class="row g-2">
        <div class="col-6">
          <label class="form-label">Date</label>
          <input type="date" id="client-shift-date" class="form-control">
        </div>
        <div class="col-6">
          <label class="form-label">Post</label>
          <input type="text" id="client-shift-post" class="form-control" readonly>
        </div>
      </div>
      <div class="mb-3 mt-3">
        <label class="form-label">Shift</label>
        <select id="client-shift-select" class="form-select">
          <option value="">Select a shift</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" id="btn-save-client-shift">Save Shift</button>
    </div>
  </div></div>
</div>

<div class="modal fade" id="clientShiftManageModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Manage Shift Schedules</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <div class="d-flex justify-content-between mb-3">
        <h6>Your Shift Schedules</h6>
        <button class="btn btn-sm btn-primary" onclick="openClientShiftAddModal()"><i class="bi bi-plus-lg me-1"></i>Add Shift</button>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-hover">
          <thead><tr><th>Name</th><th>Start</th><th>End</th><th>Break</th><th>Work Days</th><th>Actions</th></tr></thead>
          <tbody id="client-shift-tbody"><tr><td colspan="6" class="text-center py-4 text-muted">Loading...</td></tr></tbody>
        </table>
      </div>
    </div>
  </div></div>
</div>

<div class="modal fade" id="clientShiftEditModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title" id="clientShiftEditTitle">Add Shift</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="client-shift-edit-id">
      <div class="mb-3">
        <label class="form-label">Shift Name</label>
        <input type="text" id="client-shift-edit-name" class="form-control" required>
      </div>
      <div class="row g-2">
        <div class="col-6">
          <label class="form-label">Start Time</label>
          <input type="time" id="client-shift-edit-start" class="form-control" required>
        </div>
        <div class="col-6">
          <label class="form-label">End Time</label>
          <input type="time" id="client-shift-edit-end" class="form-control" required>
        </div>
      </div>
      <div class="row g-2 mt-2">
        <div class="col-6">
          <label class="form-label">Break Minutes</label>
          <input type="number" id="client-shift-edit-break" class="form-control" min="0" value="0">
        </div>
        <div class="col-6">
          <label class="form-label">Work Days</label>
          <input type="text" id="client-shift-edit-days" class="form-control" placeholder="Mon,Tue,Wed,Thu,Fri" required>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" id="btn-save-client-shift-edit">Save</button>
    </div>
  </div></div>
</div>

<style>
.client-matrix-table th,.client-matrix-table td{white-space:nowrap;}
.client-matrix-day{min-width:34px;text-align:center;font-weight:700;font-size:12px;}
.client-matrix-mark{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;background:#f3f4f6;color:#6b7280;font-weight:700;}
.client-matrix-mark.mark-p{background:rgba(25,135,84,.12);color:#198754;}
.client-matrix-mark.mark-a{background:rgba(220,53,69,.12);color:#dc3545;}
.client-matrix-mark.mark-l{background:rgba(13,110,253,.12);color:#0d6efd;}
.client-matrix-mark.mark-h{background:rgba(255,193,7,.18);color:#8a6d00;}
</style>

<script>
function clientExtractTime(value) {
  if (!value) return '';
  const str = String(value).trim();
  const match = str.match(/(\d{2}:\d{2})(?::\d{2})?$/);
  return match ? match[1] : str.substring(0, 5);
}

async function loadClientRoster() {
  const date = document.getElementById('client-roster-date').value;
  const now = new Date();
  const todayLocal = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
  const isToday = date === todayLocal;
  const tbody = document.getElementById('client-roster-tbody');
  tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Loading...</td></tr>';
  const data = await api('/api/attendance.php', { action: 'client_roster', date });
  if (!data?.success) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-danger">${escHtml(data?.message || 'Failed to load guards')}</td></tr>`;
    return;
  }
  if (!data.rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No active deployed guards found for this date.</td></tr>';
    return;
  }
  tbody.innerHTML = data.rows.map(r => {
    const dayNames = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
    const rosterDate = new Date(`${date}T00:00:00`);
    const dayName = dayNames[rosterDate.getDay()];
    const shiftDays = String(r.work_days || 'Mon,Tue,Wed,Thu,Fri,Sat').split(',').map(s => s.trim()).filter(Boolean);
    const isScheduledDay = shiftDays.includes(dayName);
    const hasShift = !!r.shift_name;
    const canClockIn = !r.signin_time && hasShift && isScheduledDay;
    const canClockOut = !!r.signin_time && !r.signout_time;
    const editBtn = r.attendance_id
      ? `<button class="btn btn-sm btn-outline-primary" onclick="openClientEditModal(${r.attendance_id}, ${r.em_id}, '${escJs(r.name)}', '${date}', '${r.signin_time || ''}', '${r.signout_time || ''}', '${escJs(r.post_location || '')}')"><i class="bi bi-pencil"></i></button>`
      : '';
    const actionBtn = !isToday
      ? (editBtn || `<span class="badge bg-secondary">View Only</span>`)
      : !hasShift
        ? `<span class="badge bg-secondary">No Shift Assigned</span>${editBtn ? ` <span class="ms-1">${editBtn}</span>` : ''}`
        : !isScheduledDay && !r.signin_time
          ? `<span class="badge bg-warning text-dark">Off Schedule</span>${editBtn ? ` <span class="ms-1">${editBtn}</span>` : ''}`
          : canClockIn
            ? `<button class="btn btn-sm btn-primary" onclick="clientClock('clockin', ${r.em_id})"><i class="bi bi-box-arrow-in-right me-1"></i>Time In</button>${editBtn ? ` <span class="ms-1">${editBtn}</span>` : ''}`
            : canClockOut
              ? `<button class="btn btn-sm btn-outline-success" onclick="clientClock('clockout', ${r.em_id})"><i class="bi bi-box-arrow-right me-1"></i>Time Out</button>${editBtn ? ` <span class="ms-1">${editBtn}</span>` : ''}`
              : `<span class="badge bg-success">Complete</span>${editBtn ? ` <span class="ms-1">${editBtn}</span>` : ''}`;
    return `<tr>
      <td>${escHtml(r.name)}</td>
      <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
      <td>${escHtml(r.post_location || '—')}</td>
      <td>${r.signin_time ? fmtTime(r.signin_time) : '<span class="text-muted">—</span>'}</td>
      <td>${r.signout_time ? fmtTime(r.signout_time) : '<span class="text-muted">—</span>'}</td>
      <td>${r.working_hours ?? '—'}</td>
      <td><div class="d-flex gap-1">${actionBtn}<button class="btn btn-sm btn-outline-info" onclick="viewGuardProfile(${r.em_id})" title="View Profile"><i class="bi bi-person-circle"></i></button></div></td>
    </tr>`;
  }).join('');
}

let clientShiftInfo = null;

function openClientEditModal(id, empId, name, date, signIn, signOut, post) {
  document.getElementById('client-att-id').value = id;
  document.getElementById('client-att-emp-id').value = empId;
  document.getElementById('client-att-name').value = name || '';
  document.getElementById('client-att-date').value = date || '';
  document.getElementById('client-att-in').value = clientExtractTime(signIn);
  document.getElementById('client-att-out').value = clientExtractTime(signOut);
  document.getElementById('client-att-post').value = post || '';
  loadClientShiftInfo(empId, date);
  openModal('clientAttEditModal');
}

async function loadClientShiftInfo(empId, date) {
  clientShiftInfo = null;
  if (!empId || !date) {
    computeClientAttendanceMetrics();
    return;
  }
  const data = await api(`/api/attendance.php?action=shift_schedule&emp_id=${empId}&date=${date}`);
  clientShiftInfo = data?.success ? data.shift : null;
  computeClientAttendanceMetrics();
}

function computeClientAttendanceMetrics() {
  const date = document.getElementById('client-att-date').value;
  const signIn = document.getElementById('client-att-in').value;
  const signOut = document.getElementById('client-att-out').value;
  const hoursField = document.getElementById('client-att-hours');
  const lateField  = document.getElementById('client-att-late');
  const otField    = document.getElementById('client-att-ot');

  const clear = () => {
    if (hoursField) hoursField.value = '—';
    if (lateField)  lateField.value  = '—';
    if (otField)    otField.value    = '—';
  };

  if (!date || !signIn || !signOut) {
    clear();
    return;
  }

  const start = new Date(`${date}T${signIn}:00`);
  const end   = new Date(`${date}T${signOut}:00`);
  if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end <= start) {
    clear();
    return;
  }

  const hours = ((end - start) / 3600000);
  if (hoursField) hoursField.value = `${hours.toFixed(2)}h`;

  if (!clientShiftInfo || !clientShiftInfo.start_time || !clientShiftInfo.end_time) {
    if (lateField) lateField.value = '—';
    if (otField)   otField.value   = '—';
    return;
  }

  const shiftStart = new Date(`${date}T${clientShiftInfo.start_time}`);
  const shiftEnd   = new Date(`${date}T${clientShiftInfo.end_time}`);
  const lateMin = Math.max(0, Math.round((start - shiftStart) / 60000));
  const otHours = Math.max(0, parseFloat(((end - shiftEnd) / 3600000).toFixed(2)));

  if (lateField) lateField.value = lateMin > 0 ? `${lateMin} min` : '0 min';
  if (otField)   otField.value   = otHours > 0 ? `${otHours.toFixed(2)}h` : '0h';
}

async function saveClientAttendanceEdit() {
  const res = await apiPost('/api/attendance.php?action=update', {
    id: document.getElementById('client-att-id').value,
    atten_date: document.getElementById('client-att-date').value,
    signin_time: document.getElementById('client-att-in').value,
    signout_time: document.getElementById('client-att-out').value,
    place: document.getElementById('client-att-post').value
  });
  if (!res?.success) {
    showToast(res?.message || 'Unable to update attendance', 'error');
    return;
  }
  showToast('Attendance updated');
  closeModal('clientAttEditModal');
  loadClientRoster();
  loadClientLog();
}

async function clientClock(action, empId) {
  const res = await apiPost(`/api/attendance.php?action=${action}`, { emp_id: empId });
  if (!res?.success) {
    showToast(res?.message || 'Unable to save attendance', 'error');
    return;
  }
  showToast(action === 'clockin' ? 'Guard timed in' : 'Guard timed out');
  loadClientRoster();
  loadClientLog();
  loadClientSchedule();
}

let clientShiftList = [];
let clientShiftDropdownLoaded = false;

async function loadClientShiftOptions() {
  if (clientShiftDropdownLoaded) return clientShiftList;
  const data = await api('/api/shifts.php', { action: 'list' });
  clientShiftList = data?.success ? data.rows : [];
  const select = document.getElementById('client-shift-select');
  if (!select) return clientShiftList;
  select.innerHTML = '<option value="">Select a shift</option>' + clientShiftList.map(shift =>
    `<option value="${shift.id}">${escHtml(shift.shift_name)} (${escHtml(shift.start_time)} - ${escHtml(shift.end_time)})</option>`
  ).join('');
  clientShiftDropdownLoaded = true;
  return clientShiftList;
}

function renderClientScheduleRow(r, date) {
  const shiftLabel = r.shift_name ? escHtml(r.shift_name) : '<span class="text-muted">No shift assigned</span>';
  const start = r.start_time ? fmtTime(r.start_time) : '—';
  const end = r.end_time ? fmtTime(r.end_time) : '—';
  return `<tr>
    <td>${escHtml(r.name)}</td>
    <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
    <td>${escHtml(r.post_location || '—')}</td>
    <td>${shiftLabel}</td>
    <td>${start}</td>
    <td>${end}</td>
    <td><button class="btn btn-sm btn-outline-primary" onclick="openClientShiftModal(${r.em_id}, '${escJs(r.name)}', '${escJs(r.em_code)}', '${escJs(r.post_location || '')}', '${date}', ${r.shift_id ?? 'null'})"><i class="bi bi-pencil"></i></button></td>
  </tr>`;
}

async function loadClientSchedule() {
  const date = document.getElementById('client-schedule-date').value;
  const tbody = document.getElementById('client-schedule-tbody');
  tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Loading...</td></tr>';
  const data = await api('/api/attendance.php', { action: 'client_schedule', date });
  if (!data?.success) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-danger">${escHtml(data?.message || 'Failed to load schedule')}</td></tr>`;
    return;
  }
  if (!data.rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No deployed guards found for this date.</td></tr>';
    return;
  }
  await loadClientShiftOptions();
  tbody.innerHTML = data.rows.map(r => renderClientScheduleRow(r, date)).join('');
}

function getClientWeekMonday(dateStr) {
  const val = dateStr || document.getElementById('client-weekly-date').value;
  const d = val ? new Date(val) : new Date();
  if (isNaN(d.getTime())) {
    const now = new Date();
    const dow2 = now.getDay() === 0 ? 7 : now.getDay();
    now.setDate(now.getDate() - (dow2 - 1));
    return now.toISOString().slice(0,10);
  }
  const dow = d.getDay() === 0 ? 7 : d.getDay();
  d.setDate(d.getDate() - (dow - 1));
  return d.toISOString().slice(0,10);
}

async function loadClientWeeklyPostOptions() {
  const weekStart = getClientWeekMonday();
  const select = document.getElementById('client-weekly-post');
  if (!select) return;
  const currentValue = select.value;
  const data = await api(`/api/shifts.php?action=weekly_posts&week_start=${weekStart}`);
  select.innerHTML = '<option value="">— Select Post —</option>';
  if (!data?.success || !data.rows.length) {
    select.innerHTML += '<option value="" disabled>No active posts</option>';
    return;
  }
  data.rows.forEach(r => {
    const escaped = escHtml(r.post_location || '');
    select.innerHTML += `<option value="${escaped}">${escaped}</option>`;
  });
  if (currentValue) select.value = currentValue;
  await loadClientWeeklyGuardOptions();
}

async function loadClientWeeklyGuardOptions() {
  const post = document.getElementById('client-weekly-post').value;
  const guardA = document.getElementById('client-weekly-guard-a');
  const guardB = document.getElementById('client-weekly-guard-b');
  const selectedA = guardA.value;
  const selectedB = guardB.value;
  guardA.innerHTML = '<option value="">— Guard A —</option>';
  guardB.innerHTML = '<option value="">— Guard B —</option>';
  if (!post) {
    updateClientWeeklyAssignState();
    return;
  }
  const weekStart = getClientWeekMonday();
  const data = await api(`/api/shifts.php?action=weekly_post_guards&week_start=${weekStart}&post_location=${encodeURIComponent(post)}`);
  if (!data?.success || !data.rows.length) {
    guardA.innerHTML += '<option value="" disabled>No active guards</option>';
    guardB.innerHTML += '<option value="" disabled>No active guards</option>';
    updateClientWeeklyAssignState();
    return;
  }
  data.rows.forEach(r => {
    const opt = `<option value="${r.em_id}">${escHtml(r.em_code)} — ${escHtml(r.guard_name)}</option>`;
    guardA.innerHTML += opt;
    guardB.innerHTML += opt;
  });
  if (selectedA) guardA.value = selectedA;
  if (selectedB) guardB.value = selectedB;
  updateClientWeeklyAssignState();
}

function updateClientWeeklyAssignState() {
  const btn = document.getElementById('client-weekly-assign-btn');
  if (!btn) return;
  const post = document.getElementById('client-weekly-post')?.value;
  const guardA = document.getElementById('client-weekly-guard-a')?.value;
  const guardB = document.getElementById('client-weekly-guard-b')?.value;
  btn.disabled = !post || !guardA || !guardB || guardA === guardB;
}

async function assignClientWeeklyRotation() {
  const weekStart = getClientWeekMonday();
  const post = document.getElementById('client-weekly-post').value;
  const guardA = document.getElementById('client-weekly-guard-a').value;
  const guardB = document.getElementById('client-weekly-guard-b').value;
  if (!post || !guardA || !guardB || guardA === guardB) {
    showToast('Select a post and two different guards', 'error');
    return;
  }
  const result = await apiPost('/api/shifts.php?action=generate_weekly_rotation', {
    week_start: weekStart,
    post_location: post,
    guard_a: guardA,
    guard_b: guardB,
  });
  if (!result?.success) {
    showToast(result?.message || 'Unable to assign weekly rotation', 'error');
    return;
  }
  showToast(result.message || 'Weekly rotation assigned');
  loadClientWeeklySchedule();
}

async function loadClientWeeklySchedule() {
  const weekStart = getClientWeekMonday();
  await loadClientWeeklyPostOptions();
  const infoBar = document.getElementById('client-weekly-info-bar');
  const tbody = document.getElementById('client-weekly-tbody');
  tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Loading...</td></tr>';
  const data = await api('/api/shifts.php', { action: 'weekly_list', week_start: weekStart });
  if (!data?.success || !data.rows.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No weekly rotation assigned for this week.</td></tr>';
    infoBar.classList.add('d-none');
    return;
  }
  const weekEnd = new Date(weekStart);
  weekEnd.setDate(weekEnd.getDate() + 6);
  infoBar.textContent = `Showing weekly rotation for ${weekStart}.`;
  infoBar.classList.remove('d-none');
  tbody.innerHTML = data.rows.map(r => `<tr>
      <td><code>${r.em_code}</code></td>
      <td>${escHtml(r.guard_name)}</td>
      <td><strong>${escHtml(r.shift_name)}</strong></td>
      <td>${escHtml(r.shift_type || '—')}</td>
      <td class="small">${r.start_time?.slice(0,5)||'—'} – ${r.end_time?.slice(0,5)||'—'}</td>
      <td>${escHtml(r.post || '—')}</td>
      <td class="small text-muted">${r.week_start}</td>
      <td><button class="btn btn-sm btn-outline-danger" onclick="deleteClientWeeklyEntry(${r.id})"><i class="bi bi-trash"></i> End</button></td>
    </tr>`).join('');
}

async function deleteClientWeeklyEntry(id) {
  if (!await confirmDelete('End this weekly rotation?')) return;
  const res = await apiPost('/api/shifts.php?action=weekly_delete_entry', { id });
  if (!res?.success) {
    showToast(res?.message || 'Unable to end weekly rotation', 'error');
    return;
  }
  showToast('Weekly rotation ended');
  loadClientWeeklySchedule();
}

async function clearClientWeeklySchedule() {
  const weekStart = getClientWeekMonday();
  if (!await confirmDelete(`Clear all weekly rotations for week of ${weekStart}?`)) return;
  const res = await apiPost('/api/shifts.php?action=weekly_delete', { week_start: weekStart });
  if (!res?.success) {
    showToast(res?.message || 'Unable to clear weekly rotations', 'error');
    return;
  }
  showToast('Weekly rotations cleared');
  loadClientWeeklySchedule();
}

async function openClientShiftModal(empId, name, code, post, date, shiftId) {
  document.getElementById('client-shift-emp-id').value = empId;
  document.getElementById('client-shift-name').value = name || '';
  document.getElementById('client-shift-post').value = post || '';
  document.getElementById('client-shift-date').value = date || document.getElementById('client-schedule-date').value;
  await loadClientShiftOptions();
  document.getElementById('client-shift-select').value = shiftId || '';
  openModal('clientShiftAssignModal');
}

async function saveClientShiftAssignment() {
  const empId = parseInt(document.getElementById('client-shift-emp-id').value, 10);
  const shiftId = parseInt(document.getElementById('client-shift-select').value, 10);
  const date = document.getElementById('client-shift-date').value;
  if (!empId || !date || !shiftId) {
    showToast('Guard, date, and shift are required', 'error');
    return;
  }
  const res = await apiPost('/api/attendance.php?action=client_shift_assign', {
    emp_id: empId,
    shift_id: shiftId,
    effective_date: date
  });
  if (!res?.success) {
    showToast(res?.message || 'Unable to assign shift', 'error');
    return;
  }
  showToast('Shift assigned');
  closeModal('clientShiftAssignModal');
  loadClientSchedule();
  loadClientRoster();
}

async function loadClientLog() {
  const from = document.getElementById('client-log-from').value;
  const to = document.getElementById('client-log-to').value;
  const tbody = document.getElementById('client-log-tbody');
  tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Loading...</td></tr>';
  const data = await api('/api/attendance.php', { action: 'list', from, to, employee_type: 'GUARD' });
  if (!data?.success) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">${escHtml(data?.message || 'Failed to load attendance log')}</td></tr>`;
    return;
  }
  if (!data.rows.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No attendance records found for this period.</td></tr>';
    return;
  }
  tbody.innerHTML = data.rows.map(r => `<tr>
    <td>${escHtml(r.name)}</td>
    <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
    <td>${escHtml(r.atten_date)}</td>
    <td>${r.signin_time ? fmtTime(r.signin_time) : '—'}</td>
    <td>${r.signout_time ? fmtTime(r.signout_time) : '—'}</td>
    <td>${r.hours ?? '—'}</td>
    <td>${escHtml(r.place || '—')}</td>
    <td><span class="badge bg-secondary">${escHtml(r.source || 'CLOCKIN')}</span></td>
  </tr>`).join('');
}

const clientMatrixState = {
  initialized: false,
  rows: [],
  month: '<?= date('Y-m') ?>'
};

async function loadClientMatrix() {
  const month = document.getElementById('client-matrix-month').value || clientMatrixState.month;
  const tbody = document.getElementById('client-matrix-tbody');
  const head = document.getElementById('client-matrix-head');
  clientMatrixState.month = month;
  head.innerHTML = '<tr><th>Guard</th><th>Code</th><th>Post</th><th class="text-center">P</th><th class="text-center">A</th><th class="text-center">L</th><th class="text-center">H</th><th>Loading...</th></tr>';
  tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Loading matrix...</td></tr>';

  const data = await api('/api/attendance.php', { action: 'guard_matrix', month });
  if (!data?.success) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">${escHtml(data?.message || 'Failed to load attendance matrix')}</td></tr>`;
    clientMatrixState.rows = [];
    return;
  }

  clientMatrixState.rows = data.rows || [];
  renderClientMatrixHead(month);
  renderClientMatrixBody();
}

function renderClientMatrixHead(month) {
  const head = document.getElementById('client-matrix-head');
  const [year, monthNum] = month.split('-').map(Number);
  const daysInMonth = new Date(year, monthNum, 0).getDate();
  const dayHeaders = Array.from({ length: daysInMonth }, (_, index) => `<th class="client-matrix-day">${index + 1}</th>`).join('');
  head.innerHTML = `<tr><th>Guard</th><th>Code</th><th>Post</th><th class="text-center">P</th><th class="text-center">A</th><th class="text-center">L</th><th class="text-center">H</th>${dayHeaders}</tr>`;
}

function renderClientMatrixBody() {
  const tbody = document.getElementById('client-matrix-tbody');
  const search = (document.getElementById('client-matrix-search').value || '').toLowerCase();
  const [year, monthNum] = (document.getElementById('client-matrix-month').value || clientMatrixState.month).split('-').map(Number);
  const daysInMonth = new Date(year, monthNum, 0).getDate();
  const monthPrefix = `${year}-${String(monthNum).padStart(2, '0')}`;
  const rows = (clientMatrixState.rows || []).filter(row => {
    const haystack = `${row.name || ''} ${row.em_code || ''} ${row.post_location || ''}`.toLowerCase();
    return !search || haystack.includes(search);
  });

  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="${7 + daysInMonth}" class="text-center py-4 text-muted">No guard attendance matrix rows found for this month.</td></tr>`;
    return;
  }

  tbody.innerHTML = rows.map(row => {
    const dayCells = Array.from({ length: daysInMonth }, (_, index) => {
      const day = `${monthPrefix}-${String(index + 1).padStart(2, '0')}`;
      const mark = row.days?.[day] || '';
      const markClass = mark ? ` mark-${mark.toLowerCase()}` : '';
      return `<td class="client-matrix-day"><span class="client-matrix-mark${markClass}">${mark || ''}</span></td>`;
    }).join('');
    return `<tr>
      <td>${escHtml(row.name)}</td>
      <td><span class="badge bg-secondary">${escHtml(row.em_code)}</span></td>
      <td>${escHtml(row.post_location || '—')}</td>
      <td class="text-center fw-semibold text-success">${row.present_count ?? 0}</td>
      <td class="text-center fw-semibold text-danger">${row.absent_count ?? 0}</td>
      <td class="text-center fw-semibold text-primary">${row.leave_count ?? 0}</td>
      <td class="text-center fw-semibold" style="color:#8a6d00">${row.holiday_count ?? 0}</td>
      ${dayCells}
    </tr>`;
  }).join('');
}

document.addEventListener('DOMContentLoaded', () => {
  loadClientRoster();
  loadClientLog();
  document.getElementById('btn-refresh-client-roster')?.addEventListener('click', loadClientRoster);
  document.getElementById('client-roster-date')?.addEventListener('change', loadClientRoster);
  // also reload immediately while typing/changing in some browsers
  document.getElementById('client-roster-date')?.addEventListener('input', loadClientRoster);
  // ensure roster refreshes when the Today's Guards tab becomes active
  document.querySelector('[href="#tab-client-today"]')?.addEventListener('shown.bs.tab', loadClientRoster);
  document.getElementById('btn-refresh-client-schedule')?.addEventListener('click', loadClientSchedule);
  document.getElementById('client-schedule-date')?.addEventListener('change', loadClientSchedule);
  document.getElementById('client-weekly-date')?.addEventListener('change', () => {
    loadClientWeeklySchedule();
  });
  document.getElementById('client-weekly-post')?.addEventListener('change', loadClientWeeklyGuardOptions);
  document.getElementById('client-weekly-guard-a')?.addEventListener('change', updateClientWeeklyAssignState);
  document.getElementById('client-weekly-guard-b')?.addEventListener('change', updateClientWeeklyAssignState);
  document.getElementById('client-weekly-assign-btn')?.addEventListener('click', assignClientWeeklyRotation);
  document.getElementById('client-weekly-clear-btn')?.addEventListener('click', clearClientWeeklySchedule);
  document.getElementById('btn-filter-client-log')?.addEventListener('click', loadClientLog);
  document.getElementById('client-att-in')?.addEventListener('input', computeClientAttendanceMetrics);
  document.getElementById('client-att-out')?.addEventListener('input', computeClientAttendanceMetrics);
  document.getElementById('client-att-date')?.addEventListener('change', event => {
    computeClientAttendanceMetrics();
    const empId = document.getElementById('client-att-emp-id').value;
    loadClientShiftInfo(empId, event.target.value);
  });
  document.getElementById('btn-save-client-att')?.addEventListener('click', saveClientAttendanceEdit);
  document.getElementById('btn-save-client-shift')?.addEventListener('click', saveClientShiftAssignment);
  document.getElementById('btn-save-client-shift-edit')?.addEventListener('click', saveClientShiftEdit);
  document.querySelector('[href="#tab-client-schedule"]')?.addEventListener('shown.bs.tab', () => {
    loadClientSchedule();
    loadClientWeeklySchedule();
  });
  document.querySelector('[href="#tab-client-log"]')?.addEventListener('shown.bs.tab', loadClientLog);
  document.querySelector('[href="#tab-client-matrix"]')?.addEventListener('shown.bs.tab', () => {
    if (!clientMatrixState.initialized) {
      document.getElementById('client-matrix-month')?.addEventListener('change', loadClientMatrix);
      document.getElementById('client-matrix-search')?.addEventListener('input', renderClientMatrixBody);
      clientMatrixState.initialized = true;
    }
    loadClientMatrix();
  });
});

function openClientShiftManageModal() {
  loadClientShifts();
  openModal('clientShiftManageModal');
}

async function loadClientShifts() {
  const tbody = document.getElementById('client-shift-tbody');
  tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Loading...</td></tr>';
  const data = await api('/api/shifts.php', { action: 'list' });
  if (!data?.success) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">${escHtml(data?.message || 'Failed to load shifts')}</td></tr>`;
    return;
  }
  if (!data.rows.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No shifts found. Add your first shift.</td></tr>';
    return;
  }
  tbody.innerHTML = data.rows.map(r => `<tr>
    <td>${escHtml(r.shift_name)}</td>
    <td>${fmtTime(r.start_time)}</td>
    <td>${fmtTime(r.end_time)}</td>
    <td>${r.break_minutes || 0} min</td>
    <td>${escHtml(r.work_days || '—')}</td>
    <td>
      <button class="btn btn-sm btn-outline-secondary me-1" onclick="openClientShiftEditModal(${r.id}, '${escJs(r.shift_name)}', '${r.start_time}', '${r.end_time}', ${r.break_minutes || 0}, '${escJs(r.work_days)}')"><i class="bi bi-pencil"></i></button>
      <button class="btn btn-sm btn-outline-danger" onclick="deleteClientShift(${r.id})"><i class="bi bi-trash"></i></button>
    </td>
  </tr>`).join('');
}

function openClientShiftAddModal() {
  document.getElementById('client-shift-edit-id').value = '';
  document.getElementById('clientShiftEditTitle').textContent = 'Add Shift';
  document.getElementById('client-shift-edit-name').value = 'Morning Shift';
  document.getElementById('client-shift-edit-start').value = '06:00';
  document.getElementById('client-shift-edit-end').value = '18:00';
  document.getElementById('client-shift-edit-break').value = 0;
  document.getElementById('client-shift-edit-days').value = 'Mon,Tue,Wed,Thu,Fri';
  openModal('clientShiftEditModal');
}

function applyClientShiftNameDefaults() {
  const name = String(document.getElementById('client-shift-edit-name').value || '').toLowerCase();
  if (name.includes('morning')) {
    document.getElementById('client-shift-edit-start').value = '06:00';
    document.getElementById('client-shift-edit-end').value = '18:00';
  } else if (name.includes('night')) {
    document.getElementById('client-shift-edit-start').value = '18:00';
    document.getElementById('client-shift-edit-end').value = '06:00';
  }
}

function openClientShiftEditModal(id, name, start, end, breakMin, days) {
  document.getElementById('client-shift-edit-id').value = id;
  document.getElementById('clientShiftEditTitle').textContent = 'Edit Shift';
  document.getElementById('client-shift-edit-name').value = name;
  document.getElementById('client-shift-edit-start').value = start ? start.slice(0, 5) : '';
  document.getElementById('client-shift-edit-end').value = end ? end.slice(0, 5) : '';
  document.getElementById('client-shift-edit-break').value = breakMin;
  document.getElementById('client-shift-edit-days').value = days;
  openModal('clientShiftEditModal');
}

async function saveClientShiftEdit() {
  const id = document.getElementById('client-shift-edit-id').value;
  const data = {
    shift_name: document.getElementById('client-shift-edit-name').value,
    start_time: document.getElementById('client-shift-edit-start').value,
    end_time: document.getElementById('client-shift-edit-end').value,
    break_minutes: document.getElementById('client-shift-edit-break').value,
    work_days: document.getElementById('client-shift-edit-days').value
  };
  if (id) data.id = id;
  const action = id ? 'update' : 'add';
  const res = await apiPost(`/api/shifts.php?action=${action}`, data);
  if (!res?.success) {
    showToast(res?.message || 'Unable to save shift', 'error');
    return;
  }
  showToast('Shift saved');
  closeModal('clientShiftEditModal');
  loadClientShifts();
  loadClientSchedule(); // Refresh assignments
}

async function deleteClientShift(id) {
  if (!await confirmDelete('Delete this shift?')) return;
  const res = await apiPost('/api/shifts.php?action=delete', { id });
  if (!res?.success) {
    showToast(res?.message || 'Unable to delete shift', 'error');
    return;
  }
  showToast('Shift deleted');
  loadClientShifts();
  loadClientSchedule();
}

function escJs(value) {
  return String(value ?? '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
}

// ── DEPLOYED GUARDS TAB ──────────────────────────────────
let deployedGuardsData = [];

async function loadDeployedGuards() {
  const tbody = document.getElementById('deployed-guards-tbody');
  tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Loading...</td></tr>';
  
  const data = await api('/api/employee.php', { action: 'deployed_guards' });
  if (!data?.success) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">${escHtml(data?.message || 'Failed to load deployed guards')}</td></tr>`;
    return;
  }
  
  deployedGuardsData = data.rows || [];
  renderDeployedGuards();
}

function renderDeployedGuards() {
  const tbody = document.getElementById('deployed-guards-tbody');
  const search = (document.getElementById('deployed-guards-search')?.value || '').toLowerCase();
  
  let rows = deployedGuardsData;
  if (search) {
    rows = rows.filter(r =>
      `${r.first_name} ${r.last_name}`.toLowerCase().includes(search) ||
      r.em_code.toLowerCase().includes(search) ||
      (r.deployed_post || '').toLowerCase().includes(search)
    );
  }
  
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No deployed guards found.</td></tr>';
    return;
  }
  
  tbody.innerHTML = rows.map(r => {
    const startDate = r.deployment_start ? new Date(r.deployment_start).toLocaleDateString('en-PH') : '—';
    const status = r.status === 'ACTIVE' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>';
    return `<tr>
      <td><strong>${escHtml(r.first_name)} ${escHtml(r.last_name)}</strong></td>
      <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
      <td>${escHtml(r.deployed_post || '—')}</td>
      <td>${startDate}</td>
      <td>${status}</td>
      <td>
        <button class="btn btn-sm btn-outline-primary" onclick="viewGuardProfile(${r.em_id})" title="View Profile">
          <i class="bi bi-person-circle me-1"></i>Profile
        </button>
      </td>
    </tr>`;
  }).join('');
}

async function viewGuardProfile(empId) {
  const content = document.getElementById('guard-profile-content');
  const historyList = document.getElementById('guard-profile-history-list');
  const nameEl = document.getElementById('gprofName');
  const badgeEl = document.getElementById('gprofBadge');
  const codeEl = document.getElementById('gprofCode');
  const typeEl = document.getElementById('gprofType');
  const statusEl = document.getElementById('gprofStatus');
  const avatarEl = document.getElementById('gprofAvatar');
  const personalTab = document.querySelector('[href="#gptab-personal"]');

  content.innerHTML = '<div class="col-12 text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading profile...</div>';
  historyList.innerHTML = '<p class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading employment history...</p>';
  nameEl.textContent = 'Guard Profile';
  codeEl.textContent = '';
  typeEl.textContent = '';
  statusEl.textContent = '';
  avatarEl.textContent = '?';
  badgeEl.innerHTML = '';
  if (personalTab) bootstrap.Tab.getOrCreateInstance(personalTab).show();

  openModal('guardProfileModal');

  const empData = await api('/api/employee.php', { action: 'get', id: empId });
  if (!empData?.success || !empData.employee) {
    content.innerHTML = `<div class="alert alert-danger">${escHtml(empData?.message || 'Failed to load profile')}</div>`;
    historyList.innerHTML = '';
    return;
  }

  const emp = empData.employee;
  const addr = (empData.addresses || [])[0];
  const edu = empData.education || [];
  const exp = empData.experience || [];
  const piData = await api('/api/employee.php', { action: 'get_personal_info', em_id: empId });
  const personalInfo = piData?.row || {};

  const fullName = `${emp.first_name || ''} ${emp.last_name || ''}`.trim() || 'Guard Profile';
  const initials = fullName.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase() || '?';
  nameEl.textContent = fullName;
  codeEl.textContent = emp.em_code || '';
  typeEl.textContent = emp.em_role === 'GUARD' ? 'Deployed Guard' : (emp.em_role || '');
  statusEl.textContent = emp.status ? `Status: ${escHtml(emp.status)}` : '';
  badgeEl.innerHTML = emp.status ? `<span class="badge bg-secondary">${escHtml(emp.status)}</span>` : '';
  avatarEl.textContent = initials;

  content.innerHTML = `
    <div class="col-12"><p class="eprof-divider">Identity</p></div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Full Name</label>
      <div>${escHtml(fullName)}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Guard Code</label>
      <div>${escHtml(emp.em_code || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Gender</label>
      <div>${escHtml(emp.gender || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Phone</label>
      <div>${escHtml(emp.phone || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Email</label>
      <div>${escHtml(emp.em_email || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Join Date</label>
      <div>${escHtml(emp.join_date || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Middle Name</label>
      <div>${escHtml(personalInfo.middle_name || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Suffix</label>
      <div>${escHtml(personalInfo.suffix || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Civil Status</label>
      <div>${escHtml(personalInfo.civil_status || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Blood Type</label>
      <div>${escHtml(personalInfo.blood_type || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Religion</label>
      <div>${escHtml(personalInfo.religion || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Date of Birth</label>
      <div>${escHtml(personalInfo.date_of_birth || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Place of Birth</label>
      <div>${escHtml(personalInfo.place_of_birth || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Nationality</label>
      <div>${escHtml(personalInfo.nationality || 'Filipino')}</div>
    </div>

    <div class="col-12"><p class="eprof-divider">Physical</p></div>
    <div class="col-md-2">
      <label class="form-label small text-muted">Height (cm)</label>
      <div>${escHtml(personalInfo.height_cm || '—')}</div>
    </div>
    <div class="col-md-2">
      <label class="form-label small text-muted">Weight (kg)</label>
      <div>${escHtml(personalInfo.weight_kg || '—')}</div>
    </div>

    <div class="col-12"><p class="eprof-divider">Address & Contact</p></div>
    <div class="col-md-5">
      <label class="form-label small text-muted">Present Address</label>
      <div>${escHtml(personalInfo.present_address || '—')}</div>
    </div>
    <div class="col-md-5">
      <label class="form-label small text-muted">Permanent Address</label>
      <div>${escHtml(personalInfo.permanent_address || '—')}</div>
    </div>
    <div class="col-md-2">
      <label class="form-label small text-muted">Alt. Phone</label>
      <div>${escHtml(personalInfo.alternative_phone || '—')}</div>
    </div>

    <div class="col-12"><p class="eprof-divider">Government IDs</p></div>
    <div class="col-md-3">
      <label class="form-label small text-muted">SSS No.</label>
      <div>${escHtml(personalInfo.sss_number || '—')}</div>
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">TIN No.</label>
      <div>${escHtml(personalInfo.tin_number || '—')}</div>
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">Pag-IBIG No.</label>
      <div>${escHtml(personalInfo.pagibig_number || '—')}</div>
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">PhilHealth No.</label>
      <div>${escHtml(personalInfo.philhealth_number || '—')}</div>
    </div>

    <div class="col-12"><p class="eprof-divider">Emergency Contact</p></div>
    <div class="col-md-4">
      <label class="form-label small text-muted">Name</label>
      <div>${escHtml(personalInfo.emergency_name || '—')}</div>
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">Relationship</label>
      <div>${escHtml(personalInfo.emergency_relation || '—')}</div>
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">Phone</label>
      <div>${escHtml(personalInfo.emergency_phone || '—')}</div>
    </div>

    <div class="col-12"><p class="eprof-divider">Education</p></div>
    <div class="col-md-3">
      <label class="form-label small text-muted">Highest Education</label>
      <div>${escHtml(personalInfo.highest_education || '—')}</div>
    </div>
    <div class="col-md-4">
      <label class="form-label small text-muted">School / University</label>
      <div>${escHtml(personalInfo.school_name || '—')}</div>
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">Course / Strand</label>
      <div>${escHtml(personalInfo.course || '—')}</div>
    </div>
    <div class="col-md-2">
      <label class="form-label small text-muted">Year Graduated</label>
      <div>${escHtml(personalInfo.year_graduated || '—')}</div>
    </div>

    <div class="col-12"><p class="eprof-divider">License & Certifications</p></div>
    <div class="col-md-3">
      <label class="form-label small text-muted">Security License No.</label>
      <div>${escHtml(personalInfo.security_license_no || '—')}</div>
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">License Expiry</label>
      <div>${escHtml(personalInfo.license_expiry || '—')}</div>
    </div>
    <div class="col-md-6">
      <label class="form-label small text-muted">Other Certifications</label>
      <div>${escHtml(personalInfo.other_certifications || '—')}</div>
    </div>

    ${edu.length > 0 ? `
    <div class="col-12"><p class="eprof-divider">Education History</p></div>
    <div class="col-12">
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>School/University</th><th>Degree</th><th>Year Graduated</th></tr></thead>
          <tbody>
            ${edu.map(e => `<tr>
              <td>${escHtml(e.school_name || '—')}</td>
              <td>${escHtml(e.degree || '—')}</td>
              <td>${escHtml(e.year_graduated || '—')}</td>
            </tr>`).join('')}
          </tbody>
        </table>
      </div>
    </div>
    ` : ''}

    ${exp.length > 0 ? `
    <div class="col-12"><p class="eprof-divider">Experience</p></div>
    <div class="col-12">
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Company</th><th>Position</th><th>Years</th></tr></thead>
          <tbody>
            ${exp.map(e => `<tr>
              <td>${escHtml(e.company_name || '—')}</td>
              <td>${escHtml(e.position || '—')}</td>
              <td>${escHtml(e.years || '—')}</td>
            </tr>`).join('')}
          </tbody>
        </table>
      </div>
    </div>
    ` : ''}

    <div class="col-12">
      <div class="alert alert-info small mt-3 mb-0">
        <i class="bi bi-info-circle me-1"></i>This is a read-only view of the guard's profile.
      </div>
    </div>
  `;

  await loadGuardProfileHistory(empId);
}

async function loadGuardProfileHistory(empId) {
  const list = document.getElementById('guard-profile-history-list');
  const data = await api('/api/employee.php', { action: 'list_employment', em_id: empId });
  if (!data?.success || !data.rows?.length) {
    list.innerHTML = '<p class="text-muted text-center py-4">No employment records yet.</p>';
    return;
  }

  list.innerHTML = data.rows.map(r => {
    const from = r.date_from ? fmtDate(r.date_from) : '—';
    const to = parseInt(r.is_current, 10) ? '<span class="badge bg-success">Present</span>' : (r.date_to ? fmtDate(r.date_to) : '—');
    const salary = r.monthly_salary ? '₱' + Number(r.monthly_salary).toLocaleString('en-PH', { minimumFractionDigits: 2 }) : '';
    return `<div class="card mb-2 border">
      <div class="card-body py-2 px-3">
        <div class="d-flex justify-content-between gap-2">
          <div style="min-width:0">
            <div class="fw-semibold">${escHtml(r.company_name || '—')}</div>
            ${r.position_held ? `<div class="text-muted small">${escHtml(r.position_held)}</div>` : ''}
            <div class="small text-muted">${from} – ${to}${salary ? ` &nbsp;·&nbsp; ${salary}/mo` : ''}</div>
            ${r.reason_for_leaving ? `<div class="small text-muted">Left: ${escHtml(r.reason_for_leaving)}</div>` : ''}
            ${r.supervisor_name ? `<div class="small text-muted">Supervisor: ${escHtml(r.supervisor_name)}${r.supervisor_phone ? ' · ' + escHtml(r.supervisor_phone) : ''}</div>` : ''}
            ${r.duties ? `<div class="small text-secondary mt-1">${escHtml(r.duties)}</div>` : ''}
          </div>
        </div>
      </div>
    </div>`;
  }).join('');
}

document.getElementById('client-shift-edit-name')?.addEventListener('change', applyClientShiftNameDefaults);
document.getElementById('btn-refresh-deployed-guards')?.addEventListener('click', loadDeployedGuards);
document.getElementById('deployed-guards-search')?.addEventListener('input', renderDeployedGuards);
document.querySelector('[href="#tab-client-deployed"]')?.addEventListener('shown.bs.tab', loadDeployedGuards);
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

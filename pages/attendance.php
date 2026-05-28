<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
if (isClientUser()) {
    include __DIR__ . '/attendance_client.php';
    return;
}
$_pageRole = $_SESSION['user']['role'] ?? '';
if (!in_array($_pageRole, ['ADMIN', 'SUPER ADMIN', 'ADMIN HR', 'OPERATION SUPERVISOR'], true)) {
    redirectWithContext(appPath('/pages/dashboard.php'));
}
$currentSection = $_GET['section'] ?? 'section-agency';
$isGuardSection = $currentSection === 'section-guards';
$pageTitle = 'Attendance';
$extraJs = 'attendance.js';
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="page-header <?= $isGuardSection ? 'guard-active' : '' ?>">
  <div>
    <div class="module-badge"><i class="bi bi-calendar2-check"></i> Module 2 - Attendance</div>
  </div>
  <div class="d-flex align-items-center gap-2">
    <span id="live-att-clock" style="font-family:'Cormorant Garamond',serif;font-size:1.1rem;font-weight:600;color:var(--gold);"></span>
    <button class="btn btn-primary btn-sm" id="btn-att-action" onclick="openAddModal()" style="<?= $isGuardSection ? 'display:none;' : '' ?>"><i class="bi bi-plus-lg me-1"></i>Manual Entry</button>
  </div>
</div>

<ul class="nav nav-tabs mb-3 sidebar-driven-tabs" id="attTopTabs">
  <li class="nav-item"><a class="nav-link <?= $isGuardSection ? '' : 'active' ?>" data-bs-toggle="tab" href="#section-agency" id="tab-agency-att"><i class="bi bi-building me-1"></i>Agency Attendance</a></li>
  <li class="nav-item"><a class="nav-link <?= $isGuardSection ? 'active' : '' ?>" data-bs-toggle="tab" href="#section-guards" id="tab-guard-att"><i class="bi bi-shield-shaded me-1"></i>Guard Attendance</a></li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade <?= $isGuardSection ? '' : 'show active' ?>" id="section-agency">
    <ul class="nav nav-tabs nav-tabs-sm mb-3 sidebar-driven-tabs">
      <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-clockin"><i class="bi bi-clock me-1"></i>Clock In / Out</a></li>
      <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-log"><i class="bi bi-list-check me-1"></i>Log</a></li>
      <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-overtime"><i class="bi bi-exclamation-circle me-1"></i>Overtime & Tardiness</a></li>
      <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-agency-matrix"><i class="bi bi-grid-3x3-gap me-1"></i>Attendance Matrix</a></li>
    </ul>

    <div class="tab-content">
      <div class="tab-pane fade show active" id="tab-clockin">
        <div class="filter-bar mb-3">
          <input type="text" id="ci-search" class="form-control form-control-sm" style="width:220px" placeholder="Search name or code..." oninput="renderClockTable()">
          <select id="ci-filter-dep" class="form-select form-select-sm" style="width:180px" onchange="renderClockTable()">
            <option value="">All Departments</option>
          </select>
          <button class="btn btn-sm btn-outline-secondary" onclick="loadClockData()"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</button>
        </div>
        <div class="card"><div class="card-body p-0"><div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr>
              <th>Employee</th><th>Code</th><th>Department</th>
              <th style="width:170px">Sign In</th>
              <th style="width:170px">Sign Out</th>
              <th style="width:75px">Hours</th>
              <th style="width:90px">Status</th>
              <th style="width:80px">Edit</th>
            </tr></thead>
            <tbody id="clock-tbody"><tr><td colspan="8" class="text-center py-4 text-muted">Loading...</td></tr></tbody>
          </table>
        </div></div></div>
        <div id="ci-feedback" class="d-none mt-2 rounded px-3 py-2 small fw-semibold"></div>
      </div>

      <div class="tab-pane fade" id="tab-log">
        <div class="filter-bar mb-3">
          <input type="date" id="filter-from" class="form-control form-control-sm" style="width:145px" value="<?= date('Y-m-01') ?>">
          <span class="text-muted small">to</span>
          <input type="date" id="filter-to" class="form-control form-control-sm" style="width:145px" value="<?= date('Y-m-d') ?>">
          <select id="filter-emp" class="form-select form-select-sm" style="width:200px"><option value="">All Agency Staff</option></select>
          <button class="btn btn-sm btn-secondary" onclick="loadAttendance()"><i class="bi bi-search me-1"></i>Filter</button>
        </div>
        <div class="card"><div class="card-body p-0"><div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Name</th><th>Code</th><th>Date</th><th>Sign In</th><th>Sign Out</th><th>Hours</th><th>Place</th><th>Actions</th></tr></thead>
            <tbody id="att-tbody"><tr><td colspan="8" class="text-center py-4 text-muted">Loading...</td></tr></tbody>
          </table>
        </div></div></div>
      </div>

      <div class="tab-pane fade" id="tab-overtime">
        <div class="filter-bar mb-3">
          <input type="date" id="ot-filter-from" class="form-control form-control-sm" style="width:145px" value="<?= date('Y-m-01') ?>">
          <span class="text-muted small">to</span>
          <input type="date" id="ot-filter-to" class="form-control form-control-sm" style="width:145px" value="<?= date('Y-m-d') ?>">
          <select id="ot-filter-emp" class="form-select form-select-sm" style="width:200px"><option value="">All Employees</option></select>
          <select id="ot-filter-type" class="form-select form-select-sm" style="width:160px" onchange="loadOvertimeTardiness()">
            <option value="">All Types</option>
            <option value="overtime">Overtime</option>
            <option value="tardiness">Tardiness</option>
            <option value="absence">Absence</option>
          </select>
          <button class="btn btn-sm btn-secondary" onclick="loadOvertimeTardiness()"><i class="bi bi-search me-1"></i>Filter</button>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-sm-4"><div class="card text-center py-3"><div class="fw-bold fs-4 text-warning" id="ot-count-overtime">-</div><div class="text-muted small">Overtime Records</div></div></div>
          <div class="col-sm-4"><div class="card text-center py-3"><div class="fw-bold fs-4 text-danger" id="ot-count-tardiness">-</div><div class="text-muted small">Late / Tardiness</div></div></div>
          <div class="col-sm-4"><div class="card text-center py-3"><div class="fw-bold fs-4 text-secondary" id="ot-count-absences">-</div><div class="text-muted small">Absences</div></div></div>
        </div>
        <div class="card"><div class="card-body p-0"><div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Employee</th><th>Date</th><th>Type</th><th>Details</th><th>Extra Hours / Minutes Late</th><th>Payroll Impact</th></tr></thead>
            <tbody id="ot-tbody"><tr><td colspan="6" class="text-center py-4 text-muted">Loading...</td></tr></tbody>
          </table>
        </div></div></div>
      </div>

      <div class="tab-pane fade" id="tab-agency-matrix">
        <div class="card">
          <div class="card-header d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2">
            <div>
              <strong><i class="bi bi-grid-3x3-gap me-2"></i>Agency Attendance Matrix</strong>
              <div class="text-muted small">Monthly attendance view for agency staff using the same attendance, leave, and holiday interpretation used for payroll.</div>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
              <input type="month" id="agency-matrix-month" class="form-control form-control-sm" style="width:170px" value="<?= date('Y-m') ?>">
              <input type="text" id="agency-matrix-search" class="form-control form-control-sm" style="width:220px" placeholder="Search employee, code, or department...">
            </div>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0 agency-matrix-table">
                <thead id="agency-matrix-head">
                  <tr><th>Employee</th><th>Code</th><th>Department</th><th>Shift</th><th class="text-center">P</th><th class="text-center">A</th><th class="text-center">L</th><th class="text-center">H</th><th>Loading...</th></tr>
                </thead>
                <tbody id="agency-matrix-tbody"><tr><td colspan="9" class="text-center py-4 text-muted">Open this tab to load the attendance matrix.</td></tr></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade <?= $isGuardSection ? 'show active' : '' ?>" id="section-guards">
    <div class="card mb-3">
      <div class="card-body py-3">
        <div class="d-flex flex-column flex-lg-row gap-3 align-items-lg-center justify-content-between">
          <div>
            <div class="fw-semibold text-dark"><i class="bi bi-diagram-3 me-2 text-primary"></i>Client Attendance Sources</div>
            <div class="text-muted small">Attendance is grouped by client so you can see which guard logs came from which deployment.</div>
          </div>
          <div class="text-muted small" id="guard-client-summary">Loading client attendance tabs...</div>
        </div>
        <ul class="nav nav-pills flex-wrap gap-2 mt-3" id="guard-client-tabs">
          <li class="nav-item"><button type="button" class="nav-link active">Loading...</button></li>
        </ul>
      </div>
    </div>

    <div class="filter-bar mb-3">
      <input type="date" id="guard-log-from" class="form-control form-control-sm" style="width:145px" value="<?= date('Y-m-d') ?>">
      <span class="text-muted small">to</span>
      <input type="date" id="guard-log-to" class="form-control form-control-sm" style="width:145px" value="<?= date('Y-m-d') ?>">
      <select id="guard-log-emp" class="form-select form-select-sm" style="width:220px"><option value="">All Guards</option></select>
      <button class="btn btn-sm btn-secondary" id="btn-guard-log-filter"><i class="bi bi-search me-1"></i>Filter</button>
    </div>

    <div class="card mb-4"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Guard</th><th>Code</th><th>Client</th><th>Date</th><th>Time In</th><th>Time Out</th><th>Hours</th><th>Post</th><th>Source</th><th>Actions</th></tr></thead>
        <tbody id="guard-log-tbody"><tr><td colspan="10" class="text-center py-4 text-muted">Loading...</td></tr></tbody>
      </table>
    </div></div></div>

    <div class="card">
      <div class="card-header d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2">
        <div>
          <strong><i class="bi bi-grid-3x3-gap me-2"></i>Attendance Matrix</strong>
          <div class="text-muted small">Monthly per-client attendance view for deployed guards.</div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <input type="month" id="guard-matrix-month" class="form-control form-control-sm" style="width:170px" value="<?= date('Y-m') ?>">
          <input type="text" id="guard-matrix-search" class="form-control form-control-sm" style="width:220px" placeholder="Search guard or code...">
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 guard-matrix-table">
            <thead id="guard-matrix-head">
              <tr><th>Guard</th><th>Code</th><th>Post</th><th class="text-center">P</th><th class="text-center">A</th><th class="text-center">L</th><th>Select a client tab</th></tr>
            </thead>
            <tbody id="guard-matrix-tbody"><tr><td colspan="7" class="text-center py-4 text-muted">Select a client tab to load the attendance matrix.</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="attModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="attModalTitle">Add Attendance</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="att-id">
      <div class="mb-3"><label class="form-label">Employee</label><select id="att-emp" class="form-select"><option value="">- Select Agency Staff -</option></select></div>
      <div class="mb-3"><label class="form-label">Date</label><input type="date" id="att-date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
      <div class="row g-2">
        <div class="col-6"><label class="form-label">Sign In</label><input type="time" id="att-in" class="form-control"></div>
        <div class="col-6"><label class="form-label">Sign Out</label><input type="time" id="att-out" class="form-control"></div>
      </div>
      <div class="row g-2 mt-3">
        <div class="col-12"><label class="form-label">Calculated Hours</label><input type="text" id="att-hours" class="form-control" readonly placeholder="-"></div>
      </div>
      <div class="mt-2"><label class="form-label">Place</label><input type="text" id="att-place" class="form-control" placeholder="Office / Field"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveAttendance()">Save</button>
    </div>
  </div></div>
</div>

<style>
.btn-clockin,.btn-clockout{min-width:88px;font-size:12px;font-weight:600;}
.time-stamp{font-variant-numeric:tabular-nums;font-size:13px;font-weight:600;}
.time-pending{font-size:12px;color:var(--muted);}
@keyframes flashRow{0%{background:rgba(201,168,76,.2);}100%{background:transparent;}}
.row-flash{animation:flashRow 1.6s ease-out forwards;}
#ci-feedback.feedback-ok{background:rgba(61,184,122,.12);border:1px solid rgba(61,184,122,.3);color:#3DB87A;}
#ci-feedback.feedback-err{background:rgba(224,85,85,.12);border:1px solid rgba(224,85,85,.3);color:#E05555;}
.nav-tabs-sm .nav-link{font-size:13px;padding:.3rem .7rem;}
.status-ok{color:#198754;font-weight:600;}
.status-skip{color:#6c757d;}
.status-err{color:#dc3545;font-weight:600;}
#guard-client-tabs .nav-link{border-radius:999px;padding:.38rem .85rem;font-size:12px;font-weight:600;}
#guard-client-tabs .nav-link.active{background:var(--gold);border-color:var(--gold);color:#182237;}
.guard-matrix-table th,.guard-matrix-table td{white-space:nowrap;}
.guard-matrix-day{min-width:34px;text-align:center;font-weight:700;font-size:12px;}
.guard-matrix-mark{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;background:#f3f4f6;color:#6b7280;font-weight:700;}
.guard-matrix-mark.mark-p{background:rgba(25,135,84,.12);color:#198754;}
.guard-matrix-mark.mark-a{background:rgba(220,53,69,.12);color:#dc3545;}
.guard-matrix-mark.mark-l{background:rgba(13,110,253,.12);color:#0d6efd;}
.guard-matrix-mark.mark-h{background:rgba(255,193,7,.18);color:#8a6d00;}
.agency-matrix-table th,.agency-matrix-table td{white-space:nowrap;}
.agency-matrix-day{min-width:34px;text-align:center;font-weight:700;font-size:12px;}
.agency-matrix-mark{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;background:#f3f4f6;color:#6b7280;font-weight:700;}
.agency-matrix-mark.mark-p{background:rgba(25,135,84,.12);color:#198754;}
.agency-matrix-mark.mark-a{background:rgba(220,53,69,.12);color:#dc3545;}
.agency-matrix-mark.mark-l{background:rgba(13,110,253,.12);color:#0d6efd;}
.agency-matrix-mark.mark-h{background:rgba(255,193,7,.18);color:#8a6d00;}
.page-header.guard-active #btn-att-action{display:none !important;}
</style>

<script>
document.getElementById('tab-agency-att').addEventListener('shown.bs.tab', () => {
  document.getElementById('btn-att-action').style.display = '';
  document.getElementById('btn-att-action').onclick = openAddModal;
  document.getElementById('btn-att-action').innerHTML = '<i class="bi bi-plus-lg me-1"></i>Manual Entry';
});

document.getElementById('tab-guard-att').addEventListener('shown.bs.tab', () => {
  document.getElementById('btn-att-action').style.display = 'none';
  initGuardAttendanceModule();
});

function initManualEntryButtonState() {
  const btn = document.getElementById('btn-att-action');
  const agencyTab = document.getElementById('tab-agency-att');
  if (!btn || !agencyTab) return;
  btn.style.display = agencyTab.classList.contains('active') ? '' : 'none';
}

initManualEntryButtonState();

async function loadOvertimeTardiness() {
  const from = document.getElementById('ot-filter-from').value;
  const to = document.getElementById('ot-filter-to').value;
  const emp = document.getElementById('ot-filter-emp').value;
  const type = document.getElementById('ot-filter-type').value;
  const tbody = document.getElementById('ot-tbody');
  tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Loading...</td></tr>';
  const data = await api(`/api/attendance.php?action=overtime_tardiness&from=${from}&to=${to}&em_id=${emp}&type=${encodeURIComponent(type)}&employee_type=AGENCY`);
  document.getElementById('ot-count-overtime').textContent = 0;
  document.getElementById('ot-count-tardiness').textContent = 0;
  document.getElementById('ot-count-absences').textContent = 0;
  if (!data?.success || !data.rows?.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No records found.</td></tr>';
    return;
  }
  let cOT = 0, cLate = 0, cAbs = 0;
  data.rows.forEach(r => {
    if (r.type === 'overtime') cOT++;
    if (r.type === 'tardiness') cLate++;
    if (r.type === 'absence') cAbs++;
  });
  document.getElementById('ot-count-overtime').textContent = cOT;
  document.getElementById('ot-count-tardiness').textContent = cLate;
  document.getElementById('ot-count-absences').textContent = cAbs;
  const typeColors = { overtime: 'warning', tardiness: 'danger', absence: 'secondary' };
  const typeLabels = { overtime: 'Overtime', tardiness: 'Late / Tardiness', absence: 'Absence' };
  const impactLabel = { overtime: 'Additional pay', tardiness: 'Deduction', absence: 'No pay / deduction' };
  tbody.innerHTML = data.rows.map(r => `<tr>
    <td>${r.name}</td><td>${r.date}</td>
    <td><span class="badge bg-${typeColors[r.type] || 'secondary'} text-white">${typeLabels[r.type] || r.type}</span></td>
    <td>${r.details || '-'}</td><td class="fw-semibold">${r.value || '-'}</td>
    <td class="text-muted small">${impactLabel[r.type] || '-'}</td>
  </tr>`).join('');
}

document.querySelector('[href="#tab-log"]')?.addEventListener('shown.bs.tab', () => loadAttendance());
document.querySelector('[href="#tab-overtime"]')?.addEventListener('shown.bs.tab', async () => {
  if (document.getElementById('ot-filter-emp').options.length < 2) {
    const emp = await api('/api/employee.php', { action: 'list', status: 'ACTIVE', employee_type: 'AGENCY' });
    if (emp?.success) {
      const sel = document.getElementById('ot-filter-emp');
      emp.rows.forEach(e => {
        const o = document.createElement('option');
        o.value = e.em_id;
        o.textContent = e.full_name ?? `${e.first_name} ${e.last_name}`;
        sel.appendChild(o);
      });
    }
  }
  loadOvertimeTardiness();
});

const agencyMatrixState = {
  initialized: false,
  rows: [],
  month: '<?= date('Y-m') ?>'
};

async function loadAgencyMatrix() {
  const month = document.getElementById('agency-matrix-month').value || agencyMatrixState.month;
  const tbody = document.getElementById('agency-matrix-tbody');
  const head = document.getElementById('agency-matrix-head');
  agencyMatrixState.month = month;
  head.innerHTML = '<tr><th>Employee</th><th>Code</th><th>Department</th><th>Shift</th><th class="text-center">P</th><th class="text-center">A</th><th class="text-center">L</th><th class="text-center">H</th><th>Loading...</th></tr>';
  tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">Loading matrix...</td></tr>';

  const d = await api('/api/attendance.php', { action: 'agency_matrix', month });
  if (!d?.success) {
    tbody.innerHTML = `<tr><td colspan="9" class="text-center py-4 text-danger">${escHtml(d?.message || 'Failed to load attendance matrix')}</td></tr>`;
    agencyMatrixState.rows = [];
    return;
  }
  agencyMatrixState.rows = d.rows || [];
  renderAgencyMatrixHead(month);
  renderAgencyMatrixBody();
}

function renderAgencyMatrixHead(month) {
  const head = document.getElementById('agency-matrix-head');
  const [year, monthNum] = month.split('-').map(Number);
  const daysInMonth = new Date(year, monthNum, 0).getDate();
  const dayHeaders = Array.from({ length: daysInMonth }, (_, index) => `<th class="agency-matrix-day">${index + 1}</th>`).join('');
  head.innerHTML = `<tr><th>Employee</th><th>Code</th><th>Department</th><th>Shift</th><th class="text-center">P</th><th class="text-center">A</th><th class="text-center">L</th><th class="text-center">H</th>${dayHeaders}</tr>`;
}

function renderAgencyMatrixBody() {
  const tbody = document.getElementById('agency-matrix-tbody');
  const search = (document.getElementById('agency-matrix-search').value || '').toLowerCase();
  const [year, monthNum] = (document.getElementById('agency-matrix-month').value || agencyMatrixState.month).split('-').map(Number);
  const daysInMonth = new Date(year, monthNum, 0).getDate();
  const monthPrefix = `${year}-${String(monthNum).padStart(2, '0')}`;
  const rows = (agencyMatrixState.rows || []).filter(row => {
    const haystack = `${row.name || ''} ${row.em_code || ''} ${row.department || ''} ${row.shift_name || ''}`.toLowerCase();
    return !search || haystack.includes(search);
  });

  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="${8 + daysInMonth}" class="text-center py-4 text-muted">No agency attendance matrix rows found for this month.</td></tr>`;
    return;
  }

  tbody.innerHTML = rows.map(row => {
    const dayCells = Array.from({ length: daysInMonth }, (_, index) => {
      const day = `${monthPrefix}-${String(index + 1).padStart(2, '0')}`;
      const mark = row.days?.[day] || '';
      const markClass = mark ? ` mark-${mark.toLowerCase()}` : '';
      return `<td class="agency-matrix-day"><span class="agency-matrix-mark${markClass}">${mark || ''}</span></td>`;
    }).join('');
    return `<tr>
      <td>${escHtml(row.name)}</td>
      <td><span class="badge bg-secondary">${escHtml(row.em_code)}</span></td>
      <td>${escHtml(row.department || '-')}</td>
      <td>${escHtml(row.shift_name || '-')}</td>
      <td class="text-center fw-semibold text-success">${row.present_count ?? 0}</td>
      <td class="text-center fw-semibold text-danger">${row.absent_count ?? 0}</td>
      <td class="text-center fw-semibold text-primary">${row.leave_count ?? 0}</td>
      <td class="text-center fw-semibold" style="color:#8a6d00">${row.holiday_count ?? 0}</td>
      ${dayCells}
    </tr>`;
  }).join('');
}

document.querySelector('[href="#tab-agency-matrix"]')?.addEventListener('shown.bs.tab', () => {
  if (!agencyMatrixState.initialized) {
    document.getElementById('agency-matrix-month')?.addEventListener('change', loadAgencyMatrix);
    document.getElementById('agency-matrix-search')?.addEventListener('input', renderAgencyMatrixBody);
    agencyMatrixState.initialized = true;
  }
  loadAgencyMatrix();
});

const guardAttendanceState = {
  initialized: false,
  activeClientId: '',
  clients: [],
  matrixRows: [],
  matrixMonth: '<?= date('Y-m') ?>'
};

async function populateGuardLogDropdown() {
  const sel = document.getElementById('guard-log-emp');
  if (!sel || sel.options.length > 1) return;
  const d = await api('/api/employee.php', { action: 'list', status: 'ACTIVE', employee_type: 'GUARD' });
  d?.rows?.forEach(e => {
    sel.innerHTML += `<option value="${e.em_id}">${escHtml(`${e.first_name} ${e.last_name}`)} (${e.em_code})</option>`;
  });
}

async function initGuardAttendanceModule() {
  if (!guardAttendanceState.initialized) {
    await populateGuardLogDropdown();
    document.getElementById('btn-guard-log-filter')?.addEventListener('click', async () => {
      await loadGuardClientTabs();
      loadGuardLog();
    });
    document.getElementById('guard-log-from')?.addEventListener('change', async () => {
      await loadGuardClientTabs();
      loadGuardLog();
    });
    document.getElementById('guard-log-to')?.addEventListener('change', async () => {
      await loadGuardClientTabs();
      loadGuardLog();
    });
    document.getElementById('guard-log-emp')?.addEventListener('change', loadGuardLog);
    document.getElementById('guard-matrix-month')?.addEventListener('change', loadGuardMatrix);
    document.getElementById('guard-matrix-search')?.addEventListener('input', renderGuardMatrixBody);
    guardAttendanceState.initialized = true;
  }
  await loadGuardClientTabs();
  loadGuardLog();
}

async function loadGuardClientTabs() {
  const from = document.getElementById('guard-log-from').value;
  const to = document.getElementById('guard-log-to').value;
  const d = await api('/api/attendance.php', { action: 'guard_clients', from, to });
  guardAttendanceState.clients = d?.success ? (d.rows || []) : [];
  const hasActiveClient = guardAttendanceState.clients.some(c => String(c.id) === String(guardAttendanceState.activeClientId));
  if (!hasActiveClient) {
    guardAttendanceState.activeClientId = '';
  }
  renderGuardClientTabs();
  renderGuardClientSummary();
  loadGuardMatrix();
}

function renderGuardClientTabs() {
  const el = document.getElementById('guard-client-tabs');
  const tabs = [{ id: '', company_name: 'All Clients' }, ...guardAttendanceState.clients];
  el.innerHTML = tabs.map(client => `
    <li class="nav-item">
      <button type="button"
              class="nav-link ${String(guardAttendanceState.activeClientId) === String(client.id) ? 'active' : ''}"
              onclick="setActiveGuardClient('${client.id ?? ''}')">
        ${escHtml(client.company_name)}
      </button>
    </li>
  `).join('');
}

function renderGuardClientSummary() {
  const el = document.getElementById('guard-client-summary');
  if (!guardAttendanceState.clients.length) {
    el.textContent = 'No active client deployments found for the selected range.';
    return;
  }
  if (!guardAttendanceState.activeClientId) {
    el.textContent = `${guardAttendanceState.clients.length} client tab(s) available. Showing all submitted guard attendance records.`;
    return;
  }
  const client = guardAttendanceState.clients.find(c => String(c.id) === String(guardAttendanceState.activeClientId));
  if (!client) {
    el.textContent = 'Choose a client tab to filter the guard log and matrix.';
    return;
  }
  const deployed = parseInt(client.deployed_guards || 0, 10);
  const entries = parseInt(client.attendance_count || 0, 10);
  el.textContent = `${client.company_name}: ${deployed} deployed guard(s), ${entries} attendance entr${entries === 1 ? 'y' : 'ies'} in the selected date range.`;
}

function setActiveGuardClient(clientId) {
  guardAttendanceState.activeClientId = clientId || '';
  renderGuardClientTabs();
  renderGuardClientSummary();
  loadGuardLog();
  loadGuardMatrix();
}

async function loadGuardLog() {
  const from = document.getElementById('guard-log-from').value;
  const to = document.getElementById('guard-log-to').value;
  const empId = document.getElementById('guard-log-emp').value;
  const tbody = document.getElementById('guard-log-tbody');
  tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">Loading...</td></tr>';

  const params = new URLSearchParams({
    action: 'list',
    from,
    to,
    emp_id: empId,
    employee_type: 'GUARD'
  });
  if (guardAttendanceState.activeClientId) {
    params.set('client_id', guardAttendanceState.activeClientId);
  }
  const d = await api(`/api/attendance.php?${params.toString()}`);
  if (!d?.success || !d.rows.length) {
    tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No guard attendance records found.</td></tr>';
    return;
  }
  tbody.innerHTML = d.rows.map(r => `<tr>
    <td>${escHtml(r.name)}</td>
    <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
    <td>${escHtml(r.client_name || 'Unassigned')}</td>
    <td>${r.atten_date}</td>
    <td>${r.signin_time ? fmtTime(r.signin_time) : '-'}</td>
    <td>${r.signout_time ? fmtTime(r.signout_time) : '-'}</td>
    <td>${r.hours ?? '-'}</td>
    <td>${escHtml(r.place || '-')}</td>
    <td><span class="badge ${r.source === 'EXCEL' ? 'bg-info text-dark' : (r.source === 'CLIENT' ? 'bg-primary' : 'bg-secondary')}">${r.source || 'CLOCKIN'}</span></td>
    <td class="d-flex gap-1">
      <button class="btn btn-sm btn-outline-danger" onclick="delGuardAtt(${r.id})"><i class="bi bi-trash"></i></button>
    </td>
  </tr>`).join('');
}

async function delGuardAtt(id) {
  if (!await confirmDelete('Delete this guard attendance record?')) return;
  const r = await apiPost('/api/attendance.php?action=delete', { id });
  if (r?.success) {
    showToast('Deleted');
    await loadGuardClientTabs();
    loadGuardLog();
    loadGuardMatrix();
  } else {
    showToast('Error', 'error');
  }
}

async function loadGuardMatrix() {
  const tbody = document.getElementById('guard-matrix-tbody');
  const head = document.getElementById('guard-matrix-head');
  const month = document.getElementById('guard-matrix-month').value || guardAttendanceState.matrixMonth;
  guardAttendanceState.matrixMonth = month;

  if (!guardAttendanceState.activeClientId) {
    head.innerHTML = '<tr><th>Guard</th><th>Code</th><th>Post</th><th class="text-center">P</th><th class="text-center">A</th><th class="text-center">L</th><th>Select a client tab</th></tr>';
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Select a client tab above to view the monthly attendance matrix.</td></tr>';
    guardAttendanceState.matrixRows = [];
    return;
  }

  head.innerHTML = '<tr><th>Guard</th><th>Code</th><th>Post</th><th class="text-center">P</th><th class="text-center">A</th><th class="text-center">L</th><th>Loading...</th></tr>';
  tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Loading matrix...</td></tr>';

  const d = await api('/api/attendance.php', {
    action: 'guard_matrix',
    client_id: guardAttendanceState.activeClientId,
    month
  });
  if (!d?.success) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-danger">${escHtml(d?.message || 'Failed to load attendance matrix')}</td></tr>`;
    guardAttendanceState.matrixRows = [];
    return;
  }
  guardAttendanceState.matrixRows = d.rows || [];
  renderGuardMatrixHead(month);
  renderGuardMatrixBody();
}

function renderGuardMatrixHead(month) {
  const head = document.getElementById('guard-matrix-head');
  const [year, monthNum] = month.split('-').map(Number);
  const daysInMonth = new Date(year, monthNum, 0).getDate();
  const dayHeaders = Array.from({ length: daysInMonth }, (_, index) => `<th class="guard-matrix-day">${index + 1}</th>`).join('');
  head.innerHTML = `<tr><th>Guard</th><th>Code</th><th>Post</th><th class="text-center">P</th><th class="text-center">A</th><th class="text-center">L</th><th class="text-center">H</th>${dayHeaders}</tr>`;
}

function renderGuardMatrixBody() {
  const tbody = document.getElementById('guard-matrix-tbody');
  const search = (document.getElementById('guard-matrix-search').value || '').toLowerCase();
  const [year, monthNum] = (document.getElementById('guard-matrix-month').value || guardAttendanceState.matrixMonth).split('-').map(Number);
  const daysInMonth = new Date(year, monthNum, 0).getDate();
  const monthPrefix = `${year}-${String(monthNum).padStart(2, '0')}`;
  const rows = (guardAttendanceState.matrixRows || []).filter(row => {
    const haystack = `${row.name || ''} ${row.em_code || ''} ${row.post_location || ''}`.toLowerCase();
    return !search || haystack.includes(search);
  });
  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="${7 + daysInMonth}" class="text-center py-4 text-muted">No guards found for this client and month.</td></tr>`;
    return;
  }

  tbody.innerHTML = rows.map(row => {
    const dayCells = Array.from({ length: daysInMonth }, (_, index) => {
      const day = `${monthPrefix}-${String(index + 1).padStart(2, '0')}`;
      const mark = row.days?.[day] || '';
      const markClass = mark ? ` mark-${mark.toLowerCase()}` : '';
      return `<td class="guard-matrix-day"><span class="guard-matrix-mark${markClass}">${mark || ''}</span></td>`;
    }).join('');
    return `<tr>
      <td>${escHtml(row.name)}</td>
      <td><span class="badge bg-secondary">${escHtml(row.em_code)}</span></td>
      <td>${escHtml(row.post_location || '-')}</td>
      <td class="text-center fw-semibold text-success">${row.present_count ?? 0}</td>
      <td class="text-center fw-semibold text-danger">${row.absent_count ?? 0}</td>
      <td class="text-center fw-semibold text-primary">${row.leave_count ?? 0}</td>
      <td class="text-center fw-semibold" style="color:#8a6d00">${row.holiday_count ?? 0}</td>
      ${dayCells}
    </tr>`;
  }).join('');
}

document.addEventListener('DOMContentLoaded', () => {
  const activeGuardPane = document.querySelector('#section-guards.active, #section-guards.show.active');
  if (activeGuardPane) initGuardAttendanceModule();
});

function fmtTime(dt) {
  if (!dt) return '-';
  return dt.slice(11, 16) || dt.slice(0, 5);
}
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

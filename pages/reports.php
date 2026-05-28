<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
if (!isAdmin()) { redirectWithContext(appPath('/pages/dashboard.php')); }
$pageTitle = 'Reports';
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<style>
@media print {
  body * { visibility: hidden; }
  #print-area, #print-area * { visibility: visible; }
  #print-area {
    position: fixed;
    inset: 0;
    padding: 24px 32px;
    background: #fff;
    color: #000;
  }
  #print-title {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 4px;
    color: #000;
  }
  #print-meta {
    font-size: 12px;
    color: #444;
    margin-bottom: 16px;
  }
  table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    color: #000;
  }
  thead tr {
    border-bottom: 2px solid #000;
  }
  thead th {
    padding: 6px 8px;
    text-align: left;
    color: #000;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 10px;
    letter-spacing: 0.04em;
  }
  tbody td {
    border-bottom: 1px solid #ccc;
    padding: 6px 8px;
    color: #000;
  }
  tbody tr:last-child td { border-bottom: none; }
  .badge {
    background: none !important;
    color: #000 !important;
    font-weight: 600;
    border: 1px solid #999;
    padding: 1px 4px;
    border-radius: 3px;
    font-size: 10px;
  }
  .text-muted { color: #555 !important; }
  .text-danger { color: #000 !important; }
  strong { font-weight: 700; }
}
</style>

<div class="page-header">
  <div>
    <div class="module-badge"><i class="bi bi-file-earmark-bar-graph"></i> Admin &mdash; Reports</div>
  </div>
  <div class="d-flex gap-2">
    <button class="btn btn-sm btn-outline-secondary d-none" id="btn-print" onclick="printReport()">
      <i class="bi bi-printer me-1"></i>Print
    </button>
    <button class="btn btn-sm btn-outline-success d-none" id="btn-export" onclick="exportCSV()">
      <i class="bi bi-download me-1"></i>Export CSV
    </button>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-3">
    <div class="d-flex flex-wrap gap-3 align-items-end">

      <div>
        <label class="form-label small mb-1">Report Type</label>
        <select id="report-type" class="form-select form-select-sm" style="width:220px" onchange="onTypeChange()">
          <option value="">— Select a report —</option>
          <option value="attendance">Attendance Summary</option>
          <option value="payroll">Payroll Summary</option>
          <option value="leave">Leave Records</option>
          <option value="recruitment">Recruitment Pipeline</option>
        </select>
      </div>

      <div id="f-attendance" class="d-none d-flex gap-2 flex-wrap align-items-end">
        <div><label class="form-label small mb-1">From</label>
          <input type="date" id="a-from" class="form-control form-control-sm" style="width:145px" value="<?= date('Y-m-01') ?>"></div>
        <div><label class="form-label small mb-1">To</label>
          <input type="date" id="a-to" class="form-control form-control-sm" style="width:145px" value="<?= date('Y-m-d') ?>"></div>
        <div><label class="form-label small mb-1">Employee</label>
          <select id="a-emp" class="form-select form-select-sm" style="width:190px">
            <option value="all">All Employees</option>
          </select></div>
      </div>

      <div id="f-payroll" class="d-none d-flex gap-2 flex-wrap align-items-end">
        <div><label class="form-label small mb-1">From</label>
          <input type="date" id="p-from" class="form-control form-control-sm" style="width:160px" value="<?= date('Y-m-01') ?>"></div>
        <div><label class="form-label small mb-1">To</label>
          <input type="date" id="p-to" class="form-control form-control-sm" style="width:160px" value="<?= date('Y-m-t') ?>"></div>
      </div>

      <div id="f-leave" class="d-none d-flex gap-2 flex-wrap align-items-end">
        <div><label class="form-label small mb-1">Month</label>
          <input type="month" id="l-month" class="form-control form-control-sm" style="width:160px" value="<?= date('Y-m') ?>"></div>
        <div><label class="form-label small mb-1">Employee</label>
          <select id="l-emp" class="form-select form-select-sm" style="width:190px">
            <option value="all">All Employees</option>
          </select></div>
      </div>

      <div id="f-recruitment" class="d-none d-flex gap-2 flex-wrap align-items-end">
        <div><label class="form-label small mb-1">Status</label>
          <select id="r-status" class="form-select form-select-sm" style="width:170px">
            <option value="">All Statuses</option>
            <option>Pending</option><option>Shortlisted</option>
            <option>Interviewed</option><option>Hired</option><option>Rejected</option>
          </select></div>
        <div><label class="form-label small mb-1">Position</label>
          <input type="text" id="r-position" class="form-control form-control-sm" style="width:190px" placeholder="All positions"></div>
      </div>

      <button class="btn btn-sm btn-primary" id="btn-generate" onclick="generate()" disabled>
        <i class="bi bi-search me-1"></i>Generate
      </button>

    </div>
  </div>
</div>

<div id="results-wrap" class="d-none">
  <div class="card">
    <div class="card-body p-0">
      <div id="print-area">
        <div id="print-header" class="d-flex align-items-center gap-3 mb-3" style="border-bottom:1px solid #e9ecef;padding-bottom:12px;">
          <img src="../logo.png" alt="SCUD Logo" style="width:52px;height:52px;object-fit:contain;" />
          <div>
            <div style="font-size:14px;font-weight:700;letter-spacing:.8px;">SCUD MANAGEMENT SYSTEM</div>
            <div style="font-size:12px;color:#6c757d;">Investigation &amp; Security Agency, Inc.</div>
          </div>
        </div>
        <div id="print-title"></div>
        <div id="print-meta"></div>
        <div id="report-table-wrap"></div>
        <div id="print-footer-totals" class="d-none d-print-block mt-3 text-end small text-muted"></div>
      </div>
    </div>
  </div>
  <div id="p-totals" class="d-none d-print-none mt-2 px-1 text-end small text-muted"></div>
</div>

<script>
const statusColors      = { Pending:'warning', Shortlisted:'info', Interviewed:'primary', Hired:'success', Rejected:'danger' };
const leaveStatusColors = { Approve:'success', 'Not Approve':'secondary', Rejected:'danger' };

let _currentType = '';
let _reportData  = [];

function onTypeChange() {
  _currentType = document.getElementById('report-type').value;
  ['attendance','payroll','leave','recruitment'].forEach(t => {
    document.getElementById('f-' + t).classList.toggle('d-none', t !== _currentType);
  });
  document.getElementById('btn-generate').disabled = !_currentType;
  document.getElementById('results-wrap').classList.add('d-none');
  document.getElementById('p-totals').classList.add('d-none');
  showActions(false);
  _reportData = [];
}

document.addEventListener('DOMContentLoaded', async () => {
  const empRes = await api('/api/employee.php', { action: 'list', status: 'ACTIVE' });
  if (empRes?.success) {
    empRes.rows.forEach(e => {
      // FIX: use em_id (integer) as value — both attendance and leave APIs filter on emp_id integer
      const opt = `<option value="${e.em_id}">${e.first_name} ${e.last_name}</option>`;
      document.getElementById('a-emp').innerHTML += opt;
      document.getElementById('l-emp').innerHTML += opt;
    });
  }
});

function generate() {
  if (!_currentType) return;
  const btn = document.getElementById('btn-generate');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Generating…';
  const restore = () => {
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-search me-1"></i>Generate';
    document.getElementById('btn-generate').disabled = false;
  };
  let p;
  if      (_currentType === 'attendance')  p = loadAttendance();
  else if (_currentType === 'payroll')     p = loadPayroll();
  else if (_currentType === 'leave')       p = loadLeave();
  else if (_currentType === 'recruitment') p = loadRecruitment();
  else { restore(); return; }
  p.finally(restore);
}

function showResults(html, title, meta) {
  document.getElementById('print-title').textContent = title;
  document.getElementById('print-meta').textContent  = meta;
  document.getElementById('report-table-wrap').innerHTML = html;
  document.getElementById('print-footer-totals').textContent = '';
  document.getElementById('results-wrap').classList.remove('d-none');
}
function showActions(show) {
  document.getElementById('btn-print').classList.toggle('d-none', !show);
  document.getElementById('btn-export').classList.toggle('d-none', !show);
}
function showEmpty(cols) {
  showResults(`<table class="table mb-0"><tbody><tr><td colspan="${cols}" class="text-center py-4 text-muted">No data found for the selected filters</td></tr></tbody></table>`, '', '');
  showActions(false);
  _reportData = [];
}

async function loadAttendance() {
  const from  = document.getElementById('a-from').value;
  const to    = document.getElementById('a-to').value;
  const empId = document.getElementById('a-emp').value;
  const data  = await api('/api/attendance.php', { action: 'report', from, to, emp_id: empId });
  if (!data?.success || !data.rows.length) { showEmpty(6); return; }
  _reportData = data.rows;
  const html = `<table class="table table-hover mb-0">
    <thead><tr><th>Name</th><th>Code</th><th>Days Present</th><th>Total Hours</th><th>Late Minutes</th><th>OT Hours</th></tr></thead>
    <tbody>${data.rows.map(r => {
      const days = parseInt(r.days_present||0), hrs = parseFloat(r.total_hours||0);
      const late = parseInt(r.late_minutes||0), ot = parseFloat(r.ot_hours||0);
      return `<tr>
        <td>${r.name}</td>
        <td><span class="badge bg-secondary">${r.em_code}</span></td>
        <td>${days}</td><td>${hrs}h</td>
        <td>${late>0?`<span class="badge bg-danger">${late}m</span>`:'<span class="text-muted">0m</span>'}</td>
        <td>${ot>0?`<span class="badge bg-info text-dark">${ot}h</span>`:'<span class="text-muted">0</span>'}</td>
      </tr>`;
    }).join('')}</tbody></table>`;
  showResults(html, 'Attendance Summary Report', `Period: ${from} to ${to}`);
  showActions(true);
}

async function loadPayroll() {
  const from = document.getElementById('p-from').value;
  const to = document.getElementById('p-to').value;
  const data = await api('/api/payroll.php', { action: 'report', from, to });
  const totDiv = document.getElementById('p-totals');
  if (!data?.success || !data.rows.length) { showEmpty(9); totDiv.classList.add('d-none'); return; }
  _reportData = data.rows;
  const html = `<table class="table table-hover mb-0">
    <thead><tr>
      <th>Name</th><th>Code</th>
      <th>Basic Pay</th><th>Allowance</th><th>Deduction</th><th>Net Salary</th>
      <th title="Worked / Scheduled days">Days</th>
      <th title="Overtime hours">OT Hrs</th>
      <th title="Late minutes">Late Min</th>
    </tr></thead>
    <tbody>${data.rows.map(r => {
      const worked  = r.worked_days  != null ? r.worked_days  : '—';
      const absent  = r.absent_days  != null ? r.absent_days  : null;
      const otHrs   = r.ot_hours     != null ? parseFloat(r.ot_hours).toFixed(1)  : '—';
      const lateMins= r.late_minutes != null ? r.late_minutes : '—';
      const daysBadge = absent > 0
        ? `<span class="badge bg-danger">${worked}<span style="opacity:.7;font-weight:400"> / ${parseInt(worked||0)+parseInt(absent||0)}</span></span>`
        : `<span class="badge bg-success">${worked}</span>`;
      const otBadge   = r.ot_hours > 0    ? `<span class="badge bg-warning text-dark">${otHrs}h</span>`  : `<span class="text-muted">—</span>`;
      const lateBadge = r.late_minutes > 0 ? `<span class="badge bg-danger">${lateMins}m</span>`         : `<span class="text-muted">—</span>`;
      return `<tr>
        <td>${r.name}</td>
        <td><span class="badge bg-secondary">${r.em_code}</span></td>
        <td>${fmt(r.basic)}</td><td>${fmt(r.allowance)}</td>
        <td class="text-danger">${fmt(r.deduction)}</td>
        <td><strong>${fmt(r.net_salary)}</strong></td>
        <td>${daysBadge}</td><td>${otBadge}</td><td>${lateBadge}</td>
      </tr>`;
    }).join('')}</tbody></table>`;
  showResults(html, 'Payroll Summary Report', `Period: ${from} to ${to}`);
  const t = data.totals;
  const totalsHtml = `Total Basic: <strong>${fmt(t.basic)}</strong> &nbsp;|&nbsp; Allowance: <strong>${fmt(t.allowance)}</strong> &nbsp;|&nbsp; Deductions: <strong class="text-danger">${fmt(t.deduction)}</strong> &nbsp;|&nbsp; Net Payroll: <strong class="text-success">${fmt(t.net_salary)}</strong>`;
  totDiv.innerHTML = totalsHtml;
  totDiv.classList.remove('d-none');
  document.getElementById('print-footer-totals').innerHTML = totalsHtml;
  showActions(true);
}
function fmt(v) { return '\u20b1' + parseFloat(v||0).toLocaleString('en-PH', { minimumFractionDigits:2 }); }

async function loadLeave() {
  const [year, month] = document.getElementById('l-month').value.split('-');
  const empId = document.getElementById('l-emp').value;
  const data  = await api('/api/leave.php', { action: 'report', month, year, emp_id: empId });
  if (!data?.success || !data.rows.length) { showEmpty(7); return; }
  _reportData = data.rows;
  const html = `<table class="table table-hover mb-0">
    <thead><tr><th>Name</th><th>Code</th><th>Leave Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th></tr></thead>
    <tbody>${data.rows.map(r => {
      const sc = leaveStatusColors[r.leave_status] || 'secondary';
      return `<tr>
        <td>${r.name}</td>
        <td><span class="badge bg-secondary">${r.em_code}</span></td>
        <td>${r.leave_type_name||'&mdash;'}</td>
        <td>${fmtDate(r.start_date)}</td><td>${fmtDate(r.end_date)}</td>
        <td>${r.no_of_days||'&mdash;'}</td>
        <td><span class="badge bg-${sc}">${r.leave_status}</span></td>
      </tr>`;
    }).join('')}</tbody></table>`;
  showResults(html, 'Leave Records Report', `Month: ${document.getElementById('l-month').value}`);
  showActions(true);
}

async function loadRecruitment() {
  const status   = document.getElementById('r-status').value;
  const position = document.getElementById('r-position').value.trim().toLowerCase();
  const data = await api('/api/recruitment.php', { action: 'list', status });
  let rows = data?.rows || [];
  if (position) rows = rows.filter(r => (r.position_applied||'').toLowerCase().includes(position));
  if (!rows.length) { showEmpty(6); return; }
  _reportData = rows;
  const html = `<table class="table table-hover mb-0">
    <thead><tr><th>Name</th><th>Position Applied</th><th>Applied Date</th><th>Status</th><th>Phone</th><th>Email</th></tr></thead>
    <tbody>${rows.map(r => `<tr>
      <td><strong>${r.first_name} ${r.last_name}</strong></td>
      <td>${r.position_applied||'&mdash;'}</td>
      <td>${fmtDate(r.applied_date)}</td>
      <td><span class="badge bg-${statusColors[r.status]||'secondary'}">${r.status}</span></td>
      <td>${r.phone||'&mdash;'}</td><td>${r.email||'&mdash;'}</td>
    </tr>`).join('')}</tbody></table>`;
  showResults(html, 'Recruitment Pipeline Report', `Status: ${status||'All'}`);
  showActions(true);
}

function printReport() { window.print(); }

function exportCSV() {
  if (!_reportData.length) return;
  let headers = [], rows = [], filename = '';
  if (_currentType === 'attendance') {
    headers  = ['Name','Code','Days Present','Total Hours','Late Minutes','OT Hours'];
    rows     = _reportData.map(r => [r.name, r.em_code, r.days_present||0, r.total_hours||0, r.late_minutes||0, r.ot_hours||0]);
    filename = `attendance_${document.getElementById('a-from').value}_to_${document.getElementById('a-to').value}`;
  } else if (_currentType === 'payroll') {
    headers  = ['Name','Code','Basic Pay','Allowance','Deduction','Net Salary','Days Worked','Absent Days','OT Hours','Late Minutes'];
    rows     = _reportData.map(r => [r.name, r.em_code, r.basic, r.allowance, r.deduction, r.net_salary, r.worked_days??'', r.absent_days??'', r.ot_hours??'', r.late_minutes??'']);
    filename = `payroll_${document.getElementById('p-from').value}_to_${document.getElementById('p-to').value}`;
  } else if (_currentType === 'leave') {
    headers  = ['Name','Code','Leave Type','From','To','Days','Status'];
    rows     = _reportData.map(r => [r.name, r.em_code, r.leave_type_name, r.start_date, r.end_date, r.no_of_days, r.leave_status]);
    filename = `leave_${document.getElementById('l-month').value}`;
  } else if (_currentType === 'recruitment') {
    headers  = ['Name','Position Applied','Applied Date','Status','Phone','Email'];
    rows     = _reportData.map(r => [`${r.first_name} ${r.last_name}`, r.position_applied, r.applied_date, r.status, r.phone, r.email]);
    filename = `recruitment_report`;
  }
  const csv  = [headers, ...rows].map(row => row.map(c => `"${c??''}"`).join(',')).join('\n');
  const blob = new Blob([csv], { type:'text/csv' });
  const a    = document.createElement('a');
  a.href     = URL.createObjectURL(blob);
  a.download = filename + '.csv';
  a.click();
}
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

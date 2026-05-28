<?php
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";
requireLogin();
$_pageRole = $_SESSION['user']['role'] ?? '';
if (!in_array($_pageRole, ['ADMIN', 'SUPER ADMIN', 'ADMIN HR', 'OPERATION SUPERVISOR', 'RECRUITMENT OFFICE'])) {
    redirectWithContext(appPath('/pages/dashboard.php'));
}
$pageTitle = "Leave Management";
$extraJs   = "leave.js";
$user      = currentUser();
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="page-header">
  <div>
    <div class="module-badge"><i class="bi bi-calendar2-minus"></i> Module 2 — Leave & Holidays</div>
  </div>
  <div id="tab-actions"></div>
</div>

<ul class="nav nav-tabs mb-3 sidebar-driven-tabs" id="leaveTabs">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-applications" onclick="setTabActions('applications')"><i class="bi bi-calendar-x me-1"></i>Applications</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-balance" onclick="setTabActions('balance')"><i class="bi bi-calendar3 me-1"></i>Balance</a></li>
  <?php if (isAdmin() || in_array($user['role'] ?? '', ['ADMIN HR','RECRUITMENT OFFICE'])): ?>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-types" onclick="setTabActions('types')"><i class="bi bi-tags me-1"></i>Leave Types</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-holidays" onclick="setTabActions('holidays')"><i class="bi bi-calendar-heart me-1"></i>Holidays</a></li>
  <?php endif; ?>
</ul>

<div class="tab-content">

  <div class="tab-pane fade show active" id="tab-applications">
    <div class="filter-bar">
      <select id="lv-status" class="form-select form-select-sm" style="width:160px" onchange="loadLeaves()">
        <option value="">All Status</option>
        <option>Not Approve</option><option>Approve</option><option>Rejected</option>
      </select>
    </div>
    <div class="card"><div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead><tr><th>Employee</th><th>Leave Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody id="lv-tbody"><tr><td colspan="8" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div>
  </div>

  <div class="tab-pane fade" id="tab-balance">
    <div class="card">
      <div class="card-header d-flex align-items-center gap-3">
        <span class="me-auto">Leave Balance</span>
        <!-- Fix BUG-20: Year selector so admins can view historical balances -->
        <label class="mb-0 small text-muted">Year:</label>
        <select id="lb-year" class="form-select form-select-sm" style="width:auto"
                onchange="loadBalance()">
          <?php
            $currentYear = (int)date('Y');
            for ($y = $currentYear + 1; $y >= $currentYear - 3; $y--) {
                $sel = ($y === $currentYear) ? 'selected' : '';
                echo "<option value=\"$y\" $sel>$y</option>";
            }
          ?>
        </select>
      </div>
      <div class="card-body p-0">
        <table class="table table-hover mb-0">
          <thead><tr><th>Employee</th><th>Code</th><th>Leave Type</th><th>Allocated</th><th>Used</th><th>Remaining</th></tr></thead>
          <tbody id="lb-tbody"><tr><td colspan="6" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="tab-types">
    <div class="card"><div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead><tr><th>Name</th><th>Max Days</th><th>Actions</th></tr></thead>
        <tbody id="lt-tbody"><tr><td colspan="3" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div>
  </div>

  <div class="tab-pane fade" id="tab-holidays">
    <div class="card"><div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead><tr><th>Name</th><th>From</th><th>To</th><th>Days</th><th>Year</th><th>Actions</th></tr></thead>
        <tbody id="hol-tbody"><tr><td colspan="6" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div>
  </div>

</div>

<!-- Apply Leave Modal -->
<div class="modal fade" id="lvModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Apply Leave</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Employee *</label><select id="lv-emp" class="form-select"><option value="">— Select —</option></select></div>
      <div class="mb-3"><label class="form-label">Leave Type *</label><select id="lv-type" class="form-select"><option value="">— Select —</option></select></div>
      <div class="row g-2">
        <div class="col-6"><label class="form-label">Start Date *</label><input type="date" id="lv-start" class="form-control" onchange="calcLeaveDaysPreview()"></div>
        <div class="col-6"><label class="form-label">End Date *</label><input type="date" id="lv-end" class="form-control" onchange="calcLeaveDaysPreview()"></div>
      </div>
      <div class="mt-1 mb-2" style="min-height:20px">
        <span id="lv-days-preview" style="font-size:12px;font-weight:600;"></span>
      </div>
      <div class="mt-2"><label class="form-label">Reason</label><textarea id="lv-reason" class="form-control" rows="3"></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="applyLeave()">Submit</button>
    </div>
  </div></div>
</div>

<!-- Leave Type Modal -->
<div class="modal fade" id="ltModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="ltTitle">Add Leave Type</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="lt-id">
      <div class="mb-3"><label class="form-label">Name</label><input type="text" id="lt-name" class="form-control"></div>
      <div class="mb-3"><label class="form-label">Max Days</label><input type="number" id="lt-days" class="form-control" value="5"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveLT()">Save</button>
    </div>
  </div></div>
</div>

<!-- Holiday Modal -->
<div class="modal fade" id="holModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Add Holiday</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Holiday Name</label><input type="text" id="hol-name" class="form-control"></div>
      <div class="row g-2">
        <div class="col-6"><label class="form-label">From</label><input type="date" id="hol-from" class="form-control"></div>
        <div class="col-6"><label class="form-label">To</label><input type="date" id="hol-to" class="form-control"></div>
      </div>
      <div class="row g-2 mt-1">
        <div class="col-6"><label class="form-label">Number of Days</label><input type="number" id="hol-days" class="form-control" value="1"></div>
        <div class="col-6"><label class="form-label">Year</label><input type="number" id="hol-year" class="form-control" value="<?= date('Y') ?>"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveHoliday()">Save</button>
    </div>
  </div></div>
</div>


<script>
(function () {
  const canManage = <?= (isAdmin() || in_array($user['role'] ?? '', ['ADMIN HR', 'RECRUITMENT OFFICE'])) ? 'true' : 'false' ?>;
  const leaveTabBtns = {
    applications: `<button class="btn btn-primary btn-sm" onclick="openApplyModal()"><i class="bi bi-plus-lg me-1"></i>Apply Leave</button>`,
    balance:      '',
    types:        canManage ? `<button class="btn btn-primary btn-sm" onclick="openAddLT()"><i class="bi bi-plus-lg me-1"></i>Add Leave Type</button>` : '',
    holidays:     canManage ? `<button class="btn btn-primary btn-sm" onclick="openAddHoliday()"><i class="bi bi-plus-lg me-1"></i>Add Holiday</button>` : '',
  };
  window.setTabActions = function (tab) {
    const el = document.getElementById('tab-actions');
    if (el) el.innerHTML = leaveTabBtns[tab] ?? '';
  };
  document.addEventListener('DOMContentLoaded', () => setTabActions('applications'));
})();
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

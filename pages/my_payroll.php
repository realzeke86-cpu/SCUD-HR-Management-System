<?php
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";
requireLogin();

// Get current user's employee ID
$currentUserId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0;
$userRole = $_SESSION['user']['role'] ?? '';
$empId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0;

// For admin/payroll staff, show payroll history with filtering
// For regular employees, show only their own payroll history
$isAdmin = in_array($userRole, ['ADMIN', 'SUPER ADMIN', 'PAYROLL OFFICE', 'ADMIN HR']);

$pageTitle = $isAdmin ? "Payroll Records" : "My Payroll History";
$extraJs = "my_payroll.js";
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="page-header">
  <div>
    <div class="module-badge"><i class="bi bi-cash-coin"></i> <?= $isAdmin ? "Payroll Records" : "My Payroll History" ?></div>
  </div>
</div>

<?php if ($isAdmin): ?>
  <!-- ADMIN VIEW: Searchable payroll records -->
  <div class="card mb-3">
    <div class="card-body">
      <div class="row g-3 align-items-end">
        <div class="col-md-2">
          <label class="form-label">Month</label>
          <select id="filter-month" class="form-select form-select-sm">
            <?php for($m=1;$m<=12;$m++): ?>
              <option value="<?= $m ?>" <?= date('n')==$m ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Year</label>
          <input type="number" id="filter-year" class="form-control form-control-sm" value="<?= date('Y') ?>" min="2020" max="<?= date('Y')+1 ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Employee</label>
          <select id="filter-employee" class="form-select form-select-sm">
            <option value="">All Employees</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Type</label>
          <select id="filter-type" class="form-select form-select-sm">
            <option value="">All Types</option>
            <option value="AGENCY">Agency Staff</option>
            <option value="GUARD">Guards</option>
          </select>
        </div>
        <div class="col-md-3" id="filter-client-col" style="display:none;">
          <label class="form-label">Client</label>
          <select id="filter-client" class="form-select form-select-sm">
            <option value="">All Clients</option>
          </select>
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary btn-sm w-100" onclick="loadPayrollRecords()">
            <i class="bi bi-search me-1"></i>Search
          </button>
        </div>
      </div>
    </div>
  </div>
<?php else: ?>
  <!-- EMPLOYEE VIEW: Simple month/year selector for their own records -->
  <div class="card mb-3">
    <div class="card-body">
      <div class="row g-3 align-items-end">
        <div class="col-md-3">
          <label class="form-label">Month</label>
          <select id="filter-month" class="form-select form-select-sm">
            <?php for($m=1;$m<=12;$m++): ?>
              <option value="<?= $m ?>" <?= date('n')==$m ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Year</label>
          <input type="number" id="filter-year" class="form-control form-control-sm" value="<?= date('Y') ?>" min="2020" max="<?= date('Y')+1 ?>">
        </div>
        <div class="col-md-3">
          <button class="btn btn-primary btn-sm w-100" onclick="loadMyPayroll()">
            <i class="bi bi-search me-1"></i>View Payslip
          </button>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<!-- PAYROLL RECORDS TABLE -->
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Employee</th>
            <th>Code</th>
            <?php if ($isAdmin): ?>
              <th>Type</th>
              <th>Shift/Dept</th>
            <?php endif; ?>
            <th>Period</th>
            <th>Basic Salary</th>
            <th>Allowance</th>
            <th>Deduction</th>
            <th>Net Pay</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody id="payroll-tbody">
          <tr>
            <td colspan="<?= $isAdmin ? '11' : '9' ?>" class="text-center py-4 text-muted">
              <span class="spinner-border spinner-border-sm me-2"></span>Loading payroll records...
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- PAYSLIP DETAIL MODAL -->
<div class="modal fade" id="payslipDetailModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Payslip — <span id="ps-emp-name"></span></h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="ps-detail"></div>
      <div class="modal-footer">
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-outline-primary btn-sm" onclick="printPayslip()">
          <i class="bi bi-printer me-1"></i>Print
        </button>
      </div>
    </div>
  </div>
</div>

<script>
window.__myPayrollConfig = {
  isAdmin: <?= $isAdmin ? 'true' : 'false' ?>,
  currentEmpId: <?= (int)$empId ?>
};
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

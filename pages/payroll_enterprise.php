<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

if (!isAdmin() && !hasAnyRole(['PAYROLL OFFICE', 'ADMIN HR'])) {
    redirectWithContext(appPath('/pages/dashboard.php'));
}

$pageTitle = 'Enterprise Payroll';
$extraJs = 'payroll_enterprise.js';
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="page-header">
  <div>
    <div class="module-badge"><i class="bi bi-bank2"></i> Enterprise Payroll Console</div>
    <div class="text-muted" style="font-size:13px;">Batch-driven, snapshot-based payroll workflow for enterprise operations.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= htmlspecialchars(appPath('/pages/payroll.php')) ?>" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left-right me-1"></i>Legacy Payroll
    </a>
  </div>
</div>

<div class="row g-3 mb-3" id="enterprise-payroll-summary">
  <div class="col-6 col-md-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted" style="font-size:12px;">Draft Batches</div>
        <div class="fw-bold fs-4" id="ep-sum-draft">0</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted" style="font-size:12px;">For Approval</div>
        <div class="fw-bold fs-4 text-warning" id="ep-sum-approval">0</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted" style="font-size:12px;">Released Batches</div>
        <div class="fw-bold fs-4 text-success" id="ep-sum-released">0</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted" style="font-size:12px;">Current Month Net</div>
        <div class="fw-bold fs-4 text-primary" id="ep-sum-net">PHP 0.00</div>
      </div>
    </div>
  </div>
</div>

<ul class="nav nav-tabs mb-3 sidebar-driven-tabs" id="enterprisePayrollTabs">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#ep-dashboard">Payroll Dashboard</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#ep-create">Create Payroll</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#ep-list">Payroll List</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#ep-profiles">Employee Payroll Setup</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#ep-adjustments">Adjustment Payroll</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#ep-final-pay">Final Pay</a></li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="ep-dashboard">
    <div class="row g-3">
      <div class="col-lg-8">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Recent Payroll Batches</span>
            <button class="btn btn-sm btn-outline-secondary" id="btn-ep-refresh-dashboard">
              <i class="bi bi-arrow-clockwise me-1"></i>Refresh
            </button>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead>
                  <tr>
                    <th>Batch</th>
                    <th>Type</th>
                    <th>Cutoff</th>
                    <th>Employees</th>
                    <th>Total Net</th>
                    <th>Status</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody id="ep-dashboard-batches">
                  <tr><td colspan="7" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading dashboard...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="card mb-3">
          <div class="card-header fw-semibold">Workflow Guardrails</div>
          <div class="card-body small text-muted">
            <div class="mb-2">Draft: batch can be reprocessed and filters can be updated.</div>
            <div class="mb-2">For Approval: payroll is snapshotted and waiting for approval.</div>
            <div class="mb-2">Approved: batch is locked and becomes release-ready.</div>
            <div class="mb-2">Released: mirrored to legacy payroll history for compatibility.</div>
            <div>Archived: payroll remains immutable for audit and reporting.</div>
          </div>
        </div>
        <div class="card">
          <div class="card-header fw-semibold">Reports and Payslips</div>
          <div class="card-body">
            <div class="d-grid gap-2">
              <button class="btn btn-outline-primary btn-sm" id="btn-ep-open-list">
                <i class="bi bi-receipt me-1"></i>Open Payroll List
              </button>
              <button class="btn btn-outline-secondary btn-sm" id="btn-ep-open-profiles">
                <i class="bi bi-person-gear me-1"></i>Open Employee Payroll Setup
              </button>
              <div class="small text-muted mt-2">Batch details include employee-level payslip lines, deductions, release history, and legacy bridge status.</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="ep-create">
    <div class="card">
      <div class="card-header fw-semibold">Create Payroll Batch</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">Batch Type</label>
            <select class="form-select form-select-sm" id="ep-batch-type">
              <option value="REGULAR">Regular Payroll</option>
              <option value="ADJUSTMENT">Adjustment Payroll</option>
              <option value="FINAL_PAY">Final Pay</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Schedule</label>
            <select class="form-select form-select-sm" id="ep-schedule-type">
              <option value="CUSTOM">Custom</option>
              <option value="MONTHLY">Monthly</option>
              <option value="SEMI_MONTHLY">Semi-Monthly</option>
              <option value="WEEKLY">Weekly</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Pay Date</label>
            <input type="date" class="form-control form-control-sm" id="ep-pay-date">
          </div>
          <div class="col-md-3">
            <label class="form-label">Cutoff Start</label>
            <input type="date" class="form-control form-control-sm" id="ep-cutoff-start">
          </div>
          <div class="col-md-3">
            <label class="form-label">Cutoff End</label>
            <input type="date" class="form-control form-control-sm" id="ep-cutoff-end">
          </div>
          <div class="col-md-3">
            <label class="form-label">Department</label>
            <select class="form-select form-select-sm" id="ep-department">
              <option value="">All Departments</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Target Employee</label>
            <select class="form-select form-select-sm" id="ep-target-employee">
              <option value="">Optional single-employee batch</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Batch Name</label>
            <input type="text" class="form-control form-control-sm" id="ep-batch-name" placeholder="Example: May 1-15 Payroll Batch">
          </div>
          <div class="col-12">
            <label class="form-label">Remarks</label>
            <textarea class="form-control form-control-sm" id="ep-remarks" rows="3" placeholder="Notes, release instructions, resignation settlement context, or site-specific handling."></textarea>
          </div>
        </div>
        <div class="d-flex gap-2 mt-3">
          <button class="btn btn-primary btn-sm" id="btn-ep-create-batch">
            <i class="bi bi-plus-circle me-1"></i>Create Draft Batch
          </button>
          <button class="btn btn-outline-primary btn-sm" id="btn-ep-create-and-process">
            <i class="bi bi-calculator me-1"></i>Create and Process
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="ep-list">
    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-3 align-items-end">
          <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select form-select-sm" id="ep-filter-status">
              <option value="">All Statuses</option>
              <option value="Draft">Draft</option>
              <option value="For Approval">For Approval</option>
              <option value="Approved">Approved</option>
              <option value="Released">Released</option>
              <option value="Archived">Archived</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Type</label>
            <select class="form-select form-select-sm" id="ep-filter-type">
              <option value="">All Types</option>
              <option value="REGULAR">Regular</option>
              <option value="ADJUSTMENT">Adjustment</option>
              <option value="FINAL_PAY">Final Pay</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">From</label>
            <input type="date" class="form-control form-control-sm" id="ep-filter-from">
          </div>
          <div class="col-md-2">
            <label class="form-label">To</label>
            <input type="date" class="form-control form-control-sm" id="ep-filter-to">
          </div>
          <div class="col-md-2">
            <button class="btn btn-primary btn-sm w-100" id="btn-ep-load-batches">
              <i class="bi bi-search me-1"></i>Load Batches
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Payroll Code</th>
                <th>Type</th>
                <th>Cutoff Dates</th>
                <th>Employee Count</th>
                <th>Total Gross</th>
                <th>Total Deductions</th>
                <th>Total Net</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="ep-batch-tbody">
              <tr><td colspan="9" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading payroll batches...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="ep-profiles">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Employee Payroll Profiles</span>
        <button class="btn btn-sm btn-outline-secondary" id="btn-ep-refresh-profiles">
          <i class="bi bi-arrow-clockwise me-1"></i>Refresh
        </button>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Employee</th>
                <th>Type</th>
                <th>Schedule</th>
                <th>Rate Basis</th>
                <th>Basic Salary</th>
                <th>Daily Rate</th>
                <th>Govt Deductions</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="ep-profile-tbody">
              <tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading payroll profiles...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="ep-adjustments">
    <div class="card mb-3">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div class="small text-muted">Approved adjustments are injected into payroll snapshots during batch processing.</div>
        <button class="btn btn-primary btn-sm" id="btn-ep-add-adjustment">
          <i class="bi bi-plus-circle me-1"></i>Add Adjustment
        </button>
      </div>
    </div>
    <div class="card">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Employee</th>
                <th>Type</th>
                <th>Entry</th>
                <th>Label</th>
                <th>Amount</th>
                <th>Effective</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="ep-adjustment-tbody">
              <tr><td colspan="7" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading adjustments...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="ep-final-pay">
    <div class="card">
      <div class="card-header fw-semibold">Final Pay Handling</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Resigned Employee</label>
            <select class="form-select form-select-sm" id="ep-final-employee">
              <option value="">Select employee</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Settlement Start</label>
            <input type="date" class="form-control form-control-sm" id="ep-final-start">
          </div>
          <div class="col-md-3">
            <label class="form-label">Settlement End</label>
            <input type="date" class="form-control form-control-sm" id="ep-final-end">
          </div>
          <div class="col-12">
            <label class="form-label">Settlement Notes</label>
            <textarea class="form-control form-control-sm" id="ep-final-remarks" rows="3" placeholder="Include separation date, unpaid salary coverage, loan offsets, leave conversions, and release notes."></textarea>
          </div>
        </div>
        <div class="d-flex gap-2 mt-3">
          <button class="btn btn-primary btn-sm" id="btn-ep-create-final-pay">
            <i class="bi bi-person-x me-1"></i>Create Final Pay Batch
          </button>
          <div class="small text-muted align-self-center">Use this when an employee requires a dedicated final settlement workflow.</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="epBatchDetailModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Payroll Batch Details</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="ep-batch-detail-summary" class="alert alert-info py-2 px-3 small">Loading batch details...</div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Employee</th>
                <th>Scope</th>
                <th>Worked</th>
                <th>Gross</th>
                <th>Deductions</th>
                <th>Net</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="ep-batch-detail-tbody">
              <tr><td colspan="8" class="text-center py-4 text-muted">Loading details...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer d-flex justify-content-between">
        <div class="d-flex gap-2">
          <button class="btn btn-outline-primary btn-sm" id="btn-ep-batch-process">Process</button>
          <button class="btn btn-outline-warning btn-sm" id="btn-ep-batch-approve">Approve</button>
          <button class="btn btn-outline-success btn-sm" id="btn-ep-batch-release">Release</button>
          <button class="btn btn-outline-secondary btn-sm" id="btn-ep-batch-archive">Archive</button>
          <button class="btn btn-outline-danger btn-sm" id="btn-ep-batch-reopen">Reopen</button>
        </div>
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="epProfileModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Employee Payroll Setup</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="ep-profile-emp-id">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Employee</label>
            <input type="text" class="form-control form-control-sm" id="ep-profile-employee-name" readonly>
          </div>
          <div class="col-md-3">
            <label class="form-label">Schedule</label>
            <select class="form-select form-select-sm" id="ep-profile-schedule">
              <option value="MONTHLY">Monthly</option>
              <option value="SEMI_MONTHLY">Semi-Monthly</option>
              <option value="WEEKLY">Weekly</option>
              <option value="DAILY">Daily</option>
              <option value="CUSTOM">Custom</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Rate Basis</label>
            <select class="form-select form-select-sm" id="ep-profile-rate-basis">
              <option value="MONTHLY">Monthly</option>
              <option value="DAILY">Daily</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Basic Salary</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-basic">
          </div>
          <div class="col-md-4">
            <label class="form-label">Daily Rate</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-daily">
          </div>
          <div class="col-md-4">
            <label class="form-label">Hourly Rate</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-hourly">
          </div>
          <div class="col-md-4">
            <label class="form-label">Transport Allowance</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-transport">
          </div>
          <div class="col-md-4">
            <label class="form-label">Meal Allowance</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-meal">
          </div>
          <div class="col-md-4">
            <label class="form-label">Other Allowance</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-other-allowance">
          </div>
          <div class="col-md-3">
            <label class="form-label">SSS</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-sss">
          </div>
          <div class="col-md-3">
            <label class="form-label">PhilHealth</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-philhealth">
          </div>
          <div class="col-md-3">
            <label class="form-label">Pag-IBIG</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-pagibig">
          </div>
          <div class="col-md-3">
            <label class="form-label">Tax</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-tax">
          </div>
          <div class="col-md-4">
            <label class="form-label">Provident Fund</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-provident">
          </div>
          <div class="col-md-4">
            <label class="form-label">Fixed Deduction</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-profile-fixed-deduction">
          </div>
          <div class="col-md-4">
            <label class="form-label">Effectivity</label>
            <input type="date" class="form-control form-control-sm" id="ep-profile-effective-date">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-primary btn-sm" id="btn-ep-save-profile">Save Profile</button>
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="epAdjustmentModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Payroll Adjustment</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="ep-adjustment-id">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">Employee</label>
            <select class="form-select form-select-sm" id="ep-adjustment-employee">
              <option value="">Select employee</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Adjustment Type</label>
            <select class="form-select form-select-sm" id="ep-adjustment-type">
              <option value="EARNING">Earning</option>
              <option value="DEDUCTION">Deduction</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Entry Type</label>
            <select class="form-select form-select-sm" id="ep-adjustment-entry-type">
              <option value="ALLOWANCE">Allowance</option>
              <option value="BONUS">Bonus</option>
              <option value="LOAN">Loan</option>
              <option value="FINAL_PAY">Final Pay</option>
              <option value="OTHER">Other</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">Label</label>
            <input type="text" class="form-control form-control-sm" id="ep-adjustment-label">
          </div>
          <div class="col-md-6">
            <label class="form-label">Amount</label>
            <input type="number" step="0.01" class="form-control form-control-sm" id="ep-adjustment-amount">
          </div>
          <div class="col-md-6">
            <label class="form-label">Status</label>
            <select class="form-select form-select-sm" id="ep-adjustment-status">
              <option value="APPROVED">Approved</option>
              <option value="PENDING">Pending</option>
              <option value="CANCELLED">Cancelled</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Effective Start</label>
            <input type="date" class="form-control form-control-sm" id="ep-adjustment-start">
          </div>
          <div class="col-md-6">
            <label class="form-label">Effective End</label>
            <input type="date" class="form-control form-control-sm" id="ep-adjustment-end">
          </div>
          <div class="col-12">
            <label class="form-label">Remarks</label>
            <textarea class="form-control form-control-sm" id="ep-adjustment-remarks" rows="3"></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-primary btn-sm" id="btn-ep-save-adjustment">Save Adjustment</button>
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/footer.php'; ?>

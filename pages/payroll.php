<?php
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";
requireLogin();
$_pageRole = $_SESSION['user']['role'] ?? '';
if (!in_array($_pageRole, ['ADMIN', 'SUPER ADMIN', 'PAYROLL OFFICE', 'ADMIN HR'])) {
    redirectWithContext(appPath('/pages/dashboard.php'));
}
$pageTitle = "Payroll";
$extraJs   = "payroll.js";
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="page-header">
  <div>
    <div class="module-badge"><i class="bi bi-cash-coin"></i> Module 2 — Payroll</div>
  </div>
  <div id="tab-actions-pay"></div>
</div>

<!-- TOP-LEVEL TABS: Agency vs Guard -->
<ul class="nav nav-tabs mb-3 sidebar-driven-tabs" id="payTopTabs">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#pay-section-agency" id="tab-pay-agency"><i class="bi bi-building me-1"></i>Agency Payroll</a></li>
  <li class="nav-item"><a class="nav-link"         data-bs-toggle="tab" href="#pay-section-guard"  id="tab-pay-guard"><i class="bi bi-shield-shaded me-1"></i>Guard Payroll</a></li>
</ul>

<div class="tab-content">

  <!-- ══════════════════════════════════════════════════════
       AGENCY PAYROLL (Batch-based, flexible schedule)
  ══════════════════════════════════════════════════════ -->
  <div class="tab-pane fade show active" id="pay-section-agency">
    <div class="alert alert-info py-2 px-3 mb-3" style="font-size:13px;">
      <i class="bi bi-info-circle me-1"></i>
      Agency payroll is managed through batches. Create, process, approve, and release payroll batches for agency staff.
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-3" id="agency-payroll-summary">
      <div class="col-6 col-md-3">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted" style="font-size:12px;">Draft Batches</div>
            <div class="fw-bold fs-4" id="ap-sum-draft">0</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted" style="font-size:12px;">For Approval</div>
            <div class="fw-bold fs-4 text-warning" id="ap-sum-approval">0</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted" style="font-size:12px;">Released Batches</div>
            <div class="fw-bold fs-4 text-success" id="ap-sum-released">0</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted" style="font-size:12px;">Total Staff</div>
            <div class="fw-bold fs-4 text-primary" id="ap-sum-staff">0</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Action Buttons -->
    <div class="d-flex flex-wrap gap-2 mb-3">
      <button class="btn btn-primary btn-sm" onclick="showCreateAgencyBatchModal()">
        <i class="bi bi-plus-circle me-1"></i>Create Payroll Batch
      </button>
      <button class="btn btn-outline-secondary btn-sm" onclick="loadAgencyPayrollBatches()">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
      </button>
      <button class="btn btn-outline-secondary btn-sm" onclick="openSalarySetupModal()">
        <i class="bi bi-gear me-1"></i>Salary Setup
      </button>
      <button class="btn btn-outline-secondary btn-sm" onclick="openBulkSetupModal('AGENCY')">
        <i class="bi bi-people me-1"></i>Bulk Salary Setup
      </button>
    </div>

    <!-- Batches Table -->
    <div class="card">
      <div class="card-header">
        <h6 class="mb-0">Agency Payroll Batches</h6>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Batch Code</th>
                <th>Name</th>
                <th>Period</th>
                <th>Schedule</th>
                <th>Employees</th>
                <th>Total Net</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="ap-batches-tbody">
              <tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading batches…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Payroll History -->
    <div class="mt-4">
      <h6>Payroll History</h6>
      <div class="filter-bar mb-3">
        <input type="date" id="ap-history-from" class="form-control form-control-sm" style="width:150px" placeholder="From">
        <input type="date" id="ap-history-to" class="form-control form-control-sm" style="width:150px" placeholder="To">
        <select id="ap-history-employee" class="form-select form-select-sm" style="width:200px">
          <option value="">All Staff</option>
        </select>
        <button class="btn btn-sm btn-primary" onclick="loadAgencyPayrollHistory()">
          <i class="bi bi-search me-1"></i>Filter History
        </button>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
          <div class="card h-100">
            <div class="card-body">
              <div class="text-muted" style="font-size:12px;">History Records</div>
              <div class="fw-bold fs-4" id="ap-history-sum-records">0</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card h-100">
            <div class="card-body">
              <div class="text-muted" style="font-size:12px;">Total Net Pay</div>
              <div class="fw-bold fs-4 text-success" id="ap-history-sum-net">₱0.00</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card h-100">
            <div class="card-body">
              <div class="text-muted" style="font-size:12px;">Approved</div>
              <div class="fw-bold fs-4 text-primary" id="ap-history-sum-approved">0</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card h-100">
            <div class="card-body">
              <div class="text-muted" style="font-size:12px;">Released</div>
              <div class="fw-bold fs-4 text-success" id="ap-history-sum-released">0</div>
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
                  <th>Staff</th>
                  <th>Code</th>
                  <th>Batch</th>
                  <th>Period</th>
                  <th>Total Hours Worked</th>
                  <th>Net Pay</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="ap-history-tbody">
                <tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading history…</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="card mt-4 mb-4">
      <div class="card-body">
        <h6 class="mb-1">Agency Salary Setup</h6>
        <div class="text-muted" style="font-size:13px;">Open the salary setup modal to view and manage agency salary records.</div>
      </div>
    </div>
  </div><!-- /pay-section-agency -->

  <!-- ══════════════════════════════════════════════════════
       GUARD PAYROLL (Batch-based, semi-monthly)
  ══════════════════════════════════════════════════════ -->
  <div class="tab-pane fade" id="pay-section-guard">
    <div class="alert alert-info py-2 px-3 mb-3" style="font-size:13px;">
      <i class="bi bi-info-circle me-1"></i>
      Guard payroll is now managed through batches with semi-monthly payouts. The agency pays guards directly based on their attendance and configured rates.
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-3" id="guard-payroll-summary">
      <div class="col-6 col-md-3">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted" style="font-size:12px;">Draft Batches</div>
            <div class="fw-bold fs-4" id="gp-sum-draft">0</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted" style="font-size:12px;">For Approval</div>
            <div class="fw-bold fs-4 text-warning" id="gp-sum-approval">0</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted" style="font-size:12px;">Released Batches</div>
            <div class="fw-bold fs-4 text-success" id="gp-sum-released">0</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted" style="font-size:12px;">Total Guards</div>
            <div class="fw-bold fs-4 text-primary" id="gp-sum-guards">0</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Action Buttons -->
    <div class="d-flex flex-wrap gap-2 mb-3">
      <button class="btn btn-primary btn-sm" onclick="showCreateGuardBatchModal()">
        <i class="bi bi-plus-circle me-1"></i>Create Payroll Batch
      </button>
      <button class="btn btn-outline-secondary btn-sm" onclick="loadGuardPayrollBatches()">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
      </button>
      <button class="btn btn-outline-secondary btn-sm" onclick="openGuardSetupModal()">
        <i class="bi bi-gear me-1"></i>Guard Rate Setup
      </button>
      <button class="btn btn-outline-secondary btn-sm" onclick="openBulkSetupModal('GUARD')">
        <i class="bi bi-people me-1"></i>Bulk Guard Setup
      </button>
    </div>

    <!-- Batches Table -->
    <div class="card">
      <div class="card-header">
        <h6 class="mb-0">Guard Payroll Batches</h6>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Batch Code</th>
                <th>Name</th>
                <th>Period</th>
                <th>Schedule</th>
                <th>Employees</th>
                <th>Total Net</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="gp-batches-tbody">
              <tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading batches…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Payroll History -->
    <div class="mt-4">
      <h6>Payroll History</h6>
      <div class="filter-bar mb-3">
        <input type="date" id="gp-history-from" class="form-control form-control-sm" style="width:150px" placeholder="From">
        <input type="date" id="gp-history-to" class="form-control form-control-sm" style="width:150px" placeholder="To">
        <select id="gp-history-client" class="form-select form-select-sm" style="width:200px">
          <option value="">All Clients</option>
        </select>
        <select id="gp-history-employee" class="form-select form-select-sm" style="width:200px">
          <option value="">All Guards</option>
        </select>
        <button class="btn btn-sm btn-primary" onclick="loadGuardPayrollHistory()">
          <i class="bi bi-search me-1"></i>Filter History
        </button>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
          <div class="card h-100">
            <div class="card-body">
              <div class="text-muted" style="font-size:12px;">History Records</div>
              <div class="fw-bold fs-4" id="gp-history-sum-records">0</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card h-100">
            <div class="card-body">
              <div class="text-muted" style="font-size:12px;">Total Net Pay</div>
              <div class="fw-bold fs-4 text-success" id="gp-history-sum-net">₱0.00</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card h-100">
            <div class="card-body">
              <div class="text-muted" style="font-size:12px;">Approved</div>
              <div class="fw-bold fs-4 text-primary" id="gp-history-sum-approved">0</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card h-100">
            <div class="card-body">
              <div class="text-muted" style="font-size:12px;">Released</div>
              <div class="fw-bold fs-4 text-success" id="gp-history-sum-released">0</div>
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
                  <th>Guard</th>
                  <th>Code</th>
                  <th>Batch</th>
                  <th>Period</th>
                  <th>Total Hours Worked</th>
                  <th>Net Pay</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="gp-history-tbody">
                <tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading history…</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="card mt-4 mb-4">
      <div class="card-body">
        <h6 class="mb-1">Guard Rate Setup</h6>
        <div class="text-muted" style="font-size:13px;">Open the guard rate setup modal to view and manage guard daily rates.</div>
      </div>
    </div>
  </div><!-- /pay-section-guard -->

</div><!-- /main tab-content -->

<div class="modal fade" id="generatePayrollModal" tabindex="-1">
  <div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title" id="generatePayrollTitle">Payroll Preview</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <div class="alert alert-info py-2 px-3" id="generatePayrollSummary" style="font-size:13px;"></div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Name</th><th>Code</th><th>Shift / Deployment</th><th>Total Hours Worked</th><th>Late</th><th>OT</th><th>Net Pay</th><th>Status</th>
            </tr>
          </thead>
          <tbody id="generatePayrollTbody"><tr><td colspan="8" class="text-center py-4 text-muted">No preview loaded.</td></tr></tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" id="btn-confirm-generate-payroll"><i class="bi bi-check2-circle me-1"></i>Generate Payroll</button>
    </div>
  </div></div>
</div>


<!-- AGENCY SALARY SETUP TABLE MODAL -->
<div class="modal fade" id="salarySetupModal" tabindex="-1">
  <div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Agency Salary Setup</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Name</th>
              <th>Code</th>
              <th>Salary Type</th>
              <th>Basic</th>
              <th>Allowance</th>
              <th>Deductions</th>
              <th>Net</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="setup-tbody">
            <tr><td colspan="8" class="text-center py-4 text-muted">Loading agency salary records…</td></tr>
          </tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      <button class="btn btn-outline-secondary btn-sm" onclick="loadSalarySetup()">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
      </button>
    </div>
  </div></div>
</div>


<!-- GUARD RATE SETUP TABLE MODAL -->
<div class="modal fade" id="guardSetupModal" tabindex="-1">
  <div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Guard Rate Setup</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Name</th>
              <th>Code</th>
              <th>Deployment</th>
              <th>Daily Rate</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="gp-setup-tbody">
            <tr><td colspan="5" class="text-center py-4 text-muted">Loading guard rate records…</td></tr>
          </tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      <button class="btn btn-outline-secondary btn-sm" onclick="loadGuardSetup()">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
      </button>
    </div>
  </div></div>
</div>


<!-- BULK SALARY SETUP MODAL -->
<div class="modal fade" id="bulkSetupModal" tabindex="-1">
  <div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="bulk-modal-title"><i class="bi bi-people me-2"></i>Bulk Salary Setup</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body p-0">
      <input type="hidden" id="bulk-employee-type" value="AGENCY">
      <div class="alert alert-info py-2 px-3 mb-0 rounded-0" id="bulk-modal-note" style="font-size:13px;border-radius:0!important">
        <i class="bi bi-info-circle me-1"></i>Set salary type and basic salary for multiple agency employees at once. Rows in <strong>yellow</strong> have no salary configured.
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Employee</th><th id="bulk-col-type" style="min-width:130px">Salary Type</th><th id="bulk-col-rate" style="min-width:130px">Basic Salary (₱)</th><th style="min-width:120px">Allowance (₱)</th><th style="min-width:110px">Tax (₱)</th><th style="min-width:130px">Provident Fund (₱)</th><th style="min-width:140px">Other Deduction (₱)</th><th>Status</th></tr></thead>
          <tbody id="bulk-tbody"><tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading…</td></tr></tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <small class="text-muted me-auto" id="bulk-modal-footer-note">Only rows with Salary Type + Basic Salary filled will be saved.</small>
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" id="btn-bulk-save" disabled><i class="bi bi-save me-1"></i>Save All</button>
    </div>
  </div></div>
</div>

<!-- SALARY SETUP MODAL (Agency) -->
<div class="modal fade" id="salaryModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="salaryModalTitle">Set Salary</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="sal-emp-id">
      <div class="mb-3 p-2 rounded" style="background:var(--surface-2,#f8f9fa)"><strong id="sal-emp-name"></strong><span class="badge bg-secondary ms-2" id="sal-emp-code"></span></div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label fw-semibold">Salary Type</label><select id="sal-type-id" class="form-select"></select></div>
        <div class="col-md-6"><label class="form-label fw-semibold">Basic Salary (₱) <span class="text-danger">*</span></label><input type="number" id="sal-basic" class="form-control" step="0.01" placeholder="e.g. 15000.00"></div>
      </div>
      <p class="fw-semibold mb-2" style="font-size:13px;">Allowances</p>
      <div class="row g-2 mb-3">
        <div class="col-4"><label class="form-label">House Rent</label><input type="number" id="sal-rent" class="form-control form-control-sm" step="0.01" value="0"></div>
        <div class="col-4"><label class="form-label">Medical</label><input type="number" id="sal-med" class="form-control form-control-sm" step="0.01" value="0"></div>
        <div class="col-4"><label class="form-label">Conveyance</label><input type="number" id="sal-conv" class="form-control form-control-sm" step="0.01" value="0"></div>
      </div>
      <p class="fw-semibold mb-2" style="font-size:13px;">Deductions</p>
      <div class="row g-2">
        <div class="col-4"><label class="form-label">Tax</label><input type="number" id="sal-tax" class="form-control form-control-sm" step="0.01" value="0"></div>
        <div class="col-4"><label class="form-label">Provident Fund</label><input type="number" id="sal-pf" class="form-control form-control-sm" step="0.01" value="0"></div>
        <div class="col-4"><label class="form-label">Other Deduction</label><input type="number" id="sal-other" class="form-control form-control-sm" step="0.01" value="0"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" id="btn-save-salary"><i class="bi bi-save me-1"></i>Save</button>
    </div>
  </div></div>
</div>

<!-- GUARD DAILY RATE MODAL -->
<div class="modal fade" id="guardRateModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Set Guard Daily Rate</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="gr-emp-id">
      <div class="mb-3 p-2 rounded" style="background:var(--surface-2,#f8f9fa)"><strong id="gr-emp-name"></strong><span class="badge bg-secondary ms-2" id="gr-emp-code"></span></div>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label fw-semibold">Guard Daily Rate (₱) <span class="text-danger">*</span></label><input type="number" id="gr-rate" class="form-control" step="0.01" placeholder="Amount agency pays guard/day"></div>
        <div class="col-md-6"><label class="form-label">Per-diem Allowance (₱)</label><input type="number" id="gr-allowance" class="form-control" step="0.01" value="0"></div>
        <div class="col-md-4"><label class="form-label">Tax (₱)</label><input type="number" id="gr-tax" class="form-control form-control-sm" step="0.01" value="0"></div>
        <div class="col-md-4"><label class="form-label">SSS/Provident (₱)</label><input type="number" id="gr-pf" class="form-control form-control-sm" step="0.01" value="0"></div>
        <div class="col-md-4"><label class="form-label">Other Deductions (₱)</label><input type="number" id="gr-other" class="form-control form-control-sm" step="0.01" value="0"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveGuardRate()"><i class="bi bi-save me-1"></i>Save</button>
    </div>
  </div></div>
</div>

<!-- GUARD BATCH CREATE MODAL -->
<div class="modal fade" id="guardBatchModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Create Guard Payroll Batch</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Cutoff Start Date</label>
          <input type="date" id="gb-cutoff-start" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Cutoff End Date</label>
          <input type="date" id="gb-cutoff-end" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Pay Date</label>
          <input type="date" id="gb-pay-date" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Schedule Type</label>
          <select id="gb-schedule-type" class="form-select" disabled>
            <option value="SEMI_MONTHLY" selected>Semi-Monthly</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Batch Name (Optional)</label>
          <input type="text" id="gb-batch-name" class="form-control" placeholder="e.g., Guard Payroll - 1st Half">
        </div>
        <div class="col-12">
          <label class="form-label">Remarks (Optional)</label>
          <textarea id="gb-remarks" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" id="btn-create-guard-batch">
        <i class="bi bi-plus-circle me-1"></i>Create Batch
      </button>
    </div>
  </div></div>
</div>

<!-- GUARD BATCH DETAILS MODAL -->
<div class="modal fade" id="guardBatchDetailsModal" tabindex="-1">
  <div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Guard Payroll Batch Details</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <div id="gb-details-content">
        <div class="text-center py-4">
          <span class="spinner-border spinner-border-sm me-2"></span>Loading batch details…
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      <div id="gb-details-actions"></div>
    </div>
  </div></div>
</div>
<!-- AGENCY BATCH CREATE MODAL -->
<div class="modal fade" id="agencyBatchModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Create Agency Payroll Batch</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Cutoff Start Date</label>
          <input type="date" id="ab-cutoff-start" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Cutoff End Date</label>
          <input type="date" id="ab-cutoff-end" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Pay Date</label>
          <input type="date" id="ab-pay-date" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Schedule Type</label>
          <select id="ab-schedule-type" class="form-select">
            <option value="MONTHLY">Monthly</option>
            <option value="SEMI_MONTHLY">Semi-Monthly</option>
            <option value="WEEKLY">Weekly</option>
            <option value="CUSTOM">Custom</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Batch Name (Optional)</label>
          <input type="text" id="ab-batch-name" class="form-control" placeholder="e.g., Agency Payroll - May 2026">
        </div>
        <div class="col-12">
          <label class="form-label">Remarks (Optional)</label>
          <textarea id="ab-remarks" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" id="btn-create-agency-batch">
        <i class="bi bi-plus-circle me-1"></i>Create Batch
      </button>
    </div>
  </div></div>
</div>

<!-- AGENCY BATCH DETAILS MODAL -->
<div class="modal fade" id="agencyBatchDetailsModal" tabindex="-1">
  <div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Agency Payroll Batch Details</h5>
      <button class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <div id="ab-details-content">
        <div class="text-center py-4">
          <span class="spinner-border spinner-border-sm me-2"></span>Loading batch details…
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      <div id="ab-details-actions"></div>
    </div>
  </div></div>
</div>

<div class="modal fade" id="payslipModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Payslip — <span id="ps-emp-name"></span></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body" id="ps-body"></div>
    <div class="modal-footer" id="ps-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      <button class="btn btn-outline-primary btn-sm" id="btn-print-payslip"><i class="bi bi-printer me-1"></i>Print Payslip</button>
      <button class="btn btn-success btn-sm" id="btn-finalize-payslip"><i class="bi bi-lock me-1"></i>Finalize &amp; Save</button>
    </div>
  </div></div>
</div>

<!-- LOAN MODAL -->
<div class="modal fade" id="loanModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Add Loan</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Employee</label><select id="ln-emp" class="form-select"><option value="">— Select —</option></select></div>
      <div class="mb-3"><label class="form-label">Loan Amount</label><input type="number" id="ln-amount" class="form-control" step="0.01"></div>
      <div class="mb-3"><label class="form-label">Monthly Installment</label><input type="number" id="ln-install" class="form-control" step="0.01"></div>
      <div class="mb-3"><label class="form-label">Reason</label><textarea id="ln-reason" class="form-control" rows="2"></textarea></div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary btn-sm" id="btn-add-loan">Submit</button></div>
  </div></div>
</div>

<!-- INSTALLMENT MODAL -->
<div class="modal fade" id="instModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Add Installment Payment</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Employee</label><select id="inst-emp" class="form-select"><option value="">— Select —</option></select></div>
      <div class="mb-3"><label class="form-label">Loan</label><select id="inst-loan" class="form-select"><option value="">— Select Employee First —</option></select></div>
      <div class="mb-3"><label class="form-label">Amount</label><input type="number" id="inst-amount" class="form-control" step="0.01" min="0"></div>
      <div class="mb-3"><label class="form-label">Pay Date</label><input type="date" id="inst-date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary btn-sm" id="btn-save-installment">Save</button></div>
  </div></div>
</div>

<script>
const guardWorkedHoursLabel = value => typeof fmtWorkedHours === 'function'
  ? fmtWorkedHours(value)
  : `${parseFloat(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}h`;
/* ─── Guard Payroll — Batch Mode ─── */
document.getElementById('tab-pay-guard')?.addEventListener('shown.bs.tab', () => {
  if (typeof loadGuardPayrollBatches === 'function') loadGuardPayrollBatches();
  if (typeof loadGuardPayrollHistory === 'function') loadGuardPayrollHistory();
});

// Load payroll history when the payroll list tab is shown
document.querySelector('[href="#tab-payroll"]')?.addEventListener('shown.bs.tab', () => {
  if (typeof loadPayrollHistory === 'function') loadPayrollHistory();
});

async function loadGuardPayroll() {
  const tbody = document.getElementById('gp-tbody');
  if (!tbody) {
    if (typeof loadGuardPayrollBatches === 'function') await loadGuardPayrollBatches();
    if (typeof loadGuardPayrollHistory === 'function') await loadGuardPayrollHistory();
    return;
  }

  const from = document.getElementById('gp-from')?.value || '';
  const to   = document.getElementById('gp-to')?.value || '';
  const empId = document.getElementById('gp-history-employee')?.value || document.getElementById('gp-employee')?.value || '';
  const periodLabel = document.getElementById('gp-period-label');
  if (periodLabel) periodLabel.textContent = from && to ? `Period: ${from} to ${to}` : '';
  tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading…</td></tr>';

  const d = await api('/api/payroll.php', { action: 'list', from, to, emp_id: empId, employee_type: 'GUARD', status: 'Generated' });
  if (!d?.success) { tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">Failed to load generated payroll.</td></tr>'; return; }

  const rows = d.rows || [];
  let totalNet = 0, noSalary = 0;

  const sumCountEl = document.getElementById('gp-sum-count');
  if (sumCountEl) sumCountEl.textContent = rows.length;

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No generated payroll exists for this period. Use Preview Payroll to review and create payroll.</td></tr>';
    loadGuardHistory();
    return;
  }

  tbody.innerHTML = rows.map(r => {
    const rowEmpId = parseInt(r.emp_id || r.em_id || 0, 10);
    const hasSalary = r.has_salary !== false;
    if (!hasSalary) noSalary++;
    totalNet += parseFloat(r.net_salary || 0);
    const deploymentLabel = [r.company_name, r.post_location].filter(Boolean).join(' / ');
    const dep = deploymentLabel ? { company_name: deploymentLabel } : null;
    const fmt = v => '₱'+parseFloat(v||0).toLocaleString('en-PH',{minimumFractionDigits:2});
    const payId = parseInt(r.pay_id || 0, 10);
    const normalizedRow = {
      ...r,
      emp_id: rowEmpId,
      em_id: rowEmpId,
      period: r.period || `${String(r.month).padStart(2, '0')}/${r.year}`,
      finalized: false,
      has_salary: hasSalary,
      has_shift: !!r.has_shift,
      is_daily: true,
      shift_name: r.shift_name || '',
      company_name: r.company_name || '',
      post_location: r.post_location || '',
    };
    return `<tr class="${!r.has_salary ? 'table-warning' : ''}">
      <td>${escHtml(r.name)}</td>
      <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
      <td>${dep ? escHtml(dep.company_name) : '<span class="text-muted">—</span>'}</td>
      <td>${guardWorkedHoursLabel(r.total_work_hours || 0)}</td>
      <td>${fmt((parseFloat(r.basic || 0) / Math.max(parseInt(r.worked_days || 0, 10), 1)))}</td>
      <td>${fmt(r.basic)}</td>
      <td>${fmt(r.deduction)}</td>
      <td class="fw-semibold ${r.net_salary < 0 ? 'text-danger' : ''}">${fmt(r.net_salary)}</td>
      <td>${r.finalized
        ? `<span class="badge bg-success">Finalized</span>`
        : `<span class="badge bg-warning text-dark">Pending</span>`}</td>
      <td>
        <div class="d-flex gap-1">
          <button class="btn btn-sm btn-outline-secondary" data-view-row='${JSON.stringify(normalizedRow).replace(/'/g, '&#39;')}' title="View payslip"><i class="bi bi-eye"></i></button>
          ${!hasSalary
            ? `<button class="btn btn-sm btn-outline-warning" onclick="openGuardRate({em_id:${rowEmpId},name:'${(r.name||'').replace(/'/g,"\\'")}',em_code:'${(r.em_code||'').replace(/'/g,"\\'")}',dep:null})" title="Set daily rate first"><i class="bi bi-gear"></i></button>`
            : (payId > 0 ? `<button class="btn btn-sm btn-outline-success" data-finalize-pay="${payId}" title="Finalize"><i class="bi bi-lock"></i></button>` : '')}
          ${payId > 0 ? `<button class="btn btn-sm btn-outline-danger" data-delete-pay="${payId}" title="Delete"><i class="bi bi-trash"></i></button>` : ''}
        </div>
      </td>
    </tr>`;
  }).join('');

  document.getElementById('gp-sum-net').textContent = '₱'+totalNet.toLocaleString('en-PH',{minimumFractionDigits:2});
  document.getElementById('gp-sum-no-salary').textContent = noSalary;
  tbody.querySelectorAll('[data-view-row]').forEach(btn =>
    btn.addEventListener('click', () => openPayslipModalFromRow(JSON.parse(btn.dataset.viewRow))));
  tbody.querySelectorAll('[data-finalize-pay]').forEach(btn =>
    btn.addEventListener('click', () => finalizeGuardGeneratedPayroll(parseInt(btn.dataset.finalizePay, 10))));
  tbody.querySelectorAll('[data-delete-pay]').forEach(btn =>
    btn.addEventListener('click', () => deleteGuardGeneratedPayroll(parseInt(btn.dataset.deletePay, 10))));
  loadGuardHistory();
}

async function loadGuardSetup() {
  const tbody = document.getElementById('gp-setup-tbody');
  tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading…</td></tr>';
  const [guards, deps] = await Promise.all([
    api('/api/employee.php', { action: 'list', employee_type: 'GUARD', status: 'ACTIVE' }),
    api('/api/employee.php', { action: 'deployment_list' }),
  ]);
  const depMap = {};
  deps?.rows?.filter(r => r.status === 'ACTIVE').forEach(r => { depMap[r.guard_id] = r; });

  if (!guards?.success || !guards.rows.length) { tbody.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted">No guards found</td></tr>'; return; }
  const fmt = v => '₱'+parseFloat(v||0).toLocaleString('en-PH',{minimumFractionDigits:2});
  tbody.innerHTML = guards.rows.map(r => {
    const dep = depMap[r.em_id];
    const hasRate = dep && parseFloat(dep.guard_daily_rate) > 0;
    return `<tr class="${!hasRate ? 'table-warning' : ''}">
      <td>${escHtml(r.first_name+' '+r.last_name)}</td>
      <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
      <td>${dep ? escHtml(dep.company_name) : '<span class="text-muted">Unassigned</span>'}</td>
      <td>${hasRate ? fmt(dep.guard_daily_rate) : '<span class="text-warning">Not set</span>'}</td>
      <td>
        <button class="btn btn-sm btn-outline-primary" onclick='openGuardRate(${JSON.stringify({em_id:r.em_id, name:r.first_name+" "+r.last_name, em_code:r.em_code, dep:dep||null})})'>
          <i class="bi bi-pencil"></i> ${hasRate ? 'Edit Rate' : 'Set Rate'}
        </button>
      </td>
    </tr>`;
  }).join('');
}

function openGuardRate(data) {
  document.getElementById('gr-emp-id').value   = data.em_id;
  document.getElementById('gr-emp-name').textContent = data.name;
  document.getElementById('gr-emp-code').textContent = data.em_code;
  document.getElementById('gr-rate').value     = data.dep?.guard_daily_rate || '';
  document.getElementById('gr-allowance').value= 0;
  document.getElementById('gr-tax').value      = 0;
  document.getElementById('gr-pf').value       = 0;
  document.getElementById('gr-other').value    = 0;
  openModal('guardRateModal');
}

async function saveGuardRate() {
  const r = await apiPost('/api/payroll.php?action=set_daily_rate', {
    emp_id:           document.getElementById('gr-emp-id').value,
    daily_rate:       document.getElementById('gr-rate').value,
    allowance:        document.getElementById('gr-allowance').value,
    tax:              document.getElementById('gr-tax').value,
    provident_fund:   document.getElementById('gr-pf').value,
    other_deduction:  document.getElementById('gr-other').value,
  });
  if (r?.success) { showToast('Guard rate saved'); closeModal('guardRateModal'); loadGuardSetup(); }
  else showToast(r?.message || 'Error saving rate', 'error');
}

async function loadClientBilling() {
  const month = document.getElementById('bill-month').value;
  const year  = document.getElementById('bill-year').value;
  const tbody = document.getElementById('billing-tbody');
  tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading…</td></tr>';

  const d = await api(`/api/payroll.php?action=guard_billing&month=${month}&year=${year}`);
  if (!d?.success) { tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">Failed to load.</td></tr>'; return; }

  const fmt = v => '₱'+parseFloat(v||0).toLocaleString('en-PH',{minimumFractionDigits:2});
  const t = d.totals;
  document.getElementById('bill-total').textContent    = fmt(t.client_total_bill);
  document.getElementById('bill-guard-pay').textContent= fmt(t.guard_total_pay);
  document.getElementById('bill-margin').textContent   = fmt(t.client_total_bill - t.guard_total_pay);

  if (!d.rows.length) { tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No billing data for this period.</td></tr>'; return; }

  tbody.innerHTML = d.rows.map(r => {
    const margin = parseFloat(r.client_total_bill) - parseFloat(r.guard_total_pay);
    return `<tr>
      <td>${escHtml(r.guard_name)}</td>
      <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
      <td>${escHtml(r.company_name)}</td>
      <td>${escHtml(r.post_location||'—')}</td>
      <td class="text-center">${r.days_worked}</td>
      <td>${fmt(r.guard_daily_rate)}</td>
      <td>${fmt(r.guard_total_pay)}</td>
      <td>${fmt(r.client_billing_rate)}</td>
      <td class="fw-semibold">${fmt(r.client_total_bill)}</td>
      <td class="${margin >= 0 ? 'text-success' : 'text-danger'} fw-semibold">${fmt(margin)}</td>
    </tr>`;
  }).join('');
}
</script>

<script>
loadPayrollHistory = async function () {
  const from = document.getElementById('pay-history-from')?.value || '';
  const to   = document.getElementById('pay-history-to')?.value || '';
  const empId = document.getElementById('pay-employee')?.value || '';
  const tbody = document.getElementById('pay-history-tbody');
  tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading finalized payroll history...</td></tr>';

  // Build params - use from/to for date range, or fall back to month/year
  const params = { 
    action: 'list',
    employee_type: 'AGENCY', 
    status: 'Finalized',
    emp_id: empId
  };
  
  if (from && to) {
    params.from = from;
    params.to = to;
  } else {
    // If no date range selected, don't pass any date filters to show all finalized records
  }

  const d = await api('/api/payroll.php', params);
  
  if (!d?.success) {
    console.error('API Error:', d);
    tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-danger">Failed to load finalized payroll history. ' + (d?.message || '') + '</td></tr>';
    return;
  }

  const rows = (d.rows || []).map(r => ({ ...r, finalized: true, period: `${String(r.month).padStart(2, '0')}/${r.year}` }));
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No finalized payroll history found for this period.</td></tr>';
    return;
  }

  const fmt = v => '₱' + parseFloat(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });

  tbody.innerHTML = rows.map((r, idx) => {
    return `<tr>
      <td>${escHtml(r.name)}</td>
      <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
      <td>${r.shift_name ? escHtml(r.shift_name) : '<span class="text-muted">—</span>'}</td>
      <td><small>${r.period}</small></td>
      <td>${fmt(r.basic)}</td>
      <td>${fmt(r.allowance)}</td>
      <td>${fmt(r.deduction)}</td>
      <td class="fw-semibold">${fmt(r.net_salary)}</td>
      <td><span class="badge bg-success">Finalized</span></td>
      <td>
        <button class="btn btn-sm btn-outline-secondary" data-view-row="${idx}" title="View payslip"><i class="bi bi-eye"></i></button>
      </td>
    </tr>`;
  }).join('');

  tbody.querySelectorAll('[data-view-row]').forEach(btn =>
    btn.addEventListener('click', () => openPayslipModalFromRow(rows[parseInt(btn.dataset.viewRow, 10)])));
};

loadGuardHistory = async function () {
  const from = document.getElementById('gp-history-from')?.value || '';
  const to   = document.getElementById('gp-history-to')?.value || '';
  const empId = document.getElementById('gp-employee')?.value || '';
  const tbody = document.getElementById('gp-history-tbody');
  tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading finalized payroll history...</td></tr>';

  const params = { 
    action: 'list',
    employee_type: 'GUARD', 
    status: 'Finalized',
    emp_id: empId
  };
  
  if (from && to) {
    params.from = from;
    params.to = to;
  } else {
    // If no date range selected, don't pass any date filters to show all finalized records
  }

  const d = await api('/api/payroll.php', params);
  if (!d?.success) {
    tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">Failed to load finalized payroll history.</td></tr>';
    return;
  }

  const rows = (d.rows || []).map(r => ({ ...r, finalized: true, period: `${String(r.month).padStart(2, '0')}/${r.year}` }));
  const sumFinalizedEl = document.getElementById('gp-sum-finalized') || document.getElementById('gp-history-sum-records');
  if (!rows.length) {
    if (sumFinalizedEl) sumFinalizedEl.textContent = '0';
    tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No finalized payroll history found for this period.</td></tr>';
    return;
  }

  const deps = await api('/api/employee.php', { action: 'deployment_list' });
  const depMap = {};
  deps?.rows?.forEach(r => { depMap[r.guard_id] = r; });
  const fmt = v => '₱' + parseFloat(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });
  if (sumFinalizedEl) sumFinalizedEl.textContent = rows.length;

  tbody.innerHTML = rows.map((r, idx) => {
    const dep = depMap[r.emp_id];
    return `<tr>
      <td>${escHtml(r.name)}</td>
      <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
      <td>${dep ? escHtml(dep.company_name) : '<span class="text-muted">—</span>'}</td>
      <td>${guardWorkedHoursLabel(r.total_work_hours || 0)}</td>
      <td>${dep ? fmt(dep.guard_daily_rate) : '—'}</td>
      <td>${fmt(r.basic)}</td>
      <td>${fmt(r.deduction)}</td>
      <td class="fw-semibold">${fmt(r.net_salary)}</td>
      <td>${r.finalized ? '<span class="badge bg-success">Finalized</span>' : `<span class="badge bg-info text-dark">${escHtml(r.status || 'Generated')}</span>`}</td>
      <td>
        <button class="btn btn-sm btn-outline-secondary" data-view-row="${idx}" title="View payslip"><i class="bi bi-eye"></i></button>
      </td>
    </tr>`;
  }).join('');

  tbody.querySelectorAll('[data-view-row]').forEach(btn =>
    btn.addEventListener('click', () => openPayslipModalFromRow(rows[parseInt(btn.dataset.viewRow, 10)])));
};

function openPayslipModalFromRow(row) {
  window.setPayrollPreviewRows?.([row]);
  openPayslipModal(0);
}

async function finalizeGuardGeneratedPayroll(payId) {
  if (!payId || payId <= 0) {
    showToast('This payroll record is missing its saved ID and cannot be finalized.', 'error');
    return;
  }
  const r = await apiPost('/api/payroll.php?action=finalize_saved', { pay_id: payId });
  if (r?.success) {
    showToast('Guard payroll finalized');
    loadGuardPayroll();
    loadGuardHistory();
  } else showToast(r?.message || 'Error', 'error');
}

async function deleteGuardGeneratedPayroll(payId) {
  if (!payId || payId <= 0) {
    showToast('This payroll record is missing its saved ID and cannot be deleted.', 'error');
    return;
  }
  if (!await confirmDelete('Delete this generated payroll?')) return;
  const r = await apiPost('/api/payroll.php?action=delete', { pay_id: payId });
  if (r?.success) {
    showToast('Deleted');
    loadGuardPayroll();
    loadGuardHistory();
  } else showToast(r?.message || 'Error', 'error');
}

document.addEventListener('DOMContentLoaded', () => {
  const today = new Date().toISOString().slice(0, 10);
  ['gp-from', 'gp-to'].forEach(id => {
    const input = document.getElementById(id);
    if (input && !input.value) input.value = today;
  });
  ['pay-from', 'pay-to'].forEach(id => {
    const input = document.getElementById(id);
    if (input && !input.value) input.value = today;
  });
  api('/api/employee.php', { action: 'list', status: 'ACTIVE', employee_type: 'GUARD' }).then(data => {
    const sel = document.getElementById('gp-employee');
    if (!sel || !data?.success) return;
    data.rows.forEach(row => {
      sel.innerHTML += `<option value="${row.em_id}">${escHtml(row.first_name + ' ' + row.last_name)} (${escHtml(row.em_code)})</option>`;
    });
  });
  api('/api/employee.php', { action: 'list', status: 'ACTIVE', employee_type: 'AGENCY' }).then(data => {
    const sel = document.getElementById('pay-employee');
    if (!sel || !data?.success) return;
    data.rows.forEach(row => {
      sel.innerHTML += `<option value="${row.em_id}">${escHtml(row.first_name + ' ' + row.last_name)} (${escHtml(row.em_code)})</option>`;
    });
  });
  document.getElementById('btn-generate-guard-payroll')?.addEventListener('click', () => previewPayroll('GUARD'));
  document.getElementById('gp-employee')?.addEventListener('change', () => { loadGuardPayroll(); loadGuardHistory(); });
  document.getElementById('gp-from')?.addEventListener('change', () => { loadGuardPayroll(); loadGuardHistory(); });
  document.getElementById('gp-to')?.addEventListener('change', () => { loadGuardPayroll(); loadGuardHistory(); });
  document.getElementById('pay-employee')?.addEventListener('change', () => { if (typeof loadPayrollHistory === 'function') loadPayrollHistory(); });
  document.getElementById('pay-from')?.addEventListener('change', () => { if (typeof loadPayrollHistory === 'function') loadPayrollHistory(); });
  document.getElementById('pay-to')?.addEventListener('change', () => { if (typeof loadPayrollHistory === 'function') loadPayrollHistory(); });
  document.getElementById('btn-filter-payroll')?.addEventListener('click', () => { if (typeof loadPayrollHistory === 'function') loadPayrollHistory(); });
  
  // History-specific date pickers
  document.getElementById('pay-history-from')?.addEventListener('change', () => { if (typeof loadPayrollHistory === 'function') loadPayrollHistory(); });
  document.getElementById('pay-history-to')?.addEventListener('change', () => { if (typeof loadPayrollHistory === 'function') loadPayrollHistory(); });
  
  // Load payroll history on initial page load if agency payroll tab is active
  if (document.querySelector('#payrollTabs .nav-link.active')?.getAttribute('href') === '#tab-payroll') {
    if (typeof loadPayrollHistory === 'function') loadPayrollHistory();
  }
});
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

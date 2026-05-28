<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
$_pageRole = $_SESSION['user']['role'] ?? '';
if (!in_array($_pageRole, ['ADMIN', 'SUPER ADMIN', 'ADMIN HR', 'RECRUITMENT OFFICE', 'PAYROLL OFFICE', 'OPERATION SUPERVISOR'])) {
    redirectWithContext(appPath('/pages/dashboard.php'));
}
$pageTitle = 'Profiling';
$extraJs   = 'employees.js';
$user      = currentUser();
$role      = $user['role'] ?? '';
$canManage = in_array($role, ['ADMIN','SUPER ADMIN','ADMIN HR','RECRUITMENT OFFICE']);
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="page-header">
  <div>
    <div class="module-badge"><i class="bi bi-people"></i> Module 1 — Profiling</div>
  </div>
  <div id="emp-tab-actions"></div>
</div>

<!-- TOP-LEVEL TABS -->
<ul class="nav nav-tabs mb-3 sidebar-driven-tabs" id="profTopTabs">
  <li class="nav-item">
    <a class="nav-link active" data-bs-toggle="tab" href="#section-agency-staff" id="tab-agency-top">
      <i class="bi bi-building me-1"></i>Agency Staff
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#section-deployed-guards" id="tab-guards-top">
      <i class="bi bi-shield-shaded me-1"></i>Deployed Guards
    </a>
  </li>
</ul>

<div class="tab-content">

  <!-- AGENCY STAFF SECTION -->
  <div class="tab-pane fade show active" id="section-agency-staff">
    <ul class="nav nav-tabs nav-tabs-sm mb-3 sidebar-driven-tabs">
      <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-agency"       id="sub-tab-agency"><i class="bi bi-person-lines-fill me-1"></i>Staff List</a></li>
      <?php if ($canManage): ?>
      <li class="nav-item"><a class="nav-link"        data-bs-toggle="tab" href="#tab-departments"  id="sub-tab-departments"><i class="bi bi-diagram-3 me-1"></i>Departments</a></li>
      <li class="nav-item"><a class="nav-link"        data-bs-toggle="tab" href="#tab-designations" id="sub-tab-designations"><i class="bi bi-person-badge me-1"></i>Designations</a></li>
      <li class="nav-item"><a class="nav-link"        data-bs-toggle="tab" href="#tab-disciplinary" id="sub-tab-disciplinary"><i class="bi bi-exclamation-triangle me-1"></i>Disciplinary</a></li>
      <?php endif; ?>
    </ul>
    <div class="tab-content">
      <div class="tab-pane fade show active" id="tab-agency">
        <div class="filter-bar">
          <input type="text" id="agency-search" class="form-control form-control-sm" style="width:200px" placeholder="Search name / code…" oninput="loadAgency()">
          <select id="agency-filter-status" class="form-select form-select-sm" style="width:130px" onchange="loadAgency()">
            <option value="">All Status</option><option value="ACTIVE">Active</option><option value="SUSPENDED">Suspended</option><option value="RESIGNED">Resigned</option><option value="INACTIVE">Inactive</option>
          </select>
          <select id="agency-filter-dep" class="form-select form-select-sm" style="width:160px" onchange="loadAgency()">
            <option value="">All Departments</option>
          </select>
        </div>
        <div class="card"><div class="card-body p-0"><div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Department</th><th>Designation</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="agency-tbody"><tr><td colspan="7" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
          </table>
        </div></div></div>
      </div>
      <div class="tab-pane fade" id="tab-departments">
        <div class="card"><div class="card-body p-0">
          <table class="table table-hover mb-0">
            <thead><tr><th>#</th><th>Department Name</th><th>Actions</th></tr></thead>
            <tbody id="dep-tbody"><tr><td colspan="3" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
          </table>
        </div></div>
      </div>
      <div class="tab-pane fade" id="tab-designations">
        <div class="card"><div class="card-body p-0">
          <table class="table table-hover mb-0">
            <thead><tr><th>#</th><th>Designation</th><th>Actions</th></tr></thead>
            <tbody id="des-tbody"><tr><td colspan="3" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
          </table>
        </div></div>
      </div>
      <div class="tab-pane fade" id="tab-disciplinary">
        <div class="card"><div class="card-body p-0">
          <table class="table table-hover mb-0">
            <thead><tr><th>Guard / Staff</th><th>Type</th><th>Reason</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody id="disc-tbody"><tr><td colspan="5" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
          </table>
        </div></div>
      </div>
    </div>
  </div><!-- /section-agency-staff -->

  <!-- DEPLOYED GUARDS SECTION -->
  <div class="tab-pane fade" id="section-deployed-guards">
    <ul class="nav nav-tabs nav-tabs-sm mb-3 sidebar-driven-tabs">
      <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-guards"      id="sub-tab-guards"><i class="bi bi-shield-shaded me-1"></i>Guards</a></li>
      <?php if ($canManage): ?>
      <li class="nav-item"><a class="nav-link"        data-bs-toggle="tab" href="#tab-clients"     id="sub-tab-clients"><i class="bi bi-building-gear me-1"></i>Client Companies</a></li>
      <li class="nav-item"><a class="nav-link"        data-bs-toggle="tab" href="#tab-deployments" id="sub-tab-deployments"><i class="bi bi-map me-1"></i>Deployments</a></li>
      <li class="nav-item"><a class="nav-link"        data-bs-toggle="tab" href="#tab-disciplinary-guards" id="sub-tab-disciplinary-guards"><i class="bi bi-exclamation-triangle me-1"></i>Disciplinary</a></li>
      <?php endif; ?>
    </ul>
    <div class="tab-content">
      <div class="tab-pane fade show active" id="tab-guards">
        <div class="filter-bar">
          <input type="text" id="guard-search" class="form-control form-control-sm" style="width:200px" placeholder="Search name / code…" oninput="loadGuards()">
          <select id="guard-filter-status" class="form-select form-select-sm" style="width:130px" onchange="loadGuards()">
            <option value="">All Status</option><option value="ACTIVE">Active</option><option value="SUSPENDED">Suspended</option><option value="RESIGNED">Resigned</option><option value="INACTIVE">Inactive</option>
          </select>
        </div>
        <div class="card"><div class="card-body p-0"><div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Designation</th><th>Deployed To</th><th>Post</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="guard-tbody"><tr><td colspan="7" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
          </table>
        </div></div></div>
      </div>
      <div class="tab-pane fade" id="tab-clients">
        <div class="card"><div class="card-body p-0"><div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>#</th><th>Company</th><th>Address</th><th>Contact Person</th><th>Phone</th><th>Email</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="client-tbody"><tr><td colspan="8" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
          </table>
        </div></div></div>
      </div>
      <div class="tab-pane fade" id="tab-deployments">
        <div class="filter-bar d-flex gap-2 align-items-center flex-wrap">
          <select id="deploy-filter-client" class="form-select form-select-sm" style="width:220px" onchange="loadDeployments()">
            <option value="">All Clients</option>
          </select>
        </div>
        <div class="card"><div class="card-body p-0"><div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Guard</th><th>Code</th><th>Client Company</th><th>Post/Location</th><th>Start</th><th>End</th><th>Guard Rate/day</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="deploy-tbody"><tr><td colspan="9" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
          </table>
        </div></div></div>
      </div>
      <div class="tab-pane fade" id="tab-disciplinary-guards">
        <div class="card"><div class="card-body p-0">
          <table class="table table-hover mb-0">
            <thead><tr><th>Guard / Staff</th><th>Type</th><th>Reason</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody id="disc-tbody-guards"><tr><td colspan="5" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
          </table>
        </div></div>
      </div>
    </div>
  </div><!-- /section-deployed-guards -->

</div><!-- /main tab-content -->

<!-- Employee Modal (Agency Staff) -->
<div class="modal fade" id="empModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="empModalTitle">Add Agency Staff</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="emp-id">
      <input type="hidden" id="emp-type-hidden" value="AGENCY">
      <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Employee Code *</label><input type="text" id="em_code" class="form-control" placeholder="Auto-generated"></div>
        <div class="col-md-3"><label class="form-label">First Name *</label><input type="text" id="first_name" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Last Name *</label><input type="text" id="last_name" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Gender</label><select id="gender" class="form-select"><option value="Male">Male</option><option value="Female">Female</option></select></div>
        <div class="col-md-4"><label class="form-label">Email *</label><input type="email" id="em_email" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Phone</label><input type="text" id="phone" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Join Date</label><input type="date" id="join_date" class="form-control"><div class="form-text">Defaults to today</div></div>
        <div class="col-md-4"><label class="form-label">Department</label><select id="dep_id" class="form-select"><option value="">— Select —</option></select></div>
        <div class="col-md-4"><label class="form-label">Designation</label><select id="des_id" class="form-select"><option value="">— Select —</option></select></div>
        <div class="col-md-4"><label class="form-label">Role</label>
          <select id="em_role" class="form-select">
            <option value="EMPLOYEE">EMPLOYEE</option><option value="ADMIN">ADMIN</option>
            <option value="SUPER ADMIN">SUPER ADMIN</option><option value="PAYROLL OFFICE">PAYROLL OFFICE</option>
            <option value="RECRUITMENT OFFICE">RECRUITMENT OFFICE</option><option value="ADMIN HR">ADMIN HR</option>
            <option value="OPERATION SUPERVISOR">OPERATION SUPERVISOR</option>
          </select></div>
        <div class="col-md-4"><label class="form-label">Status</label><select id="status" class="form-select"><option value="ACTIVE">ACTIVE</option><option value="SUSPENDED">SUSPENDED</option><option value="RESIGNED">RESIGNED</option><option value="INACTIVE">INACTIVE</option></select></div>
        <div class="col-md-4" id="pass-field"><label class="form-label">Password</label><input type="password" id="em_password" class="form-control" placeholder="Default: Password@123"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveEmployee()">Save</button>
    </div>
  </div></div>
</div>

<!-- Guard Modal -->
<div class="modal fade" id="guardModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="guardModalTitle">Add Guard</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="guard-id">
      <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Guard Code *</label><input type="text" id="g-em_code" class="form-control" placeholder="Auto-generated"></div>
        <div class="col-md-3"><label class="form-label">First Name *</label><input type="text" id="g-first_name" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Last Name *</label><input type="text" id="g-last_name" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Gender</label><select id="g-gender" class="form-select"><option value="Male">Male</option><option value="Female">Female</option></select></div>
        <div class="col-md-4"><label class="form-label">Phone</label><input type="text" id="g-phone" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Join Date</label><input type="date" id="g-join_date" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Designation</label><select id="g-des_id" class="form-select"><option value="">— Select —</option></select></div>
        <div class="col-md-4"><label class="form-label">Status</label><select id="g-status" class="form-select"><option value="ACTIVE">ACTIVE</option><option value="SUSPENDED">SUSPENDED</option><option value="RESIGNED">RESIGNED</option><option value="INACTIVE">INACTIVE</option></select></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveGuard()">Save</button>
    </div>
  </div></div>
</div>

<!-- Client Company Modal -->
<div class="modal fade" id="clientModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="clientModalTitle">Add Client Company</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="client-id">
      <div class="row g-3">
        <div class="col-12"><label class="form-label">Company Name *</label><input type="text" id="client-name" class="form-control"></div>
        <div class="col-12"><label class="form-label">Address</label><input type="text" id="client-address" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Contact Person</label><input type="text" id="client-contact" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Phone</label><input type="text" id="client-phone" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" id="client-email" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Portal Login Email</label><input type="email" id="client-login-email" class="form-control" placeholder="client.portal@example.com"></div>
        <div class="col-md-6"><label class="form-label">Portal Password</label><input type="password" id="client-login-password" class="form-control" placeholder="Leave blank to keep current password"></div>
        <div class="col-md-3"><label class="form-label">Company Status</label><select id="client-status" class="form-select"><option value="ACTIVE">ACTIVE</option><option value="INACTIVE">INACTIVE</option></select></div>
        <div class="col-md-3"><label class="form-label">Portal Access</label><select id="client-portal-status" class="form-select"><option value="DISABLED">DISABLED</option><option value="ACTIVE">ACTIVE</option></select></div>
      </div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary btn-sm" onclick="saveClient()">Save</button></div>
  </div></div>
</div>

<!-- Deployment Modal -->
<div class="modal fade" id="deployModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="deployModalTitle">Assign Guard to Client</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="deploy-id">
      <div class="row g-3">
        <div class="col-12"><label class="form-label">Guard *</label><select id="deploy-guard" class="form-select"><option value="">— Select Guard —</option></select></div>
        <div class="col-12"><label class="form-label">Client Company *</label><select id="deploy-company" class="form-select"><option value="">— Select Company —</option></select></div>
        <div class="col-12"><label class="form-label">Post / Location</label><input type="text" id="deploy-post" class="form-control" placeholder="e.g. Main Gate, Warehouse B"></div>
        <div class="col-md-6"><label class="form-label">Start Date *</label><input type="date" id="deploy-start" class="form-control" value="<?= date('Y-m-d') ?>"></div>
        <div class="col-md-6"><label class="form-label">End Date <small class="text-muted">(optional)</small></label><input type="date" id="deploy-end" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Guard Daily Rate (₱)</label><input type="number" id="deploy-guard-rate" class="form-control" step="0.01" value="0"></div>
      </div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary btn-sm" onclick="saveDeployment()">Save</button></div>
  </div></div>
</div>

<!-- End Deployment Modal -->
<div class="modal fade" id="endDeployModal" tabindex="-1">
  <div class="modal-dialog modal-sm"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">End Deployment</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="end-deploy-id">
      <p class="mb-2 text-muted small">Confirm end date for this deployment:</p>
      <input type="date" id="end-deploy-date" class="form-control" value="<?= date('Y-m-d') ?>">
    </div>
    <div class="modal-footer"><button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger btn-sm" onclick="confirmEndDeploy()">End Deployment</button></div>
  </div></div>
</div>

<!-- Department Modal -->
<div class="modal fade" id="depModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="depTitle">Add Department</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><input type="hidden" id="dep-id"><div class="mb-3"><label class="form-label">Name</label><input type="text" id="dep-name" class="form-control"></div></div>
    <div class="modal-footer"><button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary btn-sm" onclick="saveDep()">Save</button></div>
  </div></div>
</div>

<!-- Designation Modal -->
<div class="modal fade" id="desModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="desTitle">Add Designation</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><input type="hidden" id="des-id"><div class="mb-3"><label class="form-label">Name</label><input type="text" id="des-name" class="form-control"></div></div>
    <div class="modal-footer"><button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary btn-sm" onclick="saveDes()">Save</button></div>
  </div></div>
</div>

<!-- Disciplinary Modal -->
<div class="modal fade" id="discModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="discModalTitle">Add Disciplinary Record</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="disc-employee-type" value="AGENCY">
      <div class="mb-3"><label class="form-label">Employee / Guard</label><select id="disc-emp" class="form-select"><option value="">— Select —</option></select></div>
      <div class="mb-3"><label class="form-label">Action Type</label>
        <select id="disc-type" class="form-select"><option>Termination</option></select></div>
      <div class="mb-3"><label class="form-label">Reason</label><textarea id="disc-reason" class="form-control" rows="3"></textarea></div>
      <div class="mb-3"><label class="form-label">Date</label><input type="date" id="disc-date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary btn-sm" onclick="saveDisc()">Save</button></div>
  </div></div>
</div>

<style>.nav-tabs-sm .nav-link{font-size:13px;padding:.3rem .7rem;}</style>

<script>
const empTabBtns = {
  agency:       `<button class="btn btn-primary btn-sm" onclick="openAddAgency()"><i class="bi bi-plus-lg me-1"></i>Add Agency Staff</button>`,
  guards:       `<button class="btn btn-primary btn-sm" onclick="openAddGuard()"><i class="bi bi-plus-lg me-1"></i>Add Guard</button>`,
  clients:      `<button class="btn btn-primary btn-sm" onclick="openAddClient()"><i class="bi bi-plus-lg me-1"></i>Add Client</button>`,
  deployments:  `<button class="btn btn-primary btn-sm" onclick="openAddDeployment()"><i class="bi bi-plus-lg me-1"></i>Assign Guard</button>`,
  departments:  `<button class="btn btn-primary btn-sm" onclick="openAddDep()"><i class="bi bi-plus-lg me-1"></i>Add Department</button>`,
  designations: `<button class="btn btn-primary btn-sm" onclick="openAddDes()"><i class="bi bi-plus-lg me-1"></i>Add Designation</button>`,
  'disciplinary-agency': `<button class="btn btn-primary btn-sm" onclick="openDiscModal('AGENCY')"><i class="bi bi-plus-lg me-1"></i>Add Record</button>`,
  'disciplinary-guards': `<button class="btn btn-primary btn-sm" onclick="openDiscModal('GUARD')"><i class="bi bi-plus-lg me-1"></i>Add Record</button>`,
};
function setEmpActions(tab) { document.getElementById('emp-tab-actions').innerHTML = empTabBtns[tab] || ''; }

const discContexts = {
  AGENCY: {
    tableId: 'disc-tbody',
    modalTitle: 'Add Agency Disciplinary Record',
    employeeLabel: 'Agency Staff',
    emptyMessage: 'No agency disciplinary records',
  },
  GUARD: {
    tableId: 'disc-tbody-guards',
    modalTitle: 'Add Deployed Guard Disciplinary Record',
    employeeLabel: 'Deployed Guard',
    emptyMessage: 'No deployed guard disciplinary records',
  },
};

document.addEventListener('DOMContentLoaded', () => {
  setEmpActions('agency');
  loadAgency();
  populateFilterDeps();

  document.getElementById('tab-agency-top').addEventListener('shown.bs.tab', () => setEmpActions('agency'));
  document.getElementById('tab-guards-top').addEventListener('shown.bs.tab', () => { setEmpActions('guards'); loadGuards(); });

  document.getElementById('sub-tab-agency')?.addEventListener('shown.bs.tab',       () => { setEmpActions('agency');       loadAgency(); });
  document.getElementById('sub-tab-departments')?.addEventListener('shown.bs.tab',  () => { setEmpActions('departments');   loadDep(); });
  document.getElementById('sub-tab-designations')?.addEventListener('shown.bs.tab', () => { setEmpActions('designations');  loadDes(); });
  document.getElementById('sub-tab-disciplinary')?.addEventListener('shown.bs.tab', () => { setEmpActions('disciplinary-agency');  loadDisc('AGENCY'); });
  document.getElementById('sub-tab-disciplinary-guards')?.addEventListener('shown.bs.tab', () => { setEmpActions('disciplinary-guards');  loadDisc('GUARD'); });
  document.getElementById('sub-tab-guards')?.addEventListener('shown.bs.tab',       () => { setEmpActions('guards');       loadGuards(); });
  document.getElementById('sub-tab-clients')?.addEventListener('shown.bs.tab',      () => { setEmpActions('clients');      loadClients(); });
  document.getElementById('sub-tab-deployments')?.addEventListener('shown.bs.tab',  () => { setEmpActions('deployments');  loadDeployments(); });
});

async function populateFilterDeps() {
  const d = await api('/api/employee.php', { action: 'departments' });
  if (!d?.success) return;
  const sel = document.getElementById('agency-filter-dep');
  d.rows.forEach(r => sel.innerHTML += `<option value="${r.id}">${escHtml(r.dep_name)}</option>`);
}

function employeeStatusBadge(status) {
  const map = {
    ACTIVE: 'success',
    SUSPENDED: 'warning text-dark',
    RESIGNED: 'danger',
    INACTIVE: 'secondary',
  };
  return `<span class="badge bg-${map[status] || 'secondary'}">${escHtml(status || 'UNKNOWN')}</span>`;
}

async function loadAgency() {
  const search = document.getElementById('agency-search').value;
  const status = document.getElementById('agency-filter-status').value;
  const dep    = document.getElementById('agency-filter-dep').value;
  const d = await api('/api/employee.php', { action: 'list', employee_type: 'AGENCY', search, status, dep_id: dep });
  const tb = document.getElementById('agency-tbody');
  if (!d?.success || !d.rows.length) { tb.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted">No agency staff found</td></tr>'; return; }
  tb.innerHTML = d.rows.map(r => `<tr>
    <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
    <td>${escHtml(r.first_name)} ${escHtml(r.last_name)}</td>
    <td>${escHtml(r.dep_name || '—')}</td>
    <td>${escHtml(r.des_name || '—')}</td>
    <td><span class="badge bg-info text-dark">${escHtml(r.em_role)}</span></td>
    <td>${employeeStatusBadge(r.status)}</td>
    <td class="d-flex gap-1">
      <button class="btn btn-sm btn-outline-info"    title="View Profile" onclick="openEmpProfile(${r.em_id},'${escHtml(r.first_name+' '+r.last_name)}','${escHtml(r.des_name||'')}','${escHtml(r.status)}')"><i class="bi bi-person-lines-fill"></i></button>
      <button class="btn btn-sm btn-outline-primary" onclick="editAgency(${r.em_id})"><i class="bi bi-pencil"></i></button>
      <button class="btn btn-sm btn-outline-danger"  onclick="delEmployee(${r.em_id}, 'agency')"><i class="bi bi-trash"></i></button>
    </td>
  </tr>`).join('');
}

function openAddAgency() {
  document.getElementById('emp-id').value = '';
  document.getElementById('emp-type-hidden').value = 'AGENCY';
  document.getElementById('empModalTitle').textContent = 'Add Agency Staff';
  document.getElementById('pass-field').style.display = '';
  ['em_code','first_name','last_name','em_email','phone','em_password'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('gender').value = 'Male'; document.getElementById('status').value = 'ACTIVE';
  document.getElementById('em_role').value = 'EMPLOYEE';
  document.getElementById('join_date').value = new Date().toISOString().slice(0,10);
  // Auto-generate EMP code on open
  const codeField = document.getElementById('em_code');
  codeField.value = 'Generating…'; codeField.readOnly = true; codeField.style.opacity = '0.6';
  api('/api/employee.php', { action: 'next_code', employee_type: 'AGENCY' }).then(nc => {
    codeField.value = nc?.next_code || ''; codeField.readOnly = false; codeField.style.opacity = '';
  });
  populateDepsDes(); openModal('empModal');
}

async function populateDepsDes() {
  const [deps, dess] = await Promise.all([api('/api/employee.php', { action: 'departments' }), api('/api/employee.php', { action: 'designations' })]);
  const dSel = document.getElementById('dep_id'); const rSel = document.getElementById('des_id');
  const curDep = dSel.value; const curDes = rSel.value;
  dSel.innerHTML = '<option value="">— Select —</option>'; rSel.innerHTML = '<option value="">— Select —</option>';
  deps?.rows?.forEach(r => dSel.innerHTML += `<option value="${r.id}">${escHtml(r.dep_name)}</option>`);
  dess?.rows?.forEach(r => rSel.innerHTML += `<option value="${r.id}">${escHtml(r.des_name)}</option>`);
  if (curDep) dSel.value = curDep; if (curDes) rSel.value = curDes;
}

async function editAgency(id) {
  const d = await api('/api/employee.php', { action: 'get', id }); if (!d?.success) return;
  const e = d.employee; await populateDepsDes();
  document.getElementById('emp-id').value = e.em_id; document.getElementById('emp-type-hidden').value = 'AGENCY';
  document.getElementById('em_code').value = e.em_code; document.getElementById('first_name').value = e.first_name;
  document.getElementById('last_name').value = e.last_name; document.getElementById('em_email').value = e.em_email;
  document.getElementById('phone').value = e.phone || ''; document.getElementById('gender').value = e.gender;
  document.getElementById('join_date').value = e.join_date || ''; document.getElementById('dep_id').value = e.dep_id || '';
  document.getElementById('des_id').value = e.des_id || ''; document.getElementById('em_role').value = e.em_role;
  document.getElementById('status').value = e.status; document.getElementById('pass-field').style.display = 'none';
  document.getElementById('empModalTitle').textContent = 'Edit Agency Staff'; openModal('empModal');
}

async function saveEmployee() {
  const id = document.getElementById('emp-id').value;
  const payload = { em_id: id, em_code: document.getElementById('em_code').value, first_name: document.getElementById('first_name').value, last_name: document.getElementById('last_name').value, em_email: document.getElementById('em_email').value, phone: document.getElementById('phone').value, gender: document.getElementById('gender').value, join_date: document.getElementById('join_date').value, dep_id: document.getElementById('dep_id').value, des_id: document.getElementById('des_id').value, em_role: document.getElementById('em_role').value, status: document.getElementById('status').value, employee_type: document.getElementById('emp-type-hidden').value, em_password: document.getElementById('em_password').value || 'Password@123' };
  if (!id) { const nc = await api('/api/employee.php', { action: 'next_code', employee_type: 'AGENCY' }); if (!payload.em_code && nc?.next_code) payload.em_code = nc.next_code; }
  const r = await apiPost('/api/employee.php?action=' + (id ? 'update' : 'add'), payload);
  if (r?.success) { showToast('Saved'); closeModal('empModal'); loadAgency(); } else showToast(r?.message || 'Error', 'error');
}

async function loadGuards() {
  const search = document.getElementById('guard-search').value;
  const status = document.getElementById('guard-filter-status').value;
  const [gd, dd] = await Promise.all([api('/api/employee.php', { action: 'list', employee_type: 'GUARD', search, status }), api('/api/employee.php', { action: 'deployment_list' })]);
  const tb = document.getElementById('guard-tbody');
  if (!gd?.success || !gd.rows.length) { tb.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted">No guards found</td></tr>'; return; }
  const deployMap = {}; dd?.rows?.filter(d => d.status === 'ACTIVE').forEach(d => { deployMap[d.guard_id] = d; });
  tb.innerHTML = gd.rows.map(r => { const dep = deployMap[r.em_id]; return `<tr>
    <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
    <td>${escHtml(r.first_name)} ${escHtml(r.last_name)}</td>
    <td>${escHtml(r.des_name || '—')}</td>
    <td>${dep ? escHtml(dep.company_name) : '<span class="text-muted">Unassigned</span>'}</td>
    <td>${dep ? escHtml(dep.post_location || '—') : '—'}</td>
    <td>${employeeStatusBadge(r.status)}</td>
    <td class="d-flex gap-1">
      <button class="btn btn-sm btn-outline-primary" onclick="editGuard(${r.em_id})"><i class="bi bi-pencil"></i></button>
      ${dep ? `<button class="btn btn-sm btn-outline-warning" onclick="openEndDeploy(${dep.id})" title="End deployment"><i class="bi bi-x-circle"></i></button>` : `<button class="btn btn-sm btn-outline-secondary" onclick="openDeployGuard(${r.em_id})" title="Assign to client"><i class="bi bi-building-add"></i></button>`}
      <button class="btn btn-sm btn-outline-info"    title="View Profile" onclick="openEmpProfile(${r.em_id},'${escHtml(r.first_name+' '+r.last_name)}','${escHtml(r.des_name||'')}','${escHtml(r.status)}')"><i class="bi bi-person-lines-fill"></i></button>
      <button class="btn btn-sm btn-outline-danger" onclick="delEmployee(${r.em_id}, 'guards')"><i class="bi bi-trash"></i></button>
    </td>
  </tr>`; }).join('');
}

function openAddGuard() {
  document.getElementById('guard-id').value = ''; document.getElementById('guardModalTitle').textContent = 'Add Guard';
  ['g-em_code','g-first_name','g-last_name','g-phone'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('g-gender').value = 'Male'; document.getElementById('g-status').value = 'ACTIVE';
  document.getElementById('g-join_date').value = new Date().toISOString().slice(0,10);
  // Auto-generate GRD code on open
  const gCodeField = document.getElementById('g-em_code');
  gCodeField.value = 'Generating…'; gCodeField.readOnly = true; gCodeField.style.opacity = '0.6';
  api('/api/employee.php', { action: 'next_code', employee_type: 'GUARD' }).then(nc => {
    gCodeField.value = nc?.next_code || ''; gCodeField.readOnly = false; gCodeField.style.opacity = '';
  });
  populateGuardDes(); openModal('guardModal');
}

async function populateGuardDes() {
  const dess = await api('/api/employee.php', { action: 'designations' });
  const sel = document.getElementById('g-des_id'); const cur = sel.value;
  sel.innerHTML = '<option value="">— Select —</option>';
  dess?.rows?.forEach(r => sel.innerHTML += `<option value="${r.id}">${escHtml(r.des_name)}</option>`);
  if (cur) sel.value = cur;
}

async function editGuard(id) {
  const d = await api('/api/employee.php', { action: 'get', id }); if (!d?.success) return;
  const e = d.employee; await populateGuardDes();
  document.getElementById('guard-id').value = e.em_id; document.getElementById('g-em_code').value = e.em_code;
  document.getElementById('g-first_name').value = e.first_name;
  document.getElementById('g-last_name').value  = e.last_name;
  document.getElementById('g-phone').value       = e.phone || '';
  document.getElementById('g-gender').value = e.gender; document.getElementById('g-join_date').value = e.join_date || '';
  document.getElementById('g-des_id').value = e.des_id || ''; document.getElementById('g-status').value = e.status;

  document.getElementById('guardModalTitle').textContent = 'Edit Guard'; openModal('guardModal');
}

async function saveGuard() {
  const id = document.getElementById('guard-id').value;
  const payload = { em_id: id, em_code: document.getElementById('g-em_code').value, first_name: document.getElementById('g-first_name').value, last_name: document.getElementById('g-last_name').value, phone: document.getElementById('g-phone').value, gender: document.getElementById('g-gender').value, join_date: document.getElementById('g-join_date').value, dep_id: '', des_id: document.getElementById('g-des_id').value, em_role: 'EMPLOYEE', status: document.getElementById('g-status').value, employee_type: 'GUARD' };
  if (!id) { const nc = await api('/api/employee.php', { action: 'next_code', employee_type: 'GUARD' }); if (!payload.em_code && nc?.next_code) payload.em_code = nc.next_code; }
  const r = await apiPost('/api/employee.php?action=' + (id ? 'update' : 'add'), payload);
  if (r?.success) { showToast('Saved'); closeModal('guardModal'); loadGuards(); } else showToast(r?.message || 'Error', 'error');
}

async function delEmployee(id, tab) {
  if (!await confirmDelete('Delete this record? This cannot be undone.')) return;
  const r = await apiPost('/api/employee.php?action=delete', { id });
  if (r?.success) { showToast('Deleted'); tab === 'guards' ? loadGuards() : loadAgency(); }
  else showToast(r?.message || 'Error deleting', 'error');
}

async function loadClients() {
  const d = await api('/api/employee.php', { action: 'client_list' });
  const tb = document.getElementById('client-tbody');
  if (!d?.success || !d.rows.length) { tb.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted">No clients yet</td></tr>'; return; }
  tb.innerHTML = d.rows.map(r => `<tr>
    <td>${r.id}</td><td><strong>${escHtml(r.company_name)}</strong></td>
    <td>${escHtml(r.address || '—')}</td>
    <td>${escHtml(r.contact_person || '—')}</td><td>${escHtml(r.contact_phone || '—')}</td>
    <td>${escHtml(r.contact_email || '—')}<div class="small text-muted mt-1">Portal: ${escHtml(r.login_email || 'Not set')}</div></td>
    <td>${r.status === 'ACTIVE' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>'}<div class="small mt-1">${r.portal_status === 'ACTIVE' ? '<span class="badge bg-primary">Portal Enabled</span>' : '<span class="badge bg-secondary">Portal Disabled</span>'}</div></td>
    <td class="d-flex gap-1">
      <button class="btn btn-sm btn-outline-primary" onclick="editClient(${r.id})"><i class="bi bi-pencil"></i></button>
      <button class="btn btn-sm btn-outline-danger"  onclick="delClient(${r.id})"><i class="bi bi-trash"></i></button>
    </td>
  </tr>`).join('');
  const sel = document.getElementById('deploy-filter-client'); const cur = sel.value;
  sel.innerHTML = '<option value="">All Clients</option>';
  d.rows.forEach(r => sel.innerHTML += `<option value="${r.id}">${escHtml(r.company_name)}</option>`);
  if (cur) sel.value = cur;
}

function openAddClient() {
  document.getElementById('client-id').value = ''; document.getElementById('clientModalTitle').textContent = 'Add Client Company';
  ['client-name','client-address','client-contact','client-phone','client-email','client-login-email','client-login-password'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('client-status').value = 'ACTIVE';
  document.getElementById('client-portal-status').value = 'DISABLED';
  openModal('clientModal');
}

async function editClient(id) {
  const d = await api('/api/employee.php', { action: 'client_list' }); const row = d?.rows?.find(r => r.id == id); if (!row) return;
  document.getElementById('client-id').value = row.id; document.getElementById('client-name').value = row.company_name;
  document.getElementById('client-address').value = row.address || ''; document.getElementById('client-contact').value = row.contact_person || '';
  document.getElementById('client-phone').value = row.contact_phone || ''; document.getElementById('client-email').value = row.contact_email || '';
  document.getElementById('client-login-email').value = row.login_email || ''; document.getElementById('client-login-password').value = '';
  document.getElementById('client-status').value = row.status; document.getElementById('client-portal-status').value = row.portal_status || 'DISABLED'; document.getElementById('clientModalTitle').textContent = 'Edit Client Company'; openModal('clientModal');
}

async function saveClient() {
  const id = document.getElementById('client-id').value;
  const payload = { id, company_name: document.getElementById('client-name').value, address: document.getElementById('client-address').value, contact_person: document.getElementById('client-contact').value, contact_phone: document.getElementById('client-phone').value, contact_email: document.getElementById('client-email').value, login_email: document.getElementById('client-login-email').value, login_password: document.getElementById('client-login-password').value, status: document.getElementById('client-status').value, portal_status: document.getElementById('client-portal-status').value };
  const r = await apiPost('/api/employee.php?action=' + (id ? 'client_update' : 'client_add'), payload);
  if (r?.success) { showToast('Saved'); closeModal('clientModal'); loadClients(); } else showToast(r?.message || 'Error', 'error');
}

async function delClient(id) {
  if (!await confirmDelete('Delete this client company?')) return;
  const r = await apiPost('/api/employee.php?action=client_delete', { id });
  if (r?.success) { showToast('Deleted'); loadClients(); } else showToast(r?.message || 'Error', 'error');
}

async function loadDeployments() {
  const companyId = document.getElementById('deploy-filter-client').value;
  const d = await api('/api/employee.php', { action: 'deployment_list', company_id: companyId });
  const tb = document.getElementById('deploy-tbody');
  if (!d?.success || !d.rows.length) { tb.innerHTML = '<tr><td colspan="9" class="text-center py-3 text-muted">No deployments found</td></tr>'; return; }
  tb.innerHTML = d.rows.map(r => `<tr>
    <td>${escHtml(r.guard_name)}</td><td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
    <td>${escHtml(r.company_name)}</td><td>${escHtml(r.post_location || '—')}</td>
    <td>${fmtDate(r.start_date)}</td><td>${r.end_date ? fmtDate(r.end_date) : '<span class="text-muted">Ongoing</span>'}</td>
    <td>₱${parseFloat(r.guard_daily_rate).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
    <td>${r.status === 'ACTIVE' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Ended</span>'}</td>
    <td class="d-flex gap-1">
      ${r.status === 'ACTIVE' ? `<button class="btn btn-sm btn-outline-warning" onclick="openEndDeploy(${r.id})"><i class="bi bi-x-circle"></i> End</button>` : ''}
      <button class="btn btn-sm btn-outline-danger" onclick="delDeploy(${r.id})"><i class="bi bi-trash"></i></button>
    </td>
  </tr>`).join('');
}

async function openAddDeployment() {
  document.getElementById('deploy-id').value = ''; document.getElementById('deploy-post').value = '';
  document.getElementById('deploy-end').value = ''; document.getElementById('deploy-guard-rate').value = '0'; document.getElementById('deploy-start').value = new Date().toISOString().slice(0,10);
  await populateDeployDropdowns(); openModal('deployModal');
}
async function openDeployGuard(guardId) { await openAddDeployment(); document.getElementById('deploy-guard').value = guardId; }

async function populateDeployDropdowns() {
  const [guards, clients] = await Promise.all([api('/api/employee.php', { action: 'list', employee_type: 'GUARD', status: 'ACTIVE' }), api('/api/employee.php', { action: 'client_list' })]);
  const gSel = document.getElementById('deploy-guard'); const cSel = document.getElementById('deploy-company');
  gSel.innerHTML = '<option value="">— Select Guard —</option>'; cSel.innerHTML = '<option value="">— Select Company —</option>';
  guards?.rows?.forEach(r => gSel.innerHTML += `<option value="${r.em_id}">${escHtml(r.first_name+' '+r.last_name)} (${r.em_code})</option>`);
  clients?.rows?.filter(c => c.status === 'ACTIVE').forEach(r => cSel.innerHTML += `<option value="${r.id}">${escHtml(r.company_name)}</option>`);
}

async function saveDeployment() {
  const id = document.getElementById('deploy-id').value;
  const guardRate = document.getElementById('deploy-guard-rate').value;
  const payload = { id, guard_id: document.getElementById('deploy-guard').value, company_id: document.getElementById('deploy-company').value, post_location: document.getElementById('deploy-post').value, start_date: document.getElementById('deploy-start').value, end_date: document.getElementById('deploy-end').value || null, guard_daily_rate: guardRate, client_billing_rate: guardRate };
  const r = await apiPost('/api/employee.php?action=deployment_add', payload);
  if (r?.success) { showToast('Deployment saved'); closeModal('deployModal'); loadDeployments(); loadGuards(); } else showToast(r?.message || 'Error', 'error');
}

function openEndDeploy(id) { document.getElementById('end-deploy-id').value = id; document.getElementById('end-deploy-date').value = new Date().toISOString().slice(0,10); openModal('endDeployModal'); }

async function confirmEndDeploy() {
  const id = document.getElementById('end-deploy-id').value; const end = document.getElementById('end-deploy-date').value;
  const r = await apiPost('/api/employee.php?action=deployment_end', { id, end_date: end });
  if (r?.success) { showToast('Deployment ended'); closeModal('endDeployModal'); loadDeployments(); loadGuards(); } else showToast(r?.message || 'Error', 'error');
}

async function delDeploy(id) {
  if (!await confirmDelete('Delete this deployment record?')) return;
  const r = await apiPost('/api/employee.php?action=deployment_delete', { id });
  if (r?.success) { showToast('Deleted'); loadDeployments(); } else showToast('Error', 'error');
}

async function loadDep() {
  const d = await api('/api/employee.php', { action: 'departments' }); const tb = document.getElementById('dep-tbody');
  if (!d?.success || !d.rows.length) { tb.innerHTML = '<tr><td colspan="3" class="text-center py-3 text-muted">None</td></tr>'; return; }
  tb.innerHTML = d.rows.map(r => `<tr><td>${r.id}</td><td>${escHtml(r.dep_name)}</td><td class="d-flex gap-1">
    <button class="btn btn-sm btn-outline-primary" onclick="editDep(${r.id},'${escHtml(r.dep_name).replace(/'/g,"\\'")}')"><i class="bi bi-pencil"></i></button>
    <button class="btn btn-sm btn-outline-danger" onclick="delDep(${r.id})"><i class="bi bi-trash"></i></button>
  </td></tr>`).join('');
}
function openAddDep(){document.getElementById('dep-id').value='';document.getElementById('dep-name').value='';document.getElementById('depTitle').textContent='Add Department';openModal('depModal');}
function editDep(id,name){document.getElementById('dep-id').value=id;document.getElementById('dep-name').value=name;document.getElementById('depTitle').textContent='Edit Department';openModal('depModal');}
async function saveDep(){const id=document.getElementById('dep-id').value;const r=await apiPost('/api/employee.php?action='+(id?'update_department':'add_department'),{id,dep_name:document.getElementById('dep-name').value});if(r?.success){showToast('Saved');closeModal('depModal');loadDep();}else showToast('Error','error');}
async function delDep(id){if(!await confirmDelete('Delete this department?'))return;const r=await apiPost('/api/employee.php?action=delete_department',{id});if(r?.success){showToast('Deleted');loadDep();}}

async function loadDes() {
  const d = await api('/api/employee.php', { action: 'designations' }); const tb = document.getElementById('des-tbody');
  if (!d?.success || !d.rows.length) { tb.innerHTML = '<tr><td colspan="3" class="text-center py-3 text-muted">None</td></tr>'; return; }
  tb.innerHTML = d.rows.map(r => `<tr><td>${r.id}</td><td>${escHtml(r.des_name)}</td><td class="d-flex gap-1">
    <button class="btn btn-sm btn-outline-primary" onclick="editDes(${r.id},'${escHtml(r.des_name).replace(/'/g,"\\'")}')"><i class="bi bi-pencil"></i></button>
    <button class="btn btn-sm btn-outline-danger" onclick="delDes(${r.id})"><i class="bi bi-trash"></i></button>
  </td></tr>`).join('');
}
function openAddDes(){document.getElementById('des-id').value='';document.getElementById('des-name').value='';document.getElementById('desTitle').textContent='Add Designation';openModal('desModal');}
function editDes(id,name){document.getElementById('des-id').value=id;document.getElementById('des-name').value=name;document.getElementById('desTitle').textContent='Edit Designation';openModal('desModal');}
async function saveDes(){const id=document.getElementById('des-id').value;const r=await apiPost('/api/employee.php?action='+(id?'update_designation':'add_designation'),{id,des_name:document.getElementById('des-name').value});if(r?.success){showToast('Saved');closeModal('desModal');loadDes();}else showToast('Error','error');}
async function delDes(id){if(!await confirmDelete('Delete this designation?'))return;const r=await apiPost('/api/employee.php?action=delete_designation',{id});if(r?.success){showToast('Deleted');loadDes();}}

function getDiscContext(employeeType) {
  if (employeeType && discContexts[employeeType]) return employeeType;
  const guardPane = document.getElementById('tab-disciplinary-guards');
  return guardPane?.classList.contains('show') && guardPane.classList.contains('active') ? 'GUARD' : 'AGENCY';
}

async function populateDiscEmployees(employeeType) {
  const sel = document.getElementById('disc-emp');
  sel.innerHTML = '<option value="">&#8212; Select &#8212;</option>';
  const emp = await api('/api/employee.php', { action: 'list', status: 'ACTIVE', employee_type: employeeType });
  if (emp?.success) {
    emp.rows.forEach(e => {
      sel.innerHTML += `<option value="${e.em_id}">${escHtml(e.first_name)} ${escHtml(e.last_name)} (${escHtml(e.em_code)})</option>`;
    });
  }
}

async function openDiscModal(employeeType) {
  const contextType = getDiscContext(employeeType);
  const context = discContexts[contextType];
  document.getElementById('disc-employee-type').value = contextType;
  document.getElementById('discModalTitle').textContent = context.modalTitle;
  const label = document.querySelector('#discModal .form-label');
  if (label) label.textContent = context.employeeLabel;
  document.getElementById('disc-type').value = 'Termination';
  document.getElementById('disc-reason').value = '';
  document.getElementById('disc-date').value = '<?= date('Y-m-d') ?>';
  await populateDiscEmployees(contextType);
  openModal('discModal');
}

async function loadDisc(employeeType) {
  const contextType = getDiscContext(employeeType);
  const context = discContexts[contextType];
  const tb = document.getElementById(context.tableId);
  if (!tb) return;

  const d = await api('/api/employee.php', { action: 'disciplinary_list', employee_type: contextType });
  if (!d?.success || !d.rows.length) {
    tb.innerHTML = `<tr><td colspan="5" class="text-center py-3 text-muted">${context.emptyMessage}</td></tr>`;
    return;
  }

  tb.innerHTML = d.rows.map(r => `<tr>
    <td>${escHtml(r.name)}</td><td><span class="badge bg-warning text-dark">${escHtml(r.action_type)}</span></td>
    <td>${escHtml(r.reason)}</td><td>${fmtDate(r.action_date)}</td>
    <td><button class="btn btn-sm btn-outline-danger" onclick="delDisc(${r.id}, '${contextType}')"><i class="bi bi-trash"></i></button></td>
  </tr>`).join('');
}

async function saveDisc() {
  const employeeType = getDiscContext(document.getElementById('disc-employee-type').value);
  const r = await apiPost('/api/employee.php?action=add_disciplinary', {
    em_id: document.getElementById('disc-emp').value,
    employee_type: employeeType,
    action_type: document.getElementById('disc-type').value,
    reason: document.getElementById('disc-reason').value,
    action_date: document.getElementById('disc-date').value
  });
  if (r?.success) {
    showToast('Saved');
    closeModal('discModal');
    await loadDisc(employeeType);
    await Promise.all([loadAgency(), loadGuards()]);
  } else {
    showToast(r?.message || 'Error', 'error');
  }
}

async function delDisc(id, employeeType) {
  const contextType = getDiscContext(employeeType);
  if (!await confirmDelete('Delete this disciplinary record?')) return;
  const r = await apiPost('/api/employee.php?action=delete_disciplinary', { id });
  if (r?.success) {
    showToast('Deleted');
    await loadDisc(contextType);
  }
}
</script>

<script>
// ── ARIA-HIDDEN FIX ────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('hide.bs.modal', () => {
      if (document.activeElement && modal.contains(document.activeElement)) {
        document.activeElement.blur();
      }
    });
  });
});
</script>

<!-- ═══════════ EMPLOYEE PROFILE MODAL ═══════════ -->
<div class="modal fade" id="empProfileModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">

    <!-- Profile Header -->
    <div class="eprof-header">
      <div class="eprof-avatar" id="eprofAvatar">?</div>
      <div class="eprof-header-info">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h5 class="eprof-fullname mb-0" id="eprofName">Employee Profile</h5>
          <span id="eprofBadge"></span>
        </div>
        <div class="eprof-meta">
          <span id="eprofCode"></span>
          <span id="eprofDesig"></span>
          <span id="eprofType"></span>
        </div>
      </div>
      <button class="btn-close ms-auto" data-bs-dismiss="modal"></button>
    </div>

    <!-- Sub-tabs -->
    <div class="eprof-tabs-bar">
      <ul class="nav nav-tabs eprof-subtabs" id="eprof-subtabs">
        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#eptab-personal"   onclick="document.getElementById('eprof-save-btn').style.display=''"><i class="bi bi-person-vcard me-1"></i>Personal Info</a></li>
        <li class="nav-item"><a class="nav-link"        data-bs-toggle="tab" href="#eptab-employment" onclick="document.getElementById('eprof-save-btn').style.display='none'"><i class="bi bi-briefcase me-1"></i>Employment History</a></li>
      </ul>
    </div>

    <div class="modal-body eprof-body">
      <div class="tab-content">

        <!-- Personal Info -->
        <div class="tab-pane fade show active" id="eptab-personal">
          <div class="row g-3">
            <div class="col-12"><p class="eprof-divider">Identity</p></div>
            <div class="col-md-3"><label class="form-label">Middle Name</label><input type="text" id="epi-middle-name" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label">Suffix</label><input type="text" id="epi-suffix" class="form-control form-control-sm" placeholder="Jr., Sr."></div>
            <div class="col-md-3"><label class="form-label">Civil Status</label>
              <select id="epi-civil-status" class="form-select form-select-sm">
                <option value="">—</option><option>Single</option><option>Married</option><option>Widowed</option><option>Separated</option><option>Divorced</option>
              </select>
            </div>
            <div class="col-md-2"><label class="form-label">Blood Type</label>
              <select id="epi-blood-type" class="form-select form-select-sm">
                <option value="">—</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
              </select>
            </div>
            <div class="col-md-2"><label class="form-label">Religion</label><input type="text" id="epi-religion" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">Date of Birth</label><input type="date" id="epi-dob" class="form-control form-control-sm"></div>
            <div class="col-md-4"><label class="form-label">Place of Birth</label><input type="text" id="epi-place-of-birth" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label">Nationality</label><input type="text" id="epi-nationality" class="form-control form-control-sm" value="Filipino"></div>

            <div class="col-12"><p class="eprof-divider">Physical</p></div>
            <div class="col-md-2"><label class="form-label">Height (cm)</label><input type="number" id="epi-height" class="form-control form-control-sm" step="0.01"></div>
            <div class="col-md-2"><label class="form-label">Weight (kg)</label><input type="number" id="epi-weight" class="form-control form-control-sm" step="0.01"></div>

            <div class="col-12"><p class="eprof-divider">Address & Contact</p></div>
            <div class="col-md-5"><label class="form-label">Present Address</label><input type="text" id="epi-present-address" class="form-control form-control-sm"></div>
            <div class="col-md-5"><label class="form-label">Permanent Address</label><input type="text" id="epi-permanent-address" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label">Alt. Phone</label><input type="text" id="epi-alt-phone" class="form-control form-control-sm"></div>

            <div class="col-12"><p class="eprof-divider">Government IDs</p></div>
            <div class="col-md-3"><label class="form-label">SSS No.</label><input type="text" id="epi-sss" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">TIN No.</label><input type="text" id="epi-tin" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">Pag-IBIG No.</label><input type="text" id="epi-pagibig" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">PhilHealth No.</label><input type="text" id="epi-philhealth" class="form-control form-control-sm"></div>

            <div class="col-12"><p class="eprof-divider">Emergency Contact</p></div>
            <div class="col-md-4"><label class="form-label">Name</label><input type="text" id="epi-emer-name" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">Relationship</label><input type="text" id="epi-emer-relation" class="form-control form-control-sm" placeholder="e.g. Spouse, Parent"></div>
            <div class="col-md-3"><label class="form-label">Phone</label><input type="text" id="epi-emer-phone" class="form-control form-control-sm"></div>

            <div class="col-12"><p class="eprof-divider">Education</p></div>
            <div class="col-md-4"><label class="form-label">Highest Education</label>
              <select id="epi-highest-ed" class="form-select form-select-sm">
                <option value="">—</option><option>Elementary Graduate</option><option>High School Graduate</option>
                <option>Vocational Graduate</option><option>College Undergraduate</option><option>College Graduate</option><option>Post Graduate</option>
              </select>
            </div>
            <div class="col-md-4"><label class="form-label">School / University</label><input type="text" id="epi-school" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label">Course / Strand</label><input type="text" id="epi-course" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label">Year Graduated</label><input type="number" id="epi-year-grad" class="form-control form-control-sm" min="1970" max="2099" placeholder="YYYY"></div>

            <div class="col-12"><p class="eprof-divider">License & Certifications</p></div>
            <div class="col-md-3"><label class="form-label">Security License No.</label><input type="text" id="epi-license-no" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">License Expiry</label><input type="date" id="epi-license-expiry" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label">Other Certifications</label><input type="text" id="epi-other-certs" class="form-control form-control-sm" placeholder="SOSIA, First Aid, etc."></div>
          </div>
        </div><!-- /eptab-personal -->

        <!-- Employment History -->
        <div class="tab-pane fade" id="eptab-employment">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-semibold">Employment History</span>
            <button class="btn btn-sm btn-primary" onclick="openAddEmpHistory()"><i class="bi bi-plus-lg me-1"></i>Add Record</button>
          </div>
          <div id="eprof-emp-list"><p class="text-muted text-center py-4">No employment records yet.</p></div>
        </div><!-- /eptab-employment -->

      </div>
    </div><!-- /modal-body -->
    <div class="modal-footer py-2">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      <button class="btn btn-primary btn-sm" id="eprof-save-btn" onclick="saveEmpPersonalInfo()"><i class="bi bi-floppy me-1"></i>Save Personal Info</button>
    </div>
  </div></div>
</div>

<!-- ═══════════ EMPLOYMENT RECORD MODAL ═══════════ -->
<div class="modal fade" id="empHistoryModal" tabindex="-1" style="z-index:1060">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="empHistModalTitle">Add Employment</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="eh-id">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Company Name*</label><input type="text" id="eh-company" class="form-control" placeholder="e.g. Previous Security Agency"></div>
        <div class="col-md-6"><label class="form-label">Position Held</label><input type="text" id="eh-position" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Date From</label><input type="date" id="eh-date-from" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Date To</label><input type="date" id="eh-date-to" class="form-control"></div>
        <div class="col-md-3 d-flex align-items-end pb-2">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="eh-is-current" onchange="toggleEhCurrent()">
            <label class="form-check-label" for="eh-is-current">Currently working here</label>
          </div>
        </div>
        <div class="col-md-3"><label class="form-label">Monthly Salary (₱)</label><input type="number" id="eh-salary" class="form-control" step="0.01"></div>
        <div class="col-md-6"><label class="form-label">Reason for Leaving</label><input type="text" id="eh-reason" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Supervisor Name</label><input type="text" id="eh-sup-name" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Supervisor Phone</label><input type="text" id="eh-sup-phone" class="form-control"></div>
        <div class="col-12"><label class="form-label">Duties & Responsibilities</label><textarea id="eh-duties" class="form-control" rows="3"></textarea></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveEmpHistory()">Save</button>
    </div>
  </div></div>
</div>

<style>
.eprof-divider { font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:2px; color:var(--gold); border-bottom:1px solid var(--navy-border); padding-bottom:6px; margin-bottom:0; }

/* Profile Modal Header */
.eprof-header {
  display: flex; align-items: center; gap: 16px;
  padding: 20px 24px 0; background: var(--navy-mid);
  border-bottom: none;
}
.eprof-avatar {
  width: 52px; height: 52px; border-radius: 14px; flex-shrink: 0;
  background: linear-gradient(135deg, var(--gold-light), var(--gold));
  color: var(--navy); font-size: 20px; font-weight: 700;
  display: flex; align-items: center; justify-content: center;
  letter-spacing: 1px;
}
.eprof-header-info { flex: 1; min-width: 0; }
.eprof-fullname { font-size: 18px; font-weight: 700; color: var(--cream); letter-spacing: .3px; }
.eprof-meta {
  display: flex; align-items: center; gap: 10px; margin-top: 4px; flex-wrap: wrap;
  font-size: 12px; color: var(--cream-dim);
}
.eprof-meta span:not(:empty)::before { content: ''; }
.eprof-meta span + span:not(:empty) { padding-left: 10px; border-left: 1px solid var(--navy-border); }
.eprof-tabs-bar {
  padding: 0 24px; background: var(--navy-mid);
  border-bottom: 1px solid var(--navy-border);
}
.eprof-tabs-bar .nav-tabs { border-bottom: none !important; margin-bottom: 0 !important; }
.eprof-body { padding: 20px 24px !important; }
</style>

<script>
let _eprofEmId = null;

// ── Open Profile Modal ───────────────────────────────────────
async function openEmpProfile(emId, name, desig, status) {
  _eprofEmId = emId;

  // Avatar initials from name
  const initials = (name || '?').split(' ').map(w => w[0]).join('').slice(0,2).toUpperCase();
  document.getElementById('eprofAvatar').textContent  = initials;
  document.getElementById('eprofName').textContent    = name  || 'Employee Profile';
  document.getElementById('eprofDesig').textContent   = desig || '';
  document.getElementById('eprofType').textContent    = '';
  document.getElementById('eprofCode').textContent    = '';
  document.getElementById('eprofBadge').innerHTML     = status ? employeeStatusBadge(status) : '';
  document.getElementById('eprof-save-btn').style.display = '';

  // Reset to Personal Info tab
  const piTab = document.querySelector('[href="#eptab-personal"]');
  if (piTab) bootstrap.Tab.getOrCreateInstance(piTab).show();

  openModal('empProfileModal');

  // Fetch full employee record to get code, type, and confirm name
  const emp = await api('/api/employee.php', { action: 'get', id: emId });
  if (emp?.success && emp.employee) {
    const e = emp.employee;
    const fullName = `${e.first_name} ${e.last_name}`;
    document.getElementById('eprofName').textContent  = fullName;
    document.getElementById('eprofCode').textContent  = e.em_code  || '';
    document.getElementById('eprofType').textContent  = e.employee_type === 'GUARD' ? 'Deployed Guard' : 'Agency Staff';
    document.getElementById('eprofDesig').textContent = desig || e.des_name || '';
    // Update avatar with confirmed name
    const ini = fullName.split(' ').map(w => w[0]).join('').slice(0,2).toUpperCase();
    document.getElementById('eprofAvatar').textContent = ini;
  }

  const pi = await api('/api/employee.php', { action: 'get_personal_info', em_id: emId });
  populateEmpPersonalForm(pi?.row || {});
  await loadEmpHistoryList();
}

// ── Personal Info ────────────────────────────────────────────
function populateEmpPersonalForm(r) {
  const f = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
  f('epi-middle-name',       r.middle_name);
  f('epi-suffix',            r.suffix);
  f('epi-civil-status',      r.civil_status);
  f('epi-blood-type',        r.blood_type);
  f('epi-religion',          r.religion);
  f('epi-dob',               r.date_of_birth);
  f('epi-place-of-birth',    r.place_of_birth);
  f('epi-nationality',       r.nationality || 'Filipino');
  f('epi-height',            r.height_cm);
  f('epi-weight',            r.weight_kg);
  f('epi-present-address',   r.present_address);
  f('epi-permanent-address', r.permanent_address);
  f('epi-alt-phone',         r.alternative_phone);
  f('epi-sss',               r.sss_number);
  f('epi-tin',               r.tin_number);
  f('epi-pagibig',           r.pagibig_number);
  f('epi-philhealth',        r.philhealth_number);
  f('epi-emer-name',         r.emergency_name);
  f('epi-emer-relation',     r.emergency_relation);
  f('epi-emer-phone',        r.emergency_phone);
  f('epi-highest-ed',        r.highest_education);
  f('epi-school',            r.school_name);
  f('epi-course',            r.course);
  f('epi-year-grad',         r.year_graduated);
  f('epi-license-no',        r.security_license_no);
  f('epi-license-expiry',    r.license_expiry);
  f('epi-other-certs',       r.other_certifications);
}

async function saveEmpPersonalInfo() {
  if (!_eprofEmId) { showToast('No employee selected', 'error'); return; }
  const g = id => document.getElementById(id)?.value || '';
  const payload = {
    em_id:                _eprofEmId,
    middle_name:          g('epi-middle-name'),
    suffix:               g('epi-suffix'),
    civil_status:         g('epi-civil-status'),
    blood_type:           g('epi-blood-type'),
    religion:             g('epi-religion'),
    date_of_birth:        g('epi-dob'),
    place_of_birth:       g('epi-place-of-birth'),
    nationality:          g('epi-nationality'),
    height_cm:            g('epi-height'),
    weight_kg:            g('epi-weight'),
    present_address:      g('epi-present-address'),
    permanent_address:    g('epi-permanent-address'),
    alternative_phone:    g('epi-alt-phone'),
    sss_number:           g('epi-sss'),
    tin_number:           g('epi-tin'),
    pagibig_number:       g('epi-pagibig'),
    philhealth_number:    g('epi-philhealth'),
    emergency_name:       g('epi-emer-name'),
    emergency_relation:   g('epi-emer-relation'),
    emergency_phone:      g('epi-emer-phone'),
    highest_education:    g('epi-highest-ed'),
    school_name:          g('epi-school'),
    course:               g('epi-course'),
    year_graduated:       g('epi-year-grad'),
    security_license_no:  g('epi-license-no'),
    license_expiry:       g('epi-license-expiry'),
    other_certifications: g('epi-other-certs'),
  };
  const r = await apiPost('/api/employee.php?action=save_personal_info', payload);
  if (r?.success) showToast('Personal info saved');
  else showToast(r?.message || 'Save failed', 'error');
}

// ── Employment History ───────────────────────────────────────
async function loadEmpHistoryList() {
  if (!_eprofEmId) return;
  const list = document.getElementById('eprof-emp-list');
  list.innerHTML = '<p class="text-center text-muted py-3">Loading…</p>';
  const d = await api('/api/employee.php', { action: 'list_employment', em_id: _eprofEmId });
  if (!d?.success || !d.rows?.length) {
    list.innerHTML = '<p class="text-muted text-center py-4">No employment records yet. Click <strong>Add Record</strong> to begin.</p>';
    return;
  }
  list.innerHTML = d.rows.map(r => {
    const from   = r.date_from ? fmtDate(r.date_from) : '—';
    const to     = parseInt(r.is_current) ? '<span class="badge bg-success">Present</span>' : (r.date_to ? fmtDate(r.date_to) : '—');
    const salary = r.monthly_salary ? '₱' + Number(r.monthly_salary).toLocaleString('en-PH', {minimumFractionDigits:2}) : null;
    return `<div class="card mb-2 border">
      <div class="card-body py-2 px-3">
        <div class="d-flex justify-content-between gap-2">
          <div style="min-width:0">
            <div class="fw-semibold">${escHtml(r.company_name)}</div>
            ${r.position_held ? `<div class="text-muted small">${escHtml(r.position_held)}</div>` : ''}
            <div class="small text-muted">${from} – ${to}${salary ? ` &nbsp;·&nbsp; ${salary}/mo` : ''}</div>
            ${r.reason_for_leaving ? `<div class="small text-muted">Left: ${escHtml(r.reason_for_leaving)}</div>` : ''}
            ${r.supervisor_name    ? `<div class="small text-muted">Supervisor: ${escHtml(r.supervisor_name)}${r.supervisor_phone ? ' · '+escHtml(r.supervisor_phone) : ''}</div>` : ''}
            ${r.duties             ? `<div class="small text-secondary mt-1">${escHtml(r.duties)}</div>` : ''}
          </div>
          <div class="d-flex gap-1 flex-shrink-0">
            <button class="btn btn-sm btn-outline-primary" onclick="editEmpHistory(${r.id})"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-outline-danger"  onclick="deleteEmpHistory(${r.id})"><i class="bi bi-trash"></i></button>
          </div>
        </div>
      </div>
    </div>`;
  }).join('');
}

function openAddEmpHistory() {
  document.getElementById('eh-id').value           = '';
  document.getElementById('eh-company').value      = '';
  document.getElementById('eh-position').value     = '';
  document.getElementById('eh-date-from').value    = '';
  document.getElementById('eh-date-to').value      = '';
  document.getElementById('eh-is-current').checked = false;
  document.getElementById('eh-date-to').disabled   = false;
  document.getElementById('eh-salary').value       = '';
  document.getElementById('eh-reason').value       = '';
  document.getElementById('eh-sup-name').value     = '';
  document.getElementById('eh-sup-phone').value    = '';
  document.getElementById('eh-duties').value       = '';
  document.getElementById('empHistModalTitle').textContent = 'Add Employment Record';
  openModal('empHistoryModal');
}

async function editEmpHistory(id) {
  const d = await api('/api/employee.php', { action: 'list_employment', em_id: _eprofEmId });
  const r = d?.rows?.find(x => x.id == id);
  if (!r) { showToast('Record not found', 'error'); return; }
  document.getElementById('eh-id').value           = r.id;
  document.getElementById('eh-company').value      = r.company_name        || '';
  document.getElementById('eh-position').value     = r.position_held       || '';
  document.getElementById('eh-date-from').value    = r.date_from           || '';
  document.getElementById('eh-date-to').value      = r.date_to             || '';
  document.getElementById('eh-is-current').checked = !!parseInt(r.is_current);
  document.getElementById('eh-date-to').disabled   = !!parseInt(r.is_current);
  document.getElementById('eh-salary').value       = r.monthly_salary      || '';
  document.getElementById('eh-reason').value       = r.reason_for_leaving  || '';
  document.getElementById('eh-sup-name').value     = r.supervisor_name     || '';
  document.getElementById('eh-sup-phone').value    = r.supervisor_phone    || '';
  document.getElementById('eh-duties').value       = r.duties              || '';
  document.getElementById('empHistModalTitle').textContent = 'Edit Employment Record';
  openModal('empHistoryModal');
}

function toggleEhCurrent() {
  const checked = document.getElementById('eh-is-current').checked;
  document.getElementById('eh-date-to').disabled = checked;
  if (checked) document.getElementById('eh-date-to').value = '';
}

async function saveEmpHistory() {
  const id      = document.getElementById('eh-id').value;
  const company = document.getElementById('eh-company').value.trim();
  if (!company) { showToast('Company name is required', 'error'); return; }
  const payload = {
    em_id:              _eprofEmId, id,
    company_name:       company,
    position_held:      document.getElementById('eh-position').value.trim(),
    date_from:          document.getElementById('eh-date-from').value,
    date_to:            document.getElementById('eh-date-to').value,
    is_current:         document.getElementById('eh-is-current').checked ? 1 : 0,
    monthly_salary:     document.getElementById('eh-salary').value,
    reason_for_leaving: document.getElementById('eh-reason').value.trim(),
    supervisor_name:    document.getElementById('eh-sup-name').value.trim(),
    supervisor_phone:   document.getElementById('eh-sup-phone').value.trim(),
    duties:             document.getElementById('eh-duties').value.trim(),
  };
  const r = await apiPost('/api/employee.php?action=' + (id ? 'update_employment' : 'add_employment'), payload);
  if (r?.success) {
    showToast(id ? 'Record updated' : 'Record added');
    closeModal('empHistoryModal');
    await loadEmpHistoryList();
  } else showToast(r?.message || 'Error', 'error');
}

async function deleteEmpHistory(id) {
  if (!await confirmDelete('Delete this employment record?')) return;
  const r = await apiPost('/api/employee.php?action=delete_employment', { id });
  if (r?.success) { showToast('Deleted'); await loadEmpHistoryList(); }
  else showToast(r?.message || 'Error', 'error');
}
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

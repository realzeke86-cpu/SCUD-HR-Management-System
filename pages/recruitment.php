<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
$_pageRole = $_SESSION['user']['role'] ?? '';
if (!in_array($_pageRole, ['ADMIN', 'SUPER ADMIN', 'ADMIN HR', 'RECRUITMENT OFFICE'])) {
    redirectWithContext(appPath('/pages/dashboard.php'));
}
$pageTitle = 'Recruitment';
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="page-header">
  <div><div class="module-badge"><i class="bi bi-briefcase"></i> Module 4 — Recruitment & SMS</div></div>
  <div id="rec-tab-actions"></div>
</div>

<!-- ═══════════ MAIN TABS ═══════════ -->
<ul class="nav nav-tabs mb-3 sidebar-driven-tabs" id="rec-main-tabs">
  <li class="nav-item">
    <a class="nav-link active" data-bs-toggle="tab" href="#tab-all-applicants" onclick="setRecActions('all')">
      <i class="bi bi-people me-1"></i>Applicants
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#tab-pending" onclick="setRecActions('pending')">
      <i class="bi bi-clipboard-plus me-1"></i>Applications
      <span class="badge bg-warning text-dark ms-1" id="badge-Pending">0</span>
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#tab-shortlisted" onclick="setRecActions('shortlisted')">
      <i class="bi bi-search me-1"></i>Shortlisted
      <span class="badge bg-info ms-1" id="badge-Shortlisted">0</span>
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#tab-interviewed" onclick="setRecActions('interviewed')">
      <i class="bi bi-calendar-check me-1"></i>Interview
      <span class="badge bg-primary ms-1" id="badge-Interviewed">0</span>
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#tab-hired" onclick="setRecActions('hired')">
      <i class="bi bi-check-circle me-1"></i>Hired
      <span class="badge bg-success ms-1" id="badge-Hired">0</span>
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#tab-rejected" onclick="setRecActions('rejected')">
      <i class="bi bi-x-circle me-1"></i>Rejected
      <span class="badge bg-danger ms-1" id="badge-Rejected">0</span>
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#tab-summary" onclick="setRecActions('summary')">
      <i class="bi bi-bar-chart-line me-1"></i>Summary
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#tab-sms" onclick="setRecActions('sms')">
      <i class="bi bi-megaphone me-1"></i>Bulk SMS
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#tab-sms-history" onclick="setRecActions('history')">
      <i class="bi bi-clock-history me-1"></i>SMS History
    </a>
  </li>
</ul>

<div class="tab-content">

  <!-- TAB 1: APPLICATIONS (Pending) -->
  <div class="tab-pane fade" id="tab-pending">
    <div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
      <input type="text" id="pending-search" class="form-control form-control-sm" style="width:220px" placeholder="Search name or position…" oninput="renderStage('Pending')">
      <span class="text-muted small ms-auto"><i class="bi bi-info-circle me-1"></i>Review new applicants — shortlist or reject</span>
    </div></div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Applicant</th><th>Position Applied</th><th>Contact</th><th>Applied</th><th>Notes</th><th style="width:220px">Actions</th></tr></thead>
        <tbody id="tbody-Pending"><tr><td colspan="6" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div></div>
  </div>

  <!-- TAB 1A: ALL APPLICANTS -->
  <div class="tab-pane fade show active" id="tab-all-applicants">
    <div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
      <input type="text" id="all-applicants-search" class="form-control form-control-sm" style="width:220px" placeholder="Search applicant or position…" oninput="renderApplicantsTab()">
      <span class="text-muted small ms-auto"><i class="bi bi-info-circle me-1"></i>See active applicants in the recruitment pipeline; hired/rejected applicants move to their respective stages.</span>
    </div></div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Applicant</th><th>Position</th><th>Contact</th><th>Status</th><th>Applied</th><th style="width:200px">Actions</th></tr></thead>
        <tbody id="tbody-AllApplicants"><tr><td colspan="6" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div></div>
  </div>

  <!-- TAB 2: SHORTLISTED -->
  <div class="tab-pane fade" id="tab-shortlisted">
    <div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
      <input type="text" id="shortlisted-search" class="form-control form-control-sm" style="width:220px" placeholder="Search applicant…" oninput="renderStage('Shortlisted')">
      <span class="text-muted small ms-auto"><i class="bi bi-info-circle me-1"></i>Schedule interview or reject</span>
    </div></div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Applicant</th><th>Position Applied</th><th>Contact</th><th>Applied</th><th>Notes</th><th style="width:240px">Actions</th></tr></thead>
        <tbody id="tbody-Shortlisted"><tr><td colspan="6" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div></div>
  </div>

  <!-- TAB 3: INTERVIEW -->
  <div class="tab-pane fade" id="tab-interviewed">
    <div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
      <input type="text" id="interviewed-search" class="form-control form-control-sm" style="width:220px" placeholder="Search applicant…" oninput="loadInterviewedTab()">
      <span class="text-muted small ms-auto"><i class="bi bi-info-circle me-1"></i>Mark as Hired or Rejected after interview</span>
    </div></div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Applicant</th><th>Position Applied</th><th>Interview Date</th><th>Time</th><th>Location</th><th>Interviewer</th><th>Int. Status</th><th style="width:215px">Actions</th></tr></thead>
        <tbody id="tbody-Interviewed"><tr><td colspan="8" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div></div>
  </div>

  <!-- TAB 4: SUMMARY -->
  <div class="tab-pane fade" id="tab-summary">
    <div class="card mb-3">
      <div class="card-body py-3">
        <div class="row g-3 text-center">
          <div class="col-6 col-md-4 col-lg-2">
            <div class="border rounded-3 p-3">
              <div class="text-muted small">Total Applicants</div>
              <div id="rec-sum-total" class="fs-3 fw-bold">0</div>
            </div>
          </div>
          <div class="col-6 col-md-4 col-lg-2">
            <div class="border rounded-3 p-3">
              <div class="text-muted small">Pending</div>
              <div id="rec-sum-pending" class="fs-3 fw-bold">0</div>
            </div>
          </div>
          <div class="col-6 col-md-4 col-lg-2">
            <div class="border rounded-3 p-3">
              <div class="text-muted small">Shortlisted</div>
              <div id="rec-sum-shortlisted" class="fs-3 fw-bold">0</div>
            </div>
          </div>
          <div class="col-6 col-md-4 col-lg-2">
            <div class="border rounded-3 p-3">
              <div class="text-muted small">Interviewed</div>
              <div id="rec-sum-interviewed" class="fs-3 fw-bold">0</div>
            </div>
          </div>
          <div class="col-6 col-md-4 col-lg-2">
            <div class="border rounded-3 p-3">
              <div class="text-muted small">Hired</div>
              <div id="rec-sum-hired" class="fs-3 fw-bold">0</div>
            </div>
          </div>
          <div class="col-6 col-md-4 col-lg-2">
            <div class="border rounded-3 p-3">
              <div class="text-muted small">Rejected</div>
              <div id="rec-sum-rejected" class="fs-3 fw-bold">0</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card mb-3"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Stage</th><th>Applicants</th><th>Avg Time (days)</th></tr></thead>
        <tbody id="rec-summary-table"><tr><td colspan="3" class="text-center py-4 text-muted">Loading summary…</td></tr></tbody>
      </table>
    </div></div></div>

    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Applicant</th><th>Position</th><th>Status</th><th>Applied</th></tr></thead>
        <tbody id="rec-recent-applicants"><tr><td colspan="4" class="text-center py-4 text-muted">Loading recent applicants…</td></tr></tbody>
      </table>
    </div></div></div>
  </div>

  <!-- TAB 5: HIRED -->
  <div class="tab-pane fade" id="tab-hired">
    <div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
      <input type="text" id="hired-search" class="form-control form-control-sm" style="width:220px" placeholder="Search applicant…" oninput="renderStage('Hired')">
      <span class="text-muted small ms-auto"><i class="bi bi-info-circle me-1"></i>Complete applicant profile for onboarding</span>
    </div></div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Applicant</th><th>Position</th><th>Contact</th><th>Applied Date</th><th>Notes</th><th style="width:170px">Actions</th></tr></thead>
        <tbody id="tbody-Hired"><tr><td colspan="6" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div></div>
  </div>

  <!-- TAB 5: REJECTED -->
  <div class="tab-pane fade" id="tab-rejected">
    <div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
      <input type="text" id="rejected-search" class="form-control form-control-sm" style="width:220px" placeholder="Search applicant…" oninput="renderStage('Rejected')">
      <span class="text-muted small ms-auto"><i class="bi bi-info-circle me-1"></i>Restore to Pending for reconsideration</span>
    </div></div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Applicant</th><th>Position</th><th>Contact</th><th>Applied Date</th><th>Reason / Notes</th><th style="width:130px">Actions</th></tr></thead>
        <tbody id="tbody-Rejected"><tr><td colspan="6" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div></div>
  </div>


  <!-- TAB 7: BULK SMS -->
  <div class="tab-pane fade" id="tab-sms">
    <div id="sms-gateway-warning" class="alert alert-warning d-none mb-3">
      <i class="bi bi-exclamation-triangle me-2"></i>SMS gateway not configured.
      <a href="<?= htmlspecialchars(appPath('/pages/settings.php')) ?>">Go to Settings → SMS Gateway</a>.
    </div>
    <div class="alert alert-info mb-3">
      <i class="bi bi-info-circle me-2"></i>
      <strong>Automatic SMS</strong> fires when an applicant's status changes (shortlisted, interviewed, hired, or rejected).
      Use this panel for <strong>custom announcements</strong>.
    </div>
    <div class="row g-3">
      <div class="col-lg-5">
        <div class="card">
          <div class="card-header"><i class="bi bi-megaphone me-2"></i>Send Bulk SMS</div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-label">Recipient Type</label>
              <select id="sms-recip-type" class="form-select" onchange="toggleRecipient()">
                <option value="all_pending">All Pending Applicants</option>
                <option value="all_shortlisted">All Shortlisted</option>
                <option value="custom">Custom Number</option>
              </select>
            </div>
            <div id="sms-custom-wrap" class="mb-3" style="display:none">
              <label class="form-label">Phone Number</label>
              <input type="text" id="sms-custom-phone" class="form-control" placeholder="+63 9XX XXX XXXX">
            </div>
            <div class="mb-3">
              <label class="form-label">Template</label>
              <select id="sms-template" class="form-select" onchange="applyTemplate()">
                <option value="">— Select Template —</option>
                <option value="shortlist">Shortlisted Notification</option>
                <option value="interview">Interview Schedule</option>
                <option value="offer">Job Offer</option>
                <option value="reject">Application Update (Rejection)</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Message <span class="text-muted small" id="char-count">(0/160)</span></label>
              <textarea id="sms-message" class="form-control" rows="5" oninput="updateCount()"></textarea>
            </div>
            <button class="btn btn-primary w-100" onclick="sendSMS()"><i class="bi bi-send me-2"></i>Send SMS</button>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history me-2"></i>Recent SMS Log</span>
            <button class="btn btn-sm btn-outline-secondary" onclick="loadSMSLog()"><i class="bi bi-arrow-clockwise"></i></button>
          </div>
          <div class="card-body p-0">
            <table class="table table-hover mb-0">
              <thead><tr><th>Recipient</th><th>Message</th><th>Sent At</th><th>Status</th></tr></thead>
              <tbody id="sms-log-tbody"><tr><td colspan="4" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 8: SMS HISTORY -->
  <div class="tab-pane fade" id="tab-sms-history">
    <div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
      <input type="text" id="history-search" class="form-control form-control-sm" style="width:220px" placeholder="Search recipient or message…" oninput="renderHistory()">
      <select id="history-status-filter" class="form-select form-select-sm" style="width:160px" onchange="renderHistory()">
        <option value="">All Status</option>
        <option value="Sent">Sent</option><option value="Failed">Failed</option><option value="Logged">Logged</option>
      </select>
      <button class="btn btn-sm btn-outline-secondary ms-auto" onclick="loadFullHistory()"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</button>
    </div></div>
    <div class="card"><div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead><tr><th style="width:160px">Recipient</th><th style="width:110px">Phone</th><th>Message</th><th style="width:160px">Sent At</th><th style="width:110px">Status</th></tr></thead>
        <tbody id="history-tbody"><tr><td colspan="5" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
      </table>
    </div></div>
  </div>

</div><!-- /tab-content -->

<!-- ═══════════ REJECT WITH REASON MODAL ═══════════ -->
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-danger text-white py-2">
      <h5 class="modal-title"><i class="bi bi-x-circle me-2"></i>Reject Applicant</h5>
      <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <p class="mb-2">Rejecting: <strong id="reject-name"></strong></p>
      <p class="text-muted small mb-3"><i class="bi bi-chat-dots me-1"></i>An SMS notification will be sent to the applicant if they have a phone number on file.</p>
      <label class="form-label">Reason / Notes <span class="text-muted">(optional)</span></label>
      <textarea id="reject-notes" class="form-control" rows="3" placeholder="e.g. Does not meet minimum qualifications…"></textarea>
      <input type="hidden" id="reject-applicant-id">
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-danger btn-sm" onclick="confirmReject()"><i class="bi bi-x-circle me-1"></i>Confirm Reject</button>
    </div>
  </div></div>
</div>

<!-- ═══════════ ADD / EDIT APPLICANT MODAL ═══════════ -->
<div class="modal fade" id="recModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="recModalTitle">Add Applicant</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="rec-id">
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">First Name*</label><input type="text" id="rec-fname" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Last Name*</label><input type="text" id="rec-lname" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Position Applied*</label>
          <input type="text" id="rec-position" class="form-control" list="position-suggestions" autocomplete="off" placeholder="e.g. Security Guard">
          <datalist id="position-suggestions">
            <option value="Security Guard"><option value="Senior Security Guard"><option value="Team Leader">
            <option value="Post Commander"><option value="Roving Guard"><option value="Firewatch Guard">
            <option value="K9 Handler"><option value="CCTV Operator"><option value="Receptionist Guard"><option value="Escort Guard">
          </datalist>
        </div>
        <div class="col-md-4"><label class="form-label">Email</label><input type="email" id="rec-email" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Phone</label><input type="text" id="rec-phone" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Applied Date</label><input type="date" id="rec-date" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Status</label>
          <select id="rec-status" class="form-select">
            <option>Pending</option><option>Shortlisted</option><option>Interviewed</option><option>Hired</option><option>Rejected</option>
          </select>
        </div>
        <div class="col-12"><label class="form-label">Notes</label><textarea id="rec-notes" class="form-control" rows="2"></textarea></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveApplicant()">Save</button>
    </div>
  </div></div>
</div>

<!-- ═══════════ PROFILING MODAL ═══════════ -->
<div class="modal fade" id="profilingModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">

    <!-- Profile Header -->
    <div class="eprof-header">
      <div class="eprof-avatar" id="profModalAvatar">?</div>
      <div class="eprof-header-info">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h5 class="eprof-fullname mb-0" id="profModalName">Applicant Profile</h5>
          <span id="profModalBadge"></span>
        </div>
        <div class="eprof-meta">
          <span id="profModalPos"></span>
          <span id="profModalPhone"></span>
        </div>
      </div>
      <button class="btn-close ms-auto" data-bs-dismiss="modal"></button>
    </div>

    <!-- Sub-tabs -->
    <div class="eprof-tabs-bar">
      <ul class="nav nav-tabs eprof-subtabs" id="prof-subtabs">
        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#ptab-personal"   onclick="document.getElementById('prof-save-btn').style.display=''"><i class="bi bi-person-vcard me-1"></i>Personal Info</a></li>
        <li class="nav-item"><a class="nav-link"        data-bs-toggle="tab" href="#ptab-employment" onclick="document.getElementById('prof-save-btn').style.display='none'"><i class="bi bi-briefcase me-1"></i>Employment History</a></li>
        <li class="nav-item"><a class="nav-link"        data-bs-toggle="tab" href="#ptab-pipeline"   onclick="document.getElementById('prof-save-btn').style.display='none'"><i class="bi bi-list-task me-1"></i>Pipeline</a></li>
      </ul>
    </div>

    <div class="modal-body eprof-body">
      <div class="tab-content">
        <div class="tab-pane fade show active" id="ptab-personal">
          <div class="row g-3">
            <div class="col-12"><p class="section-divider">Identity</p></div>
            <div class="col-md-3"><label class="form-label">Middle Name</label><input type="text" id="pi-middle-name" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label">Suffix</label><input type="text" id="pi-suffix" class="form-control form-control-sm" placeholder="Jr., Sr."></div>
            <div class="col-md-2"><label class="form-label">Gender</label>
              <select id="pi-gender" class="form-select form-select-sm"><option value="">—</option><option>Male</option><option>Female</option><option>Other</option></select>
            </div>
            <div class="col-md-3"><label class="form-label">Civil Status</label>
              <select id="pi-civil-status" class="form-select form-select-sm"><option value="">—</option><option>Single</option><option>Married</option><option>Widowed</option><option>Separated</option><option>Divorced</option></select>
            </div>
            <div class="col-md-2"><label class="form-label">Blood Type</label>
              <select id="pi-blood-type" class="form-select form-select-sm"><option value="">—</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option></select>
            </div>
            <div class="col-md-3"><label class="form-label">Date of Birth</label><input type="date" id="pi-dob" class="form-control form-control-sm"></div>
            <div class="col-md-4"><label class="form-label">Place of Birth</label><input type="text" id="pi-place-of-birth" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label">Nationality</label><input type="text" id="pi-nationality" class="form-control form-control-sm" value="Filipino"></div>
            <div class="col-md-3"><label class="form-label">Religion</label><input type="text" id="pi-religion" class="form-control form-control-sm"></div>
            <div class="col-12"><p class="section-divider">Physical</p></div>
            <div class="col-md-2"><label class="form-label">Height (cm)</label><input type="number" id="pi-height" class="form-control form-control-sm" step="0.01"></div>
            <div class="col-md-2"><label class="form-label">Weight (kg)</label><input type="number" id="pi-weight" class="form-control form-control-sm" step="0.01"></div>
            <div class="col-12"><p class="section-divider">Address & Contact</p></div>
            <div class="col-md-5"><label class="form-label">Present Address</label><input type="text" id="pi-present-address" class="form-control form-control-sm"></div>
            <div class="col-md-5"><label class="form-label">Permanent Address</label><input type="text" id="pi-permanent-address" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label">Alt. Phone</label><input type="text" id="pi-alt-phone" class="form-control form-control-sm"></div>
            <div class="col-12"><p class="section-divider">Government IDs</p></div>
            <div class="col-md-3"><label class="form-label">SSS No.</label><input type="text" id="pi-sss" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">TIN No.</label><input type="text" id="pi-tin" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">Pag-IBIG No.</label><input type="text" id="pi-pagibig" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">PhilHealth No.</label><input type="text" id="pi-philhealth" class="form-control form-control-sm"></div>
            <div class="col-12"><p class="section-divider">Emergency Contact</p></div>
            <div class="col-md-4"><label class="form-label">Name</label><input type="text" id="pi-emer-name" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">Relationship</label><input type="text" id="pi-emer-relation" class="form-control form-control-sm" placeholder="e.g. Spouse, Parent"></div>
            <div class="col-md-3"><label class="form-label">Phone</label><input type="text" id="pi-emer-phone" class="form-control form-control-sm"></div>
            <div class="col-12"><p class="section-divider">Education</p></div>
            <div class="col-md-4"><label class="form-label">Highest Education</label>
              <select id="pi-highest-ed" class="form-select form-select-sm">
                <option value="">—</option><option>Elementary Graduate</option><option>High School Graduate</option>
                <option>Vocational Graduate</option><option>College Undergraduate</option><option>College Graduate</option><option>Post Graduate</option>
              </select>
            </div>
            <div class="col-md-4"><label class="form-label">School / University</label><input type="text" id="pi-school" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label">Course / Strand</label><input type="text" id="pi-course" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label">Year Graduated</label><input type="number" id="pi-year-grad" class="form-control form-control-sm" min="1970" max="2099" placeholder="YYYY"></div>
            <div class="col-12"><p class="section-divider">License & Certifications</p></div>
            <div class="col-md-3"><label class="form-label">Security License No.</label><input type="text" id="pi-license-no" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label">License Expiry</label><input type="date" id="pi-license-expiry" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label">Other Certifications</label><input type="text" id="pi-other-certs" class="form-control form-control-sm" placeholder="SOSIA, First Aid, etc."></div>
          </div>
        </div>
        <div class="tab-pane fade" id="ptab-employment">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-semibold">Employment History</span>
            <button class="btn btn-sm btn-primary" onclick="openAddEmployment()"><i class="bi bi-plus-lg me-1"></i>Add Record</button>
          </div>
          <div id="emp-list"><p class="text-muted text-center py-4">No employment records yet.</p></div>
        </div>
        <div class="tab-pane fade" id="ptab-pipeline">
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead>
                <tr><th>Stage</th><th>Started</th><th>Ended</th><th>Duration</th><th>Notes</th></tr>
              </thead>
              <tbody id="pipeline-history-body"><tr><td colspan="5" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div><!-- /modal-body -->
    <div class="modal-footer py-2">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      <button class="btn btn-primary btn-sm" id="prof-save-btn" onclick="savePersonalInfo()"><i class="bi bi-floppy me-1"></i>Save Personal Info</button>
    </div>
  </div></div>
</div>

<!-- ═══════════ EMPLOYMENT RECORD MODAL ═══════════ -->
<div class="modal fade" id="employmentModal" tabindex="-1" style="z-index:1060">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="empModalTitle">Add Employment</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="emp-id">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Company Name*</label><input type="text" id="emp-company" class="form-control" placeholder="e.g. XYZ Security Agency"></div>
        <div class="col-md-6"><label class="form-label">Position Held</label><input type="text" id="emp-position" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Date From</label><input type="date" id="emp-date-from" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Date To</label><input type="date" id="emp-date-to" class="form-control"></div>
        <div class="col-md-3 d-flex align-items-end pb-2">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="emp-is-current" onchange="toggleCurrentJob()">
            <label class="form-check-label" for="emp-is-current">Currently working here</label>
          </div>
        </div>
        <div class="col-md-3"><label class="form-label">Monthly Salary (₱)</label><input type="number" id="emp-salary" class="form-control" step="0.01"></div>
        <div class="col-md-6"><label class="form-label">Reason for Leaving</label><input type="text" id="emp-reason" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Supervisor Name</label><input type="text" id="emp-sup-name" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Supervisor Phone</label><input type="text" id="emp-sup-phone" class="form-control"></div>
        <div class="col-12"><label class="form-label">Duties & Responsibilities</label><textarea id="emp-duties" class="form-control" rows="3"></textarea></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveEmployment()">Save</button>
    </div>
  </div></div>
</div>

<!-- ═══════════ INTERVIEW MODAL ═══════════ -->
<div class="modal fade" id="interviewModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="intModalTitle">Schedule Interview</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="int-id">
      <div class="mb-3"><label class="form-label">Applicant</label><select id="int-applicant" class="form-select"><option value="">&#8212; Select Applicant &#8212;</option></select></div>
      <div class="row g-2 mb-3">
        <div class="col-6"><label class="form-label">Interview Date</label><input type="date" id="int-date" class="form-control"></div>
        <div class="col-6"><label class="form-label">Time</label><input type="time" id="int-time" class="form-control"></div>
      </div>
      <div class="mb-3"><label class="form-label">Location / Mode</label><input type="text" id="int-location" class="form-control" placeholder="e.g. Head Office / Online via Zoom"></div>
      <div class="mb-3"><label class="form-label">Interviewer</label><input type="text" id="int-interviewer" class="form-control"></div>
      <div class="mb-3"><label class="form-label">Status</label>
        <select id="int-status" class="form-select">
          <option value="Scheduled">Scheduled</option><option value="Completed">Completed</option>
          <option value="Cancelled">Cancelled</option><option value="No Show">No Show</option>
        </select>
      </div>
      <div class="mb-3"><label class="form-label">Notes</label><textarea id="int-notes" class="form-control" rows="2"></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveInterview()">Save</button>
    </div>
  </div></div>
</div>

<style>
.section-divider { font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:2px; color:var(--gold); border-bottom:1px solid var(--navy-border); padding-bottom:6px; margin-bottom:0; }

/* Profile Modal Header (shared with employees.php via same class names) */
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
.eprof-meta span + span:not(:empty) { padding-left: 10px; border-left: 1px solid var(--navy-border); }
.eprof-tabs-bar {
  padding: 0 24px; background: var(--navy-mid);
  border-bottom: 1px solid var(--navy-border);
}
.eprof-tabs-bar .nav-tabs { border-bottom: none !important; margin-bottom: 0 !important; }
.eprof-body { padding: 20px 24px !important; }
</style>

<script>
// ── CONSTANTS ────────────────────────────────────────────────
const statusColors = { Pending:'warning', Shortlisted:'info', Interviewed:'primary', Hired:'success', Rejected:'danger' };
const smsTemplates = {
  shortlist: 'Congratulations! Your application has been shortlisted. We will contact you shortly for the next steps.',
  interview: 'You are invited for an interview. Please confirm your availability by replying to this message.',
  offer:     'We are pleased to offer you the position. Please visit our office to complete the hiring process.',
  reject:    'Thank you for your interest. After careful review, we have decided to move forward with other candidates.',
};

const recActionBtns = {
  pending:     ``,
  all:         `<button class="btn btn-primary btn-sm" onclick="openAddApplicant()"><i class="bi bi-plus-lg me-1"></i>Add Applicant</button>`,
  shortlisted: ``,
  interviewed: ``,
  summary:     ``,
  hired:       ``,
  rejected:    ``,
  interviews:  ``,
  sms:         ``,
  history:     ``,
};
function setRecActions(tab) {
  document.getElementById('rec-tab-actions').innerHTML = recActionBtns[tab] || '';
}

function initActiveRecruitmentTab() {
  const activeTab = document.querySelector('#rec-main-tabs .nav-link.active');
  const activeHref = activeTab?.getAttribute('href');

  if (activeHref === '#tab-shortlisted') {
    setRecActions('shortlisted');
    renderStage('Shortlisted');
    return;
  }
  if (activeHref === '#tab-all-applicants') {
    setRecActions('all');
    renderApplicantsTab();
    return;
  }
  if (activeHref === '#tab-pending') {
    setRecActions('pending');
    renderStage('Pending');
    return;
  }
  if (activeHref === '#tab-interviewed') {
    setRecActions('interviewed');
    loadInterviewedTab();
    return;
  }
  if (activeHref === '#tab-hired') {
    setRecActions('hired');
    renderStage('Hired');
    return;
  }
  if (activeHref === '#tab-rejected') {
    setRecActions('rejected');
    renderStage('Rejected');
    return;
  }
  if (activeHref === '#tab-summary') {
    setRecActions('summary');
    loadRecruitmentSummary();
    return;
  }
  if (activeHref === '#tab-sms') {
    setRecActions('sms');
    loadSMSLog();
    return;
  }
  if (activeHref === '#tab-sms-history') {
    setRecActions('history');
    loadFullHistory();
    return;
  }

  setRecActions('all');
  renderApplicantsTab();
}

function getRequestedRecruitmentTab() {
  const params = new URLSearchParams(window.location.search);
  const tab = params.get('tab');
  if (!tab) return null;
  const anchor = document.querySelector(`[href="#${tab}"]`);
  return anchor ? tab : null;
}

function showRecruitmentTab(tabId) {
  const anchor = document.querySelector(`[href="#${tabId}"]`);
  if (!anchor) return false;
  bootstrap.Tab.getOrCreateInstance(anchor).show();
  return true;
}

let _allRows         = [];
let _historyRows     = [];
let _profApplicantId = null;

// ── INIT ─────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', async () => {
  // Single fetch — reused for _allRows cache AND interview applicant dropdown
  const appsData = await api('/api/recruitment.php?action=list');
  _allRows = appsData?.rows || [];
  updateBadges();

  if (appsData?.success) {
    const sel  = document.getElementById('int-applicant');
    const dl   = document.getElementById('position-suggestions');
    const seen = new Set([...dl.options].map(o => o.value));
    _allRows.forEach(a => {
      const o = document.createElement('option');
      o.value = a.id;
      o.textContent = `${a.first_name} ${a.last_name}${a.position_applied ? ' — ' + a.position_applied : ''}`;
      sel.appendChild(o);
      if (a.position_applied && !seen.has(a.position_applied)) {
        seen.add(a.position_applied);
        const opt = document.createElement('option'); opt.value = a.position_applied; dl.appendChild(opt);
      }
    });
  }

  // Tab event listeners
  document.querySelector('[href="#tab-sms"]')?.addEventListener('shown.bs.tab',              loadSMSLog);
  document.querySelector('[href="#tab-sms-history"]')?.addEventListener('shown.bs.tab',      loadFullHistory);
  document.querySelector('[href="#tab-all-applicants"]')?.addEventListener('shown.bs.tab', () => renderApplicantsTab());
  document.querySelector('[href="#tab-pending"]')?.addEventListener('shown.bs.tab',        () => renderStage('Pending'));
  document.querySelector('[href="#tab-summary"]')?.addEventListener('shown.bs.tab',       loadRecruitmentSummary);
  document.querySelector('[href="#tab-shortlisted"]')?.addEventListener('shown.bs.tab',      () => renderStage('Shortlisted'));
  document.querySelector('[href="#tab-interviewed"]')?.addEventListener('shown.bs.tab',      loadInterviewedTab);
  document.querySelector('[href="#tab-hired"]')?.addEventListener('shown.bs.tab',            () => renderStage('Hired'));
  document.querySelector('[href="#tab-rejected"]')?.addEventListener('shown.bs.tab',         () => renderStage('Rejected'));

  const requestedTab = getRequestedRecruitmentTab();
  if (requestedTab) {
    showRecruitmentTab(requestedTab);
  }
  initActiveRecruitmentTab();
});

// ── DATA LAYER ────────────────────────────────────────────────
async function loadAllApplicants() {
  const d = await api('/api/recruitment.php?action=list');
  _allRows = d?.rows || [];
  updateBadges();
}

function updateBadges() {
  ['Pending','Shortlisted','Interviewed','Hired','Rejected'].forEach(s => {
    const el = document.getElementById('badge-' + s);
    if (el) el.textContent = _allRows.filter(r => r.status === s).length;
  });
}

function refreshAllVisibleTabs() {
  renderStage('Pending');
  renderStage('Shortlisted');
  renderStage('Hired');
  renderStage('Rejected');
  renderApplicantsTab();
  const intPane = document.getElementById('tab-interviewed');
  if (intPane?.classList.contains('show') && intPane?.classList.contains('active')) loadInterviewedTab();
}

// ── STAGE TABLE RENDERERS ─────────────────────────────────────
function renderStage(stage) {
  const searchId = stage.toLowerCase() + '-search';
  const search   = (document.getElementById(searchId)?.value || '').toLowerCase();
  let rows       = _allRows.filter(r => r.status === stage);
  if (search)    rows = rows.filter(r => `${r.first_name} ${r.last_name} ${r.position_applied||''}`.toLowerCase().includes(search));

  const tbody = document.getElementById('tbody-' + stage);
  if (!tbody) return;

  const colMap = { Pending:6, Shortlisted:6, Hired:6, Rejected:6 };
  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="${colMap[stage]||6}" class="text-center py-4 text-muted">No applicants in this stage.</td></tr>`;
    return;
  }

  const fnMap = { Pending: rowPending, Shortlisted: rowShortlisted, Hired: rowHired, Rejected: rowRejected };
  tbody.innerHTML = rows.map(fnMap[stage]).join('');
}

function rowPending(r) {
  const n = escHtml(r.first_name + ' ' + r.last_name);
  const p = escHtml(r.position_applied || '');
  const s = escHtml(r.status || '');
  return `<tr>
    <td><strong>${n}</strong>${r.email ? `<div class="text-muted" style="font-size:.78rem">${escHtml(r.email)}</div>` : ''}</td>
    <td>${escHtml(r.position_applied||'—')}</td>
    <td>${escHtml(r.phone||'—')}</td>
    <td>${fmtDate(r.applied_date)}</td>
    <td><span class="text-muted small">${escHtml(r.notes||'—')}</span></td>
    <td><div class="d-flex gap-1 flex-wrap">
      <button class="btn btn-sm btn-outline-info"      title="Profile"   onclick="openProfiling(${r.id},'${n}','${p}','${s}')"><i class="bi bi-person-lines-fill"></i></button>
      <button class="btn btn-sm btn-outline-success"   title="Shortlist" onclick="quickStage(${r.id},'Shortlisted')"><i class="bi bi-check-lg me-1"></i>Shortlist</button>
      <button class="btn btn-sm btn-outline-danger"    title="Reject"    onclick="openReject(${r.id},'${n}')"><i class="bi bi-x-lg"></i></button>
      <button class="btn btn-sm btn-outline-secondary" title="Edit"      onclick="editApplicant(${r.id})"><i class="bi bi-pencil"></i></button>
    </div></td>
  </tr>`;
}

function rowShortlisted(r) {
  const n = escHtml(r.first_name + ' ' + r.last_name);
  const p = escHtml(r.position_applied || '');
  const s = escHtml(r.status || '');
  return `<tr>
    <td><strong>${n}</strong>${r.email ? `<div class="text-muted" style="font-size:.78rem">${escHtml(r.email)}</div>` : ''}</td>
    <td>${escHtml(r.position_applied||'—')}</td>
    <td>${escHtml(r.phone||'—')}</td>
    <td>${fmtDate(r.applied_date)}</td>
    <td><span class="text-muted small">${escHtml(r.notes||'—')}</span></td>
    <td><div class="d-flex gap-1 flex-wrap">
      <button class="btn btn-sm btn-outline-info"      title="Profile"   onclick="openProfiling(${r.id},'${n}','${p}','${s}')"><i class="bi bi-person-lines-fill"></i></button>
      <button class="btn btn-sm btn-primary"           title="Schedule Interview" onclick="openScheduleInterview(${r.id},'${n}')"><i class="bi bi-calendar-plus me-1"></i>Schedule</button>
      <button class="btn btn-sm btn-outline-danger"    title="Reject"    onclick="openReject(${r.id},'${n}')"><i class="bi bi-x-lg"></i></button>
      <button class="btn btn-sm btn-outline-secondary" title="Edit"      onclick="editApplicant(${r.id})"><i class="bi bi-pencil"></i></button>
    </div></td>
  </tr>`;
}

function rowHired(r) {
  const n = escHtml(r.first_name + ' ' + r.last_name);
  const p = escHtml(r.position_applied || '');
  const s = escHtml(r.status || '');
  return `<tr>
    <td><strong>${n}</strong>${r.email ? `<div class="text-muted" style="font-size:.78rem">${escHtml(r.email)}</div>` : ''}</td>
    <td>${escHtml(r.position_applied||'—')}</td>
    <td>${escHtml(r.phone||'—')}</td>
    <td>${fmtDate(r.applied_date)}</td>
    <td><span class="text-muted small">${escHtml(r.notes||'—')}</span></td>
    <td><div class="d-flex gap-1 flex-wrap">
      <button class="btn btn-sm btn-outline-info"      title="Onboard / Profile" onclick="openProfiling(${r.id},'${n}','${p}','${s}')"><i class="bi bi-person-vcard me-1"></i>Profile</button>
      <button class="btn btn-sm btn-outline-secondary" title="Edit"              onclick="editApplicant(${r.id})"><i class="bi bi-pencil"></i></button>
    </div></td>
  </tr>`;
}

function rowRejected(r) {
  const n = escHtml(r.first_name + ' ' + r.last_name);
  return `<tr>
    <td><strong>${n}</strong>${r.email ? `<div class="text-muted" style="font-size:.78rem">${escHtml(r.email)}</div>` : ''}</td>
    <td>${escHtml(r.position_applied||'—')}</td>
    <td>${escHtml(r.phone||'—')}</td>
    <td>${fmtDate(r.applied_date)}</td>
    <td><span class="text-muted small">${escHtml(r.notes||'—')}</span></td>
    <td>
      <button class="btn btn-sm btn-outline-warning" onclick="quickStage(${r.id},'Pending')"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore</button>
    </td>
  </tr>`;
}

function renderApplicantsTab() {
  const search = (document.getElementById('all-applicants-search')?.value || '').toLowerCase();
  let rows     = _allRows.filter(r => !['Hired','Rejected'].includes(r.status));
  if (search) rows = rows.filter(r => `${r.first_name} ${r.last_name} ${r.position_applied||''} ${r.email||''}`.toLowerCase().includes(search));

  const tbody = document.getElementById('tbody-AllApplicants');
  if (!tbody) return;
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No active applicants in the pipeline.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.map(r => {
    const name = escHtml(r.first_name + ' ' + r.last_name);
    const position = escHtml(r.position_applied || '—');
    const status   = escHtml(r.status || 'Pending');
    const contact  = escHtml(r.phone || r.email || '—');
    return `<tr>
      <td><strong>${name}</strong>${r.email ? `<div class="text-muted" style="font-size:.78rem">${escHtml(r.email)}</div>` : ''}</td>
      <td>${position}</td>
      <td>${contact}</td>
      <td><span class="badge bg-${statusColors[r.status]||'secondary'} text-white">${status}</span></td>
      <td>${fmtDate(r.applied_date)}</td>
      <td><div class="d-flex gap-1 flex-wrap">
        <button class="btn btn-sm btn-outline-info" onclick="openProfiling(${r.id},'${name}','${position}','${status}', true)"><i class="bi bi-eye me-1"></i>View</button>
        <button class="btn btn-sm btn-outline-secondary" onclick="editApplicant(${r.id})"><i class="bi bi-pencil"></i></button>
      </div></td>
    </tr>`;
  }).join('');
}

// ── INTERVIEWED TAB (merged with interview schedule data) ──────
async function loadInterviewedTab() {
  // Use cached _allRows (already fresh from loadAllApplicants called by callers)
  const search   = (document.getElementById('interviewed-search')?.value || '').toLowerCase();
  let rows       = _allRows.filter(r => r.status === 'Interviewed');
  if (search)    rows = rows.filter(r => `${r.first_name} ${r.last_name} ${r.position_applied||''}`.toLowerCase().includes(search));

  const tbody = document.getElementById('tbody-Interviewed');
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No applicants in interview stage.</td></tr>'; return;
  }

  // Fetch all interview schedules and build a lookup by applicant_id
  const intData = await api('/api/recruitment.php?action=list_interviews&from=2000-01-01&to=2099-12-31');
  const intMap  = {};
  if (intData?.success) {
    intData.rows.forEach(i => {
      if (!intMap[i.applicant_id] || i.interview_date > intMap[i.applicant_id].interview_date) {
        intMap[i.applicant_id] = i;
      }
    });
  }

  const intColors = { Scheduled:'primary', Completed:'success', Cancelled:'secondary', 'No Show':'danger' };

  tbody.innerHTML = rows.map(r => {
    const n  = escHtml(r.first_name + ' ' + r.last_name);
    const p  = escHtml(r.position_applied || '');
    const iv = intMap[r.id];
    return `<tr>
      <td><strong>${n}</strong>${r.email ? `<div class="text-muted" style="font-size:.78rem">${escHtml(r.email)}</div>` : ''}</td>
      <td>${escHtml(r.position_applied||'—')}</td>
      <td>${iv ? iv.interview_date : '<span class="text-muted">—</span>'}</td>
      <td>${iv ? (iv.interview_time||'—') : '—'}</td>
      <td>${iv ? escHtml(iv.location||'—') : '—'}</td>
      <td>${iv ? escHtml(iv.interviewer||'—') : '—'}</td>
      <td>${iv ? `<span class="badge bg-${intColors[iv.status]||'secondary'}">${escHtml(iv.status)}</span>` : '<span class="text-muted small">No schedule</span>'}</td>
      <td><div class="d-flex gap-1 flex-wrap">
        <button class="btn btn-sm btn-outline-success"   title="Mark as Hired"        onclick="quickStage(${r.id},'Hired')"><i class="bi bi-check-circle me-1"></i>Hire</button>
        <button class="btn btn-sm btn-outline-danger"    title="Reject"               onclick="openReject(${r.id},'${n}')"><i class="bi bi-x-lg me-1"></i>Reject</button>
        <button class="btn btn-sm btn-outline-primary"   title="Update Schedule"      onclick="openScheduleInterview(${r.id},'${n}')"><i class="bi bi-calendar-plus"></i></button>
        <button class="btn btn-sm btn-outline-secondary" title="Edit"                 onclick="editApplicant(${r.id})"><i class="bi bi-pencil"></i></button>
      </div></td>
    </tr>`;
  }).join('');
}

// ── QUICK STAGE CHANGE (with auto-SMS via API) ────────────────
async function quickStage(applicantId, newStatus) {
  const d = await api('/api/recruitment.php', { action: 'get', id: applicantId });
  if (!d?.success) { showToast('Failed to load applicant', 'error'); return; }
  const row = d.row;
  if (row.status === newStatus) return;

  const r = await apiPost('/api/recruitment.php?action=update', { ...row, status: newStatus });
  if (r?.success) {
    const name    = row.first_name + ' ' + row.last_name;
    const smsHint = row.phone ? ' <i class="bi bi-chat-dots text-success" title="SMS notification sent"></i>' : '';
    showToast(`${escHtml(name)} moved to <strong>${newStatus}</strong>${smsHint}`);
    await loadAllApplicants();
    refreshAllVisibleTabs();
  } else {
    showToast(r?.message || 'Error', 'error');
  }
}

// ── REJECT MODAL ──────────────────────────────────────────────
function openReject(id, name) {
  document.getElementById('reject-applicant-id').value = id;
  document.getElementById('reject-name').textContent   = name;
  document.getElementById('reject-notes').value        = '';
  openModal('rejectModal');
}

async function confirmReject() {
  const id    = document.getElementById('reject-applicant-id').value;
  const notes = document.getElementById('reject-notes').value.trim();

  const d = await api('/api/recruitment.php', { action: 'get', id });
  if (!d?.success) { showToast('Failed to load applicant', 'error'); return; }
  const row = d.row;

  const r = await apiPost('/api/recruitment.php?action=update', { ...row, status: 'Rejected', notes: notes || row.notes });
  if (r?.success) {
    const smsNote = row.phone ? ' SMS notification sent.' : '';
    showToast('Applicant rejected.' + smsNote);
    closeModal('rejectModal');
    await loadAllApplicants();
    refreshAllVisibleTabs();
  } else {
    showToast(r?.message || 'Error', 'error');
  }
}

// ── ADD / EDIT APPLICANT ──────────────────────────────────────
function openAddApplicant() {
  ['rec-id','rec-fname','rec-lname','rec-position','rec-email','rec-phone','rec-notes'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('rec-date').value   = new Date().toISOString().split('T')[0];
  document.getElementById('rec-status').value = 'Pending';
  document.getElementById('recModalTitle').textContent = 'Add Applicant';
  openModal('recModal');
}

async function editApplicant(id) {
  const d = await api('/api/recruitment.php', { action: 'get', id });
  if (!d?.success) { showToast('Failed to load applicant','error'); return; }
  const r = d.row;
  document.getElementById('rec-id').value       = r.id;
  document.getElementById('rec-fname').value    = r.first_name;
  document.getElementById('rec-lname').value    = r.last_name;
  document.getElementById('rec-position').value = r.position_applied || '';
  document.getElementById('rec-email').value    = r.email            || '';
  document.getElementById('rec-phone').value    = r.phone            || '';
  document.getElementById('rec-date').value     = r.applied_date     || '';
  document.getElementById('rec-status').value   = r.status           || 'Pending';
  document.getElementById('rec-notes').value    = r.notes            || '';
  document.getElementById('recModalTitle').textContent = 'Edit Applicant';
  openModal('recModal');
}

async function saveApplicant() {
  const id = document.getElementById('rec-id').value;
  const payload = {
    id,
    first_name:       document.getElementById('rec-fname').value.trim(),
    last_name:        document.getElementById('rec-lname').value.trim(),
    position_applied: document.getElementById('rec-position').value.trim(),
    email:            document.getElementById('rec-email').value.trim(),
    phone:            document.getElementById('rec-phone').value.trim(),
    applied_date:     document.getElementById('rec-date').value,
    status:           document.getElementById('rec-status').value,
    notes:            document.getElementById('rec-notes').value.trim(),
  };
  if (!payload.first_name || !payload.last_name) { showToast('First and last name required','error'); return; }
  const r = await apiPost(`/api/recruitment.php?action=${id ? 'update' : 'add'}`, payload);
  if (r?.success) {
    showToast(id ? 'Applicant updated' : 'Applicant added');
    closeModal('recModal');
    await loadAllApplicants();
    refreshAllVisibleTabs();
  } else {
    showToast(r?.message || 'Error', 'error');
  }
}

// ── INTERVIEW SCHEDULING ──────────────────────────────────────
function openScheduleInterviewGlobal() {
  document.getElementById('int-id').value          = '';
  document.getElementById('int-applicant').value   = '';
  const today = new Date().toISOString().slice(0,10);
  document.getElementById('int-date').value        = today;
  document.getElementById('int-date').min          = today;
  document.getElementById('int-time').value        = '';
  document.getElementById('int-location').value    = '';
  document.getElementById('int-interviewer').value = '';
  document.getElementById('int-status').value      = 'Scheduled';
  document.getElementById('int-notes').value       = '';
  document.getElementById('intModalTitle').textContent = 'Schedule Interview';
  openModal('interviewModal');
}

function openScheduleInterview(applicantId, name) {
  openScheduleInterviewGlobal();
  const sel = document.getElementById('int-applicant');
  for (let o of sel.options) {
    if (o.value == applicantId) { o.selected = true; break; }
  }
  document.getElementById('intModalTitle').textContent = 'Schedule Interview — ' + name;
}

async function editInterview(id) {
  const data = await api(`/api/recruitment.php?action=get_interview&id=${id}`);
  if (!data?.success) { showToast('Could not load interview','error'); return; }
  const r = data.row;
  document.getElementById('int-id').value          = r.id;
  document.getElementById('int-applicant').value   = r.applicant_id;
  document.getElementById('int-date').value        = r.interview_date;
  document.getElementById('int-date').min          = '';
  document.getElementById('int-time').value        = r.interview_time || '';
  document.getElementById('int-location').value    = r.location       || '';
  document.getElementById('int-interviewer').value = r.interviewer    || '';
  document.getElementById('int-status').value      = r.status         || 'Scheduled';
  document.getElementById('int-notes').value       = r.notes          || '';
  document.getElementById('intModalTitle').textContent = 'Edit Interview';
  openModal('interviewModal');
}

async function saveInterview() {
  const payload = {
    id:           document.getElementById('int-id').value,
    applicant_id: document.getElementById('int-applicant').value,
    date:         document.getElementById('int-date').value,
    time:         document.getElementById('int-time').value,
    location:     document.getElementById('int-location').value,
    interviewer:  document.getElementById('int-interviewer').value,
    status:       document.getElementById('int-status').value,
    notes:        document.getElementById('int-notes').value,
  };
  if (!payload.applicant_id || !payload.date) { showToast('Applicant and date required','error'); return; }
  const isNew = !payload.id;

  const r = await apiPost(`/api/recruitment.php?action=${payload.id?'update_interview':'add_interview'}`, payload);
  if (r?.success) {
    showToast(payload.id ? 'Interview updated' : 'Interview scheduled');

    // When a NEW interview is scheduled for a Shortlisted applicant,
    // auto-advance them to Interviewed (this also triggers SMS notification)
    if (isNew) {
      const d2 = await api('/api/recruitment.php', { action:'get', id: payload.applicant_id });
      if (d2?.success && d2.row.status === 'Shortlisted') {
        await apiPost('/api/recruitment.php?action=update', { ...d2.row, status: 'Interviewed', skip_sms: true });
        showToast(d2.row.first_name + ' moved to Interview stage <i class="bi bi-chat-dots text-success"></i>');
        await loadAllApplicants();
        refreshAllVisibleTabs();
      }
    }

    closeModal('interviewModal');
    loadInterviews();
    loadInterviewedTab();
  } else {
    showToast(r?.message||'Error','error');
  }
}

async function deleteInterview(id) {
  if (!await confirmDelete('Delete this interview schedule?')) return;
  const r = await apiPost('/api/recruitment.php?action=delete_interview', { id });
  if (r?.success) { showToast('Deleted'); loadInterviews(); }
  else showToast(r?.message||'Error','error');
}

// ── INTERVIEW SCHEDULES TAB ───────────────────────────────────
async function loadInterviews() {
  const from   = document.getElementById('int-filter-from').value;
  const to     = document.getElementById('int-filter-to').value;
  const status = document.getElementById('int-filter-status').value;
  const tbody  = document.getElementById('int-tbody');
  tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Loading…</td></tr>';
  const data = await api(`/api/recruitment.php?action=list_interviews&from=${from}&to=${to}&status=${encodeURIComponent(status)}`);
  if (!data?.success || !data.rows?.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No interviews for this period.</td></tr>'; return;
  }
  const intColors = { Scheduled:'primary', Completed:'success', Cancelled:'secondary', 'No Show':'danger' };
  tbody.innerHTML = data.rows.map(r => `<tr>
    <td>${escHtml(r.applicant_name)}</td><td>${escHtml(r.position)}</td>
    <td>${r.interview_date}</td><td>${r.interview_time||'—'}</td>
    <td>${escHtml(r.location||'—')}</td><td>${escHtml(r.interviewer||'—')}</td>
    <td><span class="badge bg-${intColors[r.status]||'secondary'} text-white">${escHtml(r.status)}</span></td>
    <td>
      <button class="btn btn-sm btn-outline-primary me-1" onclick="editInterview(${r.id})"><i class="bi bi-pencil"></i></button>
      <button class="btn btn-sm btn-outline-danger"  onclick="deleteInterview(${r.id})"><i class="bi bi-trash"></i></button>
    </td>
  </tr>`).join('');
}

async function loadRecruitmentSummary() {
  const container = document.getElementById('rec-summary-table');
  const recentBody = document.getElementById('rec-recent-applicants');
  container.innerHTML = '<tr><td colspan="3" class="text-center py-4 text-muted">Loading summary…</td></tr>';
  recentBody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-muted">Loading recent applicants…</td></tr>';

  const data = await api('/api/recruitment.php?action=summary');
  if (!data?.success) {
    container.innerHTML = '<tr><td colspan="3" class="text-center py-4 text-danger">Unable to load summary.</td></tr>';
    recentBody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-danger">Unable to load applicants.</td></tr>';
    return;
  }

  const s = data.summary;
  document.getElementById('rec-sum-total').textContent      = s.total_applicants;
  document.getElementById('rec-sum-pending').textContent    = s.pending;
  document.getElementById('rec-sum-shortlisted').textContent= s.shortlisted;
  document.getElementById('rec-sum-interviewed').textContent = s.interviewed;
  document.getElementById('rec-sum-hired').textContent      = s.hired;
  document.getElementById('rec-sum-rejected').textContent   = s.rejected;

  const stages = ['Pending','Shortlisted','Interviewed','Hired','Rejected'];
  container.innerHTML = stages.map(stage => {
    const total = s[stage.toLowerCase()] ?? 0;
    const seconds = s.avg_stage_seconds?.[stage] ?? 0;
    const days = seconds ? (seconds / 86400).toFixed(1) : '—';
    return `<tr><td>${escHtml(stage)}</td><td>${total}</td><td>${days}</td></tr>`;
  }).join('');

  if (!s.latest_applicants?.length) {
    recentBody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-muted">No recent applicants.</td></tr>';
    return;
  }
  recentBody.innerHTML = s.latest_applicants.map(a => `<tr>
    <td>${escHtml(a.first_name + ' ' + a.last_name)}</td>
    <td>${escHtml(a.position_applied || '—')}</td>
    <td><span class="badge bg-${statusColors[a.status]||'secondary'} text-white">${escHtml(a.status)}</span></td>
    <td>${fmtDate(a.applied_date)}</td>
  </tr>`).join('');
}

function formatDuration(seconds) {
  if (!seconds || seconds <= 0) return '—';
  const days = Math.floor(seconds / 86400);
  const hours = Math.floor((seconds % 86400) / 3600);
  const mins = Math.floor((seconds % 3600) / 60);
  if (days) return `${days}d ${hours}h`;
  if (hours) return `${hours}h ${mins}m`;
  return `${mins}m`;
}

async function loadPipelineHistory(applicantId) {
  const tbody = document.getElementById('pipeline-history-body');
  tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">Loading…</td></tr>';
  const data = await api(`/api/recruitment.php?action=pipeline_history&applicant_id=${applicantId}`);
  if (!data?.success) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-danger">Unable to load pipeline history.</td></tr>';
    return;
  }
  if (!data.rows.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No pipeline history available.</td></tr>';
    return;
  }
  tbody.innerHTML = data.rows.map(r => `<tr>
    <td>${escHtml(r.to_status)}</td>
    <td>${escHtml(r.started_at)}</td>
    <td>${escHtml(r.ended_at || 'Current')}</td>
    <td>${formatDuration(parseInt(r.duration_seconds, 10))}</td>
    <td>${escHtml(r.notes || '—')}</td>
  </tr>`).join('');
}

// ── PROFILING MODAL ───────────────────────────────────────────
async function openProfiling(id, name, position, status, openPipeline = false) {
  _profApplicantId = id;

  // Immediately show what we already know (optimistic render)
  const initials = (name || '?').split(' ').map(w => w[0]).join('').slice(0,2).toUpperCase();
  document.getElementById('profModalAvatar').textContent = initials;
  document.getElementById('profModalName').textContent   = name     || 'Applicant Profile';
  document.getElementById('profModalPos').textContent    = position || '';
  document.getElementById('profModalPhone').textContent  = '';
  document.getElementById('profModalBadge').innerHTML    = status
    ? `<span class="badge bg-${statusColors[status]||'secondary'}">${escHtml(status)}</span>` : '';
  document.getElementById('prof-save-btn').style.display = '';

  const personalTab = document.querySelector('[href="#ptab-personal"]');
  if (personalTab) bootstrap.Tab.getOrCreateInstance(personalTab).show();
  openModal('profilingModal');
  if (openPipeline) {
    const pipelineTab = document.querySelector('[href="#ptab-pipeline"]');
    if (pipelineTab) bootstrap.Tab.getOrCreateInstance(pipelineTab).show();
  }

  // Fetch fresh applicant record — auto-populates all header fields from DB
  const appData = await api('/api/recruitment.php', { action: 'get', id });
  if (appData?.success && appData.row) {
    const a        = appData.row;
    const fullName = `${a.first_name} ${a.last_name}`;
    const ini      = fullName.split(' ').map(w => w[0]).join('').slice(0,2).toUpperCase();
    document.getElementById('profModalAvatar').textContent = ini;
    document.getElementById('profModalName').textContent   = fullName;
    document.getElementById('profModalPos').textContent    = a.position_applied || '';
    document.getElementById('profModalPhone').textContent  = a.phone            || '';
    document.getElementById('profModalBadge').innerHTML    = a.status
      ? `<span class="badge bg-${statusColors[a.status]||'secondary'}">${escHtml(a.status)}</span>` : '';
  }

  const pi = await api('/api/recruitment.php', { action: 'get_personal_info', applicant_id: id });
  populatePersonalInfoForm(pi?.row || {});
  await loadEmploymentList();
  await loadPipelineHistory(id);
}

function populatePersonalInfoForm(r) {
  const f = (elId, val) => { const el = document.getElementById(elId); if (el) el.value = val || ''; };
  f('pi-middle-name',r.middle_name); f('pi-suffix',r.suffix); f('pi-gender',r.gender);
  f('pi-civil-status',r.civil_status); f('pi-blood-type',r.blood_type); f('pi-dob',r.date_of_birth);
  f('pi-place-of-birth',r.place_of_birth); f('pi-nationality',r.nationality||'Filipino');
  f('pi-religion',r.religion); f('pi-height',r.height_cm); f('pi-weight',r.weight_kg);
  f('pi-present-address',r.present_address); f('pi-permanent-address',r.permanent_address);
  f('pi-alt-phone',r.alternative_phone); f('pi-sss',r.sss_number); f('pi-tin',r.tin_number);
  f('pi-pagibig',r.pagibig_number); f('pi-philhealth',r.philhealth_number);
  f('pi-emer-name',r.emergency_name); f('pi-emer-relation',r.emergency_relation);
  f('pi-emer-phone',r.emergency_phone); f('pi-highest-ed',r.highest_education);
  f('pi-school',r.school_name); f('pi-course',r.course); f('pi-year-grad',r.year_graduated);
  f('pi-license-no',r.security_license_no); f('pi-license-expiry',r.license_expiry);
  f('pi-other-certs',r.other_certifications);
}

async function savePersonalInfo() {
  if (!_profApplicantId) { showToast('No applicant selected','error'); return; }
  const g = id => document.getElementById(id)?.value || '';
  const payload = {
    applicant_id:_profApplicantId, middle_name:g('pi-middle-name'), suffix:g('pi-suffix'),
    gender:g('pi-gender'), civil_status:g('pi-civil-status'), blood_type:g('pi-blood-type'),
    date_of_birth:g('pi-dob'), place_of_birth:g('pi-place-of-birth'), nationality:g('pi-nationality'),
    religion:g('pi-religion'), height_cm:g('pi-height'), weight_kg:g('pi-weight'),
    present_address:g('pi-present-address'), permanent_address:g('pi-permanent-address'),
    alternative_phone:g('pi-alt-phone'), sss_number:g('pi-sss'), tin_number:g('pi-tin'),
    pagibig_number:g('pi-pagibig'), philhealth_number:g('pi-philhealth'),
    emergency_name:g('pi-emer-name'), emergency_relation:g('pi-emer-relation'),
    emergency_phone:g('pi-emer-phone'), highest_education:g('pi-highest-ed'),
    school_name:g('pi-school'), course:g('pi-course'), year_graduated:g('pi-year-grad'),
    security_license_no:g('pi-license-no'), license_expiry:g('pi-license-expiry'),
    other_certifications:g('pi-other-certs'),
  };
  const r = await apiPost('/api/recruitment.php?action=save_personal_info', payload);
  if (r?.success) showToast('Personal info saved');
  else showToast(r?.message || 'Save failed','error');
}

// ── EMPLOYMENT HISTORY ────────────────────────────────────────
async function loadEmploymentList() {
  if (!_profApplicantId) return;
  const list = document.getElementById('emp-list');
  list.innerHTML = '<p class="text-center text-muted py-3">Loading…</p>';
  const d = await api('/api/recruitment.php', { action: 'list_employment', applicant_id: _profApplicantId });
  if (!d?.success || !d.rows?.length) {
    list.innerHTML = '<p class="text-muted text-center py-4">No employment records yet. Click <strong>Add Record</strong> to begin.</p>'; return;
  }
  list.innerHTML = d.rows.map(r => {
    const from   = r.date_from  ? fmtDate(r.date_from) : '—';
    const to     = parseInt(r.is_current) ? '<span class="badge bg-success">Present</span>' : (r.date_to ? fmtDate(r.date_to) : '—');
    const salary = r.monthly_salary ? '₱' + Number(r.monthly_salary).toLocaleString('en-PH',{minimumFractionDigits:2}) : null;
    return `<div class="card mb-2 border"><div class="card-body py-2 px-3">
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
          <button class="btn btn-sm btn-outline-primary" onclick="editEmployment(${r.id})"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-sm btn-outline-danger"  onclick="deleteEmployment(${r.id})"><i class="bi bi-trash"></i></button>
        </div>
      </div>
    </div></div>`;
  }).join('');
}

function openAddEmployment() {
  ['emp-id','emp-company','emp-position','emp-date-from','emp-date-to','emp-salary','emp-reason','emp-sup-name','emp-sup-phone','emp-duties'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('emp-is-current').checked = false;
  document.getElementById('emp-date-to').disabled   = false;
  document.getElementById('empModalTitle').textContent = 'Add Employment Record';
  openModal('employmentModal');
}
async function editEmployment(id) {
  const d = await api('/api/recruitment.php', { action: 'list_employment', applicant_id: _profApplicantId });
  const r = d?.rows?.find(x => x.id == id);
  if (!r) { showToast('Record not found','error'); return; }
  document.getElementById('emp-id').value           = r.id;
  document.getElementById('emp-company').value      = r.company_name        || '';
  document.getElementById('emp-position').value     = r.position_held       || '';
  document.getElementById('emp-date-from').value    = r.date_from           || '';
  document.getElementById('emp-date-to').value      = r.date_to             || '';
  document.getElementById('emp-is-current').checked = !!parseInt(r.is_current);
  document.getElementById('emp-date-to').disabled   = !!parseInt(r.is_current);
  document.getElementById('emp-salary').value       = r.monthly_salary      || '';
  document.getElementById('emp-reason').value       = r.reason_for_leaving  || '';
  document.getElementById('emp-sup-name').value     = r.supervisor_name     || '';
  document.getElementById('emp-sup-phone').value    = r.supervisor_phone    || '';
  document.getElementById('emp-duties').value       = r.duties              || '';
  document.getElementById('empModalTitle').textContent = 'Edit Employment Record';
  openModal('employmentModal');
}
function toggleCurrentJob() {
  const checked = document.getElementById('emp-is-current').checked;
  document.getElementById('emp-date-to').disabled = checked;
  if (checked) document.getElementById('emp-date-to').value = '';
}
async function saveEmployment() {
  const id      = document.getElementById('emp-id').value;
  const company = document.getElementById('emp-company').value.trim();
  if (!company) { showToast('Company name is required','error'); return; }
  const payload = {
    applicant_id:_profApplicantId, id, company_name:company,
    position_held:document.getElementById('emp-position').value.trim(),
    date_from:document.getElementById('emp-date-from').value,
    date_to:document.getElementById('emp-date-to').value,
    is_current:document.getElementById('emp-is-current').checked ? 1 : 0,
    monthly_salary:document.getElementById('emp-salary').value,
    reason_for_leaving:document.getElementById('emp-reason').value.trim(),
    supervisor_name:document.getElementById('emp-sup-name').value.trim(),
    supervisor_phone:document.getElementById('emp-sup-phone').value.trim(),
    duties:document.getElementById('emp-duties').value.trim(),
  };
  const r = await apiPost('/api/recruitment.php?action=' + (id ? 'update_employment' : 'add_employment'), payload);
  if (r?.success) { showToast(id ? 'Record updated' : 'Record added'); closeModal('employmentModal'); await loadEmploymentList(); }
  else showToast(r?.message||'Error','error');
}
async function deleteEmployment(id) {
  if (!await confirmDelete('Delete this employment record?')) return;
  const r = await apiPost('/api/recruitment.php?action=delete_employment', { id });
  if (r?.success) { showToast('Deleted'); await loadEmploymentList(); }
  else showToast(r?.message||'Error','error');
}

// ── SMS ───────────────────────────────────────────────────────
function toggleRecipient() {
  document.getElementById('sms-custom-wrap').style.display =
    document.getElementById('sms-recip-type').value === 'custom' ? '' : 'none';
}
function applyTemplate() {
  const t = document.getElementById('sms-template').value;
  if (smsTemplates[t]) { document.getElementById('sms-message').value = smsTemplates[t]; updateCount(); }
}
function updateCount() {
  const len = document.getElementById('sms-message').value.length;
  const el  = document.getElementById('char-count');
  el.textContent = `(${len}/160)`; el.style.color = len > 160 ? 'red' : '';
}
async function sendSMS() {
  const type    = document.getElementById('sms-recip-type').value;
  const message = document.getElementById('sms-message').value.trim();
  if (!message) { showToast('Message cannot be empty','error'); return; }
  let phone = '', recipient_label = '';
  if (type === 'custom') {
    phone = document.getElementById('sms-custom-phone').value.trim(); recipient_label = phone;
    if (!phone) { showToast('Enter a phone number','error'); return; }
  } else { recipient_label = type === 'all_pending' ? 'All Pending' : 'All Shortlisted'; }
  const r = await apiPost('/api/recruitment.php?action=send_sms', { recip_type:type, phone, message, recipient_label, applicant_id:null });
  if (r?.success) {
    showToast(`SMS sent (${r.sent||1})`);
    document.getElementById('sms-message').value  = '';
    document.getElementById('sms-template').value = '';
    updateCount(); loadSMSLog();
  } else showToast(r?.message||'Failed','error');
}
async function loadSMSLog() {
  const cfg  = await api('/api/misc.php', { module:'settings', action:'get' });
  const warn = document.getElementById('sms-gateway-warning');
  if (!cfg?.settings?.traccar_url) warn?.classList.remove('d-none');
  else warn?.classList.add('d-none');
  const d  = await api('/api/recruitment.php', { action:'sms_log' });
  const tb = document.getElementById('sms-log-tbody');
  if (!d?.success || !d.rows.length) { tb.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-muted">No SMS sent yet</td></tr>'; return; }
  tb.innerHTML = d.rows.slice(0,5).map(r => smsLogRow(r, false)).join('');
}
async function loadFullHistory() {
  const d = await api('/api/recruitment.php', { action:'sms_log' });
  _historyRows = d?.rows || []; renderHistory();
}
function renderHistory() {
  const search  = (document.getElementById('history-search')?.value||'').toLowerCase();
  const statusF = document.getElementById('history-status-filter')?.value||'';
  const tb      = document.getElementById('history-tbody');
  let rows = _historyRows;
  if (search)  rows = rows.filter(r => (r.recipient_label||'').toLowerCase().includes(search)||(r.message||'').toLowerCase().includes(search)||(r.phone||'').includes(search));
  if (statusF) rows = rows.filter(r => (r.status||'').startsWith(statusF));
  if (!rows.length) { tb.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No records found</td></tr>'; return; }
  tb.innerHTML = rows.map(r => smsLogRow(r, true)).join('');
}
function smsLogRow(r, showPhone) {
  const isFailed = r.status?.startsWith('Failed');
  const badgeCls = r.status==='Sent' ? 'success' : isFailed ? 'danger' : 'secondary';
  const errorNote = isFailed ? `<div class="text-danger small mb-1"><i class="bi bi-exclamation-circle me-1"></i>${escHtml(r.status)}</div>` : '';
  return `<tr class="${isFailed?'table-danger':''}">
    <td>${escHtml(r.recipient_label||'—')}</td>
    ${showPhone ? `<td>${escHtml(r.phone||'—')}</td>` : ''}
    <td style="min-width:200px">${errorNote}<span>${escHtml(r.message)}</span></td>
    <td class="text-nowrap">${fmtDate(r.sent_at)}</td>
    <td><span class="badge bg-${badgeCls}">${isFailed?'Failed':(r.status||'Logged')}</span></td>
  </tr>`;
}

// ── UTILS ─────────────────────────────────────────────────────
function escHtml(str) {
  return String(str||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── ARIA-HIDDEN FIX ────────────────────────────────────────────
// Prevent "aria-hidden on focused element" warning by blurring any
// focused element inside a modal before Bootstrap hides it.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('hide.bs.modal', () => {
      if (document.activeElement && modal.contains(document.activeElement)) {
        document.activeElement.blur();
      }
    });
  });
});

document.addEventListener('DOMContentLoaded', () => {
  const badge = document.querySelector('.module-badge');
  if (badge) badge.innerHTML = '<i class="bi bi-briefcase"></i> Module 4 - Recruitment Pipeline';
  ['#tab-sms', '#tab-sms-history'].forEach(sel => document.querySelector(sel)?.remove());
  document.querySelectorAll('#rec-main-tabs a[href="#tab-sms"], #rec-main-tabs a[href="#tab-sms-history"]').forEach(el => el.closest('.nav-item')?.remove());
});
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

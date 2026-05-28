<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
if (!isAdmin()) { redirectWithContext(appPath('/pages/dashboard.php')); }
$pageTitle = 'System Settings';
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="page-header">
  <div>
    <div class="module-badge"><i class="bi bi-gear"></i> Admin</div>
  </div>
</div>

<meta name="csrf-token" content="<?= htmlspecialchars(csrfToken()) ?>">


<ul class="nav nav-tabs mb-3 sidebar-driven-tabs">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-company"><i class="bi bi-building me-1"></i>Company Info</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-rates"><i class="bi bi-percent me-1"></i>Payroll Rates</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-sms"><i class="bi bi-phone me-1"></i>SMS Gateway</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-accounts"><i class="bi bi-people me-1"></i>Account Management</a></li>
</ul>

<div class="tab-content">

  <!-- COMPANY INFO -->
  <div class="tab-pane fade show active" id="tab-company">
    <div class="card" style="max-width:640px">
      <div class="card-header"><i class="bi bi-building me-2 text-primary"></i>Company Information</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Company / Site Title</label>
            <input type="text" id="s-title" class="form-control" placeholder="SCUD System"></div>
          <div class="col-12"><label class="form-label">Address</label>
            <input type="text" id="s-address" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Phone</label>
            <input type="text" id="s-phone" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Email</label>
            <input type="email" id="s-email" class="form-control"></div>
        </div>
        <div class="mt-3"><button class="btn btn-primary btn-sm" onclick="saveCompany()"><i class="bi bi-save me-1"></i>Save Changes</button></div>
      </div>
    </div>
  </div>

  <!-- PAYROLL RATES -->
  <div class="tab-pane fade" id="tab-rates">
    <div class="card" style="max-width:640px">
      <div class="card-header"><i class="bi bi-percent me-2 text-primary"></i>Government Contribution Rates</div>
      <div class="card-body">
        <p class="text-muted small mb-3">Used as defaults when generating payslips. Adjust per DOLE/BIR regulations.</p>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">SSS Employee Rate (%)</label>
            <input type="number" id="r-sss-ee" class="form-control" step="0.01"></div>
          <div class="col-md-6"><label class="form-label">SSS Employer Rate (%)</label>
            <input type="number" id="r-sss-er" class="form-control" step="0.01"></div>
          <div class="col-md-6"><label class="form-label">PhilHealth Employee Rate (%)</label>
            <input type="number" id="r-phic-ee" class="form-control" step="0.01"></div>
          <div class="col-md-6"><label class="form-label">PhilHealth Employer Rate (%)</label>
            <input type="number" id="r-phic-er" class="form-control" step="0.01"></div>
          <div class="col-md-6"><label class="form-label">Pag-IBIG Employee (₱)</label>
            <input type="number" id="r-hdmf-ee" class="form-control" step="0.01"></div>
          <div class="col-md-6"><label class="form-label">Pag-IBIG Employer (₱)</label>
            <input type="number" id="r-hdmf-er" class="form-control" step="0.01"></div>
          <div class="col-md-6"><label class="form-label">Overtime Rate Multiplier</label>
            <input type="number" id="r-ot-rate" class="form-control" step="0.01">
            <div class="form-text">DOLE standard: 1.25</div></div>
          <div class="col-md-6"><label class="form-label">Night Diff Multiplier</label>
            <input type="number" id="r-nd-rate" class="form-control" step="0.01">
            <div class="form-text">DOLE standard: 1.10</div></div>
        </div>
        <div class="mt-3"><button class="btn btn-primary btn-sm" onclick="saveRates()"><i class="bi bi-save me-1"></i>Save Rates</button></div>
      </div>
    </div>
  </div>

  <!-- SMS GATEWAY -->
  <div class="tab-pane fade" id="tab-sms">
    <div class="card" style="max-width:640px">
      <div class="card-header"><i class="bi bi-phone me-2 text-primary"></i>SMS Gateway (Traccar)</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Gateway URL</label>
            <input type="url" id="s-traccar-url" class="form-control" placeholder="https://sms.example.com"></div>
          <div class="col-12"><label class="form-label">API Key</label>
            <input type="text" id="s-traccar-key" class="form-control" placeholder="Leave blank to keep existing key" autocomplete="off">
            <div id="s-key-hint" class="form-text" style="display:none"></div>
          </div>
          <div class="col-md-6"><label class="form-label">Test Phone Number</label>
            <input type="text" id="s-test-phone" class="form-control" placeholder="+639XXXXXXXXX or 09XXXXXXXXX"></div>
        </div>
        <div class="mt-3 d-flex gap-2">
          <button class="btn btn-primary btn-sm" onclick="saveSms()"><i class="bi bi-save me-1"></i>Save</button>
          <button class="btn btn-outline-secondary btn-sm" onclick="testSms()"><i class="bi bi-send me-1"></i>Send Test SMS</button>
        </div>
        <div id="sms-test-result" class="mt-2 d-none"></div>
      </div>
    </div>
    <div class="row g-3 mt-1">
      <div class="col-lg-5">
        <div class="card">
          <div class="card-header"><i class="bi bi-megaphone me-2 text-primary"></i>Recruitment Bulk SMS</div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-label">Recipient Type</label>
              <select id="settings-sms-recip-type" class="form-select" onchange="toggleSettingsRecipient()">
                <option value="all_pending">All Pending Applicants</option>
                <option value="all_shortlisted">All Shortlisted</option>
                <option value="custom">Custom Number</option>
              </select>
            </div>
            <div id="settings-sms-custom-wrap" class="mb-3" style="display:none">
              <label class="form-label">Phone Number</label>
              <input type="text" id="settings-sms-custom-phone" class="form-control" placeholder="+639XXXXXXXXX">
            </div>
            <div class="mb-3">
              <label class="form-label">Message <span class="text-muted small" id="settings-char-count">(0/160)</span></label>
              <textarea id="settings-sms-message" class="form-control" rows="5" oninput="updateSettingsCount()"></textarea>
            </div>
            <button class="btn btn-primary w-100" onclick="sendSettingsSMS()"><i class="bi bi-send me-2"></i>Send SMS</button>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history me-2 text-primary"></i>Recruitment SMS History</span>
            <button class="btn btn-sm btn-outline-secondary" onclick="loadSettingsSmsHistory()"><i class="bi bi-arrow-clockwise"></i></button>
          </div>
          <div class="card-body p-0">
            <table class="table table-hover mb-0">
              <thead><tr><th>Recipient</th><th>Phone</th><th>Message</th><th>Sent At</th><th>Status</th></tr></thead>
              <tbody id="settings-sms-history-tbody"><tr><td colspan="5" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ACCOUNT MANAGEMENT -->
  <div class="tab-pane fade" id="tab-accounts">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <span class="text-muted small fw-semibold">Reset passwords for any employee account.</span>
      <input type="text" id="acc-search" class="form-control form-control-sm" style="width:220px" placeholder="Search name or code…" oninput="loadAccounts()">
    </div>
    <div class="card">
      <div class="card-body p-0">
        <table class="table table-hover mb-0">
          <thead><tr><th>Name</th><th>Code</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody id="acc-tbody"><tr><td colspan="5" class="text-center py-4 text-muted">Loading…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPwModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-key me-2"></i>Reset Password</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small mb-3">New password for <strong id="rpw-name"></strong>.</p>
        <input type="hidden" id="rpw-id">
        <div class="mb-3">
          <label class="form-label">New Password</label>
          <input type="password" id="rpw-pass" class="form-control" placeholder="Min 6 characters">
        </div>
        <div class="mb-1">
          <label class="form-label">Confirm Password</label>
          <input type="password" id="rpw-confirm" class="form-control">
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-danger btn-sm" onclick="doResetPassword()"><i class="bi bi-key me-1"></i>Reset</button>
      </div>
    </div>
  </div>
</div>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
let _settings = {};

document.addEventListener('DOMContentLoaded', async () => {
  // Activate the correct tab if URL has a hash (Bootstrap 5 doesn't do this automatically)
  const hash = window.location.hash;
  if (hash) {
    const tabEl = document.querySelector(`[href="${hash}"]`);
    if (tabEl) bootstrap.Tab.getOrCreateInstance(tabEl).show();
  }

  // Wrapped in try/catch so any API failure here can't block loadAccounts() below
  try {
    const d = await api('/api/misc.php', { module: 'settings', action: 'get' });
    if (d?.success && d.settings) {
      _settings = d.settings;
      // IMPORTANT: The API returns traccar_api_key as '••••••••' (masked).
      // Strip it from _settings immediately so saveCompany() can never
      // accidentally POST the mask back and corrupt the stored key.
      delete _settings.traccar_api_key;
      const s = d.settings;
      document.getElementById('s-title').value       = s.sitetitle        || '';
      document.getElementById('s-address').value     = s.address          || '';
      document.getElementById('s-phone').value       = s.phone            || '';
      document.getElementById('s-email').value       = s.email            || '';
      document.getElementById('s-traccar-url').value = s.traccar_url      || '';
      // BUG FIX: Never put the masked key ('••••••••') into the input field.
      // Doing so causes saveSms() to POST the mask back, overwriting the real key
      // in the DB and breaking all SMS calls with HTTP 401.
      // Instead: leave the field blank and show a hint if a key is already set.
      document.getElementById('s-traccar-key').value = '';
      const hint = document.getElementById('s-key-hint');
      if (s.traccar_api_key_set) {
        hint.textContent = '✓ API key is saved. Leave blank to keep it, or type a new key to replace it.';
        hint.className   = 'form-text text-success';
        hint.style.display = '';
      } else {
        hint.textContent = 'No API key configured yet.';
        hint.className   = 'form-text text-warning';
        hint.style.display = '';
      }
      if (s.payroll_rates) {
        try {
          const r = JSON.parse(s.payroll_rates);
          document.getElementById('r-sss-ee').value  = r.sss_ee  ?? 4.50;
          document.getElementById('r-sss-er').value  = r.sss_er  ?? 9.50;
          document.getElementById('r-phic-ee').value = r.phic_ee ?? 2.00;
          document.getElementById('r-phic-er').value = r.phic_er ?? 2.00;
          document.getElementById('r-hdmf-ee').value = r.hdmf_ee ?? 100;
          document.getElementById('r-hdmf-er').value = r.hdmf_er ?? 100;
          document.getElementById('r-ot-rate').value = r.ot_rate  ?? 1.25;
          document.getElementById('r-nd-rate').value = r.nd_rate  ?? 1.10;
        } catch(e) {}
      } else {
        document.getElementById('r-sss-ee').value = 4.50;
        document.getElementById('r-sss-er').value = 9.50;
        document.getElementById('r-phic-ee').value = 2.00;
        document.getElementById('r-phic-er').value = 2.00;
        document.getElementById('r-hdmf-ee').value = 100;
        document.getElementById('r-hdmf-er').value = 100;
        document.getElementById('r-ot-rate').value = 1.25;
        document.getElementById('r-nd-rate').value = 1.10;
      }
    }
  } catch(e) {
    console.warn('Settings load error:', e);
  }

  // Always runs regardless of settings load outcome
  loadAccounts();
  // Also refresh when the tab is clicked
  document.querySelector('[href="#tab-accounts"]')?.addEventListener('shown.bs.tab', loadAccounts);
});

async function saveCompany() {
  const res = await apiPost('/api/misc.php?module=settings&action=update', {
    id: _settings.id ?? 1,
    sitetitle: document.getElementById('s-title').value,
    address:   document.getElementById('s-address').value,
    phone:     document.getElementById('s-phone').value,
    email:     document.getElementById('s-email').value,
    traccar_url:     _settings.traccar_url     || '',
    // Never send traccar_api_key from saveCompany — that field is managed
    // solely by saveSms(). Sending it here risks overwriting the real key
    // with whatever stale/masked value is in _settings.
  }, { 'X-CSRF-Token': csrfToken });
  showToast(res?.success ? 'Company info saved' : (res?.message || 'Error'), res?.success ? 'success' : 'error');
}

async function saveRates() {
  const rates = {
    sss_ee:  parseFloat(document.getElementById('r-sss-ee').value)  || 4.50,
    sss_er:  parseFloat(document.getElementById('r-sss-er').value)  || 9.50,
    phic_ee: parseFloat(document.getElementById('r-phic-ee').value) || 2.00,
    phic_er: parseFloat(document.getElementById('r-phic-er').value) || 2.00,
    hdmf_ee: parseFloat(document.getElementById('r-hdmf-ee').value) || 100,
    hdmf_er: parseFloat(document.getElementById('r-hdmf-er').value) || 100,
    ot_rate: parseFloat(document.getElementById('r-ot-rate').value) || 1.25,
    nd_rate: parseFloat(document.getElementById('r-nd-rate').value) || 1.10,
  };
  const res = await apiPost('/api/misc.php?module=settings&action=update_rates', {
    id: _settings.id ?? 1, payroll_rates: JSON.stringify(rates)
  }, { 'X-CSRF-Token': csrfToken });
  showToast(res?.success ? 'Rates saved' : (res?.message || 'Error'), res?.success ? 'success' : 'error');
}

async function saveSms() {
  const url     = document.getElementById('s-traccar-url').value;
  const newKey  = document.getElementById('s-traccar-key').value.trim();
  // Only include traccar_api_key in the payload when the user actually typed a new one.
  // Sending a blank or the masked placeholder would overwrite the real key.
  const payload = {
    id: _settings.id ?? 1,
    sitetitle:       _settings.sitetitle || 'SCUD System',
    address:         _settings.address   || '',
    phone:           _settings.phone     || '',
    email:           _settings.email     || '',
    traccar_url:     url,
    traccar_api_key: newKey, // API will ignore this if it looks like a mask or is empty
  };
  const res = await apiPost('/api/misc.php?module=settings&action=update', payload, { 'X-CSRF-Token': csrfToken });
  if (res?.success) {
    _settings.traccar_url = url;
    if (newKey) {
      _settings.traccar_api_key = newKey;
      // Update hint to reflect key is now set
      const hint = document.getElementById('s-key-hint');
      hint.textContent = '✓ API key is saved. Leave blank to keep it, or type a new key to replace it.';
      hint.className   = 'form-text text-success';
      hint.style.display = '';
      document.getElementById('s-traccar-key').value = ''; // clear after save
    }
  }
  showToast(res?.success ? 'SMS settings saved' : (res?.message || 'Error'), res?.success ? 'success' : 'error');
}

async function testSms() {
  const phone = document.getElementById('s-test-phone').value.trim();
  if (!phone) { showToast('Enter a test phone number', 'error'); return; }
  const res = await apiPost('/api/misc.php?module=settings&action=test_sms', { phone }, { 'X-CSRF-Token': csrfToken });
  const el = document.getElementById('sms-test-result');
  el.className = `mt-2 alert ${res?.success ? 'alert-success' : 'alert-danger'}`;
  el.textContent = res?.message || 'No response';
  el.classList.remove('d-none');
}

async function loadAccounts() {
  const search = document.getElementById('acc-search').value;
  const data = await api('/api/employee.php', { action: 'list', search });
  const tbody = document.getElementById('acc-tbody');
  if (!data?.success || !data.rows.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No accounts found</td></tr>';
    return;
  }
  tbody.innerHTML = data.rows.map(e => `
    <tr>
      <td>${e.first_name} ${e.last_name}</td>
      <td><span class="badge bg-secondary">${e.em_code}</span></td>
      <td><span class="badge bg-info text-dark" style="font-size:.7rem">${e.em_role}</span></td>
      <td>${e.status === 'ACTIVE' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>'}</td>
      <td>
        <button class="btn btn-sm btn-outline-warning" onclick="openResetPw(${e.em_id}, '${e.first_name} ${e.last_name}')">
          <i class="bi bi-key me-1"></i>Reset Password
        </button>
      </td>
    </tr>`).join('');
}

function openResetPw(id, name) {
  document.getElementById('rpw-id').value = id;
  document.getElementById('rpw-name').textContent = name;
  document.getElementById('rpw-pass').value = '';
  document.getElementById('rpw-confirm').value = '';
  openModal('resetPwModal');
}

async function doResetPassword() {
  const id   = document.getElementById('rpw-id').value;
  const pass = document.getElementById('rpw-pass').value.trim();
  const conf = document.getElementById('rpw-confirm').value.trim();
  if (!pass || pass.length < 6) { showToast('Password must be at least 6 characters', 'error'); return; }
  if (pass !== conf)            { showToast('Passwords do not match', 'error'); return; }
  const res = await apiPost('/api/employee.php?action=reset_password', { id, password: pass }, { 'X-CSRF-Token': csrfToken });
  if (res?.success) {
    showToast('Password reset successfully');
    closeModal('resetPwModal');
  } else {
    showToast(res?.message || 'Reset failed', 'error');
  }
}

function toggleSettingsRecipient() {
  document.getElementById('settings-sms-custom-wrap').style.display =
    document.getElementById('settings-sms-recip-type').value === 'custom' ? '' : 'none';
}

function updateSettingsCount() {
  const len = document.getElementById('settings-sms-message').value.length;
  document.getElementById('settings-char-count').textContent = `(${len}/160)`;
}

async function sendSettingsSMS() {
  const recipType = document.getElementById('settings-sms-recip-type').value;
  const message = document.getElementById('settings-sms-message').value.trim();
  const phone = document.getElementById('settings-sms-custom-phone').value.trim();
  if (!message) { showToast('Message cannot be empty', 'error'); return; }
  if (recipType === 'custom' && !phone) { showToast('Enter a phone number', 'error'); return; }

  const res = await apiPost('/api/recruitment.php?action=send_sms', {
    recip_type: recipType,
    phone,
    message,
    recipient_label: recipType === 'custom' ? phone : '',
    applicant_id: null,
  }, { 'X-CSRF-Token': csrfToken });

  if (res?.success) {
    showToast(res.message || 'SMS sent');
    document.getElementById('settings-sms-message').value = '';
    document.getElementById('settings-sms-custom-phone').value = '';
    updateSettingsCount();
    loadSettingsSmsHistory();
  } else {
    showToast(res?.message || 'Failed to send SMS', 'error');
  }
}

async function loadSettingsSmsHistory() {
  const tbody = document.getElementById('settings-sms-history-tbody');
  if (!tbody) return;
  tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">Loading…</td></tr>';
  const data = await api('/api/recruitment.php', { action: 'sms_log' });
  if (!data?.success || !data.rows?.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No SMS history found.</td></tr>';
    return;
  }
  tbody.innerHTML = data.rows.slice(0, 50).map(r => `
    <tr>
      <td>${r.recipient_label || '—'}</td>
      <td>${r.phone || '—'}</td>
      <td>${r.message || '—'}</td>
      <td>${fmtDate(r.sent_at)}</td>
      <td><span class="badge bg-${(r.status || '').startsWith('Fail') ? 'danger' : (r.status === 'Sent' ? 'success' : 'secondary')}">${r.status || 'Logged'}</span></td>
    </tr>
  `).join('');
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelector('[href="#tab-sms"]')?.addEventListener('shown.bs.tab', loadSettingsSmsHistory);
});
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

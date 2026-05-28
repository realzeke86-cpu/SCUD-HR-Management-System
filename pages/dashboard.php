<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
if (isClientUser()) {
    redirectWithContext(appPath('/pages/attendance.php'), ['tab' => 'tab-client-today']);
}
$pageTitle = 'Dashboard';
$extraJs = 'dashboard.js';
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/sidebar.php';
?>

<!-- BUILDING BANNER -->
<div class="building-banner">
  <img src="../pagebg.png" alt="SCUD Headquarters" onerror="this.style.display='none'">
  <div class="building-banner-overlay">
    <span class="section-tag"><i class="bi bi-building"></i> Headquarters</span>
    <h2>SCUD Investigation &amp; Security Agency</h2>
    <span class="banner-addr"><i class="bi bi-geo-alt-fill me-1"></i>Head Office — Operations Command Center</span>
  </div>
</div>

<!-- STAT CARDS -->
<div class="stats-grid" id="stat-row">
  <div class="stat-card stat-bg-blue">
    <span class="stat-icon">👥</span>
    <span class="stat-value" id="s-active">—</span>
    <span class="stat-label">Active Staff</span>
  </div>
  <div class="stat-card stat-bg-green">
    <span class="stat-icon">✅</span>
    <span class="stat-value" id="s-present">—</span>
    <span class="stat-label">Present Today</span>
  </div>
  <div class="stat-card stat-bg-orange">
    <span class="stat-icon">📅</span>
    <span class="stat-value" id="s-pending-leave">—</span>
    <span class="stat-label">Pending Leaves</span>
  </div>
  <div class="stat-card stat-bg-red">
    <span class="stat-icon">🚫</span>
    <span class="stat-value" id="s-inactive">—</span>
    <span class="stat-label">Inactive Staff</span>
  </div>
</div>

<!-- LOWER PANELS -->
<div class="row g-3">
  <!-- Today's Attendance -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <span><i class="bi bi-clock-history"></i>Today's Attendance</span>
        <a href="<?= htmlspecialchars(appPath('/pages/attendance.php')) ?>" class="btn btn-primary btn-sm">
          <i class="bi bi-clock-history"></i> Clock In / Out
        </a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive" style="max-height:320px;overflow-y:auto;">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Name</th><th>Sign In</th><th>Sign Out</th><th>Status</th>
              </tr>
            </thead>
            <tbody id="today-tbody">
              <tr><td colspan="4" class="text-center text-muted py-4">Loading…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Holidays -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <span><i class="bi bi-calendar-heart"></i>Upcoming Holidays</span>
      </div>
      <div class="card-body p-0">
        <ul class="list-group list-group-flush" id="holidays-list">
          <li class="list-group-item text-muted small">Loading…</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/footer.php'; ?>

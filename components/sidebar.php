<?php
// components/sidebar.php
$user      = currentUser();
$role      = $user['role'] ?? '';
$isClient  = isClientUser();
$isAdmin   = in_array($role, ['ADMIN', 'SUPER ADMIN'], true);
$isOps     = $isAdmin || in_array($role, ['ADMIN HR', 'OPERATION SUPERVISOR'], true);
$isRec     = $isAdmin || in_array($role, ['ADMIN HR', 'RECRUITMENT OFFICE'], true);
$isPay     = $isAdmin || in_array($role, ['PAYROLL OFFICE', 'ADMIN HR'], true);
$canManage = in_array($role, ['ADMIN', 'SUPER ADMIN', 'ADMIN HR', 'RECRUITMENT OFFICE'], true);
$canSeeEmployees  = $isAdmin || in_array($role, ['ADMIN HR', 'RECRUITMENT OFFICE', 'PAYROLL OFFICE', 'OPERATION SUPERVISOR'], true);
$canSeeAttendance = $isAdmin || in_array($role, ['ADMIN HR', 'OPERATION SUPERVISOR'], true);
$canSeeLeave      = $isAdmin || in_array($role, ['ADMIN HR', 'OPERATION SUPERVISOR', 'RECRUITMENT OFFICE'], true);
$showEmpSection   = $canSeeEmployees || $canSeeAttendance || $isOps || $canSeeLeave || $isPay;
$currentPage      = basename($_SERVER['PHP_SELF']);
$currentQuery     = $_SERVER['QUERY_STRING'] ?? '';
$current          = $currentPage . ($currentQuery !== '' ? '?' . $currentQuery : '');
$pageTitle        = $pageTitle ?? 'SCUD IMS';
$initials         = strtoupper(substr($user['name'] ?? 'U', 0, 1));

function isActiveHref($href, $current) {
    $hrefPath = basename(parse_url($href, PHP_URL_PATH) ?? $href);
    $currPath = basename(parse_url($current, PHP_URL_PATH) ?? $current);
    if ($hrefPath !== $currPath) return false;

    $hrefQuery = parse_url($href, PHP_URL_QUERY) ?? '';
    if ($hrefQuery === '') return true;

    parse_str($hrefQuery, $hrefParams);
    parse_str(parse_url($current, PHP_URL_QUERY) ?? '', $currParams);
    foreach ($hrefParams as $key => $value) {
        if (($currParams[$key] ?? null) != $value) return false;
    }
    return true;
}

function sidebarNodeHasActive(array $node, string $current): bool {
    if (($node['type'] ?? 'link') === 'link') {
        return isActiveHref($node['href'] ?? '', $current);
    }
    foreach (($node['children'] ?? []) as $child) {
        if (sidebarNodeHasActive($child, $current)) return true;
    }
    return false;
}

function renderSidebarNode(array $node, string $current, int $level = 1): void {
    $type = $node['type'] ?? 'link';
    if ($type === 'link') {
        $active = isActiveHref($node['href'] ?? '', $current) ? ' active' : '';
        $class  = $level === 1 ? 'sd' : 'sl sl-level-' . $level;
        echo "<a class=\"{$class}{$active}\" href=\"" . htmlspecialchars(appPath('/pages/' . $node['href'])) . "\">"
           . "<i class=\"bi {$node['icon']}\"></i><span>{$node['label']}</span></a>";
        return;
    }

    $hasActive = sidebarNodeHasActive($node, $current);
    $forceOpen = $hasActive ? ' data-force-open="true"' : '';
    $activeCls = $hasActive ? ' has-active' : '';
    $groupCls  = 'sg sg-level-' . $level;
    echo "<div class=\"{$groupCls}\" data-group-id=\"{$node['id']}\"{$forceOpen}>";
    echo "<button class=\"sg-toggle{$activeCls}\" type=\"button\">"
       . "<span class=\"sg-left\"><i class=\"bi {$node['icon']}\"></i><span>{$node['label']}</span></span>"
       . "<i class=\"bi bi-chevron-right sg-arrow\"></i>"
       . "</button>";
    echo "<div class=\"sg-items\">";
    foreach (($node['children'] ?? []) as $child) {
        renderSidebarNode($child, $current, $level + 1);
    }
    echo "</div></div>";
}

$profilingNodes = [];
if ($canSeeEmployees) {
    $profilingNodes[] = [
        'type' => 'group', 'id' => 'profiling-agency', 'icon' => 'bi-building', 'label' => 'Agency Staff', 'children' => array_values(array_filter([
            ['type' => 'link', 'href' => 'employees.php?section=section-agency-staff&tab=tab-agency', 'icon' => 'bi-person-lines-fill', 'label' => 'Staff List'],
            $canManage ? ['type' => 'link', 'href' => 'employees.php?section=section-agency-staff&tab=tab-departments', 'icon' => 'bi-diagram-3', 'label' => 'Departments'] : null,
            $canManage ? ['type' => 'link', 'href' => 'employees.php?section=section-agency-staff&tab=tab-designations', 'icon' => 'bi-person-badge', 'label' => 'Designations'] : null,
            $canManage ? ['type' => 'link', 'href' => 'employees.php?section=section-agency-staff&tab=tab-disciplinary', 'icon' => 'bi-exclamation-triangle', 'label' => 'Disciplinary'] : null,
        ])),
    ];
    $profilingNodes[] = [
        'type' => 'group', 'id' => 'profiling-guards', 'icon' => 'bi-shield-shaded', 'label' => 'Deployed Guards', 'children' => array_values(array_filter([
            ['type' => 'link', 'href' => 'employees.php?section=section-deployed-guards&tab=tab-guards', 'icon' => 'bi-shield-shaded', 'label' => 'Guards'],
            $canManage ? ['type' => 'link', 'href' => 'employees.php?section=section-deployed-guards&tab=tab-clients', 'icon' => 'bi-building-gear', 'label' => 'Client Companies'] : null,
            $canManage ? ['type' => 'link', 'href' => 'employees.php?section=section-deployed-guards&tab=tab-deployments', 'icon' => 'bi-map', 'label' => 'Deployments'] : null,
            $canManage ? ['type' => 'link', 'href' => 'employees.php?section=section-deployed-guards&tab=tab-disciplinary-guards', 'icon' => 'bi-exclamation-triangle', 'label' => 'Disciplinary'] : null,
        ])),
    ];
}

$attendanceNodes = [];
if ($canSeeAttendance) {
    $attendanceNodes[] = [
        'type' => 'group', 'id' => 'attendance-agency', 'icon' => 'bi-building', 'label' => 'Agency Attendance', 'children' => [
            ['type' => 'link', 'href' => 'attendance.php?section=section-agency&tab=tab-clockin', 'icon' => 'bi-clock', 'label' => 'Clock In / Out'],
            ['type' => 'link', 'href' => 'attendance.php?section=section-agency&tab=tab-log', 'icon' => 'bi-list-check', 'label' => 'Attendance Log'],
            ['type' => 'link', 'href' => 'attendance.php?section=section-agency&tab=tab-overtime', 'icon' => 'bi-exclamation-circle', 'label' => 'OT & Tardiness'],
        ],
    ];
    $attendanceNodes[] = [
        'type' => 'link', 'href' => 'attendance.php?section=section-guards', 'icon' => 'bi-shield-shaded', 'label' => 'Guard Attendance',
    ];
}

$leaveNodes = [];
if ($canSeeLeave) {
    $leaveNodes[] = [
        'type' => 'group', 'id' => 'leave-management', 'icon' => 'bi-calendar-range', 'label' => 'Leave Management', 'children' => array_values(array_filter([
            ['type' => 'link', 'href' => 'leave.php?tab=tab-applications', 'icon' => 'bi-calendar-x', 'label' => 'Applications'],
            ['type' => 'link', 'href' => 'leave.php?tab=tab-balance', 'icon' => 'bi-calendar3', 'label' => 'Balance'],
            ($isAdmin || in_array($role, ['ADMIN HR', 'RECRUITMENT OFFICE'], true)) ? ['type' => 'link', 'href' => 'leave.php?tab=tab-types', 'icon' => 'bi-tags', 'label' => 'Leave Types'] : null,
            ($isAdmin || in_array($role, ['ADMIN HR', 'RECRUITMENT OFFICE'], true)) ? ['type' => 'link', 'href' => 'leave.php?tab=tab-holidays', 'icon' => 'bi-calendar-heart', 'label' => 'Holidays'] : null,
        ])),
    ];
}

$payrollNodes = [];
if ($isPay) {
    $payrollNodes[] = ['type' => 'link', 'href' => 'payroll.php?section=pay-section-agency', 'icon' => 'bi-building', 'label' => 'Agency Payroll'];
    $payrollNodes[] = ['type' => 'link', 'href' => 'payroll.php?section=pay-section-guard', 'icon' => 'bi-shield-shaded', 'label' => 'Guard Payroll'];
}

$shiftNodes = [];
if ($isOps) {
    $shiftNodes[] = [
        'type' => 'group', 'id' => 'shifts', 'icon' => 'bi-clock', 'label' => 'Shift Scheduling', 'children' => [
            ['type' => 'link', 'href' => 'shifts.php?tab=tab-schedules', 'icon' => 'bi-clock-history', 'label' => 'Shift Schedules'],
            ['type' => 'link', 'href' => 'shifts.php?tab=tab-assignments', 'icon' => 'bi-person-lines-fill', 'label' => 'Assignments'],
            ['type' => 'link', 'href' => 'shifts.php?tab=tab-replacements', 'icon' => 'bi-arrow-left-right', 'label' => 'Replacements'],
        ],
    ];
}

$operationsNodes = [];
if ($isRec) {
    $operationsNodes[] = [
        'type' => 'group', 'id' => 'recruitment', 'icon' => 'bi-briefcase', 'label' => 'Recruitment', 'children' => [
            ['type' => 'link', 'href' => 'recruitment.php?tab=tab-all-applicants', 'icon' => 'bi-people', 'label' => 'Applicants'],
            ['type' => 'link', 'href' => 'recruitment.php?tab=tab-pending', 'icon' => 'bi-clipboard-plus', 'label' => 'Applications'],
            ['type' => 'link', 'href' => 'recruitment.php?tab=tab-shortlisted', 'icon' => 'bi-search', 'label' => 'Shortlisted'],
            ['type' => 'link', 'href' => 'recruitment.php?tab=tab-interviewed', 'icon' => 'bi-calendar-check', 'label' => 'Interview'],
            ['type' => 'link', 'href' => 'recruitment.php?tab=tab-hired', 'icon' => 'bi-check-circle', 'label' => 'Hired'],
            ['type' => 'link', 'href' => 'recruitment.php?tab=tab-rejected', 'icon' => 'bi-x-circle', 'label' => 'Rejected'],
        ],
    ];
}

$adminNodes = [];
if ($isAdmin) {
    $adminNodes[] = ['type' => 'link', 'href' => 'reports.php', 'icon' => 'bi-file-earmark-bar-graph', 'label' => 'Reports'];
    $adminNodes[] = [
        'type' => 'group', 'id' => 'settings', 'icon' => 'bi-gear', 'label' => 'System Settings', 'children' => [
            ['type' => 'link', 'href' => 'settings.php?tab=tab-company', 'icon' => 'bi-building', 'label' => 'Company Info'],
            ['type' => 'link', 'href' => 'settings.php?tab=tab-rates', 'icon' => 'bi-percent', 'label' => 'Payroll Rates'],
            ['type' => 'link', 'href' => 'settings.php?tab=tab-sms', 'icon' => 'bi-phone', 'label' => 'SMS Gateway'],
            ['type' => 'link', 'href' => 'settings.php?tab=tab-accounts', 'icon' => 'bi-people', 'label' => 'Accounts'],
        ],
    ];
}
?>

<!-- SIDEBAR -->
<nav id="sidebar" data-scroll-key="scud_sidebar_scroll">

  <div class="sb-brand">
    <div class="sb-brand-icon">
      <img src="<?= htmlspecialchars(appPath('/logo.png')) ?>" alt="SCUD Logo" style="width:42px;height:42px;object-fit:contain;border-radius:50%;background:#fff;padding:2px;">
    </div>
    <div class="sb-brand-text">
      <span class="sb-name">SCUD IMS</span>
      <span class="sb-role"><?= htmlspecialchars($role ?: 'Administrator') ?></span>
    </div>
  </div>

  <?php if ($isClient): ?>
  <div class="sb-sep">Client Portal</div>
  <?php renderSidebarNode([
      'type' => 'group',
      'id' => 'client-attendance',
      'icon' => 'bi-calendar2-check',
      'label' => 'Attendance',
      'children' => [
          ['type' => 'link', 'href' => 'attendance.php?tab=tab-client-today', 'icon' => 'bi-clock-history', 'label' => 'Today\'s Guards'],
          ['type' => 'link', 'href' => 'attendance.php?tab=tab-client-deployed', 'icon' => 'bi-shield-shaded', 'label' => 'Deployed Guards'],
          ['type' => 'link', 'href' => 'attendance.php?tab=tab-client-log', 'icon' => 'bi-list-check', 'label' => 'Attendance Log'],
          ['type' => 'link', 'href' => 'attendance.php?tab=tab-client-matrix', 'icon' => 'bi-grid-3x3-gap', 'label' => 'Attendance Matrix'],
      ],
  ], $current); ?>
  <?php renderSidebarNode([
      'type' => 'link',
      'href' => 'attendance.php?tab=tab-client-schedule',
      'icon' => 'bi-calendar-check',
      'label' => 'Guard Shift Schedule'
  ], $current); ?>
  <?php else: ?>

  <?php renderSidebarNode(['type' => 'link', 'href' => 'dashboard.php', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard'], $current); ?>

  <?php if ($profilingNodes): ?>
  <div class="sb-sep">Profiling</div>
  <?php foreach ($profilingNodes as $node) renderSidebarNode($node, $current); ?>
  <?php endif; ?>

  <?php if ($attendanceNodes): ?>
  <div class="sb-sep">Attendance</div>
  <?php foreach ($attendanceNodes as $node) renderSidebarNode($node, $current); ?>
  <?php endif; ?>

  <?php if ($leaveNodes): ?>
  <?php foreach ($leaveNodes as $node) renderSidebarNode($node, $current); ?>
  <?php endif; ?>

  <?php if ($payrollNodes): ?>
  <div class="sb-sep">Payroll</div>
  <?php foreach ($payrollNodes as $node) renderSidebarNode($node, $current); ?>
  <?php endif; ?>

  <!-- My Payroll History - visible to all users if not admin/payroll staff -->
  <?php if (!$isAdmin && !$isPay): ?>
  <div class="sb-sep">My Records</div>
  <?php renderSidebarNode(['type' => 'link', 'href' => 'my_payroll.php', 'icon' => 'bi-cash-coin', 'label' => 'My Payroll History'], $current); ?>
  <?php elseif ($isAdmin || $isPay): ?>
  <!-- Payroll Records - visible to admin/payroll staff -->
  <?php renderSidebarNode(['type' => 'link', 'href' => 'my_payroll.php', 'icon' => 'bi-cash-coin', 'label' => 'Payroll Records'], $current); ?>
  <?php endif; ?>

  <?php if ($shiftNodes): ?>
  <div class="sb-sep">Shift Scheduling</div>
  <?php foreach ($shiftNodes as $node) renderSidebarNode($node, $current); ?>
  <?php endif; ?>

  <?php if ($operationsNodes): ?>
  <div class="sb-sep">Operations</div>
  <?php foreach ($operationsNodes as $node) renderSidebarNode($node, $current); ?>
  <?php endif; ?>

  <?php if ($adminNodes): ?>
  <div class="sb-sep">Admin</div>
  <?php foreach ($adminNodes as $node) renderSidebarNode($node, $current); ?>
  <?php endif; ?>
  <?php endif; ?>

</nav>

<!-- MAIN CONTENT WRAPPER -->
<div class="main-content">

  <!-- TOPBAR -->
  <nav class="topbar">
    <div class="d-flex align-items-center gap-3">
      <button class="btn btn-sm d-lg-none" id="sidebarToggle"
        style="padding:5px 9px;background:rgba(201,168,76,0.08);border:1px solid var(--navy-border);color:var(--muted);border-radius:8px;">
        <i class="bi bi-list fs-5"></i>
      </button>
      <span class="topbar-title"><?= htmlspecialchars($pageTitle) ?></span>
    </div>

    <div class="topbar-right">
      <span id="live-clock"></span>

      <div class="dropdown">
        <button class="topbar-user-btn dropdown-toggle" data-bs-toggle="dropdown" type="button">
          <div class="topbar-avatar"><?= htmlspecialchars($initials) ?></div>
          <div class="d-none d-sm-block">
            <div class="topbar-user-name"><?= htmlspecialchars($user['name'] ?? 'User') ?></div>
            <span class="topbar-user-role"><?= htmlspecialchars($role) ?></span>
          </div>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><span class="dropdown-item-text"><?= htmlspecialchars($role) ?></span></li>
          <li><hr class="dropdown-divider"></li>
          <?php if ($isAdmin): ?>
          <li><a class="dropdown-item" href="<?= htmlspecialchars(appPath('/pages/settings.php')) ?>"><i class="bi bi-gear"></i>Settings</a></li>
          <?php endif; ?>
          <li><a class="dropdown-item text-danger" href="<?= htmlspecialchars(appPath('/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i>Sign Out</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- PAGE CONTENT -->
  <div class="content-area">

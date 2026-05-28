<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

if (!empty($_SESSION['user_id'])) {
    redirectWithContext(appPath('/pages/dashboard.php'));
}

$error = '';

if (!empty($_SESSION['login_throttle_error'])) {
    $error = $_SESSION['login_throttle_error'];
    unset($_SESSION['login_throttle_error']);
}

if (isset($_GET['reason']) && $_GET['reason'] === 'timeout') {
    $error = 'Your session expired after 60 minutes of inactivity. Please sign in again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Fix BUG-09: Only clear the display message — never the counter or lockout.
    // Clearing login_attempts on GET allowed brute-force bypass by simply
    // reloading the page between failed attempts.
    unset($_SESSION['login_throttle_error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkLoginThrottle();
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $clientSchemaOk = true;
    $clientSchemaMsg = '';

    $required = ['login_email','login_password','portal_status'];
    $found = [];
    foreach ($required as $col) {
        $r = $conn->query("SHOW COLUMNS FROM client_company LIKE '{$col}'");
        if ($r && $r->num_rows > 0) { $found[] = $col; }
        if ($r) { $r->free(); }
    }
    $missing = array_diff($required, $found);
    if (count($missing) > 0) {
        $clientSchemaOk = false;
        $clientSchemaMsg = 'Client portal is not yet set up. Please apply the database migration for client access.';
    }

    if ($email && $password) {
        $stmt = $conn->prepare(
            "SELECT em_id, first_name, last_name, em_email, em_password, em_role, status
             FROM employee WHERE em_email = ? AND status = 'ACTIVE'
             AND (employee_type IS NULL OR employee_type != 'GUARD') LIMIT 1"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // SEC-05 FIX: Always run password_verify (even on a dummy hash when user not found)
        // so the response time is the same whether the email exists or not.
        // This prevents timing-based email enumeration.
        $dummyHash = '$2y$10$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ012345';
        $hashToVerify = $row ? $row['em_password'] : $dummyHash;
        $passwordOk   = password_verify($password, $hashToVerify);

        if ($row && $passwordOk) {
            clearLoginThrottle();
            setAuthenticatedUser($row['em_id'], [
                'id'    => $row['em_id'],
                'name'  => $row['first_name'] . ' ' . $row['last_name'],
                'email' => $row['em_email'],
                'role'  => $row['em_role'],
            ]);
            redirectWithContext(appPath('/pages/dashboard.php'));
        }

        if ($clientSchemaOk) {
            $clientStmt = $conn->prepare(
                "SELECT id, company_name, login_email, login_password, portal_status, status
                 FROM client_company
                 WHERE login_email = ? AND status = 'ACTIVE' AND portal_status = 'ACTIVE'
                 LIMIT 1"
            );
            $clientStmt->bind_param('s', $email);
            $clientStmt->execute();
            $clientRow = $clientStmt->get_result()->fetch_assoc();
            $clientStmt->close();

            $clientHashToVerify = $clientRow ? ($clientRow['login_password'] ?? '') : $dummyHash;
            $clientPasswordOk   = password_verify($password, $clientHashToVerify);

            if ($clientRow && $clientPasswordOk) {
                clearLoginThrottle();
                setAuthenticatedUser('CLIENT-' . $clientRow['id'], [
                    'id'        => 'CLIENT-' . $clientRow['id'],
                    'client_id' => (int)$clientRow['id'],
                    'name'      => $clientRow['company_name'],
                    'email'     => $clientRow['login_email'],
                    'role'      => 'CLIENT',
                ]);
                redirectWithContext(appPath('/pages/attendance.php'), ['tab' => 'tab-client-today']);
            }
        }

        if (!$row && !$clientSchemaOk) {
            recordLoginFailure();
            $error = $clientSchemaMsg;
        } else {
            recordLoginFailure();
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In — SCUD IMS</title>
<meta name="app-base" content="<?= htmlspecialchars(appBasePath()) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(appPath('/assets/css/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(appPath('/assets/css/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(appPath('/assets/css/style.css')) ?>">
<style>
@font-face {
  font-display: block;
  font-family: bootstrap-icons;
  src:
    url("<?= htmlspecialchars(appPath('/assets/fonts/bootstrap-icons/bootstrap-icons.woff2')) ?>?dd67030699838ea613ee6dbda90effa6") format("woff2"),
    url("<?= htmlspecialchars(appPath('/assets/fonts/bootstrap-icons/bootstrap-icons.woff')) ?>?dd67030699838ea613ee6dbda90effa6") format("woff");
}
</style>
</head>
<body>

<div class="login-page">

  <!-- LEFT HERO -->
  <div class="login-hero">
    <div class="login-hero-bg"></div>
    <div class="login-hero-gradient"></div>
    <div class="login-hero-content">
      <div class="login-hero-tag">
        <i class="bi bi-patch-check-fill"></i> Trusted Since 1995
      </div>
      <h1 class="login-hero-title">
        Professional Security<br>Management System
      </h1>
      <p class="login-hero-sub">
        Streamlining guard deployment, attendance, payroll, and operations
        for SCUD Investigation and Security Agency.
      </p>
      <div class="login-stats">
        <div class="login-stat-item">
          <span class="login-stat-num">500+</span>
          <span class="login-stat-lbl">Guards</span>
        </div>
        <div class="login-stat-item">
          <span class="login-stat-num">30+</span>
          <span class="login-stat-lbl">Client Sites</span>
        </div>
        <div class="login-stat-item">
          <span class="login-stat-num">ISO 9001</span>
          <span class="login-stat-lbl">Certified</span>
        </div>
      </div>
    </div>
  </div>

  <!-- RIGHT PANEL -->
  <div class="login-panel">

    <div class="login-brand-icon"><img src="<?= htmlspecialchars(appPath('/logo.png')) ?>" alt="SCUD Logo" style="width:72px;height:72px;object-fit:contain;"></div>
    <div class="login-brand-name">SCUD IMS</div>
    <div class="login-brand-sub">Investigation &amp; Security Agency</div>

    <?php if ($error): ?>
    <div class="login-error" style="width:100%">
      <i class="bi bi-exclamation-circle-fill"></i>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form class="login-form" method="POST">
      <input type="hidden" name="ctx" id="login-ctx" value="<?= htmlspecialchars(currentContextToken()) ?>">
      <div class="login-form-group">
        <label>Email Address</label>
        <div class="login-input-wrap">
          <i class="bi bi-envelope"></i>
          <input type="email" name="email" placeholder="you@company.com"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
        </div>
      </div>
      <div class="login-form-group">
        <label>Password</label>
        <div class="login-input-wrap">
          <i class="bi bi-lock"></i>
          <input type="password" name="password" placeholder="••••••••" required>
        </div>
      </div>
      <button type="submit" class="login-btn">
        <i class="bi bi-box-arrow-in-right"></i> Sign In
      </button>
    </form>

    <p class="login-footer">
      © <?= date('Y') ?> SCUD Investigation and Security Agency, Inc.
    </p>

  </div>
</div>

<script src="<?= htmlspecialchars(appPath('/assets/js/bootstrap.bundle.min.js')) ?>"></script>
<script>
(function () {
  const key = 'scud_tab_ctx';
  let token = '';
  try {
    token = sessionStorage.getItem(key) || '';
  } catch (e) {}
  if (!token) {
    token = (window.crypto && typeof window.crypto.randomUUID === 'function')
      ? window.crypto.randomUUID()
      : ('ctx_' + Math.random().toString(36).slice(2) + Date.now().toString(36));
    try { sessionStorage.setItem(key, token); } catch (e) {}
  }

  const url = new URL(window.location.href);
  if (url.searchParams.get('ctx') !== token) {
    url.searchParams.set('ctx', token);
    window.history.replaceState({}, '', url);
  }
  const ctxField = document.getElementById('login-ctx');
  if (ctxField) ctxField.value = token;
})();
</script>
</body>
</html>

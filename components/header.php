<?php
// components/header.php
$user      = currentUser();
$pageTitle = $pageTitle ?? 'SCUD System';
$initials  = strtoupper(substr($user['name'] ?? 'U', 0, 1));
$role      = $user['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> — SCUD IMS</title>
<meta name="csrf-token" content="<?= htmlspecialchars(csrfToken()) ?>">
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
<?php if (!empty($extraHeadScripts)) echo $extraHeadScripts; ?>
</head>
<body>
<div class="app">

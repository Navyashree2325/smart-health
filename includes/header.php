<?php
// Shared HTML header & role-aware navigation bar.
// Expects $pageTitle (optional) to be set before including.
$pageTitle = $pageTitle ?? APP_TITLE;
$currentPage = basename($_SERVER['PHP_SELF']);
$user = current_user();
$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($pageTitle) ?> — <?= h(APP_NAME) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
  <div class="header-inner">
    <a class="brand" href="index.php">
      <span class="brand-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
          <path d="M12 5v14M5 12h14"/>
        </svg>
      </span>
      <span><?= h(APP_NAME) ?></span>
    </a>

    <nav class="site-nav" id="siteNav">
      <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
      <a href="camps.php" class="<?= $currentPage === 'camps.php' ? 'active' : '' ?>">Health Camps</a>
      <?php if ($user): ?>
        <a href="<?= h(dashboard_url()) ?>" class="<?= in_array($currentPage, ['admin.php', 'doctor.php', 'patient.php'], true) ? 'active' : '' ?>">
          <?= ucfirst(h($user['role'])) ?> Dashboard
        </a>
        <span class="nav-user">
          <span class="role-dot role-<?= h($user['role']) ?>"></span>
          <?= h($user['name']) ?>
        </span>
        <a href="logout.php" class="nav-btn nav-btn-outline">Logout</a>
      <?php else: ?>
        <a href="login.php" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">Login</a>
        <a href="register.php" class="nav-btn">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main class="container">
  <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="alert">
      <?= h($flash['message']) ?>
    </div>
  <?php endif; ?>

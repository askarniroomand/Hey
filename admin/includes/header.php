<?php
/** @var string $pageTitle */
$pageTitle = $pageTitle ?? 'داشبورد';
$admin = admin_user();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= e(ADMIN_TITLE) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/admin.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="admin-body">
<div class="d-flex" id="wrapper">
  <?php require __DIR__ . '/sidebar.php'; ?>
  <div id="page-content" class="flex-grow-1">
    <nav class="navbar navbar-expand topbar px-3 py-2 border-bottom bg-white sticky-top">
      <button class="btn btn-link d-lg-none" id="sidebarToggle" type="button"><i class="bi bi-list fs-4"></i></button>
      <div class="ms-auto d-flex align-items-center gap-3">
        <span class="text-muted small d-none d-md-inline">دستیار: <strong class="text-primary">DevDasht AI</strong></span>
        <div class="dropdown">
          <a class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" href="#" data-bs-toggle="dropdown">
            <div class="avatar-circle"><?= e(mb_substr($admin['full_name'] ?? 'م', 0, 1)) ?></div>
            <span class="me-2 small"><?= e($admin['full_name'] ?? '') ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-start">
            <li><span class="dropdown-item-text small text-muted"><?= e($admin['role_name'] ?? '') ?></span></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="logout.php">خروج</a></li>
          </ul>
        </div>
      </div>
    </nav>
    <main class="p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h4 mb-0 fw-bold"><?= e($pageTitle) ?></h1>
      </div>

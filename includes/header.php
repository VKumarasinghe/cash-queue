<?php
// Usage: $pageTitle = '...'; $active = 'transactions'; $public = true|false; require header.php
$pageTitle = $pageTitle ?? APP_NAME;
$public = $public ?? false;
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
  <link rel="icon" href="<?= url('assets/images/logo.svg') ?>" type="image/svg+xml">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="<?= $public ? 'public-page' : 'app-page' ?>">
<?php if (!$public): require __DIR__ . '/sidebar.php'; ?>
<div class="main-wrap">
  <header class="topbar">
    <button class="btn btn-light d-lg-none" id="sidebarToggle" type="button"><i class="bi bi-list fs-4"></i></button>
    <div>
      <h1 class="page-title"><?= e($pageTitle) ?></h1>
    </div>
    <div class="ms-auto d-flex align-items-center gap-3">
      <span class="text-muted small d-none d-md-inline"><i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y') ?></span>
      <div class="dropdown">
        <a href="#" class="user-chip dropdown-toggle" data-bs-toggle="dropdown">
          <span class="avatar"><?= e(strtoupper(substr(current_user()['full_name'], 0, 1))) ?></span>
          <span class="d-none d-md-inline"><?= e(current_user()['full_name']) ?></span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
          <li><a class="dropdown-item" href="<?= url('profile.php') ?>"><i class="bi bi-person me-2"></i>Profile</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </header>
  <main class="content">
    <?php require __DIR__ . '/flash.php'; ?>
<?php endif; ?>

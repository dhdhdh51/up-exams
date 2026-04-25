<?php
$adminUser  = Auth::user();
$darkMode   = $adminUser['dark_mode'] ?? 0;
$adminPages = [
    'index'     => ['icon'=>'speedometer2',     'label'=>'Dashboard'],
    'questions' => ['icon'=>'question-circle',   'label'=>'Questions'],
    'tests'     => ['icon'=>'clipboard-check',   'label'=>'Tests'],
    'users'     => ['icon'=>'people',            'label'=>'Users'],
    'upload'    => ['icon'=>'cloud-upload',      'label'=>'CSV Upload'],
    'reports'   => ['icon'=>'bar-chart-line',    'label'=>'Reports'],
    'settings'  => ['icon'=>'gear',              'label'=>'Settings'],
];
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= $darkMode ? 'dark' : 'light' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title><?= e($adminPageTitle ?? 'Admin') ?> | UP Exams Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= APP_VERSION ?>">
  <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>?v=<?= APP_VERSION ?>">
  <?= $adminExtraHead ?? '' ?>
</head>
<body class="admin-body <?= $darkMode ? 'dark-mode' : '' ?>">

<!-- Sidebar -->
<div class="admin-sidebar" id="adminSidebar">
  <div class="admin-sidebar-header">
    <a href="<?= url('admin/') ?>" class="admin-brand">
      <i class="bi bi-mortarboard-fill text-accent"></i>
      <span class="fw-800">UP<span class="text-accent">Exams</span></span>
      <span class="badge badge-admin ms-1">Admin</span>
    </a>
  </div>
  <nav class="admin-nav">
    <?php foreach ($adminPages as $page => $info): ?>
    <a href="<?= url('admin/' . $page . '.php') ?>"
       class="admin-nav-link <?= $currentPage === $page ? 'active' : '' ?>">
      <i class="bi bi-<?= $info['icon'] ?>"></i>
      <span><?= $info['label'] ?></span>
    </a>
    <?php endforeach; ?>
  </nav>
  <div class="admin-sidebar-footer">
    <a href="<?= url() ?>" target="_blank" class="admin-nav-link">
      <i class="bi bi-box-arrow-up-right"></i><span>View Site</span>
    </a>
    <a href="<?= url('api/auth.php?action=logout') ?>" class="admin-nav-link text-danger">
      <i class="bi bi-box-arrow-right"></i><span>Logout</span>
    </a>
  </div>
</div>

<!-- Main Content -->
<div class="admin-main">
  <!-- Topbar -->
  <div class="admin-topbar">
    <button class="btn btn-icon btn-ghost" id="sidebarToggle">
      <i class="bi bi-list fs-5"></i>
    </button>
    <div class="admin-topbar-title fw-600 d-none d-md-block">
      <?= e($adminPageTitle ?? 'Dashboard') ?>
    </div>
    <div class="ms-auto d-flex align-items-center gap-3">
      <span class="text-muted small d-none d-md-block">
        <?= date('d M Y, H:i') ?>
      </span>
      <div class="dropdown">
        <button class="btn d-flex align-items-center gap-2 user-menu-btn" data-bs-toggle="dropdown">
          <img src="<?= avatarUrl($adminUser['avatar'] ?? null, $adminUser['name']) ?>"
               class="rounded-circle" width="32" height="32" style="object-fit:cover">
          <span class="d-none d-md-block small fw-500"><?= e($adminUser['name']) ?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="<?= url('profile.php') ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
          <li><a class="dropdown-item" href="<?= url('admin/settings.php') ?>"><i class="bi bi-gear me-2"></i>Settings</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="<?= url('api/auth.php?action=logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </div>

  <!-- Flash -->
  <div class="px-4 pt-3">
    <?= renderFlash() ?>
  </div>

  <!-- Page content starts here -->
  <div class="admin-content p-4">

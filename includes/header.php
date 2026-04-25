<?php
// Shared public header
$flashHtml = renderFlash();
$user      = Auth::user();
$darkMode  = $user['dark_mode'] ?? 0;
$langPref  = $user['lang_pref'] ?? 'en';
$categories = DB::query("SELECT * FROM categories WHERE status=1 ORDER BY sort_order");
$currentUrl = $_SERVER['REQUEST_URI'] ?? '/';
?>
<!DOCTYPE html>
<html lang="<?= $langPref ?>" data-bs-theme="<?= $darkMode ? 'dark' : 'light' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e($metaDesc ?? 'Free & Premium Mock Tests for UP Home Guard & SSC GD - Practice with 200+ tests, detailed analytics, and bilingual questions.') ?>">
  <meta name="keywords" content="UP Home Guard Mock Test, SSC GD Mock Test, Free Online Test, Competitive Exam Preparation">
  <meta name="robots" content="index,follow">
  <meta property="og:title" content="<?= e($pageTitle ?? APP_NAME) ?>">
  <meta property="og:description" content="India's Best Mock Test Platform">
  <meta property="og:type" content="website">
  <title><?= e($pageTitle ?? APP_NAME) ?> | <?= e(APP_NAME) ?></title>

  <!-- Bootstrap 5.3 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
  <!-- App CSS -->
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= APP_VERSION ?>">
  <?= $extraHead ?? '' ?>
</head>
<body class="<?= $darkMode ? 'dark-mode' : '' ?>">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-main sticky-top" id="mainNav">
  <div class="container-xl">
    <!-- Brand -->
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url() ?>">
      <div class="brand-icon">
        <i class="bi bi-mortarboard-fill"></i>
      </div>
      <div class="brand-text">
        <span class="brand-name">UP<span class="text-accent">Exams</span></span>
      </div>
    </a>

    <!-- Mobile toggle -->
    <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMain">
      <!-- Main nav -->
      <ul class="navbar-nav mx-auto gap-1">
        <li class="nav-item">
          <a class="nav-link <?= $currentUrl === '/' || str_contains($currentUrl,'index') ? 'active' : '' ?>" href="<?= url() ?>">Home</a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Exams</a>
          <ul class="dropdown-menu dropdown-menu-modern">
            <?php foreach ($categories as $cat): ?>
            <li>
              <a class="dropdown-item" href="<?= url('exams.php?category=' . $cat['id']) ?>">
                <i class="bi <?= e($cat['icon']) ?>" style="color:<?= e($cat['color']) ?>"></i>
                <?= e($cat['name']) ?>
              </a>
            </li>
            <?php endforeach; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= url('exams.php') ?>">All Tests</a></li>
          </ul>
        </li>
        <?php if (ENABLE_LEADERBOARD): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?= url('leaderboard.php') ?>">Leaderboard</a>
        </li>
        <?php endif; ?>
        <?php if (ENABLE_DAILY_QUIZ && Auth::check()): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?= url('daily-quiz.php') ?>">
            <i class="bi bi-lightning-charge-fill text-warning"></i> Daily Quiz
          </a>
        </li>
        <?php endif; ?>
      </ul>

      <!-- Right actions -->
      <div class="d-flex align-items-center gap-2">
        <!-- Dark mode toggle -->
        <button class="btn btn-icon btn-ghost" id="themeToggle" title="Toggle theme">
          <i class="bi <?= $darkMode ? 'bi-sun-fill' : 'bi-moon-fill' ?>"></i>
        </button>

        <?php if (Auth::check()): ?>
        <!-- Notifications -->
        <div class="dropdown">
          <button class="btn btn-icon btn-ghost position-relative" data-bs-toggle="dropdown" id="notifBtn">
            <i class="bi bi-bell-fill"></i>
            <span class="notif-dot d-none" id="notifDot"></span>
          </button>
          <div class="dropdown-menu dropdown-menu-end notif-dropdown p-0" id="notifDropdown">
            <div class="notif-header p-3 border-bottom">
              <h6 class="mb-0 fw-600">Notifications</h6>
            </div>
            <div id="notifList" class="notif-list">
              <div class="text-center text-muted py-4 px-3 small">No notifications yet</div>
            </div>
          </div>
        </div>

        <!-- User menu -->
        <div class="dropdown">
          <button class="btn d-flex align-items-center gap-2 user-menu-btn" data-bs-toggle="dropdown">
            <img src="<?= avatarUrl($user['avatar'] ?? null, $user['name']) ?>"
                 class="rounded-circle" width="32" height="32" alt="avatar" style="object-fit:cover;">
            <span class="d-none d-lg-block fw-500 small"><?= e($user['name']) ?></span>
            <i class="bi bi-chevron-down small"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end dropdown-menu-modern">
            <li>
              <div class="px-3 py-2 border-bottom">
                <div class="fw-600 small"><?= e($user['name']) ?></div>
                <div class="text-muted" style="font-size:11px"><?= e($user['email']) ?></div>
                <?php if (Auth::isPremium()): ?>
                <span class="badge badge-premium mt-1">Premium</span>
                <?php endif; ?>
              </div>
            </li>
            <li><a class="dropdown-item" href="<?= url('dashboard.php') ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a class="dropdown-item" href="<?= url('profile.php') ?>"><i class="bi bi-person"></i> Profile</a></li>
            <li><a class="dropdown-item" href="<?= url('bookmarks.php') ?>"><i class="bi bi-bookmark"></i> Bookmarks</a></li>
            <li><a class="dropdown-item" href="<?= url('notes.php') ?>"><i class="bi bi-journal-text"></i> Notes</a></li>
            <?php if (Auth::isAdmin()): ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-primary" href="<?= url('admin/') ?>"><i class="bi bi-gear"></i> Admin Panel</a></li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li>
              <a class="dropdown-item text-danger" href="<?= url('api/auth.php?action=logout') ?>">
                <i class="bi bi-box-arrow-right"></i> Logout
              </a>
            </li>
          </ul>
        </div>
        <?php else: ?>
        <a href="<?= url('login.php') ?>" class="btn btn-outline-primary btn-sm fw-500">Login</a>
        <a href="<?= url('register.php') ?>" class="btn btn-primary btn-sm fw-600">Sign Up Free</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<!-- Flash messages -->
<div class="container-xl mt-3" id="flashContainer">
  <?= $flashHtml ?>
</div>

<main>

<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();
Auth::requireAuth();

$userId = Auth::id();
$user   = Auth::user();
$tab    = $_GET['tab'] ?? 'profile';
$error  = $success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    CSRF::requireValid();

    if ($_POST['action'] === 'update_profile') {
        $name     = sanitize($_POST['name'] ?? '');
        $phone    = sanitize($_POST['phone'] ?? '');
        $langPref = in_array($_POST['lang_pref'] ?? '', ['en','hi']) ? $_POST['lang_pref'] : 'en';
        $darkMode = isset($_POST['dark_mode']) ? 1 : 0;

        if (!$name) { $error = 'Name is required.'; }
        else {
            DB::execute(
                "UPDATE users SET name=?,phone=?,lang_pref=?,dark_mode=? WHERE id=?",
                [$name, $phone, $langPref, $darkMode, $userId]
            );
            Auth::refreshUser();
            $success = 'Profile updated successfully.';
        }
    } elseif ($_POST['action'] === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!$user['password']) {
            $error = 'This account uses Google login. Password cannot be changed here.';
        } elseif (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (!validatePassword($new)) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            DB::execute("UPDATE users SET password=? WHERE id=?", [$hash, $userId]);
            $success = 'Password changed successfully.';
        }
    } elseif ($_POST['action'] === 'upload_avatar' && isset($_FILES['avatar'])) {
        $file    = $_FILES['avatar'];
        $allowed = ['image/jpeg','image/png','image/webp'];
        if (!in_array($file['type'], $allowed)) {
            $error = 'Only JPG, PNG, and WebP images allowed.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $error = 'Image must be under 2MB.';
        } else {
            $ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
            $name = 'avatar_' . $userId . '_' . time() . '.' . strtolower($ext);
            if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . '/avatars/' . $name)) {
                DB::execute("UPDATE users SET avatar=? WHERE id=?", [$name, $userId]);
                Auth::refreshUser();
                $success = 'Avatar updated successfully.';
            } else {
                $error = 'Failed to upload image.';
            }
        }
    }
}

$user = Auth::user(); // refresh

// History
$history = DB::query(
    "SELECT a.*,t.title,t.total_questions,c.name AS cat_name,c.color AS cat_color,
     r.score,r.total_marks,r.correct,r.wrong,r.accuracy,r.rank_in_test
     FROM attempts a
     JOIN tests t ON t.id=a.test_id
     JOIN categories c ON c.id=t.category_id
     LEFT JOIN results r ON r.attempt_id=a.id
     WHERE a.user_id=? AND a.status='completed'
     ORDER BY a.completed_at DESC LIMIT 30",
    [$userId]
);

$pageTitle = 'My Profile';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
  <div class="row g-4">
    <!-- Left: Profile Card -->
    <div class="col-lg-3">
      <div class="card border-0 shadow-sm p-4 text-center sticky-top" style="top:80px">
        <!-- Avatar -->
        <form method="POST" enctype="multipart/form-data" class="position-relative mb-3">
          <?= CSRF::field() ?>
          <input type="hidden" name="action" value="upload_avatar">
          <div class="position-relative d-inline-block">
            <img src="<?= avatarUrl($user['avatar'] ?? null, $user['name']) ?>"
                 class="rounded-circle border border-4" style="border-color:var(--accent)!important;width:96px;height:96px;object-fit:cover"
                 id="avatarPreview">
            <label class="avatar-edit-btn" title="Change avatar">
              <i class="bi bi-camera-fill"></i>
              <input type="file" name="avatar" accept="image/*" class="d-none"
                     onchange="previewAvatar(this);this.form.submit()">
            </label>
          </div>
        </form>
        <h5 class="fw-700 mb-1"><?= e($user['name']) ?></h5>
        <div class="text-muted small mb-2"><?= e($user['email']) ?></div>
        <?php if (Auth::isPremium()): ?>
        <span class="badge badge-premium mb-3">Premium Member</span>
        <?php else: ?>
        <a href="#" class="btn btn-sm btn-outline-warning mb-3 fw-600">Upgrade to Premium</a>
        <?php endif; ?>
        <div class="text-muted small">Member since <?= date('M Y', strtotime($user['created_at'])) ?></div>

        <!-- Nav links -->
        <div class="d-flex flex-column gap-1 mt-4 text-start">
          <a href="?tab=profile" class="profile-nav-link <?= $tab==='profile' ? 'active' : '' ?>">
            <i class="bi bi-person"></i> My Profile
          </a>
          <a href="?tab=history" class="profile-nav-link <?= $tab==='history' ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> Test History
          </a>
          <a href="?tab=security" class="profile-nav-link <?= $tab==='security' ? 'active' : '' ?>">
            <i class="bi bi-shield-lock"></i> Security
          </a>
        </div>
      </div>
    </div>

    <!-- Right: Content -->
    <div class="col-lg-9">
      <?php if ($error): ?>
      <div class="alert alert-danger py-2"><?= e($error) ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
      <div class="alert alert-success py-2"><?= e($success) ?></div>
      <?php endif; ?>

      <?php if ($tab === 'profile'): ?>
      <div class="card border-0 shadow-sm p-4">
        <h5 class="fw-700 mb-4">Personal Information</h5>
        <form method="POST">
          <?= CSRF::field() ?>
          <input type="hidden" name="action" value="update_profile">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-500">Full Name</label>
              <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-500">Email <span class="badge bg-success-soft text-success ms-1">Verified</span></label>
              <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-500">Phone Number</label>
              <input type="tel" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" placeholder="Optional">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-500">Language Preference</label>
              <select name="lang_pref" class="form-select">
                <option value="en" <?= $user['lang_pref']==='en' ? 'selected' : '' ?>>English</option>
                <option value="hi" <?= $user['lang_pref']==='hi' ? 'selected' : '' ?>>हिन्दी</option>
              </select>
            </div>
            <div class="col-12">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="dark_mode" id="darkModeSwitch"
                       <?= $user['dark_mode'] ? 'checked' : '' ?>>
                <label class="form-check-label fw-500" for="darkModeSwitch">Dark Mode</label>
              </div>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-primary fw-600">Save Changes</button>
            </div>
          </div>
        </form>
      </div>

      <?php elseif ($tab === 'history'): ?>
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0 p-4">
          <h5 class="fw-700 mb-0">Test History</h5>
        </div>
        <div class="card-body px-4 pb-4">
          <?php if (empty($history)): ?>
          <div class="text-center py-5">
            <i class="bi bi-clipboard-x text-muted" style="font-size:3rem"></i>
            <p class="text-muted mt-2">No tests completed yet. <a href="<?= url('exams.php') ?>">Start practicing!</a></p>
          </div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead>
                <tr class="text-muted small">
                  <th>Test</th>
                  <th>Score</th>
                  <th>Accuracy</th>
                  <th>Rank</th>
                  <th>Date</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($history as $h): ?>
                <tr>
                  <td>
                    <div class="fw-500 small"><?= e(truncate($h['title'], 35)) ?></div>
                    <span class="badge" style="background:<?= e($h['cat_color']) ?>22;color:<?= e($h['cat_color']) ?>;font-size:10px">
                      <?= e($h['cat_name']) ?>
                    </span>
                  </td>
                  <td class="fw-700"><?= formatScore((float)($h['score'] ?? 0)) ?>/<?= formatScore((float)$h['total_marks']) ?></td>
                  <td>
                    <div class="d-flex align-items-center gap-1">
                      <div class="progress" style="width:50px;height:5px">
                        <div class="progress-bar" style="width:<?= $h['accuracy'] ?? 0 ?>%"></div>
                      </div>
                      <small><?= $h['accuracy'] ?? 0 ?>%</small>
                    </div>
                  </td>
                  <td><span class="fw-600">#<?= $h['rank_in_test'] ?? '–' ?></span></td>
                  <td><small class="text-muted"><?= date('d M Y', strtotime($h['completed_at'])) ?></small></td>
                  <td>
                    <a href="<?= url('result.php?attempt=' . $h['id']) ?>"
                       class="btn btn-outline-primary btn-xs">Analysis</a>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <?php elseif ($tab === 'security'): ?>
      <div class="card border-0 shadow-sm p-4">
        <h5 class="fw-700 mb-4">Change Password</h5>
        <?php if (!$user['password']): ?>
        <div class="alert alert-info">
          This account uses Google login. You cannot set a password here.
        </div>
        <?php else: ?>
        <form method="POST">
          <?= CSRF::field() ?>
          <input type="hidden" name="action" value="change_password">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-500">Current Password</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-500">New Password</label>
              <input type="password" name="new_password" class="form-control" required minlength="8">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-500">Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-primary fw-600">Update Password</button>
            </div>
          </div>
        </form>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'JS'
<script>
function previewAvatar(input) {
  if (input.files?.[0]) {
    const reader = new FileReader();
    reader.onload = e => document.getElementById('avatarPreview').src = e.target.result;
    reader.readAsDataURL(input.files[0]);
  }
}
</script>
JS;
include __DIR__ . '/includes/footer.php';
?>

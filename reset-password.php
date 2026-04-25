<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();

$token = trim($_GET['token'] ?? '');
$error = $success = '';

$resetRow = $token ? DB::queryOne(
    "SELECT * FROM password_resets WHERE token=? AND used=0 AND expires_at > NOW() LIMIT 1",
    [$token]
) : null;

if (!$token || !$resetRow) {
    $error = 'This reset link is invalid or has expired.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetRow) {
    CSRF::requireValid();
    $pass    = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    if (!validatePassword($pass)) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($pass !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        DB::execute("UPDATE users SET password=?, status='active' WHERE email=?", [$hash, $resetRow['email']]);
        DB::execute("UPDATE password_resets SET used=1 WHERE token=?", [$token]);
        $success = 'Password updated successfully. You can now login.';
    }
}

$pageTitle = 'Reset Password';
include __DIR__ . '/includes/header.php';
?>

<section class="auth-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-9 col-lg-5 col-xl-4">
        <div class="text-center mb-4">
          <div class="auth-logo mx-auto mb-3"><i class="bi bi-mortarboard-fill"></i></div>
          <h2 class="fw-800 mb-1">Create new password</h2>
          <p class="text-muted">Make sure it's at least 8 characters</p>
        </div>
        <div class="auth-card card border-0 shadow-sm p-4 p-md-5">
          <?php if ($success): ?>
            <div class="text-center">
              <i class="bi bi-check-circle-fill text-success" style="font-size:3rem"></i>
              <h5 class="fw-700 mt-3 mb-2">Password Updated!</h5>
              <p class="text-muted mb-4"><?= e($success) ?></p>
              <a href="<?= url('login.php') ?>" class="btn btn-primary fw-600">Login Now</a>
            </div>
          <?php elseif ($error && !$resetRow): ?>
            <div class="text-center">
              <i class="bi bi-exclamation-circle-fill text-danger" style="font-size:3rem"></i>
              <h5 class="fw-700 mt-3 mb-2">Link Expired</h5>
              <p class="text-muted mb-4"><?= e($error) ?></p>
              <a href="<?= url('forgot-password.php') ?>" class="btn btn-primary fw-600">Request New Link</a>
            </div>
          <?php else: ?>
            <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST">
              <?= CSRF::field() ?>
              <div class="mb-3">
                <label class="form-label fw-500">New Password</label>
                <div class="input-group-icon">
                  <i class="bi bi-lock"></i>
                  <input type="password" name="password" class="form-control form-control-lg"
                         placeholder="Min. 8 characters" id="passwordField" required autofocus>
                  <button type="button" class="btn-eye" onclick="togglePass('passwordField',this)">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
              </div>
              <div class="mb-4">
                <label class="form-label fw-500">Confirm New Password</label>
                <div class="input-group-icon">
                  <i class="bi bi-lock-fill"></i>
                  <input type="password" name="confirm" class="form-control form-control-lg"
                         placeholder="Repeat new password" id="confirmField" required>
                </div>
              </div>
              <button type="submit" class="btn btn-primary btn-lg w-100 fw-600">
                <i class="bi bi-check-lg me-2"></i>Update Password
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
$extraScripts = <<<'JS'
<script>
function togglePass(id, btn) {
  const f = document.getElementById(id);
  f.type = f.type === 'password' ? 'text' : 'password';
  btn.querySelector('i').className = f.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
</script>
JS;
include __DIR__ . '/includes/footer.php';
?>

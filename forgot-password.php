<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();

if (Auth::check()) redirect(url('dashboard.php'));

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::requireValid();
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!validateEmail($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        $user = DB::queryOne("SELECT id,name,email FROM users WHERE email=?", [$email]);
        if ($user) {
            // Expire old tokens
            DB::execute("UPDATE password_resets SET used=1 WHERE email=? AND used=0", [$email]);
            $token = Auth::generateToken();
            DB::execute(
                "INSERT INTO password_resets (email,token,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR))",
                [$email, $token]
            );
            Mailer::sendPasswordReset($email, $user['name'], $token);
        }
        // Always show success (don't reveal if email exists)
        $success = 'If that email is registered, you will receive a password reset link shortly.';
    }
}

$pageTitle = 'Forgot Password';
include __DIR__ . '/includes/header.php';
?>

<section class="auth-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-9 col-lg-5 col-xl-4">
        <div class="text-center mb-4">
          <div class="auth-logo mx-auto mb-3"><i class="bi bi-mortarboard-fill"></i></div>
          <h2 class="fw-800 mb-1">Reset your password</h2>
          <p class="text-muted">Enter your email and we'll send you a reset link</p>
        </div>
        <div class="auth-card card border-0 shadow-sm p-4 p-md-5">
          <?php if ($success): ?>
            <div class="text-center">
              <i class="bi bi-envelope-check-fill text-success" style="font-size:3rem"></i>
              <h5 class="fw-700 mt-3 mb-2">Email Sent!</h5>
              <p class="text-muted mb-4"><?= e($success) ?></p>
              <a href="<?= url('login.php') ?>" class="btn btn-primary fw-600">Back to Login</a>
            </div>
          <?php else: ?>
            <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST">
              <?= CSRF::field() ?>
              <div class="mb-4">
                <label class="form-label fw-500">Email Address</label>
                <div class="input-group-icon">
                  <i class="bi bi-envelope"></i>
                  <input type="email" name="email" class="form-control form-control-lg"
                         placeholder="you@example.com"
                         value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
                </div>
              </div>
              <button type="submit" class="btn btn-primary btn-lg w-100 fw-600">
                <i class="bi bi-send me-2"></i>Send Reset Link
              </button>
            </form>
            <div class="text-center mt-3">
              <a href="<?= url('login.php') ?>" class="small text-muted">← Back to Login</a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

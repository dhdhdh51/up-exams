<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();

$token = trim($_GET['token'] ?? '');
$ok    = false;

if ($token) {
    $row = DB::queryOne(
        "SELECT ev.*,u.name,u.email FROM email_verifications ev
         JOIN users u ON u.id=ev.user_id
         WHERE ev.token=? AND ev.expires_at > NOW() LIMIT 1",
        [$token]
    );
    if ($row) {
        DB::execute("UPDATE users SET email_verified=1, status='active' WHERE id=?", [$row['user_id']]);
        DB::execute("DELETE FROM email_verifications WHERE user_id=?", [$row['user_id']]);
        $ok = true;
    }
}

$pageTitle = 'Email Verified';
include __DIR__ . '/includes/header.php';
?>

<section class="auth-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-6 col-lg-5">
        <div class="auth-card card border-0 shadow-sm p-5 text-center">
          <?php if ($ok): ?>
            <div class="mb-4">
              <div class="success-anim mx-auto mb-3">
                <i class="bi bi-patch-check-fill text-success" style="font-size:4rem"></i>
              </div>
              <h3 class="fw-800 mb-2">Email Verified!</h3>
              <p class="text-muted mb-4">Your account is now active. You can login and start your preparation.</p>
              <a href="<?= url('login.php') ?>" class="btn btn-primary btn-lg fw-600 px-5">
                <i class="bi bi-box-arrow-in-right me-2"></i>Login Now
              </a>
            </div>
          <?php else: ?>
            <div class="mb-4">
              <i class="bi bi-exclamation-circle-fill text-danger" style="font-size:4rem"></i>
              <h3 class="fw-800 mt-3 mb-2">Invalid Link</h3>
              <p class="text-muted mb-4">This verification link is invalid or has expired. Please register again or request a new link.</p>
              <a href="<?= url('register.php') ?>" class="btn btn-primary fw-600 px-5">Register Again</a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

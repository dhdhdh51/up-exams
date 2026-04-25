<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();

if (Auth::check()) redirect(url('dashboard.php'));

$error    = '';
$redirect = $_GET['redirect'] ?? url('dashboard.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::requireValid();
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Email and password are required.';
    } elseif (!validateEmail($email)) {
        $error = 'Please enter a valid email.';
    } else {
        $result = Auth::attempt($email, $password);
        if (is_string($result)) {
            $error = $result;
        } else {
            Auth::login($result);
            redirect($redirect);
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>

<section class="auth-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-9 col-lg-6 col-xl-5">

        <!-- Logo -->
        <div class="text-center mb-4">
          <a href="<?= url() ?>">
            <div class="auth-logo mx-auto mb-3">
              <i class="bi bi-mortarboard-fill"></i>
            </div>
          </a>
          <h2 class="fw-800 mb-1">Welcome back</h2>
          <p class="text-muted">Login to continue your preparation</p>
        </div>

        <div class="auth-card card border-0 shadow-sm p-4 p-md-5">
          <?php if ($error): ?>
          <div class="alert alert-danger d-flex align-items-center gap-2 py-2">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span><?= e($error) ?></span>
          </div>
          <?php endif; ?>

          <!-- Google Login -->
          <?php if (ENABLE_GOOGLE_LOGIN && GOOGLE_CLIENT_ID !== 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com'): ?>
          <button class="btn btn-google w-100 mb-3 fw-500" id="googleSignIn">
            <svg class="me-2" width="18" height="18" viewBox="0 0 18 18">
              <path fill="#4285F4" d="M16.51 8H8.98v3h4.3c-.18 1-.74 1.84-1.57 2.4v2h2.54A7.93 7.93 0 0 0 17 9.5c0-.55-.05-1.08-.49-1.5z"/>
              <path fill="#34A853" d="M8.98 17c2.16 0 3.97-.72 5.3-1.94l-2.54-2a4.98 4.98 0 0 1-7.38-2.62H1.74v2.07A8 8 0 0 0 8.98 17z"/>
              <path fill="#FBBC05" d="M4.36 10.44A4.98 4.98 0 0 1 4.36 7.56V5.49H1.74a8 8 0 0 0 0 7.02l2.62-2.07z"/>
              <path fill="#EA4335" d="M8.98 3.58c1.22 0 2.31.42 3.17 1.24l2.36-2.36A8 8 0 0 0 1.74 5.49l2.62 2.07a4.99 4.99 0 0 1 4.62-4z"/>
            </svg>
            Continue with Google
          </button>
          <div class="divider-text my-3"><span>or login with email</span></div>
          <?php endif; ?>

          <!-- Email/Password Form -->
          <form method="POST" id="loginForm" novalidate>
            <?= CSRF::field() ?>
            <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

            <div class="mb-3">
              <label class="form-label fw-500">Email Address</label>
              <div class="input-group-icon">
                <i class="bi bi-envelope"></i>
                <input type="email" name="email" class="form-control form-control-lg"
                       placeholder="you@example.com"
                       value="<?= e($_POST['email'] ?? '') ?>"
                       autocomplete="email" required>
              </div>
            </div>

            <div class="mb-4">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label fw-500 mb-0">Password</label>
                <a href="<?= url('forgot-password.php') ?>" class="small text-primary">Forgot password?</a>
              </div>
              <div class="input-group-icon">
                <i class="bi bi-lock"></i>
                <input type="password" name="password" class="form-control form-control-lg"
                       placeholder="Enter your password"
                       autocomplete="current-password" id="passwordField" required>
                <button type="button" class="btn-eye" onclick="togglePass('passwordField',this)">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <div class="d-flex align-items-center gap-2 mb-4">
              <input type="checkbox" class="form-check-input" id="rememberMe" name="remember">
              <label class="form-check-label small" for="rememberMe">Remember me for 30 days</label>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 fw-600" id="loginBtn">
              <span class="btn-text">Login</span>
              <span class="btn-spinner d-none spinner-border spinner-border-sm"></span>
            </button>
          </form>
        </div>

        <p class="text-center mt-4 text-muted">
          Don't have an account?
          <a href="<?= url('register.php') ?>" class="fw-600 text-primary">Sign up free</a>
        </p>
      </div>
    </div>
  </div>
</section>

<?php
$extraScripts = <<<JS
<script src="https://accounts.google.com/gsi/client" async defer></script>
<script>
function togglePass(id, btn) {
  const f = document.getElementById(id);
  const icon = btn.querySelector('i');
  if (f.type === 'password') {
    f.type = 'text';
    icon.className = 'bi bi-eye-slash';
  } else {
    f.type = 'password';
    icon.className = 'bi bi-eye';
  }
}

document.getElementById('loginForm')?.addEventListener('submit', function() {
  document.getElementById('loginBtn').querySelector('.btn-text').classList.add('d-none');
  document.getElementById('loginBtn').querySelector('.btn-spinner').classList.remove('d-none');
  document.getElementById('loginBtn').disabled = true;
});

// Google OAuth
<?php if (ENABLE_GOOGLE_LOGIN && GOOGLE_CLIENT_ID !== 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com'): ?>
google.accounts.id.initialize({
  client_id: '<?= GOOGLE_CLIENT_ID ?>',
  callback: function(response) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = APP_URL + '/api/auth.php?action=google_login';
    const csrf = document.createElement('input');
    csrf.type = 'hidden'; csrf.name = 'csrf_token'; csrf.value = CSRF_TOKEN;
    const token = document.createElement('input');
    token.type = 'hidden'; token.name = 'credential'; token.value = response.credential;
    form.appendChild(csrf); form.appendChild(token);
    document.body.appendChild(form);
    form.submit();
  }
});
document.getElementById('googleSignIn')?.addEventListener('click', function() {
  google.accounts.id.prompt();
});
<?php endif; ?>
</script>
JS;
include __DIR__ . '/includes/footer.php';
?>

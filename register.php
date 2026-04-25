<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();

if (Auth::check()) redirect(url('dashboard.php'));

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::requireValid();
    $name     = sanitize($_POST['name'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!$name || !$email || !$password) {
        $error = 'All fields are required.';
    } elseif (strlen($name) < 2) {
        $error = 'Name must be at least 2 characters.';
    } elseif (!validateEmail($email)) {
        $error = 'Invalid email address.';
    } elseif (!validatePassword($password)) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $result = Auth::register($name, $email, $password);
        if (is_string($result)) {
            $error = $result;
        } else {
            // Send verification email
            if (ENABLE_EMAIL_VERIFY) {
                $token = Auth::generateToken();
                DB::execute(
                    "INSERT INTO email_verifications (user_id,token,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 24 HOUR))",
                    [$result, $token]
                );
                Mailer::sendVerification($email, $name, $token);
                $success = 'Registration successful! Please check your email to verify your account.';
            } else {
                $user = DB::queryOne("SELECT * FROM users WHERE id=?", [$result]);
                Auth::login($user);
                flash('success', 'Welcome to UP Exams, ' . $name . '!');
                redirect(url('dashboard.php'));
            }
        }
    }
}

$pageTitle = 'Create Free Account';
include __DIR__ . '/includes/header.php';
?>

<section class="auth-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-9 col-lg-6 col-xl-5">

        <div class="text-center mb-4">
          <a href="<?= url() ?>">
            <div class="auth-logo mx-auto mb-3"><i class="bi bi-mortarboard-fill"></i></div>
          </a>
          <h2 class="fw-800 mb-1">Create your free account</h2>
          <p class="text-muted">Join thousands of aspirants preparing smarter</p>
        </div>

        <?php if ($success): ?>
        <div class="auth-card card border-0 shadow-sm p-4 p-md-5 text-center">
          <div class="mb-3">
            <div class="success-icon-wrap mx-auto">
              <i class="bi bi-envelope-check-fill text-success fs-1"></i>
            </div>
          </div>
          <h4 class="fw-700 mb-2">Check Your Email!</h4>
          <p class="text-muted mb-4"><?= e($success) ?></p>
          <a href="<?= url('login.php') ?>" class="btn btn-primary fw-600">Go to Login</a>
        </div>
        <?php else: ?>

        <div class="auth-card card border-0 shadow-sm p-4 p-md-5">
          <?php if ($error): ?>
          <div class="alert alert-danger d-flex align-items-center gap-2 py-2">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span><?= e($error) ?></span>
          </div>
          <?php endif; ?>

          <!-- Google signup -->
          <?php if (ENABLE_GOOGLE_LOGIN && GOOGLE_CLIENT_ID !== 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com'): ?>
          <button class="btn btn-google w-100 mb-3 fw-500" id="googleSignUp">
            <svg class="me-2" width="18" height="18" viewBox="0 0 18 18">
              <path fill="#4285F4" d="M16.51 8H8.98v3h4.3c-.18 1-.74 1.84-1.57 2.4v2h2.54A7.93 7.93 0 0 0 17 9.5c0-.55-.05-1.08-.49-1.5z"/>
              <path fill="#34A853" d="M8.98 17c2.16 0 3.97-.72 5.3-1.94l-2.54-2a4.98 4.98 0 0 1-7.38-2.62H1.74v2.07A8 8 0 0 0 8.98 17z"/>
              <path fill="#FBBC05" d="M4.36 10.44A4.98 4.98 0 0 1 4.36 7.56V5.49H1.74a8 8 0 0 0 0 7.02l2.62-2.07z"/>
              <path fill="#EA4335" d="M8.98 3.58c1.22 0 2.31.42 3.17 1.24l2.36-2.36A8 8 0 0 0 1.74 5.49l2.62 2.07a4.99 4.99 0 0 1 4.62-4z"/>
            </svg>
            Sign up with Google
          </button>
          <div class="divider-text my-3"><span>or sign up with email</span></div>
          <?php endif; ?>

          <form method="POST" id="registerForm" novalidate>
            <?= CSRF::field() ?>

            <div class="mb-3">
              <label class="form-label fw-500">Full Name</label>
              <div class="input-group-icon">
                <i class="bi bi-person"></i>
                <input type="text" name="name" class="form-control form-control-lg"
                       placeholder="Your full name"
                       value="<?= e($_POST['name'] ?? '') ?>"
                       autocomplete="name" required>
              </div>
            </div>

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

            <div class="mb-3">
              <label class="form-label fw-500">Password</label>
              <div class="input-group-icon">
                <i class="bi bi-lock"></i>
                <input type="password" name="password" class="form-control form-control-lg"
                       placeholder="Min. 8 characters"
                       autocomplete="new-password" id="passwordField" required
                       oninput="checkStrength(this.value)">
                <button type="button" class="btn-eye" onclick="togglePass('passwordField',this)">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
              <div class="password-strength mt-2">
                <div class="strength-bar" id="strengthBar"></div>
              </div>
              <small class="text-muted" id="strengthText"></small>
            </div>

            <div class="mb-4">
              <label class="form-label fw-500">Confirm Password</label>
              <div class="input-group-icon">
                <i class="bi bi-lock-fill"></i>
                <input type="password" name="confirm" class="form-control form-control-lg"
                       placeholder="Repeat your password"
                       autocomplete="new-password" id="confirmField" required>
              </div>
            </div>

            <div class="mb-4">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="terms" required>
                <label class="form-check-label small" for="terms">
                  I agree to the <a href="#" class="text-primary">Terms of Service</a> and
                  <a href="#" class="text-primary">Privacy Policy</a>
                </label>
              </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 fw-600" id="registerBtn">
              <span class="btn-text"><i class="bi bi-rocket-takeoff-fill me-2"></i>Create Free Account</span>
              <span class="btn-spinner d-none spinner-border spinner-border-sm"></span>
            </button>
          </form>
        </div>

        <p class="text-center mt-4 text-muted">
          Already have an account?
          <a href="<?= url('login.php') ?>" class="fw-600 text-primary">Login</a>
        </p>
        <?php endif; ?>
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

function checkStrength(val) {
  const bar  = document.getElementById('strengthBar');
  const text = document.getElementById('strengthText');
  let score  = 0;
  if (val.length >= 8) score++;
  if (/[A-Z]/.test(val)) score++;
  if (/[0-9]/.test(val)) score++;
  if (/[^A-Za-z0-9]/.test(val)) score++;
  const levels = ['','Weak','Fair','Good','Strong'];
  const colors = ['','#ef4444','#f97316','#eab308','#22c55e'];
  bar.style.width = (score * 25) + '%';
  bar.style.background = colors[score] || '';
  text.textContent = levels[score] || '';
  text.style.color = colors[score] || '';
}

document.getElementById('registerForm')?.addEventListener('submit', function(e) {
  const p = document.getElementById('passwordField').value;
  const c = document.getElementById('confirmField').value;
  if (p !== c) { e.preventDefault(); alert('Passwords do not match.'); return; }
  document.getElementById('registerBtn').querySelector('.btn-text').classList.add('d-none');
  document.getElementById('registerBtn').querySelector('.btn-spinner').classList.remove('d-none');
  document.getElementById('registerBtn').disabled = true;
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
?>

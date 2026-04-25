</main>

<!-- Footer -->
<footer class="site-footer mt-auto">
  <div class="container-xl">
    <div class="row g-4 py-5">
      <div class="col-lg-4">
        <a href="<?= url() ?>" class="d-flex align-items-center gap-2 text-decoration-none mb-3">
          <div class="brand-icon brand-icon-sm"><i class="bi bi-mortarboard-fill"></i></div>
          <span class="fw-700 fs-5 text-white">UP<span class="text-accent">Exams</span></span>
        </a>
        <p class="text-muted small mb-3">India's most trusted mock test platform for UP Home Guard and SSC GD competitive exam preparation. Practice smarter, score better.</p>
        <div class="d-flex gap-3">
          <a href="#" class="social-link"><i class="bi bi-facebook"></i></a>
          <a href="#" class="social-link"><i class="bi bi-twitter-x"></i></a>
          <a href="#" class="social-link"><i class="bi bi-instagram"></i></a>
          <a href="#" class="social-link"><i class="bi bi-youtube"></i></a>
          <a href="#" class="social-link"><i class="bi bi-telegram"></i></a>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="footer-heading">Exams</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= url('exams.php?category=1') ?>">UP Home Guard</a></li>
          <li><a href="<?= url('exams.php?category=2') ?>">SSC GD</a></li>
          <li><a href="<?= url('daily-quiz.php') ?>">Daily Quiz</a></li>
          <li><a href="<?= url('leaderboard.php') ?>">Leaderboard</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="footer-heading">Account</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= url('register.php') ?>">Register Free</a></li>
          <li><a href="<?= url('login.php') ?>">Login</a></li>
          <li><a href="<?= url('dashboard.php') ?>">Dashboard</a></li>
          <li><a href="<?= url('profile.php') ?>">Profile</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="footer-heading">Support</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="#">About Us</a></li>
          <li><a href="#">Contact</a></li>
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Terms of Service</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="footer-heading">Download App</h6>
        <div class="d-flex flex-column gap-2">
          <a href="#" class="store-btn"><i class="bi bi-google-play me-2"></i><div><small>Get it on</small><br>Google Play</div></a>
          <a href="#" class="store-btn"><i class="bi bi-apple me-2"></i><div><small>Download on</small><br>App Store</div></div></a>
        </div>
      </div>
    </div>
    <hr class="footer-divider">
    <div class="d-flex flex-wrap justify-content-between align-items-center py-3 gap-3">
      <p class="text-muted small mb-0">© <?= date('Y') ?> UP Exams. All rights reserved.</p>
      <p class="text-muted small mb-0">Made with <i class="bi bi-heart-fill text-danger"></i> for aspirants of India</p>
    </div>
  </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- App JS -->
<script src="<?= url('assets/js/app.js') ?>?v=<?= APP_VERSION ?>"></script>

<script>
const APP_URL = '<?= APP_URL ?>';
const CSRF_TOKEN = '<?= CSRF::token() ?>';
const USER_LOGGED_IN = <?= Auth::check() ? 'true' : 'false' ?>;
</script>

<?= $extraScripts ?? '' ?>
</body>
</html>

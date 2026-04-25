<?php
require_once __DIR__ . '/auth.php';
$adminPageTitle = 'Settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::requireValid();
    $group = $_POST['group'] ?? '';
    unset($_POST['csrf_token'], $_POST['group']);

    foreach ($_POST as $key => $value) {
        $exists = DB::scalar("SELECT id FROM settings WHERE `key`=?", [$key]);
        if ($exists) {
            DB::execute("UPDATE settings SET `value`=? WHERE `key`=?", [$value, $key]);
        } else {
            DB::execute("INSERT INTO settings (`key`,`value`,`group`) VALUES (?,?,?)", [$key, $value, $group]);
        }
    }
    flash('success', 'Settings saved.');
    redirect(url('admin/settings.php?tab=' . $group));
}

// Load all settings
$allSettings = DB::query("SELECT * FROM settings");
$settings    = [];
foreach ($allSettings as $s) { $settings[$s['key']] = $s['value']; }

$tab = $_GET['tab'] ?? 'general';
include __DIR__ . '/header.php';
?>

<div class="row">
  <div class="col-lg-3">
    <div class="card border-0 shadow-sm p-3 mb-4">
      <nav class="d-flex flex-column gap-1">
        <?php $tabs = ['general'=>'General','smtp'=>'SMTP / Email','oauth'=>'Google OAuth','payment'=>'Payment']; ?>
        <?php foreach ($tabs as $t => $label): ?>
        <a href="?tab=<?= $t ?>" class="admin-nav-link <?= $tab === $t ? 'active' : '' ?>">
          <?= $label ?>
        </a>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>

  <div class="col-lg-9">
    <div class="card border-0 shadow-sm p-4">
      <?php if ($tab === 'general'): ?>
      <h5 class="fw-700 mb-4">General Settings</h5>
      <form method="POST">
        <?= CSRF::field() ?>
        <input type="hidden" name="group" value="general">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-500">Site Name</label>
            <input type="text" name="site_name" class="form-control" value="<?= e($settings['site_name'] ?? 'UP Exams') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-500">Tagline</label>
            <input type="text" name="site_tagline" class="form-control" value="<?= e($settings['site_tagline'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-500">Maintenance Mode</label>
            <select name="maintenance_mode" class="form-select">
              <option value="0" <?= ($settings['maintenance_mode']??'0')==='0'?'selected':'' ?>>Off</option>
              <option value="1" <?= ($settings['maintenance_mode']??'0')==='1'?'selected':'' ?>>On</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-500">Allow Registration</label>
            <select name="allow_registration" class="form-select">
              <option value="1" <?= ($settings['allow_registration']??'1')==='1'?'selected':'' ?>>Yes</option>
              <option value="0" <?= ($settings['allow_registration']??'1')==='0'?'selected':'' ?>>No</option>
            </select>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary fw-600">Save General Settings</button>
          </div>
        </div>
      </form>

      <?php elseif ($tab === 'smtp'): ?>
      <h5 class="fw-700 mb-4">SMTP / Email Settings</h5>
      <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        For Gmail: use App Password (not your regular password). Enable 2FA first, then generate an App Password at <a href="https://myaccount.google.com/apppasswords" target="_blank">myaccount.google.com/apppasswords</a>.
      </div>
      <form method="POST">
        <?= CSRF::field() ?>
        <input type="hidden" name="group" value="smtp">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-500">SMTP Host</label>
            <input type="text" name="smtp_host" class="form-control" value="<?= e($settings['smtp_host'] ?? 'smtp.gmail.com') ?>" placeholder="smtp.gmail.com">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-500">Port</label>
            <input type="number" name="smtp_port" class="form-control" value="<?= e($settings['smtp_port'] ?? '587') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-500">Secure</label>
            <select name="smtp_secure" class="form-select">
              <option value="tls" <?= ($settings['smtp_secure']??'tls')==='tls'?'selected':'' ?>>TLS (587)</option>
              <option value="ssl" <?= ($settings['smtp_secure']??'tls')==='ssl'?'selected':'' ?>>SSL (465)</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-500">SMTP Username</label>
            <input type="email" name="smtp_user" class="form-control" value="<?= e($settings['smtp_user'] ?? '') ?>" placeholder="your@gmail.com">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-500">SMTP Password / App Password</label>
            <input type="password" name="smtp_pass" class="form-control" placeholder="Leave blank to keep current">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-500">From Email</label>
            <input type="email" name="smtp_from" class="form-control" value="<?= e($settings['smtp_from'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-500">From Name</label>
            <input type="text" name="smtp_from_name" class="form-control" value="<?= e($settings['smtp_from_name'] ?? 'UP Exams') ?>">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary fw-600">Save SMTP Settings</button>
          </div>
        </div>
      </form>

      <?php elseif ($tab === 'oauth'): ?>
      <h5 class="fw-700 mb-4">Google OAuth Settings</h5>
      <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        <strong>Setup:</strong> Go to <a href="https://console.cloud.google.com" target="_blank">Google Cloud Console</a> → Create Project → Enable Google Identity API → OAuth 2.0 Credentials → Authorized redirect URI: <code><?= url('api/auth.php?action=google_callback') ?></code>
      </div>
      <form method="POST">
        <?= CSRF::field() ?>
        <input type="hidden" name="group" value="oauth">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label fw-500">Google Client ID</label>
            <input type="text" name="google_client_id" class="form-control font-monospace"
                   value="<?= e($settings['google_client_id'] ?? '') ?>"
                   placeholder="xxx.apps.googleusercontent.com">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary fw-600">Save OAuth Settings</button>
          </div>
        </div>
      </form>

      <?php elseif ($tab === 'payment'): ?>
      <h5 class="fw-700 mb-4">Payment Settings</h5>
      <div class="alert alert-warning small">
        <i class="bi bi-exclamation-triangle me-1"></i>
        Payment integration is prepared for future implementation. These keys will be used when enabled.
      </div>
      <form method="POST">
        <?= CSRF::field() ?>
        <input type="hidden" name="group" value="payment">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-500">Premium Price (₹)</label>
            <input type="number" name="premium_price" class="form-control" value="<?= e($settings['premium_price'] ?? '299') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-500">Premium Duration (days)</label>
            <input type="number" name="premium_duration" class="form-control" value="<?= e($settings['premium_duration'] ?? '30') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-500">Razorpay Key ID</label>
            <input type="text" name="razorpay_key" class="form-control" value="<?= e($settings['razorpay_key'] ?? '') ?>" placeholder="rzp_live_...">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-500">Razorpay Key Secret</label>
            <input type="password" name="razorpay_secret" class="form-control" placeholder="Leave blank to keep current">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary fw-600">Save Payment Settings</button>
          </div>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>

<?php
require_once __DIR__ . '/auth.php';
$adminPageTitle = 'Dashboard';

// Overview stats
$stats = [
    'users'     => DB::scalar("SELECT COUNT(*) FROM users WHERE role='student'"),
    'tests'     => DB::scalar("SELECT COUNT(*) FROM tests WHERE is_active=1"),
    'questions' => DB::scalar("SELECT COUNT(*) FROM questions WHERE status=1"),
    'attempts'  => DB::scalar("SELECT COUNT(*) FROM attempts WHERE status='completed'"),
    'today_reg' => DB::scalar("SELECT COUNT(*) FROM users WHERE DATE(created_at)=CURDATE()"),
    'today_attempts' => DB::scalar("SELECT COUNT(*) FROM attempts WHERE DATE(started_at)=CURDATE()"),
];

// Revenue placeholder
$premiumUsers = (int) DB::scalar("SELECT COUNT(*) FROM users WHERE premium=1");

// Recent users
$recentUsers = DB::query(
    "SELECT id,name,email,created_at,status,email_verified FROM users WHERE role='student' ORDER BY created_at DESC LIMIT 8"
);

// Recent attempts
$recentAttempts = DB::query(
    "SELECT a.id,u.name AS user_name,t.title AS test_title,r.score,r.total_marks,r.accuracy,a.completed_at
     FROM attempts a JOIN users u ON u.id=a.user_id JOIN tests t ON t.id=a.test_id
     LEFT JOIN results r ON r.attempt_id=a.id
     WHERE a.status='completed' ORDER BY a.completed_at DESC LIMIT 8"
);

// Chart data: signups last 14 days
$signupChart = DB::query(
    "SELECT DATE(created_at) AS dt, COUNT(*) AS cnt
     FROM users WHERE created_at >= DATE_SUB(NOW(),INTERVAL 14 DAY) AND role='student'
     GROUP BY DATE(created_at) ORDER BY dt"
);
$attemptChart = DB::query(
    "SELECT DATE(completed_at) AS dt, COUNT(*) AS cnt
     FROM attempts WHERE completed_at >= DATE_SUB(NOW(),INTERVAL 14 DAY) AND status='completed'
     GROUP BY DATE(completed_at) ORDER BY dt"
);

// Build 14-day labels
$chartLabels = $signupCounts = $attemptCounts = [];
$sm = $am = [];
foreach ($signupChart  as $r) $sm[$r['dt']] = $r['cnt'];
foreach ($attemptChart as $r) $am[$r['dt']] = $r['cnt'];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[]  = date('d M', strtotime($d));
    $signupCounts[] = $sm[$d] ?? 0;
    $attemptCounts[]= $am[$d] ?? 0;
}

// Top tests
$topTests = DB::query(
    "SELECT t.id,t.title,c.name AS cat_name,c.color,COUNT(a.id) AS attempts
     FROM tests t JOIN categories c ON c.id=t.category_id
     LEFT JOIN attempts a ON a.test_id=t.id AND a.status='completed'
     GROUP BY t.id ORDER BY attempts DESC LIMIT 5"
);

include __DIR__ . '/header.php';
?>

<!-- Stats Grid -->
<div class="row g-3 mb-4">
  <?php $statCards = [
    ['label'=>'Total Students', 'val'=>number_format($stats['users']),  'icon'=>'people-fill',      'color'=>'primary',   'sub'=>'+' . $stats['today_reg'] . ' today'],
    ['label'=>'Active Tests',   'val'=>number_format($stats['tests']),  'icon'=>'clipboard-check',  'color'=>'success',   'sub'=>'Published'],
    ['label'=>'Questions',      'val'=>number_format($stats['questions']),'icon'=>'question-circle', 'color'=>'accent',    'sub'=>'In Database'],
    ['label'=>'Tests Completed','val'=>number_format($stats['attempts']),'icon'=>'bar-chart-fill',  'color'=>'warning',   'sub'=>'+' . $stats['today_attempts'] . ' today'],
    ['label'=>'Premium Users',  'val'=>$premiumUsers,                   'icon'=>'star-fill',        'color'=>'danger',    'sub'=>'Subscribers'],
  ];
  foreach ($statCards as $sc): ?>
  <div class="col-sm-6 col-xl-<?= count($statCards) === 5 ? '2' : '3' ?>">
    <div class="admin-stat-card card border-0 shadow-sm p-3">
      <div class="d-flex align-items-center gap-3">
        <div class="admin-stat-icon text-<?= $sc['color'] ?>">
          <i class="bi bi-<?= $sc['icon'] ?>"></i>
        </div>
        <div>
          <div class="fw-800 fs-4 lh-1"><?= $sc['val'] ?></div>
          <div class="text-muted small"><?= $sc['label'] ?></div>
          <div class="text-<?= $sc['color'] ?>" style="font-size:11px"><?= $sc['sub'] ?></div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm p-4 h-100">
      <h6 class="fw-700 mb-3">Activity (Last 14 Days)</h6>
      <canvas id="adminMainChart" height="80"></canvas>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm p-4 h-100">
      <h6 class="fw-700 mb-3">Top Tests</h6>
      <?php foreach ($topTests as $i => $test): ?>
      <div class="d-flex align-items-center gap-2 mb-2">
        <span class="fw-700 text-muted" style="width:20px"><?= $i + 1 ?>.</span>
        <div class="flex-grow-1 overflow-hidden">
          <div class="fw-500 small text-truncate"><?= e($test['title']) ?></div>
          <div class="text-muted" style="font-size:11px"><?= e($test['cat_name']) ?></div>
        </div>
        <span class="badge bg-primary-soft text-primary"><?= number_format($test['attempts']) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Tables Row -->
<div class="row g-4">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent border-0 p-4 pb-2 d-flex justify-content-between">
        <h6 class="fw-700 mb-0">Recent Students</h6>
        <a href="<?= url('admin/users.php') ?>" class="small text-primary">View All</a>
      </div>
      <div class="card-body px-4 pb-4">
        <table class="table table-hover table-sm align-middle mb-0">
          <thead class="small text-muted">
            <tr><th>Name</th><th>Email</th><th>Status</th><th>Joined</th></tr>
          </thead>
          <tbody>
            <?php foreach ($recentUsers as $u): ?>
            <tr>
              <td class="fw-500 small"><?= e(truncate($u['name'], 20)) ?></td>
              <td class="small text-muted"><?= e(truncate($u['email'], 22)) ?></td>
              <td>
                <span class="badge bg-<?= $u['status']==='active'?'success':($u['status']==='pending'?'warning':'danger') ?>-soft text-<?= $u['status']==='active'?'success':($u['status']==='pending'?'warning':'danger') ?> small">
                  <?= $u['status'] ?>
                </span>
              </td>
              <td class="small text-muted"><?= timeAgo($u['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent border-0 p-4 pb-2 d-flex justify-content-between">
        <h6 class="fw-700 mb-0">Recent Submissions</h6>
        <a href="<?= url('admin/reports.php') ?>" class="small text-primary">View All</a>
      </div>
      <div class="card-body px-4 pb-4">
        <table class="table table-hover table-sm align-middle mb-0">
          <thead class="small text-muted">
            <tr><th>Student</th><th>Test</th><th>Score</th><th>When</th></tr>
          </thead>
          <tbody>
            <?php foreach ($recentAttempts as $a): ?>
            <tr>
              <td class="fw-500 small"><?= e(truncate($a['user_name'], 16)) ?></td>
              <td class="small text-muted"><?= e(truncate($a['test_title'], 20)) ?></td>
              <td class="fw-700 small text-success"><?= formatScore((float)($a['score'] ?? 0)) ?></td>
              <td class="small text-muted"><?= timeAgo($a['completed_at']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php
$adminExtraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById("adminMainChart"), {
  data: {
    labels: ' . json_encode($chartLabels) . ',
    datasets: [
      { type: "bar", label: "Signups", data: ' . json_encode($signupCounts) . ',
        backgroundColor: "rgba(124,58,237,0.2)", borderColor: "#7c3aed", borderWidth: 2, borderRadius: 4, yAxisID: "y" },
      { type: "line", label: "Test Attempts", data: ' . json_encode($attemptCounts) . ',
        borderColor: "#10b981", backgroundColor: "transparent", borderWidth: 2.5, pointRadius: 4, tension: 0.4, yAxisID: "y1" }
    ]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: "top" } },
    scales: {
      y:  { beginAtZero: true, position: "left" },
      y1: { beginAtZero: true, position: "right", grid: { drawOnChartArea: false } }
    }
  }
});
</script>';
include __DIR__ . '/footer.php';
?>

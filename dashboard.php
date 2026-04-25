<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();
Auth::requireAuth();

$user   = Auth::user();
$userId = Auth::id();

// Stats
$totalAttempts  = (int) DB::scalar("SELECT COUNT(*) FROM attempts WHERE user_id=? AND status='completed'", [$userId]);
$avgScore       = DB::scalar("SELECT AVG(accuracy) FROM results WHERE user_id=?", [$userId]) ?? 0;
$bestScore      = DB::scalar("SELECT MAX(score) FROM results WHERE user_id=?", [$userId]) ?? 0;
$totalBookmarks = (int) DB::scalar("SELECT COUNT(*) FROM bookmarks WHERE user_id=?", [$userId]);

// Recent attempts
$recentAttempts = DB::query(
    "SELECT a.*,t.title AS test_title,t.total_questions,t.duration,c.name AS cat_name,c.color AS cat_color,
     r.score,r.total_marks,r.correct,r.wrong,r.accuracy,r.rank_in_test
     FROM attempts a
     JOIN tests t ON t.id=a.test_id
     JOIN categories c ON c.id=t.category_id
     LEFT JOIN results r ON r.attempt_id=a.id
     WHERE a.user_id=? AND a.status='completed'
     ORDER BY a.completed_at DESC LIMIT 5",
    [$userId]
);

// Recommended tests (not attempted yet)
$recommendedTests = DB::query(
    "SELECT t.*,c.name AS cat_name,c.color AS cat_color,c.icon AS cat_icon
     FROM tests t JOIN categories c ON c.id=t.category_id
     WHERE t.is_active=1
     AND t.id NOT IN (SELECT test_id FROM attempts WHERE user_id=? AND status='completed')
     ORDER BY t.sort_order, RAND() LIMIT 6",
    [$userId]
);

// Ongoing attempt
$ongoingAttempt = DB::queryOne(
    "SELECT a.*,t.title,t.total_questions,t.duration FROM attempts a
     JOIN tests t ON t.id=a.test_id
     WHERE a.user_id=? AND a.status='ongoing'
     ORDER BY a.started_at DESC LIMIT 1",
    [$userId]
);

// Topic-wise weakness
$weakTopics = DB::query(
    "SELECT tp.name, tp.name_hi,
     COUNT(aa.id) AS attempted,
     SUM(aa.is_correct) AS correct,
     ROUND(SUM(aa.is_correct)/COUNT(aa.id)*100,1) AS accuracy
     FROM attempt_answers aa
     JOIN attempts a ON a.id=aa.attempt_id
     JOIN questions q ON q.id=aa.question_id
     JOIN topics tp ON tp.id=q.topic_id
     WHERE a.user_id=? AND aa.selected_option IS NOT NULL
     GROUP BY tp.id
     HAVING attempted >= 5
     ORDER BY accuracy ASC LIMIT 5",
    [$userId]
);

// Activity chart data (last 7 days)
$chartData = DB::query(
    "SELECT DATE(completed_at) AS dt, COUNT(*) AS cnt, AVG(r.accuracy) AS avg_acc
     FROM attempts a JOIN results r ON r.attempt_id=a.id
     WHERE a.user_id=? AND a.completed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
     GROUP BY DATE(completed_at) ORDER BY dt",
    [$userId]
);

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <!-- Welcome Banner -->
  <div class="dashboard-welcome mb-4">
    <div class="row align-items-center">
      <div class="col-auto">
        <img src="<?= avatarUrl($user['avatar'] ?? null, $user['name']) ?>"
             class="rounded-circle border border-3 border-white shadow"
             width="64" height="64" style="object-fit:cover;" alt="">
      </div>
      <div class="col">
        <h4 class="fw-700 mb-1 text-white">
          Good <?= date('H') < 12 ? 'Morning' : (date('H') < 17 ? 'Afternoon' : 'Evening') ?>,
          <?= e(explode(' ', $user['name'])[0]) ?>! 👋
        </h4>
        <p class="text-white-50 mb-0 small">
          <?php if ($totalAttempts): ?>
            You've completed <?= $totalAttempts ?> test<?= $totalAttempts > 1 ? 's' : '' ?> with <?= round($avgScore, 1) ?>% average accuracy.
          <?php else: ?>
            Start your first mock test today and track your progress!
          <?php endif; ?>
        </p>
      </div>
      <?php if (!Auth::isPremium()): ?>
      <div class="col-auto d-none d-md-block">
        <a href="#" class="btn btn-white btn-sm fw-600">
          <i class="bi bi-star-fill text-warning me-1"></i> Upgrade to Premium
        </a>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Ongoing Alert -->
  <?php if ($ongoingAttempt): ?>
  <div class="alert alert-warning border-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div class="d-flex align-items-center gap-2">
      <i class="bi bi-hourglass-split text-warning fs-5"></i>
      <div>
        <strong>Test in Progress:</strong> <?= e($ongoingAttempt['title']) ?>
        <small class="d-block text-muted">Started <?= timeAgo($ongoingAttempt['started_at']) ?></small>
      </div>
    </div>
    <a href="<?= url('test.php?id=' . $ongoingAttempt['test_id'] . '&resume=1') ?>"
       class="btn btn-warning btn-sm fw-600">
      <i class="bi bi-play-fill me-1"></i> Resume Test
    </a>
  </div>
  <?php endif; ?>

  <!-- Stats Cards -->
  <div class="row g-3 mb-4">
    <?php $stats = [
      ['label'=>'Tests Completed', 'val'=>$totalAttempts, 'icon'=>'clipboard2-check-fill', 'color'=>'primary', 'suffix'=>''],
      ['label'=>'Average Accuracy', 'val'=>round($avgScore,1), 'icon'=>'graph-up-arrow', 'color'=>'success', 'suffix'=>'%'],
      ['label'=>'Best Score', 'val'=>formatScore((float)$bestScore), 'icon'=>'trophy-fill', 'color'=>'warning', 'suffix'=>''],
      ['label'=>'Bookmarks', 'val'=>$totalBookmarks, 'icon'=>'bookmark-star-fill', 'color'=>'accent', 'suffix'=>''],
    ];
    foreach ($stats as $s): ?>
    <div class="col-6 col-xl-3">
      <div class="stat-card-v2 card border-0 shadow-sm p-3 h-100">
        <div class="d-flex align-items-center gap-3">
          <div class="stat-icon stat-icon-<?= $s['color'] ?>">
            <i class="bi bi-<?= $s['icon'] ?>"></i>
          </div>
          <div>
            <div class="fw-800 fs-4 lh-1 mb-1"><?= $s['val'] ?><?= $s['suffix'] ?></div>
            <div class="text-muted small"><?= $s['label'] ?></div>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4">
    <!-- Left Column -->
    <div class="col-lg-8">

      <!-- Activity Chart -->
      <div class="card border-0 shadow-sm p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h5 class="fw-700 mb-0">7-Day Activity</h5>
          <small class="text-muted">Tests & Accuracy</small>
        </div>
        <canvas id="activityChart" height="80"></canvas>
      </div>

      <!-- Recent Attempts -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-0 px-4 pt-4 pb-0 d-flex align-items-center justify-content-between">
          <h5 class="fw-700 mb-0">Recent Attempts</h5>
          <a href="<?= url('profile.php?tab=history') ?>" class="small text-primary">View All</a>
        </div>
        <div class="card-body px-4">
          <?php if (empty($recentAttempts)): ?>
          <div class="text-center py-5">
            <i class="bi bi-clipboard-x text-muted" style="font-size:2.5rem"></i>
            <p class="text-muted mt-2 mb-3">No tests completed yet.</p>
            <a href="<?= url('exams.php') ?>" class="btn btn-primary btn-sm fw-600">Start First Test</a>
          </div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr class="text-muted small">
                  <th>Test</th>
                  <th>Score</th>
                  <th>Accuracy</th>
                  <th>Date</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentAttempts as $a): ?>
                <tr>
                  <td>
                    <div class="fw-500 small lh-sm"><?= e(truncate($a['test_title'], 35)) ?></div>
                    <span class="badge" style="background:<?= e($a['cat_color']) ?>22;color:<?= e($a['cat_color']) ?>;font-size:10px">
                      <?= e($a['cat_name']) ?>
                    </span>
                  </td>
                  <td>
                    <span class="fw-700"><?= formatScore((float)($a['score'] ?? 0)) ?></span>
                    <span class="text-muted small">/<?= formatScore((float)$a['total_marks']) ?></span>
                  </td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <div class="progress flex-grow-1" style="height:6px;width:60px">
                        <div class="progress-bar bg-<?= ($a['accuracy'] ?? 0) >= 70 ? 'success' : (($a['accuracy'] ?? 0) >= 50 ? 'warning' : 'danger') ?>"
                             style="width:<?= $a['accuracy'] ?? 0 ?>%"></div>
                      </div>
                      <small><?= $a['accuracy'] ?? 0 ?>%</small>
                    </div>
                  </td>
                  <td><small class="text-muted"><?= timeAgo($a['completed_at']) ?></small></td>
                  <td>
                    <a href="<?= url('result.php?attempt=' . $a['id']) ?>"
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
    </div>

    <!-- Right Column -->
    <div class="col-lg-4">
      <!-- Weak Topics -->
      <?php if ($weakTopics): ?>
      <div class="card border-0 shadow-sm p-4 mb-4">
        <h6 class="fw-700 mb-3 d-flex align-items-center gap-2">
          <i class="bi bi-exclamation-triangle-fill text-warning"></i> Weak Areas
        </h6>
        <?php foreach ($weakTopics as $topic): ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center mb-1 small">
            <span class="fw-500"><?= e($topic['name']) ?></span>
            <span class="text-<?= $topic['accuracy'] < 50 ? 'danger' : 'warning' ?> fw-600"><?= $topic['accuracy'] ?>%</span>
          </div>
          <div class="progress" style="height:5px">
            <div class="progress-bar bg-<?= $topic['accuracy'] < 50 ? 'danger' : 'warning' ?>"
                 style="width:<?= $topic['accuracy'] ?>%"></div>
          </div>
        </div>
        <?php endforeach; ?>
        <a href="<?= url('exams.php') ?>" class="btn btn-outline-warning btn-sm w-100 mt-2 fw-500">
          Practice Weak Topics
        </a>
      </div>
      <?php endif; ?>

      <!-- Quick Links -->
      <div class="card border-0 shadow-sm p-4 mb-4">
        <h6 class="fw-700 mb-3">Quick Links</h6>
        <div class="d-flex flex-column gap-2">
          <a href="<?= url('exams.php?category=1') ?>" class="quick-link-btn">
            <i class="bi bi-shield-shaded text-purple"></i>
            <span>UP Home Guard Tests</span>
            <i class="bi bi-chevron-right ms-auto text-muted"></i>
          </a>
          <a href="<?= url('exams.php?category=2') ?>" class="quick-link-btn">
            <i class="bi bi-star-fill text-primary"></i>
            <span>SSC GD Tests</span>
            <i class="bi bi-chevron-right ms-auto text-muted"></i>
          </a>
          <a href="<?= url('bookmarks.php') ?>" class="quick-link-btn">
            <i class="bi bi-bookmark-fill text-warning"></i>
            <span>Saved Questions</span>
            <i class="bi bi-chevron-right ms-auto text-muted"></i>
          </a>
          <a href="<?= url('notes.php') ?>" class="quick-link-btn">
            <i class="bi bi-journal-text text-success"></i>
            <span>My Notes</span>
            <i class="bi bi-chevron-right ms-auto text-muted"></i>
          </a>
          <?php if (ENABLE_DAILY_QUIZ): ?>
          <a href="<?= url('daily-quiz.php') ?>" class="quick-link-btn">
            <i class="bi bi-lightning-charge-fill text-orange"></i>
            <span>Daily Quiz</span>
            <span class="badge bg-success ms-auto">New</span>
          </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Recommended Tests -->
      <?php if ($recommendedTests): ?>
      <div class="card border-0 shadow-sm p-4">
        <h6 class="fw-700 mb-3 d-flex align-items-center gap-2">
          <i class="bi bi-stars text-warning"></i> Recommended For You
        </h6>
        <div class="d-flex flex-column gap-2">
          <?php foreach (array_slice($recommendedTests, 0, 4) as $rt): ?>
          <a href="<?= url('test.php?id=' . $rt['id']) ?>" class="recommended-test-btn">
            <div class="cat-dot" style="background:<?= e($rt['cat_color']) ?>"></div>
            <div class="flex-grow-1 overflow-hidden">
              <div class="fw-500 small text-truncate"><?= e($rt['title']) ?></div>
              <div class="text-muted" style="font-size:11px">
                <?= $rt['total_questions'] ?> Qs • <?= $rt['duration'] ?> min
              </div>
            </div>
            <?php if ($rt['is_free']): ?>
            <span class="badge bg-success-soft text-success" style="font-size:9px">FREE</span>
            <?php endif; ?>
          </a>
          <?php endforeach; ?>
        </div>
        <a href="<?= url('exams.php') ?>" class="btn btn-outline-primary btn-sm w-100 mt-3 fw-500">
          All Tests <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
// Prepare chart data
$chartLabels  = [];
$chartCounts  = [];
$chartAcc     = [];
$last7        = [];
for ($i = 6; $i >= 0; $i--) {
    $last7[] = date('Y-m-d', strtotime("-{$i} days"));
}
$chartMap = [];
foreach ($chartData as $cd) { $chartMap[$cd['dt']] = $cd; }
foreach ($last7 as $d) {
    $chartLabels[] = date('D', strtotime($d));
    $chartCounts[] = $chartMap[$d]['cnt'] ?? 0;
    $chartAcc[]    = $chartMap[$d] ? round($chartMap[$d]['avg_acc'], 1) : 0;
}

$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById("activityChart");
if (ctx) {
  new Chart(ctx, {
    type: "bar",
    data: {
      labels: ' . json_encode($chartLabels) . ',
      datasets: [{
        label: "Tests",
        data: ' . json_encode($chartCounts) . ',
        backgroundColor: "rgba(124,58,237,0.2)",
        borderColor: "#7c3aed",
        borderWidth: 2,
        borderRadius: 6,
        yAxisID: "y"
      },{
        label: "Accuracy %",
        data: ' . json_encode($chartAcc) . ',
        type: "line",
        borderColor: "#10b981",
        backgroundColor: "transparent",
        borderWidth: 2,
        pointRadius: 4,
        tension: 0.4,
        yAxisID: "y1"
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { position: "top" } },
      scales: {
        y: { beginAtZero: true, position: "left", title: { display: true, text: "Tests" } },
        y1: { beginAtZero: true, position: "right", min: 0, max: 100, title: { display: true, text: "Accuracy %" }, grid: { drawOnChartArea: false } }
      }
    }
  });
}
</script>';
include __DIR__ . '/includes/footer.php';
?>

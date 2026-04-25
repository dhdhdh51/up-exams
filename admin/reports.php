<?php
require_once __DIR__ . '/auth.php';
$adminPageTitle = 'Reports & Analytics';

$catId  = (int)($_GET['category'] ?? 0);
$period = in_array($_GET['period']??'',['7','30','90','all']) ? $_GET['period'] : '30';
$categories = DB::query("SELECT * FROM categories WHERE status=1 ORDER BY sort_order");

$dateFilter = $period === 'all' ? '' : "AND a.completed_at >= DATE_SUB(NOW(), INTERVAL {$period} DAY)";
$catFilter  = $catId ? "AND t.category_id={$catId}" : '';

// Totals
$totalAttempts  = (int) DB::scalar("SELECT COUNT(*) FROM attempts a JOIN tests t ON t.id=a.test_id WHERE a.status='completed' $dateFilter $catFilter");
$avgScore       = DB::scalar("SELECT AVG(r.score/r.total_marks*100) FROM results r JOIN tests t ON t.id=r.test_id WHERE 1=1 $dateFilter $catFilter") ?? 0;
$avgAccuracy    = DB::scalar("SELECT AVG(r.accuracy) FROM results r JOIN tests t ON t.id=r.test_id WHERE 1=1 $dateFilter $catFilter") ?? 0;
$uniqueStudents = (int) DB::scalar("SELECT COUNT(DISTINCT a.user_id) FROM attempts a JOIN tests t ON t.id=a.test_id WHERE a.status='completed' $dateFilter $catFilter");

// Score distribution
$scoreDist = DB::query("SELECT
  SUM(CASE WHEN (r.score/r.total_marks*100) >= 80 THEN 1 ELSE 0 END) AS excellent,
  SUM(CASE WHEN (r.score/r.total_marks*100) >= 60 AND (r.score/r.total_marks*100) < 80 THEN 1 ELSE 0 END) AS good,
  SUM(CASE WHEN (r.score/r.total_marks*100) >= 40 AND (r.score/r.total_marks*100) < 60 THEN 1 ELSE 0 END) AS average,
  SUM(CASE WHEN (r.score/r.total_marks*100) < 40 THEN 1 ELSE 0 END) AS poor
  FROM results r JOIN tests t ON t.id=r.test_id WHERE 1=1 $dateFilter $catFilter");
$scoreDist = $scoreDist[0] ?? ['excellent'=>0,'good'=>0,'average'=>0,'poor'=>0];

// Daily attempts
$dailyAttempts = DB::query("SELECT DATE(a.completed_at) AS dt, COUNT(*) AS cnt, AVG(r.accuracy) AS avg_acc
  FROM attempts a JOIN results r ON r.attempt_id=a.id JOIN tests t ON t.id=a.test_id
  WHERE a.status='completed' $dateFilter $catFilter
  GROUP BY DATE(a.completed_at) ORDER BY dt");

// Top questions by wrong answers
$hardQs = DB::query("SELECT q.question_en,
  COUNT(aa.id) AS total,
  SUM(CASE WHEN aa.is_correct=0 AND aa.selected_option IS NOT NULL THEN 1 ELSE 0 END) AS wrong_count,
  tp.name AS topic_name
  FROM attempt_answers aa
  JOIN questions q ON q.id=aa.question_id
  LEFT JOIN topics tp ON tp.id=q.topic_id
  JOIN attempts a ON a.id=aa.attempt_id
  JOIN tests t ON t.id=a.test_id
  WHERE 1=1 $catFilter $dateFilter
  GROUP BY q.id HAVING total >= 5
  ORDER BY wrong_count/total DESC LIMIT 8");

// Category performance
$catPerf = DB::query("SELECT c.name, c.color,
  COUNT(DISTINCT a.id) AS attempts,
  AVG(r.accuracy) AS avg_acc
  FROM attempts a JOIN tests t ON t.id=a.test_id JOIN categories c ON c.id=t.category_id JOIN results r ON r.attempt_id=a.id
  WHERE a.status='completed' $dateFilter
  GROUP BY c.id ORDER BY attempts DESC");

include __DIR__ . '/header.php';
?>

<!-- Filters -->
<div class="card border-0 shadow-sm p-3 mb-4">
  <form class="row g-2 align-items-end">
    <div class="col-md-4">
      <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>" <?= $catId===(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <select name="period" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="7" <?= $period==='7'?'selected':'' ?>>Last 7 Days</option>
        <option value="30" <?= $period==='30'?'selected':'' ?>>Last 30 Days</option>
        <option value="90" <?= $period==='90'?'selected':'' ?>>Last 90 Days</option>
        <option value="all" <?= $period==='all'?'selected':'' ?>>All Time</option>
      </select>
    </div>
    <?php if ($catId): ?><input type="hidden" name="category" value="<?= $catId ?>"><?php endif; ?>
  </form>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <?php $cards = [
    ['val'=>number_format($totalAttempts),   'label'=>'Test Submissions', 'icon'=>'send-fill',        'color'=>'primary'],
    ['val'=>number_format($uniqueStudents),  'label'=>'Active Students',  'icon'=>'people-fill',       'color'=>'success'],
    ['val'=>round($avgScore,1) . '%',        'label'=>'Avg Score',        'icon'=>'bar-chart-fill',    'color'=>'warning'],
    ['val'=>round($avgAccuracy,1) . '%',     'label'=>'Avg Accuracy',     'icon'=>'bullseye',          'color'=>'danger'],
  ];
  foreach ($cards as $c): ?>
  <div class="col-sm-6 col-xl-3">
    <div class="admin-stat-card card border-0 shadow-sm p-3">
      <div class="d-flex gap-3 align-items-center">
        <div class="admin-stat-icon text-<?= $c['color'] ?>"><i class="bi bi-<?= $c['icon'] ?>"></i></div>
        <div>
          <div class="fw-800 fs-4 lh-1"><?= $c['val'] ?></div>
          <div class="text-muted small"><?= $c['label'] ?></div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
  <!-- Daily chart -->
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm p-4 h-100">
      <h6 class="fw-700 mb-3">Daily Submissions & Accuracy</h6>
      <canvas id="dailyChart" height="100"></canvas>
    </div>
  </div>
  <!-- Score distribution -->
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm p-4 h-100">
      <h6 class="fw-700 mb-3">Score Distribution</h6>
      <canvas id="distChart" height="160"></canvas>
      <div class="mt-3 d-flex flex-column gap-2 small">
        <?php $dist = ['Excellent (≥80%)'=>['count'=>$scoreDist['excellent'],'color'=>'#22c55e'],
                       'Good (60-79%)'   =>['count'=>$scoreDist['good'],     'color'=>'#3b82f6'],
                       'Average (40-59%)'=>['count'=>$scoreDist['average'],  'color'=>'#eab308'],
                       'Poor (<40%)'     =>['count'=>$scoreDist['poor'],     'color'=>'#ef4444']];
        foreach ($dist as $label => $d): ?>
        <div class="d-flex justify-content-between">
          <span><span class="d-inline-block rounded me-1" style="width:10px;height:10px;background:<?= $d['color'] ?>"></span><?= $label ?></span>
          <span class="fw-600"><?= $d['count'] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Hard questions -->
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm p-4">
      <h6 class="fw-700 mb-3">Most Difficult Questions</h6>
      <?php foreach ($hardQs as $hq): ?>
      <div class="mb-3 pb-3 border-bottom">
        <div class="fw-500 small mb-1"><?= e(truncate($hq['question_en'], 80)) ?></div>
        <div class="d-flex align-items-center gap-3">
          <div class="progress flex-grow-1" style="height:6px">
            <div class="progress-bar bg-danger" style="width:<?= $hq['total'] > 0 ? round($hq['wrong_count']/$hq['total']*100) : 0 ?>%"></div>
          </div>
          <span class="text-danger fw-600 small"><?= $hq['total'] > 0 ? round($hq['wrong_count']/$hq['total']*100) : 0 ?>% wrong</span>
          <span class="text-muted small"><?= $hq['total'] ?> attempts</span>
        </div>
        <?php if ($hq['topic_name']): ?>
        <span class="badge bg-light text-dark" style="font-size:10px"><?= e($hq['topic_name']) ?></span>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Category breakdown -->
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm p-4">
      <h6 class="fw-700 mb-3">Category Performance</h6>
      <?php foreach ($catPerf as $cp): ?>
      <div class="mb-3">
        <div class="d-flex justify-content-between mb-1 small">
          <span class="fw-500" style="color:<?= e($cp['color']) ?>"><?= e($cp['name']) ?></span>
          <span class="text-muted"><?= number_format($cp['attempts']) ?> attempts</span>
        </div>
        <div class="d-flex align-items-center gap-2">
          <div class="progress flex-grow-1" style="height:8px">
            <div class="progress-bar" style="width:<?= round($cp['avg_acc'],0) ?>%;background:<?= e($cp['color']) ?>"></div>
          </div>
          <small class="fw-600"><?= round($cp['avg_acc'],1) ?>%</small>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php
$dailyLabels = $dailyCounts = $dailyAcc = [];
foreach ($dailyAttempts as $d) {
    $dailyLabels[] = date('d M', strtotime($d['dt']));
    $dailyCounts[] = $d['cnt'];
    $dailyAcc[]    = round($d['avg_acc'], 1);
}
$distData   = json_encode([$scoreDist['excellent'],$scoreDist['good'],$scoreDist['average'],$scoreDist['poor']]);

$adminExtraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById("dailyChart"), {
  data: {
    labels: ' . json_encode($dailyLabels) . ',
    datasets: [
      { type: "bar", label: "Submissions", data: ' . json_encode($dailyCounts) . ', backgroundColor: "rgba(79,70,229,.2)", borderColor: "#4f46e5", borderWidth: 2, borderRadius: 4, yAxisID: "y" },
      { type: "line", label: "Avg Accuracy %", data: ' . json_encode($dailyAcc) . ', borderColor: "#10b981", backgroundColor: "transparent", borderWidth: 2, pointRadius: 4, tension: 0.4, yAxisID: "y1" }
    ]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: "top" } },
    scales: {
      y: { beginAtZero:true, position:"left" },
      y1: { beginAtZero:true, position:"right", min:0, max:100, grid:{ drawOnChartArea:false } }
    }
  }
});
new Chart(document.getElementById("distChart"), {
  type: "doughnut",
  data: {
    labels: ["Excellent","Good","Average","Poor"],
    datasets: [{ data: ' . $distData . ', backgroundColor: ["#22c55e","#3b82f6","#eab308","#ef4444"], borderWidth: 0 }]
  },
  options: { cutout: "65%", plugins: { legend: { display: false } } }
});
</script>';
include __DIR__ . '/footer.php';
?>

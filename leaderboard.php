<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();

$testId    = (int) ($_GET['test'] ?? 0);
$catId     = (int) ($_GET['category'] ?? 0);
$period    = in_array($_GET['period'] ?? '', ['week','month','all']) ? $_GET['period'] : 'all';
$page      = max(1, (int) ($_GET['page'] ?? 1));

$categories = DB::query("SELECT * FROM categories WHERE status=1 ORDER BY sort_order");
$tests      = $catId ? DB::query("SELECT id,title FROM tests WHERE category_id=? AND is_active=1 ORDER BY sort_order", [$catId]) : [];

// Build leaderboard query
$where  = ['r.rank_in_test IS NOT NULL'];
$params = [];
if ($testId) { $where[] = 'r.test_id=?'; $params[] = $testId; }
elseif ($catId) { $where[] = 't.category_id=?'; $params[] = $catId; }
if ($period === 'week')  { $where[] = 'r.created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY)'; }
if ($period === 'month') { $where[] = 'r.created_at >= DATE_SUB(NOW(),INTERVAL 30 DAY)'; }

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int) DB::scalar(
    "SELECT COUNT(*) FROM results r JOIN tests t ON t.id=r.test_id $whereSQL", $params
);
$pag = paginate($total, $page, 25);

$leaderboard = DB::query(
    "SELECT r.*, u.name, u.avatar,
     t.title AS test_title, t.total_questions,
     c.name AS cat_name, c.color AS cat_color,
     ROW_NUMBER() OVER (ORDER BY r.score DESC, r.time_taken ASC) AS lb_rank
     FROM results r
     JOIN users u ON u.id=r.user_id
     JOIN tests t ON t.id=r.test_id
     JOIN categories c ON c.id=t.category_id
     $whereSQL
     ORDER BY r.score DESC, r.time_taken ASC
     LIMIT {$pag['perPage']} OFFSET {$pag['offset']}",
    $params
);

// Current user position
$myRank = null;
if (Auth::check()) {
    $userId = Auth::id();
    $myRank = DB::scalar(
        "SELECT COUNT(*)+1 FROM results r JOIN tests t ON t.id=r.test_id $whereSQL AND r.score > (SELECT MAX(r2.score) FROM results r2 WHERE r2.user_id=?)",
        array_merge($params, [$userId])
    );
}

$pageTitle = 'Leaderboard';
include __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
    <div>
      <h1 class="fw-800 mb-1 fs-2"><i class="bi bi-trophy-fill text-warning me-2"></i>Leaderboard</h1>
      <p class="text-muted mb-0">Top performers across all mock tests</p>
    </div>
    <?php if ($myRank): ?>
    <div class="badge bg-primary-soft text-primary p-3 fw-600">
      Your Rank: #<?= number_format($myRank) ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Filters -->
  <div class="card border-0 shadow-sm p-4 mb-4">
    <form class="row g-3 align-items-end">
      <div class="col-md-3">
        <label class="form-label fw-500 small">Category</label>
        <select name="category" class="form-select" onchange="this.form.submit()">
          <option value="">All Categories</option>
          <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['id'] ?>" <?= $catId === (int)$cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($tests): ?>
      <div class="col-md-4">
        <label class="form-label fw-500 small">Test</label>
        <select name="test" class="form-select" onchange="this.form.submit()">
          <option value="">All Tests</option>
          <?php foreach ($tests as $t): ?>
          <option value="<?= $t['id'] ?>" <?= $testId === (int)$t['id'] ? 'selected' : '' ?>>
            <?= e(truncate($t['title'], 40)) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-md-3">
        <label class="form-label fw-500 small">Period</label>
        <select name="period" class="form-select" onchange="this.form.submit()">
          <option value="all" <?= $period==='all' ? 'selected':'' ?>>All Time</option>
          <option value="week" <?= $period==='week' ? 'selected':'' ?>>This Week</option>
          <option value="month" <?= $period==='month' ? 'selected':'' ?>>This Month</option>
        </select>
      </div>
      <?php if ($catId): ?>
      <input type="hidden" name="category" value="<?= $catId ?>">
      <?php endif; ?>
    </form>
  </div>

  <!-- Top 3 podium -->
  <?php $top3 = array_slice($leaderboard, 0, 3); if (count($top3) >= 3 && $page === 1): ?>
  <div class="row g-3 mb-5 align-items-end justify-content-center">
    <!-- 2nd -->
    <div class="col-4 col-md-3 text-center">
      <div class="podium-card podium-2 p-3">
        <img src="<?= avatarUrl($top3[1]['avatar'] ?? null, $top3[1]['name']) ?>"
             class="rounded-circle border-3 border-silver mb-2" width="60" height="60" style="object-fit:cover">
        <div class="fw-700 small mb-1"><?= e(explode(' ',$top3[1]['name'])[0]) ?></div>
        <div class="text-success fw-800"><?= formatScore((float)$top3[1]['score']) ?></div>
        <div class="podium-stand bg-silver">2<sup>nd</sup></div>
      </div>
    </div>
    <!-- 1st -->
    <div class="col-4 col-md-3 text-center">
      <div class="podium-card podium-1 p-3">
        <i class="bi bi-crown-fill text-warning fs-4 d-block mb-1"></i>
        <img src="<?= avatarUrl($top3[0]['avatar'] ?? null, $top3[0]['name']) ?>"
             class="rounded-circle border-3 border-gold mb-2" width="72" height="72" style="object-fit:cover">
        <div class="fw-700 mb-1"><?= e(explode(' ',$top3[0]['name'])[0]) ?></div>
        <div class="text-success fw-800 fs-5"><?= formatScore((float)$top3[0]['score']) ?></div>
        <div class="podium-stand bg-gold">1<sup>st</sup></div>
      </div>
    </div>
    <!-- 3rd -->
    <div class="col-4 col-md-3 text-center">
      <div class="podium-card podium-3 p-3">
        <img src="<?= avatarUrl($top3[2]['avatar'] ?? null, $top3[2]['name']) ?>"
             class="rounded-circle border-3 border-bronze mb-2" width="52" height="52" style="object-fit:cover">
        <div class="fw-700 small mb-1"><?= e(explode(' ',$top3[2]['name'])[0]) ?></div>
        <div class="text-success fw-800"><?= formatScore((float)$top3[2]['score']) ?></div>
        <div class="podium-stand bg-bronze">3<sup>rd</sup></div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Full table -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-header">
            <tr>
              <th class="ps-4">Rank</th>
              <th>Student</th>
              <th>Test</th>
              <th>Score</th>
              <th>Accuracy</th>
              <th>Time Taken</th>
              <th class="pe-4">Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($leaderboard as $i => $row):
              $rank = $pag['offset'] + $i + 1;
              $isMe = Auth::id() && $row['user_id'] == Auth::id();
            ?>
            <tr class="<?= $isMe ? 'table-primary' : '' ?>">
              <td class="ps-4">
                <?php if ($rank === 1): ?>
                  <i class="bi bi-trophy-fill text-warning fs-5"></i>
                <?php elseif ($rank === 2): ?>
                  <i class="bi bi-trophy-fill text-secondary fs-5"></i>
                <?php elseif ($rank === 3): ?>
                  <i class="bi bi-trophy-fill text-danger fs-5"></i>
                <?php else: ?>
                  <span class="fw-700 text-muted">#<?= $rank ?></span>
                <?php endif; ?>
              </td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <img src="<?= avatarUrl($row['avatar'] ?? null, $row['name']) ?>"
                       class="rounded-circle" width="36" height="36" style="object-fit:cover">
                  <div>
                    <div class="fw-600 small"><?= e($row['name']) ?> <?= $isMe ? '<span class="badge bg-primary ms-1">You</span>' : '' ?></div>
                  </div>
                </div>
              </td>
              <td>
                <div class="small fw-500"><?= e(truncate($row['test_title'], 30)) ?></div>
                <span class="badge" style="background:<?= e($row['cat_color']) ?>22;color:<?= e($row['cat_color']) ?>;font-size:10px">
                  <?= e($row['cat_name']) ?>
                </span>
              </td>
              <td>
                <span class="fw-700 text-success"><?= formatScore((float)$row['score']) ?></span>
                <span class="text-muted small">/<?= formatScore((float)$row['total_marks']) ?></span>
              </td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="progress" style="width:50px;height:5px">
                    <div class="progress-bar bg-success" style="width:<?= $row['accuracy'] ?>%"></div>
                  </div>
                  <small class="fw-600"><?= $row['accuracy'] ?>%</small>
                </div>
              </td>
              <td><small class="text-muted"><?= formatDuration((int)($row['time_taken'] ?? 0)) ?></small></td>
              <td class="pe-4"><small class="text-muted"><?= date('d M Y', strtotime($row['created_at'])) ?></small></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Pagination -->
  <div class="mt-4">
    <?php
    $baseUrl = url('leaderboard.php?') . ($catId ? 'category=' . $catId . '&' : '') . ($testId ? 'test=' . $testId . '&' : '') . 'period=' . $period;
    echo paginationLinks($pag, $baseUrl);
    ?>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

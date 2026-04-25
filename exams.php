<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();

$categoryId = (int) ($_GET['category'] ?? 0);
$search     = sanitize($_GET['q'] ?? '');
$sort       = in_array($_GET['sort'] ?? '', ['newest','popular','free']) ? $_GET['sort'] : 'popular';
$page       = max(1, (int) ($_GET['page'] ?? 1));

// Category details
$category = $categoryId ? DB::queryOne("SELECT * FROM categories WHERE id=? AND status=1", [$categoryId]) : null;

// Build query
$where  = ['t.is_active=1'];
$params = [];
if ($categoryId) { $where[] = 't.category_id=?'; $params[] = $categoryId; }
if ($search)     { $where[] = '(t.title LIKE ? OR t.description LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

$whereSQL  = 'WHERE ' . implode(' AND ', $where);
$orderSQL  = match($sort) {
    'newest'  => 't.created_at DESC',
    'free'    => 't.is_free DESC, t.sort_order ASC',
    default   => 'attempt_count DESC, t.sort_order ASC',
};

$total = (int) DB::scalar(
    "SELECT COUNT(*) FROM tests t $whereSQL", $params
);
$pag = paginate($total, $page);

$tests = DB::query(
    "SELECT t.*, c.name AS cat_name, c.color AS cat_color, c.slug AS cat_slug,
     (SELECT COUNT(*) FROM results r WHERE r.test_id=t.id) AS attempt_count
     FROM tests t JOIN categories c ON c.id=t.category_id
     $whereSQL ORDER BY $orderSQL LIMIT {$pag['perPage']} OFFSET {$pag['offset']}",
    $params
);

$categories = DB::query("SELECT * FROM categories WHERE status=1 ORDER BY sort_order");

$userId = Auth::id();
$attempted = [];
if ($userId) {
    $rows = DB::query("SELECT DISTINCT test_id FROM attempts WHERE user_id=? AND status='completed'", [$userId]);
    $attempted = array_column($rows, 'test_id');
}

$pageTitle = $category ? $category['name'] . ' Mock Tests' : 'All Mock Tests';
$metaDesc  = 'Practice with ' . $total . '+ mock tests' . ($category ? ' for ' . $category['name'] : '') . '. Free & Premium tests available.';
include __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <!-- Page header -->
  <div class="row align-items-center mb-4">
    <div class="col">
      <h1 class="fw-800 mb-1 fs-2">
        <?php if ($category): ?>
          <i class="bi <?= e($category['icon']) ?> me-2" style="color:<?= e($category['color']) ?>"></i>
          <?= e($category['name']) ?> Mock Tests
        <?php else: ?>
          All Mock Tests
        <?php endif; ?>
      </h1>
      <p class="text-muted mb-0"><?= $total ?> tests available</p>
    </div>
  </div>

  <div class="row g-4">
    <!-- Sidebar filters -->
    <div class="col-lg-3 d-none d-lg-block">
      <div class="card border-0 shadow-sm p-4 sticky-top" style="top:80px">
        <!-- Search -->
        <div class="mb-4">
          <h6 class="fw-700 mb-3">Search Tests</h6>
          <form method="GET">
            <?php if ($categoryId): ?>
            <input type="hidden" name="category" value="<?= $categoryId ?>">
            <?php endif; ?>
            <div class="input-group-icon">
              <i class="bi bi-search"></i>
              <input type="text" name="q" class="form-control" placeholder="Search tests..."
                     value="<?= e($search) ?>">
            </div>
          </form>
        </div>

        <!-- Categories -->
        <div class="mb-4">
          <h6 class="fw-700 mb-3">Exam Category</h6>
          <div class="d-flex flex-column gap-1">
            <a href="<?= url('exams.php') . ($sort !== 'popular' ? '?sort=' . $sort : '') ?>"
               class="filter-link <?= !$categoryId ? 'active' : '' ?>">
              <i class="bi bi-grid-fill"></i> All Categories
            </a>
            <?php foreach ($categories as $cat): ?>
            <a href="<?= url('exams.php?category=' . $cat['id'] . ($sort !== 'popular' ? '&sort=' . $sort : '')) ?>"
               class="filter-link <?= $categoryId === (int)$cat['id'] ? 'active' : '' ?>">
              <i class="bi <?= e($cat['icon']) ?>" style="color:<?= e($cat['color']) ?>"></i>
              <?= e($cat['name']) ?>
            </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Sort -->
        <div>
          <h6 class="fw-700 mb-3">Sort By</h6>
          <div class="d-flex flex-column gap-1">
            <?php $sorts = ['popular'=>'Most Popular','newest'=>'Newest First','free'=>'Free First'];
            foreach ($sorts as $k => $v): ?>
            <a href="?<?= $categoryId ? 'category=' . $categoryId . '&' : '' ?><?= $search ? 'q=' . urlencode($search) . '&' : '' ?>sort=<?= $k ?>"
               class="filter-link <?= $sort === $k ? 'active' : '' ?>">
              <?= $v ?>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Test Grid -->
    <div class="col-lg-9">
      <!-- Mobile filters -->
      <div class="d-flex gap-2 flex-wrap mb-3 d-lg-none">
        <?php foreach ($categories as $cat): ?>
        <a href="<?= url('exams.php?category=' . $cat['id']) ?>"
           class="badge-filter <?= $categoryId === (int)$cat['id'] ? 'active' : '' ?>"
           style="<?= $categoryId === (int)$cat['id'] ? 'background:' . $cat['color'] . ';color:#fff' : '' ?>">
          <?= e($cat['name']) ?>
        </a>
        <?php endforeach; ?>
      </div>

      <?php if (empty($tests)): ?>
      <div class="text-center py-5">
        <i class="bi bi-search text-muted" style="font-size:3rem"></i>
        <h5 class="fw-600 mt-3 mb-2">No tests found</h5>
        <p class="text-muted">Try adjusting your search or filters.</p>
        <a href="<?= url('exams.php') ?>" class="btn btn-primary btn-sm">Clear Filters</a>
      </div>
      <?php else: ?>
      <div class="row g-3">
        <?php foreach ($tests as $test):
          $isAttempted = in_array((int)$test['id'], $attempted);
          $isLocked = !$test['is_free'] && !Auth::isPremium();
        ?>
        <div class="col-md-6">
          <div class="test-card card border-0 shadow-sm h-100 <?= $isLocked ? 'test-card-locked' : '' ?>">
            <div class="card-body p-4">
              <div class="d-flex align-items-start justify-content-between mb-2">
                <span class="badge mb-1" style="background:<?= e($test['cat_color']) ?>22;color:<?= e($test['cat_color']) ?>">
                  <?= e($test['cat_name']) ?>
                </span>
                <div class="d-flex gap-1">
                  <?php if ($isAttempted): ?>
                  <span class="badge bg-success-soft text-success"><i class="bi bi-check2 me-1"></i>Done</span>
                  <?php endif; ?>
                  <?php if ($test['is_free']): ?>
                  <span class="badge bg-success text-white fw-600">FREE</span>
                  <?php else: ?>
                  <span class="badge bg-accent-soft text-accent fw-600">
                    <?= $isLocked ? '<i class="bi bi-lock-fill me-1"></i>' : '' ?>Premium
                  </span>
                  <?php endif; ?>
                </div>
              </div>
              <h5 class="fw-600 mb-2 lh-sm"><?= e($test['title']) ?></h5>
              <?php if ($test['description']): ?>
              <p class="text-muted small mb-3"><?= e(truncate($test['description'], 60)) ?></p>
              <?php endif; ?>
              <div class="d-flex flex-wrap gap-3 text-muted small mb-3">
                <span title="Questions"><i class="bi bi-question-circle me-1"></i><?= $test['total_questions'] ?> Qs</span>
                <span title="Duration"><i class="bi bi-clock me-1"></i><?= $test['duration'] ?> min</span>
                <span title="Marking"><i class="bi bi-check-circle me-1 text-success"></i>+<?= $test['marks_correct'] ?> / <i class="bi bi-dash-circle text-danger"></i><?= $test['marks_negative'] ?></span>
                <span title="Attempts"><i class="bi bi-people me-1"></i><?= number_format($test['attempt_count']) ?></span>
              </div>
              <div class="d-flex align-items-center justify-content-between">
                <?php if ($isLocked): ?>
                  <a href="#" class="btn btn-outline-accent btn-sm fw-600">
                    <i class="bi bi-lock-fill me-1"></i>Unlock Premium
                  </a>
                <?php elseif ($isAttempted): ?>
                  <div class="d-flex gap-2">
                    <a href="<?= url('test.php?id=' . $test['id']) ?>" class="btn btn-outline-primary btn-sm fw-500">Retry</a>
                    <a href="<?= url('result.php?test=' . $test['id'] . '&user=' . $userId) ?>" class="btn btn-primary btn-sm fw-600">Analysis</a>
                  </div>
                <?php else: ?>
                  <a href="<?= Auth::check() ? url('test.php?id=' . $test['id']) : url('login.php') ?>"
                     class="btn btn-primary btn-sm fw-600">
                    <i class="bi bi-play-fill me-1"></i><?= Auth::check() ? 'Start Test' : 'Login to Start' ?>
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <div class="mt-4">
        <?php
        $baseUrl = url('exams.php?') . ($categoryId ? 'category=' . $categoryId . '&' : '') . ($search ? 'q=' . urlencode($search) . '&' : '') . 'sort=' . $sort;
        echo paginationLinks($pag, $baseUrl);
        ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

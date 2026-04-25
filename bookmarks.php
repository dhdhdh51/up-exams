<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();
Auth::requireAuth();

$userId  = Auth::id();
$page    = max(1, (int) ($_GET['page'] ?? 1));
$catId   = (int) ($_GET['category'] ?? 0);

$where  = ['b.user_id=?'];
$params = [$userId];
if ($catId) { $where[] = 'q.category_id=?'; $params[] = $catId; }
$whereSQL = 'WHERE ' . implode(' AND ', $where);

$total   = (int) DB::scalar("SELECT COUNT(*) FROM bookmarks b JOIN questions q ON q.id=b.question_id $whereSQL", $params);
$pag     = paginate($total, $page, 10);

$bookmarks = DB::query(
    "SELECT b.id AS bm_id, b.created_at AS bm_date, q.*, c.name AS cat_name, c.color AS cat_color, tp.name AS topic_name
     FROM bookmarks b
     JOIN questions q ON q.id=b.question_id
     JOIN categories c ON c.id=q.category_id
     LEFT JOIN topics tp ON tp.id=q.topic_id
     $whereSQL ORDER BY b.created_at DESC
     LIMIT {$pag['perPage']} OFFSET {$pag['offset']}",
    $params
);

$qIds = array_column($bookmarks, 'id');
$optionMap = [];
if ($qIds) {
    $ph = implode(',', array_fill(0, count($qIds), '?'));
    $opts = DB::query("SELECT * FROM options WHERE question_id IN ($ph) ORDER BY sort_order", $qIds);
    foreach ($opts as $o) { $optionMap[$o['question_id']][] = $o; }
}

$categories = DB::query("SELECT * FROM categories WHERE status=1 ORDER BY sort_order");

$pageTitle = 'Bookmarked Questions';
include __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
    <div>
      <h1 class="fw-800 mb-1 fs-2"><i class="bi bi-bookmark-fill text-warning me-2"></i>My Bookmarks</h1>
      <p class="text-muted mb-0"><?= $total ?> saved questions</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="<?= url('bookmarks.php') ?>" class="badge-filter <?= !$catId ? 'active' : '' ?>">All</a>
      <?php foreach ($categories as $cat): ?>
      <a href="?category=<?= $cat['id'] ?>" class="badge-filter <?= $catId===(int)$cat['id'] ? 'active' : '' ?>"
         style="<?= $catId===(int)$cat['id'] ? 'background:' . $cat['color'] . ';color:#fff' : '' ?>">
        <?= e($cat['name']) ?>
      </a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (empty($bookmarks)): ?>
  <div class="text-center py-5">
    <i class="bi bi-bookmark text-muted" style="font-size:3rem"></i>
    <h5 class="fw-600 mt-3">No bookmarks yet</h5>
    <p class="text-muted">Bookmark questions during tests to review them later.</p>
    <a href="<?= url('exams.php') ?>" class="btn btn-primary fw-600">Start a Test</a>
  </div>
  <?php else: ?>
  <div class="row g-3">
    <?php foreach ($bookmarks as $q): ?>
    <div class="col-12">
      <div class="card border-0 shadow-sm p-4" id="bm-<?= $q['bm_id'] ?>">
        <div class="d-flex align-items-start gap-3">
          <div class="flex-grow-1">
            <div class="d-flex flex-wrap gap-2 mb-2">
              <span class="badge" style="background:<?= e($q['cat_color']) ?>22;color:<?= e($q['cat_color']) ?>">
                <?= e($q['cat_name']) ?>
              </span>
              <?php if ($q['topic_name']): ?>
              <span class="badge bg-light text-dark small"><?= e($q['topic_name']) ?></span>
              <?php endif; ?>
              <?= difficultyBadge($q['difficulty']) ?>
            </div>
            <p class="fw-500 mb-3"><?= nl2br(e($q['question_en'])) ?></p>
            <?php if ($q['question_hi'] && $q['question_hi'] !== $q['question_en']): ?>
            <p class="text-muted small mb-3 fst-italic"><?= nl2br(e($q['question_hi'])) ?></p>
            <?php endif; ?>

            <div class="row g-2 mb-3">
              <?php foreach ($optionMap[$q['id']] ?? [] as $opt): ?>
              <div class="col-md-6">
                <div class="option-display <?= $opt['is_correct'] ? 'option-correct' : '' ?>">
                  <?php if ($opt['is_correct']): ?>
                  <i class="bi bi-check-circle-fill text-success me-2"></i>
                  <?php else: ?>
                  <i class="bi bi-circle text-muted me-2"></i>
                  <?php endif; ?>
                  <?= e($opt['option_en']) ?>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
            <?php if ($q['explanation_en']): ?>
            <details class="small text-muted">
              <summary class="text-primary fw-500 small"><i class="bi bi-lightbulb me-1"></i>Explanation</summary>
              <p class="mt-2 mb-0"><?= nl2br(e($q['explanation_en'])) ?></p>
            </details>
            <?php endif; ?>
          </div>
          <button class="btn btn-icon btn-ghost text-warning bookmark-remove" data-bm="<?= $q['bm_id'] ?>" data-qid="<?= $q['id'] ?>" title="Remove bookmark">
            <i class="bi bi-bookmark-x-fill fs-5"></i>
          </button>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="mt-4">
    <?php echo paginationLinks($pag, url('bookmarks.php?') . ($catId ? 'category=' . $catId : '')); ?>
  </div>
  <?php endif; ?>
</div>

<?php
$extraScripts = <<<'JS'
<script>
document.querySelectorAll('.bookmark-remove').forEach(btn => {
  btn.addEventListener('click', function() {
    const qid = this.dataset.qid;
    const bm  = this.dataset.bm;
    if (!confirm('Remove this bookmark?')) return;
    fetch(APP_URL + '/api/bookmark.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json','X-CSRF-Token': CSRF_TOKEN},
      body: JSON.stringify({ question_id: qid })
    }).then(r => r.json()).then(d => {
      if (!d.bookmarked) document.getElementById('bm-' + bm)?.remove();
    });
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
?>

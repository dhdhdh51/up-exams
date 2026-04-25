<?php
require_once __DIR__ . '/auth.php';
$adminPageTitle = 'Manage Questions';

$error   = $success = '';
$action  = $_GET['action'] ?? 'list';
$catId   = (int) ($_GET['category'] ?? 0);
$search  = sanitize($_GET['q'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));

$categories = DB::query("SELECT * FROM categories WHERE status=1 ORDER BY sort_order");
$topics     = $catId ? DB::query("SELECT * FROM topics WHERE category_id=? ORDER BY sort_order", [$catId]) : [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::requireValid();
    $formAction = $_POST['form_action'] ?? '';

    if ($formAction === 'delete_question') {
        $qid = (int) ($_POST['question_id'] ?? 0);
        DB::execute("DELETE FROM questions WHERE id=?", [$qid]);
        flash('success', 'Question deleted.');
        redirect(url('admin/questions.php' . ($catId ? '?category=' . $catId : '')));
    }

    if (in_array($formAction, ['add_question', 'edit_question'])) {
        $qid       = (int) ($_POST['question_id'] ?? 0);
        $qEn       = sanitize($_POST['question_en'] ?? '');
        $qHi       = sanitize($_POST['question_hi'] ?? '');
        $expEn     = sanitize($_POST['explanation_en'] ?? '');
        $expHi     = sanitize($_POST['explanation_hi'] ?? '');
        $diff      = in_array($_POST['difficulty'] ?? '', ['easy','medium','hard']) ? $_POST['difficulty'] : 'medium';
        $topicId   = (int) ($_POST['topic_id'] ?? 0) ?: null;
        $qCatId    = (int) ($_POST['category_id'] ?? 0);
        $tags      = sanitize($_POST['tags'] ?? '');
        $opts      = $_POST['options'] ?? [];
        $correct   = (int) ($_POST['correct_option'] ?? 0);

        if (!$qEn || !$qCatId || count($opts) < 2) {
            $error = 'Question, category, and at least 2 options are required.';
        } else {
            $hash = questionHash($qEn);

            // Check duplicate (skip self when editing)
            $existingHash = DB::scalar(
                "SELECT id FROM questions WHERE hash=?" . ($qid ? " AND id!=?" : ''),
                $qid ? [$hash, $qid] : [$hash]
            );
            if ($existingHash) {
                $error = 'A very similar question already exists (duplicate detected).';
            } else {
                DB::beginTransaction();
                try {
                    if ($formAction === 'add_question') {
                        $qid = DB::insert(
                            "INSERT INTO questions (category_id,topic_id,question_en,question_hi,explanation_en,explanation_hi,difficulty,tags,hash,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)",
                            [$qCatId,$topicId,$qEn,$qHi,$expEn,$expHi,$diff,$tags,$hash,Auth::id()]
                        );
                        $success = 'Question added.';
                    } else {
                        DB::execute(
                            "UPDATE questions SET category_id=?,topic_id=?,question_en=?,question_hi=?,explanation_en=?,explanation_hi=?,difficulty=?,tags=?,hash=? WHERE id=?",
                            [$qCatId,$topicId,$qEn,$qHi,$expEn,$expHi,$diff,$tags,$hash,$qid]
                        );
                        DB::execute("DELETE FROM options WHERE question_id=?", [$qid]);
                        $success = 'Question updated.';
                    }
                    // Save options
                    foreach ($opts as $i => $opt) {
                        $optEn = sanitize($opt['en'] ?? '');
                        $optHi = sanitize($opt['hi'] ?? '');
                        if (!$optEn) continue;
                        DB::execute(
                            "INSERT INTO options (question_id,option_en,option_hi,is_correct,sort_order) VALUES (?,?,?,?,?)",
                            [$qid,$optEn,$optHi,$i===$correct?1:0,$i]
                        );
                    }
                    DB::commit();
                    flash('success', $success);
                    redirect(url('admin/questions.php?category=' . $qCatId));
                } catch (Throwable $e) {
                    DB::rollback();
                    $error = 'Error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Edit mode
$editQ    = null;
$editOpts = [];
if ($action === 'edit' && isset($_GET['id'])) {
    $editQ    = DB::queryOne("SELECT * FROM questions WHERE id=?", [(int)$_GET['id']]);
    $editOpts = $editQ ? DB::query("SELECT * FROM options WHERE question_id=? ORDER BY sort_order", [$editQ['id']]) : [];
}

// List
$where  = ['q.status=1'];
$params = [];
if ($catId) { $where[] = 'q.category_id=?'; $params[] = $catId; }
if ($search){ $where[] = 'q.question_en LIKE ?'; $params[] = "%$search%"; }
$whereSQL = 'WHERE ' . implode(' AND ', $where);

$total = (int) DB::scalar("SELECT COUNT(*) FROM questions q $whereSQL", $params);
$pag   = paginate($total, $page);

$questions = DB::query(
    "SELECT q.*, c.name AS cat_name, t.name AS topic_name FROM questions q
     JOIN categories c ON c.id=q.category_id LEFT JOIN topics t ON t.id=q.topic_id
     $whereSQL ORDER BY q.created_at DESC LIMIT {$pag['perPage']} OFFSET {$pag['offset']}",
    $params
);

include __DIR__ . '/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <h5 class="fw-700 mb-0">Questions <span class="badge bg-primary ms-1"><?= number_format($total) ?></span></h5>
  <button class="btn btn-primary fw-600" data-bs-toggle="modal" data-bs-target="#questionModal">
    <i class="bi bi-plus-lg me-1"></i> Add Question
  </button>
</div>

<?php if ($error): ?>
<div class="alert alert-danger py-2"><?= e($error) ?></div>
<?php endif; ?>

<!-- Filters -->
<div class="card border-0 shadow-sm p-3 mb-4">
  <form class="row g-2 align-items-end">
    <div class="col-md-3">
      <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>" <?= $catId===(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-5">
      <div class="input-group input-group-sm">
        <input type="text" name="q" class="form-control" placeholder="Search questions..." value="<?= e($search) ?>">
        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
      </div>
    </div>
    <?php if ($catId): ?><input type="hidden" name="category" value="<?= $catId ?>"><?php endif; ?>
  </form>
</div>

<!-- Table -->
<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-header">
          <tr>
            <th class="ps-4" style="width:50px">#</th>
            <th>Question</th>
            <th>Category / Topic</th>
            <th>Difficulty</th>
            <th>Options</th>
            <th class="pe-4 text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($questions as $i => $q): ?>
          <tr>
            <td class="ps-4 text-muted small"><?= $pag['offset'] + $i + 1 ?></td>
            <td style="max-width:300px">
              <div class="fw-500 small"><?= e(truncate($q['question_en'], 80)) ?></div>
              <?php if ($q['tags']): ?>
              <div class="mt-1">
                <?php foreach (explode(',', $q['tags']) as $tag): ?>
                <span class="badge bg-light text-dark" style="font-size:10px"><?= e(trim($tag)) ?></span>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
            </td>
            <td>
              <div class="fw-500 small"><?= e($q['cat_name']) ?></div>
              <?php if ($q['topic_name']): ?>
              <div class="text-muted" style="font-size:11px"><?= e($q['topic_name']) ?></div>
              <?php endif; ?>
            </td>
            <td><?= difficultyBadge($q['difficulty']) ?></td>
            <td>
              <?php $optCount = DB::scalar("SELECT COUNT(*) FROM options WHERE question_id=?", [$q['id']]); ?>
              <span class="badge bg-light text-dark"><?= $optCount ?> opts</span>
            </td>
            <td class="pe-4 text-end">
              <a href="?action=edit&id=<?= $q['id'] ?><?= $catId ? '&category=' . $catId : '' ?>"
                 class="btn btn-outline-primary btn-xs me-1">Edit</a>
              <form method="POST" class="d-inline" onsubmit="return confirm('Delete this question?')">
                <?= CSRF::field() ?>
                <input type="hidden" name="form_action" value="delete_question">
                <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-xs">Delete</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="mt-4">
  <?php echo paginationLinks($pag, url('admin/questions.php?') . ($catId ? 'category=' . $catId . '&' : '') . ($search ? 'q=' . urlencode($search) . '&' : '')); ?>
</div>

<!-- Add/Edit Question Modal -->
<div class="modal fade" id="questionModal" tabindex="-1" <?= $editQ ? 'data-show="true"' : '' ?>>
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <form method="POST" id="questionForm">
        <?= CSRF::field() ?>
        <input type="hidden" name="form_action" value="<?= $editQ ? 'edit_question' : 'add_question' ?>">
        <?php if ($editQ): ?>
        <input type="hidden" name="question_id" value="<?= $editQ['id'] ?>">
        <?php endif; ?>

        <div class="modal-header border-0">
          <h5 class="modal-title fw-700"><?= $editQ ? 'Edit Question' : 'Add New Question' ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label fw-500">Category <span class="text-danger">*</span></label>
              <select name="category_id" id="qCategorySelect" class="form-select" required onchange="loadTopics(this.value)">
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= ($editQ['category_id']??$catId)===(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-500">Topic</label>
              <select name="topic_id" id="qTopicSelect" class="form-select">
                <option value="">Select Topic</option>
                <?php foreach ($topics as $t): ?>
                <option value="<?= $t['id'] ?>" <?= ($editQ['topic_id']??0)===(int)$t['id']?'selected':'' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-500">Difficulty</label>
              <select name="difficulty" class="form-select">
                <?php foreach (['easy','medium','hard'] as $d): ?>
                <option value="<?= $d ?>" <?= ($editQ['difficulty']??'medium')===$d?'selected':'' ?>><?= ucfirst($d) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-500">Question (English) <span class="text-danger">*</span></label>
              <textarea name="question_en" class="form-control" rows="3" required><?= e($editQ['question_en'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
              <label class="form-label fw-500">Question (Hindi)</label>
              <textarea name="question_hi" class="form-control" rows="2"><?= e($editQ['question_hi'] ?? '') ?></textarea>
            </div>

            <!-- Options -->
            <div class="col-12">
              <label class="form-label fw-500">Options <span class="text-danger">*</span></label>
              <div class="row g-2" id="optionsGrid">
                <?php
                $defaultOpts = $editOpts ?: [['option_en'=>'','option_hi'=>'','is_correct'=>0],['option_en'=>'','option_hi'=>'','is_correct'=>0],['option_en'=>'','option_hi'=>'','is_correct'=>0],['option_en'=>'','option_hi'=>'','is_correct'=>0]];
                foreach ($defaultOpts as $oi => $opt):
                ?>
                <div class="col-md-6">
                  <div class="option-input-card p-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                      <input type="radio" name="correct_option" value="<?= $oi ?>" class="form-check-input"
                             <?= $opt['is_correct'] ? 'checked' : '' ?> required>
                      <span class="fw-600 small">Option <?= chr(65+$oi) ?></span>
                      <span class="badge bg-success-soft text-success ms-auto" style="<?= $opt['is_correct'] ? '' : 'display:none' ?>">Correct</span>
                    </div>
                    <input type="text" name="options[<?= $oi ?>][en]" class="form-control form-control-sm mb-1"
                           placeholder="English option" value="<?= e($opt['option_en'] ?? '') ?>" required>
                    <input type="text" name="options[<?= $oi ?>][hi]" class="form-control form-control-sm"
                           placeholder="Hindi option (optional)" value="<?= e($opt['option_hi'] ?? '') ?>">
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="col-12">
              <label class="form-label fw-500">Explanation (English)</label>
              <textarea name="explanation_en" class="form-control" rows="2"><?= e($editQ['explanation_en'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
              <label class="form-label fw-500">Explanation (Hindi)</label>
              <textarea name="explanation_hi" class="form-control" rows="2"><?= e($editQ['explanation_hi'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
              <label class="form-label fw-500">Tags (comma-separated)</label>
              <input type="text" name="tags" class="form-control" placeholder="e.g. history, freedom struggle, 1857"
                     value="<?= e($editQ['tags'] ?? '') ?>">
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary fw-600">
            <i class="bi bi-save me-1"></i><?= $editQ ? 'Update Question' : 'Save Question' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$adminExtraScripts = <<<'JS'
<script>
// Auto-open modal in edit mode
document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('questionModal')?.dataset.show === 'true') {
    new bootstrap.Modal(document.getElementById('questionModal')).show();
  }
});

// Show "Correct" badge on radio select
document.querySelectorAll('input[name="correct_option"]').forEach(r => {
  r.addEventListener('change', function() {
    document.querySelectorAll('.option-input-card .badge').forEach(b => b.style.display='none');
    this.closest('.option-input-card').querySelector('.badge').style.display='';
  });
});

// Load topics by category
function loadTopics(catId) {
  if (!catId) return;
  fetch(APP_URL + '/api/admin.php?action=topics&category_id=' + catId, {
    headers: {'X-CSRF-Token': CSRF_TOKEN}
  }).then(r => r.json()).then(d => {
    const sel = document.getElementById('qTopicSelect');
    sel.innerHTML = '<option value="">Select Topic</option>';
    d.data.forEach(t => sel.innerHTML += `<option value="${t.id}">${t.name}</option>`);
  });
}
</script>
JS;
include __DIR__ . '/footer.php';
?>

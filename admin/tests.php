<?php
require_once __DIR__ . '/auth.php';
$adminPageTitle = 'Manage Tests';

$error = $success = '';
$catId = (int) ($_GET['category'] ?? 0);
$page  = max(1, (int) ($_GET['page'] ?? 1));
$categories = DB::query("SELECT * FROM categories WHERE status=1 ORDER BY sort_order");

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::requireValid();
    $formAction = $_POST['form_action'] ?? '';

    if ($formAction === 'toggle_test') {
        $tid = (int) ($_POST['test_id'] ?? 0);
        DB::execute("UPDATE tests SET is_active = NOT is_active WHERE id=?", [$tid]);
        flash('success', 'Test status toggled.');
        redirect(url('admin/tests.php' . ($catId ? '?category=' . $catId : '')));
    }

    if ($formAction === 'delete_test') {
        $tid = (int) ($_POST['test_id'] ?? 0);
        DB::execute("DELETE FROM tests WHERE id=?", [$tid]);
        flash('success', 'Test deleted.');
        redirect(url('admin/tests.php' . ($catId ? '?category=' . $catId : '')));
    }

    if (in_array($formAction, ['add_test','edit_test'])) {
        $tid      = (int) ($_POST['test_id'] ?? 0);
        $tCatId   = (int) ($_POST['category_id'] ?? 0);
        $title    = sanitize($_POST['title'] ?? '');
        $titleHi  = sanitize($_POST['title_hi'] ?? '');
        $desc     = sanitize($_POST['description'] ?? '');
        $numQ     = max(1, (int)($_POST['total_questions'] ?? 25));
        $duration = max(1, (int)($_POST['duration'] ?? 60));
        $mCorrect = (float)($_POST['marks_correct'] ?? 1);
        $mNeg     = (float)($_POST['marks_negative'] ?? 0.25);
        $isFree   = isset($_POST['is_free']) ? 1 : 0;
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $qSelect  = $_POST['question_ids'] ?? []; // from multi-select

        if (!$title || !$tCatId) { $error = 'Title and category are required.'; }
        else {
            DB::beginTransaction();
            try {
                if ($formAction === 'add_test') {
                    $tid = DB::insert(
                        "INSERT INTO tests (category_id,title,title_hi,description,total_questions,duration,marks_correct,marks_negative,is_free,is_active,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)",
                        [$tCatId,$title,$titleHi,$desc,$numQ,$duration,$mCorrect,$mNeg,$isFree,$isActive,Auth::id()]
                    );
                    $success = 'Test created.';
                } else {
                    DB::execute(
                        "UPDATE tests SET category_id=?,title=?,title_hi=?,description=?,total_questions=?,duration=?,marks_correct=?,marks_negative=?,is_free=?,is_active=? WHERE id=?",
                        [$tCatId,$title,$titleHi,$desc,$numQ,$duration,$mCorrect,$mNeg,$isFree,$isActive,$tid]
                    );
                    DB::execute("DELETE FROM test_questions WHERE test_id=?", [$tid]);
                    $success = 'Test updated.';
                }

                // Assign questions (auto if none selected)
                if ($qSelect) {
                    foreach ($qSelect as $i => $qid) {
                        DB::execute("INSERT IGNORE INTO test_questions (test_id,question_id,sort_order) VALUES (?,?,?)", [$tid,(int)$qid,$i]);
                    }
                } else {
                    // Auto-assign random questions from category
                    $availQ = DB::query(
                        "SELECT q.id FROM questions q WHERE q.category_id=? AND q.status=1
                         AND q.id NOT IN (SELECT tq.question_id FROM test_questions tq)
                         ORDER BY RAND() LIMIT ?",
                        [$tCatId, $numQ]
                    );
                    foreach ($availQ as $i => $q) {
                        DB::execute("INSERT IGNORE INTO test_questions (test_id,question_id,sort_order) VALUES (?,?,?)", [$tid,$q['id'],$i]);
                    }
                    // Update total_questions to actual count
                    $assigned = DB::scalar("SELECT COUNT(*) FROM test_questions WHERE test_id=?", [$tid]);
                    DB::execute("UPDATE tests SET total_questions=? WHERE id=?", [$assigned, $tid]);
                }

                DB::commit();
                flash('success', $success);
                redirect(url('admin/tests.php?category=' . $tCatId));
            } catch (Throwable $e) {
                DB::rollback();
                $error = 'Error: ' . $e->getMessage();
            }
        }
    }
}

// List tests
$where  = [];
$params = [];
if ($catId) { $where[] = 't.category_id=?'; $params[] = $catId; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int) DB::scalar("SELECT COUNT(*) FROM tests t $whereSQL", $params);
$pag   = paginate($total, $page);

$tests = DB::query(
    "SELECT t.*,c.name AS cat_name,c.color AS cat_color,
     (SELECT COUNT(*) FROM test_questions tq WHERE tq.test_id=t.id) AS q_count,
     (SELECT COUNT(*) FROM results r WHERE r.test_id=t.id) AS attempt_count
     FROM tests t JOIN categories c ON c.id=t.category_id
     $whereSQL ORDER BY t.created_at DESC LIMIT {$pag['perPage']} OFFSET {$pag['offset']}",
    $params
);

$editTest = null;
if (isset($_GET['edit'])) {
    $editTest = DB::queryOne("SELECT * FROM tests WHERE id=?", [(int)$_GET['edit']]);
}

include __DIR__ . '/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <h5 class="fw-700 mb-0">Tests <span class="badge bg-primary ms-1"><?= number_format($total) ?></span></h5>
  <button class="btn btn-primary fw-600" data-bs-toggle="modal" data-bs-target="#testModal">
    <i class="bi bi-plus-lg me-1"></i> Create Test
  </button>
</div>

<?php if ($error): ?>
<div class="alert alert-danger py-2"><?= e($error) ?></div>
<?php endif; ?>

<!-- Category filter -->
<div class="d-flex gap-2 mb-4 flex-wrap">
  <a href="<?= url('admin/tests.php') ?>" class="btn btn-sm <?= !$catId ? 'btn-primary' : 'btn-outline-secondary' ?>">All</a>
  <?php foreach ($categories as $cat): ?>
  <a href="?category=<?= $cat['id'] ?>" class="btn btn-sm <?= $catId===(int)$cat['id'] ? 'btn-primary' : 'btn-outline-secondary' ?>">
    <?= e($cat['name']) ?>
  </a>
  <?php endforeach; ?>
</div>

<!-- Table -->
<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-header">
          <tr>
            <th class="ps-4">#</th>
            <th>Test Title</th>
            <th>Category</th>
            <th>Questions</th>
            <th>Duration</th>
            <th>Type</th>
            <th>Attempts</th>
            <th>Status</th>
            <th class="pe-4 text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tests as $i => $t): ?>
          <tr>
            <td class="ps-4 text-muted small"><?= $pag['offset'] + $i + 1 ?></td>
            <td>
              <div class="fw-500 small"><?= e(truncate($t['title'], 45)) ?></div>
              <div class="text-muted" style="font-size:11px">+<?= $t['marks_correct'] ?> / -<?= $t['marks_negative'] ?></div>
            </td>
            <td>
              <span class="badge" style="background:<?= e($t['cat_color']) ?>22;color:<?= e($t['cat_color']) ?>">
                <?= e($t['cat_name']) ?>
              </span>
            </td>
            <td><span class="fw-600"><?= $t['q_count'] ?></span><span class="text-muted small">/?= $t['total_questions'] ?></span></td>
            <td class="small"><?= $t['duration'] ?> min</td>
            <td>
              <span class="badge <?= $t['is_free'] ? 'bg-success text-white' : 'bg-accent-soft text-accent' ?>">
                <?= $t['is_free'] ? 'Free' : 'Premium' ?>
              </span>
            </td>
            <td class="small fw-500"><?= number_format($t['attempt_count']) ?></td>
            <td>
              <form method="POST" class="d-inline">
                <?= CSRF::field() ?>
                <input type="hidden" name="form_action" value="toggle_test">
                <input type="hidden" name="test_id" value="<?= $t['id'] ?>">
                <button type="submit" class="btn btn-xs <?= $t['is_active'] ? 'btn-success' : 'btn-outline-secondary' ?>" title="Toggle">
                  <?= $t['is_active'] ? 'Active' : 'Inactive' ?>
                </button>
              </form>
            </td>
            <td class="pe-4 text-end">
              <a href="?edit=<?= $t['id'] ?><?= $catId ? '&category=' . $catId : '' ?>" class="btn btn-outline-primary btn-xs me-1">Edit</a>
              <form method="POST" class="d-inline" onsubmit="return confirm('Delete this test and all its data?')">
                <?= CSRF::field() ?>
                <input type="hidden" name="form_action" value="delete_test">
                <input type="hidden" name="test_id" value="<?= $t['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-xs">Del</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="mt-4"><?= paginationLinks($pag, url('admin/tests.php?') . ($catId ? 'category=' . $catId : '')) ?></div>

<!-- Test Modal -->
<div class="modal fade" id="testModal" tabindex="-1" <?= $editTest ? 'data-show="true"' : '' ?>>
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST">
        <?= CSRF::field() ?>
        <input type="hidden" name="form_action" value="<?= $editTest ? 'edit_test' : 'add_test' ?>">
        <?php if ($editTest): ?><input type="hidden" name="test_id" value="<?= $editTest['id'] ?>"><?php endif; ?>
        <div class="modal-header border-0">
          <h5 class="modal-title fw-700"><?= $editTest ? 'Edit Test' : 'Create New Test' ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-500">Category <span class="text-danger">*</span></label>
              <select name="category_id" class="form-select" required>
                <option value="">Select</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= ($editTest['category_id']??$catId)===(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-500">No. of Questions</label>
              <input type="number" name="total_questions" class="form-control" min="1" max="200" value="<?= $editTest['total_questions'] ?? 25 ?>">
              <div class="form-text">Leave questions unselected to auto-assign from pool.</div>
            </div>
            <div class="col-12">
              <label class="form-label fw-500">Title (English) <span class="text-danger">*</span></label>
              <input type="text" name="title" class="form-control" required value="<?= e($editTest['title'] ?? '') ?>" placeholder="e.g. UP Home Guard Full Test #1">
            </div>
            <div class="col-12">
              <label class="form-label fw-500">Title (Hindi)</label>
              <input type="text" name="title_hi" class="form-control" value="<?= e($editTest['title_hi'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-500">Duration (min)</label>
              <input type="number" name="duration" class="form-control" min="1" value="<?= $editTest['duration'] ?? 60 ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-500">Marks (Correct)</label>
              <input type="number" name="marks_correct" class="form-control" step="0.25" min="0.25" value="<?= $editTest['marks_correct'] ?? 1 ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-500">Marks (Negative)</label>
              <input type="number" name="marks_negative" class="form-control" step="0.25" min="0" value="<?= $editTest['marks_negative'] ?? 0.25 ?>">
            </div>
            <div class="col-12">
              <label class="form-label fw-500">Description</label>
              <textarea name="description" class="form-control" rows="2"><?= e($editTest['description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_free" id="isFree" <?= ($editTest['is_free']??1) ? 'checked' : '' ?>>
                <label class="form-check-label fw-500" for="isFree">Free Test</label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= ($editTest['is_active']??1) ? 'checked' : '' ?>>
                <label class="form-check-label fw-500" for="isActive">Active (Published)</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary fw-600">
            <i class="bi bi-save me-1"></i><?= $editTest ? 'Update Test' : 'Create Test' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$adminExtraScripts = $editTest ? "<script>document.addEventListener('DOMContentLoaded',()=>new bootstrap.Modal(document.getElementById('testModal')).show());</script>" : '';
include __DIR__ . '/footer.php';
?>

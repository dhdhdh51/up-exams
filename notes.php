<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();
Auth::requireAuth();

$userId = Auth::id();
$error  = $success = '';

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::requireValid();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_note') {
        $title   = sanitize($_POST['title'] ?? '');
        $content = sanitize($_POST['content'] ?? '');
        $noteId  = (int) ($_POST['note_id'] ?? 0);

        if (!$content) { $error = 'Note content is required.'; }
        elseif ($noteId) {
            $exists = DB::scalar("SELECT id FROM notes WHERE id=? AND user_id=?", [$noteId, $userId]);
            if ($exists) {
                DB::execute("UPDATE notes SET title=?,content=? WHERE id=?", [$title, $content, $noteId]);
                $success = 'Note updated.';
            }
        } else {
            DB::insert("INSERT INTO notes (user_id,title,content) VALUES (?,?,?)", [$userId, $title, $content]);
            $success = 'Note saved.';
        }
    } elseif ($action === 'delete_note') {
        $noteId = (int) ($_POST['note_id'] ?? 0);
        DB::execute("DELETE FROM notes WHERE id=? AND user_id=?", [$noteId, $userId]);
        $success = 'Note deleted.';
    }
}

$notes = DB::query(
    "SELECT * FROM notes WHERE user_id=? AND question_id IS NULL ORDER BY updated_at DESC",
    [$userId]
);
$editNote = null;
if (isset($_GET['edit'])) {
    $editNote = DB::queryOne("SELECT * FROM notes WHERE id=? AND user_id=?", [(int)$_GET['edit'], $userId]);
}

$pageTitle = 'My Notes';
include __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <div class="d-flex align-items-center justify-content-between mb-4">
    <div>
      <h1 class="fw-800 mb-1 fs-2"><i class="bi bi-journal-text text-success me-2"></i>My Notes</h1>
      <p class="text-muted mb-0">Personal study notes for revision</p>
    </div>
    <button class="btn btn-primary fw-600" data-bs-toggle="modal" data-bs-target="#noteModal">
      <i class="bi bi-plus-lg me-1"></i> New Note
    </button>
  </div>

  <?php if ($error): ?>
  <div class="alert alert-danger py-2"><?= e($error) ?></div>
  <?php endif; ?>
  <?php if ($success): ?>
  <div class="alert alert-success py-2"><?= e($success) ?></div>
  <?php endif; ?>

  <?php if (empty($notes)): ?>
  <div class="text-center py-5">
    <i class="bi bi-journal-x text-muted" style="font-size:3rem"></i>
    <h5 class="fw-600 mt-3">No notes yet</h5>
    <p class="text-muted">Create notes to capture important concepts for revision.</p>
    <button class="btn btn-primary fw-600" data-bs-toggle="modal" data-bs-target="#noteModal">
      Create First Note
    </button>
  </div>
  <?php else: ?>
  <div class="row g-3">
    <?php foreach ($notes as $note): ?>
    <div class="col-md-6 col-lg-4">
      <div class="note-card card border-0 shadow-sm h-100 p-4">
        <div class="d-flex align-items-start justify-content-between mb-2">
          <h6 class="fw-700 mb-0 me-2"><?= e($note['title'] ?: 'Untitled Note') ?></h6>
          <div class="d-flex gap-1 flex-shrink-0">
            <a href="?edit=<?= $note['id'] ?>" class="btn btn-icon btn-ghost btn-xs" title="Edit">
              <i class="bi bi-pencil"></i>
            </a>
            <form method="POST" onsubmit="return confirm('Delete this note?')">
              <?= CSRF::field() ?>
              <input type="hidden" name="action" value="delete_note">
              <input type="hidden" name="note_id" value="<?= $note['id'] ?>">
              <button type="submit" class="btn btn-icon btn-ghost btn-xs text-danger" title="Delete">
                <i class="bi bi-trash"></i>
              </button>
            </form>
          </div>
        </div>
        <p class="text-muted small mb-3 flex-grow-1"><?= nl2br(e(truncate($note['content'], 200))) ?></p>
        <div class="text-muted" style="font-size:11px">
          <i class="bi bi-clock me-1"></i><?= timeAgo($note['updated_at']) ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Note Modal -->
<div class="modal fade" id="noteModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <?= CSRF::field() ?>
        <input type="hidden" name="action" value="save_note">
        <?php if ($editNote): ?>
        <input type="hidden" name="note_id" value="<?= $editNote['id'] ?>">
        <?php endif; ?>
        <div class="modal-header border-0">
          <h5 class="modal-title fw-700"><?= $editNote ? 'Edit Note' : 'New Note' ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-500">Title (optional)</label>
            <input type="text" name="title" class="form-control"
                   placeholder="Note title..."
                   value="<?= e($editNote['title'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label fw-500">Content <span class="text-danger">*</span></label>
            <textarea name="content" class="form-control" rows="6" placeholder="Write your note here..." required><?= e($editNote['content'] ?? '') ?></textarea>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary fw-600">
            <i class="bi bi-save me-1"></i><?= $editNote ? 'Update Note' : 'Save Note' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extraScripts = $editNote ? "<script>new bootstrap.Modal(document.getElementById('noteModal')).show();</script>" : '';
include __DIR__ . '/includes/footer.php';
?>

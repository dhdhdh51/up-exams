<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();

$userId = Auth::id();
$today  = date('Y-m-d');

// Get or assign today's quiz question
$dailyQ = DB::queryOne("SELECT dq.*, q.*, c.name AS cat_name FROM daily_quiz dq JOIN questions q ON q.id=dq.question_id JOIN categories c ON c.id=q.category_id WHERE dq.quiz_date=?", [$today]);

if (!$dailyQ) {
    // Pick a random question not used in the last 30 days
    $usedIds = DB::query("SELECT question_id FROM daily_quiz WHERE quiz_date >= DATE_SUB(CURDATE(),INTERVAL 30 DAY)");
    $usedIds = array_column($usedIds, 'question_id') ?: [0];
    $ph = implode(',', array_fill(0, count($usedIds), '?'));
    $q  = DB::queryOne("SELECT id FROM questions WHERE status=1 AND id NOT IN ($ph) ORDER BY RAND() LIMIT 1", $usedIds);
    if ($q) {
        DB::execute("INSERT IGNORE INTO daily_quiz (question_id,quiz_date) VALUES (?,?)", [$q['id'], $today]);
        $dailyQ = DB::queryOne("SELECT dq.*, q.*, c.name AS cat_name FROM daily_quiz dq JOIN questions q ON q.id=dq.question_id JOIN categories c ON c.id=q.category_id WHERE dq.quiz_date=?", [$today]);
    }
}

$options     = $dailyQ ? DB::query("SELECT * FROM options WHERE question_id=? ORDER BY sort_order", [$dailyQ['question_id']]) : [];
$userAnswered = false;
$selectedOpt  = null;
$isCorrect    = null;

// Handle answer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $userId && $dailyQ) {
    CSRF::requireValid();
    $selectedOpt = (int)($_POST['option_id'] ?? 0);
    $correctOpt  = DB::queryOne("SELECT id,is_correct FROM options WHERE id=? AND question_id=?", [$selectedOpt, $dailyQ['question_id']]);
    $isCorrect   = $correctOpt && $correctOpt['is_correct'];
    $userAnswered = true;
    // Bookmark option
    if (!empty($_POST['bookmark'])) {
        DB::execute("INSERT IGNORE INTO bookmarks (user_id,question_id) VALUES (?,?)", [$userId, $dailyQ['question_id']]);
    }
}

$pageTitle = 'Daily Quiz – ' . date('d M Y');
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="text-center mb-4">
        <div class="badge badge-pill bg-warning-soft text-warning mb-2 px-3 py-2">
          <i class="bi bi-lightning-charge-fill me-1"></i> Daily Quiz
        </div>
        <h1 class="fw-800 fs-2">Question of the Day</h1>
        <p class="text-muted"><?= date('l, d F Y') ?></p>
      </div>

      <?php if (!$dailyQ): ?>
      <div class="card border-0 shadow-sm p-5 text-center">
        <i class="bi bi-calendar-x text-muted" style="font-size:3rem"></i>
        <h5 class="fw-600 mt-3">No quiz available today</h5>
        <p class="text-muted">Check back tomorrow!</p>
        <a href="<?= url('exams.php') ?>" class="btn btn-primary fw-600">Practice Mock Tests</a>
      </div>
      <?php else: ?>
      <div class="card border-0 shadow-sm p-4 p-md-5">
        <div class="d-flex align-items-center gap-2 mb-3">
          <span class="badge" style="background:rgba(124,58,237,.1);color:#7c3aed"><?= e($dailyQ['cat_name']) ?></span>
          <?= difficultyBadge($dailyQ['difficulty']) ?>
        </div>

        <div class="fw-600 fs-5 mb-4 lh-sm"><?= nl2br(e($dailyQ['question_en'])) ?></div>
        <?php if ($dailyQ['question_hi'] && $dailyQ['question_hi'] !== $dailyQ['question_en']): ?>
        <div class="text-muted mb-4" style="font-family:'Noto Sans Devanagari',sans-serif"><?= nl2br(e($dailyQ['question_hi'])) ?></div>
        <?php endif; ?>

        <?php if (!$userAnswered): ?>
        <form method="POST">
          <?= CSRF::field() ?>
          <div class="d-flex flex-column gap-2 mb-4">
            <?php $labels = ['A','B','C','D','E']; ?>
            <?php foreach ($options as $i => $opt): ?>
            <label class="option-btn w-100 d-flex align-items-start gap-3" style="cursor:pointer">
              <input type="radio" name="option_id" value="<?= $opt['id'] ?>" class="d-none" required>
              <span class="option-label flex-shrink-0"><?= $labels[$i] ?></span>
              <span><?= e($opt['option_en']) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
          <?php if ($userId): ?>
          <div class="d-flex gap-3 align-items-center mb-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="bookmark" id="bookmarkQ">
              <label class="form-check-label small" for="bookmarkQ">
                <i class="bi bi-bookmark me-1"></i>Bookmark this question
              </label>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-lg fw-700 w-100">Submit Answer</button>
          <?php else: ?>
          <a href="<?= url('login.php') ?>" class="btn btn-primary btn-lg fw-700 w-100">Login to Answer</a>
          <?php endif; ?>
        </form>

        <?php else: ?>
        <!-- Show result -->
        <div class="mb-3">
          <?php foreach ($options as $i => $opt): ?>
          <?php
          $isRight    = (bool)$opt['is_correct'];
          $isSelected = $opt['id'] == $selectedOpt;
          $cls = '';
          if ($isRight)    $cls = 'qa-opt-correct';
          elseif ($isSelected) $cls = 'qa-opt-wrong';
          ?>
          <div class="option-btn <?= $cls ?> mb-2">
            <span class="option-label flex-shrink-0"><?= $labels[$i] ?></span>
            <span><?= e($opt['option_en']) ?></span>
            <?php if ($isRight): ?><i class="bi bi-check-circle-fill text-success ms-auto"></i><?php endif; ?>
            <?php if ($isSelected && !$isRight): ?><i class="bi bi-x-circle-fill text-danger ms-auto"></i><?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="alert <?= $isCorrect ? 'alert-success' : 'alert-danger' ?> d-flex align-items-center gap-2">
          <i class="bi bi-<?= $isCorrect ? 'check-circle-fill' : 'x-circle-fill' ?> fs-5"></i>
          <strong><?= $isCorrect ? 'Correct! Well done! 🎉' : 'Incorrect. Better luck tomorrow!' ?></strong>
        </div>

        <?php if ($dailyQ['explanation_en']): ?>
        <div class="p-3 bg-section rounded-3 mb-4">
          <h6 class="fw-700 mb-2"><i class="bi bi-lightbulb-fill text-warning me-1"></i>Explanation</h6>
          <p class="mb-0 small"><?= nl2br(e($dailyQ['explanation_en'])) ?></p>
        </div>
        <?php endif; ?>

        <div class="d-flex gap-2">
          <a href="<?= url('exams.php') ?>" class="btn btn-primary fw-600 flex-grow-1">Practice More Tests</a>
          <a href="<?= url('bookmarks.php') ?>" class="btn btn-outline-secondary fw-500">My Bookmarks</a>
        </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'JS'
<script>
// Style radio options on click
document.querySelectorAll('.option-btn input[type="radio"]').forEach(r => {
  r.addEventListener('change', function() {
    document.querySelectorAll('.option-btn').forEach(b => b.classList.remove('selected'));
    this.closest('.option-btn').classList.add('selected');
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
?>

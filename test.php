<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();
Auth::requireAuth();

$testId  = (int) ($_GET['id'] ?? 0);
$resume  = !empty($_GET['resume']);
$userId  = Auth::id();

if (!$testId) redirect(url('exams.php'));

$test = DB::queryOne(
    "SELECT t.*, c.name AS cat_name, c.color AS cat_color FROM tests t
     JOIN categories c ON c.id=t.category_id
     WHERE t.id=? AND t.is_active=1",
    [$testId]
);
if (!$test) { flash('error', 'Test not found.'); redirect(url('exams.php')); }

// Premium gate
if (!$test['is_free'] && !Auth::isPremium()) {
    flash('error', 'This is a premium test. Please upgrade your plan.');
    redirect(url('exams.php'));
}

// Check for ongoing attempt
$attempt = DB::queryOne(
    "SELECT * FROM attempts WHERE user_id=? AND test_id=? AND status='ongoing' ORDER BY id DESC LIMIT 1",
    [$userId, $testId]
);

// Instructions screen — shown before test starts
$showInstructions = !$resume && !$attempt && !isset($_GET['start']);

if ($showInstructions) {
    $pageTitle = 'Test Instructions – ' . $test['title'];
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="container py-5">
      <div class="row justify-content-center">
        <div class="col-lg-8">
          <div class="card border-0 shadow-sm p-4 p-md-5">
            <div class="d-flex align-items-center gap-3 mb-4">
              <div class="cat-icon-wrap" style="background:<?= e($test['cat_color']) ?>22">
                <i class="bi bi-clipboard2-check fs-3" style="color:<?= e($test['cat_color']) ?>"></i>
              </div>
              <div>
                <h3 class="fw-800 mb-1"><?= e($test['title']) ?></h3>
                <span class="badge" style="background:<?= e($test['cat_color']) ?>22;color:<?= e($test['cat_color']) ?>">
                  <?= e($test['cat_name']) ?>
                </span>
              </div>
            </div>
            <!-- Test info grid -->
            <div class="row g-3 mb-4">
              <?php $info = [
                ['icon'=>'question-circle','label'=>'Questions','val'=>$test['total_questions'],'color'=>'primary'],
                ['icon'=>'clock','label'=>'Duration','val'=>$test['duration'] . ' min','color'=>'success'],
                ['icon'=>'check-circle','label'=>'Correct','val'=>'+' . $test['marks_correct'],'color'=>'success'],
                ['icon'=>'dash-circle','label'=>'Negative','val'=>'-' . $test['marks_negative'],'color'=>'danger'],
              ];
              foreach ($info as $i): ?>
              <div class="col-6 col-md-3">
                <div class="text-center p-3 bg-section rounded-3">
                  <i class="bi bi-<?= $i['icon'] ?> text-<?= $i['color'] ?> fs-4 d-block mb-1"></i>
                  <div class="fw-700 fs-5"><?= $i['val'] ?></div>
                  <div class="text-muted small"><?= $i['label'] ?></div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
            <!-- Instructions -->
            <div class="instructions-box p-4 rounded-3 mb-4">
              <h6 class="fw-700 mb-3 d-flex align-items-center gap-2">
                <i class="bi bi-info-circle-fill text-primary"></i> General Instructions
              </h6>
              <ol class="text-muted small mb-0" style="line-height:1.9">
                <li>This test contains <strong><?= $test['total_questions'] ?></strong> multiple choice questions.</li>
                <li>Total duration is <strong><?= $test['duration'] ?> minutes</strong>. Timer starts when you click Start.</li>
                <li>Each correct answer carries <strong>+<?= $test['marks_correct'] ?></strong> mark(s).</li>
                <li>Each wrong answer deducts <strong><?= $test['marks_negative'] ?></strong> mark(s) (negative marking).</li>
                <li>Unattempted questions carry <strong>no penalty</strong>.</li>
                <li>Questions appear in <strong>randomized order</strong> each time.</li>
                <li>You can <strong>mark questions for review</strong> using the bookmark icon.</li>
                <li>Use the question palette (right side) to navigate between questions.</li>
                <li>Your progress is saved automatically — you can resume if interrupted.</li>
                <li>Click <strong>Submit Test</strong> when done or it auto-submits on timeout.</li>
                <li>Use the language toggle to switch between Hindi and English.</li>
              </ol>
              <?php if ($test['instructions']): ?>
              <hr>
              <div class="small text-muted mt-3"><?= nl2br(e($test['instructions'])) ?></div>
              <?php endif; ?>
            </div>
            <!-- Legend -->
            <div class="d-flex flex-wrap gap-3 mb-4 small text-muted">
              <span class="d-flex align-items-center gap-2">
                <span class="q-status q-not-visited"></span> Not Visited
              </span>
              <span class="d-flex align-items-center gap-2">
                <span class="q-status q-answered"></span> Answered
              </span>
              <span class="d-flex align-items-center gap-2">
                <span class="q-status q-not-answered"></span> Not Answered
              </span>
              <span class="d-flex align-items-center gap-2">
                <span class="q-status q-marked"></span> Marked for Review
              </span>
            </div>
            <div class="d-flex gap-3">
              <a href="<?= url('exams.php') ?>" class="btn btn-outline-secondary fw-500">
                <i class="bi bi-arrow-left me-1"></i> Back
              </a>
              <a href="<?= url('test.php?id=' . $testId . '&start=1') ?>"
                 class="btn btn-primary btn-lg fw-700 flex-grow-1 text-center">
                <i class="bi bi-play-fill me-2"></i> Start Test Now
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php include __DIR__ . '/includes/footer.php';
    exit;
}

// ─── START / RESUME TEST ────────────────────────────────────

if (!$attempt) {
    // Create new attempt with randomized question order
    $qIds = DB::query(
        "SELECT question_id FROM test_questions WHERE test_id=? ORDER BY sort_order",
        [$testId]
    );
    $qIds = array_column($qIds, 'question_id');
    shuffle($qIds);
    $qOrder = json_encode($qIds);

    $attemptId = DB::insert(
        "INSERT INTO attempts (user_id,test_id,status,started_at,q_order) VALUES (?,?,'ongoing',NOW(),?)",
        [$userId, $testId, $qOrder]
    );
    $attempt = DB::queryOne("SELECT * FROM attempts WHERE id=?", [$attemptId]);
} else {
    $attemptId = $attempt['id'];
}

// Get randomized questions
$qIds = json_decode($attempt['q_order'], true);
if (!$qIds) redirect(url('exams.php'));

// Load questions with options
$placeholders = implode(',', array_fill(0, count($qIds), '?'));
$questions = DB::query(
    "SELECT q.*, t.name AS topic_name FROM questions q
     LEFT JOIN topics t ON t.id=q.topic_id
     WHERE q.id IN ($placeholders) AND q.status=1",
    $qIds
);

// Index by ID to maintain order
$questionMap = [];
foreach ($questions as $q) { $questionMap[$q['id']] = $q; }

// Build ordered array
$orderedQuestions = [];
foreach ($qIds as $qid) {
    if (isset($questionMap[$qid])) $orderedQuestions[] = $questionMap[$qid];
}

// Get options for all questions
$optionRows = DB::query(
    "SELECT * FROM options WHERE question_id IN ($placeholders) ORDER BY sort_order",
    $qIds
);
$optionMap = [];
foreach ($optionRows as $opt) { $optionMap[$opt['question_id']][] = $opt; }

// Get saved answers
$savedAnswers = DB::query(
    "SELECT * FROM attempt_answers WHERE attempt_id=?",
    [$attemptId]
);
$answerMap = [];
foreach ($savedAnswers as $ans) { $answerMap[$ans['question_id']] = $ans; }

// Time remaining
$elapsed     = time() - strtotime($attempt['started_at']);
$totalSecs   = $test['duration'] * 60;
$remaining   = max(0, $totalSecs - $elapsed);

$pageTitle   = $test['title'] . ' – Exam';
$extraHead   = '<link rel="stylesheet" href="' . url('assets/css/exam.css') . '?v=' . APP_VERSION . '">';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= Auth::user()['dark_mode'] ? 'dark' : 'light' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= APP_VERSION ?>">
  <link rel="stylesheet" href="<?= url('assets/css/exam.css') ?>?v=<?= APP_VERSION ?>">
</head>
<body class="exam-body <?= Auth::user()['dark_mode'] ? 'dark-mode' : '' ?>">

<!-- Exam Topbar -->
<div class="exam-topbar">
  <div class="d-flex align-items-center gap-3">
    <div class="exam-logo fw-800">UP<span class="text-accent">Exams</span></div>
    <div class="exam-title d-none d-md-block">
      <span class="fw-600 small"><?= e(truncate($test['title'], 40)) ?></span>
    </div>
  </div>
  <div class="d-flex align-items-center gap-3">
    <!-- Language toggle -->
    <div class="exam-lang-toggle">
      <button class="btn btn-sm" id="langToggleEn" onclick="setLang('en')">EN</button>
      <button class="btn btn-sm" id="langToggleHi" onclick="setLang('hi')">हिं</button>
    </div>
    <!-- Timer -->
    <div class="exam-timer" id="timerDisplay">
      <i class="bi bi-clock me-1"></i>
      <span id="timerText"><?= gmdate('H:i:s', $remaining) ?></span>
    </div>
    <!-- Submit button -->
    <button class="btn btn-danger fw-600 btn-sm d-none d-md-flex align-items-center gap-1" onclick="confirmSubmit()">
      <i class="bi bi-send-fill"></i> Submit
    </button>
  </div>
</div>

<div class="exam-layout">
  <!-- Question Panel -->
  <div class="exam-question-panel" id="questionPanel">

    <!-- Progress bar -->
    <div class="exam-progress">
      <div class="exam-progress-bar" id="progressBar"></div>
    </div>

    <div class="exam-content p-4" id="examContent">
      <!-- Questions are loaded via JS from data below -->
    </div>

    <!-- Navigation -->
    <div class="exam-nav-bar">
      <button class="btn btn-outline-secondary fw-500" id="prevBtn" onclick="navigate(-1)">
        <i class="bi bi-chevron-left me-1"></i> Prev
      </button>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-warning btn-sm fw-500" onclick="toggleMark()" id="markBtn">
          <i class="bi bi-bookmark me-1"></i> Mark for Review
        </button>
        <button class="btn btn-outline-secondary btn-sm fw-500 d-md-none" onclick="togglePalette()">
          <i class="bi bi-grid-3x3"></i>
        </button>
      </div>
      <button class="btn btn-primary fw-500" id="nextBtn" onclick="navigate(1)">
        Next <i class="bi bi-chevron-right ms-1"></i>
      </button>
    </div>
  </div>

  <!-- Palette Sidebar -->
  <div class="exam-sidebar" id="examSidebar">
    <div class="exam-palette-header">
      <h6 class="fw-700 mb-0">Question Palette</h6>
      <button class="btn btn-icon btn-ghost d-md-none" onclick="togglePalette()">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <!-- Status legend -->
    <div class="palette-legend p-3">
      <div class="row g-1 small text-muted">
        <div class="col-6 d-flex align-items-center gap-1"><span class="q-status q-not-visited"></span> Not visited</div>
        <div class="col-6 d-flex align-items-center gap-1"><span class="q-status q-answered"></span> Answered</div>
        <div class="col-6 d-flex align-items-center gap-1"><span class="q-status q-not-answered"></span> Visited</div>
        <div class="col-6 d-flex align-items-center gap-1"><span class="q-status q-marked"></span> Marked</div>
      </div>
    </div>

    <!-- Palette grid -->
    <div class="palette-grid p-3" id="paletteGrid">
      <?php foreach ($orderedQuestions as $i => $q): ?>
      <button class="palette-btn q-not-visited" data-index="<?= $i ?>" onclick="jumpTo(<?= $i ?>)"><?= $i + 1 ?></button>
      <?php endforeach; ?>
    </div>

    <!-- Summary -->
    <div class="palette-summary p-3 border-top">
      <div class="row g-1 text-center small mb-3">
        <div class="col-4">
          <div class="fw-700 text-success" id="countAnswered">0</div>
          <div class="text-muted">Answered</div>
        </div>
        <div class="col-4">
          <div class="fw-700 text-danger" id="countUnanswered">0</div>
          <div class="text-muted">Unanswered</div>
        </div>
        <div class="col-4">
          <div class="fw-700 text-warning" id="countMarked">0</div>
          <div class="text-muted">Marked</div>
        </div>
      </div>
      <button class="btn btn-danger w-100 fw-700" onclick="confirmSubmit()">
        <i class="bi bi-send-fill me-2"></i> Submit Test
      </button>
    </div>
  </div>
</div>

<!-- Submit Confirmation Modal -->
<div class="modal fade" id="submitModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-0">
        <h5 class="modal-title fw-700">Submit Test?</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 text-center mb-3">
          <div class="col-4">
            <div class="fw-700 text-success fs-4" id="modalAnswered">0</div>
            <div class="text-muted small">Answered</div>
          </div>
          <div class="col-4">
            <div class="fw-700 text-danger fs-4" id="modalUnanswered">0</div>
            <div class="text-muted small">Unanswered</div>
          </div>
          <div class="col-4">
            <div class="fw-700 text-warning fs-4" id="modalMarked">0</div>
            <div class="text-muted small">Marked</div>
          </div>
        </div>
        <p class="text-muted small mb-0">Are you sure you want to submit? Unanswered questions will be scored as 0.</p>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-outline-secondary fw-500" data-bs-dismiss="modal">Continue Exam</button>
        <button type="button" class="btn btn-danger fw-700" onclick="submitTest()">
          <i class="bi bi-send-fill me-1"></i> Submit Now
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Timeout Modal -->
<div class="modal fade" id="timeoutModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-body text-center py-5">
        <i class="bi bi-alarm-fill text-danger" style="font-size:3rem"></i>
        <h4 class="fw-700 mt-3">Time's Up!</h4>
        <p class="text-muted">Your test is being submitted automatically...</p>
        <div class="spinner-border text-primary"></div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const APP_URL     = '<?= APP_URL ?>';
const CSRF_TOKEN  = '<?= CSRF::token() ?>';
const ATTEMPT_ID  = <?= $attemptId ?>;
const TEST_ID     = <?= $testId ?>;
const REMAINING   = <?= $remaining ?>;
const TOTAL_SECS  = <?= $totalSecs ?>;

const QUESTIONS = <?= json_encode(array_map(function($q) use ($optionMap, $answerMap) {
    return [
        'id'          => $q['id'],
        'en'          => $q['question_en'],
        'hi'          => $q['question_hi'] ?? $q['question_en'],
        'exp_en'      => $q['explanation_en'] ?? '',
        'exp_hi'      => $q['explanation_hi'] ?? $q['explanation_en'] ?? '',
        'topic'       => $q['topic_name'] ?? '',
        'difficulty'  => $q['difficulty'],
        'options'     => array_map(fn($o) => [
            'id' => $o['id'], 'en' => $o['option_en'], 'hi' => $o['option_hi'] ?? $o['option_en']
        ], $optionMap[$q['id']] ?? []),
        'selected'    => $answerMap[$q['id']]['selected_option'] ?? null,
        'is_marked'   => (bool)($answerMap[$q['id']]['is_marked'] ?? false),
        'visited'     => (bool)($answerMap[$q['id']]['visited'] ?? false),
    ];
}, $orderedQuestions), JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= url('assets/js/exam.js') ?>?v=<?= APP_VERSION ?>"></script>
</body>
</html>

<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();
Auth::requireAuth();

$userId    = Auth::id();
$attemptId = (int) ($_GET['attempt'] ?? 0);

if (!$attemptId) redirect(url('dashboard.php'));

$attempt = DB::queryOne(
    "SELECT a.*, t.title, t.total_questions, t.duration, t.marks_correct, t.marks_negative,
     c.name AS cat_name, c.color AS cat_color
     FROM attempts a JOIN tests t ON t.id=a.test_id JOIN categories c ON c.id=t.category_id
     WHERE a.id=? AND a.user_id=? AND a.status='completed' LIMIT 1",
    [$attemptId, $userId]
);
if (!$attempt) { flash('error', 'Result not found.'); redirect(url('dashboard.php')); }

$result = DB::queryOne("SELECT * FROM results WHERE attempt_id=?", [$attemptId]);
if (!$result) redirect(url('dashboard.php'));

// Load answers with question data
$answers = DB::query(
    "SELECT aa.*, q.question_en, q.question_hi, q.explanation_en, q.explanation_hi,
     q.difficulty, tp.name AS topic_name,
     co.option_en AS correct_text, co.option_hi AS correct_text_hi,
     so.option_en AS selected_text, so.option_hi AS selected_text_hi
     FROM attempt_answers aa
     JOIN questions q ON q.id=aa.question_id
     LEFT JOIN topics tp ON tp.id=q.topic_id
     LEFT JOIN options co ON co.question_id=q.id AND co.is_correct=1
     LEFT JOIN options so ON so.id=aa.selected_option
     WHERE aa.attempt_id=?
     ORDER BY aa.id",
    [$attemptId]
);

// Load all options for each question
$qIds = array_column($answers, 'question_id');
$optionMap = [];
if ($qIds) {
    $ph = implode(',', array_fill(0, count($qIds), '?'));
    $opts = DB::query("SELECT * FROM options WHERE question_id IN ($ph) ORDER BY sort_order", $qIds);
    foreach ($opts as $o) { $optionMap[$o['question_id']][] = $o; }
}

// Topic-wise analysis
$topicAnalysis = [];
foreach ($answers as $a) {
    $t = $a['topic_name'] ?? 'General';
    if (!isset($topicAnalysis[$t])) $topicAnalysis[$t] = ['correct'=>0,'wrong'=>0,'unattempted'=>0];
    if ($a['selected_option'] === null) $topicAnalysis[$t]['unattempted']++;
    elseif ($a['is_correct']) $topicAnalysis[$t]['correct']++;
    else $topicAnalysis[$t]['wrong']++;
}

// Rank among all
$rank = DB::scalar(
    "SELECT COUNT(*)+1 FROM results WHERE test_id=? AND score > ?",
    [$attempt['test_id'], $result['score']]
);
$totalTakers = (int) DB::scalar("SELECT COUNT(*) FROM results WHERE test_id=?", [$attempt['test_id']]);
$percentile  = $totalTakers > 0 ? round((($totalTakers - $rank + 1) / $totalTakers) * 100, 1) : 100;

// Update rank in result
DB::execute("UPDATE results SET rank_in_test=?, percentile=? WHERE id=?", [$rank, $percentile, $result['id']]);

// Difficulty breakdown
$diffBreak = [];
foreach ($answers as $a) {
    $d = $a['difficulty'];
    if (!isset($diffBreak[$d])) $diffBreak[$d] = ['total'=>0,'correct'=>0];
    $diffBreak[$d]['total']++;
    if ($a['is_correct']) $diffBreak[$d]['correct']++;
}

$scorePercent = $result['total_marks'] > 0 ? round(($result['score'] / $result['total_marks']) * 100, 1) : 0;

$pageTitle = 'Result Analysis – ' . $attempt['title'];
include __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <!-- Result Header -->
  <div class="result-hero mb-4">
    <div class="row g-4 align-items-center">
      <div class="col-md-4 text-center">
        <!-- Score Donut -->
        <div class="score-donut-wrap mx-auto mb-3 position-relative">
          <canvas id="scoreDonut" width="160" height="160"></canvas>
          <div class="score-donut-inner">
            <div class="fw-800 fs-2 <?= $scorePercent >= 60 ? 'text-success' : ($scorePercent >= 40 ? 'text-warning' : 'text-danger') ?>">
              <?= formatScore((float)$result['score']) ?>
            </div>
            <div class="text-muted small">/ <?= formatScore((float)$result['total_marks']) ?></div>
          </div>
        </div>
        <h5 class="fw-700 mb-1">
          <?php
          $grade = $scorePercent >= 80 ? 'Excellent! 🎉' : ($scorePercent >= 60 ? 'Good Job! 👍' : ($scorePercent >= 40 ? 'Average 📚' : 'Need Practice 💪'));
          echo $grade;
          ?>
        </h5>
        <p class="text-muted small"><?= e($attempt['title']) ?></p>
        <span class="badge fw-500 px-3 py-2" style="background:<?= e($attempt['cat_color']) ?>22;color:<?= e($attempt['cat_color']) ?>">
          <?= e($attempt['cat_name']) ?>
        </span>
      </div>
      <div class="col-md-8">
        <div class="row g-3">
          <?php $cards = [
            ['label'=>'Score','val'=>formatScore((float)$result['score']) . '/' . formatScore((float)$result['total_marks']),'color'=>'primary','icon'=>'award'],
            ['label'=>'Accuracy','val'=>$result['accuracy'] . '%','color'=>'success','icon'=>'bullseye'],
            ['label'=>'Rank','val'=>'#' . $rank . ' / ' . $totalTakers,'color'=>'warning','icon'=>'trophy'],
            ['label'=>'Percentile','val'=>$percentile . '%','color'=>'info','icon'=>'bar-chart'],
            ['label'=>'Correct','val'=>$result['correct'],'color'=>'success','icon'=>'check-circle'],
            ['label'=>'Wrong','val'=>$result['wrong'],'color'=>'danger','icon'=>'x-circle'],
            ['label'=>'Unattempted','val'=>$result['unattempted'],'color'=>'secondary','icon'=>'dash-circle'],
            ['label'=>'Time Taken','val'=>formatDuration((int)$attempt['time_taken']),'color'=>'accent','icon'=>'clock'],
          ];
          foreach ($cards as $c): ?>
          <div class="col-6 col-md-3">
            <div class="result-stat-card text-center p-3">
              <i class="bi bi-<?= $c['icon'] ?> text-<?= $c['color'] ?> fs-5 d-block mb-1"></i>
              <div class="fw-700 fs-5"><?= $c['val'] ?></div>
              <div class="text-muted" style="font-size:11px"><?= $c['label'] ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="d-flex gap-2 mt-3 flex-wrap">
          <a href="<?= url('test.php?id=' . $attempt['test_id']) ?>" class="btn btn-primary fw-600">
            <i class="bi bi-arrow-repeat me-1"></i> Retry Test
          </a>
          <a href="<?= url('exams.php') ?>" class="btn btn-outline-primary fw-500">
            <i class="bi bi-grid me-1"></i> More Tests
          </a>
          <a href="<?= url('leaderboard.php?test=' . $attempt['test_id']) ?>" class="btn btn-outline-secondary fw-500">
            <i class="bi bi-trophy me-1"></i> Leaderboard
          </a>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Left: Q&A Analysis -->
    <div class="col-lg-8">
      <!-- Tabs -->
      <ul class="nav nav-tabs nav-tabs-modern mb-4" id="resultTabs">
        <li class="nav-item"><button class="nav-link active fw-600" data-bs-toggle="tab" data-bs-target="#tabAnswers">Question Analysis</button></li>
        <li class="nav-item"><button class="nav-link fw-600" data-bs-toggle="tab" data-bs-target="#tabTopics">Topic Analysis</button></li>
      </ul>

      <div class="tab-content">
        <!-- Question-by-question analysis -->
        <div class="tab-pane fade show active" id="tabAnswers">
          <!-- Filter buttons -->
          <div class="d-flex gap-2 mb-3 flex-wrap">
            <button class="btn btn-sm btn-outline-secondary active filter-qa-btn" data-filter="all">All</button>
            <button class="btn btn-sm btn-outline-success filter-qa-btn" data-filter="correct">Correct</button>
            <button class="btn btn-sm btn-outline-danger filter-qa-btn" data-filter="wrong">Wrong</button>
            <button class="btn btn-sm btn-outline-secondary filter-qa-btn" data-filter="unattempted">Skipped</button>
          </div>

          <div id="qaList">
            <?php foreach ($answers as $i => $ans):
              $status = $ans['selected_option'] === null ? 'unattempted' : ($ans['is_correct'] ? 'correct' : 'wrong');
              $statusColor = ['correct'=>'success','wrong'=>'danger','unattempted'=>'secondary'][$status];
              $statusIcon  = ['correct'=>'check-circle-fill','wrong'=>'x-circle-fill','unattempted'=>'dash-circle-fill'][$status];
            ?>
            <div class="qa-card card border-0 shadow-sm mb-3 qa-item" data-status="<?= $status ?>">
              <div class="card-body p-4">
                <!-- Question Header -->
                <div class="d-flex align-items-start gap-3 mb-3">
                  <div class="q-number fw-700"><?= $i + 1 ?></div>
                  <div class="flex-grow-1">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                      <span class="badge text-bg-<?= $statusColor ?> fw-500">
                        <i class="bi bi-<?= $statusIcon ?> me-1"></i><?= ucfirst($status) ?>
                      </span>
                      <?php if ($ans['topic_name']): ?>
                      <span class="badge bg-light text-dark fw-400 small"><?= e($ans['topic_name']) ?></span>
                      <?php endif; ?>
                      <span class="badge bg-light text-dark fw-400 small"><?= ucfirst($ans['difficulty']) ?></span>
                      <?php if ($ans['is_marked']): ?>
                      <span class="badge bg-warning-soft text-warning"><i class="bi bi-bookmark-fill me-1"></i>Marked</span>
                      <?php endif; ?>
                    </div>
                    <!-- Question text -->
                    <div class="qa-question-en mb-1"><?= nl2br(e($ans['question_en'])) ?></div>
                    <?php if ($ans['question_hi'] && $ans['question_hi'] !== $ans['question_en']): ?>
                    <div class="qa-question-hi text-muted small d-none"><?= nl2br(e($ans['question_hi'])) ?></div>
                    <?php endif; ?>
                  </div>
                  <!-- Bookmark this question -->
                  <button class="btn btn-icon btn-ghost bookmark-btn" data-qid="<?= $ans['question_id'] ?>"
                          title="Bookmark question">
                    <i class="bi bi-bookmark<?= DB::scalar('SELECT id FROM bookmarks WHERE user_id=? AND question_id=?', [$userId, $ans['question_id']]) ? '-fill text-warning' : '' ?>"></i>
                  </button>
                </div>

                <!-- Options -->
                <div class="qa-options mb-3">
                  <?php foreach ($optionMap[$ans['question_id']] ?? [] as $opt): ?>
                  <?php
                  $isCorrect  = (bool)$opt['is_correct'];
                  $isSelected = (string)$opt['id'] === (string)$ans['selected_option'];
                  $optClass   = '';
                  if ($isCorrect)               $optClass = 'qa-opt-correct';
                  elseif ($isSelected)          $optClass = 'qa-opt-wrong';
                  ?>
                  <div class="qa-option <?= $optClass ?>">
                    <div class="qa-opt-indicator">
                      <?php if ($isCorrect): ?>
                      <i class="bi bi-check-circle-fill text-success"></i>
                      <?php elseif ($isSelected): ?>
                      <i class="bi bi-x-circle-fill text-danger"></i>
                      <?php else: ?>
                      <i class="bi bi-circle text-muted"></i>
                      <?php endif; ?>
                    </div>
                    <div class="qa-opt-text">
                      <div class="qa-opt-en"><?= e($opt['option_en']) ?></div>
                      <?php if ($opt['option_hi'] && $opt['option_hi'] !== $opt['option_en']): ?>
                      <div class="qa-opt-hi text-muted small d-none"><?= e($opt['option_hi']) ?></div>
                      <?php endif; ?>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>

                <!-- Explanation -->
                <?php if ($ans['explanation_en']): ?>
                <details class="qa-explanation">
                  <summary class="fw-600 text-primary small"><i class="bi bi-lightbulb me-1"></i>View Explanation</summary>
                  <div class="mt-2 p-3 bg-section rounded-3 small">
                    <div class="qa-exp-en"><?= nl2br(e($ans['explanation_en'])) ?></div>
                    <?php if ($ans['explanation_hi'] && $ans['explanation_hi'] !== $ans['explanation_en']): ?>
                    <div class="qa-exp-hi text-muted d-none"><?= nl2br(e($ans['explanation_hi'])) ?></div>
                    <?php endif; ?>
                  </div>
                </details>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Topic Analysis tab -->
        <div class="tab-pane fade" id="tabTopics">
          <div class="card border-0 shadow-sm p-4 mb-4">
            <canvas id="topicChart" height="160"></canvas>
          </div>
          <?php foreach ($topicAnalysis as $topic => $data):
            $total = array_sum($data);
            $acc   = $total > 0 ? round(($data['correct'] / $total) * 100) : 0;
          ?>
          <div class="card border-0 shadow-sm p-3 mb-2">
            <div class="d-flex align-items-center gap-3">
              <div class="flex-grow-1">
                <div class="d-flex justify-content-between mb-1">
                  <span class="fw-500 small"><?= e($topic) ?></span>
                  <span class="fw-700 small text-<?= $acc >= 60 ? 'success' : ($acc >= 40 ? 'warning' : 'danger') ?>"><?= $acc ?>%</span>
                </div>
                <div class="progress" style="height:6px">
                  <div class="progress-bar bg-<?= $acc >= 60 ? 'success' : ($acc >= 40 ? 'warning' : 'danger') ?>"
                       style="width:<?= $acc ?>%"></div>
                </div>
                <div class="d-flex gap-3 mt-1 small text-muted">
                  <span><i class="bi bi-check2 text-success"></i> <?= $data['correct'] ?></span>
                  <span><i class="bi bi-x text-danger"></i> <?= $data['wrong'] ?></span>
                  <span><i class="bi bi-dash text-muted"></i> <?= $data['unattempted'] ?></span>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Right sidebar -->
    <div class="col-lg-4">
      <!-- Difficulty breakdown -->
      <div class="card border-0 shadow-sm p-4 mb-4">
        <h6 class="fw-700 mb-3">Difficulty Breakdown</h6>
        <canvas id="diffChart" height="120"></canvas>
        <div class="mt-3 d-flex flex-column gap-2">
          <?php foreach ($diffBreak as $diff => $d): ?>
          <div class="d-flex align-items-center justify-content-between small">
            <span class="fw-500 text-capitalize"><?= $diff ?></span>
            <span>
              <span class="text-success fw-700"><?= $d['correct'] ?></span>
              <span class="text-muted"> / <?= $d['total'] ?></span>
            </span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Score meter -->
      <div class="card border-0 shadow-sm p-4 mb-4 text-center">
        <h6 class="fw-700 mb-3">Performance Score</h6>
        <div class="fs-1 fw-800 <?= $scorePercent >= 60 ? 'text-success' : ($scorePercent >= 40 ? 'text-warning' : 'text-danger') ?>">
          <?= $scorePercent ?>%
        </div>
        <div class="progress mt-2" style="height:10px">
          <div class="progress-bar bg-<?= $scorePercent >= 60 ? 'success' : ($scorePercent >= 40 ? 'warning' : 'danger') ?>"
               style="width:<?= $scorePercent ?>%"></div>
        </div>
        <div class="text-muted small mt-2">
          <?= $scorePercent >= 80 ? 'Outstanding performance!' : ($scorePercent >= 60 ? 'Good, keep it up!' : ($scorePercent >= 40 ? 'Focus on weak topics.' : 'Practice more regularly.')) ?>
        </div>
      </div>

      <!-- Share -->
      <div class="card border-0 shadow-sm p-4">
        <h6 class="fw-700 mb-3">Share Result</h6>
        <div class="d-flex gap-2">
          <a href="https://wa.me/?text=<?= urlencode('I scored ' . formatScore((float)$result['score']) . '/' . formatScore((float)$result['total_marks']) . ' in ' . $attempt['title'] . ' on UP Exams! ' . url()) ?>"
             target="_blank" class="btn btn-success btn-sm flex-grow-1">
            <i class="bi bi-whatsapp me-1"></i> WhatsApp
          </a>
          <button class="btn btn-outline-secondary btn-sm" onclick="copyResult()">
            <i class="bi bi-clipboard"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
$topicLabels  = json_encode(array_keys($topicAnalysis));
$topicCorrect = json_encode(array_column(array_values($topicAnalysis), 'correct'));
$topicWrong   = json_encode(array_column(array_values($topicAnalysis), 'wrong'));
$diffLabels   = json_encode(array_keys($diffBreak));
$diffData     = json_encode(array_column(array_values($diffBreak), 'correct'));

$extraScripts = <<<JS
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Score Donut
new Chart(document.getElementById('scoreDonut'), {
  type: 'doughnut',
  data: {
    datasets: [{
      data: [{$result['correct']}, {$result['wrong']}, {$result['unattempted']}],
      backgroundColor: ['#22c55e','#ef4444','#d1d5db'],
      borderWidth: 0, hoverOffset: 4
    }]
  },
  options: { cutout: '75%', plugins: { legend: { display: false }, tooltip: { enabled: false } } }
});

// Topic Chart
new Chart(document.getElementById('topicChart'), {
  type: 'bar',
  data: {
    labels: $topicLabels,
    datasets: [
      { label: 'Correct', data: $topicCorrect, backgroundColor: '#22c55e', borderRadius: 4 },
      { label: 'Wrong', data: $topicWrong, backgroundColor: '#ef4444', borderRadius: 4 }
    ]
  },
  options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { x: { stacked: false }, y: { beginAtZero: true } } }
});

// Difficulty Chart
new Chart(document.getElementById('diffChart'), {
  type: 'doughnut',
  data: {
    labels: $diffLabels,
    datasets: [{ data: $diffData, backgroundColor: ['#22c55e','#eab308','#ef4444'], borderWidth: 0 }]
  },
  options: { cutout: '60%', plugins: { legend: { position: 'bottom' } } }
});

// Q&A Filter
document.querySelectorAll('.filter-qa-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.filter-qa-btn').forEach(b => b.classList.remove('active'));
    this.classList.add('active');
    const f = this.dataset.filter;
    document.querySelectorAll('.qa-item').forEach(item => {
      item.style.display = (f === 'all' || item.dataset.status === f) ? '' : 'none';
    });
  });
});

// Bookmark
document.querySelectorAll('.bookmark-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    const qid = this.dataset.qid;
    fetch(APP_URL + '/api/bookmark.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json','X-CSRF-Token':CSRF_TOKEN},
      body: JSON.stringify({ question_id: qid })
    }).then(r => r.json()).then(d => {
      const icon = this.querySelector('i');
      icon.className = d.bookmarked ? 'bi bi-bookmark-fill text-warning' : 'bi bi-bookmark';
    });
  });
});

function copyResult() {
  const text = 'Score: {$result['score']}/{$result['total_marks']} | Accuracy: {$result['accuracy']}% | Rank: #{$rank} in ' + '{$attempt['title']}' + ' — UP Exams';
  navigator.clipboard.writeText(text).then(() => alert('Result copied!'));
}
</script>
JS;
include __DIR__ . '/includes/footer.php';
?>

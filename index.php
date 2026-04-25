<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
bootApp();

$pageTitle = 'Free Mock Tests for UP Home Guard & SSC GD';
$metaDesc  = 'Practice with 400+ mock tests for UP Home Guard and SSC GD. Bilingual questions, detailed analytics, instant results. Join thousands of aspirants.';

// Hero stats
$totalTests     = (int) DB::scalar("SELECT COUNT(*) FROM tests WHERE is_active=1");
$totalQuestions = (int) DB::scalar("SELECT COUNT(*) FROM questions WHERE status=1");
$totalUsers     = (int) DB::scalar("SELECT COUNT(*) FROM users WHERE role='student'");
$totalAttempts  = (int) DB::scalar("SELECT COUNT(*) FROM attempts WHERE status='completed'");

$categories = DB::query("SELECT c.*,
    COUNT(DISTINCT t.id) AS test_count,
    COUNT(DISTINCT q.id) AS question_count
    FROM categories c
    LEFT JOIN tests t ON t.category_id=c.id AND t.is_active=1
    LEFT JOIN questions q ON q.category_id=c.id AND q.status=1
    WHERE c.status=1
    GROUP BY c.id
    ORDER BY c.sort_order");

$featuredTests = DB::query(
    "SELECT t.*, c.name AS cat_name, c.color AS cat_color, c.slug AS cat_slug,
     (SELECT COUNT(*) FROM results r WHERE r.test_id=t.id) AS attempt_count
     FROM tests t JOIN categories c ON c.id=t.category_id
     WHERE t.is_active=1 ORDER BY attempt_count DESC LIMIT 6"
);

$toppers = DB::query(
    "SELECT u.name, u.avatar, r.score, r.total_marks, r.accuracy, t.title
     FROM results r
     JOIN users u ON u.id=r.user_id
     JOIN tests t ON t.id=r.test_id
     ORDER BY r.score DESC LIMIT 6"
);

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section position-relative overflow-hidden">
  <div class="hero-bg"></div>
  <div class="container-xl position-relative py-5">
    <div class="row align-items-center g-5 py-4">
      <div class="col-lg-6">
        <div class="badge badge-pill bg-accent-soft text-accent fw-500 mb-3 px-3 py-2">
          <i class="bi bi-lightning-charge-fill me-1"></i> #1 Mock Test Platform for UP Aspirants
        </div>
        <h1 class="display-4 fw-800 lh-1 mb-4">
          Crack <span class="text-gradient">UP Home Guard</span><br>
          &amp; <span class="text-gradient">SSC GD</span> with<br>
          Confidence
        </h1>
        <p class="lead text-muted mb-4">Practice with <strong><?= number_format($totalTests) ?>+ mock tests</strong>, <?= number_format($totalQuestions) ?>+ questions in Hindi &amp; English, instant results, and AI-powered analytics.</p>
        <div class="d-flex flex-wrap gap-3 mb-5">
          <a href="<?= url('register.php') ?>" class="btn btn-hero-primary btn-lg fw-600 px-4">
            <i class="bi bi-rocket-takeoff-fill me-2"></i>Start Practicing Free
          </a>
          <a href="<?= url('exams.php') ?>" class="btn btn-hero-outline btn-lg fw-500 px-4">
            <i class="bi bi-play-circle me-2"></i>View All Tests
          </a>
        </div>
        <!-- Trust badges -->
        <div class="d-flex flex-wrap gap-4 text-muted small">
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <span>No credit card required</span>
          </div>
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-translate text-primary fs-5"></i>
            <span>Hindi &amp; English</span>
          </div>
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-phone-fill text-accent fs-5"></i>
            <span>Mobile friendly</span>
          </div>
        </div>
      </div>
      <div class="col-lg-6 d-none d-lg-block">
        <div class="hero-visual">
          <div class="hero-card-main glass-card p-4">
            <div class="d-flex align-items-center gap-3 mb-4">
              <div class="icon-circle bg-primary"><i class="bi bi-clipboard2-check-fill text-white fs-5"></i></div>
              <div>
                <h6 class="mb-0 fw-700">UP Home Guard Mock Test #1</h6>
                <small class="text-muted">25 Questions • 30 Minutes</small>
              </div>
            </div>
            <div class="progress-list">
              <?php
              $topics = ['General Hindi', 'Reasoning', 'GK', 'Maths', 'Science'];
              $percents = [85, 72, 91, 68, 78];
              foreach ($topics as $i => $t): ?>
              <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                  <span><?= $t ?></span><span class="fw-500"><?= $percents[$i] ?>%</span>
                </div>
                <div class="progress" style="height:6px">
                  <div class="progress-bar" style="width:<?= $percents[$i] ?>%;background:var(--accent)"></div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
            <div class="d-flex gap-2 mt-4">
              <div class="stat-pill bg-success-soft"><i class="bi bi-check2-circle text-success"></i> 21 Correct</div>
              <div class="stat-pill bg-danger-soft"><i class="bi bi-x-circle text-danger"></i> 4 Wrong</div>
            </div>
          </div>
          <div class="hero-card-float glass-card p-3" style="top:20px;right:-20px">
            <div class="fw-700 text-success fs-4 mb-0"><?= number_format($totalAttempts) ?>+</div>
            <small class="text-muted">Tests Completed</small>
          </div>
          <div class="hero-card-float glass-card p-3" style="bottom:40px;left:-20px">
            <div class="fw-700 text-primary fs-4 mb-0"><?= number_format($totalUsers) ?>+</div>
            <small class="text-muted">Active Students</small>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Stats Bar -->
<section class="stats-bar py-4">
  <div class="container-xl">
    <div class="row g-3 text-center">
      <?php $stats = [
        ['val' => $totalTests . '+',     'label' => 'Mock Tests',       'icon' => 'clipboard-check',    'color' => 'text-primary'],
        ['val' => $totalQuestions . '+', 'label' => 'Questions',         'icon' => 'question-circle',    'color' => 'text-accent'],
        ['val' => $totalUsers . '+',     'label' => 'Students',          'icon' => 'people-fill',         'color' => 'text-success'],
        ['val' => $totalAttempts . '+',  'label' => 'Tests Taken',       'icon' => 'bar-chart-fill',      'color' => 'text-warning'],
      ];
      foreach ($stats as $s): ?>
      <div class="col-6 col-md-3">
        <div class="stat-card text-center p-3">
          <i class="bi bi-<?= $s['icon'] ?> <?= $s['color'] ?> fs-3 mb-2 d-block"></i>
          <div class="fw-800 fs-3 <?= $s['color'] ?>"><?= $s['val'] ?></div>
          <div class="text-muted small"><?= $s['label'] ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Exam Categories -->
<section class="py-5">
  <div class="container-xl">
    <div class="section-header text-center mb-5">
      <div class="badge badge-pill bg-accent-soft text-accent mb-2">Exam Categories</div>
      <h2 class="fw-800 fs-1">Choose Your Exam</h2>
      <p class="text-muted">Select your target exam and start with 200+ specially designed mock tests</p>
    </div>
    <div class="row g-4 justify-content-center">
      <?php foreach ($categories as $cat): ?>
      <div class="col-md-6 col-lg-5">
        <a href="<?= url('exams.php?category=' . $cat['id']) ?>" class="category-card text-decoration-none d-block h-100">
          <div class="card h-100 border-0 shadow-sm overflow-hidden category-card-inner" style="--cat-color:<?= e($cat['color']) ?>">
            <div class="card-body p-4">
              <div class="d-flex align-items-start gap-3 mb-3">
                <div class="cat-icon-wrap" style="background:<?= e($cat['color']) ?>22">
                  <i class="bi <?= e($cat['icon']) ?> fs-2" style="color:<?= e($cat['color']) ?>"></i>
                </div>
                <div>
                  <h3 class="fw-700 fs-4 mb-1"><?= e($cat['name']) ?></h3>
                  <p class="text-muted small mb-0"><?= e($cat['name_hi'] ?? '') ?></p>
                </div>
              </div>
              <p class="text-muted mb-4"><?= e($cat['description'] ?? '') ?></p>
              <div class="d-flex gap-3 mb-4">
                <div class="cat-stat">
                  <div class="fw-700 fs-5" style="color:<?= e($cat['color']) ?>"><?= $cat['test_count'] ?>+</div>
                  <div class="small text-muted">Mock Tests</div>
                </div>
                <div class="cat-stat-divider"></div>
                <div class="cat-stat">
                  <div class="fw-700 fs-5" style="color:<?= e($cat['color']) ?>"><?= number_format($cat['question_count']) ?>+</div>
                  <div class="small text-muted">Questions</div>
                </div>
              </div>
              <div class="d-flex align-items-center gap-2">
                <span class="btn fw-600 text-white" style="background:<?= e($cat['color']) ?>">
                  Start Practicing <i class="bi bi-arrow-right ms-1"></i>
                </span>
                <span class="badge bg-success-soft text-success">Free Tests Available</span>
              </div>
            </div>
            <div class="cat-card-accent" style="background:<?= e($cat['color']) ?>"></div>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Featured Tests -->
<?php if ($featuredTests): ?>
<section class="py-5 bg-section">
  <div class="container-xl">
    <div class="section-header d-flex align-items-end justify-content-between mb-4">
      <div>
        <div class="badge badge-pill bg-accent-soft text-accent mb-2">Popular Tests</div>
        <h2 class="fw-800 fs-2 mb-0">Most Attempted Mock Tests</h2>
      </div>
      <a href="<?= url('exams.php') ?>" class="btn btn-outline-primary fw-500 d-none d-md-flex align-items-center gap-2">
        View All <i class="bi bi-arrow-right"></i>
      </a>
    </div>
    <div class="row g-3">
      <?php foreach ($featuredTests as $test): ?>
      <div class="col-md-6 col-lg-4">
        <div class="test-card card border-0 shadow-sm h-100">
          <div class="card-body p-4">
            <div class="d-flex align-items-start justify-content-between mb-3">
              <span class="badge" style="background:<?= e($test['cat_color']) ?>22;color:<?= e($test['cat_color']) ?>">
                <?= e($test['cat_name']) ?>
              </span>
              <?php if ($test['is_free']): ?>
              <span class="badge bg-success-soft text-success fw-600">FREE</span>
              <?php else: ?>
              <span class="badge bg-accent-soft text-accent fw-600"><i class="bi bi-lock-fill me-1"></i>Premium</span>
              <?php endif; ?>
            </div>
            <h5 class="fw-600 mb-2 lh-sm"><?= e($test['title']) ?></h5>
            <div class="d-flex flex-wrap gap-2 text-muted small mb-3">
              <span><i class="bi bi-question-circle me-1"></i><?= $test['total_questions'] ?> Qs</span>
              <span><i class="bi bi-clock me-1"></i><?= $test['duration'] ?> min</span>
              <span><i class="bi bi-people me-1"></i><?= number_format($test['attempt_count']) ?> attempts</span>
            </div>
            <div class="d-flex align-items-center justify-content-between">
              <div class="small text-muted">
                +<?= $test['marks_correct'] ?> / -<?= $test['marks_negative'] ?>
              </div>
              <a href="<?= url('test.php?id=' . $test['id']) ?>" class="btn btn-primary btn-sm fw-600">
                <?= Auth::check() ? 'Start Test' : 'Login to Start' ?>
              </a>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4 d-md-none">
      <a href="<?= url('exams.php') ?>" class="btn btn-outline-primary fw-500">View All Tests</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Features Section -->
<section class="py-5">
  <div class="container-xl">
    <div class="section-header text-center mb-5">
      <div class="badge badge-pill bg-accent-soft text-accent mb-2">Why UP Exams?</div>
      <h2 class="fw-800 fs-1">Everything You Need to Succeed</h2>
      <p class="text-muted">Designed by experts, built for aspirants</p>
    </div>
    <div class="row g-4">
      <?php $features = [
        ['icon'=>'lightning-charge-fill','color'=>'#f59e0b','title'=>'Instant Results','desc'=>'Get your score, rank, and detailed analysis immediately after submission.'],
        ['icon'=>'translate','color'=>'#7c3aed','title'=>'Bilingual Support','desc'=>'All questions available in both Hindi and English for better understanding.'],
        ['icon'=>'shield-check-fill','color'=>'#10b981','title'=>'Official Syllabus','desc'=>'Every question strictly follows the official exam syllabus and pattern.'],
        ['icon'=>'graph-up-arrow','color'=>'#3b82f6','title'=>'Deep Analytics','desc'=>'Topic-wise performance, accuracy trends, and improvement suggestions.'],
        ['icon'=>'phone-fill','color'=>'#ef4444','title'=>'Mobile First','desc'=>'Practice anywhere on any device — fully responsive design.'],
        ['icon'=>'bookmark-star-fill','color'=>'#f97316','title'=>'Bookmark & Notes','desc'=>'Save important questions and add personal notes for revision.'],
        ['icon'=>'trophy-fill','color'=>'#eab308','title'=>'Leaderboard','desc'=>'Compete with thousands of students and track your rank.'],
        ['icon'=>'repeat','color'=>'#8b5cf6','title'=>'Zero Repetition','desc'=>'Each test has unique questions — no repetition across all 200+ tests.'],
      ];
      foreach ($features as $f): ?>
      <div class="col-sm-6 col-lg-3">
        <div class="feature-card text-center p-4 h-100">
          <div class="feature-icon mb-3 mx-auto" style="background:<?= $f['color'] ?>22">
            <i class="bi bi-<?= $f['icon'] ?> fs-3" style="color:<?= $f['color'] ?>"></i>
          </div>
          <h5 class="fw-700 mb-2"><?= $f['title'] ?></h5>
          <p class="text-muted small mb-0"><?= $f['desc'] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Toppers Section -->
<?php if ($toppers): ?>
<section class="py-5 bg-section">
  <div class="container-xl">
    <div class="section-header text-center mb-5">
      <div class="badge badge-pill bg-accent-soft text-accent mb-2">Leaderboard</div>
      <h2 class="fw-800 fs-1">Top Scorers</h2>
      <p class="text-muted">Students who are acing their preparation</p>
    </div>
    <div class="row g-3 justify-content-center">
      <?php foreach ($toppers as $i => $t): ?>
      <div class="col-md-6 col-lg-4">
        <div class="topper-card card border-0 shadow-sm p-4 h-100">
          <div class="d-flex align-items-center gap-3">
            <div class="position-relative">
              <img src="<?= avatarUrl($t['avatar'] ?? null, $t['name']) ?>"
                   class="rounded-circle" width="52" height="52" style="object-fit:cover;">
              <?php if ($i < 3): ?>
              <div class="rank-badge rank-<?= $i + 1 ?>"><?= $i + 1 ?></div>
              <?php endif; ?>
            </div>
            <div class="flex-grow-1">
              <h6 class="fw-700 mb-0"><?= e($t['name']) ?></h6>
              <small class="text-muted"><?= e(truncate($t['title'], 30)) ?></small>
            </div>
            <div class="text-end">
              <div class="fw-700 text-success fs-5"><?= formatScore($t['score']) ?></div>
              <small class="text-muted"><?= $t['accuracy'] ?>% acc.</small>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4">
      <a href="<?= url('leaderboard.php') ?>" class="btn btn-outline-primary fw-500">View Full Leaderboard</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- CTA Section -->
<section class="cta-section py-5">
  <div class="container-xl">
    <div class="cta-card text-center p-5">
      <h2 class="fw-800 fs-1 text-white mb-3">Ready to Start Your Preparation?</h2>
      <p class="text-white-50 fs-5 mb-4">Join <?= number_format($totalUsers) ?>+ aspirants already practicing on UP Exams. It's completely free to start!</p>
      <div class="d-flex gap-3 justify-content-center flex-wrap">
        <a href="<?= url('register.php') ?>" class="btn btn-white btn-lg fw-700 px-5">
          <i class="bi bi-rocket-takeoff-fill me-2 text-accent"></i>Get Started Free
        </a>
        <a href="<?= url('exams.php') ?>" class="btn btn-outline-light btn-lg fw-500 px-4">
          Browse Tests
        </a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

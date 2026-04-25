/**
 * UP Exams – Test Engine JS  v1.0
 * Handles: question display, navigation, answer saving, timer, palette, submission
 */

'use strict';

/* ─── State ─────────────────────────────────────────────────── */
let currentIndex = 0;
let lang         = 'en';
let timerLeft    = REMAINING;
let timerInterval;
let submitModal, timeoutModal;
let isSaving     = false;
let lastSave     = {};   // question_id -> option_id

/* ─── Bootstrap refs ────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  submitModal  = new bootstrap.Modal(document.getElementById('submitModal'));
  timeoutModal = new bootstrap.Modal(document.getElementById('timeoutModal'), { backdrop: 'static' });

  initTimer();
  renderQuestion(currentIndex);
  updatePalette();
  updateProgress();
  updateCounts();

  // Pre-restore any saved answers from QUESTIONS data
  QUESTIONS.forEach((q, i) => {
    if (q.selected) {
      updatePaletteBtn(i, q.is_marked ? 'marked' : 'answered');
    } else if (q.visited) {
      updatePaletteBtn(i, 'not-answered');
    }
  });
  updateCounts();
});

/* ─── Timer ─────────────────────────────────────────────────── */
function initTimer() {
  const display = document.getElementById('timerText');
  const wrap    = document.getElementById('timerDisplay');
  timerInterval = setInterval(() => {
    timerLeft--;
    display.textContent = formatTime(timerLeft);
    // Color warnings
    wrap.className = 'exam-timer';
    if (timerLeft <= 300) wrap.classList.add('warning');
    if (timerLeft <= 60)  { wrap.classList.remove('warning'); wrap.classList.add('danger'); }
    if (timerLeft <= 0) {
      clearInterval(timerInterval);
      timeoutModal.show();
      setTimeout(() => submitTest(), 2000);
    }
  }, 1000);
}

function formatTime(s) {
  const h = Math.floor(s / 3600);
  const m = Math.floor((s % 3600) / 60);
  const sec = s % 60;
  if (h > 0) return pad(h) + ':' + pad(m) + ':' + pad(sec);
  return pad(m) + ':' + pad(sec);
}
function pad(n) { return String(n).padStart(2, '0'); }

/* ─── Render Question ───────────────────────────────────────── */
function renderQuestion(idx) {
  const q      = QUESTIONS[idx];
  const panel  = document.getElementById('examContent');
  const qText  = lang === 'hi' && q.hi ? q.hi : q.en;
  const labels  = ['A', 'B', 'C', 'D', 'E'];

  // Mark as visited
  if (!q.visited) { q.visited = true; }

  const diffClass = { easy: 'success', medium: 'warning', hard: 'danger' }[q.difficulty] || 'secondary';

  let optHtml = q.options.map((opt, i) => {
    const optText = lang === 'hi' && opt.hi ? opt.hi : opt.en;
    const optHi   = opt.hi && opt.hi !== opt.en ? `<span class="option-text-hi">${escHtml(opt.hi)}</span>` : '';
    const selected = opt.id == q.selected;
    return `
      <button type="button" class="option-btn ${selected ? 'selected' : ''}"
              onclick="selectOption(${q.id}, ${opt.id}, this)"
              data-option-id="${opt.id}">
        <span class="option-label">${labels[i]}</span>
        <span class="option-text">${escHtml(optText)}${optHi}</span>
      </button>`;
  }).join('');

  const hiText = q.hi && q.hi !== q.en
    ? `<div class="question-text-hi">${escHtml(q.hi)}</div>` : '';

  panel.innerHTML = `
    <div class="question-header">
      <div class="question-number">${idx + 1}</div>
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="badge text-bg-${diffClass}">${capitalize(q.difficulty)}</span>
        ${q.topic ? `<span class="badge bg-light text-dark fw-400">${escHtml(q.topic)}</span>` : ''}
      </div>
      <div class="ms-auto d-flex gap-2">
        <button class="btn btn-icon btn-ghost" onclick="clearAnswer(${q.id})" title="Clear answer">
          <i class="bi bi-x-circle"></i>
        </button>
      </div>
    </div>
    <div class="question-text">${escHtml(qText)}${hiText}</div>
    <div class="options-grid">${optHtml}</div>`;

  // Update nav buttons
  document.getElementById('prevBtn').disabled = idx === 0;
  document.getElementById('nextBtn').textContent = idx === QUESTIONS.length - 1 ? 'Review' : 'Next ›';
  document.getElementById('nextBtn').disabled = false;

  // Update mark button
  const markBtn = document.getElementById('markBtn');
  if (q.is_marked) {
    markBtn.classList.add('active', 'btn-warning');
    markBtn.classList.remove('btn-outline-warning');
    markBtn.querySelector('i').className = 'bi bi-bookmark-fill me-1';
  } else {
    markBtn.classList.remove('active', 'btn-warning');
    markBtn.classList.add('btn-outline-warning');
    markBtn.querySelector('i').className = 'bi bi-bookmark me-1';
  }

  // Mark current in palette
  document.querySelectorAll('.palette-btn').forEach(b => b.classList.remove('q-current'));
  const palBtn = document.querySelector(`.palette-btn[data-index="${idx}"]`);
  if (palBtn) { palBtn.classList.add('q-current'); palBtn.scrollIntoView({ block: 'nearest' }); }

  // Update palette status for visited but not answered
  if (!q.selected) {
    updatePaletteBtn(idx, q.is_marked ? 'marked' : 'not-answered');
  }
}

/* ─── Option Selection ──────────────────────────────────────── */
function selectOption(questionId, optionId, btn) {
  const q = QUESTIONS[currentIndex];
  if (q.id !== questionId) return;

  // Toggle deselect
  if (q.selected == optionId) {
    q.selected = null;
    document.querySelectorAll('.option-btn').forEach(b => b.classList.remove('selected'));
    updatePaletteBtn(currentIndex, q.is_marked ? 'marked' : 'not-answered');
    saveAnswer(questionId, null);
    updateCounts();
    return;
  }

  q.selected = optionId;
  document.querySelectorAll('.option-btn').forEach(b => b.classList.remove('selected'));
  btn.classList.add('selected');

  updatePaletteBtn(currentIndex, q.is_marked ? 'marked' : 'answered');
  saveAnswer(questionId, optionId);
  updateCounts();
}

function clearAnswer(questionId) {
  const q = QUESTIONS[currentIndex];
  if (q.id !== questionId) return;
  q.selected = null;
  document.querySelectorAll('.option-btn').forEach(b => b.classList.remove('selected'));
  updatePaletteBtn(currentIndex, q.is_marked ? 'marked' : 'not-answered');
  saveAnswer(questionId, null);
  updateCounts();
}

/* ─── Save Answer (debounced) ───────────────────────────────── */
function saveAnswer(questionId, optionId) {
  const key = String(questionId);
  if (lastSave[key] === optionId) return;
  lastSave[key] = optionId;

  fetch(APP_URL + '/api/exam.php?action=save_answer', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
    body: JSON.stringify({
      attempt_id: ATTEMPT_ID,
      question_id: questionId,
      option_id: optionId,
      is_marked: QUESTIONS[currentIndex].is_marked ? 1 : 0
    })
  }).catch(() => {});
}

/* ─── Mark for Review ───────────────────────────────────────── */
function toggleMark() {
  const q = QUESTIONS[currentIndex];
  q.is_marked = !q.is_marked;
  const markBtn = document.getElementById('markBtn');
  if (q.is_marked) {
    markBtn.classList.add('active','btn-warning');
    markBtn.classList.remove('btn-outline-warning');
    markBtn.querySelector('i').className = 'bi bi-bookmark-fill me-1';
    updatePaletteBtn(currentIndex, 'marked');
  } else {
    markBtn.classList.remove('active','btn-warning');
    markBtn.classList.add('btn-outline-warning');
    markBtn.querySelector('i').className = 'bi bi-bookmark me-1';
    updatePaletteBtn(currentIndex, q.selected ? 'answered' : 'not-answered');
  }
  saveAnswer(q.id, q.selected);
  updateCounts();
}

/* ─── Navigation ────────────────────────────────────────────── */
function navigate(dir) {
  const next = currentIndex + dir;
  if (next < 0) return;
  if (next >= QUESTIONS.length) {
    confirmSubmit(); return;
  }
  currentIndex = next;
  renderQuestion(currentIndex);
  updateProgress();
}

function jumpTo(idx) {
  if (idx < 0 || idx >= QUESTIONS.length) return;
  currentIndex = idx;
  renderQuestion(currentIndex);
  updateProgress();
  // Close mobile sidebar
  const sidebar = document.getElementById('examSidebar');
  if (window.innerWidth < 768 && sidebar) sidebar.classList.remove('open');
}

function togglePalette() {
  const sidebar = document.getElementById('examSidebar');
  if (sidebar) sidebar.classList.toggle('open');
}

/* ─── Language Toggle ───────────────────────────────────────── */
function setLang(l) {
  lang = l;
  document.getElementById('langToggleEn').classList.toggle('active', l === 'en');
  document.getElementById('langToggleHi').classList.toggle('active', l === 'hi');
  renderQuestion(currentIndex);
}

/* ─── Palette ───────────────────────────────────────────────── */
function updatePaletteBtn(idx, state) {
  const btn = document.querySelector(`.palette-btn[data-index="${idx}"]`);
  if (!btn) return;
  btn.classList.remove('q-not-visited','q-answered','q-not-answered','q-marked');
  const stateMap = {
    'answered':    'q-answered',
    'not-answered':'q-not-answered',
    'marked':      'q-marked',
    'not-visited': 'q-not-visited',
  };
  btn.classList.add(stateMap[state] || 'q-not-visited');
}

function updatePalette() {
  QUESTIONS.forEach((q, i) => {
    let state = 'not-visited';
    if (q.visited && !q.selected) state = 'not-answered';
    if (q.selected) state = 'answered';
    if (q.is_marked) state = 'marked';
    updatePaletteBtn(i, state);
  });
}

function updateCounts() {
  const answered    = QUESTIONS.filter(q => q.selected !== null && q.selected !== undefined).length;
  const marked      = QUESTIONS.filter(q => q.is_marked).length;
  const unanswered  = QUESTIONS.length - answered;

  setCount('countAnswered',   answered);
  setCount('countUnanswered', unanswered);
  setCount('countMarked',     marked);
  setCount('modalAnswered',   answered);
  setCount('modalUnanswered', unanswered);
  setCount('modalMarked',     marked);
}

function setCount(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}

function updateProgress() {
  const pct = ((currentIndex + 1) / QUESTIONS.length) * 100;
  const bar = document.getElementById('progressBar');
  if (bar) bar.style.width = pct + '%';
}

/* ─── Submit ────────────────────────────────────────────────── */
function confirmSubmit() {
  updateCounts();
  submitModal.show();
}

function submitTest() {
  submitModal.hide();
  clearInterval(timerInterval);

  const timeTaken = TOTAL_SECS - timerLeft;

  fetch(APP_URL + '/api/exam.php?action=submit', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
    body: JSON.stringify({ attempt_id: ATTEMPT_ID, time_taken: timeTaken })
  })
  .then(r => r.json())
  .then(d => {
    if (d.success && d.redirect) {
      window.location.href = d.redirect;
    } else {
      alert('Submission failed. Please try again.');
    }
  })
  .catch(() => alert('Network error. Please check your connection and try again.'));
}

/* ─── Prevent accidental navigation ────────────────────────── */
window.addEventListener('beforeunload', e => {
  if (timerLeft > 0) {
    e.preventDefault();
    e.returnValue = 'Your test is in progress. Are you sure you want to leave?';
  }
});

/* ─── Helpers ───────────────────────────────────────────────── */
function escHtml(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function capitalize(s) { return s ? s.charAt(0).toUpperCase() + s.slice(1) : ''; }

/* ─── Expose globals ────────────────────────────────────────── */
window.navigate       = navigate;
window.jumpTo         = jumpTo;
window.toggleMark     = toggleMark;
window.togglePalette  = togglePalette;
window.confirmSubmit  = confirmSubmit;
window.submitTest     = submitTest;
window.setLang        = setLang;
window.clearAnswer    = clearAnswer;
window.selectOption   = selectOption;

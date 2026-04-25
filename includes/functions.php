<?php
/**
 * Global Helper Functions
 */

// ─── STRING / SANITIZATION ──────────────────────────────────

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize(string $str): string {
    return trim(strip_tags($str));
}

function slugify(string $str): string {
    $str = mb_strtolower($str, 'UTF-8');
    $str = preg_replace('/[^\w\s-]/u', '', $str);
    $str = preg_replace('/[\s_-]+/', '-', $str);
    return trim($str, '-');
}

function questionHash(string $text): string {
    $normalized = preg_replace('/\s+/', ' ', mb_strtolower(trim($text)));
    return hash('sha256', $normalized);
}

function truncate(string $str, int $len = 80): string {
    return mb_strlen($str) > $len ? mb_substr($str, 0, $len) . '...' : $str;
}

function timeAgo(\DateTimeInterface|string $time): string {
    $dt   = is_string($time) ? new DateTime($time) : $time;
    $diff = time() - $dt->getTimestamp();
    return match(true) {
        $diff < 60      => 'just now',
        $diff < 3600    => intval($diff / 60) . 'm ago',
        $diff < 86400   => intval($diff / 3600) . 'h ago',
        $diff < 604800  => intval($diff / 86400) . 'd ago',
        default         => $dt->format('d M Y'),
    };
}

function formatDuration(int $seconds): string {
    $m = intdiv($seconds, 60);
    $s = $seconds % 60;
    return sprintf('%02d:%02d', $m, $s);
}

function formatScore(float $score): string {
    return number_format($score, 2);
}

// ─── FLASH MESSAGES ─────────────────────────────────────────

function flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function renderFlash(): string {
    $f = getFlash();
    if (!$f) return '';
    $cls = match($f['type']) {
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        default   => 'alert-info',
    };
    return '<div class="alert ' . $cls . ' alert-dismissible fade show" role="alert">'
        . e($f['msg'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>'
        . '</div>';
}

// ─── PAGINATION ─────────────────────────────────────────────

function paginate(int $total, int $page, int $perPage = ITEMS_PER_PAGE): array {
    $totalPages = (int) ceil($total / $perPage);
    $page       = max(1, min($page, $totalPages ?: 1));
    $offset     = ($page - 1) * $perPage;
    return ['total' => $total, 'page' => $page, 'perPage' => $perPage,
            'totalPages' => $totalPages, 'offset' => $offset];
}

function paginationLinks(array $p, string $baseUrl): string {
    if ($p['totalPages'] <= 1) return '';
    $html = '<nav aria-label="Pagination"><ul class="pagination justify-content-center flex-wrap">';
    $prev = $p['page'] - 1;
    $next = $p['page'] + 1;
    $html .= '<li class="page-item' . ($p['page'] <= 1 ? ' disabled' : '') . '">'
           . '<a class="page-link" href="' . e($baseUrl . '&page=' . $prev) . '">«</a></li>';
    $start = max(1, $p['page'] - 2);
    $end   = min($p['totalPages'], $p['page'] + 2);
    for ($i = $start; $i <= $end; $i++) {
        $html .= '<li class="page-item' . ($i === $p['page'] ? ' active' : '') . '">'
               . '<a class="page-link" href="' . e($baseUrl . '&page=' . $i) . '">' . $i . '</a></li>';
    }
    $html .= '<li class="page-item' . ($p['page'] >= $p['totalPages'] ? ' disabled' : '') . '">'
           . '<a class="page-link" href="' . e($baseUrl . '&page=' . $next) . '">»</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

// ─── REDIRECT & OUTPUT ──────────────────────────────────────

function redirect(string $url, int $code = 302): never {
    header('Location: ' . $url, true, $code);
    exit;
}

function jsonResponse(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function url(string $path = ''): string {
    return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
}

// ─── AVATAR ─────────────────────────────────────────────────

function avatarUrl(?string $avatar, string $name = 'U'): string {
    if ($avatar && filter_var($avatar, FILTER_VALIDATE_URL)) return $avatar;
    if ($avatar && file_exists(UPLOAD_PATH . '/avatars/' . $avatar)) {
        return url('uploads/avatars/' . $avatar);
    }
    $initials = urlencode(mb_strtoupper(mb_substr($name, 0, 2)));
    return "https://ui-avatars.com/api/?name={$initials}&background=7c3aed&color=fff&size=80";
}

// ─── QUESTION UTILITY ───────────────────────────────────────

function difficultyBadge(string $diff): string {
    $cls = match($diff) { 'easy' => 'success', 'hard' => 'danger', default => 'warning' };
    return '<span class="badge bg-' . $cls . '">' . ucfirst($diff) . '</span>';
}

function importQuestionsFromCSV(string $filePath, int $categoryId, int $adminId): array {
    $results = ['inserted' => 0, 'duplicates' => 0, 'errors' => []];
    if (!file_exists($filePath)) { $results['errors'][] = 'File not found.'; return $results; }

    $fh = fopen($filePath, 'r');
    fgetcsv($fh); // skip header

    DB::beginTransaction();
    try {
        while (($row = fgetcsv($fh)) !== false) {
            if (count($row) < 8) continue;
            [$qEn, $qHi, $a, $b, $c, $d, $correct, $explanation, $difficulty, $topic, $tags] = array_pad($row, 11, '');
            $hash = questionHash($qEn);
            if (DB::scalar("SELECT id FROM questions WHERE hash=?", [$hash])) {
                $results['duplicates']++;
                continue;
            }
            $topicId = null;
            if ($topic) {
                $topicId = DB::scalar(
                    "SELECT id FROM topics WHERE category_id=? AND (name=? OR name_hi=?)",
                    [$categoryId, $topic, $topic]
                ) ?: null;
            }
            $qId = DB::insert(
                "INSERT INTO questions (category_id,topic_id,question_en,question_hi,explanation_en,difficulty,tags,hash,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?)",
                [$categoryId, $topicId, trim($qEn), trim($qHi), trim($explanation),
                 in_array(strtolower($difficulty), ['easy','medium','hard']) ? strtolower($difficulty) : 'medium',
                 trim($tags), $hash, $adminId]
            );
            $opts = [['en' => $a, 'hi' => ''], ['en' => $b, 'hi' => ''], ['en' => $c, 'hi' => ''], ['en' => $d, 'hi' => '']];
            $correctIdx = intval($correct) - 1; // 1-based in CSV
            foreach ($opts as $i => $opt) {
                if (!trim($opt['en'])) continue;
                DB::execute(
                    "INSERT INTO options (question_id,option_en,option_hi,is_correct,sort_order) VALUES (?,?,?,?,?)",
                    [$qId, trim($opt['en']), '', $i === $correctIdx ? 1 : 0, $i]
                );
            }
            $results['inserted']++;
        }
        DB::commit();
    } catch (Throwable $e) {
        DB::rollback();
        $results['errors'][] = 'DB error: ' . $e->getMessage();
    }
    fclose($fh);
    return $results;
}

// ─── SCORE CALCULATION ──────────────────────────────────────

function calculateScore(array $answers, float $marksCorrect, float $marksNegative): array {
    $correct = $wrong = $unattempted = 0;
    foreach ($answers as $a) {
        if ($a['selected_option'] === null) { $unattempted++; continue; }
        $a['is_correct'] ? $correct++ : $wrong++;
    }
    $score = ($correct * $marksCorrect) - ($wrong * $marksNegative);
    $total  = count($answers) * $marksCorrect;
    $attempted = $correct + $wrong;
    $accuracy = $attempted > 0 ? round(($correct / $attempted) * 100, 2) : 0;
    return compact('score', 'total', 'correct', 'wrong', 'unattempted', 'accuracy');
}

// ─── SECURITY HELPERS ───────────────────────────────────────

function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePassword(string $pass): bool {
    return strlen($pass) >= 8;
}

function getClientIP(): string {
    return $_SERVER['HTTP_X_FORWARDED_FOR']
        ?? $_SERVER['HTTP_X_REAL_IP']
        ?? $_SERVER['REMOTE_ADDR']
        ?? '0.0.0.0';
}

// ─── INIT ───────────────────────────────────────────────────

function bootApp(): void {
    require_once BASE_PATH . '/includes/db.php';
    require_once BASE_PATH . '/includes/auth.php';
    require_once BASE_PATH . '/includes/csrf.php';
    require_once BASE_PATH . '/includes/mailer.php';
    Auth::init();
}

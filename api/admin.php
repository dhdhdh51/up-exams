<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
bootApp();
Auth::requireAdmin();

$action = $_GET['action'] ?? '';
header('Content-Type: application/json');

switch ($action) {
    case 'topics':
        $catId = (int)($_GET['category_id'] ?? 0);
        $data  = DB::query("SELECT id,name,name_hi FROM topics WHERE category_id=? ORDER BY sort_order", [$catId]);
        jsonResponse(['success'=>true,'data'=>$data]);

    case 'question_pool':
        $catId = (int)($_GET['category_id'] ?? 0);
        $page  = max(1, (int)($_GET['page'] ?? 1));
        $search = sanitize($_GET['q'] ?? '');
        $limit  = 50;
        $offset = ($page - 1) * $limit;
        $where  = ['q.status=1'];
        $params = [];
        if ($catId) { $where[] = 'q.category_id=?'; $params[] = $catId; }
        if ($search){ $where[] = 'q.question_en LIKE ?'; $params[] = "%$search%"; }
        $ws   = 'WHERE ' . implode(' AND ', $where);
        $data = DB::query("SELECT q.id,q.question_en,q.difficulty FROM questions q $ws ORDER BY q.id DESC LIMIT $limit OFFSET $offset", $params);
        jsonResponse(['success'=>true,'data'=>$data]);

    case 'toggle_test':
        CSRF::requireValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $id = (int)($_POST['test_id'] ?? 0);
        DB::execute("UPDATE tests SET is_active = NOT is_active WHERE id=?", [$id]);
        jsonResponse(['success'=>true]);

    case 'stats':
        $data = [
            'users'     => DB::scalar("SELECT COUNT(*) FROM users WHERE role='student'"),
            'tests'     => DB::scalar("SELECT COUNT(*) FROM tests WHERE is_active=1"),
            'questions' => DB::scalar("SELECT COUNT(*) FROM questions WHERE status=1"),
            'attempts'  => DB::scalar("SELECT COUNT(*) FROM attempts WHERE status='completed'"),
        ];
        jsonResponse(['success'=>true,'data'=>$data]);

    default:
        jsonResponse(['success'=>false,'message'=>'Unknown action.'], 400);
}

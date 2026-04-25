<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
bootApp();

if (!Auth::check()) jsonResponse(['success'=>false,'message'=>'Unauthorized.'], 401);

$data    = json_decode(file_get_contents('php://input'), true) ?? [];
$token   = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? '');
if (!CSRF::verify($token)) jsonResponse(['success'=>false,'message'=>'CSRF error.'], 403);

$action     = $data['action'] ?? '';
$userId     = Auth::id();
$questionId = (int) ($data['question_id'] ?? 0);
$noteText   = sanitize($data['note'] ?? '');

switch ($action) {
    case 'save':
        if (!$noteText) jsonResponse(['success'=>false,'message'=>'Note cannot be empty.'], 400);
        $exists = DB::queryOne(
            "SELECT id FROM notes WHERE user_id=? AND question_id=?", [$userId, $questionId]
        );
        if ($exists) {
            DB::execute("UPDATE notes SET content=? WHERE id=?", [$noteText, $exists['id']]);
        } else {
            DB::insert("INSERT INTO notes (user_id,question_id,content) VALUES (?,?,?)", [$userId, $questionId, $noteText]);
        }
        jsonResponse(['success'=>true]);

    case 'get':
        $note = DB::queryOne(
            "SELECT content FROM notes WHERE user_id=? AND question_id=?", [$userId, $questionId]
        );
        jsonResponse(['success'=>true,'note'=>$note['content'] ?? '']);

    case 'delete':
        DB::execute("DELETE FROM notes WHERE user_id=? AND question_id=?", [$userId, $questionId]);
        jsonResponse(['success'=>true]);

    default:
        jsonResponse(['success'=>false,'message'=>'Unknown action.']);
}

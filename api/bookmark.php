<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
bootApp();

if (!Auth::check()) jsonResponse(['success'=>false,'message'=>'Unauthorized.'], 401);

$data       = json_decode(file_get_contents('php://input'), true) ?? [];
$token      = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? '');
if (!CSRF::verify($token)) jsonResponse(['success'=>false,'message'=>'CSRF error.'], 403);

$questionId = (int) ($data['question_id'] ?? 0);
$userId     = Auth::id();

if (!$questionId) jsonResponse(['success'=>false,'message'=>'Invalid question.'], 400);

$exists = DB::scalar("SELECT id FROM bookmarks WHERE user_id=? AND question_id=?", [$userId, $questionId]);
if ($exists) {
    DB::execute("DELETE FROM bookmarks WHERE user_id=? AND question_id=?", [$userId, $questionId]);
    jsonResponse(['success'=>true,'bookmarked'=>false]);
} else {
    DB::execute("INSERT IGNORE INTO bookmarks (user_id,question_id) VALUES (?,?)", [$userId, $questionId]);
    jsonResponse(['success'=>true,'bookmarked'=>true]);
}

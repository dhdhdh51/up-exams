<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
bootApp();

if (!Auth::check()) jsonResponse(['success'=>false,'message'=>'Unauthorized.'], 401);

$action = $_GET['action'] ?? '';
$userId = Auth::id();

switch ($action) {

    // Save an answer during exam
    case 'save_answer':
        $data       = json_decode(file_get_contents('php://input'), true) ?? [];
        $attemptId  = (int) ($data['attempt_id'] ?? 0);
        $questionId = (int) ($data['question_id'] ?? 0);
        $optionId   = isset($data['option_id']) ? (int) $data['option_id'] : null;
        $isMarked   = !empty($data['is_marked']) ? 1 : 0;
        $visited    = 1;

        if (!$attemptId || !$questionId) jsonResponse(['success'=>false,'message'=>'Bad request.'], 400);

        // Verify attempt belongs to this user and is ongoing
        $attempt = DB::queryOne(
            "SELECT a.*,t.marks_correct,t.marks_negative FROM attempts a JOIN tests t ON t.id=a.test_id WHERE a.id=? AND a.user_id=? AND a.status='ongoing'",
            [$attemptId, $userId]
        );
        if (!$attempt) jsonResponse(['success'=>false,'message'=>'Invalid attempt.'], 403);

        // Determine correctness
        $isCorrect = null;
        if ($optionId) {
            $isCorrect = (bool) DB::scalar(
                "SELECT is_correct FROM options WHERE id=? AND question_id=?",
                [$optionId, $questionId]
            );
        }

        // Upsert answer
        $existing = DB::queryOne(
            "SELECT id FROM attempt_answers WHERE attempt_id=? AND question_id=?",
            [$attemptId, $questionId]
        );
        if ($existing) {
            DB::execute(
                "UPDATE attempt_answers SET selected_option=?,is_correct=?,is_marked=?,visited=? WHERE id=?",
                [$optionId, $optionId ? (int)$isCorrect : null, $isMarked, $visited, $existing['id']]
            );
        } else {
            DB::execute(
                "INSERT INTO attempt_answers (attempt_id,question_id,selected_option,is_correct,is_marked,visited) VALUES (?,?,?,?,?,?)",
                [$attemptId, $questionId, $optionId, $optionId ? (int)$isCorrect : null, $isMarked, $visited]
            );
        }

        jsonResponse(['success'=>true]);

    // Submit test
    case 'submit':
        $data      = json_decode(file_get_contents('php://input'), true) ?? [];
        $attemptId = (int) ($data['attempt_id'] ?? 0);

        if (!$attemptId) jsonResponse(['success'=>false,'message'=>'Bad request.'], 400);

        $attempt = DB::queryOne(
            "SELECT a.*,t.marks_correct,t.marks_negative,t.total_questions
             FROM attempts a JOIN tests t ON t.id=a.test_id
             WHERE a.id=? AND a.user_id=? AND a.status='ongoing' LIMIT 1",
            [$attemptId, $userId]
        );
        if (!$attempt) jsonResponse(['success'=>false,'message'=>'Invalid attempt.'], 403);

        $timeTaken = (int) ($data['time_taken'] ?? (time() - strtotime($attempt['started_at'])));

        // Get all answers
        $answers = DB::query(
            "SELECT * FROM attempt_answers WHERE attempt_id=?", [$attemptId]
        );

        // Mark unvisited questions as unattempted
        $qIds = json_decode($attempt['q_order'], true);
        $answeredIds = array_column($answers, 'question_id');
        foreach ($qIds as $qid) {
            if (!in_array($qid, $answeredIds)) {
                DB::execute(
                    "INSERT IGNORE INTO attempt_answers (attempt_id,question_id,selected_option,is_correct,visited) VALUES (?,?,NULL,NULL,0)",
                    [$attemptId, $qid]
                );
            }
        }

        // Reload all answers
        $answers = DB::query("SELECT * FROM attempt_answers WHERE attempt_id=?", [$attemptId]);

        $s = calculateScore($answers, (float)$attempt['marks_correct'], (float)$attempt['marks_negative']);

        DB::beginTransaction();
        try {
            // Mark attempt complete
            DB::execute(
                "UPDATE attempts SET status='completed', completed_at=NOW(), time_taken=? WHERE id=?",
                [$timeTaken, $attemptId]
            );

            // Save result
            $resultId = DB::insert(
                "INSERT INTO results (attempt_id,user_id,test_id,score,total_marks,correct,wrong,unattempted,accuracy) VALUES (?,?,?,?,?,?,?,?,?)",
                [$attemptId, $userId, $attempt['test_id'], $s['score'], $s['total'],
                 $s['correct'], $s['wrong'], $s['unattempted'], $s['accuracy']]
            );
            DB::commit();
        } catch (Throwable $e) {
            DB::rollback();
            jsonResponse(['success'=>false,'message'=>'Submission failed.'], 500);
        }

        jsonResponse([
            'success'    => true,
            'attempt_id' => $attemptId,
            'redirect'   => url('result.php?attempt=' . $attemptId)
        ]);

    // Get notifications
    case 'notifications':
        $notifs = DB::query(
            "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 10",
            [$userId]
        );
        $unread = DB::scalar("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0", [$userId]);
        jsonResponse(['success'=>true,'data'=>$notifs,'unread'=>(int)$unread]);

    // Mark notifications read
    case 'mark_read':
        DB::execute("UPDATE notifications SET is_read=1 WHERE user_id=?", [$userId]);
        jsonResponse(['success'=>true]);

    default:
        jsonResponse(['success'=>false,'message'=>'Unknown action.'], 400);
}

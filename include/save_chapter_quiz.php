<?php
// include/save_chapter_quiz.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

require_once 'db.config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $chapter = $_POST['chapter'] ?? '';
    $score = (int)($_POST['score'] ?? 0);
    $total = (int)($_POST['total'] ?? 10);
    $answers_json = $_POST['answers_json'] ?? '';

    if (empty($chapter)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Chapter context required']);
        exit;
    }

    try {
        // We will now INSERT every attempt separately to keep the History/Answer Sheet
        $sql = "INSERT INTO user_quiz_scores (user_id, chapter, score, total_questions, answers_json) VALUES (?, ?, ?, ?, ?)";
        $insert = $pdo->prepare($sql);
        $insert->execute([$user_id, $chapter, $score, $total, $answers_json]);

        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
?>

<?php
// include/save_score.php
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
    $is_correct = ($_POST['is_correct'] === 'true') ? 1 : 0;

    if (empty($chapter)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Chapter context required']);
        exit;
    }

    try {
        // Check if a record already exists for this user/chapter
        $stmt = $pdo->prepare("SELECT id FROM user_quiz_scores WHERE user_id = ? AND chapter = ?");
        $stmt->execute([$user_id, $chapter]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update existing record
            $sql = "UPDATE user_quiz_scores SET score = score + ?, total_questions = total_questions + 1 WHERE id = ?";
            $update = $pdo->prepare($sql);
            $update->execute([$is_correct, $existing['id']]);
        } else {
            // Insert new record
            $sql = "INSERT INTO user_quiz_scores (user_id, chapter, score, total_questions) VALUES (?, ?, ?, 1)";
            $insert = $pdo->prepare($sql);
            $insert->execute([$user_id, $chapter, $is_correct]);
        }

        echo json_encode(['status' => 'success']);
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
?>

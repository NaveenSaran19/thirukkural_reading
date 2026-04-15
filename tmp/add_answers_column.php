<?php
require_once 'c:/xampp/htdocs/user/include/db.config.php';
try {
    $pdo->exec("ALTER TABLE user_quiz_scores ADD COLUMN answers_json TEXT NULL AFTER total_questions");
    echo "Column added.";
} catch (PDOException $e) {
    echo "Error or already exists: " . $e->getMessage();
}
?>

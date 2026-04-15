<?php
// /tmp/create_scores_table.php
require_once 'c:/xampp/htdocs/user/include/db.config.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS user_quiz_scores (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        chapter VARCHAR(255) NOT NULL,
        score INT DEFAULT 0,
        total_questions INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(user_id),
        INDEX(chapter)
    )";
    $pdo->exec($sql);
    echo "Table 'user_quiz_scores' created/verified successfully in " . $db_name;
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

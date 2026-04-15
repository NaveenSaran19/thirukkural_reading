<?php
require_once 'c:/xampp/htdocs/user/include/db.config.php';
$stmt = $pdo->query("SELECT id, answers_json FROM user_quiz_scores WHERE answers_json IS NOT NULL LIMIT 1");
$row = $stmt->fetch();
if ($row) {
    echo "ID: " . $row['id'] . "\n";
    echo "DATA: " . $row['answers_json'];
} else {
    echo "No valid data yet.";
}
?>

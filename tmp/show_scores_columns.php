<?php
require_once 'c:/xampp/htdocs/user/include/db.config.php';
$stmt = $pdo->query('DESCRIBE user_quiz_scores');
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . "\n";
}
?>

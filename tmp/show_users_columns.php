<?php
// /tmp/show_users_columns.php
require_once 'c:/xampp/htdocs/user/include/db.config.php';
$stmt = $pdo->query('DESCRIBE users');
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . "\n";
}
?>

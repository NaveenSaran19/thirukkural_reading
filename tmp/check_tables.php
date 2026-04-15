<?php
require_once 'c:/xampp/htdocs/user/include/db.config.php';
$stmt = $pdo->query('SHOW TABLES');
echo "Database: $db_name\nTables:\n";
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    echo $row[0] . "\n";
}
?>

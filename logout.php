<?php
// logout.php - Immediate Sign Out
session_start();

// Clear and Destroy Session
session_unset();
session_destroy();

// Immediate redirect to login page
header("Location: index.php");
exit;
?>

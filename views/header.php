<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'User Portal'; ?></title>
    <!-- Google Fonts: Outfit -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="<?php echo $base_url ?? ''; ?>assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $base_url ?? ''; ?>assets/css/style.css">
    <style>
        .auth-container {
            background-color: #ffffff;
        }
    </style>
    <script>
    function initiateLogout() {
        const baseUrl = '<?php echo $base_url ?? ""; ?>';
        fetch(baseUrl + 'include/get_random_kural.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Show Goodbye kural - stays until manual close via "X" redirect
                showStatusPopup('Goodbye!', data.html, 60000, baseUrl + 'logout.php');
            } else {
                window.location.href = baseUrl + 'logout.php';
            }
        })
        .catch(err => {
            console.error(err);
            window.location.href = baseUrl + 'logout.php';
        });
    }
    </script>
</head>
<body>
    <?php if (!isset($hide_auth_wrapper) || !$hide_auth_wrapper): ?>
    <div class="auth-container" id="auth-main-container">
        <div class="auth-card glass-pane">
    <?php endif; ?>

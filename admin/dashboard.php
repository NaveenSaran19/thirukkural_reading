<?php
// admin/dashboard.php (Standalone Logic)
header('Content-Type: text/html; charset=utf-8');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

require_once '../include/db.config.php';

// Fetch stats directly
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$thirukkural_entries = $pdo->query("SELECT COUNT(*) FROM thirukkural")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-white">
    <div class="admin-layout">
        <?php include 'include/sidebar.php'; ?>

        <main class="main-content flex-grow-1">
            <header class="mb-5 d-flex align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-dark p-2 rounded-3 border-0 sidebar-toggle-btn" onclick="toggleSidebar(this)">
                        <div class="hamburger">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </button>
                    <div>
                        <h1 class="h2 fw-bold text-dark mb-0">Dashboard</h1>
                        <p class="text-muted mb-0 small">Welcome back, <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></strong></p>
                    </div>
                </div>

                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle" id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; font-weight: bold; font-size: 1.2rem;">
                            <?= strtoupper(substr($_SESSION['user_name'] ?? $_SESSION['username'] ?? 'A', 0, 1)) ?>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2" aria-labelledby="dropdownUser">
                        <li><a class="dropdown-item fw-medium py-2" href="profile.php">Admin Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger fw-bold py-2" href="../logout.php">Logout</a></li>
                    </ul>
                </div>
            </header>

            <div class="container-fluid p-0">
                <div class="row g-4">
                    <!-- Total Users Card -->
                    <div class="col-sm-6 col-xl-4">
                        <div class="glass-pane p-4 h-100 border-0 shadow-sm bg-white" style="border-left: 4px solid #000 !important;">
                            <p class="text-muted small fw-bold text-uppercase mb-1">Total Members</p>
                            <h3 class="h1 fw-bold text-dark mb-0"><?= $total_users ?></h3>
                        </div>
                    </div>

                    <!-- User Stats Summary -->
                    <div class="col-sm-6 col-xl-4">
                        <div class="glass-pane p-4 h-100 border-0 shadow-sm bg-white" style="border-left: 4px solid #666 !important;">
                            <p class="text-muted small fw-bold text-uppercase mb-1">New To System</p>
                            <?php
                            $today_count = $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn();
                            ?>
                            <h3 class="h1 fw-bold text-dark mb-0"><?= $today_count ?></h3>
                            <p class="text-muted small mt-1 mb-0">Joined today</p>
                        </div>
                    </div>

                    <!-- Thirukkural Count Card -->
                    <div class="col-sm-6 col-xl-4">
                        <div class="glass-pane p-4 h-100 border-0 shadow-sm bg-white" style="border-left: 4px solid #666 !important;">
                            <p class="text-muted small fw-bold text-uppercase mb-1">Thirukkural Entries</p>
                            <h3 class="h1 fw-bold text-dark mb-0"><?= $thirukkural_entries ?></h3>
                            <p class="text-muted small mt-1 mb-0">Total entries in DB</p>
                        </div>
                    </div>
                </div>

                <section class="mt-5">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="h4 fw-bold text-dark mb-0">Recent Members</h2>
                        <a href="member.php" class="btn btn-light btn-sm fw-bold text-uppercase px-3" style="font-size: 0.75rem; letter-spacing: 0.5px;">View All</a>
                    </div>
                    <div class="glass-pane p-0 overflow-hidden border-0 shadow-sm bg-white rounded-4">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="border-0 px-4 py-3">Name</th>
                                        <th class="border-0 px-4 py-3 d-none d-md-table-cell">Phone</th>
                                        <th class="border-0 px-4 py-3">Joined</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $recent_users = $pdo->query("SELECT name, phone, created_at FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();
                                    foreach($recent_users as $ru):
                                    ?>
                                    <tr>
                                        <td class="px-4 py-3 fw-semibold">
                                            <?= htmlspecialchars($ru['name']) ?>
                                            <div class="d-md-none small text-muted"><?= htmlspecialchars($ru['phone']) ?></div>
                                        </td>
                                        <td class="px-4 py-3 text-muted d-none d-md-table-cell"><?= htmlspecialchars($ru['phone']) ?></td>
                                        <td class="px-4 py-3 small text-muted"><?= date('M d, H:i', strtotime($ru['created_at'])) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <!-- Admin Scripts & Footer -->
    <?php include 'include/footer.php'; ?>
</body>
</html>

<?php
// admin/profile.php (Standalone Logic)
header('Content-Type: text/html; charset=utf-8');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

require_once '../include/db.config.php';

// Fetch a random Thirukkural for the profile update popup
$kural_stmt = $pdo->query("SELECT * FROM thirukkural ORDER BY RAND() LIMIT 1");
$random_kural = $kural_stmt->fetch();

if ($random_kural) {
    $kural_text = '<div class="text-start w-100">';
    $kural_text .= formatKuralMetadata($random_kural);
    $kural_text .= '<div class="kural-highlight-ta mb-2" style="font-size: 1.25rem; line-height: 1.4;">' . formatKuralDisplay($random_kural['content_ta']) . '</div>';
    if (!empty($random_kural['content_en'])) {
        $kural_text .= '<div class="kural-highlight-en mb-3" style="font-size: 1rem; line-height: 1.4;">' . formatKuralDisplay($random_kural['content_en']) . '</div>';
    }
    if (!empty($random_kural['explanation_ta'])) {
        $kural_text .= '<div class="expl-highlight-ta mb-2" style="font-size: 0.95rem; line-height: 1.5;"><strong>விளக்கம்:</strong> ' . formatExplanation($random_kural['explanation_ta']) . '</div>';
    }
    if (!empty($random_kural['explanation_en'])) {
        $kural_text .= '<div class="expl-highlight-en mb-2" style="font-size: 0.9rem; line-height: 1.5;"><strong>Explanation:</strong> ' . nl2br(htmlspecialchars($random_kural['explanation_en'])) . '</div>';
    }
    $kural_text .= '<div class="text-muted small mt-2 fw-bold text-uppercase" style="letter-spacing: 1px;">— திருவள்ளுவர்</div>';
    $kural_text .= '</div>';
} else {
    $kural_text = 'Updating your account details...';
}

$success_msg = "";
$error_msg = "";

// Handle Profile & Password Update (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

    try {
        $pdo->beginTransaction();

        // 1. Check if the new phone (which syncs to username) is already taken
        $check_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check_stmt->execute([$phone, $_SESSION['user_id']]);
        if ($check_stmt->fetch()) {
            throw new Exception("The phone number (username) '$phone' is already registered by another account.");
        }

        // 2. Update Profile Basics
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, username = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $phone, $_SESSION['user_id']]);
        $_SESSION['username'] = $phone;

        // 3. Handle Optional Password Change
        if (!empty($new_password)) {
            if ($new_password !== $confirm_password) {
                throw new Exception("Passwords do not match.");
            }
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $_SESSION['user_id']]);
        }

        $pdo->commit();

        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully!']);
            exit;
        }
        $success_msg = "Profile updated successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Update failed: ' . $e->getMessage()]);
            exit;
        }
        $error_msg = "Update failed: " . $e->getMessage();
    }
}

// Fetch user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$page_title = "Admin Profile | Admin Panel";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-white">
    <div class="admin-layout">
        <?php include 'include/sidebar.php'; ?>

        <main class="main-content flex-grow-1">
            <header class="mb-5 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-dark p-2 rounded-3 border-0 sidebar-toggle-btn" onclick="toggleSidebar(this)">
                        <div class="hamburger">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </button>
                    <div>
                        <h1 class="h2 fw-bold text-dark mb-0">Admin Profile</h1>
                        <p class="text-muted mb-0 small">Manage your security credentials and profile settings.</p>
                    </div>
                </div>

                <div class="dropdown align-self-end align-self-md-center">
                    <a href="#" class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle" id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; font-weight: bold; font-size: 1.2rem;">
                            <?= strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)) ?>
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
                <div class="row">
                    <div class="col-12">
                        <div class="glass-pane border-0 shadow-sm bg-white rounded-4">
                            <h3 class="h5 fw-bold text-uppercase mb-4" style="letter-spacing: 1.5px;">Account Details</h3>

                            <form id="profileForm">
                                <input type="hidden" name="update_profile" value="1">

                                <div class="mb-4">
                                    <label class="form-label text-muted small fw-bold text-uppercase mb-2">Full Name</label>
                                    <input type="text" name="name" class="form-control bg-light border-0 py-3 px-4" value="<?= htmlspecialchars($user['name']) ?>" required>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label text-muted small fw-bold text-uppercase mb-2">Username</label>
                                    <input type="tel" name="phone" class="form-control bg-light border-0 py-3 px-4" value="<?= htmlspecialchars($user['phone']) ?>" required>
                                </div>

                                <hr class="my-5 opacity-5">
                                <h3 class="h5 fw-bold text-uppercase mb-4" style="letter-spacing: 1.5px;">Security Update</h3>

                                <div class="mb-4">
                                    <label class="form-label text-muted small fw-bold text-uppercase mb-2">New Password</label>
                                    <div class="position-relative">
                                        <input type="password" id="new_password" name="new_password" class="form-control bg-light border-0 py-3 px-4 pe-5" placeholder="••••••••">
                                        <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y me-2 text-muted" onclick="togglePassword('new_password', this)" style="z-index: 10; padding: 0.5rem; background: transparent; border: none;">
                                            <svg style="width: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        </button>
                                    </div>
                                    <div class="form-text small text-muted mt-2">Leave blank to keep your current password.</div>
                                </div>

                                <div class="mb-5">
                                    <label class="form-label text-muted small fw-bold text-uppercase mb-2">Confirm Password</label>
                                    <div class="position-relative">
                                        <input type="password" id="confirm_password" name="confirm_password" class="form-control bg-light border-0 py-3 px-4 pe-5" placeholder="••••••••">
                                        <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y me-2 text-muted" onclick="togglePassword('confirm_password', this)" style="z-index: 10; padding: 0.5rem; background: transparent; border: none;">
                                            <svg style="width: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        </button>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-dark w-100 py-3 fw-bold text-uppercase shadow-sm" style="letter-spacing: 1px;">Update Profile</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Admin Scripts & Footer -->
    <?php include 'include/footer.php'; ?>
    <script>
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const formData = new FormData(this);

            if (typeof showStatusPopup === 'function') {
                showStatusPopup('Saving Profile...', <?= json_encode($kural_text) ?>);
            }
            btn.disabled = true;

            fetch('profile.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                alert(data.message);
                if (data.status === 'success') {
                    location.reload();
                } else {
                    btn.disabled = false;
                }
            })
            .catch(e => {
                console.error(e);
                alert('An error occurred during update.');
                btn.disabled = false;
            });
        });
    </script>
</body>
</html>
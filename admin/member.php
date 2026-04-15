<?php
// admin/member.php (Standalone Logic)
header('Content-Type: text/html; charset=utf-8');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

require_once '../include/db.config.php';

// Fetch a random Thirukkural for high-impact status popups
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
    $kural_text = 'Processing your request...';
}

// Handle Reset Password AJAX Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

    if ($_POST['action'] === 'reset_password') {
        $user_id = (int)$_POST['user_id'];
        $new_password = $_POST['new_password'];

        if (empty($new_password)) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Password cannot be empty.']);
                exit;
            }
        } else {
            try {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($stmt->execute([$hashed_password, $user_id])) {
                    if ($is_ajax) {
                        header('Content-Type: application/json');
                        echo json_encode(['status' => 'success', 'message' => 'Password reset successfully!']);
                        exit;
                    }
                }
            } catch (PDOException $e) {
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['status' => 'error', 'message' => 'Reset failed: ' . $e->getMessage()]);
                    exit;
                }
            }
        }
    }

    if ($_POST['action'] === 'add_member') {
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $ref_id = trim($_POST['ref_id']);
        $role = $_POST['role'];
        $password = password_hash($phone, PASSWORD_DEFAULT); // Default password is phone number

        if (empty($name) || empty($phone)) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Name and Phone are required.']);
                exit;
            }
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO users (name, phone, ref_id, role, password, username) VALUES (?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$name, $phone, $ref_id, $role, $password, $phone])) {
                    if ($is_ajax) {
                        header('Content-Type: application/json');
                        echo json_encode(['status' => 'success', 'message' => 'Member added successfully!']);
                        exit;
                    }
                }
            } catch (PDOException $e) {
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['status' => 'error', 'message' => 'Failed to add member: ' . $e->getMessage()]);
                    exit;
                }
            }
        }
    }

    if ($_POST['action'] === 'edit_member') {
        $user_id = (int)$_POST['user_id'];
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $ref_id = trim($_POST['ref_id']);
        $role = $_POST['role'];

        try {
            // Update username to match phone as well, since phone is used for login
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, username = ?, ref_id = ?, role = ? WHERE id = ?");
            if ($stmt->execute([$name, $phone, $phone, $ref_id, $role, $user_id])) {
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['status' => 'success', 'message' => 'Member updated successfully!']);
                    exit;
                }
            }
        } catch (PDOException $e) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Update failed: ' . $e->getMessage()]);
                exit;
            }
        }
    }

    if ($_POST['action'] === 'delete_member') {
        $user_id = (int)$_POST['user_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$user_id])) {
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['status' => 'success', 'message' => 'Member deleted successfully!']);
                    exit;
                }
            }
        } catch (PDOException $e) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Deletion failed: ' . $e->getMessage()]);
                exit;
            }
        }
    }
}

// Fetch users with consolidated quiz performance stats
$users_query = "
    SELECT 
        u.*, 
        COUNT(s.id) as total_quizzes,
        SUM(s.score) as total_score,
        SUM(s.total_questions) as total_q,
        MAX(s.created_at) as last_quiz_activity
    FROM users u
    LEFT JOIN user_quiz_scores s ON u.id = s.user_id
    GROUP BY u.id
    ORDER BY u.created_at ASC";
$users = $pdo->query($users_query)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member List | Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-white">
    <div class="admin-layout">
        <?php include 'include/sidebar.php'; ?>

        <main class="main-content flex-grow-1">
            <header class="mb-5 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-dark p-2 rounded-3 border-0 sidebar-toggle-btn" onclick="toggleSidebar(this)">
                        <div class="hamburger">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </button>
                    <div>
                        <h1 class="h2 fw-bold text-dark mb-0">Members</h1>
                        <p class="text-muted mb-0 small">List of all registered participants.</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-dark py-2 px-4 fw-bold text-uppercase shadow-sm" data-bs-toggle="modal" data-bs-target="#addMemberModal" style="letter-spacing: 1px; font-size: 0.85rem;">
                        Add New Member
                    </button>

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
                </div>
            </header>

            <div class="container-fluid p-0">
                <div class="glass-pane border-0 shadow-sm bg-white rounded-4">
                    <!-- Search & Filters -->
                    <div class="row g-3 mb-4 align-items-center">
                        <div class="col-md-6 col-lg-4">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0 px-3">
                                    <svg style="width: 18px; color: #999;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </span>
                                <input type="text" id="memberSearch" class="form-control bg-light border-0 py-2" placeholder="Instant search members...">
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-8 text-md-end">
                            <div class="d-inline-flex gap-2">
                                <select id="entriesPerPage" class="form-select form-select-sm border-0 bg-light fw-bold" style="width: auto;">
                                    <option value="10">10 entries</option>
                                    <option value="25">25 entries</option>
                                    <option value="50">50 entries</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-top mb-0" id="membersTable">
                            <thead class="bg-light">
                                <tr>
                                    <th class="border-0 py-3 text-muted small fw-bold text-uppercase" style="letter-spacing: 1px; width: 250px;">Name</th>
                                    <th class="border-0 py-3 text-muted small fw-bold text-uppercase d-none d-md-table-cell" style="letter-spacing: 1px; width: 170px;">Contact</th>
                                    <th class="border-0 py-3 text-muted small fw-bold text-uppercase d-none d-lg-table-cell text-center" style="letter-spacing: 1px; width: 200px;">Mastery Tracking</th>
                                    <th class="border-0 py-3 text-muted small fw-bold text-uppercase text-center" style="letter-spacing: 1px; width: 100px;">Role</th>
                                    <th class="border-0 py-3 text-muted small fw-bold text-uppercase text-end" style="letter-spacing: 1px; width: 180px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td class="py-3">
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($user['name']) ?></div>
                                        <div class="d-md-none text-muted smaller mt-1">
                                            <?= htmlspecialchars($user['phone']) ?> 
                                            <span class="mx-1">•</span> 
                                            <span class="fw-bold">Ref:</span> <?= htmlspecialchars($user['ref_id'] ?: '-') ?>
                                        </div>
                                    </td>
                                    <td class="py-3 text-muted d-none d-md-table-cell">
                                        <div class="small fw-semibold text-dark"><?= htmlspecialchars($user['phone']) ?></div>
                                        <div class="smaller text-muted text-uppercase"><?= htmlspecialchars($user['ref_id'] ?: 'No Ref') ?></div>
                                    </td>
                                    <td class="py-3 d-none d-lg-table-cell">
                                        <?php if ($user['total_quizzes'] > 0): ?>
                                            <?php 
                                                $accuracy = round(($user['total_score'] / $user['total_q']) * 100);
                                                $acc_color = ($accuracy >= 80) ? 'success' : (($accuracy >= 50) ? 'warning' : 'danger');
                                            ?>
                                            <div class="text-center">
                                                <div class="fw-bold mb-1" style="font-size: 0.85rem;"><?= $user['total_quizzes'] ?> Quizzes</div>
                                                <div class="d-flex align-items-center justify-content-center gap-2">
                                                    <div class="progress" style="height: 4px; width: 50px;">
                                                        <div class="progress-bar bg-<?= $acc_color ?>" style="width: <?= $accuracy ?>%"></div>
                                                    </div>
                                                    <span class="smaller fw-bold text-<?= $acc_color ?>"><?= $accuracy ?>%</span>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-center text-muted smaller italic">Not attempted yet</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="badge <?= $user['role'] === 'admin' ? 'bg-dark' : 'bg-light text-dark border' ?> text-uppercase px-2 py-1" style="font-size: 0.6rem; letter-spacing: 0.5px;">
                                            <?= $user['role'] ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-end">
                                        <div class="d-flex justify-content-end gap-1 gap-md-2">
                                            <a href="scores.php?user_id=<?= $user['id'] ?>" class="btn btn-sm btn-outline-dark border py-1 px-2 fw-bold small" title="View Quiz Scores">
                                                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </a>
                                            <button class="btn btn-sm btn-outline-dark border py-1 px-2 fw-bold small"
                                                    data-id="<?= $user['id'] ?>"
                                                    data-name="<?= htmlspecialchars($user['name']) ?>"
                                                    data-phone="<?= htmlspecialchars($user['phone']) ?>"
                                                    data-ref="<?= htmlspecialchars($user['ref_id'] ?: '') ?>"
                                                    data-role="<?= $user['role'] ?>"
                                                    onclick="editMember(this.dataset.id, this.dataset.name, this.dataset.phone, this.dataset.ref, this.dataset.role)"
                                                    title="Edit Member">
                                                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger border py-1 px-2 fw-bold small"
                                                    data-id="<?= $user['id'] ?>"
                                                    data-name="<?= htmlspecialchars($user['name']) ?>"
                                                    onclick="deleteMember(this.dataset.id, this.dataset.name)"
                                                    title="Delete Member">
                                                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            </button>
                                            <button class="btn btn-sm btn-light border py-1 px-2 px-md-3 fw-bold small text-uppercase"
                                                    data-id="<?= $user['id'] ?>"
                                                    data-name="<?= htmlspecialchars($user['name']) ?>"
                                                    data-phone="<?= htmlspecialchars($user['phone']) ?>"
                                                    onclick="resetPassword(this.dataset.id, this.dataset.name, this.dataset.phone)"
                                                    style="font-size: 0.6rem; letter-spacing: 0.5px;">
                                                Reset
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Footer -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-4 gap-3">
                        <div class="text-muted small fw-bold" id="paginationInfo">
                            Showing 0 to 0 of 0 entries
                        </div>
                        <nav aria-label="Table pagination">
                            <ul class="pagination pagination-sm mb-0 shadow-sm border rounded-3" id="paginationControls">
                                <!-- JS will inject pagination here -->
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Edit Member Modal -->
    <div class="modal fade" id="editMemberModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Member Information</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body py-4">
                    <form id="editMemberForm">
                        <input type="hidden" name="user_id" id="editUserId">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Full Name</label>
                            <input type="text" name="name" id="editName" class="form-control py-3 px-4 bg-light border-0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Phone Number</label>
                            <input type="tel" name="phone" id="editPhone" class="form-control py-3 px-4 bg-light border-0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Reference ID</label>
                            <input type="text" name="ref_id" id="editRefId" class="form-control py-3 px-4 bg-light border-0">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Role</label>
                            <select name="role" id="editRole" class="form-select py-3 px-4 bg-light border-0">
                                <option value="user">User (Standard)</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-dark w-100 py-3 fw-bold text-uppercase shadow-sm mt-3" style="letter-spacing: 1px;">Update Account</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Member Modal -->
    <div class="modal fade" id="addMemberModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Add New Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body py-4">
                    <form id="addMemberForm">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Full Name</label>
                            <input type="text" name="name" class="form-control py-3 px-4 bg-light border-0" placeholder="Enter name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Phone Number</label>
                            <input type="tel" name="phone" class="form-control py-3 px-4 bg-light border-0" placeholder="Enter phone number" required>
                            <div class="form-text small text-muted">This will be the default password.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Reference ID</label>
                            <input type="text" name="ref_id" class="form-control py-3 px-4 bg-light border-0" placeholder="Optional reference ID">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Role</label>
                            <select name="role" class="form-select py-3 px-4 bg-light border-0">
                                <option value="user">User (Standard)</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-dark w-100 py-3 fw-bold text-uppercase shadow-sm mt-3" style="letter-spacing: 1px;">Create Account</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div class="modal fade" id="resetModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Reset User Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body py-4">
                    <p class="text-muted mb-4 small">Set a new password for <strong id="resetUserName" class="text-dark"></strong> <span class="badge bg-secondary" id="resetUserPhone"></span>. The user will need to use this new password to sign in.</p>
                    <form id="resetPasswordForm">
                        <input type="hidden" id="resetUserId" name="user_id">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">New Password</label>
                            <div class="position-relative">
                                <input type="password" id="reset_new_password" name="new_password" class="form-control py-3 px-4 bg-light border-0 pe-5" placeholder="Enter new password" required minlength="6">
                                <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y me-2 text-muted" onclick="togglePassword('reset_new_password', this)" style="z-index: 10; padding: 0.5rem; background: transparent; border: none;">
                                    <svg style="width: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-dark w-100 py-3 fw-bold text-uppercase shadow-sm mt-3" style="letter-spacing: 1px;">Confirm Reset</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Scripts & Footer -->
    <?php include 'include/footer.php'; ?>
    <script>
        // Table Search & Pagination Logic
        const table = document.getElementById('membersTable');
        const searchInput = document.getElementById('memberSearch');
        const entriesDropdown = document.getElementById('entriesPerPage');
        const paginationControls = document.getElementById('paginationControls');
        const paginationInfo = document.getElementById('paginationInfo');

        let currentPage = 1;
        let filteredRows = [];
        const allRows = Array.from(table.tBodies[0].rows);

        function updateTable() {
            const searchTerm = searchInput.value.toLowerCase();
            const entriesPerPage = parseInt(entriesDropdown.value);

            // Filter
            filteredRows = allRows.filter(row => {
                const text = row.innerText.toLowerCase();
                return text.includes(searchTerm);
            });

            const totalEntries = filteredRows.length;
            const totalPages = Math.ceil(totalEntries / entriesPerPage);

            if (currentPage > totalPages) currentPage = Math.max(1, totalPages);

            const startIdx = (currentPage - 1) * entriesPerPage;
            const endIdx = startIdx + entriesPerPage;

            // Hide all first
            allRows.forEach(row => row.style.display = 'none');

            // Show current page rows
            filteredRows.slice(startIdx, endIdx).forEach(row => row.style.display = '');

            // Update Info
            const isMobile = window.innerWidth < 768;
            if (totalEntries > 0) {
                if (isMobile) {
                    paginationInfo.innerText = `${startIdx + 1}-${Math.min(endIdx, totalEntries)} of ${totalEntries}`;
                } else {
                    paginationInfo.innerText = `Showing ${startIdx + 1} to ${Math.min(endIdx, totalEntries)} of ${totalEntries} entries`;
                }
            } else {
                paginationInfo.innerText = isMobile ? 'No entries' : 'No matching entries found';
            }

            // Update Pagination Controls
            renderPagination(totalPages);
        }

        function renderPagination(totalPages) {
            paginationControls.innerHTML = '';
            if (totalPages <= 1) return;

            const width = window.innerWidth;
            const isMobile = width < 768;
            const isTiny = width < 400;
            const delta = isTiny ? 0 : (isMobile ? 1 : 2);

            // Previous
            addPageButton(isMobile ? '«' : 'Prev', currentPage - 1, currentPage > 1);

            // Pages
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentPage - delta && i <= currentPage + delta)) {
                    addPageButton(i, i, true, i === currentPage);
                } else if (i === currentPage - (delta + 1) || i === currentPage + (delta + 1)) {
                    const li = document.createElement('li');
                    li.className = 'page-item disabled';
                    li.innerHTML = '<span class="page-link border-0 px-1 px-md-2">...</span>';
                    paginationControls.appendChild(li);
                }
            }

            // Next
            addPageButton(isMobile ? '»' : 'Next', currentPage + 1, currentPage < totalPages);
        }

        function addPageButton(label, page, enabled, active = false) {
            const li = document.createElement('li');
            li.className = `page-item ${active ? 'active' : ''} ${!enabled ? 'disabled' : ''}`;

            const btn = document.createElement('button');
            const isMobile = window.innerWidth < 768;
            btn.className = `page-link border-0 fw-bold ${active ? 'bg-dark text-white' : 'text-muted bg-transparent'}`;
            // Adjust padding for mobile to be even more compact if needed
            if (isMobile) {
                btn.style.padding = '0.4rem 0.6rem';
                btn.style.fontSize = '0.85rem';
            }
            btn.innerText = label;

            if (enabled) {
                btn.onclick = () => {
                    currentPage = page;
                    updateTable();
                    // Scroll to top of table or container instead of page top
                    document.getElementById('membersTable').scrollIntoView({ behavior: 'smooth', block: 'start' });
                };
            }

            li.appendChild(btn);
            paginationControls.appendChild(li);
        }

        // Listeners
        searchInput.oninput = () => { currentPage = 1; updateTable(); };
        entriesDropdown.onchange = () => { currentPage = 1; updateTable(); };
        window.addEventListener('resize', updateTable);

        // Initial Load
        updateTable();

        // Previous Modal Logic (Existing)
        const resetModal = new bootstrap.Modal(document.getElementById('resetModal'));

        function resetPassword(id, name, phone) {
            document.getElementById('resetUserId').value = id;
            document.getElementById('resetUserName').innerText = name;
            document.getElementById('resetUserPhone').innerText = '(Login: ' + phone + ')';
            resetModal.show();
        }

        document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const formData = new FormData(this);
            formData.append('action', 'reset_password');

            btn.disabled = true;
            btn.innerText = 'Updating...';

            fetch('member.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    resetModal.hide();
                    this.reset();
                    location.reload(); // Quick refresh
                } else {
                    alert(data.message); // Keep error alert for now
                }
            })
            .catch(e => console.error(e))
            .finally(() => {
                btn.disabled = false;
                btn.innerText = 'Confirm Reset';
            });
        });

        // Add Member AJAX Logic
        const addMemberModal = new bootstrap.Modal(document.getElementById('addMemberModal'));
        document.getElementById('addMemberForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const formData = new FormData(this);
            formData.append('action', 'add_member');

            btn.disabled = true;
            btn.innerText = 'Adding Member...';

            fetch('member.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    addMemberModal.hide();
                    location.reload(); // Refresh immediately
                } else {
                    alert(data.message); 
                }
            })
            .catch(e => console.error(e))
            .finally(() => {
                btn.disabled = false;
                btn.innerText = 'Create Account';
            });
        });

        // Edit & Delete Logic
        const editMemberModal = new bootstrap.Modal(document.getElementById('editMemberModal'));
        function editMember(id, name, phone, ref_id, role) {
            document.getElementById('editUserId').value = id;
            document.getElementById('editName').value = name;
            document.getElementById('editPhone').value = phone;
            document.getElementById('editRefId').value = ref_id;
            document.getElementById('editRole').value = role;
            editMemberModal.show();
        }

        document.getElementById('editMemberForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const formData = new FormData(this);
            formData.append('action', 'edit_member');

            btn.disabled = true;
            btn.innerText = 'Updating...';

            fetch('member.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    editMemberModal.hide();
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(e => console.error(e))
            .finally(() => {
                btn.disabled = false;
                btn.innerText = 'Update Account';
            });
        });

        function deleteMember(id, name) {
            if (confirm(`Are you sure you want to delete member ${name}? This action cannot be undone.`)) {
                const formData = new FormData();
                formData.append('action', 'delete_member');
                formData.append('user_id', id);

                fetch('member.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(e => console.error(e));
            }
        }
    </script>
</body>
</html>

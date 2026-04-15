<?php
// profile.php (Standalone Logic)
header('Content-Type: text/html; charset=utf-8');
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require_once 'include/db.config.php';

// Fetch a random active Thirukkural for high-impact status popups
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

// Handle Unified Profile & Password Update (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $gender = $_POST['gender'] ?? null;
    $address = trim($_POST['address']);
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

        // 2. Update Profile Basics & Sync Username
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, gender = ?, username = ?, address = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $gender, $phone, $address, $_SESSION['user_id']]);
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
            echo json_encode(['status' => 'success', 'message' => 'All changes saved successfully!']);
            exit;
        }
        $success_msg = "All changes saved successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        if ($is_ajax) {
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

$page_title = "My Profile | User Portal";
$hide_auth_wrapper = true; // Enable 100% width mode
include 'views/header.php';
?>

<div class="admin-layout">
    <?php include 'include/sidebar.php'; ?>

    <main class="main-content flex-grow-1">
        <div class="container-fluid p-0">
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-dark d-lg-none p-2 rounded-3 border-0" onclick="toggleSidebar()">
                        <svg style="width: 24px; height: 24px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="h2 fw-bold text-dark mb-0">My Account</h1>
                </div>
                <a href="logout.php" class="text-muted text-decoration-none small fw-semibold">Sign Out</a>
            </div>

    <?php if ($success_msg): ?>
        <div class="alert alert-success border-0 rounded-3 mb-4 shadow-sm" role="alert">
            <?= $success_msg ?>
        </div>
    <?php endif; ?>

    <div id="ajaxResponse" class="alert border-0 rounded-3 mb-4 shadow-sm" style="display: none;" role="alert"></div>

    <div class="row g-4">
        <!-- Main Profile Container -->
        <div class="col-12">
            <!-- Top Card: Account Summary -->
            <div class="glass-pane p-4 p-md-5 mb-4 shadow-sm border-0 rounded-4 bg-white" style="border-top: 4px solid #000 !important;">
                <div class="d-flex justify-content-between align-items-center mb-5">
                    <h3 class="h4 fw-bold text-uppercase m-0" style="letter-spacing: 2px;">Account Summary</h3>
                    <button class="btn btn-dark btn-sm rounded-pill px-3 py-2 fw-bold text-uppercase" onclick="editAddressFromModal()" style="font-size: 0.7rem; letter-spacing: 1px;">
                        <svg style="width: 14px; margin-right: 6px; vertical-align: text-bottom;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                        Edit Details
                    </button>
                </div>

                <div class="row g-3 g-md-4">
                    <div class="col-6 col-md-3">
                        <label class="form-label text-muted small text-uppercase fw-bold mb-1">Full Name</label>
                        <div id="summaryName" class="fw-semibold text-dark h5 mb-0"><?= htmlspecialchars($user['name']) ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label text-muted small text-uppercase fw-bold mb-1">Phone Number</label>
                        <div id="summaryPhone" class="fw-medium text-dark h5 mb-0"><?= htmlspecialchars($user['phone']) ?></div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label text-muted small text-uppercase fw-bold mb-1">Gender</label>
                        <div id="summaryGender" class="fw-medium text-dark h5 mb-0"><?= htmlspecialchars($user['gender'] ?: '-') ?></div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label text-muted small text-uppercase fw-bold mb-1">Ref ID</label>
                        <div class="fw-bold text-dark text-uppercase h5 mb-0"><?= htmlspecialchars($user['ref_id'] ?: '-') ?></div>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label text-muted small text-uppercase fw-bold mb-1">Address</label>
                        <div id="summaryAddress" class="fw-medium text-dark h5 mb-0" title="<?= htmlspecialchars($user['address'] ?? '') ?>"><?= htmlspecialchars($user['address'] ?: '-') ?></div>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-top">
                    <button type="button" class="btn btn-outline-dark py-2 px-4 fw-bold text-uppercase rounded-3" data-bs-toggle="modal" data-bs-target="#profileModal" style="font-size: 0.75rem; letter-spacing: 1px;">
                        View Full Registration Details
                    </button>
                </div>
            </div>

            <!-- Bottom Card: Settings & Security -->
            <div id="updateProfileContainer" class="glass-pane p-4 p-md-5 bg-white shadow-sm border-0 rounded-4" style="display: none;">
                <form id="profileUpdateForm">
                    <input type="hidden" name="update_profile" value="1">

                    <div class="row g-4 mb-4">
                        <div class="col-md-4">
                            <label class="form-label text-muted small text-uppercase fw-bold mb-2">Full Name</label>
                            <input type="text" name="name" id="nameInput" class="form-control py-3 px-4 bg-light border-0" placeholder="Enter your full name" required value="<?= htmlspecialchars($user['name']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small text-uppercase fw-bold mb-2">Phone Number</label>
                            <input type="tel" name="phone" id="phoneInput" class="form-control py-3 px-4 bg-light border-0" placeholder="Enter your phone number" required value="<?= htmlspecialchars($user['phone']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small text-uppercase fw-bold mb-2">Gender</label>
                            <select name="gender" id="genderInput" class="form-select py-3 px-4 bg-light border-0" required>
                                <option value="Male" <?= $user['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= $user['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                                <option value="Other" <?= $user['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-muted small text-uppercase fw-bold mb-2">Mailing Address</label>
                        <input type="text" name="address" id="addressInput" class="form-control py-3 px-4 bg-light border-0" placeholder="Enter your full street address here..." required value="<?= htmlspecialchars($user['address'] ?? '') ?>">
                        <div class="form-text text-muted small mt-2">This address is used for all official correspondence.</div>
                    </div>

                    <div class="pt-5 mt-5 border-top">
                        <h4 class="h6 fw-bold text-uppercase text-muted mb-4" style="letter-spacing: 1px;">Security Update <small class="text-lowercase fw-normal">(Optional)</small></h4>
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label text-muted small text-uppercase fw-bold mb-2">New Password</label>
                                <div class="position-relative">
                                    <input type="password" id="new_password" name="new_password" class="form-control py-3 px-4 bg-light border-0 pe-5" placeholder="••••••••">
                                    <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y me-2 text-muted" onclick="togglePassword('new_password', this)" style="z-index: 10; padding: 0.5rem; background: transparent; border: none;">
                                        <svg style="width: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                    </button>
                                </div>
                                <div class="form-text small text-muted mt-2">Leave blank to keep current password.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small text-uppercase fw-bold mb-2">Confirm Password</label>
                                <div class="position-relative">
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control py-3 px-4 bg-light border-0 pe-5" placeholder="••••••••">
                                    <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y me-2 text-muted" onclick="togglePassword('confirm_password', this)" style="z-index: 10; padding: 0.5rem; background: transparent; border: none;">
                                        <svg style="width: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5">
                        <button type="submit" id="saveProfileBtn" class="btn btn-dark w-100 py-3 fw-bold text-uppercase shadow-sm" style="letter-spacing: 1px;">Save All Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Profile Details Modal -->
<div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 px-4 pt-4">
                <h5 class="modal-title fw-bold text-uppercase" style="letter-spacing: 1px;">Full Account Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">Full Name</label>
                            <div id="modalName" class="fw-semibold"><?= htmlspecialchars($user['name']) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">Phone Number</label>
                            <div id="modalPhone" class="fw-semibold"><?= htmlspecialchars($user['phone']) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">Gender</label>
                            <div id="modalGender" class="fw-semibold"><?= htmlspecialchars($user['gender'] ?: '-') ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">Username</label>
                            <div class="fw-semibold text-primary">@<?= htmlspecialchars($user['username']) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">Reference ID</label>
                            <div class="fw-semibold"><?= htmlspecialchars($user['ref_id'] ?: '-') ?></div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="p-3 bg-light rounded-3">
                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">Registered Address</label>
                            <div id="modalAddress" class="fw-semibold"><?= htmlspecialchars($user['address'] ?: 'Not provided') ?></div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                            <div>
                                <label class="text-muted small fw-bold text-uppercase d-block mb-1">Member Since</label>
                                <div class="fw-semibold"><?= date('F d, Y', strtotime($user['created_at'])) ?></div>
                            </div>
                            <span class="badge bg-success text-uppercase">Active Member</span>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="button" class="btn btn-dark w-100 py-3 fw-bold text-uppercase" onclick="editAddressFromModal()">
                        Edit Information
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Sidebar Toggle
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar && overlay) {
        sidebar.classList.toggle('show');
        overlay.classList.toggle('show');
    }
}

// Handle Profile Update AJAX
document.getElementById('profileUpdateForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('saveProfileBtn');
    const responseDiv = document.getElementById('ajaxResponse');
    const formData = new FormData(this);

    btn.disabled = true;
    btn.innerText = 'Saving Changes...';

    if (typeof showStatusPopup === 'function') {
        showStatusPopup('Saving Profile...', <?= json_encode($kural_text) ?>);
    }

    fetch('profile.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        responseDiv.style.display = 'block';
        responseDiv.innerText = data.message;
        responseDiv.className = 'mt-3 small fw-bold ' + (data.status === 'success' ? 'text-success' : 'text-danger');

        if(data.status === 'success') {
            // Update Summary Card dynamically
            const summaryName = document.getElementById('summaryName');
            const summaryPhone = document.getElementById('summaryPhone');
            const summaryGender = document.getElementById('summaryGender');
            const summaryAddress = document.getElementById('summaryAddress');
            if(summaryName) summaryName.innerText = formData.get('name');
            if(summaryPhone) summaryPhone.innerText = formData.get('phone');
            if(summaryGender) summaryGender.innerText = formData.get('gender') || '-';
            if(summaryAddress) {
                summaryAddress.innerText = formData.get('address') || '-';
                summaryAddress.title = formData.get('address') || '';
            }

            // Update Modal dynamically
            const modalName = document.getElementById('modalName');
            const modalPhone = document.getElementById('modalPhone');
            const modalGender = document.getElementById('modalGender');
            const modalAddress = document.getElementById('modalAddress');
            if(modalName) modalName.innerText = formData.get('name');
            if(modalPhone) modalPhone.innerText = formData.get('phone');
            if(modalGender) modalGender.innerText = formData.get('gender') || '-';
            if(modalAddress) modalAddress.innerText = formData.get('address') || 'Not provided';

            // Clear password fields if update was successful
            this.querySelector('input[name="new_password"]').value = '';
            this.querySelector('input[name="confirm_password"]').value = '';

            // Hide the container immediately
            const container = document.getElementById('updateProfileContainer');
            if (container) {
                container.style.display = 'none';
            }

            // Show success alert at the top
            responseDiv.style.display = 'block';
            responseDiv.innerText = data.message;
            responseDiv.className = 'alert alert-success border-0 rounded-3 mb-4 shadow-sm';
            
            window.scrollTo({ top: 0, behavior: 'smooth' });

            setTimeout(() => {
                responseDiv.style.display = 'none';
            }, 4000);
        } else {
            // Handle error (keep container open)
            responseDiv.style.display = 'block';
            responseDiv.innerText = data.message;
            responseDiv.className = 'alert alert-danger border-0 rounded-3 mb-4 shadow-sm';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    })
    .catch(error => {
        console.error('Error:', error);
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerText = 'Save All Changes';
    });
});

// Modal Actions
function editAddressFromModal() {
    const modalEl = document.getElementById('profileModal');
    const modal = bootstrap.Modal.getInstance(modalEl);
    if (modal) {
        modal.hide();
    }
    const container = document.getElementById('updateProfileContainer');
    if (container) {
        container.style.display = 'block';
    }
    setTimeout(() => {
        const nameInput = document.getElementById('nameInput');
        const container = document.getElementById('updateProfileContainer');
        if (nameInput && container) {
            nameInput.focus();
            container.scrollIntoView({ behavior: 'smooth', block: 'center' });
            container.classList.add('highlight-moment');
            setTimeout(() => container.classList.remove('highlight-moment'), 2000);
        }
    }, 400);
}
</script>

<?php include 'views/footer.php'; ?>

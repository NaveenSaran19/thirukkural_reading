<?php
// register.php (Standalone Logic)
header('Content-Type: text/html; charset=utf-8');
session_start();
require_once 'include/db.config.php';

// Fetch a random Thirukkural for the signup popup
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
    $kural_text = 'Setting up your profile, this will take a moment.';
}

// Handle Registration Request (AJAX supported)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $gender = $_POST['gender'] ?? null;
    $ref_id = trim($_POST['ref_id']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

    try {
        // Check username and phone
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR phone = ?");
        $stmt->execute([$username, $phone]);
        if ($stmt->fetch()) {
             throw new Exception('A member with this Username or Phone already exists!');
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, phone, gender, ref_id, username, password) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $phone, $gender, $ref_id, $username, $hashed_password]);

        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Account created successfully!', 'redirect' => 'index.php?msg=registered']);
            exit;
        }
        header("Location: index.php?msg=registered");
        exit;
    } catch (Exception $e) {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            exit;
        }
        echo "<script>alert('" . $e->getMessage() . "'); window.history.back();</script>";
        exit;
    }
}

$page_title = "Register | Join Our Community";
include 'views/header.php';
?>
<div class="text-center mb-4">
    <div class="bg-dark rounded-4 mx-auto mb-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 56px; height: 56px;">
        <svg class="text-white" style="width: 28px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
        </svg>
    </div>
    <h1 class="h2 fw-bold text-dark mb-1">Create Account</h1>
    <p class="text-muted small">Join our community today</p>
</div>

<form action="register.php" method="POST" id="registrationForm">
    <input type="hidden" name="action" value="register">

    <div class="mb-2">
        <label class="form-label text-muted small fw-bold text-uppercase mb-2" for="name">Full Name</label>
        <input type="text" id="name" name="name" class="form-control py-3 px-4 bg-light border-0" placeholder="e.g. John Doe" required>
    </div>

    <div class="row g-2 mb-2">
        <div class="col-sm-6">
            <label class="form-label text-muted small fw-bold text-uppercase mb-2" for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" class="form-control py-3 px-4 bg-light border-0" placeholder="e.g. 9876543210" required>
        </div>
        <div class="col-sm-6">
            <label class="form-label text-muted small fw-bold text-uppercase mb-2" for="gender">Gender</label>
            <select id="gender" name="gender" class="form-select py-3 px-4 bg-light border-0" required>
                <option value="" disabled selected>Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
            </select>
        </div>
    </div>

    <div class="mb-2">
        <label class="form-label text-muted small fw-bold text-uppercase mb-2" for="ref_id">Ref ID (Optional)</label>
        <input type="text" id="ref_id" name="ref_id" class="form-control py-3 px-4 bg-light border-0" placeholder="Optional Reference ID">
    </div>

    <div class="mb-3">
        <label class="form-label text-muted small fw-bold text-uppercase mb-2" for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control py-3 px-4 bg-light border-0" placeholder="Unique Username" required>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label text-muted small fw-bold text-uppercase mb-2" for="password">Password</label>
            <div class="position-relative">
                <input type="password" id="password" name="password" class="form-control py-3 px-4 bg-light border-0 pe-5" placeholder="••••••••" required>
                <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y me-2 text-muted" onclick="togglePassword('password', this)" style="z-index: 10; padding: 0.5rem; background: transparent; border: none;">
                    <svg style="width: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                </button>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label text-muted small fw-bold text-uppercase mb-2" for="confirm_password">Confirm</label>
            <div class="position-relative">
                <input type="password" id="confirm_password" name="confirm_password" class="form-control py-3 px-4 bg-light border-0 pe-5" placeholder="••••••••" required>
                <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y me-2 text-muted" onclick="togglePassword('confirm_password', this)" style="z-index: 10; padding: 0.5rem; background: transparent; border: none;">
                    <svg style="width: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                </button>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-dark w-100 py-3 fw-bold text-uppercase shadow-sm" style="letter-spacing: 1px;">Create Account</button>
</form>

<div class="text-center mt-4 pt-2 border-top">
    <span class="text-muted small">Already have an account?</span>
    <a href="index.php" class="text-dark fw-bold text-decoration-none small ms-2">Sign In</a>
</div>

<script>
    document.getElementById('registrationForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const pwd = document.getElementById('password').value;
        const confirmPwd = document.getElementById('confirm_password').value;
        const kuralText = <?= json_encode($kural_text) ?>;
        const formData = new FormData(this);

        if (pwd !== confirmPwd) {
            alert('Passwords do not match!');
            return;
        }

        fetch('register.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Immediate redirect - no popup for account creation
                window.location.href = data.redirect;
            } else {
                // Show simple alert for errors
                alert(data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert('A connection error occurred.');
        });
    });
</script>
<?php include 'views/footer.php'; ?>

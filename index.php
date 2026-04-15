<?php
// index.php (Standalone Logic)
header('Content-Type: text/html; charset=utf-8');
session_start();
require_once 'include/db.config.php';

// Handle Login Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR phone = ? OR name = ?");
    $stmt->execute([$username, $username, $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['phone'] = $user['phone'] ?? '';

        $redirect = ($user['role'] === 'admin') ? 'admin/dashboard.php' : 'dashboard.php';
        
        if ($is_ajax) {
            echo json_encode([
                'status' => 'success', 
                'redirect' => $redirect,
                'name' => $user['name']
            ]);
            exit;
        }
        header("Location: $redirect");
        exit;
    } else {
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid username or password!']);
            exit;
        }
        echo "<script>alert('Invalid username or password!'); window.location.href = 'index.php';</script>";
        exit;
    }
}

// No auto-redirect - allows reading Thirukkural even with active session

$page_title = "Login | Secure Access";

// Fetch a random active Thirukkural for the login popup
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
    $kural_text .= '<div class="text-muted small mt-2 fw-bold text-uppercase" style="letter-spacing: 1px;">— திருவள்ளுவர் / Thiruvalluvar</div>';
    $kural_text .= '</div>';
} else {
    $kural_text = 'Please wait while we verify your credentials.';
}

include 'views/header.php';
?>
<div class="text-center mb-4">
    <div class="bg-dark rounded-4 mx-auto mb-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 56px; height: 56px;">
        <svg class="text-white" style="width: 28px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
        </svg>
    </div>
    <h1 class="h2 fw-bold text-dark mb-1">Welcome Back</h1>
    <p class="text-muted small">Sign in to your member account</p>
</div>

<form id="loginForm">
    <input type="hidden" name="action" value="login">

    <div class="mb-3">
        <label class="form-label text-muted small fw-bold text-uppercase mb-2" for="username">Phone or Name</label>
        <input type="text" id="username" name="username" class="form-control py-3 px-4 bg-light border-0" placeholder="Username or Phone" required>
    </div>

    <div class="mb-3 position-relative">
        <label class="form-label text-muted small fw-bold text-uppercase mb-2" for="password">Password</label>
        <div class="position-relative">
            <input type="password" id="password" name="password" class="form-control py-3 px-4 bg-light border-0 pe-5" placeholder="••••••••" required>
            <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y me-2 text-muted" onclick="togglePassword('password', this)" style="z-index: 10; padding: 0.5rem; background: transparent; border: none;">
                <svg style="width: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
            </button>
        </div>
    </div>

    <button type="submit" class="btn btn-dark w-100 py-3 fw-bold text-uppercase shadow-sm" style="letter-spacing: 1px;">Sign In</button>
</form>

<div class="text-center mt-4 pt-2 border-top">
    <span class="text-muted small">New here?</span>
    <a href="register.php" class="text-dark fw-bold text-decoration-none small ms-2">Join for free</a>
</div>

<script>
    // Handle AJAX Login
    document.getElementById('loginForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const kuralText = <?= json_encode($kural_text) ?>;

        fetch('index.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const btn = document.querySelector('#loginForm button[type="submit"]');
                if(btn) {
                    btn.disabled = true;
                    btn.innerText = 'Verifying...';
                }
                
                // Personalized Avatar HTML (Name & Date Focus)
                const initial = data.name.charAt(0).toUpperCase();
                const today = new Date().toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                
                let personalHtml = '<div class="text-center mb-4 pb-3 border-bottom">';
                personalHtml += '    <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 shadow-sm border border-4 border-white" style="width: 80px; height: 80px; font-weight: bold; font-size: 2.5rem;">' + initial + '</div>';
                personalHtml += '    <h3 class="h4 fw-bold mb-1">' + data.name + '</h3>';
                personalHtml += '    <div class="text-muted small fw-semibold text-uppercase" style="letter-spacing: 1px;">' + today + '</div>';
                personalHtml += '</div>';
                
                // Construct Combined Content: Person + Thirukkural
                const fullContent = personalHtml + '<div class="mt-2">' + kuralText + '</div>';
                
                // Show Welcome message - stays until manual close via "X" redirect
                showStatusPopup('Welcome Back!', fullContent, 60000, data.redirect);
            } else {
                alert(data.message);
            }
        })
        .catch(err => console.error(err));
    });

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'registered'): ?>
    window.addEventListener('load', function() {
        const kTxt = <?= json_encode($kural_text) ?>;
        showStatusPopup('Welcome Aboard!', '<div class="text-center mb-4"><p class="text-muted small">Your account has been successfully created. We are thrilled to have you as part of our community. Please sign in to access your dashboard.</p></div>' + kTxt, 60000);
    });
    <?php endif; ?>
</script>

<?php include 'views/footer.php'; ?>
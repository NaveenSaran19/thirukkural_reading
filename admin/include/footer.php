    <!-- Status Popup Container -->
    <div id="statusPopupOverlay" class="status-popup-overlay">
        <div class="status-popup-card position-relative">
            <!-- Close Button -->
            <button class="status-popup-close-btn" onclick="document.getElementById('statusPopupOverlay').classList.remove('show')" title="Close">
                <svg style="width: 24px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            <div class="mb-4 text-center">
                <div class="status-popup-icon">
                    <svg style="width: 32px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div id="statusPopupMessage" class="status-popup-message">Processing...</div>
            </div>
            <div id="statusPopupSubtext" class="status-popup-subtext w-100">Please wait a moment while we process your request.</div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="../assets/js/bootstrap.bundle.min.js"></script>

    <script>
    let popupTimer = null;
    let redirectTimer = null;

    function showStatusPopup(message, htmlContent = 'Preparing your experience...', duration = 60000, redirectUrl = null) {
        const overlay = document.getElementById('statusPopupOverlay');
        const msgEl = document.getElementById('statusPopupMessage');
        const subEl = document.getElementById('statusPopupSubtext');
        const closeBtn = overlay ? overlay.querySelector('.status-popup-close-btn') : null;

        if (!overlay || !msgEl || !subEl) return;

        // Clear existing timers
        if (popupTimer) clearTimeout(popupTimer);
        if (redirectTimer) clearTimeout(redirectTimer);

        msgEl.innerText = message;
        subEl.innerHTML = htmlContent;

        // Configure close button for immediate redirect or simple close
        if (closeBtn) {
            closeBtn.style.display = 'flex'; // Show immediately
            closeBtn.onclick = function() {
                overlay.classList.remove('show');
                if (redirectUrl) {
                    window.location.href = redirectUrl;
                }
            };
        }

        overlay.classList.add('show');

        // Automatic redirect/close after duration
        popupTimer = setTimeout(() => {
            overlay.classList.remove('show');
            if (redirectUrl) window.location.href = redirectUrl;
        }, duration);
    }
    function initiateLogout() {
        const baseUrl = '../';
        fetch(baseUrl + 'include/get_random_kural.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showStatusPopup('Successfully Signed Out', data.html, 60000, baseUrl + 'logout.php');
            } else {
                window.location.href = baseUrl + 'logout.php';
            }
        })
        .catch(err => {
            console.error(err);
            window.location.href = baseUrl + 'logout.php';
        });
    }
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('svg');
        if (input.type === 'password') {
            input.type = 'text';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7 1.274-4.057-5.064-7-9.542-7 1.253 0 2.433.284 3.493.791m2.771 2.771a3 3 0 014.242 4.242m-1.213 1.213L3 3m18 18l-3.32-3.32" />';
        } else {
            input.type = 'password';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
        }
    }
    </script>

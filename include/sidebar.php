<?php
// include/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
<aside class="sidebar bg-white border-end shadow-sm" id="sidebar">
    <div class="p-4 border-bottom mb-4 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-dark rounded-3 p-2 d-grid place-items-center" style="width: 48px; height: 48px;">
                <svg class="text-white w-100 h-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
            <h2 class="h5 fw-bold text-dark m-0">User Portal</h2>
        </div>
        <button class="btn btn-light d-lg-none border-0 p-1" onclick="toggleSidebar()">
            <svg style="width: 24px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav class="px-3">
        <a href="dashboard.php" class="nav-link py-3 px-3 d-flex align-items-center rounded-3 mb-2 <?= $current_page == 'dashboard.php' ? 'active bg-light border text-dark' : 'text-muted' ?>">
            <svg style="width: 20px; margin-right: 12px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span class="fw-semibold">Dashboard</span>
        </a>
         <a href="profile.php" class="nav-link py-3 px-3 d-flex align-items-center rounded-3 mb-2 <?= $current_page == 'profile.php' ? 'active bg-light border text-dark' : 'text-muted' ?>">
            <svg style="width: 20px; margin-right: 12px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            <span class="fw-semibold">My Profile</span>
        </a>
        <a href="quiz.php" class="nav-link py-3 px-3 d-flex align-items-center rounded-3 mb-2 <?= $current_page == 'quiz.php' ? 'active bg-light border text-dark' : 'text-muted' ?>">
            <svg style="width: 20px; margin-right: 12px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            <span class="fw-semibold">Kural Quiz</span>
        </a>
        <a href="user_scores.php" class="nav-link py-3 px-3 d-flex align-items-center rounded-3 mb-2 <?= $current_page == 'user_scores.php' ? 'active bg-light border text-dark' : 'text-muted' ?>">
            <svg style="width: 20px; margin-right: 12px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-7.714 2.143L11 21l-2.286-6.857L1 12l7.714-2.143L11 3z" />
            </svg>
            <span class="fw-semibold">My Progress</span>
        </a>
    </nav>

    <div class="px-3 mt-auto mb-4 border-top pt-4">
        <a href="javascript:void(0)" onclick="initiateLogout()" class="nav-link py-3 px-3 d-flex align-items-center text-danger rounded-3 fw-bold">
            <svg style="width: 20px; margin-right: 12px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span>Logout</span>
        </a>
    </div>
</aside>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (sidebar) sidebar.classList.toggle('show');
        if (overlay) overlay.classList.toggle('show');
    }
</script>

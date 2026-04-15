<?php
// admin/scores.php
header('Content-Type: text/html; charset=utf-8');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

require_once '../include/db.config.php';

// Fetch all unique chapters from existing scores to populate the filter
$unique_chapters_stmt = $pdo->query("SELECT DISTINCT chapter FROM user_quiz_scores ORDER BY chapter ASC");
$unique_chapters = $unique_chapters_stmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch unique users for the filter dropdown
$unique_users_stmt = $pdo->query("SELECT DISTINCT u.id, u.name FROM user_quiz_scores s JOIN users u ON s.user_id = u.id ORDER BY u.name ASC");
$unique_users = $unique_users_stmt->fetchAll();

// Handle Filtering
$selected_user = $_GET['user_id'] ?? '';
$selected_chapter = $_GET['chapter'] ?? '';
$is_summary_mode = empty($selected_chapter);

// Unified Student Summary Query (Modified for Dual Mode)
if (!empty($selected_chapter)) {
    // Mode: CHAPTER DETAIL (Show everyone who took THIS chapter)
    $sql = "SELECT 
                u.id as user_id, 
                u.name as user_name, 
                u.phone as user_mobile,
                s.chapter as single_chapter,
                s.score as total_correct,
                s.total_questions as total_attempted,
                s.answers_json,
                s.created_at as last_activity
            FROM users u
            INNER JOIN user_quiz_scores s ON u.id = s.user_id
            WHERE s.chapter = :chapter";
            
    if (!empty($selected_user)) {
        $sql .= " AND u.id = :user_id";
    }
    
    $sql .= " ORDER BY last_activity DESC";
} else {
    // Mode: STUDENT SUMMARY (Show consolidated mastery)
    $sql = "SELECT 
                u.id as user_id, 
                u.name as user_name, 
                u.phone as user_mobile,
                COUNT(DISTINCT s.chapter) as chapters_completed,
                SUM(s.score) as total_correct,
                SUM(s.total_questions) as total_attempted,
                GROUP_CONCAT(CONCAT(s.chapter, '||', s.score, '||', s.total_questions) SEPARATOR ';;') as chapter_breakdown,
                (SELECT answers_json FROM user_quiz_scores WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as latest_answers_json,
                MAX(s.created_at) as last_activity
            FROM users u
            JOIN user_quiz_scores s ON u.id = s.user_id";
    if (!empty($selected_user)) {
        $sql .= " WHERE u.id = :user_id";
    }
    $sql .= " GROUP BY u.id ORDER BY last_activity DESC";
}

$stmt = $pdo->prepare($sql);
$params = [];
if (!empty($selected_chapter)) $params['chapter'] = $selected_chapter;
if (!empty($selected_user)) $params['user_id'] = $selected_user;

$stmt->execute($params);
$scores = $stmt->fetchAll();

$page_title = "User Quiz Scores | Admin Portal";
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
        <div class="container-fluid">
            <!-- Header section -->
            <div class="d-flex align-items-center justify-content-between mb-5">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-dark d-lg-none p-2 rounded-3 border-0 sidebar-toggle-btn" onclick="toggleSidebar(this)">
                        <div class="hamburger">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </button>
                    <div>
                        <h1 class="h2 fw-bold text-dark mb-0">User Quiz Scores</h1>
                        <p class="text-muted mb-0 small">Filter and monitor performance across students and chapters.</p>
                    </div>
                </div>
            </div>

            <!-- Scores Table -->
            <div class="glass-pane border-0 shadow-sm bg-white rounded-4">
                <div class="table-responsive" style="min-height: 400px;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-muted small text-uppercase fw-bold">
                            <tr>
                                <th class="ps-4 border-0 py-3" style="width: 300px;">
                                    <div class="mb-1" style="letter-spacing: 1px;">User Details</div>
                                    <select id="userFilter" class="form-select form-select-sm border-0 bg-white shadow-sm mt-1 py-1" style="font-size: 0.65rem;">
                                        <option value="">All Students</option>
                                        <?php foreach($unique_users as $uu): ?>
                                            <option value="<?= $uu['id'] ?>" <?= $selected_user == $uu['id'] ? 'selected' : '' ?>><?= htmlspecialchars($uu['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </th>
                                <th class="border-0 py-3">
                                    <div class="mb-1" style="letter-spacing: 1px;">Adhigaram / Chapter</div>
                                    <select id="chapterFilter" class="form-select form-select-sm border-0 bg-white shadow-sm mt-1 py-1" style="font-size: 0.65rem;">
                                        <option value="">All Chapters (Summary)</option>
                                        <?php foreach($unique_chapters as $uch): ?>
                                            <option value="<?= htmlspecialchars($uch) ?>" <?= $selected_chapter == $uch ? 'selected' : '' ?>><?= htmlspecialchars($uch) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </th>
                                <th class="border-0 py-3 text-center" style="letter-spacing: 1px;">Total Correct</th>
                                <th class="border-0 py-3 text-center" style="letter-spacing: 1px;">Accuracy</th>
                                <th class="border-0 py-3 text-center" style="letter-spacing: 1px;">Latest Activity</th>
                                <th class="pe-4 border-0 py-3 text-end" style="letter-spacing: 1px;">Action</th>
                            </tr>
                        </thead>
                        <tbody class="border-top-0">
                            <?php if (empty($scores)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted small fw-medium">No results found for this selection.</td>
                            </tr>
                            <?php endif; ?>
                            <?php foreach ($scores as $s): ?>
                            <?php 
                                $total_correct = $s['total_correct'];
                                $total_attempted = $s['total_attempted'];
                                $accuracy = ($total_attempted > 0) ? round(($total_correct / $total_attempted) * 100) : 0;
                                $accuracy_color = ($accuracy >= 80) ? 'success' : (($accuracy >= 50) ? 'warning' : 'danger');
                            ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center fw-bold text-dark" style="width: 40px; height: 40px; font-size: 0.8rem;">
                                            <?= strtoupper(substr($s['user_name'], 0, 2)) ?>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($s['user_name']) ?></div>
                                                <div class="text-muted smaller"><?= htmlspecialchars($s['user_mobile']) ?></div>
                                            </div>
                                            <?php if (!empty($review_data)): ?>
                                                <button class="btn btn-link p-0 text-muted hover-dark transition-all border-0" onclick='viewAnswerSheet("<?= base64_encode($review_data) ?>")' title="Quick Review">
                                                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 text-center">
                                    <?php if (!empty($selected_chapter)): ?>
                                        <div class="badge bg-light text-dark border px-3 py-2 rounded-pill font-monospace" style="font-size: 0.7rem;"><?= htmlspecialchars($s['single_chapter']) ?></div>
                                    <?php else: ?>
                                        <div class="dropdown">
                                            <button class="btn btn-dark btn-sm rounded-pill px-3 py-1 font-monospace dropdown-toggle" type="button" data-bs-toggle="dropdown" style="font-size: 0.7rem;">
                                                <?= $s['chapters_completed'] ?> Chapters
                                            </button>
                                            <ul class="dropdown-menu shadow-lg border-0 rounded-3 p-2" style="min-width: 250px; z-index: 9999;">
                                                <li class="dropdown-header small text-uppercase fw-bold text-muted border-bottom mb-2 pb-2">Chapter Breakdown</li>
                                                <?php 
                                                    $breakdown = explode(';;', $s['chapter_breakdown']);
                                                    foreach($breakdown as $item): 
                                                        list($ch_name, $ch_score, $ch_total) = explode('||', $item);
                                                ?>
                                                    <li class="p-2 mb-1 rounded-2 hover-bg-light">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="small fw-bold text-dark text-truncate me-2" style="max-width: 150px;"><?= htmlspecialchars($ch_name) ?></span>
                                                            <span class="badge bg-light text-dark border font-monospace"><?= $ch_score ?> / <?= $ch_total ?></span>
                                                        </div>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill font-monospace" style="font-size: 0.85rem;"><?= $total_correct ?> / <?= $total_attempted ?></span>
                                        <?php if (!empty($review_data)): ?>
                                            <button class="btn btn-link p-0 text-muted hover-dark transition-all border-0" onclick='viewAnswerSheet("<?= base64_encode($review_data) ?>")' title="View Session Details">
                                                <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <div class="progress" style="height: 6px; width: 60px;">
                                            <div class="progress-bar bg-<?= $accuracy_color ?>" style="width: <?= $accuracy ?>%"></div>
                                        </div>
                                        <span class="small fw-bold text-<?= $accuracy_color ?>"><?= $accuracy ?>%</span>
                                    </div>
                                </td>
                                <td class="py-3 text-center text-muted small">
                                    <?= date('d M Y, h:i A', strtotime($s['last_activity'])) ?>
                                </td>
                                <td class="pe-4 py-3 text-end">
                                    <?php 
                                        // Determine which answers_json to use
                                        $review_data = ($is_summary_mode) ? ($s['latest_answers_json'] ?? '') : ($s['answers_json'] ?? '');
                                        if (!empty($review_data)): 
                                    ?>
                                        <button class="btn btn-dark btn-sm rounded-circle p-2 shadow-sm" onclick='viewAnswerSheet("<?= base64_encode($review_data) ?>")' title="<?= $is_summary_mode ? 'Review Latest Session' : 'Review Answer Sheet' ?>">
                                            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                        </button>
                                        <?php else: ?>
                                        <div class="text-muted p-2 d-inline-block opacity-25" title="No detailed data available">
                                            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
<script>
    function updateUrl() {
        const user = document.getElementById('userFilter').value;
        const chapter = document.getElementById('chapterFilter').value;
        let url = 'scores.php?';
        if(user) url += `user_id=${user}&`;
        if(chapter) url += `chapter=${encodeURIComponent(chapter)}`;
        window.location.href = url.endsWith('&') || url.endsWith('?') ? url.slice(0, -1) : url;
    }

    document.getElementById('userFilter').addEventListener('change', updateUrl);
    document.getElementById('chapterFilter').addEventListener('change', updateUrl);
</script>
</div>

<style>
.table-hover tbody tr:hover {
    background-color: #fbfbfb !important;
}
.smaller {
    font-size: 0.75rem;
}
.hover-bg-light:hover {
    background-color: #f8f9fa;
}
.dropdown-toggle::after {
    display: none;
}
</style>
<!-- Answer Sheet Modal -->
<div class="modal fade" id="answerSheetModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold text-dark">Answer Sheet Review</h5>
                    <p class="text-muted small mb-0">Detailed student response breakdown.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="answerSheetList" class="row g-3">
                    <!-- Dynamic Answer Sheet Content -->
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function viewAnswerSheet(b64Data) {
    try {
        const jsonStr = decodeURIComponent(escape(atob(b64Data)));
        const answers = JSON.parse(jsonStr);
        const list = document.getElementById('answerSheetList');
        list.innerHTML = answers.map(r => `
            <div class="col-12">
                <div class="p-4 bg-light rounded-4 border-start border-5 border-${r.isCorrect ? 'success' : 'danger'} shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-${r.isCorrect ? 'success' : 'danger'} text-uppercase" style="font-size: 0.65rem;">Question ${r.idx} - ${r.isCorrect ? 'Correct' : 'Incorrect'}</span>
                        ${!r.isCorrect ? `<span class="badge bg-warning text-dark border">Your: ${r.userAns}</span>` : ''}
                    </div>
                    <h5 class="kural-highlight-ta mb-3" style="line-height: 1.6; font-size: 1.1rem;">
                        ${(r.qText || '').replace('____', `<span class="text-success border-bottom border-2 border-success fw-bold">${r.correctAns}</span>`).replace(/\n/g, '<br>')}
                    </h5>
                    <div class="p-3 bg-white rounded-3 small border mb-0" style="line-height: 1.5;">
                        <strong class="text-dark">Analysis:</strong> ${typeof r.analysis === 'object' ? (r.analysis.ta || r.analysis.en) : (r.analysis || 'No analysis available.')}
                    </div>
                </div>
            </div>
        `).join('');
        
        const modalEl = document.getElementById('answerSheetModal');
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    } catch(e) {
        alert("View: " + e.message);
    }
}
</script>

<?php include 'include/footer.php'; ?>

<?php
// user_scores.php
header('Content-Type: text/html; charset=utf-8');
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require_once 'include/db.config.php';

$user_id = $_SESSION['user_id'];

// Fetch individual scores for the logged-in user
$stmt = $pdo->prepare("SELECT * FROM user_quiz_scores WHERE user_id = :uid ORDER BY created_at DESC");
$stmt->execute(['uid' => $user_id]);
$scores = $stmt->fetchAll();

$page_title = "My Progress | User Portal";
$hide_auth_wrapper = true; 
include 'views/header.php';
?>

<div class="admin-layout">
    <?php include 'include/sidebar.php'; ?>

    <main class="main-content flex-grow-1">
        <div class="container-fluid py-4">
            <!-- Summary Stats -->
            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <div class="glass-pane p-4 rounded-4 shadow-sm border-0 bg-white">
                        <div class="small text-muted mb-1 fw-bold text-uppercase">Chapters Mastered</div>
                        <div class="h2 fw-bold text-dark mb-0"><?= count($scores) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <?php 
                        $total_correct = array_sum(array_column($scores, 'score'));
                        $total_q = array_sum(array_column($scores, 'total_questions'));
                        $avg = ($total_q > 0) ? round(($total_correct / $total_q) * 100) : 0;
                    ?>
                    <div class="glass-pane p-4 rounded-4 shadow-sm border-0 bg-white">
                        <div class="small text-muted mb-1 fw-bold text-uppercase">Overall Accuracy</div>
                        <div class="h2 fw-bold text-dark mb-0"><?= $avg ?>%</div>
                    </div>
                </div>
            </div>

            <!-- Detailed History -->
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h2 class="h4 fw-bold text-dark mb-1">Detailed History</h2>
                    <p class="text-muted small mb-0">Every quiz attempt you've completed.</p>
                </div>
            </div>

            <div class="glass-pane border-0 shadow-sm bg-white rounded-4 overflow-hidden mb-5">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-muted small text-uppercase fw-bold">
                            <tr>
                                <th class="ps-4 border-0 py-3">Adhigaram / Chapter</th>
                                <th class="border-0 py-3 text-center">Score</th>
                                <th class="border-0 py-3 text-center">Accuracy</th>
                                <th class="border-0 py-3 text-center">Completed On</th>
                                <th class="pe-4 border-0 py-3 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($scores)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="p-4">
                                        <div class="h5 text-muted mb-3">No quizzes attempted yet.</div>
                                        <a href="quiz.php" class="btn btn-dark px-4 py-2 rounded-pill fw-bold">Try a Quiz Now</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php foreach ($scores as $s): ?>
                            <?php 
                                $acc = ($s['total_questions'] > 0) ? round(($s['score'] / $s['total_questions']) * 100) : 0;
                                $color = ($acc >= 80) ? 'success' : (($acc >= 50) ? 'warning' : 'danger');
                            ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($s['chapter']) ?></div>
                                </td>
                                <td class="py-3 text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill font-monospace"><?= $s['score'] ?> / <?= $s['total_questions'] ?></span>
                                        <?php if (!empty($s['answers_json'])): ?>
                                            <button class="btn btn-link p-0 text-muted hover-dark transition-all border-0" onclick='viewAnswerSheet("<?= base64_encode($s['answers_json']) ?>")' title="Review Session">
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
                                            <div class="progress-bar bg-<?= $color ?>" style="width: <?= $acc ?>%"></div>
                                        </div>
                                        <span class="small fw-bold text-<?= $color ?>"><?= $acc ?>%</span>
                                    </div>
                                </td>
                                <td class="py-3 text-center text-muted small">
                                    <?= date('d M Y, h:i A', strtotime($s['created_at'])) ?>
                                </td>
                                <td class="pe-4 py-3 text-end">
                                    <?php if (!empty($s['answers_json'])): ?>
                                    <button class="btn btn-dark btn-sm rounded-circle p-2 shadow-sm" onclick='viewAnswerSheet("<?= base64_encode($s['answers_json']) ?>")' title="View Answer Sheet">
                                        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </button>
                                    <?php else: ?>
                                    <div class="text-muted p-2 d-inline-block opacity-25" title="No detailed data for old records">
                                        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
</div>

<!-- Answer Sheet Modal -->
<div class="modal fade" id="answerSheetModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold text-dark">Answer Sheet Review</h5>
                    <p class="text-muted small mb-0">Detailed breakdown of your quiz attempt.</p>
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
        alert("Review: " + e.message);
    }
}
</script>

<?php include 'views/footer.php'; ?>

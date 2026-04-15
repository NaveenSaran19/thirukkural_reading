<?php
// dashboard.php (Standalone Logic)
header('Content-Type: text/html; charset=utf-8');
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require_once 'include/db.config.php';

// Handle AJAX Request for Thirukkural
if (isset($_GET['action']) && $_GET['action'] === 'get_kural') {
    $stmt = $pdo->query("SELECT * FROM thirukkural ORDER BY RAND() LIMIT 1");
    $kural = $stmt->fetch();
    
    // Pre-format for JS to maintain consistency
    if ($kural) {
        $kural['metadata_html'] = formatKuralMetadata($kural);
        $kural['content_ta_html'] = formatKuralDisplay($kural['content_ta']);
        $kural['content_en_html'] = formatKuralDisplay($kural['content_en']);
        $kural['explanation_ta_html'] = formatExplanation($kural['explanation_ta']);
    }
    
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'data' => $kural]);
    exit;
}

// Handle AJAX Request for specific Chapter (Adhigaram)
if (isset($_GET['action']) && $_GET['action'] === 'get_chapter' && isset($_GET['chapter'])) {
    $chapter = $_GET['chapter'];
    $stmt = $pdo->prepare("SELECT * FROM thirukkural WHERE chapter = ? ORDER BY id ASC");
    $stmt->execute([$chapter]);
    $kurals = $stmt->fetchAll();
    
    foreach($kurals as &$k) {
        $k['metadata_html'] = formatKuralMetadata($k);
        $k['content_ta_html'] = formatKuralDisplay($k['content_ta']);
        $k['content_en_html'] = formatKuralDisplay($k['content_en']);
        $k['explanation_ta_html'] = formatExplanation($k['explanation_ta']);
    }
    
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'data' => $kurals]);
    exit;
}

// Fetch unique chapters for the dropdown
$chapters_stmt = $pdo->query("SELECT DISTINCT chapter FROM thirukkural ORDER BY id ASC");
$chapters = $chapters_stmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$thirukkural_stmt = $pdo->query("SELECT * FROM thirukkural ORDER BY RAND() LIMIT 1");
$random_thirukkural = $thirukkural_stmt->fetch();

// Fetch recent scores for the student's dashboard
$recent_scores_stmt = $pdo->prepare("SELECT * FROM user_quiz_scores WHERE user_id = ? ORDER BY created_at DESC LIMIT 3");
$recent_scores_stmt->execute([$_SESSION['user_id']]);
$recent_scores = $recent_scores_stmt->fetchAll();

$page_title = "Dashboard | User Portal";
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
                    <h1 class="h2 fw-bold text-dark mb-0">Welcome, <?= htmlspecialchars($user['name']) ?></h1>
                </div>
                <div class="text-muted small fw-semibold d-none d-md-block"><?= date('l, F j, Y') ?></div>
            </div>

            <!-- Dashboard Banner: Daily Inspiration -->
            <?php if ($random_thirukkural): ?>
            <div class="glass-pane p-4 p-md-5 mb-5 border-start border-dark border-4 shadow-sm position-relative overflow-hidden" style="background: #f8f9fa;">
                <div class="row align-items-center">
                    <div class="col-lg-9">
                        <h3 class="h6 fw-bold text-uppercase mb-3" style="letter-spacing: 2px; color: #666;">Daily Inspiration</h3>
                        <div id="kuralContainer" style="transition: opacity 0.3s ease;">
                            <div id="kuralMetadata"><?= formatKuralMetadata($random_thirukkural) ?></div>
                            <div id="kuralContentTa" class="kural-highlight-ta mb-2" style="font-size: 1.25rem;">
                                <?= formatKuralDisplay($random_thirukkural['content_ta']) ?>
                            </div>
                            <div id="kuralContentEn" class="kural-highlight-en <?= empty($random_thirukkural['content_en']) ? 'd-none' : '' ?>" style="font-size: 1.1rem;">
                                <?= formatKuralDisplay($random_thirukkural['content_en'] ?? '') ?>
                            </div>

                            <div id="kuralExplTa" class="expl-highlight-ta <?= empty($random_thirukkural['explanation_ta']) ? 'd-none' : '' ?>">
                                <strong>விளக்கம்:</strong> <span><?= formatExplanation($random_thirukkural['explanation_ta'] ?? '') ?></span>
                            </div>
                            <div id="kuralExplEn" class="expl-highlight-en <?= empty($random_thirukkural['explanation_en']) ? 'd-none' : '' ?>">
                                <strong>Explanation:</strong> <span><?= nl2br(htmlspecialchars($random_thirukkural['explanation_en'] ?? '')) ?></span>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="small fw-bold text-muted text-uppercase" style="letter-spacing: 1px;">— திருவள்ளுவர்</span>
                        </div>
                    </div>
                    <div class="col-lg-3 text-lg-end mt-4 mt-lg-0">
                        <button id="nextKuralBtn" class="btn btn-dark btn-sm px-4 py-2 fw-bold text-uppercase rounded-pill shadow-sm" style="letter-spacing: 1px;">
                            <svg style="width: 16px; margin-right: 8px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                            </svg>
                            Next Entry
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <!-- Recent Quiz Activity -->
            <?php if (!empty($recent_scores)): ?>
            <div class="row mb-5">
                <div class="col-12">
                    <div class="d-flex align-items-center justify-content-between mb-4 px-1">
                        <h3 class="h5 fw-bold text-dark mb-0">Recent Quiz Activity</h3>
                        <a href="user_scores.php" class="text-muted small fw-bold text-decoration-none hover-dark transition-all">View All Activity →</a>
                    </div>
                    <div class="glass-pane border-0 shadow-sm bg-white rounded-4 overflow-hidden">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light text-muted smaller text-uppercase fw-bold">
                                    <tr>
                                        <th class="ps-4 border-0 py-3">Chapter</th>
                                        <th class="border-0 py-3 text-center">Score</th>
                                        <th class="border-0 py-3 text-center">Date</th>
                                        <th class="pe-4 border-0 py-3 text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_scores as $s): ?>
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="fw-bold text-dark small"><?= htmlspecialchars($s['chapter']) ?></div>
                                        </td>
                                        <td class="py-3 text-center">
                                            <span class="badge bg-light text-dark border px-3 py-1 rounded-pill font-monospace" style="font-size: 0.7rem;"><?= $s['score'] ?> / <?= $s['total_questions'] ?></span>
                                        </td>
                                        <td class="py-3 text-center text-muted smaller">
                                            <?= date('d M, h:i A', strtotime($s['created_at'])) ?>
                                        </td>
                                        <td class="pe-4 py-3 text-end">
                                            <?php if (!empty($s['answers_json'])): ?>
                                            <button class="btn btn-dark btn-sm rounded-circle p-2 shadow-sm" onclick='viewAnswerSheet("<?= base64_encode($s['answers_json']) ?>")' title="Review Quiz">
                                                <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>


            <div class="row g-3 g-md-4">
                <div class="col-sm-6 col-xl-4">
                    <div class="glass-pane p-4 h-100 bg-white border-0 shadow-sm rounded-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="bg-light p-3 rounded-3 text-dark">
                                <svg style="width: 24px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                            </div>
                            <div>
                                <h4 class="h6 fw-bold text-uppercase mb-0" style="letter-spacing: 1px;">Account Status</h4>
                                <span class="badge bg-success text-uppercase mt-1" style="font-size: 0.6rem;">Active</span>
                            </div>
                        </div>
                        <p class="text-muted small mb-4">Your account is fully verified. You can update your details in the profile section.</p>
                        <a href="profile.php" class="btn btn-outline-dark btn-sm w-100 py-2 fw-bold text-uppercase rounded-3" style="font-size: 0.7rem; letter-spacing: 1px;">Manage Profile</a>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-4">
                    <div class="glass-pane p-4 h-100 bg-white border-0 shadow-sm rounded-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="bg-light p-3 rounded-3 text-dark">
                                <svg style="width: 24px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <div>
                                <h4 class="h6 fw-bold text-uppercase mb-0" style="letter-spacing: 1px;">Member Since</h4>
                                <div class="fw-bold text-dark mt-1"><?= date('F Y', strtotime($user['created_at'])) ?></div>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">Thank you for being a valued member of our community.</p>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-4">
                    <div class="glass-pane p-4 h-100 bg-white border-0 shadow-sm rounded-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="bg-light p-3 rounded-3 text-dark">
                                <svg style="width: 24px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                            </div>
                            <div>
                                <h4 class="h6 fw-bold text-uppercase mb-0" style="letter-spacing: 1px;">Kural Quiz</h4>
                                <div class="fw-bold text-dark mt-1">Quiz Feature</div>
                            </div>
                        </div>
                        <p class="text-muted small mb-4">Challenge your memory with random Thirukkural completions.</p>
                        <a href="quiz.php" class="btn btn-dark btn-sm w-100 py-2 fw-bold text-uppercase rounded-3" style="font-size: 0.7rem; letter-spacing: 1px;">Start Quiz Now</a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
// Handle Next Thirukkural AJAX
document.getElementById('nextKuralBtn').addEventListener('click', function() {
    const containerDiv = document.getElementById('kuralContainer');
    const contentTa = document.getElementById('kuralContentTa');
    const contentEn = document.getElementById('kuralContentEn');
    const explTa = document.getElementById('kuralExplTa');
    const explEn = document.getElementById('kuralExplEn');
    const btn = this;

    btn.disabled = true;
    containerDiv.style.opacity = '0.3';

    fetch('dashboard.php?action=get_kural')
    .then(r => r.json())
    .then(data => {
        if(data.status === 'success') {
            const kural = data.data;
            setTimeout(() => {
                document.getElementById('kuralMetadata').innerHTML = kural.metadata_html || '';
                contentTa.innerHTML = kural.content_ta_html || '';

                if (kural.content_en) {
                    contentEn.innerHTML = kural.content_en_html;
                    contentEn.classList.remove('d-none');
                } else {
                    contentEn.classList.add('d-none');
                }

                if (kural.explanation_ta) {
                    explTa.innerHTML = '<strong>விளக்கம்:</strong> <span>' + kural.explanation_ta_html + '</span>';
                    explTa.classList.remove('d-none');
                } else {
                    explTa.classList.add('d-none');
                }

                if (kural.explanation_en) {
                    explEn.innerHTML = '<strong>Explanation:</strong> <span>' + kural.explanation_en.replace(/\n/g, '<br>') + '</span>';
                    explEn.classList.remove('d-none');
                } else {
                    explEn.classList.add('d-none');
                }

                containerDiv.style.opacity = '1';
                btn.disabled = false;
            }, 200);
        }
    })
    .catch(e => {
        console.error(e);
        containerDiv.style.opacity = '1';
        btn.disabled = false;
    });
});

// Handle Adhigaram Selection
document.getElementById('chapterSelector').addEventListener('change', function() {
    const chapter = this.value;
    const resultsContainer = document.getElementById('chapterResults');
    const loader = document.getElementById('chapterLoader');
    const list = document.getElementById('kuralsList');
    const emptyState = document.getElementById('chapterEmptyState');

    if (!chapter) return;

    if (emptyState) emptyState.style.display = 'none';
    resultsContainer.style.display = 'block';
    loader.style.display = 'block';
    list.innerHTML = '';

    fetch('dashboard.php?action=get_chapter&chapter=' + encodeURIComponent(chapter))
    .then(r => r.json())
    .then(data => {
        loader.style.display = 'none';
        if (data.status === 'success') {
            // Add a "Take Quiz" button at the TOP of the list
            const quizBtnTopHtml = `
                <div class="col-12 mb-4 pb-4 border-bottom text-center">
                    <a href="quiz.php?chapter=${encodeURIComponent(chapter)}" class="btn btn-outline-dark px-5 py-3 fw-bold text-uppercase rounded-pill shadow-sm" style="letter-spacing: 1px;">
                        <svg style="width: 18px; margin-right: 10px; vertical-align: text-bottom;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                        Quiz on this Chapter
                    </a>
                </div>
            `;
            list.insertAdjacentHTML('beforeend', quizBtnTopHtml);

            data.data.forEach((kural, index) => {
                const kuralHtml = `
                    <div class="col-12">
                        <div class="p-4 bg-light rounded-4 border-0 hover-lift transition-all">
                            <div class="d-flex align-items-start gap-3 mb-3">
                                <div class="bg-dark text-white rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                    ${index + 1}
                                </div>
                                <div>
                                    <h5 class="kural-highlight-ta mb-1" style="font-size: 1.15rem; line-height: 1.5;">${kural.content_ta_html}</h5>
                                    ${kural.content_en ? `<p class="kural-highlight-en text-muted small mb-0">${kural.content_en_html}</p>` : ''}
                                </div>
                            </div>
                            <div class="ps-5">
                                <div class="expl-highlight-ta small mb-2">
                                    <strong>விளக்கம்:</strong> ${kural.explanation_ta_html}
                                </div>
                                ${kural.explanation_en ? `
                                <div class="expl-highlight-en text-muted smaller">
                                    <strong>Explanation:</strong> ${kural.explanation_en.replace(/\n/g, '<br>')}
                                </div>` : ''}
                            </div>
                        </div>
                    </div>
                `;
                list.insertAdjacentHTML('beforeend', kuralHtml);
            });
            
            // Add a "Take Quiz" button at the bottom of the list
            const quizBtnHtml = `
                <div class="col-12 mt-4 pt-4 border-top text-center">
                    <p class="text-muted small mb-3">Finished reading? Test your knowledge on this specific chapter.</p>
                    <a href="quiz.php?chapter=${encodeURIComponent(chapter)}" class="btn btn-dark px-5 py-3 fw-bold text-uppercase rounded-pill shadow-sm" style="letter-spacing: 1px;">
                        <svg style="width: 18px; margin-right: 10px; vertical-align: text-bottom;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                        Take Chapter Quiz
                    </a>
                </div>
            `;
            list.insertAdjacentHTML('beforeend', quizBtnHtml);
        }
    })
    .catch(e => {
        console.error(e);
        loader.style.display = 'none';
        alert('Failed to load chapter verses.');
    });
});
</script>

<style>
.hover-lift {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.hover-lift:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.05);
}
.transition-all {
    transition: all 0.3s ease;
}
.border-dashed {
    border: 2px dashed #eee;
}
</style>

<!-- Answer Sheet Modal -->
<div class="modal fade" id="answerSheetModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold text-dark">Answer Sheet Review</h5>
                    <p class="text-muted small mb-0">Detailed breakdown of your session.</p>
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
                <div class="p-4 bg-light rounded-4 border-start border-5 border-${r.isCorrect ? 'success' : 'danger'}">
                    <div class="d-flex justify-content-between mb-3">
                        <span class="small fw-bold text-uppercase text-${r.isCorrect ? 'success' : 'danger'}">Question ${r.idx} - ${r.isCorrect ? 'Correct' : 'Incorrect'}</span>
                        ${!r.isCorrect ? `<span class="badge bg-danger">Your Answer: ${r.userAns}</span>` : ''}
                    </div>
                    <h5 class="kural-highlight-ta mb-3" style="line-height: 1.6;">
                        ${r.qText.replace('____', `<span class="text-success border-bottom border-2 border-success fw-bold">${r.correctAns}</span>`).replace('\n', '<br>')}
                    </h5>
                    <div class="p-3 bg-white rounded-3 smaller border mb-0">
                        <strong class="text-dark">Analysis:</strong> ${typeof r.analysis === 'object' ? r.analysis.ta : r.analysis}
                    </div>
                </div>
            </div>
        `).join('');
        
        const modal = new bootstrap.Modal(document.getElementById('answerSheetModal'));
        modal.show();
    } catch(e) {
        alert("Review: " + e.message);
    }
}
</script>

<?php include 'views/footer.php'; ?>

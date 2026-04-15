<?php
// quiz.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require_once 'include/db.config.php';

// Fetch unique chapters for the dropdown
$chapters_stmt = $pdo->query("SELECT DISTINCT chapter FROM thirukkural ORDER BY id ASC");
$chapters = $chapters_stmt->fetchAll(PDO::FETCH_COLUMN);

// AJAX Handler for Chapter Data (to prevent pathing 404 errors)
if (isset($_GET['action']) && $_GET['action'] === 'get_chapter_verses' && isset($_GET['chapter'])) {
    header('Content-Type: application/json');
    try {
        $c = $_GET['chapter'];
        $s = $pdo->prepare("SELECT content_ta, content_en, explanation_ta, explanation_en FROM thirukkural WHERE chapter = ? ORDER BY id ASC");
        $s->execute([$c]);
        $k = $s->fetchAll();
        
        foreach($k as &$item) {
            $item['content_ta_html'] = str_replace("\n", '<br>', htmlspecialchars(trim($item['content_ta'])));
            $item['content_en_html'] = str_replace("\n", '<br>', htmlspecialchars(trim($item['content_en'])));
            $item['explanation_ta_html'] = str_replace("\n", '<br>', htmlspecialchars(trim($item['explanation_ta'])));
            $item['explanation_en_html'] = str_replace("\n", '<br>', htmlspecialchars(trim($item['explanation_en'])));
        }
        echo json_encode(['status' => 'success', 'data' => $k]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

$page_title = "Thirukkural Quiz | User Portal";
$hide_auth_wrapper = true; 
include 'views/header.php';
?>

<div class="admin-layout">
    <?php include 'include/sidebar.php'; ?>

    <main class="main-content flex-grow-1">
        <div class="container-fluid p-0">
            <!-- Header -->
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
                        <h1 class="h2 fw-bold text-dark mb-0">Thirukkural Quiz / திருக்குறள்</h1>
                        <p class="text-muted mb-0 small">Master any chapter or practice random verses.</p>
                    </div>
                </div>
            </div>

            <!-- Adhigaram Selection (Top) -->
            <div class="row mb-5">
                <div class="col-12">
                    <div class="glass-pane p-4 p-md-5 bg-white border-0 shadow-sm rounded-4">
                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-0 gap-3">
                            <div>
                                <h3 class="h4 fw-bold mb-1">Chapter Library</h3>
                                <p class="text-muted small mb-0">Select an Adhigaram to read and then take the mastery quiz.</p>
                            </div>
                            <div class="col-md-5">
                                <select id="unifiedChapterSelector" class="form-select py-3 px-4 bg-light border-0 fw-bold shadow-sm rounded-3">
                                    <option value="" selected>Practice Random Questions...</option>
                                    <?php foreach ($chapters as $ch): ?>
                                        <option value="<?= htmlspecialchars($ch) ?>"><?= htmlspecialchars($ch) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quiz Main Section -->
            <div class="row justify-content-center">
                <div class="col-12">
                    <!-- ONE BY ONE MODE (Random) -->
                    <div id="oneByOneQuiz" class="glass-pane border-0 shadow-sm bg-white rounded-4 p-4 p-md-5 overflow-hidden position-relative">
                        <div class="d-flex flex-column align-items-center mb-4 pb-3 border-bottom text-center">
                            <span class="badge bg-dark px-3 py-2 text-uppercase font-monospace mb-2" style="letter-spacing: 1px; font-size: 0.7rem;">Kural Practice Mode</span>
                            <div id="practiceStatus" class="small fw-bold text-muted">Awaiting selection</div>
                        </div>
                        <div id="practiceContainer" class="quiz-body min-h-300">
                             <!-- Random question load here -->
                        </div>

                        <!-- Post-Answer Analysis (Hidden Initially) -->
                        <div id="practiceAnalysis" class="mt-4 p-4 bg-light rounded-4 border border-dashed text-center" style="display: none;">
                            <div class="badge bg-dark px-3 py-1 text-uppercase font-monospace mb-3" style="font-size: 0.6rem;">Full Verse & Analysis</div>
                            <h4 id="fullKuralTa" class="fw-bold text-dark mb-2" style="line-height: 1.6;"></h4>
                            <p id="fullKuralEn" class="text-muted small mb-3 italic"></p>
                            <div class="row g-3 text-start smaller">
                                <div class="col-md-6 border-end">
                                    <div class="fw-bold text-dark mb-1">விளக்கம்:</div>
                                    <div id="fullExplTa" class="text-muted"></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="ps-md-3">
                                        <div class="fw-bold text-dark mb-1">Explanation:</div>
                                        <div id="fullExplEn" class="text-muted"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-top d-flex justify-content-between align-items-center">
                             <button type="button" class="btn btn-outline-dark px-4 py-2 fw-bold text-uppercase rounded-3" onclick="loadPracticeQuestion(activeChapter)" style="font-size: 0.75rem; letter-spacing: 1px;">
                                <svg style="width: 16px; margin-right: 8px; vertical-align: text-bottom;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                New Question
                            </button>
                            <div id="practiceScore" class="fw-bold text-dark small">Score: 0 / 0</div>
                        </div>
                    </div>

                    <!-- FULL CHAPTER QUIZ MODE (Mastery) -->
                    <div id="masteryQuiz" style="display: none;">
                        <form id="masteryQuizForm">
                            <div id="masteryQuestions" class="row g-4 justify-content-center"></div>
                            <div class="text-center mt-5 mb-5">
                                 <button type="submit" class="btn btn-dark btn-lg px-5 py-3 fw-bold text-uppercase rounded-pill shadow-lg" style="letter-spacing: 2px;">
                                    Submit Entire Quiz
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- READING LIST (Moved Below Quiz) -->
                    <div id="chapterReadContainer" class="mt-5 pt-5 border-top" style="display: none;">
                        <h3 class="h4 fw-bold mb-4">Thirukkural / திருக்குறள்</h3>
                        <div id="readingLoader" class="text-center py-5">
                            <div class="spinner-border text-dark mb-2" role="status"></div>
                            <p class="text-muted small fw-bold">Loading chapter verses...</p>
                        </div>
                        <div id="readingList" class="row g-4 mb-5"></div>
                    </div>

                    <!-- REVIEW MODE -->
                    <div id="reviewSection" style="display: none;">
                        <div class="glass-pane border-0 shadow-sm bg-white rounded-4 p-5 text-center mb-5 overflow-hidden">
                             <div id="resultCircle" class="mb-4 d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold mx-auto" style="width: 120px; height: 120px; font-size: 2.5rem; background: linear-gradient(135deg, #1a1a1a, #4a4a4a);">0/10</div>
                             <h2 class="fw-bold text-dark mb-2 h1">Quiz Results!</h2>
                             <p class="text-muted mb-4 font-monospace small">Mastery review complete.</p>
                             <button onclick="window.location.reload()" class="btn btn-outline-dark px-4 py-2 fw-bold text-uppercase rounded-pill" style="font-size: 0.75rem; letter-spacing: 1px;">Finish & Pick Another</button>
                        </div>
                        <div id="reviewList" class="row g-4"></div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Unified Scripts -->
<script>
let currentPracticeData = null;
let currentPracticeCorrect = "";
let practiceStats = { ans: 0, correct: 0 };
let activeChapter = "";
let sessionResults = [];
let masteryQuestions = [];

// Handle Selection
document.getElementById('unifiedChapterSelector').addEventListener('change', function() {
    const val = this.value;
    const readContainer = document.getElementById('chapterReadContainer');
    const oneByOne = document.getElementById('oneByOneQuiz');
    const mastery = document.getElementById('masteryQuiz');
    const review = document.getElementById('reviewSection');

    review.style.display = 'none';

    if (!val) {
        // Mode: Random Practice Across All
        activeChapter = "";
        practiceStats = { ans: 0, correct: 0 };
        sessionResults = [];
        readContainer.style.display = 'none';
        oneByOne.style.display = 'block';
        mastery.style.display = 'none';
        loadPracticeQuestion();
    } else {
        // Mode: Chapter Study
        activeChapter = val;
        readContainer.style.display = 'block';
        oneByOne.style.display = 'none'; // Keep quiz hidden initially
        
        loadReadingList(val);
    }
});

function revealChapterQuiz() {
    const oneByOne = document.getElementById('oneByOneQuiz');
    const readContainer = document.getElementById('chapterReadContainer');
    
    // Hide reference to make it a real test
    readContainer.style.display = 'none';
    
    // Reset stats for this chapter session
    practiceStats = { ans: 0, correct: 0 };
    document.getElementById('practiceScore').innerText = `Score: 0 / 10`;
    
    oneByOne.style.display = 'block';
    oneByOne.scrollIntoView({ behavior: 'smooth', block: 'start' });
    loadPracticeQuestion(activeChapter);
}

// Mode A: Kural Practice Mode
function loadPracticeQuestion(specificChapter = null) {
    const container = document.getElementById('practiceContainer');
    const status = document.getElementById('practiceStatus');
    
    container.innerHTML = `<div class="text-center py-5"><div class="spinner-border text-dark"></div></div>`;
    status.innerText = "Generating kural...";

    let fetchUrl = 'include/get_quiz_question.php';
    if (specificChapter) fetchUrl += '?chapter=' + encodeURIComponent(specificChapter);

    fetch(fetchUrl)
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            currentPracticeData = data;
            currentPracticeCorrect = data.correct_word;
            status.innerText = `Practice: ${data.metadata.chapter}`;
            document.getElementById('practiceAnalysis').style.display = 'none'; // Hide review
            renderPracticeHTML(data);
        }
    });
}

function renderPracticeHTML(data) {
    const container = document.getElementById('practiceContainer');
    let html = `
        <div class="mb-5 text-center">
            <div class="d-flex flex-wrap gap-2 mb-4 align-items-center justify-content-center">
                <div class="badge bg-light text-dark border px-3 py-2 rounded-pill font-monospace" style="font-size:0.7rem;">${data.metadata.section}</div>
            </div>
            <h3 class="fw-bold text-dark mb-5 kural-question d-flex flex-wrap align-items-center justify-content-center mx-auto" style="font-size: 1.8rem; line-height: 1.8; max-width: 600px; user-select:none;">
                ${data.question_text.replace('____', '<span class="blank">____</span>').replace('\n', '<div class="w-100"></div>')}
            </h3>
            <p class="text-muted small mb-0">Select the missing word:</p>
        </div>
        <div class="row g-3">
            ${data.options.map((opt, i) => `
                <div class="col-md-6">
                    <button class="btn btn-quiz-option shadow-sm bg-light border-0 w-100 p-4 text-start rounded-4 position-relative" 
                            onclick="checkPracticeAnswer(this, '${opt.replace(/'/g, "\\'")}')">
                        <span class="option-letter badge bg-dark me-3 rounded-3">${['A','B','C','D'][i]}</span>
                        <span class="option-text fw-bold h5 mb-0">${opt}</span>
                    </button>
                </div>
            `).join('')}
        </div>
    `;
    container.innerHTML = html;
}

function checkPracticeAnswer(btn, selection) {
    if (document.querySelector('.btn-quiz-option.answered')) return;
    const options = document.querySelectorAll('.btn-quiz-option');
    options.forEach(o => o.classList.add('answered'));

    const isCorrect = selection === currentPracticeCorrect;
    practiceStats.ans++;
    if (isCorrect) practiceStats.correct++;
    
    // Store result for final review if in chapter mode
    if (activeChapter) {
        sessionResults.push({
            idx: practiceStats.ans,
            qText: currentPracticeData.question_text,
            userAns: selection,
            correctAns: currentPracticeCorrect,
            isCorrect: isCorrect,
            analysis: currentPracticeData.analysis.ta
        });
    }

    const totalGoal = activeChapter ? 10 : '?';
    document.getElementById('practiceScore').innerText = `Score: ${practiceStats.correct} / ${practiceStats.ans === 10 && activeChapter ? '10' : totalGoal}`;

    if (isCorrect) {
        btn.classList.add('correct');
        btn.innerHTML += `<div class="position-absolute top-50 end-0 translate-middle-y me-4 text-success h2">✓</div>`;
    } else {
        btn.classList.add('incorrect');
        btn.innerHTML += `<div class="position-absolute top-50 end-0 translate-middle-y me-4 text-danger h2">✕</div>`;
        options.forEach(o => {
            if (o.querySelector('.option-text').innerText === currentPracticeCorrect) o.classList.add('correct-answer');
        });
    }

    // Reveal Full Kural Review
    showPracticeAnalysis();

    // Check if 10 questions complete for chapter mode
    if (activeChapter && practiceStats.ans >= 10) {
        finishChapterPractice();
    }
}

function finishChapterPractice() {
    // Hide the quiz card and show the final review section
    document.getElementById('oneByOneQuiz').style.display = 'none';
    showFinalReview(practiceStats.correct, sessionResults);
    
    // Final save of the session score with full answer sheet
    saveMasteryScore(activeChapter, practiceStats.correct, sessionResults);
}

function showPracticeAnalysis() {
    const box = document.getElementById('practiceAnalysis');
    const d = currentPracticeData;
    
    // Fill in the blank for the display
    const fullTextTa = d.question_text.replace('____', `<span class="text-success border-bottom border-2 border-success">${currentPracticeCorrect}</span>`).replace('\n', '<br>');
    
    document.getElementById('fullKuralTa').innerHTML = fullTextTa;
    document.getElementById('fullKuralEn').innerText = d.metadata.content_en || ''; 
    document.getElementById('fullExplTa').innerText = d.analysis.ta;
    document.getElementById('fullExplEn').innerText = d.analysis.en || '';
    
    box.style.display = 'block';
    box.classList.add('animate__animated', 'animate__fadeInUp');
}

// Mode B: Chapter Mastery
function loadReadingList(chapter) {
    const list = document.getElementById('readingList');
    const loader = document.getElementById('readingLoader');
    loader.style.display = 'block';
    list.innerHTML = '';

    const fetchUrl = `quiz.php?action=get_chapter_verses&chapter=${encodeURIComponent(chapter)}`;
    fetch(fetchUrl)
    .then(response => {
        if (!response.ok) throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        return response.json();
    })
    .then(data => {
        loader.style.display = 'none';
        if (data.status === 'success') {
            data.data.forEach((k, i) => {
                list.insertAdjacentHTML('beforeend', `
                    <div class="col-12">
                        <div class="p-4 bg-light rounded-4 border-0 hover-lift transition-all mb-3">
                            <div class="row g-4 mb-3">
                                <div class="col-md-6 border-end">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="bg-dark text-white rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px; font-size: 0.7rem;">${i+1}</div>
                                        <div>
                                            <h5 class="kural-highlight-ta mb-2" style="font-size: 1.1rem; line-height: 1.5;">${k.content_ta_html}</h5>
                                            <div class="small fw-bold text-dark mb-1">விளக்கம்:</div>
                                            <p class="text-muted smaller mb-0">${k.explanation_ta_html}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="ps-md-3">
                                        <h5 class="kural-highlight-en text-muted mb-2" style="font-size:0.95rem; line-height: 1.4;">${k.content_en_html}</h5>
                                        <div class="small fw-bold text-dark mb-1">Explanation:</div>
                                        <p class="text-muted smaller mb-0">${k.explanation_en_html}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `);
            });
            
            // Add "Take Quiz" button at the bottom of the list
            list.insertAdjacentHTML('beforeend', `
                <div class="col-12 mt-5 mb-5 text-center">
                    <div class="p-5 border-dashed rounded-4 bg-light shadow-sm">
                        <h4 class="fw-bold text-dark mb-3">Finished Reading?</h4>
                        <p class="text-muted mb-4 small">Test how much you've remembered from these 10 Kurals.</p>
                        <button onclick="revealChapterQuiz()" class="btn btn-dark btn-lg px-5 py-3 fw-bold text-uppercase rounded-pill shadow-lg" style="letter-spacing: 2px;">
                            Take the Quiz Now
                        </button>
                    </div>
                </div>
            `);
        } else {
            list.innerHTML = `<div class="col-12 text-center text-danger py-5 fw-bold font-monospace">Error: ${data.message}</div>`;
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        loader.style.display = 'none';
        list.innerHTML = `<div class="alert alert-danger p-4 rounded-4 shadow-sm">
            <h5 class="fw-bold mb-2">Communication Error</h5>
            <p class="small mb-2">The system could not retrieve the verses from the server.</p>
            <div class="bg-white p-2 rounded text-dark smaller font-monospace border mb-0">
                <strong>URL:</strong> ${fetchUrl}<br>
                <strong>Detail:</strong> ${error.message}
            </div>
        </div>`;
    });
}

function loadMasteryQuiz(chapter) {
    const container = document.getElementById('masteryQuestions');
    container.innerHTML = `<div class="col-12 text-center py-5"><div class="spinner-border text-dark"></div></div>`;

    fetch(`include/get_chapter_quiz.php?chapter=${encodeURIComponent(chapter)}`)
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            masteryQuestions = data.questions;
            renderMasteryHTML(data.questions);
        }
    });
}

function renderMasteryHTML(qs) {
    const container = document.getElementById('masteryQuestions');
    let html = "";
    qs.forEach((q, idx) => {
        html += `
            <div class="col-12">
                <div class="glass-pane border-0 shadow-sm bg-white rounded-4 p-4 p-md-5 mb-3 border-start border-4 border-dark">
                    <div class="badge bg-light text-dark border px-3 py-1 rounded-pill small mb-4">Question ${idx + 1}</div>
                    <h4 class="fw-bold text-dark mb-4 text-center kural-question" style="line-height: 1.6;">
                        ${q.question_text.replace('____', '<span class="blank">____</span>').replace('\n', '<br>')}
                    </h4>
                    <div class="row g-2">
                        ${q.options.map((opt, o_i) => `
                            <div class="col-md-6">
                                <input type="radio" class="btn-check" name="q_${idx}" id="q_${idx}_o_${o_i}" value="${opt.replace(/'/g, "\\'")}" required>
                                <label class="btn btn-quiz-option shadow-sm bg-light border-0 w-100 p-3 text-start rounded-4 h-100" for="q_${idx}_o_${o_i}">
                                    <span class="option-letter badge bg-dark me-3 rounded-3">${['A','B','C', 'D'][o_i]}</span>
                                    <span class="option-text fw-bold mb-0">${opt}</span>
                                </label>
                            </div>
                        `).join('')}
                    </div>
                </div>
            </div>
        `;
    });
    container.innerHTML = html;
}

document.getElementById('masteryQuizForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    let score = 0;
    const summary = [];

    masteryQuestions.forEach((q, i) => {
        const userAns = formData.get(`q_${i}`);
        const isCorrect = userAns === q.correct_word;
        if (isCorrect) score++;
        summary.push({ idx: i+1, qText: q.question_text, userAns, correctAns: q.correct_word, isCorrect, analysis: q.analysis });
    });

    saveMasteryScore(activeChapter, score, summary);
    showFinalReview(score, summary);
});

function saveMasteryScore(chapter, score, answers) {
    const fd = new FormData();
    fd.append('chapter', chapter);
    fd.append('score', score);
    fd.append('total', 10);
    fd.append('answers_json', JSON.stringify(answers));
    fetch('include/save_chapter_quiz.php', { method: 'POST', body: fd });
}

function showFinalReview(score, items) {
    document.getElementById('masteryQuiz').style.display = 'none';
    document.getElementById('chapterReadContainer').style.display = 'none';
    document.getElementById('reviewSection').style.display = 'block';
    
    const circle = document.getElementById('resultCircle');
    circle.innerText = `${score}/10`;
    circle.style.background = score >= 8 ? '#198754' : '#1a1a1a';

    const list = document.getElementById('reviewList');
    list.innerHTML = items.map(r => `
        <div class="col-12">
            <div class="glass-pane border-0 shadow-sm bg-white rounded-4 p-4 mb-3 border-start border-5 border-${r.isCorrect ? 'success' : 'danger'}">
                <div class="fw-bold mb-2 ${r.isCorrect ? 'text-success' : 'text-danger'}">Question ${r.idx} - ${r.isCorrect ? '✓' : '✕'}</div>
                <h5 class="text-dark mb-3">${r.qText.replace('____', `<span class='badge bg-dark'>${r.correctAns}</span>`).replace('\n', '<br>')}</h5>
                <div class="p-3 bg-light rounded smaller mb-0"><strong>Analysis:</strong> ${r.analysis}</div>
            </div>
        </div>
    `).join('');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetToPractice() {
    window.location.reload();
}

function scrollToQuiz() {
    document.getElementById('masteryQuiz').scrollIntoView({ behavior: 'smooth' });
}

// Initial Load
document.addEventListener('DOMContentLoaded', loadPracticeQuestion);
</script>

<style>
.kural-question span.blank {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 120px;
    height: 40px;
    background: #f0f0f0;
    border-radius: 8px;
    border: 2px dashed #999;
    margin: 0 10px;
    color: transparent;
    vertical-align: middle;
}
.btn-quiz-option {
    transition: all 0.2s ease;
    cursor: pointer;
    min-height: 70px;
}
.btn-check:checked + .btn-quiz-option {
    border-color: #1a1a1a !important;
    background: #e9ecef !important;
}
.btn-quiz-option.answered { cursor: default; }
.btn-quiz-option.correct { background: #d1e7dd !important; border: 2px solid #0f5132 !important; }
.btn-quiz-option.incorrect { background: #f8d7da !important; border: 2px solid #842029 !important; }
.btn-quiz-option.correct-answer { border: 2px dashed #0f5132 !important; }
.hover-lift:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
.smaller { font-size: 0.85rem; }
.border-dashed { border: 2px dashed #ccc; }
</style>

<?php include 'views/footer.php'; ?>

<?php
// admin/masterform.php (Standalone Logic)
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

$success_msg = "";
$error_msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_kural') {
            $content_ta = trim($_POST['content_ta'] ?? '');
            $content_en = trim($_POST['content_en'] ?? '');
            $explanation_ta = trim($_POST['explanation_ta'] ?? '');
            $explanation_en = trim($_POST['explanation_en'] ?? '');
            $section = !empty($_POST['section']) ? $_POST['section'] : null;
            $chapter = !empty($_POST['chapter']) ? $_POST['chapter'] : null;
            $division = !empty($_POST['division']) ? $_POST['division'] : null;
            try {
                $stmt = $pdo->prepare("INSERT INTO thirukkural (content_ta, content_en, explanation_ta, explanation_en, section, chapter, division) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$content_ta, $content_en, $explanation_ta, $explanation_en, $section, $chapter, $division])) {
                    if ($is_ajax) {
                        header('Content-Type: application/json');
                        echo json_encode(['status' => 'success', 'message' => 'Entry added successfully!']);
                        exit;
                    }
                }
            } catch (PDOException $e) {
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['status' => 'error', 'message' => 'Add failed: ' . $e->getMessage()]);
                    exit;
                }
            }
        } elseif ($_POST['action'] === 'edit_kural') {
            $id = (int)$_POST['id'];
            $content_ta = trim($_POST['content_ta'] ?? '');
            $content_en = trim($_POST['content_en'] ?? '');
            $explanation_ta = trim($_POST['explanation_ta'] ?? '');
            $explanation_en = trim($_POST['explanation_en'] ?? '');
            $section = !empty($_POST['section']) ? $_POST['section'] : null;
            $chapter = !empty($_POST['chapter']) ? $_POST['chapter'] : null;
            $division = !empty($_POST['division']) ? $_POST['division'] : null;
            try {
                $stmt = $pdo->prepare("UPDATE thirukkural SET content_ta = ?, content_en = ?, explanation_ta = ?, explanation_en = ?, section = ?, chapter = ?, division = ? WHERE id = ?");
                if ($stmt->execute([$content_ta, $content_en, $explanation_ta, $explanation_en, $section, $chapter, $division, $id])) {
                    if ($is_ajax) {
                        header('Content-Type: application/json');
                        echo json_encode(['status' => 'success', 'message' => 'Entry updated successfully!']);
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
        } elseif ($_POST['action'] === 'delete_kural') {
            $id = (int)$_POST['id'];
            try {
                $stmt = $pdo->prepare("DELETE FROM thirukkural WHERE id = ?");
                if ($stmt->execute([$id])) {
                    if ($is_ajax) {
                        header('Content-Type: application/json');
                        echo json_encode(['status' => 'success', 'message' => 'Entry deleted successfully!']);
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
}

// Fetch existing entries
$entries = $pdo->query("SELECT * FROM thirukkural ORDER BY id ASC")->fetchAll();

// Extract unique filter options and sort traditionally
$sections = array_unique(array_column($entries, 'section'));
$traditional_sections = ['அறத்துப்பால்', 'பொருட்பால்'];
usort($sections, function($a, $b) use ($traditional_sections) {
    if (!$a || !$b) return 0;
    $pos_a = array_search($a, $traditional_sections);
    $pos_b = array_search($b, $traditional_sections);
    if ($pos_a === false && $pos_b === false) return strcmp($a, $b);
    if ($pos_a === false) return 1;
    if ($pos_b === false) return -1;
    return $pos_a - $pos_b;
});

$divisions = array_unique(array_column($entries, 'division'));
// No sort() - preserves DB appearance order (Traditional)

$chapters = array_unique(array_column($entries, 'chapter'));
// No sort() - preserves DB appearance order (Traditional)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Form | Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-white">
    <div class="admin-layout">
        <?php include 'include/sidebar.php'; ?>

        <main class="main-content flex-grow-1">
            <header class="mb-4 mb-md-5 d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
                    <button class="btn btn-dark p-2 rounded-3 border-0 sidebar-toggle-btn flex-shrink-0" onclick="toggleSidebar(this)">
                        <div class="hamburger">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </button>
                    <div class="text-truncate">
                        <h1 class="h3 h2-md fw-bold text-dark mb-0 text-truncate">Master Form</h1>
                        <p class="text-muted mb-0 small d-none d-sm-block">Input configuration and daily content.</p>
                    </div>
                </div>

                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle" id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; font-weight: bold; font-size: 1.2rem;">
                            <?= strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)) ?>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2" aria-labelledby="dropdownUser">
                        <li><a class="dropdown-item fw-medium py-2" href="profile.php">Admin Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger fw-bold py-2" href="../logout.php">Logout</a></li>
                    </ul>
                </div>
            </header>

        

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger border-0 rounded-3 mb-4 shadow-sm" role="alert">
                    <?= $error_msg ?>
                </div>
            <?php endif; ?>

            <div class="container-fluid p-0">
                <div class="row g-4">
                    <div class="col-12">
                        <div class="glass-pane border-0 shadow-sm bg-white rounded-4">
                            <!-- Table Header (Synced with JSON Explorer Style) -->
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                                <div>
                                    <h3 class="h5 fw-bold text-uppercase mb-1" style="letter-spacing: 1px;">Database Master List</h3>
                                    <div class="d-flex align-items-center gap-3">
                                        <p class="text-muted small mb-0">Total: <span class="fw-bold text-dark border-bottom border-2 border-dark"><?= count($entries) ?> Thirukkural</span> | <span id="visibleCount" class="fw-bold text-primary"><?= count($entries) ?></span> showing</p>
                                        <button class="btn btn-dark btn-sm px-3 rounded-pill fw-bold shadow-sm" onclick="toggleInlineAdd()" style="font-size: 0.75rem; letter-spacing: 0.5px;">+ ADD NEW ENTRY</button>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-3">
                                    <div class="entries-selector d-flex align-items-center gap-2">
                                        <label class="text-muted small fw-bold text-uppercase" style="white-space: nowrap;">Show:</label>
                                        <select id="entriesPerPage" class="form-select form-select-sm border-0 shadow-sm bg-light fw-bold" style="width: auto; min-width: 80px;">
                                            <option value="5">5</option>
                                            <option value="10" selected>10</option>
                                            <option value="25">25</option>
                                            <option value="50">50</option>
                                            <option value="100">100</option>
                                        </select>
                                    </div>
                                    <div class="search-box position-relative">
                                        <input type="text" id="entrySearch" class="form-control rounded-pill shadow-sm bg-light" placeholder="Search entries..." style="max-width: 250px; border: 1px solid #eee; padding: 0.6rem 1.5rem; padding-left: 2.8rem;">
                                        <svg class="position-absolute translate-middle-y top-50 start-0 ms-3 text-muted" style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <!-- Instant Filters -->
                            <div class="row g-2 mb-4 mt-2">
                                <div class="col-6 col-md-4">
                                    <div class="filter-box">
                                        <label class="form-label text-muted small fw-bold text-uppercase mb-1" style="font-size: 0.65rem;">Paal (Section)</label>
                                        <select id="filterSection" class="form-select form-select-sm border-0 shadow-sm bg-light py-1" style="font-size: 0.8rem;">
                                            <option value="">All Paals</option>
                                            <?php foreach($sections as $s): if(!$s) continue;
                                                $map = ['அறத்துப்பால்' => 'Virtue', 'பொருட்பால்' => 'Wealth'];
                                                $label = (isset($map[$s]) ? htmlspecialchars($s) . " (" . $map[$s] . ")" : htmlspecialchars($s));
                                            ?>
                                                <option value="<?= htmlspecialchars($s) ?>"><?= $label ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="filter-box">
                                        <label class="form-label text-muted small fw-bold text-uppercase mb-1" style="font-size: 0.65rem;">Adhigaram (Chapter)</label>
                                        <select id="filterChapter" class="form-select form-select-sm border-0 shadow-sm bg-light py-1" style="font-size: 0.8rem;">
                                            <option value="">All Adhigarams</option>
                                            <?php foreach($chapters as $c): if(!$c) continue;
                                                $map = ['கடவுள் வாழ்த்து' => 'Praise of God', 'அவா அறுத்தல்' => 'Curbing of Desire'];
                                                $label = (isset($map[$c]) ? htmlspecialchars($c) . " (" . $map[$c] . ")" : htmlspecialchars($c));
                                            ?>
                                                <option value="<?= htmlspecialchars($c) ?>"><?= $label ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4 mt-2 mt-md-0">
                                    <div class="filter-box">
                                        <label class="form-label text-muted small fw-bold text-uppercase mb-1" style="font-size: 0.65rem;">Division (இயல்)</label>
                                        <select id="filterDivision" class="form-select form-select-sm border-0 shadow-sm bg-light py-1" style="font-size: 0.8rem;">
                                            <option value="">All Divisions</option>
                                            <?php foreach($divisions as $d): if(!$d) continue;
                                                $map = ['பாயிரவியல்' => 'Prologue', 'இல்லறவியல்' => 'Domestic', 'துறவறவியல்' => 'Asceticism', 'ஊழியல்' => 'Fate', 'அரசியல்' => 'Royalty', 'அமைச்சியல்' => 'Ministers', 'அங்கவியல்' => 'Governance', 'ஒழிபியல்' => 'Miscellaneous'];
                                                $label = (isset($map[$d]) ? htmlspecialchars($d) . " (" . $map[$d] . ")" : htmlspecialchars($d));
                                            ?>
                                                <option value="<?= htmlspecialchars($d) ?>"><?= $label ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover align-top mb-0" id="entriesTable">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="border-0 py-3 text-muted small fw-bold text-uppercase" style="width: 50px;">ID</th>
                                            <th class="border-0 py-3 text-muted small fw-bold text-uppercase" style="width: 140px;">Paal / Chap</th>
                                            <th class="border-0 py-3 text-muted small fw-bold text-uppercase d-none d-xl-table-cell" style="width: 150px;">Division</th>
                                            <th class="border-0 py-3 text-muted small fw-bold text-uppercase" style="min-width: 250px;">Verse / Translit</th>
                                            <th class="border-0 py-3 text-muted small fw-bold text-uppercase d-none d-md-table-cell" style="min-width: 300px;">Explanations</th>
                                            <th class="border-0 py-3 text-muted small fw-bold text-uppercase d-none d-lg-table-cell" style="width: 110px;">Created</th>
                                            <th class="border-0 py-3 text-muted small fw-bold text-uppercase text-end" style="width: 110px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableBodyContent">
                                        <!-- Inline Add Row (Visible only on Large Screens) -->
                                        <tr class="bg-light align-top border-bottom border-dark border-opacity-10 shadow-sm" id="inlineAddRow" style="background-color: #fcfcfc !important; display: none;">
                                            <td class="py-3 text-muted small fw-bold" style="vertical-align: middle;">NEW</td>
                                            <td class="py-3">
                                                <input type="text" id="inlineAddSection" class="form-control form-control-sm border-0 bg-white shadow-sm py-2 mb-2" placeholder="Paal">
                                                <input type="text" id="inlineAddChapter" class="form-control form-control-sm border-0 bg-white shadow-sm py-2" placeholder="Chapter">
                                            </td>
                                            <td class="py-3 d-none d-xl-table-cell">
                                                <input type="text" id="inlineAddDivision" class="form-control form-control-sm border-0 bg-white shadow-sm py-2" placeholder="Division">
                                            </td>
                                            <td class="py-3">
                                                <textarea id="inlineAddContentTa" class="form-control form-control-sm border-0 bg-white shadow-sm mb-2" placeholder="திருக்குறள் (Tamil)" rows="2" style="font-size: 0.9rem;"></textarea>
                                                <textarea id="inlineAddContentEn" class="form-control form-control-sm border-0 bg-white shadow-sm" placeholder="Transliteration / English" rows="1" style="font-size: 0.8rem;"></textarea>
                                            </td>
                                            <td class="py-3 d-none d-md-table-cell">
                                                <textarea id="inlineAddExplTa" class="form-control form-control-sm border-0 bg-white shadow-sm mb-2" placeholder="விளக்கம் (Tamil)" rows="2" style="font-size: 0.85rem;"></textarea>
                                                <textarea id="inlineAddExplEn" class="form-control form-control-sm border-0 bg-white shadow-sm" placeholder="English Explanation" rows="1" style="font-size: 0.8rem;"></textarea>
                                            </td>
                                            <td class="py-3 text-muted small text-nowrap d-none d-lg-table-cell" style="vertical-align: middle;">Just Now</td>
                                            <td class="py-3 text-end" style="vertical-align: middle;">
                                                <button class="btn btn-dark btn-sm w-100 py-2 fw-bold text-uppercase" style="letter-spacing: 1px;" onclick="addKuralInline()">Add</button>
                                            </td>
                                        </tr>
                                        <?php foreach ($entries as $entry): ?>
                                        <tr data-id="<?= $entry['id'] ?>">
                                            <td class="py-3 text-muted small fw-bold">#<?= $entry['id'] ?></td>
                                            <td class="py-3">
                                                <div class="fw-bold text-dark small mb-1"><?= htmlspecialchars($entry['section'] ?: 'Uncategorized') ?></div>
                                                <div class="text-muted smaller"><?= htmlspecialchars($entry['chapter'] ?: '-') ?></div>
                                                <div class="d-xl-none text-primary smaller mt-1"><?= htmlspecialchars($entry['division'] ?: '-') ?></div>
                                            </td>
                                            <td class="py-3 d-none d-xl-table-cell"><?= getDualLabel($entry['division'] ?: '-') ?></td>
                                            <td class="py-3 kural-entry-cell">
                                                <div class="ta-text mb-1 fw-bold text-dark" style="font-size:0.95rem; line-height:1.4;"><?= formatKuralDisplay($entry['content_ta']) ?></div>
                                                <?php if (!empty($entry['content_en'])): ?>
                                                    <div class="en-text text-muted font-monospace" style="font-size:0.75rem; line-height:1.3; border-left: 2px solid #f0f0f0; padding-left: 8px; margin-top: 4px;"><?= formatKuralDisplay($entry['content_en']) ?></div>
                                                <?php endif; ?>
                                                <div class="d-md-none mt-2">
                                                    <button class="btn btn-link p-0 text-primary small fw-bold text-decoration-none" onclick="this.nextElementSibling.classList.toggle('d-none')">View Explanation ↓</button>
                                                    <div class="d-none mt-2 bg-light p-2 rounded small">
                                                        <div class="ta-text mb-1"><?= formatExplanation($entry['explanation_ta'] ?? '-') ?></div>
                                                        <div class="en-text italic"><?= htmlspecialchars($entry['explanation_en'] ?? '') ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 kural-expl-cell d-none d-md-table-cell" style="max-width: 400px;">
                                                <div class="ta-text mb-2" style="font-size:0.85rem; line-height:1.5; color: #333;"><?= formatExplanation($entry['explanation_ta'] ?? '-') ?></div>
                                                <?php if (!empty($entry['explanation_en'])): ?>
                                                    <div class="en-text text-muted italic" style="font-size:0.75rem; border-top:1px solid #f8f8f8; padding-top:8px; margin-top:8px;"><b>English:</b> <?= htmlspecialchars($entry['explanation_en']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3 text-muted small text-nowrap d-none d-lg-table-cell">
                                                <?= date('M d, Y', strtotime($entry['created_at'])) ?>
                                            </td>
                                            <td class="py-3 text-end">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <button class="btn btn-sm btn-outline-dark border py-1 px-2"
                                                            data-id="<?= $entry['id'] ?>"
                                                            data-content_ta="<?= htmlspecialchars($entry['content_ta']) ?>"
                                                            data-content_en="<?= htmlspecialchars($entry['content_en'] ?? '') ?>"
                                                            data-explanation_ta="<?= htmlspecialchars($entry['explanation_ta'] ?? '') ?>"
                                                            data-explanation_en="<?= htmlspecialchars($entry['explanation_en'] ?? '') ?>"
                                                            data-section="<?= htmlspecialchars($entry['section'] ?: '') ?>"
                                                            data-chapter="<?= htmlspecialchars($entry['chapter'] ?: '') ?>"
                                                            data-division="<?= htmlspecialchars($entry['division'] ?: '') ?>"
                                                            onclick="editKural(this.dataset.id, this.dataset.content_ta, this.dataset.content_en, this.dataset.explanation_ta, this.dataset.explanation_en, this.dataset.section, this.dataset.chapter, this.dataset.division)"
                                                            title="Edit Entry">
                                                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger border py-1 px-2"
                                                            onclick="if(confirm('Are you sure you want to delete this entry?')) { showStatusPopup('Deleting Entry...', <?= htmlspecialchars(json_encode($kural_text), ENT_QUOTES, 'UTF-8') ?>); deleteKural(<?= $entry['id'] ?>); }"
                                                            title="Delete Entry">
                                                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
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

                            <hr class="my-5 opacity-5">
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Edit Kural Modal -->
    <div class="modal fade" id="editKuralModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Thirukkural Entry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body py-4">
                    <form id="editKuralForm">
                        <input type="hidden" name="id" id="editKuralId">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold text-uppercase">Paal (Section)</label>
                                <select name="section" id="editKuralSection" class="form-select bg-light border-0 py-3">
                                    <option value="">Select Paal</option>
                                    <option value="அறத்துப்பால்">அறத்துப்பால்</option>
                                    <option value="பொருட்பால்">பொருட்பால்</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold text-uppercase">Adhigaram (Chapter)</label>
                                <input type="text" name="chapter" id="editKuralChapter" class="form-control bg-light border-0 py-3" placeholder="Enter Adhigaram Name or Number">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Division (இயல்)</label>
                            <input type="text" name="division" id="editKuralDivision" class="form-control bg-light border-0 py-3" placeholder="Enter Division Name (e.g., பாயிரவியல்)">
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold text-uppercase">Thirukkural (Tamil)</label>
                                <textarea name="content_ta" id="editKuralContentTa" rows="3" class="form-control bg-light border-0 py-3 px-4" required style="resize: none; line-height: 1.6;"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold text-uppercase">Thirukkural (English)</label>
                                <textarea name="content_en" id="editKuralContentEn" rows="3" class="form-control bg-light border-0 py-3 px-4" style="resize: none; line-height: 1.6;"></textarea>
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold text-uppercase">Explanation (Tamil)</label>
                                <textarea name="explanation_ta" id="editKuralExplTa" rows="3" class="form-control bg-light border-0 py-3 px-4" style="resize: none; line-height: 1.6;"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold text-uppercase">Explanation (English)</label>
                                <textarea name="explanation_en" id="editKuralExplEn" rows="3" class="form-control bg-light border-0 py-3 px-4" style="resize: none; line-height: 1.6;"></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-dark w-100 py-3 fw-bold text-uppercase shadow-sm mt-3" style="letter-spacing: 1px;" onclick="showStatusPopup('Saving Changes...', <?= htmlspecialchars(json_encode($kural_text), ENT_QUOTES, 'UTF-8') ?>)">Save Changes</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Scripts & Footer -->
    <?php include 'include/footer.php'; ?>
    <script>
        // Table Search & Pagination Logic
        const table = document.getElementById('entriesTable');
        const searchInput = document.getElementById('entrySearch');
        const entriesDropdown = document.getElementById('entriesPerPage');
        const paginationControls = document.getElementById('paginationControls');
        const paginationInfo = document.getElementById('paginationInfo');

        let currentPage = 1;
        let filteredRows = [];
        const allRows = Array.from(table.tBodies[0].rows);

        const filterChapter = document.getElementById('filterChapter');
        const filterSection = document.getElementById('filterSection');
        const filterDivision = document.getElementById('filterDivision');

        function updateTable() {
            const searchTerm = searchInput.value.toLowerCase().trim();
            const chapterVal = filterChapter.value.toLowerCase().trim();
            const sectionVal = filterSection.value.toLowerCase().trim();
            const divisionVal = filterDivision.value.toLowerCase().trim();
            const entriesPerPage = parseInt(entriesDropdown.value);

            // Filter
            filteredRows = allRows.filter(row => {
                const text = row.innerText.toLowerCase();
                // Column Indices: 0:ID, 1:Paal/Chap, 2:Division, 3:Verse, 4:Expl, 5:Date, 6:Actions
                const colSection = row.cells[1].innerText.toLowerCase();
                const colChapter = row.cells[1].innerText.toLowerCase(); // Chapter is in the same cell as section
                const colDivision = row.cells[2].innerText.toLowerCase();

                const matchesSearch = text.includes(searchTerm);
                const matchesSection = !sectionVal || colSection.includes(sectionVal);
                const matchesChapter = !chapterVal || colChapter.includes(chapterVal);
                const matchesDivision = !divisionVal || colDivision.includes(divisionVal);

                return matchesSearch && matchesSection && matchesChapter && matchesDivision;
            });

            const totalEntries = filteredRows.length;
            const totalPages = Math.ceil(totalEntries / entriesPerPage);

            // Update Counter (Sync with JSON style)
            const visibleCountSpan = document.getElementById('visibleCount');
            if(visibleCountSpan) visibleCountSpan.textContent = totalEntries;

            if (currentPage > totalPages) currentPage = Math.max(1, totalPages);

            const startIdx = (currentPage - 1) * entriesPerPage;
            const endIdx = startIdx + entriesPerPage;

            // Hide all first
            allRows.forEach(row => row.style.display = 'none');

            // Show current page rows
            filteredRows.slice(startIdx, endIdx).forEach(row => row.style.display = '');

            // Update Info
            const isMobile = window.innerWidth < 768;
            if (isMobile) {
                paginationInfo.innerText = totalEntries > 0
                    ? `${startIdx + 1}-${Math.min(endIdx, totalEntries)} of ${totalEntries}`
                    : 'No entries';
            } else {
                paginationInfo.innerText = totalEntries > 0
                    ? `Showing ${startIdx + 1} to ${Math.min(endIdx, totalEntries)} of ${totalEntries} entries`
                    : 'No matching entries found';
            }

            renderPagination(totalPages);
        }

        function renderPagination(totalPages) {
            paginationControls.innerHTML = '';
            if (totalPages <= 1) return;

            const width = window.innerWidth;
            const isTiny = width < 400;
            const isMobile = width < 768;

            // delta 0 for tiny, 1 for mobile, 2 for desktop
            const delta = isTiny ? 0 : (isMobile ? 1 : 2);

            addPageButton(isMobile ? '«' : 'Prev', currentPage - 1, currentPage > 1);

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
            addPageButton(isMobile ? '»' : 'Next', currentPage + 1, currentPage < totalPages);
        }

        function addPageButton(label, page, enabled, active = false) {
            const li = document.createElement('li');
            li.className = `page-item ${active ? 'active' : ''} ${!enabled ? 'disabled' : ''}`;
            const btn = document.createElement('button');
            const isMobile = window.innerWidth < 768;
            btn.className = `page-link border-0 fw-bold ${active ? 'bg-dark text-white' : 'text-muted bg-transparent'}`;
            if (isMobile) {
                btn.style.padding = '0.4rem 0.6rem';
                btn.style.fontSize = '0.85rem';
            }
            btn.innerText = label;
            if (enabled) {
                btn.onclick = () => {
                    currentPage = page;
                    updateTable();
                    document.getElementById('entriesTable').scrollIntoView({ behavior: 'smooth', block: 'start' });
                };
            }
            li.appendChild(btn);
            paginationControls.appendChild(li);
        }

        searchInput.oninput = () => { currentPage = 1; updateTable(); };
        entriesDropdown.onchange = () => { currentPage = 1; updateTable(); };
        filterChapter.onchange = () => { currentPage = 1; updateTable(); };
        filterSection.onchange = () => { currentPage = 1; updateTable(); };
        filterDivision.onchange = () => { currentPage = 1; updateTable(); };

        window.addEventListener('resize', updateTable);
        updateTable();

        // Edit & Delete Logic
        const editKuralModal = new bootstrap.Modal(document.getElementById('editKuralModal'));
        function editKural(id, content_ta, content_en, explanation_ta, explanation_en, section, chapter, division) {
            document.getElementById('editKuralId').value = id;
            document.getElementById('editKuralContentTa').value = content_ta || '';
            document.getElementById('editKuralContentEn').value = content_en || '';
            document.getElementById('editKuralExplTa').value = explanation_ta || '';
            document.getElementById('editKuralExplEn').value = explanation_en || '';
            document.getElementById('editKuralSection').value = section || '';
            document.getElementById('editKuralChapter').value = chapter || '';
            document.getElementById('editKuralDivision').value = division || '';
            editKuralModal.show();
        }

        document.getElementById('editKuralForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const formData = new FormData(this);
            formData.append('action', 'edit_kural');

            btn.disabled = true;
            btn.innerText = 'Saving...';

            fetch('masterform.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                alert(data.message);
                if (data.status === 'success') {
                    editKuralModal.hide();
                    location.reload();
                }
            })
            .catch(e => console.error(e))
            .finally(() => {
                btn.disabled = false;
                btn.innerText = 'Save Changes';
            });
        });

        function deleteKural(id) {
            const formData = new FormData();
            formData.append('action', 'delete_kural');
            formData.append('id', id);

            fetch('masterform.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                alert(data.message);
                if (data.status === 'success') {
                    location.reload();
                }
            })
            .catch(e => console.error(e));
        }

        function addKuralInline() {
            const formData = new FormData();
            formData.append('action', 'add_kural');
            formData.append('section', document.getElementById('inlineAddSection').value.trim());
            formData.append('chapter', document.getElementById('inlineAddChapter').value.trim());
            formData.append('division', document.getElementById('inlineAddDivision').value.trim());
            formData.append('content_ta', document.getElementById('inlineAddContentTa').value.trim());
            formData.append('content_en', document.getElementById('inlineAddContentEn').value.trim());
            formData.append('explanation_ta', document.getElementById('inlineAddExplTa').value.trim());
            formData.append('explanation_en', document.getElementById('inlineAddExplEn').value.trim());

            if (!formData.get('content_ta')) {
                alert('Please enter the Thirukkural text in Tamil.');
                return;
            }

            if (typeof showStatusPopup === 'function') {
                showStatusPopup('Saving New Entry...', <?= json_encode($kural_text) ?>);
            }

            fetch('masterform.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    setTimeout(() => location.reload(), 1500);
                } else {
                    alert(data.message);
                }
            })
            .catch(e => console.error(e));
        }

        function toggleInlineAdd() {
            const row = document.getElementById('inlineAddRow');
            if (row.style.display === 'none') {
                row.style.display = 'table-row';
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                row.style.display = 'none';
            }
        }
    </script>
</body>
</html>

<?php
// include/get_random_kural.php
session_start();
require_once 'db.config.php';

$stmt = $pdo->query("SELECT * FROM thirukkural ORDER BY RAND() LIMIT 1");
$random_kural = $stmt->fetch();

if ($random_kural) {
    $user_name = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Member';
    $initial = strtoupper(substr($user_name, 0, 1));
    $role = $_SESSION['role'] ?? 'User';
    
    $kural_text = '<div class="text-center mb-4 pb-4 border-bottom">';
    $kural_text .= '    <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 shadow-sm border border-4 border-white" style="width: 80px; height: 80px; font-weight: bold; font-size: 2.5rem; text-shadow: 0 2px 4px rgba(0,0,0,0.2);">' . $initial . '</div>';
    $kural_text .= '    <h3 class="h4 fw-bold mb-0">' . htmlspecialchars($user_name) . '</h3>';
    $kural_text .= '</div>';
    
    $kural_text .= '<div class="text-start w-100 mt-2">';
    $kural_text .= formatKuralMetadata($random_kural);
    $kural_text .= '<div class="kural-highlight-ta mb-2" style="font-size: 1.4rem; line-height: 1.4;">' . formatKuralDisplay($random_kural['content_ta']) . '</div>';
    if (!empty($random_kural['content_en'])) {
        $kural_text .= '<div class="kural-highlight-en mb-3" style="font-size: 1.1rem; line-height: 1.4;">' . formatKuralDisplay($random_kural['content_en']) . '</div>';
    }
    if (!empty($random_kural['explanation_ta'])) {
        $kural_text .= '<div class="expl-highlight-ta mb-2" style="font-size: 1rem; line-height: 1.5;"><strong>விளக்கம்:</strong> ' . formatExplanation($random_kural['explanation_ta']) . '</div>';
    }
    if (!empty($random_kural['explanation_en'])) {
        $kural_text .= '<div class="expl-highlight-en mb-3" style="font-size: 0.95rem; line-height: 1.5;"><strong>Explanation:</strong> ' . nl2br(htmlspecialchars($random_kural['explanation_en'])) . '</div>';
    }
    $kural_text .= '<div class="text-muted small mt-2 fw-bold text-uppercase" style="letter-spacing: 1px;">— திருவள்ளுவர் / Thiruvalluvar</div>';
    $kural_text .= '</div>';

    echo json_encode(['status' => 'success', 'html' => $kural_text, 'user_name' => $user_name]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'No entries found.']);
}
exit;
?>

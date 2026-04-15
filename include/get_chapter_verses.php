<?php
@session_start();
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

require_once 'db.config.php';

function formatKuralDisplay($content) {
    if (!$content) return '';
    return str_replace("\n", '<br>', htmlspecialchars(trim($content)));
}

if (isset($_GET['chapter'])) {
    $chapter = $_GET['chapter'];
    try {
        $stmt = $pdo->prepare("SELECT content_ta, content_en, explanation_ta, explanation_en FROM thirukkural WHERE chapter = ? ORDER BY id ASC");
        $stmt->execute([$chapter]);
        $kurals = $stmt->fetchAll();
        
        foreach($kurals as &$k) {
            $k['content_ta_html'] = formatKuralDisplay($k['content_ta']);
            $k['content_en_html'] = formatKuralDisplay($k['content_en']);
            $k['explanation_ta_html'] = formatKuralDisplay($k['explanation_ta']);
            $k['explanation_en_html'] = formatKuralDisplay($k['explanation_en']);
        }
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'data' => $kurals]);
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
?>

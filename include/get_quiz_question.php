<?php
// include/get_quiz_question.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

require_once 'db.config.php';

try {
    // If a specific chapter is requested, fetch all 10 kurals from that chapter
    $limit = 10;
    if (isset($_GET['chapter'])) {
        $chapter = $_GET['chapter'];
        $index = isset($_GET['index']) ? (int)$_GET['index'] : null;

        if ($index !== null) {
            // Fetch ONE specific thirukkural by offset (0-9)
            $stmt = $pdo->prepare("SELECT content_ta, content_en, explanation_ta, explanation_en, section, division, chapter FROM thirukkural WHERE chapter = ? ORDER BY id ASC LIMIT 1 OFFSET ?");
            $stmt->execute([$chapter, $index]);
            $all_kurals = $stmt->fetchAll();
        } else {
            $stmt = $pdo->prepare("SELECT content_ta, content_en, explanation_ta, explanation_en, section, division, chapter FROM thirukkural WHERE chapter = ? ORDER BY id ASC");
            $stmt->execute([$chapter]);
            $all_kurals = $stmt->fetchAll();
        }
    } else {
        // Fallback: Fetch 10 random kurals for general quiz
        $stmt = $pdo->query("SELECT content_ta, content_en, explanation_ta, explanation_en, section, division, chapter FROM thirukkural ORDER BY RAND() LIMIT 10");
        $all_kurals = $stmt->fetchAll();
    }
    
    if (count($all_kurals) < 1) {
        throw new Exception("No kurals found for this selection.");
    }

    // Pick 1 for the main kural
    $main_kural = $all_kurals[rand(0, count($all_kurals) - 1)];
    $raw_content = trim($main_kural['content_ta']);
    
    // Normalize spaces and split into words
    // preg_split with \s+ handles multiple spaces and newlines
    $words = preg_split('/\s+/u', $raw_content);
    
    if (count($words) < 7) {
        // Fallback or skip if kural is formatted strangely
        // Most kurals are 7 words. If this one isn't, just pick another in a loop or handle it.
        // For simplicity, we'll just use what we have.
    }

    // Pick a random word to hide (between 0 and length-1)
    $hidden_idx = rand(0, count($words) - 1);
    $correct_word = trim($words[$hidden_idx], ".,;!?"); // Clean punctuation
    $display_words = $words;
    $display_words[$hidden_idx] = "____"; 

    // Construct Question Text (Preserving 4/3 structure if possible)
    // Actually, simple space joining is fine as the UI handles line breaks.
    // Let's re-insert newlines using a simple rule: word 4 gets a newline if count > 4.
    $question_text = "";
    for($i=0; $i<count($display_words); $i++) {
        $question_text .= $display_words[$i] . " ";
        if ($i === 3) $question_text .= "\n";
    }
    $question_text = trim($question_text);

    // Generate Options
    $options = [$correct_word];
    $pool_idx = 1;

    while (count($options) < 4 && $pool_idx < count($all_kurals)) {
        $distractor_words = preg_split('/\s+/u', trim($all_kurals[$pool_idx]['content_ta']));
        $distractor = trim($distractor_words[rand(0, count($distractor_words)-1)], ".,;!?");
        
        // Ensure no duplicates
        if (!in_array($distractor, $options) && !empty($distractor)) {
            $options[] = $distractor;
        }
        $pool_idx++;
    }

    // Safety: if we didn't get enough unique distractors
    while(count($options) < 4) {
        $options[] = "கடவுள்"; // Hardcoded backup distractors
        $options = array_unique($options);
        if(count($options) >= 4) break;
        $options[] = "அன்பு";
        $options = array_unique($options);
        if(count($options) >= 4) break;
        $options[] = "அறம்";
        $options = array_unique($options);
    }

    shuffle($options);

    echo json_encode([
        'status' => 'success',
        'question_text' => $question_text,
        'correct_word' => $correct_word,
        'options' => $options,
        'metadata' => [
            'section' => $main_kural['section'],
            'chapter' => $main_kural['chapter']
        ],
        'analysis' => [
            'ta' => $main_kural['explanation_ta'],
            'en' => $main_kural['explanation_en']
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
exit;
?>

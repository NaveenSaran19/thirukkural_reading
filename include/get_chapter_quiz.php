<?php
// include/get_chapter_quiz.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

require_once 'db.config.php';

if (!isset($_GET['chapter'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Chapter required']);
    exit;
}

$chapter = $_GET['chapter'];

try {
    // Fetch all 10 Kurals for the chapter
    $stmt = $pdo->prepare("SELECT id, content_ta, content_en, explanation_ta, explanation_en, section FROM thirukkural WHERE chapter = ? ORDER BY id ASC");
    $stmt->execute([$chapter]);
    $kurals = $stmt->fetchAll();

    if (count($kurals) == 0) {
        throw new Exception("No verses found for this chapter.");
    }

    $questions = [];
    
    // Generate MCQ for each Kural
    foreach ($kurals as $k) {
        $raw_content = trim($k['content_ta']);
        $words = preg_split('/\s+/u', $raw_content);
        
        // Pick a random word to hide (ensure it's not empty)
        $hidden_idx = rand(0, count($words) - 1);
        $correct_word = trim($words[$hidden_idx], ".,;!?");
        
        $question_text = "";
        for($i=0; $i<count($words); $i++) {
            if ($i === $hidden_idx) {
                $question_text .= "____ ";
            } else {
                $question_text .= $words[$i] . " ";
            }
            if ($i === 3) $question_text .= "\n";
        }
        
        // Generate options: 1 correct + 3 random distractors from other kurals in chapter if possible
        $options = [$correct_word];
        
        // Create a pool of all words in the chapter to use as distractors
        $full_chapter_words = [];
        foreach($kurals as $pk) {
            $pk_words = preg_split('/\s+/u', trim($pk['content_ta']));
            foreach($pk_words as $w) {
                $clean_w = trim($w, ".,;!?");
                if (!empty($clean_w)) $full_chapter_words[] = $clean_w;
            }
        }
        $full_chapter_words = array_unique($full_chapter_words);
        
        while (count($options) < 4) {
            $rand_w = $full_chapter_words[array_rand($full_chapter_words)];
            if (!in_array($rand_w, $options)) {
                $options[] = $rand_w;
            }
        }
        shuffle($options);

        $questions[] = [
            'kural_id' => $k['id'],
            'question_text' => trim($question_text),
            'correct_word' => $correct_word,
            'options' => $options,
            'analysis' => [
                'ta' => $k['explanation_ta'],
                'en' => $k['explanation_en']
            ]
        ];
    }

    echo json_encode([
        'status' => 'success',
        'chapter' => $chapter,
        'section' => $kurals[0]['section'],
        'questions' => $questions
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
exit;

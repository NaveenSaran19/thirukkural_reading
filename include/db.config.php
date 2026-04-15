<?php
// db.config.php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'user_system';

try {
    $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);
} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}

/**
 * Helper to format Tamil/English dual labels for Metadata categories
 */
function getDualLabel($text) {
    if (!$text || $text === '-') return '-';
    
    $clean = trim($text);
    $mapping = [
        // Paals (Sections)
        'அறத்துப்பால்' => '(Araththuppaal - Virtue)',
        'பொருட்பால்' => '(Porutpaal - Wealth)',
        
        // Divisions (Iyals)
        'பாயிரவியல்' => '(Paayiraviyal - Prologue)',
        'இல்லறவியல்' => '(Illaraviyal - Domestic)',
        'துறவறவியல்' => '(Thuravaraviyal - Asceticism)',
        'ஊழியல்' => '(Oozhiyal - Fate)',
        'அரசியல்' => '(Arasiyal - Royalty)',
        'அமைச்சியல்' => '(Amaichchiyal - Ministers)',
        'அங்கவியல்' => '(Angaviyal - Governance)',
        'ஒழிபியல்' => '(Ozhiviyal - Miscellaneous)',

        // Adhigarams (Chapters)
        'கடவுள் வாழ்த்து' => '(Kadavul Vaazhththu - Praise of God)',
        'அவா அறுத்தல்' => '(Avaa Aruththal - Curbing of Desire)'
    ];

    $english = $mapping[$clean] ?? '';
    
    if ($english) {
        return '<div class="fw-bold text-dark" style="font-size:0.92rem; line-height:1.2;">' . htmlspecialchars($clean) . '</div>' . 
               '<div class="text-muted small mt-1" style="font-size:0.7rem; line-height:1.2;">' . htmlspecialchars($english) . '</div>';
    }
    
    // Fallback if no mapping exists
    return '<div class="fw-bold text-dark" style="font-size:0.92rem;">' . htmlspecialchars($clean) . '</div>';
}

/**
 * Formatting for Thirukkural verse structure (Handles 4+3 layout)
 */
function formatKuralDisplay($text) {
    if (!$text) return '-';
    // 1. Normalize line breaks and tabs
    $text = preg_replace('/\R\s+/u', "\n", trim($text)); 
    // 2. Normalize multiple horizontal spaces
    $text = preg_replace('/[ \t]+/u', ' ', $text);
    return nl2br(htmlspecialchars($text));
}

/**
 * Helper to format Tamil explanations with bold author names
 */
function formatExplanation($text) {
    if (!$text) return '-';
    // 1. Escape HTML
    $text = htmlspecialchars($text);
    
    // 2. Bold specific author names/labels
    $authors = [
        'சாலமன் பாப்பையா:' => '<b>சாலமன் பாப்பையா:</b>',
        'சாலமன் பாப்பையா' => '<b>சாலமன் பாப்பையா</b>',
        'மு.வ :' => '<b>மு.வ :</b>',
        'மு.வ:' => '<b>மு.வ:</b>'
    ];
    
    foreach ($authors as $search => $replace) {
        // Only replace if not already wrapped in <b> (if previous replace wasசாலமன் பாப்பையா: it will wrap it, and if next is சாலமன் பாப்பையா, it shouldn't wrap inside again)
        // Actually, str_replace on a already bolded string like <b>சாலமன் பாப்பையா:</b> with "சாலமன் பாப்பையா" would result in <b><b>சாலமன் பாப்பையா</b>:</b>
        // Better to sort by length descending to match longest first, OR use a more sophisticated approach.
    }
    
    // Bold authors
    // Using a simpler approach to avoid nested tags: just bold the base names.
    // If they have colons, the colons will be outside the bold tag, which is also clean.
    $text = str_replace('சாலமன் பாப்பையா', '<b>சாலமன் பாப்பையா</b>', $text);
    $text = str_replace('மு.வ', '<b>மு.வ</b>', $text);
    
    // Standard authors with strange spacing in source
    $text = str_replace('மு.வ	:', '<b>மு.வ</b> :', $text); 
    
    // 3. Convert newlines to breaks
    return nl2br($text);
}

/**
 * Helper to display Paal, Division, and Adhigaram in a professional breadcrumb style
 */
function formatKuralMetadata($entry) {
    if (!$entry) return '';
    
    $section = $entry['section'] ?? '';
    $division = $entry['division'] ?? '';
    $chapter = $entry['chapter'] ?? '';
    
    $html = '<div class="d-flex flex-wrap gap-2 mb-3 align-items-center">';
    
    if ($section) {
        $html .= '<div class="badge bg-dark px-3 py-2 rounded-pill font-monospace" style="font-size:0.7rem; letter-spacing:0.5px;">' . strip_tags(getDualLabel($section)) . '</div>';
        $html .= '<span class="text-muted opacity-50">/</span>';
    }
    
    if ($division) {
        $html .= '<div class="badge bg-light text-dark border px-3 py-2 rounded-pill font-monospace" style="font-size:0.7rem; letter-spacing:0.5px;">' . strip_tags(getDualLabel($division)) . '</div>';
        $html .= '<span class="text-muted opacity-50">/</span>';
    }
    
    if ($chapter) {
        $html .= '<div class="text-dark fw-bold small text-uppercase" style="letter-spacing:1px; font-size:0.75rem;">' . strip_tags(getDualLabel($chapter)) . '</div>';
    }
    
    $html .= '</div>';
    return $html;
}
?>

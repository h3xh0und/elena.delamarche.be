<?php
ini_set('display_errors', '0');
ob_start();

try {
    require_once __DIR__ . '/../includes/auth.php';
    require_once __DIR__ . '/../includes/flatfile.php';

    ob_end_clean();
    header('Content-Type: application/json');

    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['fout' => 'Niet ingelogd']);
        exit;
    }

    if (!checkCsrf()) {
        http_response_code(403);
        echo json_encode(['fout' => 'Ongeldige CSRF-token']);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['fout' => 'Methode niet toegestaan']);
        exit;
    }

    $exercise = $_SESSION['exercise']     ?? null;
    $cat      = $_SESSION['exercise_cat'] ?? '';

    if (!$exercise || !$cat) {
        echo json_encode(['fout' => 'Geen actieve oefening']);
        exit;
    }

    $submitted = trim($_POST['antwoord'] ?? '');
    $type      = $exercise['type'];
    $correct   = false;

    if ($type === 'ordenen') {
        $submittedArr = array_map('intval', explode(',', $submitted));
        $correct      = ($submittedArr === $exercise['antwoord']);
    } else {
        $normalize  = fn(string $v) => strtolower(preg_replace('/\s+uur$/i', '', trim($v)));
        $normalized = $normalize($submitted);
        $expected   = $normalize((string)$exercise['antwoord']);
        $correct    = ($normalized === $expected);
    }

    $xmas = null;
    if ($cat === 'xmas') {
        require_once __DIR__ . '/../includes/christmas.php';
        $round = $_SESSION['xmas_round'] ?? null;
        if (!empty($_SESSION['exercise_answered']) || !$round) {
            echo json_encode(['fout' => 'Deze oefening is al beantwoord']);
            exit;
        }
        $_SESSION['exercise_answered'] = true;
        saveProgress(currentUser(), $exercise['xmas_cat'] ?? 'xmas', $correct);

        $round['asked']++;
        if ($correct) $round['correct']++;
        $_SESSION['xmas_round'] = $round;

        if ($round['asked'] >= XMAS_ROUND) {
            $before  = readXmas(currentUser(), XMAS_YEAR);
            $wasLit  = ($before[$round['day']] ?? 0) >= XMAS_PASS;
            $passed  = $round['correct'] >= XMAS_PASS;
            saveXmasScore(currentUser(), XMAS_YEAR, $round['day'], $round['correct']);
            $xmas = [
                'dag'       => $round['day'],
                'juist'     => $round['correct'],
                'nodig'     => XMAS_PASS,
                'gelukt'    => $passed,
                'nieuw_aan' => $passed && !$wasLit,
                'finale'    => $round['day'] === xmasDayCount(),
            ];
        }
    } else {
        saveProgress(currentUser(), $cat, $correct);
    }

    if ($correct) {
        $messages = ['Super! 🎉', 'Geweldig! ⭐', 'Bravo! 🌟', 'Heel goed! 👏', 'Fantastisch! 🏆', 'Top! 🎯'];
        $message  = $messages[array_rand($messages)];
    } else {
        $message = 'Bijna! Het goede antwoord is: ' . (
            is_array($exercise['antwoord'])
                ? implode(' → ', $exercise['antwoord'])
                : $exercise['antwoord']
        );
    }

    echo json_encode([
        'kerst'            => $xmas,
        'correct'          => $correct,
        'bericht'          => $message,
        'correct_antwoord' => is_array($exercise['antwoord'])
                                ? implode(',', $exercise['antwoord'])
                                : $exercise['antwoord'],
    ]);

} catch (Throwable $e) {
    ob_end_clean();
    error_log('answer API: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['fout' => 'Kon antwoord niet verwerken. Ververs de pagina.']);
}

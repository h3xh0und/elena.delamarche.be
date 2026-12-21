<?php
ini_set('display_errors', '0');
ob_start();

try {
    require_once __DIR__ . '/../includes/auth.php';
    require_once __DIR__ . '/../includes/config.php';
    require_once __DIR__ . '/../includes/flatfile.php';
    require_once __DIR__ . '/../includes/exercises/arithmetic.php';
    require_once __DIR__ . '/../includes/exercises/logical.php';

    ob_end_clean();
    header('Content-Type: application/json');

    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['fout' => 'Niet ingelogd']);
        exit;
    }

    $cat = preg_replace('/[^a-z0-9_]/', '', $_GET['cat'] ?? '');
    if (!$cat) {
        http_response_code(400);
        echo json_encode(['fout' => 'Geen categorie']);
        exit;
    }

    global $CATEGORIES;
    if (empty($CATEGORIES) || !isset($CATEGORIES['arithmetic']['exercises'])) {
        http_response_code(500);
        echo json_encode(['fout' => 'Configuratie ontbreekt — herlaad de pagina']);
        exit;
    }
    $arithmeticTypes = array_keys($CATEGORIES['arithmetic']['exercises']);

    $user       = currentUser();
    $maxNumber  = readMaxNumber($user);
    $clockLevel = readClockLevel($user);
    $jumpStep   = readJumpStep($user);
    $tablesMax  = readTablesMax($user);

    if ($cat === 'xmas') {
        require_once __DIR__ . '/../includes/christmas.php';
        $day = (int)($_GET['dag'] ?? 0);
        if (!xmasDayOpen($day)) {
            http_response_code(403);
            echo json_encode(['fout' => 'Deze dag is nog niet open 🎁']);
            exit;
        }
        // The server counts the round, so 9/10 can't be faked from the browser.
        $round = $_SESSION['xmas_round'] ?? null;
        if (!empty($_GET['nieuw']) || !$round || $round['day'] !== $day || $round['asked'] >= XMAS_ROUND) {
            $_SESSION['xmas_round'] = ['day' => $day, 'asked' => 0, 'correct' => 0];
        }
        [$exercise, $realCat] = generateXmasExercise($day, $user);
        $exercise['xmas_cat'] = $realCat;
        $_SESSION['exercise']          = $exercise;
        $_SESSION['exercise_cat']      = 'xmas';
        $_SESSION['exercise_answered'] = false;
        $client = $exercise;
        unset($client['antwoord'], $client['xmas_cat']);
        echo json_encode($client);
        exit;
    }

    if ($cat === 'speedtest') {
        $exercise = rSpeedTest($maxNumber, $tablesMax, (int)($_GET['stap'] ?? 0));
    } elseif (in_array($cat, $arithmeticTypes)) {
        $exercise = generateArithmeticExercise($cat, $maxNumber, $clockLevel, $jumpStep, $tablesMax);
    } elseif ($cat === 'word_problems') {
        $exercise = rWordProblems($maxNumber);
    } elseif ($cat === 'more_less') {
        $exercise = rMeerMinder($maxNumber);
    } elseif ($cat === 'pictogram') {
        $exercise = rPictogram();
    } else {
        http_response_code(400);
        echo json_encode(['fout' => 'Onbekende categorie: ' . $cat]);
        exit;
    }

    if (isset($exercise['uur'])) {
        $exercise['svg'] = clockSVG((int)$exercise['uur'], (int)($exercise['minuten'] ?? 0));
    }

    if (in_array($cat, BLOCKS_EXERCISES, true)) {
        $exercise['blokjes'] = true;
    }

    $_SESSION['exercise']     = $exercise;
    $_SESSION['exercise_cat'] = $cat;

    $client = $exercise;
    unset($client['antwoord']);

    echo json_encode($client);

} catch (Throwable $e) {
    ob_end_clean();
    error_log('exercise API: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['fout' => 'Oefening kon niet geladen worden. Ververs de pagina.']);
}

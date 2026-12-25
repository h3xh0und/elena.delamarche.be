<?php
/* Kerstchallenge: elke dag van de kerstvakantie een nieuwe reeks van 10 oefeningen.
   Minstens 9 op 10 juist = de lampjes van die dag branden op de kerstboom.
   De laatste dag (alles door elkaar) laat de ster branden en de kerstman overvliegen. */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/flatfile.php';
require_once __DIR__ . '/exercises/arithmetic.php';
require_once __DIR__ . '/exercises/logical.php';

const XMAS_YEAR       = 2026;           // sleutel van de opslag per kind (xmas_2026)
const XMAS_START      = '2026-12-19';   // eerste dag van de kerstvakantie
const XMAS_TZ         = 'Europe/Brussels';
const XMAS_ROUND      = 10;             // oefeningen per reeks
const XMAS_PASS       = 9;              // zoveel juist om de lampjes aan te zetten
const XMAS_SHOW_UNTIL = '2027-01-10';   // tot dan staat de challenge op het dashboard

/* Eén oefening in een pool: [sleutel van de oefening, opties] */
function _xmasPool(array ...$items): array { return $items; }

/* De 16 dagen. 'pool' is een lijst van [oefening, opties]; per vraag wordt er willekeurig één gekozen.
   Opties: 'max' (tot welk getal), 'op' ('+' of '-' bij zonder brug), 'soort' (soort vraagstukjes, zie _storyKindsFor()). */
function xmasDays(): array {
    static $days = null;
    if ($days !== null) return $days;

    $days = [
        ['titel' => 'Plus en min tot 20',         'emoji' => '⛄', 'pool' => _xmasPool(['mixed', ['max' => 20]])],
        ['titel' => 'Kloklezen',                  'emoji' => '🕐', 'pool' => _xmasPool(['clock', []])],
        ['titel' => 'Plus tot 100 zonder brug',   'emoji' => '➕', 'pool' => _xmasPool(['no_bridge', ['max' => 100, 'op' => '+']])],
        ['titel' => 'Min tot 100 zonder brug',    'emoji' => '➖', 'pool' => _xmasPool(['no_bridge', ['max' => 100, 'op' => '-']])],
        ['titel' => 'Maaltafels',                 'emoji' => '✖️', 'pool' => _xmasPool(['times_tables', []])],
        ['titel' => 'Kerstinkopen met geld',      'emoji' => '💶', 'pool' => _xmasPool(['money', []])],
        ['titel' => 'Tafel van 10',               'emoji' => '🔟', 'pool' => _xmasPool(['ten_table', []])],
        ['titel' => 'Vraagstukjes: erbij en weg', 'emoji' => '🎁', 'pool' => _xmasPool(['stories', ['max' => 100, 'soort' => 'samen_weg']])],
        ['titel' => 'Hoeveel meer?',              'emoji' => '⚖️', 'pool' => _xmasPool(['stories', ['max' => 100, 'soort' => 'meer']])],
        ['titel' => 'Eerst en nu',                'emoji' => '⏳', 'pool' => _xmasPool(['stories', ['max' => 100, 'soort' => 'eerst']])],
        ['titel' => 'Welke som is juist?',        'emoji' => '🔍', 'pool' => _xmasPool(['story_check', ['max' => 100]])],
        ['titel' => 'Plus en min tot 100',        'emoji' => '🦌', 'pool' => _xmasPool(['no_bridge', ['max' => 100]])],
        ['titel' => 'Vraagstukjes met × en :',    'emoji' => '🧺', 'pool' => _xmasPool(['table_stories', []], ['ten_table', []])],
        ['titel' => 'Klokken door elkaar',        'emoji' => '🎆', 'pool' => _xmasPool(['clock', []], ['digital_clock', []])],
        ['titel' => 'Grote mix',                  'emoji' => '🍪', 'pool' => _xmasPool(['stories', ['max' => 100]], ['story_check', ['max' => 100]], ['no_bridge', ['max' => 100]], ['ten_table', []], ['times_tables', []], ['division', []])],
        ['titel' => 'Alles door elkaar',          'emoji' => '🌟', 'pool' => []],   // gevuld hieronder
    ];

    // Finale: alles van de vorige dagen, elke soort één keer
    $all = [];
    foreach (array_slice($days, 0, -1) as $day) {
        foreach ($day['pool'] as $item) $all[json_encode($item)] = $item;
    }
    $days[count($days) - 1]['pool'] = array_values($all);

    $start = new DateTimeImmutable(XMAS_START, new DateTimeZone(XMAS_TZ));
    foreach ($days as $i => &$day) {
        $day['nr']    = $i + 1;
        $day['datum'] = $start->modify("+$i days")->format('Y-m-d');
    }
    unset($day);
    return $days;
}

function xmasDay(int $nr): ?array {
    return xmasDays()[$nr - 1] ?? null;
}

function xmasDayCount(): int {
    return count(xmasDays());
}

/* Vandaag in België. Lokaal testen: zet XMAS_TODAY=JJJJ-MM-DD in de omgeving. */
function xmasToday(): string {
    $override = getenv('XMAS_TODAY');
    if ($override && preg_match('/^\d{4}-\d{2}-\d{2}$/', $override)) return $override;
    return (new DateTimeImmutable('now', new DateTimeZone(XMAS_TZ)))->format('Y-m-d');
}

/* Een dag is open vanaf zijn datum; eerdere dagen blijven open om in te halen. */
function xmasDayOpen(int $nr): bool {
    $day = xmasDay($nr);
    return $day !== null && $day['datum'] <= xmasToday();
}

/* Staat de challenge op het dashboard? Een week vóór de start (aankondiging) tot XMAS_SHOW_UNTIL. */
function xmasShowOnDashboard(): bool {
    $today = xmasToday();
    $from  = (new DateTimeImmutable(XMAS_START))->modify('-7 days')->format('Y-m-d');
    return $today >= $from && $today <= XMAS_SHOW_UNTIL;
}

/* Korte datum in het Nederlands: "za 19 dec" */
function xmasShortDate(string $date): string {
    $days   = ['zo', 'ma', 'di', 'wo', 'do', 'vr', 'za'];
    $months = [1 => 'jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
    $d = new DateTimeImmutable($date);
    return $days[(int)$d->format('w')] . ' ' . (int)$d->format('j') . ' ' . $months[(int)$d->format('n')];
}

/* Eén oefening voor dag $nr, met de instellingen van het kind waar de dag niets vastlegt.
   Geeft [oefening, sleutel van de gebruikte oefening]. */
function generateXmasExercise(int $nr, string $user): array {
    $day = xmasDay($nr);
    [$key, $opts] = $day['pool'][array_rand($day['pool'])];

    $max        = (int)($opts['max'] ?? readMaxNumber($user));
    $clockLevel = readClockLevel($user);
    $tablesMax  = readTablesMax($user);

    if ($key === 'no_bridge') {
        $exercise = rNoBridge($max, $opts['op'] ?? '');
    } elseif ($key === 'word_problems') {
        $exercise = rWordProblems($max);
    } elseif ($key === 'stories') {
        $exercise = rStories($max, $opts['soort'] ?? '');
    } elseif ($key === 'story_check') {
        $exercise = rStoryCheck($max, $opts['soort'] ?? '');
    } else {
        $exercise = generateArithmeticExercise($key, $max, $clockLevel, readJumpStep($user), $tablesMax);
    }

    if (isset($exercise['uur'])) {
        $exercise['svg'] = clockSVG((int)$exercise['uur'], (int)($exercise['minuten'] ?? 0));
    }
    if (in_array($key, BLOCKS_EXERCISES, true)) {
        $exercise['blokjes'] = true;
    }
    // No label override: some exercises put part of the question in 'label'. Without one,
    // the page shows "🎄 Dag N: titel" (data-naam in exercise.php).
    return [$exercise, $key];
}

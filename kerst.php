<?php
require_once 'includes/auth.php';
require_once 'includes/christmas.php';

requireLogin();

$user   = currentUser();
$days   = xmasDays();
$total  = count($days);
$scores = readXmas($user, XMAS_YEAR);
$today  = xmasToday();
$lit    = array_filter($scores, fn($s) => $s >= XMAS_PASS);
$allLit = count($lit) >= $total;
$star   = ($scores[$total] ?? 0) >= XMAS_PASS;   // de finale laat de ster branden

// Net gelukt (terug van de oefening): die rij gaat met een animatie aan
$justLit = (int)($_GET['licht'] ?? 0);
if (($scores[$justLit] ?? 0) < XMAS_PASS) $justLit = 0;

$todayNr = 0;
foreach ($days as $d) if ($d['datum'] === $today) $todayNr = $d['nr'];
$started = $today >= XMAS_START;

// De grote startknop: eerst de dag van vandaag, anders de oudste open dag die nog niet brandt
$next = null;
if ($todayNr && ($scores[$todayNr] ?? 0) < XMAS_PASS) $next = $days[$todayNr - 1];
if (!$next) {
    foreach ($days as $d) {
        if ($d['datum'] <= $today && ($scores[$d['nr']] ?? 0) < XMAS_PASS) { $next = $d; break; }
    }
}

/* De kerstboom als SVG: rij 1 (dag 1) onderaan, rij 16 bovenaan, de ster op de top. */
function treeSvg(array $days, array $scores, bool $star, int $justLit): string {
    $colors = ['#FF5A6E', '#FFC94D', '#63C3F5', '#6FD3A3', '#FF86B4', '#A98CFF'];
    $top = 58; $bottom = 352; $cx = 160;
    $half = fn(float $y) => 18 + ($y - $top) * 0.43;   // halve breedte van de boom op hoogte y

    $svg  = '<svg class="boom" viewBox="0 0 320 420" role="img" aria-label="Kerstboom met lampjes">';
    $svg .= '<defs><linearGradient id="naald" x1="0" y1="0" x2="0" y2="1">'
          . '<stop offset="0" stop-color="#4FBF86"/><stop offset="1" stop-color="#2E8F5E"/></linearGradient></defs>';
    // stam en pot
    $svg .= '<rect x="146" y="350" width="28" height="34" rx="6" fill="#A8744F"/>';
    $svg .= '<path d="M120 380 h80 l-8 32 h-64 z" fill="#E8505B"/><rect x="116" y="376" width="88" height="10" rx="5" fill="#F27380"/>';
    // drie lagen naalden
    foreach ([[40, 170, 0.62], [120, 270, 0.82], [200, 360, 1.0]] as [$y0, $y1, $w]) {
        $hw = 150 * $w;
        $svg .= sprintf('<path d="M%d %d L%.1f %d Q%d %d %.1f %d Z" fill="url(#naald)"/>',
            $cx, $y0, $cx + $hw, $y1, $cx, $y1 + 16, $cx - $hw, $y1);
    }

    // slingers met lampjes, van onder naar boven
    $n = count($days);
    foreach ($days as $i => $day) {
        $nr  = $day['nr'];
        $y   = $bottom - 12 - $i * (($bottom - $top - 40) / ($n - 1));
        $hw  = $half($y) * 0.86;
        $sag = 7;
        $on  = ($scores[$nr] ?? 0) >= XMAS_PASS;
        $cls = 'slinger' . ($on ? ' aan' : '') . ($nr === $justLit ? ' net-aan' : '');
        $svg .= sprintf('<g class="%s" data-dag="%d">', $cls, $nr);
        $svg .= sprintf('<path class="draad" d="M%.1f %.1f Q%d %.1f %.1f %.1f"/>', $cx - $hw, $y, $cx, $y + 2 * $sag, $cx + $hw, $y);
        $count = max(3, (int)round(2 * $hw / 26));
        for ($b = 0; $b < $count; $b++) {
            $t  = ($b + 0.5) / $count;
            $x  = $cx - $hw + 2 * $hw * $t;
            $by = $y + 2 * $sag * 2 * $t * (1 - $t) + 4;    // op de kromme van de slinger
            $color = $colors[($b + $i) % count($colors)];
            $svg .= sprintf('<circle class="lampje" cx="%.1f" cy="%.1f" r="5.2" style="--kleur:%s;--i:%d"/>', $x, $by, $color, $b);
        }
        $svg .= '</g>';
    }

    // de ster
    $points = [];
    for ($k = 0; $k < 10; $k++) {
        $r = $k % 2 ? 11 : 26;
        $a = -M_PI / 2 + $k * M_PI / 5;
        $points[] = sprintf('%.1f,%.1f', $cx + $r * cos($a), 36 + $r * sin($a));
    }
    $svg .= sprintf('<polygon id="ster" class="ster%s" points="%s"/>', $star ? ' aan' : '', implode(' ', $points));
    $svg .= '</svg>';
    return $svg;
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1E2A5A">
<title>Kerstchallenge – Rekenavontuur</title>
<link rel="stylesheet" href="<?= asset('assets/css/fonts.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/kerst.css') ?>">
</head>
<body class="site-page kerst-pagina">

<div class="sneeuw" aria-hidden="true"></div>

<header class="site-header">
    <div class="header-inhoud">
        <div class="header-logo"><div class="mini-oki" data-oki="blij"></div><?= rainbow('Rekenavontuur') ?></div>
        <div class="header-knoppen">
            <button type="button" id="geluid-knop" class="icoon-knop" aria-label="Geluid aan of uit">🔇</button>
            <a href="dashboard.php" class="btn btn-klein btn-grijs">🏠 Terug</a>
        </div>
    </div>
</header>

<main class="kerst-main">

<section class="kerst-hero">
    <div class="dash-oki" data-oki="<?= $allLit ? 'juich' : 'blij' ?>"></div>
    <div class="ballon">
        <h1 class="kerst-titel">🎄 Kerstchallenge</h1>
        <?php if (!$started): ?>
            Op <strong><?= xmasShortDate(XMAS_START) ?></strong> gaat het eerste deurtje open!
        <?php elseif ($star): ?>
            <strong>Hoera <?= htmlspecialchars($user) ?>!</strong> De ster brandt. Tik op de ster voor een verrassing!
        <?php else: ?>
            <span class="kerst-uitleg">Elke dag een nieuwe opdracht. Haal je <strong>9 van de 10</strong> juist? Dan gaan de lampjes van die dag branden!</span>
        <?php endif; ?>
        <div class="teller-rij">
            <span class="teller" aria-label="<?= count($lit) ?> van <?= $total ?> dagen gelukt">💡 <?= count($lit) ?> van <?= $total ?></span>
            <?php if ($todayNr): ?><span class="teller kerst-rood">📅 Vandaag: dag <?= $todayNr ?></span><?php endif; ?>
        </div>
    </div>
</section>

<?php if ($next): ?>
<a href="exercise.php?cat=xmas&amp;dag=<?= $next['nr'] ?>" class="actie-kaart kerst kerst-start">
    <span class="actie-icoon"><?= $next['emoji'] ?></span>
    <span>
        <span class="actie-titel"><?= $next['nr'] === $todayNr ? 'Start dag ' . $next['nr'] : 'Inhalen: dag ' . $next['nr'] ?> ▶</span><br>
        <span class="actie-sub"><?= htmlspecialchars($next['titel']) ?></span>
    </span>
</a>
<?php endif; ?>

<div class="kerst-raster">
    <section class="boom-kaart" aria-label="Kerstboom">
        <button type="button" id="ster-knop" class="ster-knop" aria-label="Tik op de ster" <?= $star ? '' : 'disabled' ?>></button>
        <?= treeSvg($days, $scores, $star, $justLit) ?>
    </section>

    <section class="kalender" aria-label="Adventskalender">
        <?php foreach ($days as $d):
            $nr     = $d['nr'];
            $open   = $d['datum'] <= $today;
            $score  = $scores[$nr] ?? null;
            $done   = $score !== null && $score >= XMAS_PASS;
            $isToday = $d['datum'] === $today;
            $classes = 'deurtje' . ($done ? ' gelukt' : '') . ($open ? ' open' : ' dicht') . ($isToday ? ' vandaag' : '')
                     . ($nr === $total ? ' finale' : '');
            $label = 'Dag ' . $nr . ', ' . xmasShortDate($d['datum']) . ': ' . ($open ? $d['titel'] : 'nog dicht')
                   . ($done ? ', gelukt' : ($score !== null ? ", beste score $score van 10" : ''));
        ?>
            <?php if ($open): ?>
            <a href="exercise.php?cat=xmas&amp;dag=<?= $nr ?>" class="<?= $classes ?>" aria-label="<?= htmlspecialchars($label) ?>">
            <?php else: ?>
            <div class="<?= $classes ?>" aria-label="<?= htmlspecialchars($label) ?>" role="img">
            <?php endif; ?>
                <span class="deur-nr"><?= $nr ?></span>
                <span class="deur-emoji" aria-hidden="true"><?= $open ? $d['emoji'] : '🎁' ?></span>
                <span class="deur-tekst" aria-hidden="true">
                    <?php if (!$open): ?><?= xmasShortDate($d['datum']) ?>
                    <?php elseif ($done): ?>💡 Aan!
                    <?php elseif ($score !== null): ?><?= $score ?>/10 · opnieuw
                    <?php elseif ($isToday): ?>Vandaag!
                    <?php else: ?>Start!
                    <?php endif; ?>
                </span>
            <?php if ($open): ?></a><?php else: ?></div><?php endif; ?>
        <?php endforeach; ?>
    </section>
</div>

</main>

<div id="kerstman" class="kerstman verborgen" aria-hidden="true">
    <span class="slee">🦌🦌🦌🛷🎅</span>
    <span class="hohoho">Ho ho ho!</span>
</div>
<div id="feest" class="kerst-feest verborgen" role="status" aria-live="polite">
    <div class="feest-kaart">
        <div class="feest-ster" aria-hidden="true">🌟</div>
        <div class="feest-titel">Ho ho ho, <?= htmlspecialchars($user) ?>!</div>
        <p>Je hebt de hele kerstchallenge gedaan. Wat ben jij een kanjer! 🎅</p>
        <button type="button" id="feest-sluit" class="btn btn-groen btn-groot">🎄 Naar mijn boom</button>
    </div>
</div>

<script>
    const KERST = <?= json_encode(['netAan' => $justLit, 'finale' => $justLit === $total, 'ster' => $star]) ?>;
</script>
<script src="<?= asset('assets/js/sound.js') ?>"></script>
<script src="<?= asset('assets/js/mascot.js') ?>"></script>
<script src="<?= asset('assets/js/kerst.js') ?>"></script>
</body>
</html>

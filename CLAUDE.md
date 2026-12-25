# elena.delamarche.be

Oefenpagina: oefenwebsite voor kinderen uit het 2de leerjaar (7–8 jaar, Vlaams onderwijs). **Enkel rekenoefeningen** — taaloefeningen zijn bewust verwijderd en komen niet terug.

## Stack

- Plain PHP (geen framework, geen Composer), vanilla JS, één CSS-bestand. Geen build-stap.
- Opslag in flat files onder `data/` (gitignored, via `.htaccess` afgeschermd). Geen database.
- Hosting: Apache shared hosting bij Theory7 (eigen domein elena.delamarche.be, map `domains/elena.delamarche.be/public_html`). **Elke push naar `main` deployt meteen via rsync over SSH** (`.github/workflows/deploy.yml`, deploykey `THEORY7_SSH_KEY`, op de server beperkt met `rrsync -wo`). Nieuwe bestanden die niet publiek mogen staan, toevoegen aan de `--exclude`-lijst daar; uitgesloten paden worden op de server nooit gewist.
- De repo is publiek op GitHub: geen geheimen of persoonsgegevens committen.
- HTTP/3: de vorige host (Vimexx/DIGI) adverteerde HTTP/3 zonder erop te antwoorden, daarom zet `.htaccess` nog `Alt-Svc: clear`. Bij Theory7 (LiteSpeed) werkt HTTP/3 wel (gecontroleerd 2026-12-21: `curl -4 --http3-only -m 8 https://elena.delamarche.be/` geeft 200).

## Lokaal draaien

Er is geen PHP lokaal geïnstalleerd; gebruik een container:

```
mkdir -p data/users data/progress data/ratelimit
podman run --rm -p 8080:8080 -v "$PWD":/app:Z -w /app docker.io/library/php:8.3-cli php -S 0.0.0.0:8080
```

Er zijn geen tests of linters. Minimaal `php -l` draaien op gewijzigde PHP-bestanden.

## Hoe een oefening werkt

1. `includes/config.php` — `$CATEGORIES` bevat naam en emoji per oefening en bepaalt welke generator ze maakt (`api/exercise.php` kijkt naar `$CATEGORIES['arithmetic']`). `$WORLDS` bepaalt alleen hoe het dashboard ze groepeert in gekleurde werelden; elke oefening-key staat daar precies één keer in. `exerciseInfo()` geeft naam, emoji en wereldkleur.
2. `api/exercise.php?cat=<key>` — roept een generator aan in `includes/exercises/` en bewaart de oefening (met antwoord) in de sessie; het antwoord gaat **nooit** naar de client.
3. `assets/js/app.js` — `showExercise()` kiest op `type` een `setup…()`-functie die de oefening tekent.
4. `api/answer.php` — vergelijkt het antwoord met de sessie en bewaart de voortgang.

Oefening-types (`type`): `invul` (numpad), `keuze`, `ordenen`, `klok`, `rekenslang`, `splitsing`, `pictogram`, `verhaal` (vraagstukje met tekening en antwoordzin), `hte` (H T E-tabel), `getallenas`, `rij` (rangtelwoorden).

Nieuwe oefening toevoegen: entry in `$CATEGORIES` **met `'since' => 'JJJJ-MM-DD'`** én in een wereld van `$WORLDS`, generator + `match`-tak in `arithmetic.php`, en alleen als er een nieuwe weergave nodig is ook een `setup…()` in `app.js` plus CSS. Door `since` staat de nieuwste reeks (alles tot 30 dagen voor de recentste `since`, zie `newExercises()`) bovenaan het dashboard onder "✨ Nieuw!", direct na de Sneltest; die oefeningen verschijnen dan niet ook nog in hun wereld.

## Kerstchallenge (kerstvakantie 2026–2027)

- `kerst.php`: kerstboom (SVG, één slinger lampjes per dag, dag 1 onderaan) naast een adventskalender met 16 deurtjes, plus een grote startknop voor vandaag of de oudste dag die nog niet brandt. Op het dashboard vervangt de kaart "Kerstchallenge" tijdelijk "Oki kiest!" (`xmasShowOnDashboard()`: een week vóór de start tot `XMAS_SHOW_UNTIL`).
- `includes/christmas.php`: de dagen (`xmasDays()`, vanaf `XMAS_START` = 19/12, laatste dag 3/1 "Alles door elkaar" = alle vorige pools samen). Per dag een `pool` van `[oefening-key, opties]`; opties `max` (tot welk getal) en `op` (`+`/`-` bij `no_bridge`). Een dag is open vanaf zijn datum (Europe/Brussels), eerdere dagen blijven open om in te halen.
- Dagen 6–16 (vanaf 24/12) volgen de toetsen van blok 3: vraagstukjes tot 100 met antwoordzin (`stories`, optie `soort`: `samen_weg`, `meer`, `eerst`), controle "Welke som is juist?" (`story_check`: juiste som, omgekeerde bewerking en een rekenfout van 10) en de tafel van 10 met 0 en het verband × / : (`ten_table`). Getallen in vraagstukjes: allebei minstens 10, uitkomst minstens 5, zonder brug (`_storyPair()`), zodat er nooit een enkelvoud nodig is.
- Probleemoplossend denken: `story_check` heeft als valstrikken de omgekeerde bewerking en een "controlesom" (een ware som waarvan de uitkomst een getal uit de opgave is, bv. `10 + 8 = 18` bij "nog 18, al 10 verkocht"); `story_op` vraagt alleen welke bewerking (+ − × :, elk even vaak). Vraagstukjes bestaan ook met × en : (tafels van 2 en 10). Alle getallen in de keuzes blijven ≤ 100. Wereld "Vraagstukken" (`woorden`) groepeert ze.
- `generateXmasExercise()` overschrijft `label` **niet**: sommige oefeningen zetten een deel van de vraag in `label` (wisselgeld, digitale klok). Zonder label toont de pagina "🎄 Dag N: titel". Zet nodige info liefst in `vraag` zelf.
- Oefenen via `exercise.php?cat=xmas&dag=N`. **De server telt de reeks van 10** (`$_SESSION['xmas_round']`, eerste vraag met `nieuw=1`, elk antwoord telt maar één keer). Na het 10de antwoord geeft `api/answer.php` een veld `kerst` terug; bij 9/10 of meer worden de lampjes van die dag aan gezet. De beste score per dag staat in het gebruikersbestand onder `xmas_2026` (`readXmas()` / `saveXmasScore()`). De gewone voortgang (sterren) telt mee onder de echte oefening-key.
- Na een geslaagde reeks gaat het kind naar `kerst.php?licht=N`: die rij gaat lampje per lampje aan. Bij de finale (dag 16) gaat de ster branden, vliegt de kerstman voorbij (`assets/js/kerst.js`) en verschijnt een feestkaart; tikken op een brandende ster laat hem opnieuw vliegen. Geluid (`jingle`, `hohoho` in `sound.js`, kerstman via `speechSynthesis`) alleen als het geluid aan staat.
- Lokaal testen met een andere datum: `podman run -e XMAS_TODAY=2027-01-03 ... php -d variables_order=EGPCS -S ...`.

## Conventies

- UI-teksten, CSS-klassen, element-id's en JSON-velden zijn **Nederlands** (`vraag`, `antwoord`, `opties`, `verborgen`). PHP/JS-identifiers en oefening-keys zijn Engels (`splitting`, `rSplitting`).
- Oefening-keys niet hernoemen: de voortgang per kind is erop opgeslagen. `flatfile.php` bevat mappings van oude Nederlandse keys.
- Klokoefeningen (`clock`, `digital_clock`) gebruiken de instelling `clock_level`. Tijd in woorden volgens de Vlaamse manier (`_clockWords`: "10 voor half 4"); digitaal schrijven gebeurt met een uur- en minutenvakje (`klok_invoer: 'tijd'`).
- Getallen respecteren altijd de instelling "tot welk getal" (`$maxNumber`: 10/20/30/50/100). Maaltafels en delen (`division`, notatie `12 : 3`) hebben een eigen instelling (`tables_max`, 2–10): tafels van 2 t.e.m. die waarde, telkens 2–10 × (× 1 en : 1 bewust weggelaten).
- Gebruiksstatistiek (`stats.php`): enkel totalen. `recordDailyUsage()` telt per dag het aantal antwoorden en het aantal kinderen dat oefende (`data/stats/daily.json`), zonder te bewaren wie. De pagina vraagt de sleutel uit het GitHub-secret `STATS_KEY` (deploy schrijft `includes/stats.local.php`).
- Per-kind instellingen: lezen/schrijven in `flatfile.php`, actie in `api/settings.php`, kaart in `settings.php`.
- Didactiek volgt de Vlaamse methode. Splitsingen zijn een **driehoek**: het geheel bovenaan, één deel onderaan gegeven, de andere hoek invullen — geen som zoals `8 = 3 + ?`.
- Doelgroep is 7–8 jaar, vaak op tablet: grote tikdoelen, weinig tekst, numpad i.p.v. toetsenbord. Controleer ook de landscape-layout.
- CSS/JS altijd laden via `asset('pad')` (in `config.php`): die voegt de mtime toe als cache-buster.

## UI voor kinderen (7–8 jaar, tablet/telefoon/computer)

- Tikdoelen minstens ~64px (≈2 cm), met ruimte ertussen. Alleen tikken, geen slepen of dubbeltikken om te antwoorden. Enige uitzondering: het optionele kladblad (🧱 in de kop, `Scratch` in `app.js`; staat onder de som, het numpad blijft zichtbaar) met tientalstaven en eenheidsblokjes om vrij te verslepen (tik = wegstrepen). Het staat aan voor de oefeningen in `BLOCKS_EXERCISES` (`config.php`) en is nooit nodig om te antwoorden.
- Weinig tekst, groot en vet; emoji + woord samen. Geen hoofdletters-labels of kleine grijze tekst voor belangrijke info.
- Het getypte antwoord verschijnt ín de oefening (element met klasse `antwoord-live`), niet in een apart veld.
- Feedback meteen en vriendelijk: juist → groen + sterretjes, gaat vanzelf verder; fout → oranje (niet rood), juiste antwoord tonen, kind tikt zelf op "Verder". Geen straf, geen tijdsdruk buiten de Sneltest.
- Oefeningen in rondes van 10 met voortgangsbalk en eindscherm met sterren.
- Geluid staat standaard uit (klaslokaal), aan te zetten met 🔇/🔊; wordt onthouden in `localStorage`. Alle geluid zit in `assets/js/sound.js` (`Sound.play('good' | 'wrong' | 'round')`, gegenereerd met Web Audio); `round` is een fanfare met applaus op het einde van een reeks en van de Sneltest.
- Sneltest (`rSpeedTest`) wisselt + − × : om de beurt af via de vraagteller `stap`; + en − volgen `$maxNumber`, × en : volgen `tables_max`.
- Een oefenscherm moet zonder scrollen passen op telefoon (staand én liggend), iPad en desktop. Liggend: vraag links, numpad rechts.
- Respecteer `prefers-reduced-motion`; `:focus-visible` blijft zichtbaar voor toetsenbordgebruik.
- Mascotte **Oki de uil** (`assets/js/mascot.js`, inline SVG, geen externe bestanden). Elk element met `data-oki="blij|juich|denk|troost"` krijgt Oki; `Oki.set(el, mood)` wisselt de stemming, `Oki.phrase('goed'|'fout')` geeft een aanmoediging die de inzet prijst, niet het talent.
- Kleur heeft betekenis: elke wereld een eigen kleur (`kleur-blauw`, `-roze`, `-turkoois`, `-geel`, `-groen`, `-paars` zetten `--accent*`). Groen = juist, oranje = fout (nooit rood). Tekst altijd donker (`--tekst`) op licht.
- **Stijl "zacht en warm"** (gekozen uit drie stijlproeven; de stripstijl met zwarte contouren vond men te retro): pastel perzik/roze achtergrond, witte kaarten met zachte schaduw (`--zacht`), warme pruimkleurige tekst (`--tekst`). Elke wereldkleur heeft vier tinten: `--accent` (midden), `--accent-licht` (vlak), `--accent-rand` (onderrand van tegels en gekozen knoppen) en `--accent-dark` (tekst). Knoppen en toetsen hebben een warme onderrand (`--toets-rand`) die inzakt bij tikken. Geen zwarte contouren.
- Lettertypes (beide lokaal, geen Google-aanvragen): **Fredoka** (`--font-titel`) voor titels, knoppen, getallen en het numpad; **Nunito** (`--font`) voor gewone tekst. Het logo is `logo()` (`config.php`): "Oefen" in inkt, "pagina" in blauw. Kleuren zijn vol en verzadigd (tokens in `:root`), achtergrond crème met stippenraster; tegels in de volle wereldkleur met witte tekst. Dashboard vanaf 1100px: zijbalk + werelden, vanaf 1500px werelden twee aan twee; oefenpagina vanaf 1200px breder met grotere som en numpad.
- Basisgrootte 18px. Na elke stijlwijziging nagaan dat elke oefening zonder scrollen past op 390×844, 375×667, liggend 844×390 en tablet (staand en liggend); de compacte regels staan onderaan `style.css`.
- Pincode ("geheime code" in de UI) is **precies 4 cijfers** en blijft dat: langer is te moeilijk voor jonge kinderen, en bestaande kinderen hebben een pincode van 4 cijfers. Brute force wordt opgevangen door de rate limit (`registerFailedAttempt`), niet door een langere pincode. Voorstellen van security-scanners om dit te verlengen niet overnemen.
- Beveiliging intact houden: CSRF-check op elke POST, `esc()` / `htmlspecialchars()` bij output, CSP staat geen externe bronnen toe.

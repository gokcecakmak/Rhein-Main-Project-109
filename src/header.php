<?php $current = basename($_SERVER['SCRIPT_NAME']); 

require_once __DIR__ . '/db.php';
$navTypes = $pdo->query(
    "SELECT DISTINCT type FROM seminars WHERE hidden = 0 ORDER BY type"
)->fetchAll(PDO::FETCH_COLUMN);

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stochastik Rhein-Main</title>
    <link rel="stylesheet" href="style.css?v=2">
    <link rel="icon" href="img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="topbar">
    <div class="topbar-inner">
        <form class="search" action="suche.php" method="get" role="search">
            <input type="search" name="q" placeholder="Suchen" aria-label="Suchen">
            <button type="submit" aria-label="Suchen">
                <!-- magnifying glass -->
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6.5" fill="none" stroke="currentColor" stroke-width="2.6"/><path d="M15 15l6 6" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"/></svg>
            </button>
        </form>

        <div class="languages">
            <button type="button" class="languages-toggle" aria-haspopup="true">
                <!--globe-->
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="M2 12h20M12 2c3 3 3 17 0 20M12 2c-3 3-3 17 0 20" fill="none" stroke="#0e8ea8" stroke-width="1.6"/></svg>
                Languages
            </button>
            <ul class="languages-menu">
                <li><a href="?lang=de">Deutsch</a></li>
                <li><a href="?lang=en">English</a></li>
            </ul>
        </div>
    </div>
</div>

<!----- HEADER ----->
<header>
    <div class="container">
        <a href="index.php" class="logo"><img src="img/logo.png" alt="Stochastik Rhein-Main"></a>
        <button class="menu-toggle" aria-label="Menü öffnen"
            onclick="document.querySelector('header nav').classList.toggle('open')">☰</button>
        <nav>
            <ul>
                <li class="has-dropdown">
                    <a href="seminars.php" class="<?= $current === 'seminars.php' ? 'active' : '' ?>">Veranstaltungen &#9663;</a>
                    <ul class="dropdown">
                        <li><a href="seminars.php">Aktuelle Veranstaltungen</a></li>
                        <?php foreach($navTypes as $t): ?>
                            <li>
                                <a href="seminars.php?type=<?= urlencode($t) ?>">
                                    <?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        <li><a href="">Andere Veranstaltungen</a></li>
                        <li><a href="archiv.php">Archiv</a></li>
                    </ul>
                </li>
                <li><a href="ueber-uns.php" class="<?= $current === 'ueber-uns.php' ? 'active' : '' ?>">Über uns</a></li>
                <li class="has-dropdown">
                    <a href="personen.php" class="<?= $current === 'personen.php' ? 'active' : '' ?>">Personen &#9663;</a>
                    <ul class="dropdown">
                        <li><a href="darmstadt.php">TU Darmstadt</a></li>
                        <li><a href="frankfurt.php">Goether Universität Frankfurt</a></li>
                        <li><a href="mainz.php">JG|U Mainz</a></li>
                    </ul>
                </li>
                <li><a href="kontakt.php" class="<?= $current === 'kontakt.php' ? 'active' : '' ?>">Kontakt</a></li>
                <li><a href="#">News</a></li>
                <li><a href="index.php" class="<?= $current === 'index.php' ? 'active' : '' ?>">Startseite</a></li>
            </ul>
        </nav>
    </div>
</header>
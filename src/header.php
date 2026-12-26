<?php 
require_once __DIR__ . '/lang.php';
$current = basename($_SERVER['SCRIPT_NAME']); 

require_once __DIR__ . '/db.php';
$navTypes = $pdo->query(
    "SELECT DISTINCT type FROM seminars WHERE hidden = 0 ORDER BY type = 'Andere Veranstaltungen', type"
)->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stochastik Rhein-Main</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css')?>">
    <link rel="icon" href="img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="topbar">
    <div class="topbar-inner">
        <div class="languages">
            <button type="button" class="languages-toggle" aria-haspopup="true">
                <!--globe-->
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="M2 12h20M12 2c3 3 3 17 0 20M12 2c-3 3-3 17 0 20" fill="none" stroke="#0e8ea8" stroke-width="1.6"/></svg>
                <?= t('languages')?>
            </button>
            <ul class="languages-menu">
                <li><a href="<?=lang_url('de') ?>" lang="de" class="<?= $lang === 'de' ? 'active' : ''?>">Deutsch</a></li>
                <li><a href="<?=lang_url('en') ?>" lang="en" class="<?= $lang === 'en' ? 'active' : ''?>">English</a></li>
            </ul>
        </div>
    </div>
</div>

<!----- HEADER ----->
<header>
    <div class="container">
        <a href="index.php" class="logo"><img src="img/logo.png" alt="Stochastik Rhein-Main"></a>
        <button class="menu-toggle" aria-label="<?= t('menu_open')?>"
            onclick="document.querySelector('header nav').classList.toggle('open')">☰</button>
        <nav>
            <ul>
                <li class="has-dropdown">
                    <a href="seminars.php" class="<?= $current === 'seminars.php' ? 'active' : '' ?>"><?= t('nav_events')?> &#9663;</a>
                    <ul class="dropdown">
                        <li><a href="seminars.php"><?= t('nav_current_events')?></a></li>
                        <?php foreach($navTypes as $t): ?>
                            <li>
                                <a href="seminars.php?type=<?= urlencode($t) ?>">
                                    <?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        <li><a href="seminars.php?archive=1"><?= t('nav_archive')?></a></li>
                    </ul>
                </li>
                <li><a href="ueber-uns.php" class="<?= $current === 'ueber-uns.php' ? 'active' : '' ?>"><?= t('nav_about')?></a></li>
                <li class="has-dropdown">
                    <a href="personen.php" class="<?= $current === 'personen.php' ? 'active' : '' ?>"><?= t('nav_people')?> &#9663;</a>
                    <ul class="dropdown">
                        <li><a href="personen.php?location=Darmstadt">TU Darmstadt</a></li>
                        <li><a href="personen.php?location=Frankfurt">Goethe Universität Frankfurt</a></li>
                        <li><a href="personen.php?location=Mainz">JG|U Mainz</a></li>
                    </ul>
                </li>
                <li><a href="kontakt.php" class="<?= $current === 'kontakt.php' ? 'active' : '' ?>"><?= t('nav_contact')?></a></li>
                <li><a href="index.php" class="<?= $current === 'index.php' ? 'active' : '' ?>"><?= t('nav_home')?></a></li>
            </ul>
        </nav>
    </div>
</header>
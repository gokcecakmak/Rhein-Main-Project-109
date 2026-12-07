<?php $current = basename($_SERVER['SCRIPT_NAME']); ?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stochastik Rhein-Main</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!----- HEADER ----->
<header>
    <div class="container">
        <a href="index.php" class="logo">RHEIN-MAIN</a>
        <nav>
            <ul>
                <li><a href="seminars.php" class="<?= $current === 'seminars.php' ? 'active' : '' ?>">Veranstaltungen &#9662;</a></li>
                <li><a href="ueber-uns.php" class="<?= $current === 'ueber-uns.php' ? 'active' : '' ?>">Über uns</a></li>
                <li><a href="#">Personen &#9662;</a></li>
                <li><a href="kontakt.php" class="<?= $current === 'kontakt.php' ? 'active' : '' ?>">Kontakt</a></li>
                <li><a href="#">News</a></li>
                <li><a href="index.php" class="index.php" class="<?= $current === 'index.php' ? 'active' : '' ?>">Startseite</a></li>
            </ul>
        </nav>
    </div>
</header>
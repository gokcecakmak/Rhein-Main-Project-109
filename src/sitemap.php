<?php require __DIR__ . '/db.php';

//All seminar types that exist in the database
$types = $pdo->query(
    "SELECT DISTINCT type FROM seminars WHERE hidden = 0 ORDER BY type"
)->fetchAll(PDO::FETCH_COLUMN);
?>

<?php require __DIR__ . '/header.php'; ?>

<section class="page-banner" style="background-image: url('img/banner-ueber-uns.jpg');">
    <div class="container">
        <h2 class="banner-title">Site map</h2>
    </div>
</section>

<div class="container breadcrumb">
    <a href="index.php" aria-label="Startseite">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l9 8h-3v9h-5v-6h-2v6H6v-9H3z"/></svg>
    </a>
    <span>/</span>
    <a href="sitemap.php">Site map</a>
</div>

<div class="container page page-wide">
    <div class="with-sidebar">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="page-content">
            <h1>Seitenübersicht</h1>
            <ul class="sitemap">
                <li><a href="index.php">Startseite</a></li>
                <li><a href="seminars.php">Veranstaltungen</a></li>
                <ul>
                    <li><a href="index.php">Aktuelle Veranstaltungen</a></li>
                    <?php foreach ($types as $t): ?>
                        <li>
                            <a href="seminars.php?type=<?= urlencode($t) ?>">
                                <?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8')?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <li><a href="">Andere Veranstaltungen</a></li>
                    <li><a href="archiv.php">Archiv</a></li>
                </ul>
                <li><a href="ueber-uns.php">Über uns</a></li>
                <li><a href="">Personen</a></li>
                <ul>
                    <li><a href="https://www.tu-darmstadt.de/">TU Darmstadt</a></li>
                    <ul>
                        <li><a href="index.php">Ehemalige</a></li>
                    </ul>
                </ul>
                <ul>
                    <li><a href="https://www.uni-frankfurt.de/de">Goethe Universität Frankfurt</a></li>
                    <ul>
                        <li><a href="index.php">Ehemalige</a></li>
                    </ul>
                </ul>
                <ul>
                    <li><a href="https://www.uni-mainz.de/">JG|U Mainz</a></li>
                    <ul>
                        <li><a href="index.php">Ehemalige</a></li>
                    </ul>
                </ul>
                <li><a href="kontakt.php">Kontakt</a></li>
                <li><a href="news.php">News</a></li>
        </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
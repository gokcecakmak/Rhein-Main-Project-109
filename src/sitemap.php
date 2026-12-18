<?php 
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/db.php';

//All seminar types that exist in the database
$types = $pdo->query(
    "SELECT DISTINCT type FROM seminars WHERE hidden = 0 ORDER BY type = 'Andere Veranstaltungen', type"
)->fetchAll(PDO::FETCH_COLUMN);
?>

<?php require __DIR__ . '/header.php'; ?>

<section class="page-banner" style="background-image: url('img/banner-ueber-uns.jpg');">
    <div class="container">
        <h2 class="banner-title"><?= t('sitemap')?></h2>
    </div>
</section>

<div class="container breadcrumb">
    <a href="index.php" aria-label="<?= t('nav_home')?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l9 8h-3v9h-5v-6h-2v6H6v-9H3z"/></svg>
    </a>
    <span>/</span>
    <?= t('sitemap')?>
</div>

<div class="container page page-wide">
    <div class="with-sidebar">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="page-content">
            <h1><?= t('sitemap_title')?></h1>
            <ul class="sitemap">
                <li><a href="index.php"><?= t('nav_home')?></a></li>
                <li><a href="seminars.php"><?= t('nav_events')?></a></li>
                <ul>
                    <li><a href="index.php"><?= t('nav_current_events')?></a></li>
                    <?php foreach ($types as $t): ?>
                        <li>
                            <a href="seminars.php?type=<?= urlencode($t) ?>">
                                <?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8')?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <li><a href=""><?= t('nav_other_events')?></a></li>
                    <li><a href="archiv.php"><?= t('nav_archive')?></a></li>
                </ul>
                <li><a href="ueber-uns.php"><?= t('nav_about')?></a></li>
                <li><a href="personen.php"><?= t('nav_people')?></a></li>
                <ul>
                    <li><a href="https://www.tu-darmstadt.de/">TU Darmstadt</a></li>
                    <ul>
                        <li><a href="index.php"><?= t('former_members')?></a></li>
                    </ul>
                </ul>
                <ul>
                    <li><a href="https://www.uni-frankfurt.de/de">Goethe Universität Frankfurt</a></li>
                    <ul>
                        <li><a href="index.php"><?= t('former_members')?></a></li>
                    </ul>
                </ul>
                <ul>
                    <li><a href="https://www.uni-mainz.de/">JG|U Mainz</a></li>
                    <ul>
                        <li><a href="index.php"><?= t('former_members')?></a></li>
                    </ul>
                </ul>
                <li><a href="kontakt.php"><?= t('nav_contact')?></a></li>
        </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
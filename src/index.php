<?php require __DIR__ . '/header.php'; ?>

<!----- BANNER ----->
<section class="banner">
    <a href="seminars.php" class="button"><?= t('nav_current_events')?></a>
</section>

<!-----THREE COLUMNS----->
<section class="features">
    <div class="container">
        <div class="feature">
            <div class="icon">
                <img src="img/icon_info.png" alt="">
            </div>
            <h3><?= t('nav_about')?></h3>
            <p><?= t('home_about_text')?></p>
            <a href="ueber-uns.php" class="more">&raquo; <?= t('more')?></a>
        </div>

        <div class="feature highlight">
            <div class="icon">
                <img src="img/icon_kalender_orange.png" alt="">
            </div>
            <h3><?= t('nav_events')?></h3>
            <p><?= t('home_events_text')?></p>
            <a href="seminars.php" class="more">&raquo; <?= t('more')?></a>
        </div>

        <div class="feature">
            <div class="icon">
                <img src="img/icon_team.png" alt="">
            </div>
            <h3><?= t('nav_people')?></h3>
            <p><?= t('home_people_text')?></p>
            <a href="personen.php" class="more">&raquo; <?= t('more')?></a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
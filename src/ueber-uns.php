<?php require __DIR__ . '/header.php' ; ?>

<section class="page-banner" style="background-image: url('img/banner-ueber-uns.jpg');">
    <div class="container">
        <h2 class="banner-title"><?= t('about_bannerv') ?></h2>
    </div>
</section>
    <div class="container page page-wide">
    <div class="about-grid">
    
    <!-- Left: text -->
    <div class="about-text">
        <?php require __DIR__ . "/content/$lang/ueber-uns.php"; ?>
    </div>

    <!-- Right: map -->
    <div class="about-map">
        <h3><?= t('map_title_1') ?><br><?= t('map_title_2') ?></h3>
        <img class="zoomable" src="img/lageplan.png"
            alt="<?= t('map_alt') ?>"
            onclick="document.getElementById('map-dialog').showModal()">

        <dialog id="map-dialog" class="lightbox" onclick="this.close()">
            <button class="lightbox-close" aria-label="<?= t('close')?>">×</button>
            <img src="img/lageplan.png" alt="<?= t('map_alt')?>">
            <p class="lightbox-caption"><?=t('map_title_1') ?> - <?= t('map_title_2')?></p>
        </dialog>
    </div>
</div>

</div>

<?php require __DIR__ . '/footer.php'; ?>
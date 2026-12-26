<?php
//Reached via "Mehr erfahren" on the seminar list
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/db.php';

function e($t) {
    return htmlspecialchars($t ?? '', ENT_QUOTES, 'UTF-8');
}

//load seminar
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$seminar = null;
if ($id !== false && $id !== null){
    $stmt = $pdo->prepare("SELECT * FROM seminars WHERE id = ? AND hidden = 0");
    $stmt->execute([$id]);
    $seminar = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

//if not found-> 404
if ($seminar === null){
    http_response_code(404);
}

//sidebar for all seminar types
$types = $pdo->query(
    "SELECT DISTINCT type FROM seminars WHERE hidden = 0
    ORDER BY type = 'Andere Veranstaltungen', type"
)->fetchAll(PDO::FETCH_COLUMN);

//link to the list of a type but archive if seminar is in past
function list_link($type, $archive){
    $q = [];
    if ($type !== '') $q['type'] = $type;
    if ($archive) $q['archive'] = '1';
    return 'seminars.php' . ($q ? '?' . http_build_query($q) : '');
}

if ($seminar !== null){
    $start = strtotime($seminar['starts_at']);
    $end = !empty($seminar['ends_at']) ? strtotime($seminar['ends_at']) : null;
    $isPast = $start < time();
    $backLink = list_link($seminar['type'], $isPast);
    $pdfUrl = preg_match('#^https?://#i', $seminar['pdf_url'] ?? '') ? $seminar['pdf_url']:'';
}

require __DIR__ . '/header.php';
?>

<section class="page-banner" style="background-image: url('img/banner.jpg');">
    <div class="container">
        <h2 class="banner-title"><?= $seminar ? e($seminar['type']) : t('nav_events') ?></h2>
    </div>
</section>

<div class="container breadcrumb">
    <a href="index.php" aria-label="<?= t('nav_home') ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l9 8h-3v9h-5v-6h-2v6H6v-9H3z"/></svg>
    </a>
    <span></span>
    <a href="seminar.php"><?= t('nav_events')?></a>
    <?php if ($seminar): ?>
        <span>/</span>
        <a href="<?= e(list_link($seminar['type'], false))?>"><?= e($seminar['type']) ?></a>
    <?php endif; ?>
</div>

<div class="container page page-wide">
    <div class="with-sidebar">

                <!-- Sidebar: same as on the seminar list -->
        <?php
        $sideType    = $seminar ? $seminar['type'] : '';
        $sideArchive = $seminar ? $isPast : false;
        ?>
        <aside class="sidebar">
            <ul>
                <li><a href="seminars.php" class="<?= $sideType === '' && !$sideArchive ? 'active' : '' ?>"><?= t('nav_current_events') ?></a></li>
                <?php foreach ($types as $t): ?>
                    <li>
                        <a href="<?= e(list_link($t, false)) ?>" class="<?= $sideType === $t && !$sideArchive ? 'active' : '' ?>"><?= e($t) ?></a>
                    </li>
                <?php endforeach; ?>
                <li><a href="seminars.php?archive=1" class="<?= $sideArchive ? 'active' : '' ?>"><?= t('nav_archive') ?></a></li>
            </ul>
        </aside>

        <div class="page-content seminar-detail">
            <?php if ($seminar === null):?>
                <p class="no-results"><?=t('seminar_not_found')?></p>
                <p><a class="back-link" href="seminars.php">&laquo; <?= t('back_overview') ?></a></p>
            <?php else: ?>
                <h1><?= e($seminar['title']) ?></h1>
                <?php if (!empty($seminar['subtitle'])): ?>
                    <p class="seminar-subtitle"><?= e($seminar['subtitle']) ?></p>
                <?php endif; ?>
                <div class="detail-type">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h2V2h2v2h6V2h2v2h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm0 6v10h14V10H5z"/></svg>
                    <?= e($seminar['type'])?>
                </div>

                <p class="detail-when">
                    <?= t('date_label') ?>: <?= date(t_raw('date_format'), $start)?><br>
                    <?= t('time_label') ?>: <?= date('H:i', $start)?><?= $end ? '-' . date('H:i', $end) : '' ?><?= t('time_suffix') ?>
                </p>

                <?php if (!empty($seminar['abstract'])): ?>
                    <div class="detail-abstract"><?= nl2br(e($seminar['abstract'])) ?></div>
                <?php endif; ?>

                <h2><?= t('speaker')?></h2>
                <p>
                    <?= e($seminar['speaker'])?><?php if(!empty($seminar['speaker_affiliation'])): ?>,
                        <strong><?= e($seminar['speaker_affiliation']) ?></strong><?php endif; ?>
                </p>

                <h2><?= t('location')?></h2>
                <p><?= nl2br(e($seminar['location']))?><?php if (!empty($seminar['room'])): ?><br><?= e($seminar['room']) ?><?php endif; ?></p>

                <?php if (!empty($seminar['organizer'])): ?>
                    <h2><?= t('organizer') ?></h2>
                    <p><?= e($seminar['organizer'])?></p>
                <?php endif; ?>

                <?php if(!empty($seminar['partners'])): ?>
                    <h2><?= t('partners')?></h2>
                    <p><?= e($seminar['partners'])?></p>
                <?php endif; ?>

                <div class="detail-actions">
                    <span class="pill"><?= t('no_registration')?></span>
                    <?php if ($pdfUrl !== ''):?>
                        <a class="pill pill-dark" href="<?= e($pdfUrl)?>" target="_blank" rel="noopener">PDF</a>
                    <?php else: ?>
                        <!-- there is no pdf file, print dialog can save page as pdf-->
                         <button type="button" class="pill pill-dark" onclick="window.print()"><?= t('print_pdf')?></button>
                    <?php endif;?>
                </div>

                <p><a class="back-link" href="<?= e($backLink) ?>">&laquo; <?= t('back_overview')?></a></p>
            <?php endif;?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
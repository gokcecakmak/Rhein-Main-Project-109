<?php 
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/db.php';

$location = is_string($_GET['location'] ?? null) ? $_GET['location'] : '';

//former=1 means former members (ehemalige) instead of current ones
$former = ($_GET['former'] ?? '') === '1';

$universities = [
    'Darmstadt' => 'TU Darmstadt',
    'Frankfurt' => 'Goethe Universität Frankfurt',
    'Mainz' => 'JG|U Mainz',
];

$sidebarLinks = [];
foreach($universities as $loc => $label){
    $sidebarLinks[] = [
        'label' => $label,
        'href' => 'personen.php?location=' . urlencode($loc),
        'active' => $location === $loc && !$former,
    ];
    if ($location === $loc){
        $sidebarLinks[] = [
            'label' => t_raw('former_members'),
            'href' => 'personen.php?location=' . urlencode($loc) . '&former=1',
            'active' => $former,
            'sub' => true,
        ];
    }
}

$people = [];
if ($location !== ''){
    $stmt = $pdo->prepare("SELECT * FROM people WHERE location = ? AND former = ?");
    $stmt->execute([$location, $former ? 1 : 0]);
    $people = $stmt->fetchAll(PDO::FETCH_ASSOC);

    //sort by lastname
    usort($people, function ($a, $b){
        $lastA = substr(strrchr(' ' . $a['name'], ' '), 1);
        $lastB = substr(strrchr(' ' . $b['name'], ' '), 1);
        return strcoll($lastA, $lastB) ?: strcmp($a['name'], $b['name']);
    });
}

require __DIR__ . '/header.php'; ?>

<section class="page-banner" style="background-image: url('img/banner-ueber-uns.jpg');">
    <div class="container">
        <h2 class="banner-title"><?= t('nav_people')?></h2>
    </div>
</section>

<div class="container breadcrumb">
    <a href="index.php" aria-label="<?= t('nav_home')?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l9 8h-3v9h-5v-6h-2v6H6v-9H3z"/></svg>
    </a>
    <span>/</span>
    <?= t('nav_people')?>
</div>

<div class="container page page-wide">
    <div class="with-sidebar">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="page-content">
            <h1><?= t('people_title')?></h1>
            <p><?= t('people_intro')?><a href="">Darmstadt</a>, <a href="">Frankfurt</a> und <a href="">Mainz</a>.
            <span></span>
            <p><?= t('people_full_list')?><br>
                <a class="icon-link" href="https://www.mathematik.tu-darmstadt.de/stochastik/startseite_agsto/index.de.jsp" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>Website der AG Stochastik, Darmstadt
                </a><br>
                <a class="icon-link" href="https://www.fb12.uni-frankfurt.de/115762932/Stochastik_und_Finanzmathematik" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>Website der AG Stochastik, Frankfurt
                </a><br>
                <a class="icon-link" href="https://www.stochastik.mathematik.uni-mainz.de/" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>Website der AG Stochastik, Mainz
                </a>
            </p>
            <?php if ($former): ?>
                <h2><?= t('former_members') ?></h2>
            <?php endif; ?>
            <?php if ($location !== '' && empty($people)): ?>
                <p class="no-results"><?= $former ? t('no_former_people') : t('no_people') ?></p>
            <?php endif; ?>
            <?php if ($location !== ''): ?>
                <?php require __DIR__ . '/people-grid.php'; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
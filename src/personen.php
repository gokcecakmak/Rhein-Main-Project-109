<?php 

$location = is_string($_GET['location'] ?? null) ? $_GET['location'] : '';

$sidebarLinks =[
    ['label' => 'TU Darmstadt', 'href' => 'personen.php?location=Darmstadt', 'active' => $location === 'Darmstadt'],
    ['label' => 'Goethe Universität Frankfurt', 'href' => 'personen.php?location=Frankfurt', 'active' => $location === 'Frankfurt'],
    ['label' => 'JG|U Mainz', 'href' => 'personen.php?location=Mainz', 'active' => $location === 'Mainz'],
];

require __DIR__ . '/header.php'; ?>

<section class="page-banner" style="background-image: url('img/banner-ueber-uns.jpg');">
    <div class="container">
        <h2 class="banner-title">Personen</h2>
    </div>
</section>

<div class="container breadcrumb">
    <a href="index.php" aria-label="Startseite">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l9 8h-3v9h-5v-6h-2v6H6v-9H3z"/></svg>
    </a>
    <span>/</span>
    <a href="personen.php">Personen</a>
</div>

<div class="container page page-wide">
    <div class="with-sidebar">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="page-content">
            <h1>Arbeitsgruppen Stochastik</h1>
            <p>Hier finden Sie die Wissenschaftlerinnen und Wissenschaftler im Bereich Stochastik der Universitäten <a href="">Darmstadt</a>, <a href="">Frankfurt</a> und <a href="">Mainz</a>.
            <span></span>
            <p>Für eine vollständige Liste aller Mitarbeiter der entsprechenden Arbeitsgruppen benutzen Sie bitte folgende externe Links:<br>
                <a class="icon-link" href="https://www.mathematik.tu-darmstadt.de/stochastik/startseite_agsto/index.de.jsp" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>Website der AG Stochastik, Darmstadt
                </a><br>
                <a class="icon-link" href="https://www.fb12.uni-frankfurt.de/115762932/Stochastik_und_Finanzmathematik" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>Website der AG Stochastik, Frankfurt
                </a><br>
                <a class="icon-link" href="https://www.stochastik.mathematik.uni-mainz.de/" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>Website der AG Stochastik, Mainz
                </a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
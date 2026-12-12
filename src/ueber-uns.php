<?php require __DIR__ . '/header.php' ; ?>

<section class="page-banner" style="background-image: url('img/banner-ueber-uns.jpg');">
    <div class="container">
        <h2 class="banner-title">Rhein-Main Universitäten</h2>
    </div>
</section>
    <div class="container page page-wide">
    <div class="about-grid">
    
    <!-- Left: text -->
    <div class="about-text">
        <h1>Über uns</h1>

        <p>Stochastik Rhein-Main ist eine Kooperation der Arbeitsgruppen im Bereich Wahrscheinlichkeitstheorie und Statistik der Universitäten Darmstadt, Frankfurt und Mainz. Ziel ist die engere Vernetzung aller Beteiligten unter Ausnutzung der räumlichen Nähe der beteiligten Universitäten, zum Beispiel durch den gegenseitigen Besuch von Seminaren, gemeinsame Sommer- und Winterschulen oder gemeinsame Kolloquia. Stochastik Rhein-Main ist eine Initiative im Rahmen der strategischen <a href="https://www.tu-darmstadt.de/universitaet/allianzen_netzwerke/allianz_rhein_main_universitaeten/index.de.jsp"
            target="_blank" rel="noopener">Allianz Rhein-Main-Universitäten</a>.</p>

        <p>Diese Website gibt einen Überblick über die aktuellen sowie vergangenen Veranstaltungen im Rhein-Main-Gebiet in der Stochastik, sowie über die aktuell anwesenden Wissenschaftlerinnen und Wissenschaftler.</p>

        <h2>Nehmen Sie Kontakt zu uns auf!</h2>
        <p>Kommentare, Anfragen und Anregungen werden gerne entgegengenommen - bitte benutzen Sie dazu unsere <a href="kontakt.php">Kontaktseite</a>.</p>
    </div>

    <!-- Right: map -->
    <div class="about-map">
        <h3>Die Rhein-Main-Universitäten<br>Geografische Lage</h3>
        <img class="zoomable" src="img/lageplan.png"
            alt="Lageplan der Universitäten Darmstadt, Frankfurt und Mainz"
            onclick="document.getElementById('map-dialog').showModal()">

        <dialog id="map-dialog" class="lightbox" onclick="this.close()">
            <button class="lightbox-close" aria-label="Schließen">×</button>
            <img src="img/lageplan.png" alt="Lageplan der Universitäten Darmstadt, Frankfurt und Mainz">
            <p class="lightbox-caption">Die Rhein-Main-Universitäten – Geografische Lage</p>
        </dialog>
    </div>
</div>

</div>

<?php require __DIR__ . '/footer.php'; ?>
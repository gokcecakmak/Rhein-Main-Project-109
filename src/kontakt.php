<?php require __DIR__ . '/header.php'; ?>

<section class="page-banner" style="background-image: url('img/banner-ueber-uns.jpg');">
    <div class="container">
        <h2 class="banner-title">Kontakt</h2>
    </div>
</section>

<div class="container breadcrumb">
    <a href="index.php" aria-label="Startseite">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l9 8h-3v9h-5v-6h-2v6H6v-9H3z"/></svg>
    </a>
    <span>/</span>
    <a href="kontakt.php">Kontakt</a>
</div>

<div class="container page page-wide">
    <div class="contact-grid">

        <!-- Left: contact form (sending is done by the backend later) -->
        <div>
            <h1>Kontaktformular</h1>
            <form class="contact-form" method="post" action="#">

                <fieldset>
                    <legend>Persönliche Daten</legend>
                    <label for="name">Name *</label>
                    <input type="text" id="name" name="name" required>

                    <label for="email">E-Mail *</label>
                    <input type="email" id="email" name="email" required>

                    <label for="phone">Telefonnummer</label>
                    <input type="tel" id="phone" name="phone">
                </fieldset>

                <fieldset>
                    <legend>Mitteilung</legend>
                    <label for="subject">Betreff</label>
                    <input type="text" id="subject" name="subject">

                    <label for="message">Mitteilung</label>
                    <textarea id="message" name="message" rows="5"></textarea>
                </fieldset>

                <fieldset>
                    <legend>Nachricht senden</legend>
                    <label for="recipient">Empfänger *</label>
                    <select id="recipient" name="recipient" required>
                        <option value="">Bitte wählen</option>
                        <option value="darmstadt">TU Darmstadt</option>
                        <option value="frankfurt">Goethe-Universität Frankfurt</option>
                        <option value="mainz">JGU Mainz</option>
                    </select>

                    <button type="submit" class="form-submit">Senden</button>
                </fieldset>

            </form>
        </div>

        <!-- Right: addresses -->
        <div class="contact-addresses">
            <h2>Postanschriften</h2>

            <p><strong>Fachbereich Mathematik - Stochastik</strong><br>
            Technische Universität Darmstadt<br>
            Schlossgartenstraße 7<br>
            64289 Darmstadt</p>

            <p><strong>Institut für Mathematik - Fachbereich Stochastik</strong><br>
            Johann Wolfgang Goethe-Universität Frankfurt<br>
            Postfach 111932, Fach 187<br>
            60054 Frankfurt am Main</p>

            <p><strong>Institut für Mathematik - AG Stochastik</strong><br>
            Johannes Gutenberg-Universität Mainz<br>
            Staudingerweg 9<br>
            55128 Mainz</p>

            <p>
                <a class="icon-link" href="mailto:info@stochastik-rhein-main.de">
                    <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="1"/><path d="M3 6l9 7 9-7"/></svg>info@stochastik-rhein-main.de
                </a><br>
                <a class="icon-link" href="https://www.stochastik-rhein-main.de" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>www.stochastik-rhein-main.de
                </a>
            </p>
        </div>

    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
<?php
require_once __DIR__ . '/db.php';

function e($t) {
    return htmlspecialchars($t ?? '', ENT_QUOTES, 'UTF-8');
}

// ---------- 1. Read the filters from the URL ----------

// ?type=...  (from the sidebar)
$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';

// ?archive=1 searches for past seminars instead of upcoming ones
$archive = ($_GET['archive'] ?? '') === '1';

// Reads one date from three dropdowns (e.g. from_d, from_m, from_y).
// Returns "YYYY-MM-DD", or null if not all three are filled in / the date doesn't exist.
function read_date($prefix) {
    $d = (int)($_GET[$prefix . '_d'] ?? 0);
    $m = (int)($_GET[$prefix . '_m'] ?? 0);
    $y = (int)($_GET[$prefix . '_y'] ?? 0);
    if ($d && $m && $y && checkdate($m, $d, $y)) {
        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }
    return null;
}
$from = read_date('from');
$to   = read_date('to');

// ---------- 2. Sidebar: all types that exist in the database ----------
$types = $pdo->query(
    "SELECT DISTINCT type FROM seminars WHERE hidden = 0 ORDER BY type = 'Andere Veranstaltungen', type"
)->fetchAll(PDO::FETCH_COLUMN);

// ---------- 3. Build the query ----------
$sql = "SELECT * FROM seminars WHERE hidden = 0";
$params = [];

if ($from !== null || $to !== null) {
    // A period was chosen: show everything in that period (also past seminars)
    if ($from !== null) {
        $sql .= " AND starts_at >= ?";
        $params[] = $from . ' 00:00:00';
    }
    if ($to !== null) {
        $sql .= " AND starts_at <= ?";
        $params[] = $to . ' 23:59:59';
    }
} elseif ($archive){
    //Archive
    $sql .= " AND starts_at < NOW()";
} else {
    // No period: only upcoming seminars
    $sql .= " AND starts_at >= NOW()";
}

if ($type !== '') {
    $sql .= " AND type = ?";
    $params[] = $type;
}

//Archive: newest first. Upcoming: soonest first
$sql .= $archive ? " ORDER BY starts_at DESC" : " ORDER BY starts_at ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$seminars = $stmt->fetchAll(PDO::FETCH_ASSOC);

//Title for banner + breadcrumb: the chosen type
if ($archive){
    $pageTitle = $type !== '' ? 'Archiv' . $type : 'Archiv';
} else {
    $pageTitle = $type !== '' ? $type : 'Aktuelle Veranstaltungen';
}

//builds a link to the page
function seminars_link($type, $archive){
    $q = [];
    if ($type !== '')$q['type'] = $type;
    if ($archive) $q['archive'] = '1';
    return 'seminars.php' . ($q ? '?' . http_build_query($q) : '');
}

// Prints the day / month / year dropdowns for one date
function date_selects($prefix) {
    $months = ['Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];

    echo '<select name="' . $prefix . '_d" aria-label="Tag"><option value=""></option>';
    for ($i = 1; $i <= 31; $i++) {
        $sel = (int)($_GET[$prefix . '_d'] ?? 0) === $i ? ' selected' : '';
        echo "<option value=\"$i\"$sel>$i</option>";
    }
    echo '</select>';

    echo '<select name="' . $prefix . '_m" aria-label="Monat"><option value=""></option>';
    foreach ($months as $i => $name) {
        $num = $i + 1;
        $sel = (int)($_GET[$prefix . '_m'] ?? 0) === $num ? ' selected' : '';
        echo "<option value=\"$num\"$sel>$name</option>";
    }
    echo '</select>';

    echo '<select name="' . $prefix . '_y" aria-label="Jahr"><option value=""></option>';
    for ($y = (int)date('Y') + 2; $y >= 2000; $y--) {   // archive goes back to 2000
        $sel = (int)($_GET[$prefix . '_y'] ?? 0) === $y ? ' selected' : '';
        echo "<option value=\"$y\"$sel>$y</option>";
    }
    echo '</select>';
}

require __DIR__ . '/header.php';
?>

<section class="page-banner" style="background-image: url('img/banner.jpg');">
    <div class="container">
        <h2 class="banner-title"><?= e($pageTitle) ?></h2>
    </div>
</section>

<div class="container breadcrumb">
    <a href="index.php" aria-label="Startseite">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l9 8h-3v9h-5v-6h-2v6H6v-9H3z"/></svg>
    </a>
    <span>/</span>
    <a href="seminars.php">Veranstaltungen</a>
    <span>/</span>
    <?= e($pageTitle) ?>
</div>

<div class="container page page-wide">
    <div class="with-sidebar">

        <!-- Sidebar: types from the database -->
        <aside class="sidebar">
            <ul>
                <li><a href="seminars.php" class="<?= $type === '' && !$archive ? 'active' : '' ?>">Aktuelle Veranstaltungen</a></li>
                <?php foreach ($types as $t): ?>
                    <li>
                        <a href="<?= e(seminars_link($t, $archive)) ?>" class="<?= $type === $t ? 'active' : '' ?>"><?= e($t) ?></a>
                    </li>
                <?php endforeach; ?>
                <li><a href="seminars.php?=archive=1" class="<?= $archive && $type === '' ? 'active' : '' ?>">Archiv</a></li>
            </ul>
        </aside>

        <div class="page-content">

            <!-- Filter box -->
            <form method="get" class="filter-box">
                <?php if ($type !== ''): ?>
                    <input type="hidden" name="type" value="<?= e($type) ?>">
                <?php endif; ?>

                <p>Sie können die Liste der angezeigten Veranstaltungen filtern. Um wieder alle
                   Veranstaltungen zu sehen, setzen Sie den Filter bitte zurück.</p>

                <div class="filter-dates">
                    Zeitraum von <?php date_selects('from'); ?>
                    bis <?php date_selects('to'); ?>
                </div>

                <div class="filter-buttons">
                    <button type="submit">Filter anwenden</button>
                    <a class="filter-reset" href="seminars.php<?= $type !== '' ? '?type=' . urlencode($type) : '' ?>">zurücksetzen</a>
                </div>
            </form>

            <!-- Seminar list -->
            <?php if (empty($seminars)): ?>
                <p class="no-results">Momentan konnten leider keine Veranstaltungen gefunden werden.</p>
            <?php endif; ?>

            <?php foreach ($seminars as $s): ?>
                <?php $time = strtotime($s['starts_at']); ?>
                <article class="seminar-item">
                    <div class="date-badge"><?= date('d.m.Y', $time) ?></div>
                    <div class="seminar-body">
                        <h3><?= e($s['title']) ?></h3>
                        <div class="seminar-meta">
                            <?= e($s['type']) ?> &nbsp;|&nbsp; <?= date('H:i', $time) ?> Uhr
                        </div>
                        <?php if (!empty($s['speaker'])): ?>
                            <p><strong>Referent:</strong> <?= e($s['speaker']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($s['location'])): ?>
                            <p><strong>Ort:</strong> <?= e($s['location']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($s['abstract'])): ?>
                            <p class="abstract"><?= nl2br(e($s['abstract'])) ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>

            <p class="archive-link">
                <?php if ($archive):?>
                    <a href="<?= e(seminars_link($type, false)) ?>">&raquo; Aktuelle Veranstaltungen<?= $type !== '' ? ' ' . e($type) : ''?></a>
                <?php else: ?>
                    <a href="<?= e(seminars_link($type, true)) ?>">&raquo; Archiv<?= $type !== '' ? ' ' . e($type) : ''?></a>
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
<?php
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/db.php';

function e($t) {
    return htmlspecialchars($t ?? '', ENT_QUOTES, 'UTF-8');
}

// ---------- 1. Read the filters from the URL ----------

// ?type=...  (from the sidebar)
$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';

// ?archive=1 searches for past seminars instead of upcoming ones
$archive = ($_GET['archive'] ?? '') === '1';

// search term (in archive page only)
$q = $archive && is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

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

if ($q !== ''){
    //can search title, speaker, abstract and location
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $sql .= " AND (title LIKE ? OR speaker LIKE ? OR abstract LIKE ? OR location LIKE ?)";
    array_push($params, $like, $like, $like, $like);
}

//Archive: newest first. Upcoming: soonest first
$sql .= $archive ? " ORDER BY starts_at DESC" : " ORDER BY starts_at ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$seminars = $stmt->fetchAll(PDO::FETCH_ASSOC);

//Title for banner + breadcrumb: the chosen type
if ($archive){
    $pageTitle = $type !== '' ? t_raw('nav_archive') . ' ' . $type : t_raw('nav_archive');
} else {
    $pageTitle = $type !== '' ? $type : t_raw('nav_current_events');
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
    $months = t_raw('months');

    echo '<select name="' . $prefix . '_d" aria-label="' . t('day') . '"><option value=""></option>';
    for ($i = 1; $i <= 31; $i++) {
        $sel = (int)($_GET[$prefix . '_d'] ?? 0) === $i ? ' selected' : '';
        echo "<option value=\"$i\"$sel>$i</option>";
    }
    echo '</select>';

    echo '<select name="' . $prefix . '_m" aria-label="' . t('month') . '"><option value=""></option>';
    foreach ($months as $i => $name) {
        $num = $i + 1;
        $sel = (int)($_GET[$prefix . '_m'] ?? 0) === $num ? ' selected' : '';
        echo "<option value=\"$num\"$sel>$name</option>";
    }
    echo '</select>';

    echo '<select name="' . $prefix . '_y" aria-label="' . t('year') .'"><option value=""></option>';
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
    <a href="index.php" aria-label="<?= t('nav_home') ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l9 8h-3v9h-5v-6h-2v6H6v-9H3z"/></svg>
    </a>
    <span>/</span>
    <a href="seminars.php"><?= t('nav_events') ?></a>
    <span>/</span>
    <?= e($pageTitle) ?>
</div>

<div class="container page page-wide">
    <div class="with-sidebar">

        <!-- Sidebar: types from the database -->
        <aside class="sidebar">
            <ul>
                <li><a href="seminars.php" class="<?= $type === '' && !$archive ? 'active' : '' ?>"><?= t('nav_current_events') ?></a></li>
                <?php foreach ($types as $t): ?>
                    <li>
                        <a href="<?= e(seminars_link($t, false)) ?>" class="<?= $type === $t && !$archive ? 'active' : '' ?>"><?= e($t) ?></a>
                    </li>
                <?php endforeach; ?>
                <li><a href="seminars.php?archive=1" class="<?= $archive ? 'active' : '' ?>"><?= t('nav_archive') ?></a></li>
            </ul>
        </aside>

        <div class="page-content">

            <!-- Filter box -->
            <form method="get" class="filter-box">
                <?php if ($type !== ''): ?>
                    <input type="hidden" name="type" value="<?= e($type) ?>">
                <?php endif; ?>
                <?php if ($archive): ?>
                    <input type="hidden" name="archive" value="1">
                <?php endif; ?>
                <p><?= t('filter_intro')?></p>
                <?php if ($archive): ?>
                    <div class="archive-search">
                        <label for="archive-q"><?= t('archive_search') ?></label>
                        <input type="search" id="archive-q" name="q" value="<?= e($q) ?>" placeholder="<?= t('archive_search_placeholder')?>">
                        <button type="submit"><?= t('search_button')?></button>
                    </div>
                <?php endif; ?>

                <div class="filter-dates">
                    <?= t('filter_from') ?> <?php date_selects('from'); ?>
                    <?= t('filter_to') ?> <?php date_selects('to'); ?>
                </div>

                <div class="filter-buttons">
                    <button type="submit"><?= t('filter_apply') ?></button>
                    <a class="filter-reset" href="<?= e(seminars_link($type, $archive)) ?>"><?=t('filter_reset') ?></a>
                </div>
            </form>

            <!-- Seminar list -->
            <?php if (empty($seminars)): ?>
                <p class="no-results"><?= t('no_events') ?></p>
            <?php endif; ?>

            <?php foreach ($seminars as $s): ?>
                <?php $time = strtotime($s['starts_at']); ?>
                <article class="seminar-item">
                    <div class="date-badge"><?= date(t_raw('date_format'), $time) ?></div>
                    <div class="seminar-body">
                        <h3><a href="seminar.php?id=<?= (int)$s['id']?>"><?= e($s['title'])?></a></h3>
                        <?php if (!empty($s['subtitle'])): ?>
                            <p class="seminar-subtitle"><?= e($s['subtitle']) ?></p>
                        <?php endif; ?>
                        <div class="seminar-meta">
                            <?= e($s['type']) ?> &nbsp;|&nbsp; <?= date('H:i', $time) ?><?= !empty($s['ends_at']) ? '-' . date('H:i', strtotime($s['ends_at'])) : '' ?><?= t('time_suffix') ?>
                        </div>
                        <?php if (!empty($s['speaker'])): ?>
                            <p><strong><?= t('speaker') ?>:</strong> <?= e($s['speaker']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($s['location'])): ?>
                            <p><strong><?= t('location') ?>:</strong> <?= e($s['location']) ?><?= !empty($s['room']) ? ', ' . e($s['room']) : '' ?></p>
                        <?php endif; ?>
                        <?php if (!empty($s['abstract'])): ?>
                            <p class="abstract"><?= e(mb_strimwidth($s['abstract'], 0, 300, ' ...', 'UTF-8'))?></p>
                        <?php endif; ?>
                        <a class="more" href="seminar.php?id=<?= (int)$s['id']?>">&raquo; <?= t('more')?></a>
                    </div>
                </article>
            <?php endforeach; ?>

            <p class="archive-link">
                <?php if ($archive):?>
                    <a href="<?= e(seminars_link($type, false)) ?>">&raquo; <?= t('nav_current_events') ?><?= $type !== '' ? ' ' . e($type) : ''?></a>
                <?php else: ?>
                    <a href="<?= e(seminars_link($type, true)) ?>">&raquo; <?= t('nav_archive') ?><?= $type !== '' ? ' ' . e($type) : ''?></a>
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
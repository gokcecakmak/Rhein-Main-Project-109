<?php
require __DIR__ . '/db.php';

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';

$sql = "SELECT * FROM seminars
        WHERE hidden = 0 AND starts_at >= NOW()";
$params = [];

if ($type !== ''){
    $sql .= " AND type = ?";
    $params[] = $type;
}

$sql .= " ORDER BY starts_at ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$seminars = $stmt->fetchAll();

function e($t) {
    return htmlspecialchars($t ?? '', ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/header.php';
?>

<div class="container">
    <h1>Upcoming seminars</h1>

    <!-----type filter----->
    <form method="get">
        <select name="type" onchange="this.form.submit()">
            <option value="">All types</option>
            <option value="Oberseminar" <?= $type ==='Oberseminar' ? 'selected' : ''?>>Oberseminar</option>
            <option value="Workshop" <?= $type === 'Workshop' ? 'selected' : ''?>>Workshop</option>
            <option value="Rhein-Main-Colloquium" <?= $type === 'Rhein-Main-Colloquium' ? 'selected' : '' ?>>Rhein-Main-Colloquium</option>
        </select>
    </form>

    <?php if (empty($seminars)): ?>
        <p>No upcoming seminars.</p>
    <?php endif; ?>

    <?php foreach ($seminars as $s): ?>
        <article>
            <div><?= e($s['type']) ?></div>
            <h3><?= e($s['title']) ?></h3>
            <div><?= e($s['speaker']) ?> - <?= date('d M Y, H:i', strtotime($s['starts_at'])) ?> - <?= e($s['location']) ?></div>
            <p><?= e($s['abstract'])?></p>
        </article>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/footer.php'; ?>
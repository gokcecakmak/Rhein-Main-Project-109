<?php 
if (!isset($sidebarLinks)){
    $infoPages = [
        'kontakt.php' => 'Kontakt',
        'impressum.php' => 'Impressum',
        'datenschutz.php' => 'Datenschutz',
        'sitemap.php' => 'Site map',
    ];
    $sidebarLinks = [];
    foreach ($infoPages as $file => $label){
        $sidebarLinks[] = ['label' => $label, 'href' => $file, 'active' => $current === $file];
    }
}
?>

<aside class="sidebar">
    <ul>
        <?php foreach ($sidebarLinks as $link): ?>
            <li>
                <a href="<?= htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') ?>" class="<?= $link['active'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8')?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</aside>
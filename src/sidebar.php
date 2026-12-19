<?php 
if (!isset($sidebarLinks)){
    $infoPages = [
        'kontakt.php' => t_raw('nav_contact'),
        'impressum.php' => t_raw('imprint'),
        'datenschutz.php' => t_raw('privacy'),
        'sitemap.php' => t_raw('sitemap'),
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
            <li class="<?= !empty($link['sub']) ? 'sidebar-sub' : '' ?>">
                <a href="<?= htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') ?>" class="<?= $link['active'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8')?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</aside>
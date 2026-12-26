<?php

if(!function_exists('safe_url')){
    function safe_url($url){
        return preg_match('#^https?://#i', (string)$url) ? $url : '';
    }
}
?>
<div class="people-grid">
    <?php foreach ($people as $p): ?>
        <?php
        $name = htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8');
        $email = $p['email'] ?? '';
        $website = safe_url($p['website'] ?? '');
        $photo = $p['photo'] ?? '';
        ?>
        <article class="person">
            <div class="person-photo">
                <?php if ($photo !== ''): ?>
                    <img src="img/people/<?= htmlspecialchars(basename($photo), ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= $name ?>" loading="lazy">
                <?php else: ?>
                    <!--placeholder when there is no photo-->
                    <svg viewBox="0 0 100 130" aria-hidden="true"><circle cx="50" cy="45" r="22"/><path d="M10 130c0-28 18-46 40-46s40 18 40 46z"/></svg>
                <?php endif; ?>
            </div>

            <div class="person-info">
                <h3><?= $name ?></h3>
                <?php if ($email !== ''): ?>
                    <a class="icon-link" href="mailto:<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8')?>">
                        <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="1"/><path d="M3 6l9 7 9-7"/></svg><?= t('email')?>
                    </a><br>
                <?php endif; ?>

                <?php if ($website !== ''):?>
                    <a class="icon-link" href="<?= htmlspecialchars($website, ENT_QUOTES, 'UTF-8')?>" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg><?= t('web_profile') ?>
                    </a>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
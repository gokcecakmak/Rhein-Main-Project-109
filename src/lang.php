<?php
// ============================================================
// Language handling (German / English)
//
// - ?lang=en or ?lang=de in the URL switches the language
//   (the "Languages" menu in the top bar links to that).
// - The choice is remembered in a cookie for one year.
// - Default language: German.
//
// In the pages, write t('nav_events') inside a short echo tag -> "Veranstaltungen" / "Events"
// The texts are in lang/de.php and lang/en.php.
// ============================================================

$supportedLangs = ['de', 'en'];

if (in_array($_GET['lang']??'', $supportedLangs, true)){
    $lang = $_GET['lang'];
    //must run before any HTML is sent, so lang.php is loaded at the very top of each page
    setcookie('lang', $lang, [
        'expires' => time() + 365 * 24 * 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
} elseif (in_array($_COOKIE['lang'] ?? '', $supportedLangs, true)){
    $lang = $_COOKIE['lang'];
} else {
    $lang = 'de';
}

$texts = require __DIR__ . "/lang/$lang.php";

/**translated text, already escaped fro HTML */
function t($key){
    global $texts;
    return htmlspecialchars($texts[$key] ?? $key, ENT_QUOTES, 'UTF-8');
}

/**translated value without escaping for lists like month names */
function t_raw($key){
    global $texts;
    return $texts[$key] ?? $key;
}

/**Link to the current page in another language; keeps the other URL parameters, e.g. seminars.php?type=Workshop -> seminars.phptype=Workshop&lang=en */
function lang_url($newLang){
    $params = $_GET;
    $params['lang'] = $newLang;
    return htmlspecialchars('?' . http_build_query($params), ENT_QUOTES, 'UTF-8');
}

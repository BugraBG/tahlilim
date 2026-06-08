<?php
// basit dil destegi (tr/en). turkce metin anahtar: t('Merhaba') tr'de aynen
// doner, en'de lang/en.php'deki karsiligi. karsilik yoksa turkcesi kaliyor.

function i18n_init()
{
    // once session, sonra cookie, sonra varsayilan dil
    if (isset($_SESSION['lang'])) {
        $lang = $_SESSION['lang'];
    } else if (isset($_COOKIE['lang'])) {
        $lang = $_COOKIE['lang'];
    } else if (defined('DEFAULT_LANG')) {
        $lang = DEFAULT_LANG;
    } else {
        $lang = 'tr';
    }

    // ?lang=en / ?lang=tr ile dil degistirilebiliyor
    if (isset($_GET['lang'])) {
        $req = strtolower($_GET['lang']);
        if ($req == 'tr' || $req == 'en') {
            $lang = $req;
            $_SESSION['lang'] = $lang;
            setcookie('lang', $lang, time() + 31536000, '/');
        }
    }

    if ($lang != 'tr' && $lang != 'en') {
        $lang = 'tr';
    }
    $GLOBALS['__lang'] = $lang;
}

function current_lang()
{
    if (isset($GLOBALS['__lang'])) {
        return $GLOBALS['__lang'];
    }
    return 'tr';
}

// ceviri. ekstra parametre verilirse %s %d gibi yerlere yerlesir.
function t($tr)
{
    static $map = null;
    $out = $tr;

    if (current_lang() == 'en') {
        if ($map === null) {
            $file = __DIR__ . '/lang/en.php';
            if (is_file($file)) {
                $map = require $file;
            } else {
                $map = array();
            }
        }
        if (isset($map[$tr])) {
            $out = $map[$tr];
        }
    }

    // t('...', $deger) seklinde ekstra parametreler
    $args = func_get_args();
    array_shift($args); // ilki $tr, onu cikar
    if (count($args) > 0) {
        $out = vsprintf($out, $args);
    }
    return $out;
}

// js tarafina gondermek icin ceviri haritasi (tr'de bos donuyor)
function i18n_map()
{
    if (current_lang() != 'en') {
        return array();
    }
    $file = __DIR__ . '/lang/en.php';
    if (is_file($file)) {
        return require $file;
    }
    return array();
}

// su anki sayfanin url'i, sadece lang parametresi degisiyor
function lang_url($lang)
{
    if (isset($_SERVER['REQUEST_URI'])) {
        $uri = $_SERVER['REQUEST_URI'];
    } else {
        $uri = '/';
    }
    $uri = preg_replace('/([?&])lang=[^&]*/', '$1', $uri);
    $uri = rtrim($uri, '?&');
    if (strpos($uri, '?') !== false) {
        $sep = '&';
    } else {
        $sep = '?';
    }
    return $uri . $sep . 'lang=' . $lang;
}

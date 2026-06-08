<?php
// her sayfanin ust kismi: navbar + head + acilis ekrani.
// icerik <main class="container"> icine giriyor, footer.php kapatiyor.

require_once __DIR__ . '/auth.php';

$page_title   = isset($page_title) ? $page_title : APP_NAME;
$page_id      = isset($page_id) ? $page_id : 'default';
$current_user = current_user();

// menude aktif linke 'active' classi eklemek icin
function nav_active($id, $current) {
    if ($id == $current) {
        return ' active';
    }
    return '';
}

// logo (steteskop)
function brand_mark() {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . '<path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6 6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/>'
         . '<path d="M8 15v1a6 6 0 0 0 6 6 6 6 0 0 0 6-6v-4"/>'
         . '<circle cx="20" cy="10" r="2"/></svg>';
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2563EB">
    <meta name="description" content="Kan tahlili değerlerini referans aralığıyla karşılaştırıp sade bir dille açıklayan web uygulaması. Teşhis değil, bilgilendirme.">
    <title><?= e($page_title) ?> - <?= e(APP_NAME) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/../assets/css/style.css">

    <script>
    /* animasyon kapaliysa daha sayfa cizilmeden no-anim ekle (yoksa bir an oynuyor) */
    (function () {
        try {
            var s = localStorage.getItem('tsa_anim');
            var prefersReduced = window.matchMedia &&
                matchMedia('(prefers-reduced-motion: reduce)').matches;
            var on = (s === '1') ? true : (s === '0') ? false : !prefersReduced;
            if (!on) document.documentElement.classList.add('no-anim');
        } catch (e) {}
    })();
    </script>
    <script>
    /* JS tarafinda ceviri icin: tjs('Turkce metin') */
    window.__LANG__ = <?= json_encode(current_lang()) ?>;
    window.__I18N__ = <?= json_encode(i18n_map(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    function tjs(s) { var m = window.__I18N__ || {}; return (m[s] !== undefined) ? m[s] : s; }
    </script>
    <script src="<?= e(BASE_URL) ?>/../assets/js/main.js" defer></script>
</head>
<body data-page="<?= e($page_id) ?>">

<!-- arka plandaki renkli bulaniklik -->
<div class="bg-fx" aria-hidden="true">
    <span class="blob blob-1"></span>
    <span class="blob blob-2"></span>
    <span class="blob blob-3"></span>
</div>

<!-- acilis ekrani, main.js gizliyor -->
<div class="loading-screen" id="loading-screen" aria-hidden="true">
    <div class="loader-box">
        <div class="loader-logo"><?= brand_mark() ?></div>
        <div class="loader-bar"><span></span></div>
        <div class="loader-text"><?= e(APP_NAME) ?></div>
    </div>
</div>

<!-- Navbar -->
<nav class="site-nav" id="site-nav">
    <div class="nav-inner">
        <a href="<?= e(BASE_URL) ?>/" class="brand">
            <span class="brand-logo"><?= brand_mark() ?></span>
            <span class="brand-name"><?= e(APP_NAME) ?></span>
        </a>

        <button type="button" class="nav-toggle" id="nav-toggle"
                aria-label="<?= e(t('Menü')) ?>" aria-expanded="false" aria-controls="nav-links">
            <span></span>
        </button>

        <div class="nav-links" id="nav-links">
            <?php if ($current_user): ?>
                <a href="<?= e(BASE_URL) ?>/dashboard.php" class="nav-link<?= nav_active('dashboard', $page_id) ?>"><?= e(t('Raporlarım')) ?></a>
                <a href="<?= e(BASE_URL) ?>/upload.php" class="nav-link<?= nav_active('upload', $page_id) ?>"><?= e(t('+ Yeni Analiz')) ?></a>
                <a href="<?= e(BASE_URL) ?>/account.php" class="nav-user<?= $page_id === 'account' ? ' active' : '' ?>">
                    <span><?= e($current_user['email']) ?></span>
                </a>
                <a href="<?= e(BASE_URL) ?>/logout.php" class="nav-link"><?= e(t('Çıkış')) ?></a>
            <?php else: ?>
                <a href="<?= e(BASE_URL) ?>/login.php" class="nav-link<?= nav_active('login', $page_id) ?>"><?= e(t('Giriş')) ?></a>
                <a href="<?= e(BASE_URL) ?>/register.php" class="btn btn-sm"><?= e(t('Kayıt Ol')) ?></a>
            <?php endif; ?>

            <span class="lang-switch" role="group" aria-label="Dil / Language">
                <a href="<?= e(lang_url('tr')) ?>" class="lang-opt<?= current_lang() === 'tr' ? ' active' : '' ?>">TR</a>
                <a href="<?= e(lang_url('en')) ?>" class="lang-opt<?= current_lang() === 'en' ? ' active' : '' ?>">EN</a>
            </span>

            <button type="button" class="anim-toggle" aria-pressed="true"
                    aria-label="<?= e(t('Animasyonları aç/kapat')) ?>" title="<?= e(t('Animasyonları aç/kapat')) ?>">
                <span class="icon-on">✨</span><span class="icon-off">⏸</span>
            </button>
        </div>
    </div>
</nav>

<main class="container">

<?php
// 500 sayfasi. db cokmus olabilir diye sadece config'i yukluyorum,
// db/oturuma hic dokunmuyorum ki her durumda acilsin.
@require_once __DIR__ . '/../config/config.php';
if (!headers_sent()) http_response_code(500);

$base = '.';
if (defined('BASE_URL')) { $base = BASE_URL; }

$name = 'Tahlilim';
if (defined('APP_NAME')) { $name = APP_NAME; }

// kucuk kacis yardimcisi
$esc = function ($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2563EB">
    <title>Bir şeyler ters gitti — <?= $esc($name) ?></title>
    <link rel="stylesheet" href="<?= $esc($base) ?>/../assets/css/style.css">
</head>
<body data-page="error">
<div class="bg-fx" aria-hidden="true">
    <span class="blob blob-1"></span><span class="blob blob-2"></span><span class="blob blob-3"></span>
</div>
<main class="container">
    <div class="error-page">
        <div class="error-code">500</div>
        <h1>Bir şeyler ters gitti</h1>
        <p>Sunucuda beklenmeyen bir hata oluştu. Lütfen birazdan tekrar deneyin.
           Sorun sürerse bizimle iletişime geçebilirsiniz.</p>
        <div class="hero-cta">
            <a class="btn" href="<?= $esc($base) ?>/">Anasayfaya dön</a>
        </div>
    </div>
</main>
</body>
</html>

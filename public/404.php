<?php
// 404 sayfasi (apache ErrorDocument ya da include ile)
require_once __DIR__ . '/../includes/auth.php';

if (!headers_sent()) http_response_code(404);

$page_id    = 'error';
$page_title = 'Sayfa bulunamadı';
require __DIR__ . '/../includes/header.php';
?>
<div class="error-page">
    <div class="error-code">404</div>
    <h1>Sayfa bulunamadı</h1>
    <p>Aradığınız sayfa taşınmış, silinmiş ya da hiç var olmamış olabilir.
       Aşağıdaki bağlantılardan devam edebilirsiniz.</p>
    <div class="hero-cta">
        <a class="btn" href="<?= e(BASE_URL) ?>/">Anasayfa</a>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/dashboard.php">Raporlarım</a>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

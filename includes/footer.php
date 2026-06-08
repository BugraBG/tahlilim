<?php
// sayfa alti: footer + tibbi uyari. main.container burada kapaniyor.
?>
</main>

<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <a href="<?= e(BASE_URL) ?>/" class="brand">
                <span class="brand-logo"><?= brand_mark() ?></span>
                <span class="brand-name"><?= e(APP_NAME) ?></span>
            </a>
            <p><?= e(t('Kan tahlili değerlerini referans aralığıyla karşılaştırıp sade bir dille açıklar. Kesin değerlendirme için doktorunuza başvurun.')) ?></p>
        </div>
        <div class="footer-col">
            <h4><?= e(t('Ürün')) ?></h4>
            <a href="<?= e(BASE_URL) ?>/upload.php"><?= e(t('Yeni Analiz')) ?></a>
            <a href="<?= e(BASE_URL) ?>/dashboard.php"><?= e(t('Raporlarım')) ?></a>
            <a href="<?= e(BASE_URL) ?>/account.php"><?= e(t('Hesabım')) ?></a>
        </div>
        <div class="footer-col">
            <h4><?= e(t('İletişim')) ?></h4>
            <a href="mailto:destek@tahlilaciklayici.local">destek@tahlilaciklayici.local</a>
            <a href="<?= e(BASE_URL) ?>/"><?= e(t('Anasayfa')) ?></a>
            <span class="muted" style="display:block; margin-top:8px;">© <?= date('Y') ?> <?= e(APP_NAME) ?></span>
        </div>
    </div>

    <div class="footer-disclaimer">
        <div class="footer-inner">
            <p>
                <strong><?= e(t('Tıbbi Uyarı:')) ?></strong>
                <?= e(t('Bu sistem teşhis amacı taşımaz, yalnızca bilgilendirme amaçlıdır; kesin değerlendirme için doktora başvurun. Yapay zekâ hiçbir koşulda teşhis koymaz.')) ?>
            </p>
        </div>
    </div>
</footer>
</body>
</html>

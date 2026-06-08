<?php
// Anasayfa. Misafire tanitim, uye olana kisisel ozet gosterir.
require_once __DIR__ . '/../includes/auth.php';

$page_id    = 'home';
$user  = current_user();
$page_title = t('Anasayfa');

$stats = null;
if ($user) {
    $stats = user_stats((int)$user['id']);
}

$recent = [];
if ($user) {
    $st = db()->prepare(
        "SELECT r.id, r.title, r.created_at,
                SUM(CASE WHEN ri.status IN ('LOW','HIGH') THEN 1 ELSE 0 END) AS abnormal,
                COUNT(ri.id) AS total
           FROM reports r LEFT JOIN report_items ri ON ri.report_id = r.id
          WHERE r.user_id = ? GROUP BY r.id ORDER BY r.created_at DESC LIMIT 3"
    );
    $st->execute([(int)$user['id']]);
    $recent = $st->fetchAll();
}

require __DIR__ . '/../includes/header.php';
?>

<?php if (!$user): ?>
<!-- Misafir -->
<section class="hero">
    <h1 class="hero-title"><?= e(t('Kan tahlilinizi sade bir dille anlayın')) ?></h1>
    <p class="hero-sub">
        <?= e(t('Değerlerinizi girin, sistem referans aralığıyla karşılaştırsın ve sonuçları anlaşılır bir dille açıklasın. Teşhis değil, bilgilendirme.')) ?>
    </p>
    <div class="hero-cta">
        <a class="btn btn-lg" href="<?= e(BASE_URL) ?>/register.php"><?= e(t('Hemen Başla')) ?></a>
        <a class="btn btn-secondary btn-lg" href="<?= e(BASE_URL) ?>/login.php"><?= e(t('Giriş Yap')) ?></a>
    </div>
</section>

<section style="margin-top: var(--space-6);">
    <h2 style="margin-bottom: var(--space-4);"><?= e(t('Ne işe yarar?')) ?></h2>
    <div class="feature-grid">
        <div class="feature-card">
            <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>
            </div>
            <h3><?= e(t('Değer karşılaştırma')) ?></h3>
            <p><?= e(t('Girdiğiniz değerleri referans aralığıyla kıyaslar; düşük, normal ya da yüksek olarak gösterir.')) ?></p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </div>
            <h3><?= e(t('Sade açıklama')) ?></h3>
            <p><?= e(t('Sonuçları gündelik bir dille açıklar.')) ?></p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </div>
            <h3><?= e(t('Doktora sorular')) ?></h3>
            <p><?= e(t('Doktorunuza sorabileceğiniz soruları hazırlar.')) ?></p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>
            </div>
            <h3><?= e(t('Trend takibi')) ?></h3>
            <p><?= e(t('Aynı testin zaman içindeki değişimini grafikle gösterir.')) ?></p>
        </div>
    </div>
</section>

<?php else: ?>
<!-- Uye -->
<div class="page-narrow">
    <div class="kart">
        <h1 style="margin: 0 0 2px;"><?= e(t('Hoş geldiniz')) ?><?= !empty($user['full_name']) ? ', ' . e(explode(' ', trim((string)$user['full_name']))[0]) : '' ?></h1>
        <p class="muted" style="margin: 0 0 var(--space-5);"><?= e((string)$user['email']) ?></p>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-num" data-count="<?= $stats['total_reports'] ?>"><?= $stats['total_reports'] ?></div>
                <div class="stat-label"><?= e(t('Toplam rapor')) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-num" data-count="<?= $stats['abnormal_total'] ?>"><?= $stats['abnormal_total'] ?></div>
                <div class="stat-label"><?= e(t('Dikkat değeri')) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-num" style="font-size: 1.05rem; -webkit-text-fill-color: var(--text); padding-top: 10px;">
                    <?= e(relative_date($stats['last_report'])) ?>
                </div>
                <div class="stat-label"><?= e(t('Son rapor')) ?></div>
            </div>
        </div>

        <div class="hero-cta" style="justify-content: flex-start; margin-top: var(--space-5);">
            <a class="btn" href="<?= e(BASE_URL) ?>/upload.php"><?= e(t('+ Yeni Tahlil Girişi')) ?></a>
            <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/dashboard.php"><?= e(t('Tüm Raporlarım')) ?></a>
        </div>
    </div>

    <?php if ($recent): ?>
    <div class="kart reveal">
        <div class="row-between">
            <h2 style="margin: 0;"><?= e(t('Son analizler')) ?></h2>
            <a class="btn-ghost btn-sm" href="<?= e(BASE_URL) ?>/dashboard.php"><?= e(t('Tümü →')) ?></a>
        </div>
        <div class="report-grid">
            <?php foreach ($recent as $r):
                $ab = (int)$r['abnormal']; $tot = (int)$r['total'];
                $cls = $ab > 0 ? ' rc-alert' : '';
            ?>
            <a class="report-card<?= $cls ?>" href="<?= e(BASE_URL) ?>/report.php?id=<?= (int)$r['id'] ?>">
                <div class="report-card-head">
                    <span class="report-card-title"><?= e((string)$r['title']) ?></span>
                </div>
                <span class="report-card-date"><?= e(relative_date((string)$r['created_at'])) ?></span>
                <div class="report-card-badges">
                    <?php if ($ab > 0): ?>
                        <span class="badge badge-high badge-dot"><?= $ab ?> <?= e(t('dikkat')) ?></span>
                    <?php else: ?>
                        <span class="badge badge-normal badge-dot"><?= e(t('Tümü normal')) ?></span>
                    <?php endif; ?>
                    <span class="badge badge-unknown"><?= $tot ?> <?= e(t('test')) ?></span>
                </div>
                <span class="report-card-cta"><?= e(t('Görüntüle →')) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

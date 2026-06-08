<?php
// raporlarim sayfasi: ozet kutular + arama + rapor kartlari + trend grafigi.
// sadece kullanicinin kendi raporlari, son 50 tane.
require_once __DIR__ . '/../includes/auth.php';
require_login();

$user   = current_user();
$totals = user_stats((int)$user['id']);

$stmt = db()->prepare(
    "SELECT r.id, r.title, r.created_at, r.notes,
            COUNT(ri.id) AS total_count,
            SUM(CASE WHEN ri.status = 'LOW'    THEN 1 ELSE 0 END) AS low_count,
            SUM(CASE WHEN ri.status = 'NORMAL' THEN 1 ELSE 0 END) AS normal_count,
            SUM(CASE WHEN ri.status = 'HIGH'   THEN 1 ELSE 0 END) AS high_count
       FROM reports r
       LEFT JOIN report_items ri ON ri.report_id = r.id
      WHERE r.user_id = ?
      GROUP BY r.id, r.title, r.created_at, r.notes
      ORDER BY r.created_at DESC
      LIMIT 50"
);
$stmt->execute([(int)$user['id']]);
$reports = $stmt->fetchAll();

// trend grafigi: sadece 2 ve uzeri olcumu olan testler (yoksa cizgi olmaz)
$lang = current_lang();
$seriler = trend_series((int)$user['id']);

$trend_json = [];
foreach ($seriler as $code => $s) {
    if (count($s['points']) < 2) {
        continue; // tek olcum varsa cizgi olmaz
    }
    $ad = $s['name_tr'];
    if ($lang === 'en' && $s['name_en']) {
        $ad = $s['name_en'];
    }
    $trend_json[$code] = [
        'name'   => $ad,
        'unit'   => $s['unit'],
        'points' => $s['points'],
    ];
}

$page_id    = 'dashboard';
$page_title = t('Raporlarım');
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
    <div class="kart">
        <div class="row-between">
            <div>
                <h1 style="margin: 0;"><?= e(t('Raporlarım')) ?></h1>
            </div>
            <a class="btn" href="<?= e(BASE_URL) ?>/upload.php"><?= e(t('+ Yeni Rapor')) ?></a>
        </div>

        <?php if ($totals['total_reports'] > 0): ?>
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-num" data-count="<?= $totals['total_reports'] ?>"><?= $totals['total_reports'] ?></div>
                <div class="stat-label"><?= e(t('Toplam rapor')) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-num" data-count="<?= $totals['abnormal_total'] ?>"><?= $totals['abnormal_total'] ?></div>
                <div class="stat-label"><?= e(t('Dikkat değeri')) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-num" style="font-size: 1.05rem; -webkit-text-fill-color: var(--text); padding-top: 10px;">
                    <?= e(relative_date($totals['last_report'])) ?>
                </div>
                <div class="stat-label"><?= e(t('Son rapor')) ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($trend_json): ?>
    <div class="kart reveal" id="trend-card">
        <div class="row-between" style="flex-wrap:wrap; gap: var(--space-3);">
            <div>
                <h2 style="margin: 0;"><?= e(t('Test trendleri')) ?></h2>
            </div>
            <label class="trend-select-wrap">
                <span class="muted"><?= e(t('Test:')) ?></span>
                <select id="trend-select" aria-label="<?= e(t('Trend için test seçin')) ?>">
                    <?php foreach ($trend_json as $code => $s): ?>
                        <option value="<?= e((string)$code) ?>"><?= e($s['name']) ?> <?= $s['unit'] !== '' ? '(' . e($s['unit']) . ')' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div class="trend-chart" id="trend-chart" aria-live="polite"></div>

        <div class="trend-legend">
            <span class="trend-legend-item"><span class="lg-band"></span> <?= e(t('Normal aralık')) ?></span>
            <span class="trend-legend-item"><span class="lg-dot pin-normal"></span> <?= e(t('Normal')) ?></span>
            <span class="trend-legend-item"><span class="lg-dot pin-low"></span> <?= e(t('Düşük')) ?></span>
            <span class="trend-legend-item"><span class="lg-dot pin-high"></span> <?= e(t('Yüksek')) ?></span>
        </div>
        <p class="muted" style="font-size:0.74rem; margin: var(--space-3) 0 0;">
            <?= e(t('Aynı testi tekrar girdikçe değişimini burada görürsünüz. Tanı yerine geçmez.')) ?>
        </p>
    </div>
    <?php endif; ?>

    <?php if (!$reports): ?>
        <div class="kart">
            <div class="empty-state">
                <svg class="empty-illu" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                    <rect x="24" y="20" width="72" height="84" rx="10" fill="#EFF6FF" stroke="#BFDBFE" stroke-width="2"/>
                    <line x1="38" y1="44" x2="82" y2="44" stroke="#93C5FD" stroke-width="4" stroke-linecap="round"/>
                    <line x1="38" y1="58" x2="74" y2="58" stroke="#BFDBFE" stroke-width="4" stroke-linecap="round"/>
                    <line x1="38" y1="72" x2="66" y2="72" stroke="#BFDBFE" stroke-width="4" stroke-linecap="round"/>
                    <circle cx="90" cy="90" r="20" fill="#2563EB"/>
                    <path d="M90 82v16M82 90h16" stroke="#fff" stroke-width="3.5" stroke-linecap="round"/>
                </svg>
                <h3><?= e(t('Henüz hiç rapor yok')) ?></h3>
                <p><?= e(t('İlk tahlilinizi girerek sade açıklamasını görün.')) ?></p>
                <a class="btn" href="<?= e(BASE_URL) ?>/upload.php"><?= e(t('+ İlk Raporu Oluştur')) ?></a>
            </div>
        </div>
    <?php else: ?>
        <div class="kart">
            <div class="search-box">
                <span class="input-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </span>
                <input type="search" id="dashboard-search"
                       placeholder="<?= e(t('Başlık veya nota göre ara...')) ?>" autocomplete="off">
                <button type="button" class="search-clear" aria-label="<?= e(t('Aramayı temizle')) ?>">×</button>
            </div>

            <p class="muted" style="margin: var(--space-3) 0 0; font-size: 0.78rem;">
                <?= e(t('%d rapor görüntüleniyor (en son 50).', count($reports))) ?>
                <?php if ($totals['total_reports'] > 50): ?>
                    · <?= e(t('Toplamda %d rapor var.', (int)$totals['total_reports'])) ?>
                <?php endif; ?>
            </p>

            <div class="report-grid" id="report-grid">
                <?php foreach ($reports as $r):
                    $total  = (int)$r['total_count'];
                    $low    = (int)$r['low_count'];
                    $normal = (int)$r['normal_count'];
                    $high   = (int)$r['high_count'];
                    $abn    = $low + $high;
                    $cls    = $low > 0 ? ' rc-low' : ($high > 0 ? ' rc-alert' : '');
                ?>
                    <a class="report-card<?= $cls ?>" href="<?= e(BASE_URL) ?>/report.php?id=<?= (int)$r['id'] ?>">
                        <div class="report-card-head">
                            <span class="report-card-title"><?= e((string)$r['title']) ?></span>
                            <span class="report-card-date"><?= e(relative_date((string)$r['created_at'])) ?></span>
                        </div>
                        <?php if (!empty($r['notes'])): ?>
                            <div class="report-card-note"><?= e(mb_strimwidth((string)$r['notes'], 0, 90, '…')) ?></div>
                        <?php endif; ?>
                        <div class="report-card-badges">
                            <?php if ($low > 0): ?><span class="badge badge-low badge-dot"><?= $low ?> <?= e(t('düşük')) ?></span><?php endif; ?>
                            <?php if ($high > 0): ?><span class="badge badge-high badge-dot"><?= $high ?> <?= e(t('yüksek')) ?></span><?php endif; ?>
                            <?php if ($abn === 0): ?><span class="badge badge-normal badge-dot"><?= e(t('Tümü normal')) ?></span><?php endif; ?>
                            <span class="badge badge-unknown"><?= $total ?> <?= e(t('test')) ?></span>
                        </div>
                        <span class="report-card-cta"><?= e(t('Görüntüle →')) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <div id="empty-search" class="empty-state" style="display: none;">
                <svg class="empty-illu" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                    <circle cx="52" cy="52" r="30" fill="#F1F5F9" stroke="#CBD5E1" stroke-width="3"/>
                    <line x1="74" y1="74" x2="98" y2="98" stroke="#94A3B8" stroke-width="6" stroke-linecap="round"/>
                </svg>
                <h3><?= e(t('Sonuç bulunamadı')) ?></h3>
                <p><?= e(t('Aramanıza uyan rapor yok. Farklı bir kelime deneyin.')) ?></p>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($trend_json): ?>
<script>window.__TRENDS__ = <?= json_encode($trend_json, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= e(BASE_URL) ?>/../assets/js/trends.js" defer></script>
<?php endif; ?>
<script src="<?= e(BASE_URL) ?>/../assets/js/dashboard.js" defer></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>

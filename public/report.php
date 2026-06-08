<?php
// tek raporu gosteren sayfa: ozet (donut + saglik skoru) + sonuc tablosu + ai aciklama.
// rapor baskasinin ise ya da yoksa 404 veriyoruz.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../src/LabAnalyzer.php';
require_once __DIR__ . '/../src/AiClient.php';
require_login();

$user      = current_user();
$report_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($report_id <= 0) {
    http_response_code(404);
    $page_title = t('Bulunamadı');
    require __DIR__ . '/../includes/header.php';
    echo '<div class="kart"><h1>' . e(t('Rapor bulunamadı')) . '</h1></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$stmt = db()->prepare(
    'SELECT id, user_id, title, notes, created_at
       FROM reports
      WHERE id = ? AND user_id = ?'
);
$stmt->execute([$report_id, (int)$user['id']]);
$report = $stmt->fetch();

if (!$report) {
    http_response_code(404);
    $page_title = t('Bulunamadı');
    require __DIR__ . '/../includes/header.php';
    echo '<div class="kart"><h1>' . e(t('Rapor bulunamadı')) . '</h1>'
       . '<p class="muted">' . e(t('Bu rapor mevcut değil veya size ait değil.')) . '</p>'
       . '<p><a class="btn btn-secondary" href="' . e(BASE_URL) . '/dashboard.php">' . e(t('Raporlarıma dön')) . '</a></p></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$items = db()->prepare(
    "SELECT ri.test_code, ri.value, ri.unit, ri.status,
            ri.ref_low_snapshot,  ri.ref_high_snapshot,
            tr.name_tr, tr.name_en, tr.category,
            tr.description_tr, tr.description_en,
            tr.unit AS ref_unit
       FROM report_items ri
       LEFT JOIN test_reference tr ON tr.code = ri.test_code
      WHERE ri.report_id = ?
      ORDER BY tr.category, tr.name_tr"
);
$items->execute([$report_id]);
$items = $items->fetchAll();

// bu rapordaki testlerin gecmis degerleri, satir ici mini trend icin
$trends = [];
if ($items) {
    $kodlar = [];
    foreach ($items as $it) {
        $kodlar[] = (string)$it['test_code'];
    }
    $trends = trend_series((int)$user['id'], $kodlar);
}

$ai_client = new AiClient(AI_BASE_URL, AI_API_KEY, AI_MODEL, AI_TIMEOUT);
$lang = current_lang();

function save_explanation($report_id, $result, $lang) {
    $stmt = db()->prepare(
        'INSERT INTO report_explanations
            (report_id, source, lang, summary_text, questions_text, diet_text, model, tokens_used)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $sorular = $result['questions'] !== '' ? (string)$result['questions'] : null;
    $model   = isset($result['model']) ? $result['model'] : null;
    $token   = isset($result['tokens_used']) ? $result['tokens_used'] : null;

    // beslenme onerilerini json olarak sakla (bos ise null)
    $diet = isset($result['diet']) ? $result['diet'] : array();
    $diet_json = null;
    if ($diet) {
        $diet_json = json_encode($diet, JSON_UNESCAPED_UNICODE);
    }

    $stmt->execute([
        $report_id,
        (string)$result['source'],
        $lang,
        (string)$result['summary'],
        $sorular,
        $diet_json,
        $model,
        $token,
    ]);
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'explain') {
    $regen = '';
    $csrf  = isset($_POST['csrf']) ? $_POST['csrf'] : null;
    if (csrf_check($csrf)) {
        $result = $ai_client->explainReport($items, $lang);
        save_explanation($report_id, $result, $lang);
        $regen = '&regenerated=1';
    }
    header('Location: ' . BASE_URL . '/report.php?id=' . $report_id . $regen);
    exit;
}

// Açıklamayı dile göre getir; o dilde yoksa üret. Böylece TR/EN ayrı saklanır.
function latest_explanation($report_id, $lang) {
    $st = db()->prepare(
        'SELECT id, source, summary_text, questions_text, diet_text, model, tokens_used, created_at
           FROM report_explanations
          WHERE report_id = ? AND lang = ?
          ORDER BY created_at DESC
          LIMIT 1'
    );
    $st->execute([$report_id, $lang]);
    $row = $st->fetch();
    if ($row) {
        return $row;
    }
    return null;
}

$explanation = latest_explanation($report_id, $lang);
if ($explanation === null && $items) {
    $result = $ai_client->explainReport($items, $lang);
    save_explanation($report_id, $result, $lang);
    $explanation = latest_explanation($report_id, $lang);
}

// beslenme onerileri json olarak saklaniyor. eski aciklamalarda olmayabilir,
// o zaman bos kalir ve kart cikmaz ("Yeniden Acikla" ile dolar).
$diet = array();
if ($explanation && !empty($explanation['diet_text'])) {
    $cozulen = json_decode($explanation['diet_text'], true);
    if (is_array($cozulen)) {
        $diet = $cozulen;
    }
}

$counts = ['LOW' => 0, 'NORMAL' => 0, 'HIGH' => 0];
foreach ($items as $it) {
    $s = (string)$it['status'];
    if (isset($counts[$s])) $counts[$s]++;
}
$tot_cls = $counts['LOW'] + $counts['NORMAL'] + $counts['HIGH'];
$health_score = $tot_cls > 0 ? (int)round($counts['NORMAL'] / $tot_cls * 100) : 0;

$page_id    = 'report';
$page_title = $report['title'];
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
    <p style="margin-bottom: var(--space-3);">
        <a class="btn-ghost btn-sm" href="<?= e(BASE_URL) ?>/dashboard.php"><?= e(t('← Raporlarım')) ?></a>
    </p>

    <!-- ÖZET -->
    <div class="kart">
        <?php
        $donut_circ = 2 * M_PI * 50;
        $donut_segs = [];
        if ($tot_cls > 0) {
            $rot = -90;
            foreach (['low' => 'LOW', 'normal' => 'NORMAL', 'high' => 'HIGH'] as $cls => $key) {
                $cnt = $counts[$key];
                if ($cnt > 0) {
                    $arc = ($cnt / $tot_cls) * $donut_circ;
                    $donut_segs[] = ['cls' => $cls, 'arc' => $arc, 'rot' => $rot];
                    $rot += ($cnt / $tot_cls) * 360;
                }
            }
        }
        $score_color = 'var(--low-solid)';
        if ($health_score >= 80) {
            $score_color = 'var(--normal-solid)';
        } elseif ($health_score >= 50) {
            $score_color = 'var(--high-solid)';
        }
        ?>
        <div class="report-hero">
            <div class="report-hero-info">
                <h1 style="margin: 0 0 4px;"><?= e($report['title']) ?></h1>
                <p class="muted" style="margin: 0;"><?= e(t('Kayıt: %s', (string)$report['created_at'])) ?></p>

                <div class="summary-pills">
                    <span class="badge badge-low badge-dot" data-count="<?= (int)$counts['LOW'] ?>"><?= (int)$counts['LOW'] ?> <?= e(t('düşük')) ?></span>
                    <span class="badge badge-normal badge-dot" data-count="<?= (int)$counts['NORMAL'] ?>"><?= (int)$counts['NORMAL'] ?> <?= e(t('normal')) ?></span>
                    <span class="badge badge-high badge-dot" data-count="<?= (int)$counts['HIGH'] ?>"><?= (int)$counts['HIGH'] ?> <?= e(t('yüksek')) ?></span>
                </div>

                <?php if ($tot_cls > 0): ?>
                <div style="margin-top: var(--space-4); max-width: 320px;">
                    <div style="display:flex; justify-content:space-between; font-size:0.78rem; margin-bottom:6px;">
                        <span class="muted" style="font-weight:600; text-transform:uppercase; letter-spacing:0.5px;"><?= e(t('Sağlık skoru')) ?></span>
                        <strong style="color: <?= $score_color ?>;"><?= $health_score ?>/100</strong>
                    </div>
                    <div class="value-bar" style="height:8px;">
                        <div class="value-bar-range" data-score="<?= $health_score ?>"
                             style="left:0; width:0; background: <?= $score_color ?>;"></div>
                    </div>
                    <p class="muted" style="font-size:0.74rem; margin:6px 0 0;">
                        <?= e(t('Normal aralıktaki değerlerin oranı. Tanı yerine geçmez.')) ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($tot_cls > 0): ?>
            <div class="donut-wrap">
                <svg class="donut" viewBox="0 0 120 120" width="132" height="132"
                     role="img" aria-label="Sonuç dağılımı">
                    <circle cx="60" cy="60" r="50" fill="none" stroke="var(--soft)" stroke-width="14"></circle>
                    <?php foreach ($donut_segs as $s): ?>
                    <circle class="donut-segment donut-<?= e($s['cls']) ?>"
                            cx="60" cy="60" r="50" fill="none"
                            stroke-width="14" stroke-linecap="butt"
                            stroke-dasharray="0 <?= number_format($donut_circ, 3, '.', '') ?>"
                            data-dash="<?= number_format($s['arc'], 3, '.', '') ?>"
                            transform="rotate(<?= number_format($s['rot'], 3, '.', '') ?> 60 60)"></circle>
                    <?php endforeach; ?>
                    <text x="60" y="62" text-anchor="middle" class="donut-total"><?= (int)$tot_cls ?></text>
                    <text x="60" y="78" text-anchor="middle" class="donut-label">test</text>
                </svg>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($report['notes'])): ?>
            <div class="alert alert-info" style="margin-top: var(--space-5); margin-bottom:0;">
                <div><strong><?= e(t('Not:')) ?></strong> <?= nl2br(e($report['notes'])) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <!-- SONUÇLAR -->
    <div class="kart reveal">
        <h2 style="margin-top: 0;"><?= e(t('Sonuçlar')) ?></h2>

        <?php if (!$items): ?>
            <p class="muted"><?= e(t('Bu raporda kayıtlı değer yok.')) ?></p>
        <?php else: ?>
            <table class="result-table">
                <thead>
                    <tr><th><?= e(t('Test')) ?></th><th><?= e(t('Değer')) ?></th><th><?= e(t('Referans')) ?></th><th><?= e(t('Durum')) ?></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it):
                        $status = (string)$it['status'];
                        $low    = $it['ref_low_snapshot'];
                        $high   = $it['ref_high_snapshot'];
                        $val    = (float)$it['value'];

                        $ref_text = '—';
                        if ($low !== null || $high !== null) {
                            $alt = $low !== null ? rtrim(rtrim($low, '0'), '.') : '−∞';
                            $ust = $high !== null ? rtrim(rtrim($high, '0'), '.') : '+∞';
                            $ref_text = $alt . ' – ' . $ust . ' ' . e((string)$it['ref_unit']);
                        }
                        $row_class = 'row-' . LabAnalyzer::colorFor($status);

                        $bar_html = '';
                        if ($low !== null && $high !== null && (float)$high > (float)$low) {
                            $rl = (float)$low; $rh = (float)$high;
                            $span = $rh - $rl;
                            $vmin = $rl - $span * 0.5;
                            $vmax = $rh + $span * 0.5;
                            if ($val < $vmin) $vmin = $val - $span * 0.2;
                            if ($val > $vmax) $vmax = $val + $span * 0.2;
                            $tot  = $vmax - $vmin;
                            if ($tot > 0) {
                                $rng_left = ($rl   - $vmin) / $tot * 100;
                                $rng_w    = ($rh   - $rl)   / $tot * 100;
                                $pin_pos  = max(0.0, min(100.0, ($val - $vmin) / $tot * 100));
                                $pin_cls  = strtolower($status);
                                $bar_html = sprintf(
                                    '<div class="value-bar" aria-hidden="true">'
                                      . '<div class="value-bar-range" style="left:%.2f%%;width:%.2f%%"></div>'
                                      . '<span class="value-bar-pin pin-%s" style="left:%.2f%%"></span>'
                                    . '</div>',
                                    $rng_left, $rng_w, e($pin_cls), $pin_pos
                                );
                            }
                        }

                        $label = t('Bilinmiyor');
                        if ($status === 'LOW') {
                            $label = t('Düşük');
                        } elseif ($status === 'HIGH') {
                            $label = t('Yüksek');
                        } elseif ($status === 'NORMAL') {
                            $label = t('Normal');
                        }

                        // Bu testin zaman içindeki mini trendi (en az 2 olcum varsa).
                        $kod  = (string)$it['test_code'];
                        $hist = isset($trends[$kod]['points']) ? $trends[$kod]['points'] : [];
                        $spark = '';
                        if (count($hist) >= 2) {
                            $alt_ref = $low  !== null ? (float)$low  : null;
                            $ust_ref = $high !== null ? (float)$high : null;
                            $spark = mini_sparkline($hist, $alt_ref, $ust_ref);
                        }
                    ?>
                        <tr class="<?= e($row_class) ?>">
                            <td data-label="Test">
                                <strong><?= e($it['name_tr'] ?? $it['test_code']) ?></strong>
                                <?php if (!empty($it['category'])): ?>
                                    <div class="muted" style="font-size: 0.78rem;"><?= e($it['category']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($it['description_tr'])): ?>
                                    <div class="row-detail"><?= e($it['description_tr']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Değer">
                                <strong><?= e(rtrim(rtrim((string)$it['value'], '0'), '.')) ?></strong>
                                <span class="muted"><?= e($it['unit']) ?></span>
                                <?= $bar_html ?>
                                <?php if ($spark !== ''): ?>
                                    <div class="spark-wrap" title="<?= e(t('%d ölçümün trendi', count($hist))) ?>">
                                        <?= $spark ?>
                                        <span class="spark-caption"><?= e(t('%d ölçüm', count($hist))) ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Referans" class="muted"><?= $ref_text ?></td>
                            <td data-label="Durum">
                                <span class="badge badge-<?= e(LabAnalyzer::colorFor($status)) ?> badge-dot"><?= e($label) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="hero-cta" style="justify-content:flex-start; margin-top: var(--space-5);">
            <a href="<?= e(BASE_URL) ?>/upload.php" class="btn"><?= e(t('+ Yeni Rapor')) ?></a>
            <a href="<?= e(BASE_URL) ?>/dashboard.php" class="btn btn-secondary"><?= e(t('Raporlarım')) ?></a>
        </div>
    </div>

    <!-- AI AÇIKLAMA -->
    <?php if ($explanation): ?>
    <div class="kart ai-panel reveal">
        <div class="ai-head">
            <div class="ai-avatar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="8" width="16" height="12" rx="3"/><path d="M12 8V4M12 4a2 2 0 1 0 0-0.01"/><circle cx="9" cy="14" r="1"/><circle cx="15" cy="14" r="1"/></svg>
            </div>
            <div class="ai-head-meta">
                <div class="ai-name"><?= e(t('Sade Açıklama')) ?></div>
                <span class="ai-badge"><?= e(t('✦ Yapay Zekâ')) ?></span>
            </div>
        </div>

        <div class="ai-bubble type-on-load"><?= e((string)$explanation['summary_text']) ?></div>

        <?php if (!empty($explanation['questions_text'])): ?>
            <div class="questions-card">
                <div class="qc-head">
                    <h3><?= e(t('💬 Doktorunuza sorabileceğiniz sorular')) ?></h3>
                    <button type="button" class="copy-btn" data-copy="#qc-text"><?= e(t('Kopyala')) ?></button>
                </div>
                <div class="qc-text" id="qc-text"><?= e((string)$explanation['questions_text']) ?></div>
            </div>
        <?php endif; ?>

        <form method="post" style="margin-top: var(--space-5);">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="explain">
            <div class="row-between">
                <button type="submit" class="btn-secondary btn-sm"><?= e(t('↻ Yeniden Açıkla')) ?></button>
                <span class="muted" style="font-size: 0.74rem;">
                    <?= e(t('Son güncelleme: %s', (string)$explanation['created_at'])) ?>
                </span>
            </div>
        </form>

        <p class="muted" style="margin-top: var(--space-4); font-size: 0.74rem;">
            <?= e(t('Bu açıklama bilgilendirme amaçlıdır; teşhis değildir. Yapay zekâ hiçbir koşulda teşhis koymaz.')) ?>
        </p>
    </div>
    <?php endif; ?>

    <!-- BESLENME ONERILERI -->
    <?php if (!empty($diet)): ?>
    <div class="kart diet-panel reveal">
        <div class="ai-head">
            <div class="ai-avatar diet-avatar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7a3 3 0 0 0 6 0V2"/><path d="M6 9v13"/><path d="M16 2c-1.7 0-3 2-3 5s1.3 5 3 5 3-2 3-5-1.3-5-3-5z"/><path d="M16 12v10"/></svg>
            </div>
            <div class="ai-head-meta">
                <div class="ai-name"><?= e(t('Beslenme Önerileri')) ?></div>
                <span class="ai-badge"><?= e(t('✦ Yapay Zekâ')) ?></span>
            </div>
        </div>

        <p class="muted diet-disclaimer">
            <?= e(t('Aşağıdaki öneriler sonuçlarınıza göre genel bilgilendirmedir; kişiye özel diyet değildir. Beslenme planı için doktor veya diyetisyene danışın.')) ?>
        </p>

        <?php foreach ($diet as $d):
            $durum_label = $d['status'] === 'LOW' ? t('Düşük') : t('Yüksek');
            $durum_cls   = $d['status'] === 'LOW' ? 'low' : 'high';
        ?>
            <div class="diet-block">
                <div class="diet-test">
                    <strong><?= e($d['name']) ?></strong>
                    <span class="badge badge-<?= e($durum_cls) ?> badge-dot"><?= e($durum_label) ?></span>
                </div>
                <?php if (!empty($d['good'])): ?>
                    <div class="diet-row">
                        <span class="diet-label good"><?= e(t('Faydalı')) ?></span>
                        <span class="diet-chips">
                            <?php foreach ($d['good'] as $f): ?><span class="diet-chip good"><?= e($f) ?></span><?php endforeach; ?>
                        </span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($d['limit'])): ?>
                    <div class="diet-row">
                        <span class="diet-label limit"><?= e(t('Sınırla')) ?></span>
                        <span class="diet-chips">
                            <?php foreach ($d['limit'] as $f): ?><span class="diet-chip limit"><?= e($f) ?></span><?php endforeach; ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script src="<?= e(BASE_URL) ?>/../assets/js/report.js" defer></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
// yeni tahlil girisi. post gelince satirlari dogrula, LabAnalyzer ile analiz et,
// tek transaction'da reports + report_items'a yaz, sonra report.php'ye yonlendir.
// bilinmeyen test kodu burada da eleniyor, bos satirlar atlaniyor.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../src/LabAnalyzer.php';
require_login();

$user      = current_user();
$analyzer  = new LabAnalyzer(db());
$all_refs  = $analyzer->getAllReferences();
$valid_codes = array_column($all_refs, 'code');

function tr_default_title() {
    $months = ['', 'Ocak','Şubat','Mart','Nisan','Mayıs','Haziran',
                   'Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
    return 'Tahlil Raporu — '
         . (int)date('j') . ' '
         . $months[(int)date('n')] . ' '
         . date('Y');
}

// yuklenen pdf'i okur, tanidigi testleri dondurur. dosyayi kaydetmiyorum.
function handle_pdf_upload($all_refs, &$errors, &$pdf_msg) {
    $err = isset($_FILES['pdf']['error']) ? $_FILES['pdf']['error'] : UPLOAD_ERR_NO_FILE;
    if (!isset($_FILES['pdf']) || $err !== UPLOAD_ERR_OK) {
        $errors[] = t('PDF dosyası seçilmedi veya yüklenemedi.');
        return [];
    }
    $f = $_FILES['pdf'];
    $boyut = isset($f['size']) ? (int)$f['size'] : 0;
    if ($boyut > 8 * 1024 * 1024) {
        $errors[] = t('PDF dosyası çok büyük (en fazla 8 MB).');
        return [];
    }
    if (strtolower((string)pathinfo((string)$f['name'], PATHINFO_EXTENSION)) !== 'pdf') {
        $errors[] = t('Lütfen bir PDF dosyası yükleyin.');
        return [];
    }

    require_once __DIR__ . '/../src/PdfExtractor.php';
    $text    = PdfExtractor::extractText((string)$f['tmp_name']);
    $matches = PdfExtractor::findTests($text, $all_refs);
    if (!$matches) {
        $errors[] = t('PDF içinden tanıdık bir değer okunamadı. Değerleri elle girebilirsiniz.');
        return [];
    }

    $byCode = [];
    foreach ($all_refs as $r) { $byCode[$r['code']] = $r; }

    $rows = [];
    foreach ($matches as $mt) {
        $birim = '';
        if (isset($byCode[$mt['code']]['unit'])) {
            $birim = (string)$byCode[$mt['code']]['unit'];
        }
        $rows[] = ['code' => $mt['code'], 'value' => $mt['value'], 'unit' => $birim];
    }
    $pdf_msg = t('PDF dosyasından %d değer bulundu. Lütfen kontrol edip kaydedin.', count($rows));
    return $rows;
}

$errors        = [];
$title_input   = '';
$notes_input   = '';
$prefill       = [];        // PDF'ten gelen ön-dolu satırlar
$pdf_msg       = '';
$source_flag   = 'manual';  // formdaki gizli source alanı için

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : 'save';

    $csrf = isset($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_check($csrf)) {
        $errors[] = t('Oturum süresi dolmuş olabilir. Sayfayı yenileyip tekrar deneyin.');
    }

    if ($action === 'pdf') {
        // PDF yükle → çözümle → formu ön-doldur (kaydetme yok, kullanıcı onaylar).
        if (!$errors) {
            $prefill = handle_pdf_upload($all_refs, $errors, $pdf_msg);
            if ($prefill) {
                $source_flag = 'pdf';
            }
        }
    } else {

    $title_input = isset($_POST['title']) ? trim($_POST['title']) : '';
    $notes_input = isset($_POST['notes']) ? trim($_POST['notes']) : '';
    $source_flag = 'manual';
    if (isset($_POST['source']) && $_POST['source'] === 'pdf') {
        $source_flag = 'pdf';
    }

    if (mb_strlen($title_input) > 160) $errors[] = t('Başlık çok uzun (en fazla 160 karakter).');
    if (mb_strlen($notes_input) > 1000) $errors[] = t('Notlar çok uzun (en fazla 1000 karakter).');

    $entries = [];
    $rows    = isset($_POST['rows']) ? $_POST['rows'] : [];
    if (!is_array($rows)) $rows = [];

    foreach ($rows as $row) {
        if (!is_array($row)) continue;
        $code  = isset($row['test_code']) ? trim($row['test_code']) : '';
        $value = isset($row['value'])     ? trim($row['value'])     : '';
        $unit  = isset($row['unit'])      ? trim($row['unit'])      : '';

        if ($code === '' && $value === '') continue;

        if ($code === '') {
            $errors[] = t('Bir satırda test seçimi eksik.');
            continue;
        }
        if (!in_array($code, $valid_codes, true)) {
            $errors[] = t('Bilinmeyen test kodu: %s', $code);
            continue;
        }
        if ($value === '' || !is_numeric($value)) {
            $errors[] = t('"%s" için sayısal bir değer girin.', $code);
            continue;
        }

        $entries[] = [
            'test_code' => $code,
            'value'     => (float)$value,
            'unit'      => $unit,
        ];
    }

    if (!$errors && !$entries) {
        $errors[] = t('En az bir tahlil değeri girin.');
    }

    if (!$errors) {
        $cinsiyet = isset($user['gender']) ? $user['gender'] : null;
        $analyzed = $analyzer->analyzeMany($entries, $cinsiyet);

        $title_final = $title_input !== '' ? $title_input : tr_default_title();
        $notes_final = $notes_input !== '' ? $notes_input : null;

        try {
            $pdo = db();
            $pdo->beginTransaction();

            $stmtR = $pdo->prepare(
                'INSERT INTO reports (user_id, title, notes, source) VALUES (?, ?, ?, ?)'
            );
            $stmtR->execute([(int)$user['id'], $title_final, $notes_final, $source_flag]);
            $report_id = (int)$pdo->lastInsertId();

            $stmtI = $pdo->prepare(
                'INSERT INTO report_items
                    (report_id, test_code, value, unit, status,
                     ref_low_snapshot, ref_high_snapshot)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($analyzed as $r) {
                $stmtI->execute([
                    $report_id,
                    $r['test_code'],
                    $r['value'],
                    $r['unit'],
                    $r['status'],
                    $r['ref_low'],
                    $r['ref_high'],
                ]);
            }

            $pdo->commit();
            header('Location: ' . BASE_URL . '/report.php?id=' . $report_id . '&saved=1');
            exit;
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            $msg = 'Bilinmeyen bir hata oluştu.';
            if (defined('APP_ENV') && APP_ENV === 'development') {
                $msg = $e->getMessage();
            }
            $errors[] = t('Rapor kaydedilemedi: %s', $msg);
        }
    }
    } // /else (save)
}

$page_id    = 'upload';
$page_title = t('Yeni Tahlil Girişi');
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
    <div class="kart">
        <h1 style="margin: 0 0 6px;"><?= e(t('Tahlil Değerlerini Girin')) ?></h1>
        <p class="muted" style="margin:0;">
            <?= e(t('Değerleri elinizdeki rapora bakarak girin. Test seçtiğinizde birim ve referans aralığı otomatik gelir; değer girdikçe durum anında işaretlenir.')) ?>
        </p>

        <div class="wizard-steps" style="margin-top: var(--space-5);">
            <span class="wizard-step active"><span class="num">1</span> <?= e(t('Bilgiler')) ?></span>
            <span class="bar"></span>
            <span class="wizard-step active"><span class="num">2</span> <?= e(t('Değerler')) ?></span>
            <span class="bar"></span>
            <span class="wizard-step"><span class="num">3</span> <?= e(t('AI Analizi')) ?></span>
        </div>

        <!-- PDF ice aktarma -->
        <form method="post" enctype="multipart/form-data" class="import-pdf">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="pdf">
            <span class="pdf-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </span>
            <div style="flex:1;">
                <strong style="color: var(--text);"><?= e(t('PDF ile içe aktar')) ?></strong>
                <div class="muted" style="font-size:0.82rem; margin-top:2px;">
                    <?= e(t('Tahlil PDF dosyanızı yükleyin; tanınan değerler forma otomatik dolar, siz onaylarsınız.')) ?>
                </div>
                <div style="display:flex; gap:8px; margin-top:10px; flex-wrap:wrap; align-items:center;">
                    <input type="file" name="pdf" accept="application/pdf,.pdf" style="flex:1; min-width:180px;">
                    <button type="submit" class="btn-secondary btn-sm"><?= e(t('Yükle ve Doldur')) ?></button>
                </div>
            </div>
        </form>

        <?php if ($pdf_msg): ?>
            <div class="alert alert-ok"><?= e($pdf_msg) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-err">
                <div>
                    <strong><?= e(t('Lütfen düzeltin:')) ?></strong>
                    <ul class="errors">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" id="upload-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="source" value="<?= e($source_flag) ?>">

            <div class="field">
                <label for="title"><?= e(t('Rapor Başlığı')) ?> <span class="muted"><?= e(t('(opsiyonel)')) ?></span></label>
                <input type="text" id="title" name="title" maxlength="160"
                       value="<?= e($title_input) ?>" placeholder="<?= e(tr_default_title()) ?>">
            </div>

            <div class="field">
                <label for="notes"><?= e(t('Notlar')) ?> <span class="muted"><?= e(t('(opsiyonel)')) ?></span></label>
                <textarea id="notes" name="notes" rows="3" maxlength="1000"
                          placeholder="<?= e(t('Bu rapor için bir not (ör. açlık tahlili, sabah)')) ?>"><?= e($notes_input) ?></textarea>
            </div>

            <h3 style="margin-top: var(--space-5);"><?= e(t('Tahlil Değerleri')) ?></h3>
            <p class="muted" style="font-size: 0.8rem; margin-top:4px;">
                <?= t('Satırları %s tutamacından sürükleyerek sıralayabilirsiniz.', '<strong>⋮⋮</strong>') ?>
            </p>

            <table id="test-rows" class="rows-table">
                <thead>
                    <tr>
                        <th style="width: 5%;" aria-label="Sıra"></th>
                        <th style="width: 38%;"><?= e(t('Test')) ?></th>
                        <th style="width: 30%;"><?= e(t('Değer')) ?></th>
                        <th style="width: 18%;"><?= e(t('Birim')) ?></th>
                        <th style="width: 9%;" aria-label="Eylem"></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>

            <p>
                <button type="button" id="add-row" class="btn-secondary btn-sm"><?= e(t('+ Test Ekle')) ?></button>
            </p>

            <button type="submit" class="btn-block btn-lg"><?= e(t('Raporu Kaydet & Analiz Et')) ?></button>
        </form>
    </div>
</div>

<?php
// js icin referans listesi hazirla (test secince birim/aralik gelsin)
$ref_js = [];
foreach ($all_refs as $r) {
    $cins = isset($user['gender']) ? $user['gender'] : null;
    $rng  = LabAnalyzer::resolveRange($r, $cins);
    $lo   = $rng[0];
    $hi   = $rng[1];

    $name = $r['name_tr'];
    if (current_lang() === 'en' && !empty($r['name_en'])) {
        $name = $r['name_en'];
    }
    $kategori = isset($r['category']) ? (string)$r['category'] : '';

    $ref_js[] = [
        'code'     => $r['code'],
        'name'     => $name,
        'unit'     => $r['unit'],
        'category' => t($kategori),
        'ref_low'  => $lo,
        'ref_high' => $hi,
    ];
}
?>
<script>
window.__REFERENCES__ = <?= json_encode($ref_js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.__PREFILL__ = <?= json_encode($prefill, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= e(BASE_URL) ?>/../assets/js/upload.js"></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>

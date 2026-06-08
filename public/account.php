<?php
// hesap sayfasi: profil bilgileri (cinsiyet/yas/boy/kilo + vki) ve hesap silme.
// silme kvkk geregi; modalda parola + "EVET, SIL" yazdirarak teyit aliyorum.
require_once __DIR__ . '/../includes/auth.php';
require_login();

$user           = current_user();
$errors         = [];   // silme modalı hataları
$profile_errors = [];   // profil formu hataları

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = isset($_POST['action']) ? $_POST['action'] : '';
    $csrf    = isset($_POST['csrf']) ? $_POST['csrf'] : null;
    $csrf_ok = csrf_check($csrf);

    if ($action === 'profile') {
        // --- Profil güncelle ---
        if (!$csrf_ok) {
            $profile_errors[] = t('Oturum süresi dolmuş olabilir. Sayfayı yenileyip tekrar deneyin.');
        }

        $full_name = isset($_POST['full_name'])  ? trim($_POST['full_name'])  : '';
        $gender    = isset($_POST['gender'])     ? trim($_POST['gender'])     : '';
        $birth     = isset($_POST['birth_date']) ? trim($_POST['birth_date']) : '';
        $height    = isset($_POST['height_cm'])  ? trim($_POST['height_cm'])  : '';
        $weight    = isset($_POST['weight_kg'])  ? trim($_POST['weight_kg'])  : '';

        if ($full_name !== '' && mb_strlen($full_name) > 120) {
            $profile_errors[] = t('Ad-soyad çok uzun.');
        }
        if ($gender !== '' && $gender !== 'female' && $gender !== 'male') {
            $profile_errors[] = t('Cinsiyet seçin.');
        }
        $birth_ts = $birth !== '' ? strtotime($birth) : null;
        if ($birth !== '' && ($birth_ts === false || $birth_ts > time() || user_age($birth) === null)) {
            $profile_errors[] = t('Geçerli bir doğum tarihi girin.');
        }
        $height_val = null;
        if ($height !== '') {
            if (!is_numeric($height) || (float)$height < 50 || (float)$height > 250) {
                $profile_errors[] = t('Boy 50–250 cm aralığında olmalıdır.');
            } else { $height_val = (int)round((float)$height); }
        }
        $weight_val = null;
        if ($weight !== '') {
            if (!is_numeric($weight) || (float)$weight < 2 || (float)$weight > 500) {
                $profile_errors[] = t('Kilo 2–500 kg aralığında olmalıdır.');
            } else { $weight_val = round((float)$weight, 2); }
        }

        if (!$profile_errors) {
            $upd = db()->prepare(
                'UPDATE users
                    SET full_name = ?, gender = ?, birth_date = ?, height_cm = ?, weight_kg = ?
                  WHERE id = ?'
            );
            $upd->execute([
                $full_name !== '' ? $full_name : null,
                $gender    !== '' ? $gender    : null,
                $birth_ts ? date('Y-m-d', $birth_ts) : null,
                $height_val,
                $weight_val,
                (int)$user['id'],
            ]);
            header('Location: ' . BASE_URL . '/account.php?updated=1');
            exit;
        }
    } else {
        // --- Hesap sil ---
        if (!$csrf_ok) {
            $errors[] = t('Oturum süresi dolmuş olabilir. Sayfayı yenileyip tekrar deneyin.');
        }

        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $confirm  = isset($_POST['confirm']) ? trim($_POST['confirm']) : '';

        if (!$errors && $confirm !== 'EVET, SIL') {
            $errors[] = t('Onay metnini büyük harflerle "EVET, SIL" şeklinde yazın.');
        }

        if (!$errors) {
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([(int)$user['id']]);
            $hash = $stmt->fetchColumn();
            if (!$hash || !password_verify($password, $hash)) {
                $errors[] = t('Parola hatalı.');
            }
        }

        if (!$errors) {
            $del = db()->prepare('DELETE FROM users WHERE id = ?');
            $del->execute([(int)$user['id']]);

            logout_user();
            header('Location: ' . BASE_URL . '/login.php?deleted=1');
            exit;
        }
    }
}

$age = user_age(isset($user['birth_date']) ? $user['birth_date'] : null);
$bmi = user_bmi(
    isset($user['height_cm']) ? $user['height_cm'] : null,
    isset($user['weight_kg']) ? $user['weight_kg'] : null
);

$stats   = user_stats((int)$user['id']);
$created = strtotime((string)$user['created_at']);

$days_member = 1;
if ($created) {
    $days_member = max(1, (int)floor((time() - $created) / 86400));
}

$page_id    = 'account';
$page_title = t('Hesap');
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
    <?php if (!empty($_GET['updated'])): ?>
        <div class="alert alert-ok"><?= e(t('Profil bilgileriniz güncellendi.')) ?></div>
    <?php endif; ?>

    <div class="kart">
        <div class="profile-head">
            <div class="profile-info">
                <h1 style="margin: 0 0 4px;"><?= e($user['full_name'] ?: $user['email']) ?></h1>
                <?php if (!empty($user['full_name'])): ?>
                    <p class="muted" style="margin: 0;"><?= e((string)$user['email']) ?></p>
                <?php else: ?>
                    <p class="muted" style="margin: 0;"><?= e(t('%s üye oldu', relative_date((string)$user['created_at']))) ?></p>
                <?php endif; ?>
            </div>
        </div>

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
                <div class="stat-num" data-count="<?= $days_member ?>"><?= $days_member ?></div>
                <div class="stat-label"><?= e(t('Gün üye')) ?></div>
            </div>
        </div>
    </div>

    <div class="kart reveal">
        <h2 style="margin: 0 0 var(--space-4);"><?= e(t('Kişisel bilgiler')) ?></h2>

        <div class="summary-pills" style="margin-bottom: var(--space-4);">
            <span class="badge badge-unknown"><?= e(gender_label($user['gender'] ?? null)) ?></span>
            <?php if ($age !== null): ?>
                <span class="badge badge-unknown"><?= e(t('%d yaşında', $age)) ?></span>
            <?php endif; ?>
            <?php if ($bmi !== null): ?>
                <span class="badge badge-normal"><?= e(t('VKİ')) ?>: <?= e((string)$bmi) ?> · <?= e(t(bmi_category($bmi))) ?></span>
            <?php endif; ?>
        </div>

        <?php if ($bmi !== null):
            // VKİ skalası: 15–40 aralığını 0–100%'e eşle, ibreyi yerleştir.
            $bmi_pos = max(0.0, min(100.0, ($bmi - 15) / 25 * 100));
        ?>
        <div class="bmi-scale" style="margin-bottom: var(--space-5);">
            <div class="bmi-scale-head">
                <span class="muted"><?= e(t('Vücut Kitle İndeksi')) ?></span>
                <strong><?= e((string)$bmi) ?> · <?= e(t(bmi_category($bmi))) ?></strong>
            </div>
            <div class="bmi-track">
                <span class="bmi-seg bmi-under" style="width:14%"></span>
                <span class="bmi-seg bmi-normal" style="width:26%"></span>
                <span class="bmi-seg bmi-over" style="width:20%"></span>
                <span class="bmi-seg bmi-obese" style="width:40%"></span>
                <span class="bmi-pointer" style="left:<?= number_format($bmi_pos, 2, '.', '') ?>%"></span>
            </div>
            <div class="bmi-scale-labels">
                <span><?= e(t('Düşük kilolu')) ?></span>
                <span><?= e(t('Normal')) ?></span>
                <span><?= e(t('Fazla kilolu')) ?></span>
                <span><?= e(t('Obez')) ?></span>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($profile_errors): ?>
            <div class="alert alert-err">
                <ul class="errors">
                    <?php foreach ($profile_errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">

            <div class="field">
                <label for="full_name"><?= e(t('Ad Soyad')) ?> <span class="muted"><?= e(t('(opsiyonel)')) ?></span></label>
                <input type="text" id="full_name" name="full_name" maxlength="120" value="<?= e((string)($user['full_name'] ?? '')) ?>">
            </div>

            <div class="field">
                <label for="gender"><?= e(t('Cinsiyet')) ?></label>
                <select id="gender" name="gender">
                    <option value=""><?= e(t('Seçiniz')) ?></option>
                    <option value="female"<?= ($user['gender'] ?? '') === 'female' ? ' selected' : '' ?>><?= e(t('Kadın')) ?></option>
                    <option value="male"<?= ($user['gender'] ?? '') === 'male' ? ' selected' : '' ?>><?= e(t('Erkek')) ?></option>
                </select>
            </div>

            <div class="field">
                <label for="birth_date"><?= e(t('Doğum tarihi')) ?></label>
                <input type="date" id="birth_date" name="birth_date" max="<?= date('Y-m-d') ?>" value="<?= e((string)($user['birth_date'] ?? '')) ?>">
            </div>

            <div style="display:flex; gap: var(--space-4);">
                <div class="field" style="flex:1;">
                    <label for="height_cm"><?= e(t('Boy')) ?> <span class="muted">cm</span></label>
                    <input type="number" id="height_cm" name="height_cm" step="1" min="50" max="250" value="<?= e((string)($user['height_cm'] ?? '')) ?>">
                </div>
                <div class="field" style="flex:1;">
                    <label for="weight_kg"><?= e(t('Kilo')) ?> <span class="muted">kg</span></label>
                    <input type="number" id="weight_kg" name="weight_kg" step="0.1" min="2" max="500" value="<?= e($user['weight_kg'] !== null ? rtrim(rtrim((string)$user['weight_kg'], '0'), '.') : '') ?>">
                </div>
            </div>

            <button type="submit" class="btn"><?= e(t('Kaydet')) ?></button>
        </form>
    </div>

    <div class="kart kart--danger reveal">
        <h2 style="margin-top: 0; color: var(--low-fg);"><?= e(t('Tehlikeli Bölge')) ?></h2>
        <p style="margin-bottom: var(--space-4);">
            <?= e(t('Hesabınızı kalıcı olarak silebilirsiniz. Bu işlem geri alınamaz; tüm raporlarınız, tahlil satırlarınız ve AI açıklamaları veritabanından kalıcı olarak silinir. Bu, KVKK kapsamında "veri silme hakkınızın" kullanımıdır.')) ?>
        </p>
        <button type="button" class="btn btn-danger" data-modal-open="#delete-modal">
            <?= e(t('Hesabımı Kalıcı Olarak Sil')) ?>
        </button>
    </div>
</div>

<!-- Silme onay modalı -->
<div class="modal-overlay" id="delete-modal" role="dialog" aria-modal="true" aria-labelledby="delete-title">
    <div class="modal-card">
        <h2 id="delete-title" style="margin-top:0; color: var(--low-fg);"><?= e(t('Emin misiniz?')) ?></h2>
        <p class="muted" style="margin-bottom: var(--space-4);">
            <?= e(t('Bu işlem geri alınamaz. Devam etmek için parolanızı girin ve onay metnini yazın.')) ?>
        </p>

        <?php if ($errors): ?>
            <div class="alert alert-err">
                <ul class="errors">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <div class="field">
                <label for="password"><?= e(t('Parolanız')) ?></label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <div class="field">
                <label for="confirm"><?= e(t('Onay metni')) ?> <span class="muted">(<?= e(t('büyük harflerle:')) ?> <code>EVET, SIL</code>)</span></label>
                <input type="text" id="confirm" name="confirm" required placeholder="EVET, SIL" autocomplete="off">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" data-modal-close><?= e(t('Vazgeç')) ?></button>
                <button type="submit" class="btn btn-danger"><?= e(t('Kalıcı Olarak Sil')) ?></button>
            </div>
        </form>
    </div>
</div>

<?php if ($errors): ?>
<script>
/* Hata varsa modalı otomatik aç (kullanıcı hatayı görsün) */
document.addEventListener('DOMContentLoaded', function () {
    if (window.modal) window.modal.open('#delete-modal');
});
</script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

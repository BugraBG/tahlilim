<?php
// kayit sayfasi. post gelince alanlari kontrol et, e-posta benzersiz mi bak,
// sifreyi bcrypt'le hashleyip kullaniciyi olustur, sonra otomatik giris yap.
// sifre kurali: en az 8 karakter, en az 1 harf + 1 rakam. ad soyad opsiyonel.
require_once __DIR__ . '/../includes/auth.php';
require_guest();

$hatalar = [];
$email_input     = '';
$full_name_input = '';
$gender_input    = '';
$birth_input     = '';
$height_input    = '';
$weight_input    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = isset($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_check($csrf)) {
        $hatalar[] = t('Oturum süresi dolmuş olabilir. Sayfayı yenileyip tekrar deneyin.');
    }

    $email_input     = isset($_POST['email'])      ? trim($_POST['email'])      : '';
    $full_name_input = isset($_POST['full_name'])  ? trim($_POST['full_name'])  : '';
    $gender_input    = isset($_POST['gender'])     ? trim($_POST['gender'])     : '';
    $birth_input     = isset($_POST['birth_date']) ? trim($_POST['birth_date']) : '';
    $height_input    = isset($_POST['height_cm'])  ? trim($_POST['height_cm'])  : '';
    $weight_input    = isset($_POST['weight_kg'])  ? trim($_POST['weight_kg'])  : '';
    $password        = isset($_POST['password'])         ? $_POST['password']         : '';
    $password2       = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : '';

    if ($email_input === '' || !filter_var($email_input, FILTER_VALIDATE_EMAIL)) {
        $hatalar[] = t('Geçerli bir e-posta adresi girin.');
    } elseif (mb_strlen($email_input) > 190) {
        $hatalar[] = t('E-posta adresi çok uzun.');
    }

    if (mb_strlen($password) < 8) {
        $hatalar[] = t('Parola en az 8 karakter olmalıdır.');
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $hatalar[] = t('Parola en az bir harf ve bir rakam içermelidir.');
    }

    if ($password !== $password2) {
        $hatalar[] = t('Parola tekrarı eşleşmiyor.');
    }

    if ($full_name_input !== '' && mb_strlen($full_name_input) > 120) {
        $hatalar[] = t('Ad-soyad çok uzun.');
    }

    // profil bilgileri
    if ($gender_input !== 'female' && $gender_input !== 'male') {
        $hatalar[] = t('Cinsiyet seçin.');
    }

    $birth_ts = $birth_input !== '' ? strtotime($birth_input) : false;
    if ($birth_ts === false || $birth_ts > time() || user_age($birth_input) === null) {
        $hatalar[] = t('Geçerli bir doğum tarihi girin.');
    }

    $height_val = null;
    if ($height_input !== '') {
        if (!is_numeric($height_input) || (float)$height_input < 50 || (float)$height_input > 250) {
            $hatalar[] = t('Boy 50–250 cm aralığında olmalıdır.');
        } else {
            $height_val = (int)round((float)$height_input);
        }
    }

    $weight_val = null;
    if ($weight_input !== '') {
        if (!is_numeric($weight_input) || (float)$weight_input < 2 || (float)$weight_input > 500) {
            $hatalar[] = t('Kilo 2–500 kg aralığında olmalıdır.');
        } else {
            $weight_val = round((float)$weight_input, 2);
        }
    }

    if (!$hatalar) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email_input]);
        if ($check->fetch()) {
            $hatalar[] = t('Bu e-posta zaten kayıtlı. Giriş yapmayı denediniz mi?');
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins  = db()->prepare(
                'INSERT INTO users (email, password_hash, full_name, gender, birth_date, height_cm, weight_kg)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $email_input,
                $hash,
                $full_name_input !== '' ? $full_name_input : null,
                $gender_input,
                date('Y-m-d', $birth_ts),
                $height_val,
                $weight_val,
            ]);
            $new_id = (int)db()->lastInsertId();
            login_user($new_id);
            header('Location: ' . BASE_URL . '/');
            exit;
        }
    }
}

$page_id    = 'register';
$page_title = t('Kayıt Ol');
require __DIR__ . '/../includes/header.php';
?>

<div class="page-auth">
    <div class="kart">
        <div style="text-align:center; margin-bottom: var(--space-5);">
            <h1 style="margin: 0 0 4px;"><?= e(t('Hesap Oluştur')) ?></h1>
            <p class="muted" style="margin:0;"><?= e(t('Tahlillerinizi güvenle saklayın ve anlamlandırın.')) ?></p>
        </div>

        <?php if ($hatalar): ?>
            <div class="alert alert-err">
                <div>
                    <strong><?= e(t('Lütfen düzeltin:')) ?></strong>
                    <ul class="errors">
                        <?php foreach ($hatalar as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="email"><?= e(t('E-posta')) ?></label>
                <div class="input-wrap">
                    <span class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    </span>
                    <input type="email" id="email" name="email" required maxlength="190"
                           value="<?= e($email_input) ?>" autocomplete="email" placeholder="<?= e(t('ornek@eposta.com')) ?>">
                </div>
            </div>

            <div class="field">
                <label for="full_name"><?= e(t('Ad Soyad')) ?> <span class="muted"><?= e(t('(opsiyonel)')) ?></span></label>
                <div class="input-wrap">
                    <span class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </span>
                    <input type="text" id="full_name" name="full_name" maxlength="120"
                           value="<?= e($full_name_input) ?>" autocomplete="name" placeholder="<?= e(t('Adınız Soyadınız')) ?>">
                </div>
            </div>

            <div class="field">
                <label for="gender"><?= e(t('Cinsiyet')) ?></label>
                <select id="gender" name="gender" required>
                    <option value=""><?= e(t('Seçiniz')) ?></option>
                    <option value="female"<?= $gender_input === 'female' ? ' selected' : '' ?>><?= e(t('Kadın')) ?></option>
                    <option value="male"<?= $gender_input === 'male' ? ' selected' : '' ?>><?= e(t('Erkek')) ?></option>
                </select>
                <p class="muted" style="font-size:0.74rem; margin:6px 0 0;"><?= e(t('Referans aralıkları cinsiyete göre ayarlanır.')) ?></p>
            </div>

            <div class="field">
                <label for="birth_date"><?= e(t('Doğum tarihi')) ?></label>
                <input type="date" id="birth_date" name="birth_date" required
                       value="<?= e($birth_input) ?>" max="<?= date('Y-m-d') ?>">
            </div>

            <div style="display:flex; gap: var(--space-4);">
                <div class="field" style="flex:1;">
                    <label for="height_cm"><?= e(t('Boy')) ?> <span class="muted"><?= e(t('(opsiyonel)')) ?></span></label>
                    <input type="number" id="height_cm" name="height_cm" step="1" min="50" max="250"
                           value="<?= e($height_input) ?>" placeholder="<?= e(t('cm')) ?>">
                </div>
                <div class="field" style="flex:1;">
                    <label for="weight_kg"><?= e(t('Kilo')) ?> <span class="muted"><?= e(t('(opsiyonel)')) ?></span></label>
                    <input type="number" id="weight_kg" name="weight_kg" step="0.1" min="2" max="500"
                           value="<?= e($weight_input) ?>" placeholder="<?= e(t('kg')) ?>">
                </div>
            </div>

            <div class="field">
                <label for="password"><?= e(t('Parola')) ?> <span class="muted"><?= e(t('(en az 8 karakter, harf + rakam)')) ?></span></label>
                <div class="input-wrap">
                    <span class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <input type="password" id="password" name="password" required minlength="8"
                           autocomplete="new-password" placeholder="••••••••">
                </div>
            </div>

            <div class="field">
                <label for="password_confirm"><?= e(t('Parola (tekrar)')) ?></label>
                <div class="input-wrap">
                    <span class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <input type="password" id="password_confirm" name="password_confirm" required minlength="8"
                           autocomplete="new-password" placeholder="••••••••">
                </div>
            </div>

            <button type="submit" class="btn-block"><?= e(t('Hesap Oluştur')) ?></button>
        </form>

        <p class="muted" style="margin-top: var(--space-5); text-align:center;">
            <?= e(t('Zaten hesabınız var mı?')) ?> <a href="<?= e(BASE_URL) ?>/login.php"><?= e(t('Giriş yapın')) ?></a>.
        </p>
    </div>
</div>

<script src="<?= e(BASE_URL) ?>/../assets/js/auth.js" defer></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>

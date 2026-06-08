<?php
// giris sayfasi. post gelince csrf + sifre kontrol, olursa iceri al.
// hata mesaji tek ("e-posta veya parola hatali") ki kullanici var mi belli olmasin.
require_once __DIR__ . '/../includes/auth.php';
require_guest();

$hatalar     = [];
$email_input = '';

$next = '';
if (isset($_GET['next'])) {
    $next = $_GET['next'];
} elseif (isset($_POST['next'])) {
    $next = $_POST['next'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = isset($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_check($csrf)) {
        $hatalar[] = t('Oturum süresi dolmuş olabilir. Sayfayı yenileyip tekrar deneyin.');
    }

    $email_input = '';
    if (isset($_POST['email'])) {
        $email_input = trim($_POST['email']);
    }
    $password = '';
    if (isset($_POST['password'])) {
        $password = $_POST['password'];
    }

    if ($email_input === '' || $password === '') {
        $hatalar[] = t('E-posta ve parolayı girin.');
    }

    if (!$hatalar) {
        $stmt = db()->prepare(
            'SELECT id, password_hash FROM users
             WHERE email = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$email_input]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $hatalar[] = t('E-posta veya parola hatalı.');
        } else {
            login_user((int)$user['id']);

            // next sadece kendi sitemizin yolu olabilir (acik yonlendirme olmasin)
            $safe_prefix = parse_url(BASE_URL, PHP_URL_PATH);
            if (!$safe_prefix) {
                $safe_prefix = '/';
            }
            if (is_string($next) && $next !== ''
                && str_starts_with($next, $safe_prefix)) {
                header('Location: ' . $next);
            } else {
                header('Location: ' . BASE_URL . '/');
            }
            exit;
        }
    }
}

$page_id    = 'login';
$page_title = t('Giriş Yap');
require __DIR__ . '/../includes/header.php';
?>

<div class="page-auth">
    <div class="kart">
        <div style="text-align:center; margin-bottom: var(--space-5);">
            <h1 style="margin: 0 0 4px;"><?= e(t('Giriş Yap')) ?></h1>
            <p class="muted" style="margin:0;"><?= e(t('Hesabınıza girip raporlarınıza ulaşın.')) ?></p>
        </div>

        <?php if (!empty($_GET['deleted'])): ?>
            <div class="alert alert-ok">
                <?= e(t('Hesabınız ve tüm verileriniz kalıcı olarak silindi. KVKK kapsamındaki "veri silme hakkı" başarıyla uygulanmıştır.')) ?>
            </div>
        <?php endif; ?>

        <?php if ($hatalar): ?>
            <div class="alert alert-err">
                <ul class="errors">
                    <?php foreach ($hatalar as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e((string)$next) ?>">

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
                <label for="password"><?= e(t('Parola')) ?></label>
                <div class="input-wrap">
                    <span class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <input type="password" id="password" name="password" required
                           autocomplete="current-password" placeholder="••••••••">
                </div>
            </div>

            <button type="submit" class="btn-block"><?= e(t('Giriş Yap')) ?></button>
        </form>

        <p class="muted" style="margin-top: var(--space-5); text-align:center;">
            <?= e(t('Hesabınız yok mu?')) ?> <a href="<?= e(BASE_URL) ?>/register.php"><?= e(t('Hemen kayıt olun')) ?></a>.
        </p>
    </div>
</div>

<script src="<?= e(BASE_URL) ?>/../assets/js/auth.js" defer></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>

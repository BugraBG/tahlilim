<?php
// oturum, csrf ve kullanici islemleri burada. db.php'yi de kendi cekiyor,
// o yuzden sayfalarda ayrica db.php require etmeye gerek yok.

require_once __DIR__ . '/db.php';

// oturumu baslat
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,            // tarayici kapaninca silinsin
        'path'     => '/',
        'domain'   => '',
        'secure'   => false,        // localhost http; canlida true yap
        'httponly' => true,         // js erisemesin
        'samesite' => 'Lax',
    ]);
    session_start();
}

// dil destegi (oturumdan sonra, t() artik her yerde calisir)
require_once __DIR__ . '/i18n.php';
i18n_init();

// her ciktida kullandigim xss escape kisayolu
function e($s)
{
    if ($s === null) {
        $s = '';
    }
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

// giris yapan kullaniciyi getir. ayni istekte tekrar sorgu atmasin diye cache.
function current_user()
{
    static $cache = null;

    if (!is_logged_in()) {
        return null;
    }
    if ($cache !== null) {
        return $cache;
    }

    $stmt = db()->prepare(
        'SELECT id, email, full_name, gender, birth_date, height_cm, weight_kg, created_at
         FROM users
         WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        // kullanici silinmis, oturumu temizle
        logout_user();
        return null;
    }
    $cache = $user;
    return $cache;
}

function require_login()
{
    if (!current_user()) {
        $next = '';
        if (isset($_SERVER['REQUEST_URI'])) {
            $next = urlencode($_SERVER['REQUEST_URI']);
        }
        header('Location: ' . BASE_URL . '/login.php?next=' . $next);
        exit;
    }
}

function require_guest()
{
    if (current_user()) {
        header('Location: ' . BASE_URL . '/');
        exit;
    }
}

// csrf: oturum basina tek jeton
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check($token)
{
    if (empty($_SESSION['csrf'])) {
        return false;
    }
    if (!is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf'], $token);
}

// forma gizli csrf inputu
function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function login_user($user_id)
{
    // session fixation'a karsi id'yi yenile
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
}

function logout_user()
{
    $_SESSION = array();

    // cerezi tarayicidan da sil
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// --- arayuz yardimcilari ---

// "5 dakika once", "3 gun once" gibi. bir haftadan eskiyse gg.aa.yyyy.
function relative_date($dt)
{
    if (!$dt) return '—';
    $ts = strtotime($dt);
    if (!$ts) return $dt;
    $fark = time() - $ts;
    if ($fark < 60)        return t('az önce');
    if ($fark < 3600)      return t('%d dakika önce', floor($fark / 60));
    if ($fark < 86400)     return t('%d saat önce', floor($fark / 3600));
    if ($fark < 7 * 86400) return t('%d gün önce', floor($fark / 86400));
    return date('d.m.Y', $ts);
}

// dogum tarihinden yas
function user_age($birth_date)
{
    if (!$birth_date) return null;
    $ts = strtotime($birth_date);
    if (!$ts) return null;
    $yas = floor((time() - $ts) / (365.25 * 86400));
    if ($yas >= 0 && $yas <= 130) {
        return $yas;
    }
    return null;
}

// boy(cm) ve kilodan vki
function user_bmi($height_cm, $weight_kg)
{
    $h = (float)$height_cm;
    $w = (float)$weight_kg;
    if ($h <= 0 || $w <= 0) return null;
    $m = $h / 100;
    return round($w / ($m * $m), 1);
}

// vki -> kategori (t() ile cevrilebilen turkce anahtar)
function bmi_category($bmi)
{
    if ($bmi < 18.5) return 'Düşük kilolu';
    if ($bmi < 25)   return 'Normal';
    if ($bmi < 30)   return 'Fazla kilolu';
    return 'Obez';
}

function gender_label($g)
{
    if ($g == 'female') return t('Kadın');
    if ($g == 'male')   return t('Erkek');
    return '—';
}

// e-postaya gore sabit bir renk uretiyorum (avatar arkaplani)
function avatar_color($email)
{
    $hash = md5(strtolower(trim($email)));
    $hue  = hexdec(substr($hash, 0, 2)) / 255 * 360;
    return sprintf('hsl(%.1f, 60%%, 42%%)', $hue);
}

// avatardaki bas harf (once ad soyad, yoksa e-posta)
function avatar_letter($email, $name = null)
{
    if ($name !== null && trim($name) !== '') {
        $parts = preg_split('/\s+/', trim($name));
        if ($parts && isset($parts[0]) && $parts[0] !== '') {
            return mb_strtoupper(mb_substr($parts[0], 0, 1));
        }
    }
    return mb_strtoupper(mb_substr($email, 0, 1));
}

// hazir avatar html'i
function render_avatar($user, $small = false)
{
    $email  = isset($user['email']) ? $user['email'] : '';
    $color  = avatar_color($email);
    $letter = avatar_letter($email, isset($user['full_name']) ? $user['full_name'] : null);
    $cls    = 'avatar';
    if ($small) {
        $cls = 'avatar avatar-sm';
    }
    return '<span class="' . e($cls) . '" style="background:' . e($color) . '">' . e($letter) . '</span>';
}

// ust kisimda gosterdigim ozet: toplam rapor, dikkat degeri (low+high), son rapor
function user_stats($user_id)
{
    $stmt = db()->prepare(
        "SELECT COUNT(DISTINCT r.id) AS total_reports,
                COALESCE(SUM(CASE WHEN ri.status IN ('LOW','HIGH') THEN 1 ELSE 0 END), 0) AS abnormal_total,
                MAX(r.created_at) AS last_report
           FROM reports r
           LEFT JOIN report_items ri ON ri.report_id = r.id
          WHERE r.user_id = ?"
    );
    $stmt->execute([$user_id]);
    $r = $stmt->fetch();
    if (!$r) {
        $r = array();
    }
    return array(
        'total_reports'  => isset($r['total_reports'])  ? (int)$r['total_reports']  : 0,
        'abnormal_total' => isset($r['abnormal_total']) ? (int)$r['abnormal_total'] : 0,
        'last_report'    => isset($r['last_report'])    ? $r['last_report']         : null,
    );
}

// testlerin zaman icindeki degerleri (trend grafikleri icin).
// codes verilirse sadece o testler, yoksa hepsi. noktalar eskiden yeniye sirali.
// donus: test_code => [name_tr, name_en, unit, points[v,status,low,high,date]]
function trend_series($user_id, $codes = null)
{
    $params = array($user_id);
    $filter = '';

    if ($codes !== null) {
        // bos ve tekrar eden kodlari ele
        $temiz = array();
        foreach ($codes as $c) {
            if ($c !== null && $c !== '' && !in_array($c, $temiz)) {
                $temiz[] = $c;
            }
        }
        if (count($temiz) == 0) {
            return array();
        }
        $isaretler = array();
        foreach ($temiz as $c) {
            $isaretler[] = '?';
            $params[] = $c;
        }
        $filter = ' AND ri.test_code IN (' . implode(',', $isaretler) . ')';
    }

    $stmt = db()->prepare(
        "SELECT ri.test_code, ri.value, ri.unit, ri.status,
                ri.ref_low_snapshot  AS low,
                ri.ref_high_snapshot AS high,
                r.created_at,
                tr.name_tr, tr.name_en, tr.unit AS ref_unit
           FROM report_items ri
           JOIN reports r          ON r.id  = ri.report_id
           LEFT JOIN test_reference tr ON tr.code = ri.test_code
          WHERE r.user_id = ?$filter
          ORDER BY ri.test_code, r.created_at ASC, r.id ASC"
    );
    $stmt->execute($params);

    $sonuc = array();
    foreach ($stmt->fetchAll() as $row) {
        $code = $row['test_code'];
        if (!isset($sonuc[$code])) {
            $unit = ($row['unit'] != '') ? $row['unit'] : (isset($row['ref_unit']) ? $row['ref_unit'] : '');
            $sonuc[$code] = array(
                'name_tr' => ($row['name_tr'] !== null) ? $row['name_tr'] : $code,
                'name_en' => ($row['name_en'] !== null) ? $row['name_en'] : null,
                'unit'    => $unit,
                'points'  => array(),
            );
        }
        $sonuc[$code]['points'][] = array(
            'v'      => (float)$row['value'],
            'status' => $row['status'],
            'low'    => ($row['low']  !== null) ? (float)$row['low']  : null,
            'high'   => ($row['high'] !== null) ? (float)$row['high'] : null,
            'date'   => $row['created_at'],
        );
    }
    return $sonuc;
}

// rapor tablosundaki kucuk trend cizgisi (svg). cizgi + referans bandi + son nokta.
// 2'den az olcum varsa bos donuyor (cizecek bir sey yok).
function mini_sparkline($points, $low, $high)
{
    $n = count($points);
    if ($n < 2) return '';

    // svg olcusu ve kenar bosluklari
    $W = 132; $H = 34; $padX = 3; $padY = 5;

    // degerleri topla, en kucuk-en buyuk bul
    $vals = array();
    foreach ($points as $p) {
        $vals[] = (float)$p['v'];
    }
    $lo = min($vals);
    $hi = max($vals);
    if ($low !== null) {
        if ($low < $lo) $lo = $low;
        if ($low > $hi) $hi = $low;
    }
    if ($high !== null) {
        if ($high < $lo) $lo = $high;
        if ($high > $hi) $hi = $high;
    }
    if ($hi <= $lo) $hi = $lo + 1;
    $span = $hi - $lo;
    $lo = $lo - $span * 0.12;
    $hi = $hi + $span * 0.12;
    $span = $hi - $lo;

    $svg = '<svg class="sparkline" viewBox="0 0 ' . $W . ' ' . $H . '" width="' . $W . '" height="' . $H
         . '" preserveAspectRatio="none" aria-hidden="true">';

    // referans bandi (varsa)
    if ($low !== null && $high !== null && $high > $low) {
        $yust = $padY + (1 - (($high - $lo) / $span)) * ($H - 2 * $padY);
        $yalt = $padY + (1 - (($low - $lo) / $span)) * ($H - 2 * $padY);
        $svg .= '<rect class="spark-band" x="0" y="' . number_format($yust, 2, '.', '')
              . '" width="' . $W . '" height="' . number_format($yalt - $yust, 2, '.', '') . '"></rect>';
    }

    // cizgi noktalari
    $pts = array();
    for ($i = 0; $i < $n; $i++) {
        $x = $padX + ($i / ($n - 1)) * ($W - 2 * $padX);
        $y = $padY + (1 - (((float)$points[$i]['v'] - $lo) / $span)) * ($H - 2 * $padY);
        $pts[] = number_format($x, 2, '.', '') . ',' . number_format($y, 2, '.', '');
    }
    $svg .= '<polyline class="spark-line" fill="none" points="' . implode(' ', $pts) . '"></polyline>';

    // son nokta durum rengiyle
    $last = $points[$n - 1];
    $lx = $padX + ($W - 2 * $padX);
    $ly = $padY + (1 - (((float)$last['v'] - $lo) / $span)) * ($H - 2 * $padY);
    $svg .= '<circle class="spark-dot pin-' . e(strtolower($last['status']))
          . '" cx="' . number_format($lx, 2, '.', '') . '" cy="' . number_format($ly, 2, '.', '') . '" r="3"></circle>';

    return $svg . '</svg>';
}

<?php
// veritabani baglantisi. db() cagirinca PDO donuyor.

$configPath = __DIR__ . '/../config/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    exit('Yapılandırma dosyası bulunamadı. config/config.example.php dosyasını config/config.php olarak kopyalayın.');
}
require_once $configPath;

function db()
{
    // ayni baglantiyi tekrar acmamak icin static tutuyorum
    static $pdo = null;
    if ($pdo != null) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false); // gercek prepared statement
    } catch (PDOException $e) {
        http_response_code(500);
        if (defined('APP_ENV') && APP_ENV === 'development') {
            exit('Veritabanı bağlantı hatası: ' . $e->getMessage());
        }
        exit('Veritabanına şu anda bağlanılamıyor. Lütfen daha sonra tekrar deneyin.');
    }

    return $pdo;
}

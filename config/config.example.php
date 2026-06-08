<?php
// ornek ayar dosyasi. bunu config.php olarak kopyala ve doldur.
// config.php git'e eklenmez (api anahtari icinde).

// veritabani (xampp)
define('DB_HOST',    '127.0.0.1');
define('DB_NAME',    'tahlil_aciklayici');
define('DB_USER',    'root');
define('DB_PASS',    '');              // xampp'ta parola yok
define('DB_CHARSET', 'utf8mb4');       // turkce karakter

// uygulama
define('APP_NAME', 'Tahlilim');
define('DEFAULT_LANG', 'tr');          // varsayilan dil
define('APP_ENV', 'development');      // canlida 'production'

// saat dilimi
define('APP_TIMEZONE', 'Europe/Istanbul');
date_default_timezone_set(APP_TIMEZONE);

define('BASE_URL', 'http://localhost/tahlil-aciklayici/public');

// guvenlik
define('SESSION_NAME', 'tsa_session');
define('UPLOAD_DIR', __DIR__ . '/../uploads');   // web koku disinda

// yapay zeka. anahtar bos olunca demo mod calisiyor.
define('AI_ENABLED', true);
define('AI_API_KEY', '');              // gizli anahtar buraya
define('AI_BASE_URL', 'https://api.openai.com/v1/chat/completions');
define('AI_MODEL',    'gpt-4o-mini');
define('AI_TIMEOUT',  30);             // saniye

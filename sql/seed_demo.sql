-- hizli test icin demo hesap ekler. e-posta: demo@test.com  parola: demo1234
-- sadece gelistirme ortaminda kullan, canlida calistirma.

SET NAMES utf8mb4;
USE `tahlil_aciklayici`;

INSERT INTO users (email, password_hash, full_name)
VALUES (
    'demo@test.com',
    '$2y$10$OfGlI71b9aB6z12tH7dOGuOXmULz4nIj9Yh.lBU0Zt2x2idJWlIQy',
    'Demo Kullanıcı'
)
ON DUPLICATE KEY UPDATE
    password_hash = VALUES(password_hash),
    full_name     = VALUES(full_name),
    deleted_at    = NULL;

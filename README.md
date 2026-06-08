# Tahlilim - Kan Tahlili Açıklayıcı

Kan/lab tahlili değerlerini girip sade bir açıklama almanı sağlayan web uygulaması.
Değerleri girersin, sistem referans aralığıyla karşılaştırıp **düşük / normal / yüksek**
diye işaretler, sonra yapay zekâ (ya da anahtar yoksa hazır şablon) bunları gündelik
dille anlatır ve doktoruna sorabileceğin sorular çıkarır. Geçmiş raporların da saklanır.

> **Tıbbi uyarı:** Bu sistem teşhis koymaz, sadece bilgilendirme amaçlıdır. Kesin
> değerlendirme için doktora başvur. Yapay zekâ hiçbir koşulda teşhis koymaz.

## Neler var

- Üyelik (kayıt / giriş / çıkış), profil (cinsiyet, doğum tarihi, boy, kilo → VKİ)
- Tahlil değerlerini elle girme + PDF'ten içe aktarma (e-Nabız PDF'leri dahil)
- Cinsiyete duyarlı referans aralıkları, renk kodlu sonuç tablosu, sağlık skoru
- Yapay zekâ açıklaması + doktora sorular (anahtar yoksa şablon "demo" modu)
- Aynı testin zaman içindeki trend grafiği + VKİ göstergesi
- Türkçe / İngilizce dil desteği
- KVKK kapsamında hesabı ve tüm verileri kalıcı silme

## Kullanılan teknolojiler

- Frontend: HTML, CSS, saf JavaScript (kütüphane yok)
- Backend: PHP (çerçeve yok), MySQL/MariaDB (PDO)
- AI: PHP + cURL ile OpenAI uyumlu chat endpoint
- Ortam: XAMPP (Apache + MySQL + phpMyAdmin)

Mantık şu: "AI olmasa bile çalışsın." Önce kaydet → karşılaştır → göster (saf PHP),
AI sadece en üstte bir açıklama katmanı. API anahtarı yoksa şablon tabanlı demo devreye girer.

## Kurulum

1. XAMPP kur, Control Panel'den Apache + MySQL'i başlat (`apachefriends.org`).
2. Proje klasörünü `xampp/htdocs/tahlil-aciklayici/` içine koy.
   Erişim adresi: `http://localhost/tahlil-aciklayici/public/` (web kökü `public/`).
3. `config/config.example.php` dosyasını `config/config.php` olarak kopyala, içini doldur.
   XAMPP varsayılanı: `DB_USER='root'`, `DB_PASS=''`. `AI_API_KEY` boş kalırsa demo mod çalışır.
4. phpMyAdmin'den `sql/schema.sql`'i içe aktar (veritabanını, 5 tabloyu ve test
   sözlüğünü kurar). İstersen `sql/seed_demo.sql` ile demo hesabı ekle.
   Şema sonradan değiştiyse `sql/migration_v2.sql`, `migration_v3.sql` ve `migration_v4.sql`'i de çalıştır.
5. `http://localhost/tahlil-aciklayici/public/` adresini aç.

> Port 80 doluysa (Skype, IIS vb.) Apache'yi httpd.conf'tan 8080'e alıp adresleri
> `http://localhost:8080/...` şeklinde kullanabilirsin.

## Klasör yapısı

```
tahlil-aciklayici/
├── config/      config.example.php (kopyala) + config.php (gizli, .gitignore'da)
├── sql/         schema.sql + migration_v2/v3/v4 + seed_demo.sql
├── includes/    db.php, auth.php, i18n.php, header.php, footer.php, lang/
├── src/         LabAnalyzer.php, AiClient.php, PdfExtractor.php
├── public/      web kökü: index, register, login, logout, dashboard, upload, report, account
├── assets/      css/style.css, js/*.js
└── uploads/     web kökü dışında
```

## Güvenlik tarafı

- Parola: `password_hash()` / `password_verify()` (bcrypt)
- SQL: hepsi PDO prepared statement
- CSRF: formlarda oturum tabanlı jeton
- XSS: çıktılar `htmlspecialchars()` (`e()`) ile kaçışlanıyor
- AI anahtarı sadece sunucuda (`config.php`), JS'e gönderilmiyor
- Sağlık verisi KVKK'da özel nitelikli, az veri topla, kullanıcı silebilsin

Fizibilite notları: [`docs/FIZIBILITE.md`](docs/FIZIBILITE.md)

## Not

Üniversite "İleri Web Programlama" dersi final ödevi olarak tek kişi geliştirdim.

# Fizibilite Raporu - Tahlilim

Tarih: 2026-06-08

Bu rapor sistemin bugünkü durumunu, sınırlarını, denenebilecek entegrasyonları ve
yasal/teknik engelleri özetliyor. Tıbbi onay belgesi değil.

## 1. Özet

Sistem, kullanıcının girdiği kan/lab tahlil değerlerini referans aralıklarıyla
karşılaştırıp LOW / NORMAL / HIGH diye sınıflıyor ve sade dille açıklıyor. Ana ilke
"AI olmasa bile çalışsın": OpenAI uyumlu bir API anahtarı tanımlıysa yapay zekâ modu,
yoksa şablon (demo) modu devreye giriyor. Hiçbir durumda teşhis üretilmiyor.

Şu an çalışan özellikler:

- Üyelik (bcrypt parola, CSRF, session_regenerate_id) + profil (cinsiyet, doğum
  tarihi, boy, kilo → VKİ)
- Elle tahlil girişi + PDF'ten içe aktarma (e-Nabız PDF'leri dahil)
- 48 testlik referans sözlüğü, cinsiyete duyarlı aralıklar, referans snapshot
- LOW/NORMAL/HIGH sınıflama + renk kodlu tablo + sağlık skoru
- AI / demo açıklaması + rapora özel doktora sorular
- Testin zaman içindeki trend grafiği + VKİ göstergesi
- Türkçe / İngilizce arayüz
- KVKK kapsamında hesap + tüm veriyi kalıcı silme

## 2. Kalan sınırlamalar

| Sınırlama | Etkisi | Olası çözüm |
|---|---|---|
| Veri elle / PDF'ten giriliyor | Hata payı var; PDF'te bazen değer kayması oluyor | Birim ve kategori listeden seçiliyor; PDF yarı otomatik, kullanıcı onaylıyor |
| Referanslar cinsiyete duyarlı ama yaşa değil | Çocuk/yaş gruplarına özel aralık yok | İleride `test_reference`'a `age_min/age_max` kolonları |
| AI çağrısı maliyetli | Rapor başına 1 API çağrısı (düşük ama gerçek) | Açıklama dile göre cache'leniyor; demo modu kalıcı yedek |
| Saklama süresi sınırsız | Eski veriler birikir | İleride "X ay sonra otomatik sil" eklenebilir |

Önceki sürümlerde sınırlama olarak yazdığım çok dillilik, cinsiyete duyarlı referans,
PDF içe aktarma ve test sözlüğünün darlığı artık çözüldü.

## 3. Denenen / düşünülen entegrasyonlar

### 3.1 e-Nabız

Vatandaş tahlilleri e-Nabız'dan otomatik çekilebilir mi? Bireysel kullanıcı için
kullanılabilir bir API yolu yok.

- Resmi 3. taraf yetkilendirme (OAuth tarzı): yok. API yalnızca onaylı kuruluşlara
  (hastane, eczane, lab) açık.
- e-Devlet şifresiyle login taklidi: yapılmamalı. Kullanıcının T.C. + e-Devlet
  şifresini üçüncü tarafa emanet ettirmek etik/yasal/güvenlik açısından kabul edilemez;
  ayrıca CAPTCHA, mobil imza, bot koruması zaten engelliyor.
- PDF indir + yükle: uygulanabilir, **ve bu yol uygulandı.** Kullanıcı e-Nabız'dan
  kendi tahlil PDF'ini alıyor, sisteme yüklüyor, `PdfExtractor` tabloyu çıkarıyor,
  form ön-doluyor, kullanıcı kontrol edip kaydediyor. (Harici kütüphane kullanmadım,
  saf PHP yazdım; e-Nabız'ın CID font / ToUnicode yapısını da çözüyor.)
- Ekran görüntüsünden OCR: yapılabilir ama tıbbi veride yanlış okuma riski yüksek,
  kontrol+onay şart olur. Şu an yapmadım.

### 3.2 HL7 / FHIR

FHIR, sağlık sistemleri arası veri taşıyan uluslararası standart (REST + JSON).
Bireysel uygulama olarak bir hastane/lab FHIR uç noktasına erişemeyiz; bu yetki
kurumsal ve KVKK + Bakanlık yönetmeliği gerektiriyor. Ama PDF'ten çıkan yapılandırılmış
veriyi ileride FHIR `Observation` kaynağına haritalamak mümkün, şu an gerek yok,
tasarımda engel de yok.

### 3.3 LOINC

LOINC, tıbbi gözlemlerin uluslararası kod sistemi (örn. Hemoglobin = `718-7`).
Şu an lokal kod kullanıyorum (HGB, GLU vb.). İleride `test_reference`'a `loinc_code`
kolonu eklenirse PDF/FHIR eşleştirmesi kolaylaşır. Şimdilik sırada değil.

## 4. KVKK

Sağlık verisi KVKK Madde 6'ya göre "özel nitelikli kişisel veri"; normalden daha sıkı
koruma istiyor.

| İlke | Bu sistemde |
|---|---|
| Veri minimizasyonu | Sadece e-posta + parola zorunlu; ad-soyad opsiyonel. Tahlilleri kullanıcı kendi giriyor. |
| Amaç sınırlaması | Veri yalnızca rapor analizi + açıklama için; 3. tarafla paylaşılmıyor. AI'ya giderken sadece anonim test değerleri gönderiliyor, kimlik bilgisi prompt'a konmuyor. |
| Silme hakkı | `account.php`'den hesap + tüm veri kalıcı silinebiliyor (CASCADE). |
| Veri güvenliği | bcrypt parola, PDO prepared statement, CSRF + SameSite, HttpOnly cookie, gizli config, uploads web kökü dışında. |
| Saklama süresi | Şu an sınırsız; ileride otomatik silme eklenebilir. |

Üretime geçilecekse eklenmesi gerekenler: aydınlatma metni, kayıtta açık rıza onay
kutusu, ticari olursa VERBİS kaydı, veri ihlali bildirim akışı (72 saat).

## 5. Maliyet

Geliştirme ortamı XAMPP (yerel, ücretsiz). Üretimde:

- Sunucu: paylaşımlı PHP hosting (~50-100 TL/ay) ya da VPS (~250 TL/ay)
- AI (gpt-4o-mini, ~1500 token/rapor): rapor başına ~0.01 TL; ayda 10.000 rapor ≈ 100 TL
- SSL: Let's Encrypt (ücretsiz)
- Yedek: `mysqldump`

Yani küçük ölçekte ~100 TL/ay civarında yayında tutulabilir.

## 6. Riskler

| Risk | Olasılık | Etki | Azaltma |
|---|---|---|---|
| Kullanıcı yanlış değer girer | Yüksek | Yanıltıcı sonuç | Birim listeden zorunlu, disclaimer öne çıkarılmış, PDF onayı |
| AI servisi kesilir | Orta | Açıklama üretilemez | Demo modu otomatik devreye girer |
| Veri ihlali | Düşük | KVKK cezası + güven kaybı | Şifreli parola, CSRF, prepared statement, gizli config |
| AI halüsinasyonu | Orta | Yanlış bilgi | Prompt'ta teşhis yasağı + düşük temperature + her açıklamada doktor uyarısı |
| e-Nabız politikası değişir | Düşük | Yol haritası etkilenir | Sistem elle girişle bağımsız çalıştığı için durmaz |

## 7. Sonuç

Sistem, küçük ölçekli / eğitim ve kişisel kullanım amaçlı olarak fizibil ve KVKK temel
ilkelerine uyumlu. En büyük sınır veri girişinin elle olmasıydı; bunu PDF içe aktarmayla
büyük ölçüde rahatlattım. e-Nabız ile doğrudan API entegrasyonu ancak "yetkili kuruluş"
statüsüyle mümkün, o da bu ödevin kapsamı dışında.

Sırada ne var: yaşa duyarlı referans aralıkları, PDF değer-kayması iyileştirmesi ve
üretim öncesi KVKK metinleri (aydınlatma + açık rıza). LOINC/FHIR eşleştirmesi uzun vade.

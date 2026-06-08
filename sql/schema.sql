-- Veritabani semasi - Tahlilim
-- phpMyAdmin > Import ile bu dosyayi calistir. Veritabani + tablolar + test sozlugu olusur.
-- Not: bu dosya tablolari DROP edip yeniden kurar, yani mevcut veri silinir.
--      Veriyi koruyarak guncellemek icin migration_v2.sql / migration_v3.sql kullan.

SET NAMES utf8mb4;
SET time_zone = '+03:00';

CREATE DATABASE IF NOT EXISTS `tahlil_aciklayici`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `tahlil_aciklayici`;

DROP TABLE IF EXISTS report_explanations;
DROP TABLE IF EXISTS report_items;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS test_reference;
DROP TABLE IF EXISTS users;

-- Kullanicilar. Hasta profili (cinsiyet/yas/boy/kilo) referans araliklari
-- ve grafikler icin tutuluyor. Hepsi opsiyonel.
CREATE TABLE users (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email          VARCHAR(190) NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  full_name      VARCHAR(120) NULL,
  gender         ENUM('female','male') NULL,
  birth_date     DATE NULL,
  height_cm      SMALLINT UNSIGNED NULL,
  weight_kg      DECIMAL(5,2) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at     DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Referans araliklari. Her kodun tek satiri var.
-- ref_low / ref_high genel (cinsiyet farketmeyen) aralik.
-- Cinsiyete gore farkliysa _f (kadin) ve _m (erkek) sutunlari doldurulur;
-- bos ise genel aralik kullanilir.
CREATE TABLE test_reference (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code            VARCHAR(32)  NOT NULL,
  name_tr         VARCHAR(120) NOT NULL,
  name_en         VARCHAR(120) NULL,
  unit            VARCHAR(32)  NOT NULL,
  ref_low         DECIMAL(10,3) NULL,
  ref_high        DECIMAL(10,3) NULL,
  ref_low_f       DECIMAL(10,3) NULL,
  ref_high_f      DECIMAL(10,3) NULL,
  ref_low_m       DECIMAL(10,3) NULL,
  ref_high_m      DECIMAL(10,3) NULL,
  category        VARCHAR(64)  NULL,
  description_tr  VARCHAR(500) NULL,
  description_en  VARCHAR(500) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_test_reference_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reports (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(160) NOT NULL DEFAULT 'Tahlil Raporu',
  notes       VARCHAR(1000) NULL,
  source      ENUM('manual','pdf') NOT NULL DEFAULT 'manual',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_reports_user_created (user_id, created_at),
  CONSTRAINT fk_reports_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rapor satirlari. Cekildigi andaki referansi snapshot olarak saklar ki
-- ileride referans degisse bile eski rapor dogru renklensin.
CREATE TABLE report_items (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_id          INT UNSIGNED NOT NULL,
  test_code          VARCHAR(32) NOT NULL,
  value              DECIMAL(10,3) NOT NULL,
  unit               VARCHAR(32) NOT NULL,
  status             ENUM('LOW','NORMAL','HIGH') NOT NULL,
  ref_low_snapshot   DECIMAL(10,3) NULL,
  ref_high_snapshot  DECIMAL(10,3) NULL,
  PRIMARY KEY (id),
  KEY ix_report_items_report (report_id),
  KEY ix_report_items_code (test_code),
  CONSTRAINT fk_report_items_report
    FOREIGN KEY (report_id) REFERENCES reports(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE report_explanations (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_id       INT UNSIGNED NOT NULL,
  source          ENUM('AI','DEMO') NOT NULL,
  lang            CHAR(2) NOT NULL DEFAULT 'tr',
  summary_text    MEDIUMTEXT NOT NULL,
  questions_text  MEDIUMTEXT NULL,
  diet_text       MEDIUMTEXT NULL,
  model           VARCHAR(64) NULL,
  tokens_used     INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_explanations_report_created (report_id, created_at),
  CONSTRAINT fk_explanations_report
    FOREIGN KEY (report_id) REFERENCES reports(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Test sozlugu (yetiskin, egitim amacli ortalama araliklar).
-- Gercek klinik kararda kullanilmaz; laboratuvara gore degisir.
INSERT INTO test_reference
  (code, name_tr, name_en, unit, ref_low, ref_high, ref_low_f, ref_high_f, ref_low_m, ref_high_m, category, description_tr, description_en) VALUES
('HGB',  'Hemoglobin','Hemoglobin','g/dL', 12.0,17.5, 12.0,16.0, 13.5,17.5,'Hemogram','Kanın oksijen taşıyan proteini.','Oxygen-carrying protein in blood.'),
('HCT',  'Hematokrit','Hematocrit','%', 36.0,52.0, 36.0,46.0, 40.0,54.0,'Hemogram','Kandaki kırmızı hücre oranı.','Proportion of red cells in blood.'),
('WBC',  'Lökosit (Akyuvar)','White Blood Cell','10^3/uL', 4.0,10.0, NULL,NULL,NULL,NULL,'Hemogram','Bağışıklık sisteminin savunma hücreleri.','Immune defense cells.'),
('RBC',  'Eritrosit (Alyuvar)','Red Blood Cell','10^6/uL', 4.2,5.9, 4.0,5.2, 4.5,5.9,'Hemogram','Kırmızı kan hücrelerinin sayısı.','Red blood cell count.'),
('PLT',  'Trombosit','Platelet','10^3/uL', 150.0,450.0, NULL,NULL,NULL,NULL,'Hemogram','Kan pıhtılaşmasında görevli hücreler.','Cells that help blood clot.'),
('MCV',  'Ortalama Eritrosit Hacmi','Mean Corpuscular Volume','fL', 80.0,100.0, NULL,NULL,NULL,NULL,'Hemogram','Kırmızı kan hücresinin ortalama büyüklüğü.','Average size of a red cell.'),
('MCH',  'Ortalama Eritrosit Hb','Mean Corpuscular Hemoglobin','pg', 27.0,33.0, NULL,NULL,NULL,NULL,'Hemogram','Hücre başına düşen ortalama hemoglobin.','Average hemoglobin per red cell.'),
('MCHC', 'MCHC','MCHC','g/dL', 32.0,36.0, NULL,NULL,NULL,NULL,'Hemogram','Hücredeki hemoglobin yoğunluğu.','Hemoglobin concentration in cells.'),
('RDW',  'RDW','RDW','%', 11.5,14.5, NULL,NULL,NULL,NULL,'Hemogram','Kırmızı hücre boyut dağılımı.','Variation in red cell size.'),
('NEU',  'Nötrofil','Neutrophil','%', 40.0,70.0, NULL,NULL,NULL,NULL,'Hemogram','Bakteriyel savunmada önemli akyuvar türü.','White cells active against bacteria.'),
('LYM',  'Lenfosit','Lymphocyte','%', 20.0,40.0, NULL,NULL,NULL,NULL,'Hemogram','Bağışıklıkta görevli akyuvar türü.','White cells in immune response.'),
('MONO', 'Monosit','Monocyte','%', 2.0,8.0, NULL,NULL,NULL,NULL,'Hemogram','Doku temizliğinde görevli akyuvar.','White cells that clear debris.'),
('EOS',  'Eozinofil','Eosinophil','%', 1.0,6.0, NULL,NULL,NULL,NULL,'Hemogram','Alerji ve parazitle ilişkili akyuvar.','White cells linked to allergy/parasites.'),
('BASO', 'Bazofil','Basophil','%', 0.0,1.0, NULL,NULL,NULL,NULL,'Hemogram','Alerjik tepkilerde rol oynar.','Involved in allergic reactions.'),
('GLU',  'Açlık Glukozu','Fasting Glucose','mg/dL', 70.0,100.0, NULL,NULL,NULL,NULL,'Biyokimya','Açken ölçülen kan şekeri.','Blood sugar when fasting.'),
('HBA1C','HbA1c','HbA1c','%', 4.0,5.6, NULL,NULL,NULL,NULL,'Biyokimya','Son 2-3 ayın ortalama kan şekeri.','Average blood sugar of last 2-3 months.'),
('CRE',  'Kreatinin','Creatinine','mg/dL', 0.6,1.3, 0.5,1.1, 0.7,1.3,'Biyokimya','Böbrek fonksiyonunu yansıtır.','Reflects kidney function.'),
('UREA', 'Üre','Urea','mg/dL', 15.0,45.0, NULL,NULL,NULL,NULL,'Biyokimya','Böbrekle atılan atık ürün.','Waste filtered by kidneys.'),
('BUN',  'BUN','BUN','mg/dL', 7.0,20.0, NULL,NULL,NULL,NULL,'Biyokimya','Kandaki üre azotu.','Blood urea nitrogen.'),
('UA',   'Ürik Asit','Uric Acid','mg/dL', 2.4,7.0, 2.4,6.0, 3.4,7.0,'Biyokimya','Pürin metabolizması atığı.','Waste from purine metabolism.'),
('TP',   'Total Protein','Total Protein','g/dL', 6.4,8.3, NULL,NULL,NULL,NULL,'Biyokimya','Kandaki toplam protein.','Total protein in blood.'),
('ALB',  'Albümin','Albumin','g/dL', 3.5,5.2, NULL,NULL,NULL,NULL,'Biyokimya','Karaciğerde üretilen ana protein.','Main protein made by the liver.'),
('CA',   'Kalsiyum','Calcium','mg/dL', 8.6,10.3, NULL,NULL,NULL,NULL,'Biyokimya','Kemik ve sinir işlevinde önemli mineral.','Mineral for bone and nerves.'),
('NA',   'Sodyum','Sodium','mmol/L', 136.0,145.0, NULL,NULL,NULL,NULL,'Elektrolit','Sıvı dengesinde görevli elektrolit.','Electrolyte for fluid balance.'),
('K',    'Potasyum','Potassium','mmol/L', 3.5,5.1, NULL,NULL,NULL,NULL,'Elektrolit','Kalp ve kas işlevinde önemli.','Important for heart and muscle.'),
('CL',   'Klor','Chloride','mmol/L', 98.0,107.0, NULL,NULL,NULL,NULL,'Elektrolit','Asit-baz dengesinde görevli.','Helps acid-base balance.'),
('MG',   'Magnezyum','Magnesium','mg/dL', 1.7,2.2, NULL,NULL,NULL,NULL,'Elektrolit','Enzim ve kas işlevinde görevli mineral.','Mineral for enzymes and muscle.'),
('PHOS', 'Fosfor','Phosphorus','mg/dL', 2.5,4.5, NULL,NULL,NULL,NULL,'Elektrolit','Kemik ve enerji metabolizmasında görevli.','For bone and energy metabolism.'),
('FE',   'Demir','Iron','ug/dL', 60.0,170.0, NULL,NULL,NULL,NULL,'Biyokimya','Hemoglobin yapımında gerekli mineral.','Mineral needed to make hemoglobin.'),
('FERR', 'Ferritin','Ferritin','ng/mL', 15.0,300.0, 15.0,150.0, 30.0,400.0,'Biyokimya','Vücudun demir deposunu gösterir.','Shows body iron stores.'),
('B12',  'Vitamin B12','Vitamin B12','pg/mL', 200.0,900.0, NULL,NULL,NULL,NULL,'Vitamin','Kan yapımı ve sinir sağlığında gerekli.','For blood formation and nerves.'),
('FOL',  'Folik Asit','Folate','ng/mL', 3.0,17.0, NULL,NULL,NULL,NULL,'Vitamin','Hücre bölünmesinde gerekli vitamin.','Vitamin for cell division.'),
('VITD', '25-OH D Vitamini','Vitamin D (25-OH)','ng/mL', 30.0,100.0, NULL,NULL,NULL,NULL,'Vitamin','Kemik sağlığında önemli vitamin.','Vitamin important for bone health.'),
('CRP',  'CRP','C-Reactive Protein','mg/L', 0.0,5.0, NULL,NULL,NULL,NULL,'İnflamasyon','Vücuttaki iltihabı yansıtan değer.','Marker of inflammation.'),
('ESR',  'Sedimentasyon','ESR','mm/saat', 0.0,20.0, 0.0,20.0, 0.0,15.0,'İnflamasyon','İltihap hakkında fikir veren ölçüm.','Gives an idea about inflammation.'),
('AST',  'AST (SGOT)','AST (SGOT)','U/L', 0.0,40.0, NULL,NULL,NULL,NULL,'Karaciğer','Karaciğer ve kas enzimi.','Liver and muscle enzyme.'),
('ALT',  'ALT (SGPT)','ALT (SGPT)','U/L', 0.0,41.0, NULL,NULL,NULL,NULL,'Karaciğer','Karaciğere özgü enzim.','Enzyme specific to the liver.'),
('ALP',  'ALP','Alkaline Phosphatase','U/L', 40.0,130.0, NULL,NULL,NULL,NULL,'Karaciğer','Karaciğer ve kemik enzimi.','Liver and bone enzyme.'),
('GGT',  'GGT','GGT','U/L', 5.0,55.0, 6.0,42.0, 8.0,61.0,'Karaciğer','Safra yolları ile ilişkili enzim.','Enzyme linked to bile ducts.'),
('TBIL', 'Total Bilirubin','Total Bilirubin','mg/dL', 0.3,1.2, NULL,NULL,NULL,NULL,'Karaciğer','Alyuvar yıkımının atık ürünü.','Waste from red cell breakdown.'),
('DBIL', 'Direkt Bilirubin','Direct Bilirubin','mg/dL', 0.0,0.3, NULL,NULL,NULL,NULL,'Karaciğer','Karaciğerce işlenmiş bilirubin.','Bilirubin processed by the liver.'),
('CHOL', 'Total Kolesterol','Total Cholesterol','mg/dL', 0.0,200.0, NULL,NULL,NULL,NULL,'Lipid','Toplam kan kolesterolü.','Total blood cholesterol.'),
('LDL',  'LDL Kolesterol','LDL Cholesterol','mg/dL', 0.0,130.0, NULL,NULL,NULL,NULL,'Lipid','"Kötü" kolesterol olarak bilinir.','Known as "bad" cholesterol.'),
('HDL',  'HDL Kolesterol','HDL Cholesterol','mg/dL', 40.0,200.0, 50.0,200.0, 40.0,200.0,'Lipid','"İyi" kolesterol olarak bilinir.','Known as "good" cholesterol.'),
('TG',   'Trigliserit','Triglycerides','mg/dL', 0.0,150.0, NULL,NULL,NULL,NULL,'Lipid','Kandaki yağ türlerinden biri.','A type of fat in the blood.'),
('TSH',  'TSH','TSH','uIU/mL', 0.4,4.0, NULL,NULL,NULL,NULL,'Hormon','Tiroid bezini uyaran hormon.','Hormone that stimulates the thyroid.'),
('FT4',  'Serbest T4','Free T4','ng/dL', 0.8,1.8, NULL,NULL,NULL,NULL,'Hormon','Serbest tiroid hormonu (T4).','Free thyroid hormone (T4).'),
('FT3',  'Serbest T3','Free T3','pg/mL', 2.3,4.2, NULL,NULL,NULL,NULL,'Hormon','Serbest tiroid hormonu (T3).','Free thyroid hormone (T3).');

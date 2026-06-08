-- Migration v2 - mevcut veriyi silmeden yeni alanlari ve testleri ekler.
-- phpMyAdmin > tahlil_aciklayici > Import ile calistir. Tekrar calistirilabilir.

SET NAMES utf8mb4;
USE `tahlil_aciklayici`;

-- users: hasta profili alanlari
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS gender     ENUM('female','male') NULL AFTER full_name,
  ADD COLUMN IF NOT EXISTS birth_date DATE NULL AFTER gender,
  ADD COLUMN IF NOT EXISTS height_cm  SMALLINT UNSIGNED NULL AFTER birth_date,
  ADD COLUMN IF NOT EXISTS weight_kg  DECIMAL(5,2) NULL AFTER height_cm;

-- test_reference: ingilizce isim/aciklama + cinsiyete ozel araliklar
ALTER TABLE test_reference
  ADD COLUMN IF NOT EXISTS name_en        VARCHAR(120) NULL AFTER name_tr,
  ADD COLUMN IF NOT EXISTS ref_low_f      DECIMAL(10,3) NULL AFTER ref_high,
  ADD COLUMN IF NOT EXISTS ref_high_f     DECIMAL(10,3) NULL AFTER ref_low_f,
  ADD COLUMN IF NOT EXISTS ref_low_m      DECIMAL(10,3) NULL AFTER ref_high_f,
  ADD COLUMN IF NOT EXISTS ref_high_m     DECIMAL(10,3) NULL AFTER ref_low_m,
  ADD COLUMN IF NOT EXISTS description_en VARCHAR(500) NULL AFTER description_tr;

-- reports: kaynak (manuel / pdf)
ALTER TABLE reports
  ADD COLUMN IF NOT EXISTS source ENUM('manual','pdf') NOT NULL DEFAULT 'manual' AFTER notes;

-- report_explanations: dil
ALTER TABLE report_explanations
  ADD COLUMN IF NOT EXISTS lang CHAR(2) NOT NULL DEFAULT 'tr' AFTER source;

-- Test sozlugu: var olanlari guncelle, yenileri ekle.
INSERT INTO test_reference
  (code, name_tr, name_en, unit, ref_low, ref_high, ref_low_f, ref_high_f, ref_low_m, ref_high_m, category, description_tr, description_en) VALUES
('HGB',  'Hemoglobin','Hemoglobin','g/dL', 12.0,17.5, 12.0,16.0, 13.5,17.5,'Hemogram','Kanin oksijen tasiyan proteini.','Oxygen-carrying protein in blood.'),
('HCT',  'Hematokrit','Hematocrit','%', 36.0,52.0, 36.0,46.0, 40.0,54.0,'Hemogram','Kandaki kirmizi hucre orani.','Proportion of red cells in blood.'),
('WBC',  'Lokosit (Akyuvar)','White Blood Cell','10^3/uL', 4.0,10.0, NULL,NULL,NULL,NULL,'Hemogram','Bagisiklik sisteminin savunma hucreleri.','Immune defense cells.'),
('RBC',  'Eritrosit (Alyuvar)','Red Blood Cell','10^6/uL', 4.2,5.9, 4.0,5.2, 4.5,5.9,'Hemogram','Kirmizi kan hucrelerinin sayisi.','Red blood cell count.'),
('PLT',  'Trombosit','Platelet','10^3/uL', 150.0,450.0, NULL,NULL,NULL,NULL,'Hemogram','Kan pihtilasmasinda gorevli hucreler.','Cells that help blood clot.'),
('MCV',  'Ortalama Eritrosit Hacmi','Mean Corpuscular Volume','fL', 80.0,100.0, NULL,NULL,NULL,NULL,'Hemogram','Kirmizi kan hucresinin ortalama buyuklugu.','Average size of a red cell.'),
('MCH',  'Ortalama Eritrosit Hb','Mean Corpuscular Hemoglobin','pg', 27.0,33.0, NULL,NULL,NULL,NULL,'Hemogram','Hucre basina dusen ortalama hemoglobin.','Average hemoglobin per red cell.'),
('MCHC', 'MCHC','MCHC','g/dL', 32.0,36.0, NULL,NULL,NULL,NULL,'Hemogram','Hucredeki hemoglobin yogunlugu.','Hemoglobin concentration in cells.'),
('RDW',  'RDW','RDW','%', 11.5,14.5, NULL,NULL,NULL,NULL,'Hemogram','Kirmizi hucre boyut dagilimi.','Variation in red cell size.'),
('NEU',  'Notrofil','Neutrophil','%', 40.0,70.0, NULL,NULL,NULL,NULL,'Hemogram','Bakteriyel savunmada onemli akyuvar turu.','White cells active against bacteria.'),
('LYM',  'Lenfosit','Lymphocyte','%', 20.0,40.0, NULL,NULL,NULL,NULL,'Hemogram','Bagisiklikta gorevli akyuvar turu.','White cells in immune response.'),
('MONO', 'Monosit','Monocyte','%', 2.0,8.0, NULL,NULL,NULL,NULL,'Hemogram','Doku temizliginde gorevli akyuvar.','White cells that clear debris.'),
('EOS',  'Eozinofil','Eosinophil','%', 1.0,6.0, NULL,NULL,NULL,NULL,'Hemogram','Alerji ve parazitle iliskili akyuvar.','White cells linked to allergy/parasites.'),
('BASO', 'Bazofil','Basophil','%', 0.0,1.0, NULL,NULL,NULL,NULL,'Hemogram','Alerjik tepkilerde rol oynar.','Involved in allergic reactions.'),
('GLU',  'Aclik Glukozu','Fasting Glucose','mg/dL', 70.0,100.0, NULL,NULL,NULL,NULL,'Biyokimya','Acken olculen kan sekeri.','Blood sugar when fasting.'),
('HBA1C','HbA1c','HbA1c','%', 4.0,5.6, NULL,NULL,NULL,NULL,'Biyokimya','Son 2-3 ayin ortalama kan sekeri.','Average blood sugar of last 2-3 months.'),
('CRE',  'Kreatinin','Creatinine','mg/dL', 0.6,1.3, 0.5,1.1, 0.7,1.3,'Biyokimya','Bobrek fonksiyonunu yansitir.','Reflects kidney function.'),
('UREA', 'Ure','Urea','mg/dL', 15.0,45.0, NULL,NULL,NULL,NULL,'Biyokimya','Bobrekle atilan atik urun.','Waste filtered by kidneys.'),
('BUN',  'BUN','BUN','mg/dL', 7.0,20.0, NULL,NULL,NULL,NULL,'Biyokimya','Kandaki ure azotu.','Blood urea nitrogen.'),
('UA',   'Urik Asit','Uric Acid','mg/dL', 2.4,7.0, 2.4,6.0, 3.4,7.0,'Biyokimya','Purin metabolizmasi atigi.','Waste from purine metabolism.'),
('TP',   'Total Protein','Total Protein','g/dL', 6.4,8.3, NULL,NULL,NULL,NULL,'Biyokimya','Kandaki toplam protein.','Total protein in blood.'),
('ALB',  'Albumin','Albumin','g/dL', 3.5,5.2, NULL,NULL,NULL,NULL,'Biyokimya','Karacigerde uretilen ana protein.','Main protein made by the liver.'),
('CA',   'Kalsiyum','Calcium','mg/dL', 8.6,10.3, NULL,NULL,NULL,NULL,'Biyokimya','Kemik ve sinir islevinde onemli mineral.','Mineral for bone and nerves.'),
('NA',   'Sodyum','Sodium','mmol/L', 136.0,145.0, NULL,NULL,NULL,NULL,'Elektrolit','Sivi dengesinde gorevli elektrolit.','Electrolyte for fluid balance.'),
('K',    'Potasyum','Potassium','mmol/L', 3.5,5.1, NULL,NULL,NULL,NULL,'Elektrolit','Kalp ve kas islevinde onemli.','Important for heart and muscle.'),
('CL',   'Klor','Chloride','mmol/L', 98.0,107.0, NULL,NULL,NULL,NULL,'Elektrolit','Asit-baz dengesinde gorevli.','Helps acid-base balance.'),
('MG',   'Magnezyum','Magnesium','mg/dL', 1.7,2.2, NULL,NULL,NULL,NULL,'Elektrolit','Enzim ve kas islevinde gorevli mineral.','Mineral for enzymes and muscle.'),
('PHOS', 'Fosfor','Phosphorus','mg/dL', 2.5,4.5, NULL,NULL,NULL,NULL,'Elektrolit','Kemik ve enerji metabolizmasinda.','For bone and energy metabolism.'),
('FE',   'Demir','Iron','ug/dL', 60.0,170.0, NULL,NULL,NULL,NULL,'Biyokimya','Hemoglobin yapiminda gerekli mineral.','Mineral needed to make hemoglobin.'),
('FERR', 'Ferritin','Ferritin','ng/mL', 15.0,300.0, 15.0,150.0, 30.0,400.0,'Biyokimya','Vucudun demir deposunu gosterir.','Shows body iron stores.'),
('B12',  'Vitamin B12','Vitamin B12','pg/mL', 200.0,900.0, NULL,NULL,NULL,NULL,'Vitamin','Kan yapimi ve sinir saglinda gerekli.','For blood formation and nerves.'),
('FOL',  'Folik Asit','Folate','ng/mL', 3.0,17.0, NULL,NULL,NULL,NULL,'Vitamin','Hucre bolunmesinde gerekli vitamin.','Vitamin for cell division.'),
('VITD', '25-OH D Vitamini','Vitamin D (25-OH)','ng/mL', 30.0,100.0, NULL,NULL,NULL,NULL,'Vitamin','Kemik saglinda onemli vitamin.','Vitamin important for bone health.'),
('CRP',  'CRP','C-Reactive Protein','mg/L', 0.0,5.0, NULL,NULL,NULL,NULL,'Inflamasyon','Vucuttaki iltihabi yansitan deger.','Marker of inflammation.'),
('ESR',  'Sedimentasyon','ESR','mm/saat', 0.0,20.0, 0.0,20.0, 0.0,15.0,'Inflamasyon','Iltihap hakkinda fikir veren olcum.','Gives an idea about inflammation.'),
('AST',  'AST (SGOT)','AST (SGOT)','U/L', 0.0,40.0, NULL,NULL,NULL,NULL,'Karaciger','Karaciger ve kas enzimi.','Liver and muscle enzyme.'),
('ALT',  'ALT (SGPT)','ALT (SGPT)','U/L', 0.0,41.0, NULL,NULL,NULL,NULL,'Karaciger','Karacigere ozgu enzim.','Enzyme specific to the liver.'),
('ALP',  'ALP','Alkaline Phosphatase','U/L', 40.0,130.0, NULL,NULL,NULL,NULL,'Karaciger','Karaciger ve kemik enzimi.','Liver and bone enzyme.'),
('GGT',  'GGT','GGT','U/L', 5.0,55.0, 6.0,42.0, 8.0,61.0,'Karaciger','Safra yollari ile iliskili enzim.','Enzyme linked to bile ducts.'),
('TBIL', 'Total Bilirubin','Total Bilirubin','mg/dL', 0.3,1.2, NULL,NULL,NULL,NULL,'Karaciger','Alyuvar yikiminin atik urunu.','Waste from red cell breakdown.'),
('DBIL', 'Direkt Bilirubin','Direct Bilirubin','mg/dL', 0.0,0.3, NULL,NULL,NULL,NULL,'Karaciger','Karacigerce islenmis bilirubin.','Bilirubin processed by the liver.'),
('CHOL', 'Total Kolesterol','Total Cholesterol','mg/dL', 0.0,200.0, NULL,NULL,NULL,NULL,'Lipid','Toplam kan kolesterolu.','Total blood cholesterol.'),
('LDL',  'LDL Kolesterol','LDL Cholesterol','mg/dL', 0.0,130.0, NULL,NULL,NULL,NULL,'Lipid','"Kotu" kolesterol olarak bilinir.','Known as "bad" cholesterol.'),
('HDL',  'HDL Kolesterol','HDL Cholesterol','mg/dL', 40.0,200.0, 50.0,200.0, 40.0,200.0,'Lipid','"Iyi" kolesterol olarak bilinir.','Known as "good" cholesterol.'),
('TG',   'Trigliserit','Triglycerides','mg/dL', 0.0,150.0, NULL,NULL,NULL,NULL,'Lipid','Kandaki yag turlerinden biri.','A type of fat in the blood.'),
('TSH',  'TSH','TSH','uIU/mL', 0.4,4.0, NULL,NULL,NULL,NULL,'Hormon','Tiroid bezini uyaran hormon.','Hormone that stimulates the thyroid.'),
('FT4',  'Serbest T4','Free T4','ng/dL', 0.8,1.8, NULL,NULL,NULL,NULL,'Hormon','Serbest tiroid hormonu (T4).','Free thyroid hormone (T4).'),
('FT3',  'Serbest T3','Free T3','pg/mL', 2.3,4.2, NULL,NULL,NULL,NULL,'Hormon','Serbest tiroid hormonu (T3).','Free thyroid hormone (T3).')
ON DUPLICATE KEY UPDATE
  name_tr=VALUES(name_tr), name_en=VALUES(name_en), unit=VALUES(unit),
  ref_low=VALUES(ref_low), ref_high=VALUES(ref_high),
  ref_low_f=VALUES(ref_low_f), ref_high_f=VALUES(ref_high_f),
  ref_low_m=VALUES(ref_low_m), ref_high_m=VALUES(ref_high_m),
  category=VALUES(category), description_tr=VALUES(description_tr), description_en=VALUES(description_en);

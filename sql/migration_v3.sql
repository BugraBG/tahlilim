-- Migration v3 - test sozlugundeki Turkce isim/aciklama/kategorileri
-- duzgun Turkce karakterlerle gunceller. Tekrar calistirilabilir.

SET NAMES utf8mb4;
USE `tahlil_aciklayici`;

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
('FT3',  'Serbest T3','Free T3','pg/mL', 2.3,4.2, NULL,NULL,NULL,NULL,'Hormon','Serbest tiroid hormonu (T3).','Free thyroid hormone (T3).')
ON DUPLICATE KEY UPDATE
  name_tr=VALUES(name_tr), description_tr=VALUES(description_tr), category=VALUES(category);

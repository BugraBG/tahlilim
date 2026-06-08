<?php
// Tahlil sonuçlarını sade dille açıklayan ve doktora sorulacak sorular üreten istemci.
// "AI olmasa bile sistem çalışmalı": API anahtarı yoksa zengin şablon (demo) devreye girer.
// Anahtar varsa OpenAI uyumlu chat endpoint çağrılır, hata olursa yine demoya düşer.

class AiClient
{
    const SECTION_SEPARATOR = '===SORULAR===';

    // her test icin dusuk/yuksek durumunda ne anlama gelebilecegini anlatan kisa metinler (tr+en)
    const TEST_INFO = [
        'HGB' => [
            'LOW'  => ['tr' => 'Hemoglobin düşüklüğü çoğunlukla kansızlık (anemi) ile ilişkilendirilir; demir, B12 ya da folik asit eksikliği, kanama veya kronik hastalıklar etkili olabilir. Yorgunluk, halsizlik ya da solukluk eşlik ediyorsa doktorunuza belirtin.',
                       'en' => 'Low hemoglobin is often linked to anemia; iron, B12 or folate deficiency, blood loss or chronic conditions can play a role. Mention it to your doctor if you also feel tired, weak or look pale.'],
            'HIGH' => ['tr' => 'Hemoglobin yüksekliği sıvı kaybı (dehidrasyon), sigara ya da yüksek rakımda yaşamak gibi nedenlerle, daha nadiren kan hücresi üretimindeki artışla görülebilir.',
                       'en' => 'High hemoglobin can result from dehydration, smoking or living at high altitude, and less commonly from increased red cell production.'],
        ],
        'HCT' => [
            'LOW'  => ['tr' => 'Hematokrit düşüklüğü genellikle hemoglobinle birlikte değerlendirilir ve kansızlık göstergesi olabilir.',
                       'en' => 'A low hematocrit is usually assessed together with hemoglobin and may indicate anemia.'],
            'HIGH' => ['tr' => 'Hematokrit yüksekliği en sık sıvı kaybına bağlıdır; gün içinde yeterli su içmek bu değeri etkileyebilir.',
                       'en' => 'A high hematocrit is most often due to dehydration; drinking enough water during the day can affect this value.'],
        ],
        'WBC' => [
            'LOW'  => ['tr' => 'Lökosit düşüklüğü bazı viral enfeksiyonlar, bazı ilaçlar veya bağışıklıkla ilgili durumlarda görülebilir.',
                       'en' => 'A low white-cell count can occur with some viral infections, certain medications or immune-related conditions.'],
            'HIGH' => ['tr' => 'Lökosit yüksekliği çoğunlukla vücudun bir enfeksiyon ya da iltihaba yanıtıdır; stres ve yakın zamandaki bir hastalık da etkili olabilir.',
                       'en' => 'A high white-cell count is usually the body response to infection or inflammation; stress or a recent illness can also raise it.'],
        ],
        'PLT' => [
            'LOW'  => ['tr' => 'Trombosit düşüklüğü pıhtılaşmayı etkileyebilir; bazı ilaçlar, enfeksiyonlar veya kan hastalıklarıyla ilişkili olabilir. Kolay morarma ya da kanama olursa önemsenmelidir.',
                       'en' => 'A low platelet count can affect clotting and may be linked to certain medications, infections or blood disorders. Easy bruising or bleeding is worth noting.'],
            'HIGH' => ['tr' => 'Trombosit yüksekliği enfeksiyon, iltihap ya da demir eksikliği gibi durumlara eşlik edebilir.',
                       'en' => 'A high platelet count can accompany infection, inflammation or iron deficiency.'],
        ],
        'GLU' => [
            'LOW'  => ['tr' => 'Açlık glukozu düşüklüğü uzun açlık, bazı ilaçlar veya nadiren hormonal nedenlerle olabilir. Titreme, terleme ya da baş dönmesi gibi belirtiler eşlik edebilir.',
                       'en' => 'Low fasting glucose can result from prolonged fasting, certain medications or, rarely, hormonal causes. Symptoms like shakiness, sweating or dizziness may accompany it.'],
            'HIGH' => ['tr' => 'Açlık glukozu yüksekliği kan şekeri düzenlenmesiyle ilgilidir ve prediyabet veya diyabet açısından önemlidir. Tek bir ölçüm tanı koydurmaz; HbA1c ve tekrar ölçüm önerilir.',
                       'en' => 'High fasting glucose relates to blood-sugar regulation and matters for prediabetes or diabetes. A single reading is not diagnostic; an HbA1c and a repeat test are advised.'],
        ],
        'HBA1C' => [
            'LOW'  => ['tr' => 'HbA1c düşüklüğü daha az görülür; bazı kansızlık türleri ya da yakın zamanda kan değişimi gibi durumlarla ilişkili olabilir.',
                       'en' => 'A low HbA1c is less common and may relate to some types of anemia or recent blood turnover.'],
            'HIGH' => ['tr' => 'HbA1c son 2-3 ayın ortalama kan şekerini yansıtır; yüksekliği prediyabet veya diyabet açısından değerlendirilmelidir.',
                       'en' => 'HbA1c reflects average blood sugar over the past 2-3 months; a high value should be evaluated for prediabetes or diabetes.'],
        ],
        'CRE' => [
            'LOW'  => ['tr' => 'Kreatinin düşüklüğü genellikle düşük kas kütlesiyle ilişkilidir ve çoğu zaman önemli değildir.',
                       'en' => 'Low creatinine is usually related to lower muscle mass and is often not significant.'],
            'HIGH' => ['tr' => 'Kreatinin yüksekliği böbreklerin süzme işleviyle ilgilidir; sıvı kaybı, yoğun protein ya da kreatin alımı ve kas kütlesi de değeri etkileyebilir.',
                       'en' => 'High creatinine relates to the kidney filtering function; dehydration, high protein or creatine intake and muscle mass can also affect it.'],
        ],
        'UREA' => [
            'LOW'  => ['tr' => 'Üre düşüklüğü düşük proteinli beslenme veya karaciğerle ilişkili olabilir; genelde önemsizdir.',
                       'en' => 'Low urea may relate to a low-protein diet or the liver and is usually not concerning.'],
            'HIGH' => ['tr' => 'Üre yüksekliği sıvı kaybı, yüksek proteinli beslenme ya da böbrek işleviyle ilgili olabilir.',
                       'en' => 'High urea can relate to dehydration, a high-protein diet or kidney function.'],
        ],
        'UA' => [
            'HIGH' => ['tr' => 'Ürik asit yüksekliği gut (damla hastalığı) ve eklem şikâyetleriyle ilişkili olabilir; kırmızı et, deniz ürünleri ve alkol değeri yükseltebilir.',
                       'en' => 'High uric acid can be linked to gout and joint complaints; red meat, seafood and alcohol can raise it.'],
        ],
        'AST' => [
            'HIGH' => ['tr' => 'AST yüksekliği karaciğer ya da kas kaynaklı olabilir; yoğun egzersiz bile değeri geçici olarak yükseltebilir.',
                       'en' => 'High AST can come from the liver or muscle; even intense exercise can raise it temporarily.'],
        ],
        'ALT' => [
            'HIGH' => ['tr' => 'ALT karaciğere daha özgüdür; yüksekliği karaciğer yağlanması, bazı ilaçlar, alkol ya da viral nedenlerle olabilir.',
                       'en' => 'ALT is more specific to the liver; a high value can result from fatty liver, some medications, alcohol or viral causes.'],
        ],
        'GGT' => [
            'HIGH' => ['tr' => 'GGT yüksekliği safra yolları ve karaciğerle ilişkilidir; alkol ve bazı ilaçlar değeri artırabilir.',
                       'en' => 'High GGT relates to the bile ducts and liver; alcohol and some medications can raise it.'],
        ],
        'CHOL' => [
            'HIGH' => ['tr' => 'Total kolesterol yüksekliği kalp-damar riski açısından tek başına değil; LDL, HDL ve trigliseritle birlikte değerlendirilmelidir.',
                       'en' => 'High total cholesterol should be assessed together with LDL, HDL and triglycerides for cardiovascular risk, not on its own.'],
        ],
        'LDL' => [
            'HIGH' => ['tr' => 'LDL "kötü" kolesterol olarak bilinir; yüksekliği uzun vadede damar sağlığını etkileyebilir. Beslenme ve düzenli hareket önemli rol oynar.',
                       'en' => 'LDL is known as the "bad" cholesterol; a high value can affect vascular health over time. Diet and regular activity play an important role.'],
        ],
        'HDL' => [
            'LOW'  => ['tr' => 'HDL "iyi" kolesteroldür; düşüklüğü koruyucu etkinin azaldığını gösterebilir. Düzenli egzersiz HDL değerini artırabilir.',
                       'en' => 'HDL is the "good" cholesterol; a low value may mean reduced protective effect. Regular exercise can raise HDL.'],
        ],
        'TG' => [
            'HIGH' => ['tr' => 'Trigliserit yüksekliği şeker ve alkol tüketimi, kilo ve beslenme alışkanlıklarıyla yakından ilişkilidir.',
                       'en' => 'High triglycerides are closely linked to sugar and alcohol intake, weight and dietary habits.'],
        ],
        'TSH' => [
            'LOW'  => ['tr' => 'TSH düşüklüğü tiroidin fazla çalışabileceğini (hipertiroidi) düşündürebilir; serbest tiroid hormonlarıyla birlikte değerlendirilir.',
                       'en' => 'A low TSH may suggest an overactive thyroid (hyperthyroidism) and is assessed together with free thyroid hormones.'],
            'HIGH' => ['tr' => 'TSH yüksekliği tiroidin yavaş çalışabileceğini (hipotiroidi) düşündürebilir; serbest T4 ile birlikte değerlendirilir.',
                       'en' => 'A high TSH may suggest an underactive thyroid (hypothyroidism) and is assessed together with free T4.'],
        ],
        'FERR' => [
            'LOW'  => ['tr' => 'Ferritin düşüklüğü vücut demir depolarının azaldığını gösterir ve demir eksikliğinin erken bir işareti olabilir.',
                       'en' => 'Low ferritin shows reduced body iron stores and can be an early sign of iron deficiency.'],
            'HIGH' => ['tr' => 'Ferritin yüksekliği demir fazlalığının yanı sıra iltihap durumlarında da görülebilir.',
                       'en' => 'High ferritin can occur with iron overload but also during inflammation.'],
        ],
        'B12' => [
            'LOW'  => ['tr' => 'B12 düşüklüğü beslenme, emilim sorunları ya da bazı ilaçlarla ilişkili olabilir; halsizlik ve uyuşma gibi belirtiler eşlik edebilir.',
                       'en' => 'Low B12 can relate to diet, absorption problems or some medications; symptoms like fatigue and numbness may accompany it.'],
        ],
        'VITD' => [
            'LOW'  => ['tr' => 'D vitamini düşüklüğü güneş ışığına az maruz kalmayla yaygındır ve kemik sağlığı açısından önemlidir.',
                       'en' => 'Low vitamin D is common with limited sun exposure and is important for bone health.'],
        ],
        'CRP' => [
            'HIGH' => ['tr' => 'CRP yüksekliği vücutta bir iltihap ya da enfeksiyon sürecine işaret edebilir; tek başına nedenini göstermez.',
                       'en' => 'A high CRP can indicate an inflammatory or infectious process in the body but does not show the cause by itself.'],
        ],
    ];

    // degere atifta bulunan teste ozel doktor sorulari. %s -> "deger birim".
    const TEST_QUESTIONS = [
        'GLU'   => ['HIGH' => ['tr' => ['Açlık glukozum %s çıktı; HbA1c ve tekrar ölçüm yaptırmalı mıyım?', 'Kan şekeri için beslenme ve egzersizde neyi değiştirmemi önerirsiniz?'],
                               'en' => ['My fasting glucose was %s; should I get an HbA1c and a repeat test?', 'What diet or exercise changes do you suggest for my blood sugar?']]],
        'HBA1C' => ['HIGH' => ['tr' => ['HbA1c değerim %s; prediyabet ya da diyabet açısından ne yapmalıyız?'],
                               'en' => ['My HbA1c is %s; what should we do regarding prediabetes or diabetes?']]],
        'HGB'   => ['LOW'  => ['tr' => ['Hemoglobinim %s; demir, B12 ve folik asit taraması gerekir mi?'],
                               'en' => ['My hemoglobin is %s; do I need iron, B12 and folate screening?']]],
        'FERR'  => ['LOW'  => ['tr' => ['Ferritinim %s; demir takviyesi gerekir mi, nasıl yükseltebilirim?'],
                               'en' => ['My ferritin is %s; do I need iron supplements and how can I raise it?']]],
        'LDL'   => ['HIGH' => ['tr' => ['LDL değerim %s; kalp-damar riskimi nasıl değerlendirelim?', 'LDL için hedef değerim ne olmalı ve nasıl ulaşırım?'],
                               'en' => ['My LDL is %s; how should we assess my cardiovascular risk?', 'What should my LDL target be and how do I reach it?']]],
        'HDL'   => ['LOW'  => ['tr' => ['HDL değerim %s; yaşam tarzıyla nasıl yükseltebilirim?'],
                               'en' => ['My HDL is %s; how can I raise it through lifestyle?']]],
        'TG'    => ['HIGH' => ['tr' => ['Trigliseritim %s; beslenmede neye dikkat etmeliyim?'],
                               'en' => ['My triglycerides are %s; what should I watch in my diet?']]],
        'TSH'   => ['HIGH' => ['tr' => ['TSH değerim %s; tiroid için serbest T4 de bakılmalı mı?'],
                               'en' => ['My TSH is %s; should free T4 also be checked for my thyroid?']],
                    'LOW'  => ['tr' => ['TSH değerim %s; tiroidin fazla çalışması açısından ek tetkik gerekir mi?'],
                               'en' => ['My TSH is %s; do I need further tests for an overactive thyroid?']]],
        'CRE'   => ['HIGH' => ['tr' => ['Kreatininim %s; böbrek fonksiyonu için GFR ve üre bakılmalı mı?'],
                               'en' => ['My creatinine is %s; should GFR and urea be checked for kidney function?']]],
        'ALT'   => ['HIGH' => ['tr' => ['ALT değerim %s; karaciğer için ultrason ya da ek tetkik düşünülmeli mi?'],
                               'en' => ['My ALT is %s; should an ultrasound or further liver tests be considered?']]],
        'UA'    => ['HIGH' => ['tr' => ['Ürik asitim %s; gut açısından beslenme önerileriniz neler?'],
                               'en' => ['My uric acid is %s; what dietary advice do you have regarding gout?']]],
        'VITD'  => ['LOW'  => ['tr' => ['D vitaminim %s; takviye dozu ve süresi ne olmalı?'],
                               'en' => ['My vitamin D is %s; what dose and duration of supplement should I take?']]],
        'B12'   => ['LOW'  => ['tr' => ['B12 değerim %s; takviye mi yoksa ek tetkik mi gerekiyor?'],
                               'en' => ['My B12 is %s; do I need a supplement or further tests?']]],
        'CRP'   => ['HIGH' => ['tr' => ['CRP değerim %s; iltihabın kaynağını bulmak için ne yapmalıyız?'],
                               'en' => ['My CRP is %s; what should we do to find the source of inflammation?']]],
        'WBC'   => ['HIGH' => ['tr' => ['Lökositim %s; aktif bir enfeksiyon açısından ek değerlendirme gerekir mi?'],
                               'en' => ['My white-cell count is %s; do I need further evaluation for an active infection?']]],
    ];

    // metni dolu tutmak icin genel (degere bagli olmayan) sorular
    const GENERIC_QUESTIONS = [
        'tr' => [
            'Bu sonuçlar için ne kadar süre sonra tekrar tahlil yaptırmalıyım?',
            'Kullandığım ilaç veya takviyeler bu sonuçları etkilemiş olabilir mi?',
            'Yaşam tarzı değişikliğiyle bu değerlerin iyileşmesi mümkün mü?',
            'Hangi belirtilerde daha erken başvurmalıyım?',
            'Aile geçmişim bu sonuçlar açısından bir risk taşıyor mu?',
            'Bir sonraki kontrolde hangi ek tetkikleri önerirsiniz?',
        ],
        'en' => [
            'How long should I wait before repeating these tests?',
            'Could any of my medications or supplements affect these results?',
            'Can lifestyle changes improve these values?',
            'Which symptoms should make me seek care sooner?',
            'Does my family history pose any risk for these results?',
            'Which additional tests would you suggest at my next visit?',
        ],
    ];

    // teste ozel beslenme onerileri. her sapan deger icin "faydali" ve "sinirla"
    // besin gruplari (tr+en). genel/egitsel bilgi; kisiye ozel diyet degil.
    const TEST_DIET = [
        'HGB' => ['LOW' => [
            'tr' => ['good' => ['kırmızı et','mercimek','ıspanak','pekmez','kuru kayısı','yumurta','turunçgil (C vitamini)'], 'limit' => ['çay/kahve (yemekle birlikte)']],
            'en' => ['good' => ['red meat','lentils','spinach','molasses','dried apricot','eggs','citrus (vitamin C)'], 'limit' => ['tea/coffee (with meals)']],
        ]],
        'HCT' => ['LOW' => [
            'tr' => ['good' => ['kırmızı et','mercimek','ıspanak','pekmez','yumurta'], 'limit' => ['çay/kahve (yemekle birlikte)']],
            'en' => ['good' => ['red meat','lentils','spinach','molasses','eggs'], 'limit' => ['tea/coffee (with meals)']],
        ]],
        'FE' => ['LOW' => [
            'tr' => ['good' => ['kırmızı et','karaciğer','mercimek','nohut','ıspanak','pekmez','turunçgil (C vitamini)'], 'limit' => ['çay/kahve (yemekle birlikte)']],
            'en' => ['good' => ['red meat','liver','lentils','chickpeas','spinach','molasses','citrus (vitamin C)'], 'limit' => ['tea/coffee (with meals)']],
        ]],
        'FERR' => ['LOW' => [
            'tr' => ['good' => ['kırmızı et','karaciğer','baklagil','koyu yeşillik','kuru kayısı'], 'limit' => ['çay/kahve (yemekle birlikte)']],
            'en' => ['good' => ['red meat','liver','legumes','leafy greens','dried apricot'], 'limit' => ['tea/coffee (with meals)']],
        ]],
        'B12' => ['LOW' => [
            'tr' => ['good' => ['kırmızı et','balık','yumurta','süt ürünleri','tavuk'], 'limit' => []],
            'en' => ['good' => ['red meat','fish','eggs','dairy','poultry'], 'limit' => []],
        ]],
        'FOL' => ['LOW' => [
            'tr' => ['good' => ['koyu yeşillik','mercimek','nohut','brokoli','turunçgil','avokado'], 'limit' => []],
            'en' => ['good' => ['leafy greens','lentils','chickpeas','broccoli','citrus','avocado'], 'limit' => []],
        ]],
        'VITD' => ['LOW' => [
            'tr' => ['good' => ['yağlı balık (somon)','yumurta sarısı','güneş ışığı','D vitamini katkılı süt'], 'limit' => []],
            'en' => ['good' => ['fatty fish (salmon)','egg yolk','sunlight','fortified milk'], 'limit' => []],
        ]],
        'CA' => ['LOW' => [
            'tr' => ['good' => ['süt','yoğurt','peynir','susam','koyu yeşillik','badem'], 'limit' => []],
            'en' => ['good' => ['milk','yogurt','cheese','sesame','leafy greens','almonds'], 'limit' => []],
        ]],
        'ALB' => ['LOW' => [
            'tr' => ['good' => ['yumurta','et/tavuk/balık','süt ürünleri','baklagil'], 'limit' => []],
            'en' => ['good' => ['eggs','meat/poultry/fish','dairy','legumes'], 'limit' => []],
        ]],
        'TP' => ['LOW' => [
            'tr' => ['good' => ['yumurta','et/tavuk/balık','süt ürünleri','baklagil'], 'limit' => []],
            'en' => ['good' => ['eggs','meat/poultry/fish','dairy','legumes'], 'limit' => []],
        ]],
        'GLU' => ['HIGH' => [
            'tr' => ['good' => ['tam tahıl','sebze','baklagil','yulaf','az şekerli meyve'], 'limit' => ['şekerli içecek','beyaz ekmek','tatlı','işlenmiş karbonhidrat']],
            'en' => ['good' => ['whole grains','vegetables','legumes','oats','low-sugar fruit'], 'limit' => ['sugary drinks','white bread','sweets','refined carbs']],
        ]],
        'HBA1C' => ['HIGH' => [
            'tr' => ['good' => ['tam tahıl','sebze','baklagil','lifli gıda'], 'limit' => ['şekerli içecek','tatlı','beyaz un','işlenmiş karbonhidrat']],
            'en' => ['good' => ['whole grains','vegetables','legumes','fiber'], 'limit' => ['sugary drinks','sweets','white flour','refined carbs']],
        ]],
        'UA' => ['HIGH' => [
            'tr' => ['good' => ['bol su','kiraz','az yağlı süt ürünleri','sebze'], 'limit' => ['kırmızı et','sakatat','deniz ürünleri','alkol (bira)','şekerli içecek']],
            'en' => ['good' => ['plenty of water','cherries','low-fat dairy','vegetables'], 'limit' => ['red meat','organ meat','seafood','alcohol (beer)','sugary drinks']],
        ]],
        'CHOL' => ['HIGH' => [
            'tr' => ['good' => ['yulaf','zeytinyağı','ceviz/badem','balık','baklagil','sebze-meyve'], 'limit' => ['kızartma','işlenmiş et','trans yağ','hamur işi']],
            'en' => ['good' => ['oats','olive oil','walnuts/almonds','fish','legumes','fruits & veg'], 'limit' => ['fried food','processed meat','trans fat','pastries']],
        ]],
        'LDL' => ['HIGH' => [
            'tr' => ['good' => ['yulaf','zeytinyağı','ceviz/badem','balık','baklagil','lifli gıda'], 'limit' => ['kızartma','işlenmiş et','trans yağ','tam yağlı süt ürünü']],
            'en' => ['good' => ['oats','olive oil','walnuts/almonds','fish','legumes','fiber'], 'limit' => ['fried food','processed meat','trans fat','full-fat dairy']],
        ]],
        'HDL' => ['LOW' => [
            'tr' => ['good' => ['zeytinyağı','yağlı balık','ceviz','avokado','düzenli egzersiz'], 'limit' => ['trans yağ','rafine şeker','işlenmiş gıda']],
            'en' => ['good' => ['olive oil','fatty fish','walnuts','avocado','regular exercise'], 'limit' => ['trans fat','refined sugar','processed food']],
        ]],
        'TG' => ['HIGH' => [
            'tr' => ['good' => ['omega-3 balık','sebze','tam tahıl','su'], 'limit' => ['şeker','alkol','beyaz un','tatlı']],
            'en' => ['good' => ['omega-3 fish','vegetables','whole grains','water'], 'limit' => ['sugar','alcohol','white flour','sweets']],
        ]],
        'CRE' => ['HIGH' => [
            'tr' => ['good' => ['yeterli su'], 'limit' => ['aşırı protein','aşırı tuz','protein/kreatin takviyesi']],
            'en' => ['good' => ['adequate water'], 'limit' => ['excess protein','excess salt','protein/creatine supplements']],
        ]],
        'UREA' => ['HIGH' => [
            'tr' => ['good' => ['yeterli su','sebze'], 'limit' => ['aşırı protein','aşırı tuz']],
            'en' => ['good' => ['adequate water','vegetables'], 'limit' => ['excess protein','excess salt']],
        ]],
        'ALT' => ['HIGH' => [
            'tr' => ['good' => ['sebze','bol su','lifli gıda'], 'limit' => ['alkol','kızartma','şekerli gıda','işlenmiş gıda']],
            'en' => ['good' => ['vegetables','water','fiber'], 'limit' => ['alcohol','fried food','sugary food','processed food']],
        ]],
        'AST' => ['HIGH' => [
            'tr' => ['good' => ['sebze','bol su','lifli gıda'], 'limit' => ['alkol','kızartma','işlenmiş gıda']],
            'en' => ['good' => ['vegetables','water','fiber'], 'limit' => ['alcohol','fried food','processed food']],
        ]],
        'GGT' => ['HIGH' => [
            'tr' => ['good' => ['sebze','bol su'], 'limit' => ['alkol','kızartma','işlenmiş gıda']],
            'en' => ['good' => ['vegetables','water'], 'limit' => ['alcohol','fried food','processed food']],
        ]],
        'CRP' => ['HIGH' => [
            'tr' => ['good' => ['omega-3 balık','zeytinyağı','sebze-meyve','kuruyemiş','zerdeçal'], 'limit' => ['işlenmiş gıda','şeker','kızartma','işlenmiş et']],
            'en' => ['good' => ['omega-3 fish','olive oil','fruits & veg','nuts','turmeric'], 'limit' => ['processed food','sugar','fried food','processed meat']],
        ]],
        'ESR' => ['HIGH' => [
            'tr' => ['good' => ['omega-3 balık','zeytinyağı','sebze-meyve','zerdeçal'], 'limit' => ['işlenmiş gıda','şeker','kızartma']],
            'en' => ['good' => ['omega-3 fish','olive oil','fruits & veg','turmeric'], 'limit' => ['processed food','sugar','fried food']],
        ]],
        'NA' => ['HIGH' => [
            'tr' => ['good' => ['su','taze sebze'], 'limit' => ['tuz','işlenmiş gıda','salça/turşu','hazır çorba']],
            'en' => ['good' => ['water','fresh vegetables'], 'limit' => ['salt','processed food','pickles','instant soup']],
        ]],
    ];

    private $base_url;
    private $api_key;
    private $model;
    private $timeout;

    public function __construct($base_url, $api_key, $model, $timeout)
    {
        $this->base_url = $base_url;
        $this->api_key = $api_key;
        $this->model = $model;
        $this->timeout = $timeout;
    }

    public function isAvailable()
    {
        if ($this->api_key == '' || $this->base_url == '') {
            return false;
        }
        if (defined('AI_ENABLED') && !AI_ENABLED) {
            return false;
        }
        return true;
    }

    // disaridan cagrilan giris noktasi. anahtar varsa ai, yoksa/hata olursa demo.
    public function explainReport($items, $lang = 'tr')
    {
        if ($lang !== 'en') {
            $lang = 'tr';
        }
        if (!$this->isAvailable()) {
            $res = $this->demoExplain($items, $lang);
        } else {
            try {
                $res = $this->aiExplain($items, $lang);
            } catch (Throwable $e) {
                $res = $this->demoExplain($items, $lang);
                $res['error'] = $e->getMessage();
            }
        }
        // beslenme onerileri teste ozel bilgi tabanindan (ai/demo farketmez)
        $res['diet'] = self::buildDiet($items, $lang);
        return $res;
    }

    // sapan her test icin beslenme onerisi (faydali/sinirla besinler) topla.
    // donus: [ ['name'=>.., 'status'=>'LOW'/'HIGH', 'good'=>[..], 'limit'=>[..]], .. ]
    private static function buildDiet($items, $lang)
    {
        $out = array();
        foreach ($items as $it) {
            $code   = (string)(isset($it['test_code']) ? $it['test_code'] : '');
            $status = (string)(isset($it['status']) ? $it['status'] : '');
            if ($status !== 'LOW' && $status !== 'HIGH') {
                continue;
            }
            $d = isset(self::TEST_DIET[$code][$status][$lang]) ? self::TEST_DIET[$code][$status][$lang] : null;
            if (!$d) {
                continue;
            }
            $out[] = array(
                'name'   => self::pickName($it, $lang),
                'status' => $status,
                'good'   => isset($d['good'])  ? $d['good']  : array(),
                'limit'  => isset($d['limit']) ? $d['limit'] : array(),
            );
        }
        return $out;
    }

    // gercek ai cagrisi (openai uyumlu chat endpoint)
    private function aiExplain($items, $lang)
    {
        $payload = [
            'model'    => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => self::systemPrompt($lang)],
                ['role' => 'user',   'content' => self::userPrompt($items, $lang)],
            ],
            'temperature' => 0.5,
        ];

        $ch = curl_init($this->base_url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->api_key,
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $body      = curl_exec($ch);
        $http_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_err  = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('AI çağrısı başarısız (cURL): ' . $curl_err);
        }
        if ($http_code < 200 || $http_code >= 300) {
            throw new RuntimeException('AI HTTP ' . $http_code . ': ' . substr((string)$body, 0, 300));
        }

        $data = json_decode((string)$body, true);
        if (!is_array($data) || !isset($data['choices'][0]['message']['content'])) {
            throw new RuntimeException('AI yanıtı çözümlenemedi.');
        }

        $content     = (string)$data['choices'][0]['message']['content'];
        $tokens_used = isset($data['usage']['total_tokens']) ? (int)$data['usage']['total_tokens'] : null;
        [$summary, $questions] = self::splitResponse($content);

        return [
            'source'      => 'AI',
            'summary'     => $summary,
            'questions'   => $questions,
            'model'       => $this->model,
            'tokens_used' => $tokens_used,
            'error'       => null,
        ];
    }

    // anahtar yokken devreye giren sablon mod. teste ozel, epey dolu bir metin uretiyor.
    private function demoExplain($items, $lang)
    {
        $isEn = $lang === 'en';

        $intro = $isEn
            ? 'Below is a plain-language summary of your results. It is for information only and does not replace a diagnosis; consult your doctor for a definitive evaluation.'
            : 'Aşağıda sonuçlarınızın sade bir özeti yer alıyor. Bu metin yalnızca bilgilendirme amaçlıdır ve tanı yerine geçmez; kesin değerlendirme için doktorunuza başvurun.';

        $abnormal = [];
        $normal   = [];

        foreach ($items as $it) {
            $code   = (string)($it['test_code'] ?? '');
            $name   = self::pickName($it, $lang);
            $value  = self::formatNumber($it['value'] ?? 0);
            $unit   = (string)($it['unit'] ?? '');
            $low    = $it['ref_low_snapshot']  ?? $it['ref_low']  ?? null;
            $high   = $it['ref_high_snapshot'] ?? $it['ref_high'] ?? null;
            $range  = self::formatRange($low, $high, $unit);
            $status = (string)($it['status'] ?? 'NORMAL');

            if ($status === 'LOW' || $status === 'HIGH') {
                $label  = self::statusLabel($status, $lang);
                $expl   = self::explainFor($code, $status, $it, $lang);
                $refTxt = $isEn ? 'reference' : 'referans';
                $abnormal[] = sprintf("%s: %s %s (%s, %s %s)\n  %s",
                    $name, $value, $unit, $label, $refTxt, $range, $expl);
            } else {
                $normal[] = sprintf('%s (%s %s)', $name, $value, $unit);
            }
        }

        $parts = [$intro];

        if ($abnormal) {
            $head = $isEn ? 'Values outside the reference range:' : 'Referans aralığı dışındaki değerler:';
            $parts[] = $head . "\n\n- " . implode("\n\n- ", $abnormal);
        }
        if ($normal) {
            $head = $isEn ? 'Within the normal range: ' : 'Normal aralıkta olanlar: ';
            $parts[] = $head . implode(', ', $normal) . '.';
        }
        if (!$abnormal && $normal) {
            $parts[] = $isEn
                ? 'All your values appear within their reference ranges. Keep up regular check-ups and healthy habits, and discuss any symptoms with your doctor.'
                : 'Tüm değerleriniz referans aralığında görünüyor. Düzenli kontrolleri ve sağlıklı alışkanlıkları sürdürün; belirtileriniz olursa doktorunuzla görüşün.';
        }

        return [
            'source'      => 'DEMO',
            'summary'     => implode("\n\n", $parts),
            'questions'   => self::buildDemoQuestions($items, $lang),
            'model'       => null,
            'tokens_used' => null,
            'error'       => null,
        ];
    }

    // bir test icin aciklama: once bilgi tabani, yoksa tanimdan yedek metin uret
    private static function explainFor($code, $status, $it, $lang)
    {
        $info = self::TEST_INFO[$code][$status][$lang] ?? null;
        if ($info !== null) {
            return $info;
        }
        // yedek: testin tanimi + asagi/yukari yonu
        $desc = $lang === 'en'
            ? (string)($it['description_en'] ?? $it['description_tr'] ?? '')
            : (string)($it['description_tr'] ?? '');
        $desc = trim($desc);
        if ($lang === 'en') {
            $dir  = $status === 'LOW' ? 'below' : 'above';
            $tail = "This value is $dir the reference range; that can have various causes and a single result is not diagnostic.";
            return ($desc !== '' ? $desc . ' ' : '') . $tail;
        }
        $dir  = $status === 'LOW' ? 'altında' : 'üzerinde';
        $tail = "Bu değer referans aralığının $dir; bu durum çeşitli nedenlerle olabilir ve tek bir sonuç tanı koydurmaz.";
        return ($desc !== '' ? $desc . ' ' : '') . $tail;
    }

    // doktora sorular. her sapan deger icin teste ozel ya da degeri iceren genel soru,
    // sonra 4-6 taneye tamamlayip karistiriyorum.
    private static function buildDemoQuestions($items, $lang)
    {
        $isEn = $lang === 'en';
        $pool = [];

        foreach ($items as $it) {
            $code   = (string)($it['test_code'] ?? '');
            $status = (string)($it['status']    ?? '');
            if ($status !== 'LOW' && $status !== 'HIGH') {
                continue;
            }
            $name  = self::pickName($it, $lang);
            $value = trim(self::formatNumber($it['value'] ?? 0) . ' ' . (string)($it['unit'] ?? ''));

            $specific = self::TEST_QUESTIONS[$code][$status][$lang] ?? null;
            if (is_array($specific) && $specific) {
                $pool[] = sprintf($specific[random_int(0, count($specific) - 1)], $value);
            } else {
                if ($isEn) {
                    $pool[] = $status === 'HIGH'
                        ? sprintf('My %s is above the reference range (%s); what could be causing it and what are the next steps?', $name, $value)
                        : sprintf('My %s is below the reference range (%s); what might cause this and what should I do?', $name, $value);
                } else {
                    $pool[] = $status === 'HIGH'
                        ? sprintf('%s değerim referans aralığının üzerinde (%s); olası nedenleri ve sonraki adımlar neler olabilir?', $name, $value)
                        : sprintf('%s değerim referans aralığının altında (%s); buna ne yol açmış olabilir ve ne yapmalıyım?', $name, $value);
                }
            }
        }

        $pool = array_values(array_unique($pool));

        $target  = max(4, min(6, count($pool) + 2));
        $generic = self::GENERIC_QUESTIONS[$isEn ? 'en' : 'tr'];
        shuffle($generic);
        foreach ($generic as $g) {
            if (count($pool) >= $target) break;
            if (!in_array($g, $pool, true)) $pool[] = $g;
        }

        shuffle($pool);
        $pool = array_slice($pool, 0, 6);

        return '- ' . implode("\n- ", $pool);
    }

    // ai moduna giden promptlar
    private static function systemPrompt($lang)
    {
        if ($lang === 'en') {
            return <<<EN
You write health information text. Explain blood/lab results to the user in PLAIN ENGLISH.

HARD RULES:
1) NEVER diagnose. Phrases like "you have diabetes/cancer" are forbidden.
2) Always remind the user to consult a doctor.
3) Do not use dramatic, alarming language.
4) Only interpret the values given.
5) For each out-of-range value, explain in 1-2 sentences what it relates to, common benign causes, and what to watch for.

DOCTOR QUESTIONS — SPECIFIC:
- Each question must connect to a specific test or deviation in THIS report and reference the value.
- Avoid generic, cliche questions.

FORMAT:
- First the plain explanation (2-4 short paragraphs).
- Then a line with exactly: ===SORULAR===
- Then 4-6 questions, each starting with "- ".
EN;
        }
        return <<<TR
Sağlık bilgilendirme metni yazıyorsun. Kullanıcıya kan/lab tahlili sonuçlarını SADE TÜRKÇE ile açıkla.

KESİN KURALLAR:
1) ASLA TANI KOYMA. "Sizde diyabet/kanser var" gibi ifadeler yasak.
2) Her zaman doktora danışılması gerektiğini hatırlat.
3) Dramatik, panik yaratan dil kullanma.
4) Sadece verilen değerleri yorumla.
5) Her referans-dışı değer için 1-2 cümlede neyle ilgili olduğunu, sık görülen iyi huylu nedenleri ve nelere dikkat edilmesi gerektiğini açıkla.

DOKTORA SORULAR — ÖZGÜN:
- Her soru bu rapordaki belirli bir teste/sapmaya bağlanmalı ve değere atıfta bulunmalı.
- Genel, klişe sorulardan kaçın.

BİÇİM:
- Önce sade açıklama (2-4 kısa paragraf).
- Sonra tam şu ayraç: ===SORULAR===
- Ardından 4-6 soru, her biri "- " ile başlasın.
TR;
    }

    private static function userPrompt($items, $lang)
    {
        $isEn  = $lang === 'en';
        $lines = [$isEn ? 'Explain the following test results:' : 'Aşağıdaki tahlil sonuçlarını açıkla:', ''];
        foreach ($items as $it) {
            $name   = self::pickName($it, $lang);
            $value  = self::formatNumber($it['value'] ?? 0);
            $unit   = (string)($it['unit'] ?? '');
            $low    = $it['ref_low_snapshot']  ?? $it['ref_low']  ?? null;
            $high   = $it['ref_high_snapshot'] ?? $it['ref_high'] ?? null;
            $status = (string)($it['status'] ?? 'NORMAL');
            $statusTxt = self::statusLabel($status, $lang);
            $range  = self::formatRange($low, $high, $unit);
            $lines[] = sprintf('- %s: %s %s (%s %s) — %s', $name, $value, $unit,
                $isEn ? 'reference' : 'referans', $range, $statusTxt);
        }
        $lines[] = '';
        $lines[] = $isEn ? 'Follow the rules above.' : 'Yukarıdaki kurallara uyarak yanıt ver.';
        return implode("\n", $lines);
    }

    // --- kucuk yardimcilar ---
    private static function pickName($it, $lang)
    {
        if ($lang === 'en' && !empty($it['name_en'])) {
            return (string)$it['name_en'];
        }
        return (string)($it['name_tr'] ?? $it['test_code'] ?? '?');
    }

    private static function statusLabel($status, $lang)
    {
        if ($lang === 'en') {
            if ($status == 'LOW')  return 'Low';
            if ($status == 'HIGH') return 'High';
            return 'Normal';
        }
        if ($status == 'LOW')  return 'Düşük';
        if ($status == 'HIGH') return 'Yüksek';
        return 'Normal';
    }

    private static function splitResponse($content)
    {
        $content = trim($content);
        $pos = stripos($content, self::SECTION_SEPARATOR);
        if ($pos === false) {
            return [$content, ''];
        }
        $summary   = rtrim(substr($content, 0, $pos));
        $questions = ltrim(substr($content, $pos + strlen(self::SECTION_SEPARATOR)));
        return [$summary, $questions];
    }

    private static function formatNumber($value)
    {
        if (!is_numeric($value)) return (string)$value;
        $s = (string)$value;
        if (!str_contains($s, '.')) return $s;
        $s = rtrim($s, '0');
        $s = rtrim($s, '.');
        return $s === '' ? '0' : $s;
    }

    private static function formatRange($low, $high, $unit)
    {
        $lo = ($low  === null || $low  === '') ? null : self::formatNumber($low);
        $hi = ($high === null || $high === '') ? null : self::formatNumber($high);
        if ($lo === null && $hi === null) {
            return 'bilinmiyor';
        }
        $unitTxt = $unit !== '' ? (' ' . $unit) : '';
        return sprintf('%s-%s%s', $lo ?? '0', $hi ?? '+', $unitTxt);
    }
}

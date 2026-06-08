<?php
// girilen tahlil degerlerini test_reference'taki araliklarla kiyaslayip
// LOW / NORMAL / HIGH uretiyor. sadece okuma + mantik, db'ye yazmiyor (onu upload.php yapiyor).
// ai'dan tamamen bagimsiz, anahtar olmasa bile bu kisim calisir.

class LabAnalyzer
{
    const STATUS_LOW     = 'LOW';
    const STATUS_NORMAL  = 'NORMAL';
    const STATUS_HIGH    = 'HIGH';
    const STATUS_UNKNOWN = 'UNKNOWN';   // referansta olmayan test

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    // tum referanslari kategori+isme gore getir (formdaki acilir liste icin)
    public function getAllReferences()
    {
        $sql = 'SELECT id, code, name_tr, name_en, unit, ref_low, ref_high,
                       ref_low_f, ref_high_f, ref_low_m, ref_high_m,
                       category, description_tr, description_en
                FROM test_reference
                ORDER BY category, name_tr';
        return $this->db->query($sql)->fetchAll();
    }

    // tek bir testin referansi (yoksa null)
    public function getReference($code)
    {
        $stmt = $this->db->prepare(
            'SELECT id, code, name_tr, name_en, unit, ref_low, ref_high,
                    ref_low_f, ref_high_f, ref_low_m, ref_high_m,
                    category, description_tr, description_en
             FROM test_reference WHERE code = ?'
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return $row;
    }

    // referanstan cinsiyete uygun alt/ust siniri sec.
    // cinsiyete ozel kolon (ref_low_f/ref_low_m) doluysa onu, yoksa genel araligi kullan.
    public static function resolveRange($ref, $sex)
    {
        $low  = isset($ref['ref_low'])  ? (float)$ref['ref_low']  : null;
        $high = isset($ref['ref_high']) ? (float)$ref['ref_high'] : null;

        if ($sex == 'female' && isset($ref['ref_low_f'])) {
            $low  = (float)$ref['ref_low_f'];
            $high = isset($ref['ref_high_f']) ? (float)$ref['ref_high_f'] : null;
        } else if ($sex == 'male' && isset($ref['ref_low_m'])) {
            $low  = (float)$ref['ref_low_m'];
            $high = isset($ref['ref_high_m']) ? (float)$ref['ref_high_m'] : null;
        }
        return array($low, $high);
    }

    // tek testi analiz et. birim referanstakinden farkliysa unit_mismatch isaretlenir
    // ama yine de sayisal kiyas yapilir.
    public function analyzeOne($test_code, $value, $unit = null, $sex = null)
    {
        $ref = $this->getReference($test_code);

        // bilinmeyen kod olsa bile UI gostersin diye kayit donuyorum
        if ($ref === null) {
            return array(
                'test_code'      => $test_code,
                'name_tr'        => null,
                'category'       => null,
                'description_tr' => null,
                'value'          => $value,
                'unit'           => ($unit !== null) ? $unit : '',
                'ref_low'        => null,
                'ref_high'       => null,
                'status'         => self::STATUS_UNKNOWN,
                'unit_mismatch'  => false,
                'known'          => false,
            );
        }

        $aralik   = self::resolveRange($ref, $sex);
        $ref_low  = $aralik[0];
        $ref_high = $aralik[1];

        // birim girilmemisse referansin birimini kullan
        $birim = ($unit !== null && $unit !== '') ? $unit : $ref['unit'];
        $birim_uyumsuz = ($unit !== null && $unit !== '' && $unit !== $ref['unit']);

        return array(
            'test_code'      => $ref['code'],
            'name_tr'        => $ref['name_tr'],
            'category'       => ($ref['category'] !== null) ? $ref['category'] : null,
            'description_tr' => ($ref['description_tr'] !== null) ? $ref['description_tr'] : null,
            'value'          => $value,
            'unit'           => $birim,
            'ref_low'        => $ref_low,
            'ref_high'       => $ref_high,
            'status'         => self::classify($value, $ref_low, $ref_high),
            'unit_mismatch'  => $birim_uyumsuz,
            'known'          => true,
        );
    }

    // birden fazla testi tek seferde analiz et, bos kodlulari atla
    public function analyzeMany($entries, $sex = null)
    {
        $sonuc = array();
        foreach ($entries as $satir) {
            $code = isset($satir['test_code']) ? trim($satir['test_code']) : '';
            if ($code === '') {
                continue;
            }
            if (isset($satir['value']) && $satir['value'] !== '') {
                $value = (float)$satir['value'];
            } else {
                $value = 0.0;
            }
            $unit = isset($satir['unit']) ? $satir['unit'] : null;
            $sonuc[] = $this->analyzeOne($code, $value, $unit, $sex);
        }
        return $sonuc;
    }

    // sonuclari low/normal/high/unknown diye sayar
    public function summarize($analyzed)
    {
        $sayac = array(
            self::STATUS_LOW     => 0,
            self::STATUS_NORMAL  => 0,
            self::STATUS_HIGH    => 0,
            self::STATUS_UNKNOWN => 0,
        );
        foreach ($analyzed as $item) {
            $s = isset($item['status']) ? $item['status'] : '';
            if (isset($sayac[$s])) {
                $sayac[$s]++;
            }
        }
        $sayac['total'] = $sayac[self::STATUS_LOW] + $sayac[self::STATUS_NORMAL]
                        + $sayac[self::STATUS_HIGH] + $sayac[self::STATUS_UNKNOWN];
        return $sayac;
    }

    // durum -> css sinif adi (renk)
    public static function colorFor($status)
    {
        if ($status == self::STATUS_LOW)    return 'low';     // kirmizi
        if ($status == self::STATUS_HIGH)   return 'high';    // turuncu
        if ($status == self::STATUS_NORMAL) return 'normal';  // yesil
        return 'unknown';                                     // gri
    }

    // asil karar burada. sinir null ise o yonde sinir yok demek; ikisi de null'sa normal say.
    public static function classify($value, $ref_low, $ref_high)
    {
        if ($ref_low !== null && $value < $ref_low) {
            return self::STATUS_LOW;
        }
        if ($ref_high !== null && $value > $ref_high) {
            return self::STATUS_HIGH;
        }
        return self::STATUS_NORMAL;
    }
}

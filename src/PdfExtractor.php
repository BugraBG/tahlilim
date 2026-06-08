<?php
// Saf PHP ile PDF metni cikarir ve tanidigi test/degerleri bulur.
// Hem duz metinli PDF'leri hem de gomulu CID font (Identity-H) kullanan,
// ToUnicode tablosu iceren PDF'leri (orn. e-Nabiz) okuyabilir.
// Taranmis (foto) PDF'lerde metin bulunmaz; o durumda manuel giris kalir.

class PdfExtractor
{
    // PDF'lerde gecen yaygin test adlari -> kodlar (DB adindan farkli yazimlar icin).
    const ALIASES = [
        'glukoz'         => 'GLU',
        'kan sekeri'     => 'GLU',
        'aclik kan seker'=> 'GLU',
        'a1c'            => 'HBA1C',
        'beyaz kure'     => 'WBC',
        'kirmizi kure'   => 'RBC',
        'sgpt'           => 'ALT',
        'sgot'           => 'AST',
        'sedimantasyon'  => 'ESR',
        'vitamin d'      => 'VITD',
        '25ohd'          => 'VITD',
        'b 12'           => 'B12',
    ];

    // PDF dosyasindan metni cikarir (elimden gelenin en iyisi)
    public static function extractText($path)
    {
        $data = @file_get_contents($path);
        if ($data === false || $data === '') {
            return '';
        }

        // tum akislari ac
        $streams = array();
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $data, $m)) {
            foreach ($m[1] as $s) {
                $d = @gzuncompress($s);
                if ($d === false) $d = @gzinflate($s);
                if ($d === false) $d = $s; // sikistirilmamis olabilir
                $streams[] = $d;
            }
        }
        if (!$streams) {
            $streams[] = $data;
        }

        // CID fontlar icin ToUnicode haritasini topla
        $toUni = self::buildToUnicode($streams);

        $text = '';
        foreach ($streams as $d) {
            if (strpos($d, 'Tj') === false && strpos($d, 'TJ') === false && strpos($d, 'BT') === false) {
                continue; // metin icermeyen akis (font/resim vb.)
            }
            if ($toUni) {
                $text .= self::decodeHex($d, $toUni) . "\n";
            } else {
                $text .= self::stringsFromContent($d) . "\n";
            }
        }
        if (trim($text) === '') {
            $text = self::stringsFromContent($data);
        }
        return $text;
    }

    // akislardaki ToUnicode CMap'lerini birlestirip glyph kodu -> karakter haritasi kurar
    private static function buildToUnicode($streams)
    {
        $map = array();
        foreach ($streams as $d) {
            if (strpos($d, 'beginbfchar') === false && strpos($d, 'beginbfrange') === false) {
                continue;
            }
            // <src> <dst>
            if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $d, $bc)) {
                foreach ($bc[1] as $blk) {
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $blk, $p, PREG_SET_ORDER)) {
                        foreach ($p as $pp) {
                            $map[hexdec($pp[1])] = self::hexToUtf8($pp[2]);
                        }
                    }
                }
            }
            // <src1> <src2> <dst>  (aralik)
            if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $d, $br)) {
                foreach ($br[1] as $blk) {
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $blk, $p, PREG_SET_ORDER)) {
                        foreach ($p as $pp) {
                            $a = hexdec($pp[1]); $b = hexdec($pp[2]); $u = hexdec($pp[3]);
                            for ($i = $a; $i <= $b && $i - $a < 5000; $i++) {
                                $map[$i] = self::hexToUtf8(dechex($u + ($i - $a)));
                            }
                        }
                    }
                }
            }
        }
        return $map;
    }

    // icerikteki <hex> metin parcalarini ToUnicode ile coz
    private static function decodeHex($c, $toUni)
    {
        $out = '';
        if (preg_match_all('/<([0-9A-Fa-f]{2,})>/', $c, $m)) {
            foreach ($m[1] as $hx) {
                if (strlen($hx) % 4 !== 0) continue;
                for ($i = 0; $i < strlen($hx); $i += 4) {
                    $code = hexdec(substr($hx, $i, 4));
                    if (isset($toUni[$code])) {
                        $out .= $toUni[$code];
                    }
                }
                $out .= ' ';
            }
        }
        return $out;
    }

    // icerik akisindaki ( ... ) metin parcalarini birlestirir (duz metinli PDF)
    private static function stringsFromContent($c)
    {
        $out = '';
        if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)/s', $c, $m)) {
            foreach ($m[0] as $s) {
                $out .= self::unescape(substr($s, 1, -1)) . ' ';
            }
        }
        return $out;
    }

    private static function hexToUtf8($hex)
    {
        if (strlen($hex) % 4 !== 0) {
            $hex = str_pad($hex, (int)(ceil(strlen($hex) / 4) * 4), '0', STR_PAD_LEFT);
        }
        $bin = @hex2bin($hex);
        if ($bin === false) return '';
        $u = @mb_convert_encoding($bin, 'UTF-8', 'UTF-16BE');
        if ($u === false) return '';
        return $u;
    }

    private static function unescape($s)
    {
        $s = preg_replace_callback('/\\\\([nrtbf()\\\\]|[0-7]{1,3})/', function ($mm) {
            $c = $mm[1];
            switch ($c) {
                case 'n':  return "\n";
                case 'r':  return "\r";
                case 't':  return "\t";
                case 'b':  return "\x08";
                case 'f':  return "\f";
                case '(':  return '(';
                case ')':  return ')';
                case '\\': return '\\';
                default:   return chr(octdec($c));
            }
        }, $s);
        if ($s === null) return '';
        return $s;
    }

    // metinden test kodu + deger ciftlerini cikar. deger, test adindan hemen sonra
    // (araya harf girmeden) gelen ilk sayi -> "Kreatinin CKD-EPI 124" tuzagina dusmuyoruz.
    public static function findTests($text, $references)
    {
        $norm = self::normalize($text);
        if ($norm === '') {
            return array();
        }

        $needles = array(); // normalize edilmis ipucu => kod
        foreach ($references as $r) {
            $adlar = array(
                isset($r['name_tr']) ? $r['name_tr'] : '',
                isset($r['name_en']) ? $r['name_en'] : '',
            );
            foreach ($adlar as $nm) {
                $n = self::normalize($nm);
                if (strlen($n) >= 3) $needles[$n] = $r['code'];
            }
            $codeN = self::normalize($r['code']);
            if (strlen($codeN) >= 3) $needles[$codeN] = $r['code'];
        }
        foreach (self::ALIASES as $a => $code) {
            $needles[self::normalize($a)] = $code;
        }

        // once uzun ipuclari eslessin (daha ozgul)
        uksort($needles, function ($a, $b) {
            return strlen($b) - strlen($a);
        });

        $found = array();
        foreach ($needles as $needle => $code) {
            if ($needle === '' || isset($found[$code])) continue;

            $offset = 0;
            while (($pos = strpos($norm, $needle, $offset)) !== false) {
                $after = substr($norm, $pos + strlen($needle));
                // addan hemen sonra (yalnizca . , olabilir) bir sayi gelmeli
                if (preg_match('/^[.,]*(\d+(?:[.,]\d+)?)/', $after, $mm)) {
                    $found[$code] = array(
                        'code'  => $code,
                        'value' => (float)str_replace(',', '.', $mm[1]),
                    );
                    break;
                }
                $offset = $pos + strlen($needle);
            }
        }
        return array_values($found);
    }

    // turkce karakterleri sadelestirir, harf/rakam/nokta/virgul disini atar
    private static function normalize($s)
    {
        $map = ['Ç'=>'c','Ğ'=>'g','I'=>'i','İ'=>'i','Ö'=>'o','Ş'=>'s','Ü'=>'u','Â'=>'a',
                'ç'=>'c','ğ'=>'g','ı'=>'i','ö'=>'o','ş'=>'s','ü'=>'u','â'=>'a'];
        $s = strtr($s, $map);
        $s = mb_strtolower($s, 'UTF-8');
        $s = preg_replace('/[^a-z0-9.,]+/', '', $s);
        if ($s === null) return '';
        return $s;
    }
}

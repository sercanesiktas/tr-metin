<?php

declare(strict_types=1);

require __DIR__ . '/../src/TrMetin.php';

use TrMetin\TrMetin;

$basarili = 0;
$hatalar = [];

function esit(mixed $beklenen, mixed $gercek, string $ad): void
{
    global $basarili, $hatalar;
    if ($beklenen === $gercek) {
        $basarili++;
        return;
    }
    $hatalar[] = sprintf("%s\n    beklenen: %s\n    gerçek:   %s", $ad, var_export($beklenen, true), var_export($gercek, true));
}

// --- PHP'nin kendi davranışı: README'deki "tuzaklar" tablosu bunlara dayanıyor -------------------------
esit('I', strtoupper('i'), 'tuzak: strtoupper("i")');
esit('I', mb_strtoupper('i'), 'tuzak: mb_strtoupper("i") İ vermez');
esit('i', mb_strtolower('I'), 'tuzak: mb_strtolower("I") ı vermez');
esit("i\u{0307}", mb_strtolower('İ'), 'tuzak: mb_strtolower("İ") i + birleştirici nokta verir');
esit(3, strlen(mb_strtolower('İ')), 'tuzak: ... ve bu 3 bayttır');
esit('Iş', mb_convert_case('iş', MB_CASE_TITLE), 'tuzak: MB_CASE_TITLE "iş" → "Iş"');
$sort = ['çay', 'cam', 'zeytin', 'ışık', 'şeker', 'ğ', 'ördek', 'oda', 'üzüm', 'uzun'];
sort($sort);
esit(['cam', 'oda', 'uzun', 'zeytin', 'çay', 'ördek', 'üzüm', 'ğ', 'ışık', 'şeker'], $sort, 'tuzak: sort() Türkçe harfleri z\'den sonraya atar');

// --- büyük/küçük harf ----------------------------------------------------------------------------------
esit('İSTANBUL', TrMetin::buyuk('istanbul'), 'buyuk: istanbul');
esit('IŞIK', TrMetin::buyuk('ışık'), 'buyuk: ışık');
esit('ÇIĞLIK ÖĞRENCİ', TrMetin::buyuk('çığlık öğrenci'), 'buyuk: karışık');
esit('istanbul', TrMetin::kucuk('İSTANBUL'), 'kucuk: İSTANBUL');
esit(8, strlen(TrMetin::kucuk('İSTANBUL')), 'kucuk: İ birleştirici nokta bırakmaz');
esit('ışık', TrMetin::kucuk('IŞIK'), 'kucuk: IŞIK');
esit('çığlık öğrenci', TrMetin::kucuk('ÇIĞLIK ÖĞRENCİ'), 'kucuk: karışık');
foreach (['istanbul', 'ışık', 'ÇIĞLIK', 'Öğretmen', 'abc XYZ 123'] as $kelime) {
    esit(TrMetin::kucuk($kelime), TrMetin::kucuk(TrMetin::buyuk($kelime)), "gidiş-dönüş: $kelime");
}
esit('', TrMetin::ilkHarfBuyuk(''), 'ilkHarfBuyuk: boş');
esit('Işık', TrMetin::ilkHarfBuyuk('ışık'), 'ilkHarfBuyuk: ışık');
esit('İş', TrMetin::ilkHarfBuyuk('iş'), 'ilkHarfBuyuk: iş');
esit('İzmir', TrMetin::ilkHarfBuyuk('izmir'), 'ilkHarfBuyuk: izmir');
esit('İSTANBUL', TrMetin::ilkHarfBuyuk('iSTANBUL'), 'ilkHarfBuyuk: kalan harflere dokunmaz');

// --- başlık --------------------------------------------------------------------------------------------
esit('Ahmet Çelik-Yılmaz', TrMetin::baslik('ahmet ÇELİK-yılmaz'), 'baslik: tireli soyad');
esit("İstanbul'un Işıkları", TrMetin::baslik("İSTANBUL'UN IŞIKLARI"), 'baslik: kesme işaretinden sonra ek küçük kalır');
esit('İzmir Ve Iğdır', TrMetin::baslik('izmir ve ığdır'), 'baslik: i/ı');

// --- ASCII ve slug -------------------------------------------------------------------------------------
esit('cgiosuCGIOSU', TrMetin::asciiye('çğıöşüÇĞİÖŞÜ'), 'asciiye: tüm özel harfler');
esit('istanbulda-seker-fiyatlari', TrMetin::slug("İstanbul'da Şeker Fiyatları"), 'slug: örnek');
esit('ciglik-ogrenci', TrMetin::slug('ÇIĞLIK Öğrenci'), 'slug: büyük harfli');
esit('isik', TrMetin::slug('Işık'), 'slug: Işık');
esit('a_b_c', TrMetin::slug('a b  c', '_'), 'slug: ayraç');
esit('', TrMetin::slug('---'), 'slug: boş');

// --- sıralama ------------------------------------------------------------------------------------------
esit(['cam', 'çay', 'oda', 'ördek', 'sarı', 'şeker', 'uzun', 'üzüm', 'zeytin'], TrMetin::sirala(['çay', 'cam', 'zeytin', 'şeker', 'ördek', 'oda', 'üzüm', 'uzun', 'sarı']), 'sirala: temel');
esit(['ığ', 'ıh', 'ia', 'ib'], TrMetin::sirala(['ib', 'ıh', 'ia', 'ığ']), 'sirala: ı, i\'den önce gelir');
esit(['gül', 'ğül', 'hal'], TrMetin::sirala(['hal', 'ğül', 'gül']), 'sirala: ğ, g\'den sonra h\'den önce');
esit(['a', 'A', 'b', 'B'], TrMetin::sirala(['B', 'A', 'b', 'a']), 'sirala: küçük harf büyükten önce');
esit(-1, TrMetin::karsilastir('çay', 'dere'), 'karsilastir: ç, d\'den önce');
esit(-1, TrMetin::karsilastir('ışık', 'ilk'), 'karsilastir: ı, i\'den önce, yani ışık < ilk');
esit(0, TrMetin::karsilastir('aynı', 'aynı'), 'karsilastir: eşit');

// --- ICU Collator ile karşılaştırma (ext-intl varsa) ---------------------------------------------------
if (class_exists(Collator::class) && ($c = new Collator('tr_TR')) !== null) {
    $harfler = mb_str_split('abcçdefgğhıijklmnoöpqrsştuüvwxyzABCÇDEFGĞHIİJKLMNOÖPRSŞTUÜVYZ');
    mt_srand(20260101);
    $liste = [];
    for ($i = 0; $i < 400; $i++) {
        $uzunluk = mt_rand(1, 6);
        $s = '';
        for ($j = 0; $j < $uzunluk; $j++) {
            $s .= $harfler[mt_rand(0, count($harfler) - 1)];
        }
        $liste[] = $s;
    }
    $liste = array_values(array_unique($liste));
    $beklenen = $liste;
    $c->sort($beklenen);
    esit($beklenen, TrMetin::sirala($liste), 'ICU Collator("tr_TR") ile ' . count($liste) . ' rastgele kelimede aynı sıra');
} else {
    echo "ext-intl yok, ICU karşılaştırması atlandı\n";
}

echo sprintf("%d başarılı, %d hata\n", $basarili, count($hatalar));
foreach ($hatalar as $h) {
    echo "  ✗ $h\n";
}
exit($hatalar ? 1 : 0);

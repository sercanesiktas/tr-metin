<?php

declare(strict_types=1);

namespace TrMetin;

/**
 * Türkçe metin yardımcıları.
 *
 * PHP'nin mb_ fonksiyonları Türkçe kurallarını bilmez: mb_strtoupper("i") "I" verir ("İ" olmalı),
 * mb_strtolower("I") "i" verir ("ı" olmalı), mb_strtolower("İ") ise "i" ve birleştirici nokta
 * (U+0307) olarak üç bayt döner. Bu sınıf dönüşümden önce i/ı harflerini kendisi eşler.
 */
final class TrMetin
{
    /** Türkçe alfabe sırası. q, w ve x Türkçede yok, Latin alfabedeki yerlerine konuyor. */
    private const ALFABE = 'abcçdefgğhıijklmnoöpqrsştuüvwxyz';

    /** @var array<string, string>|null */
    private static ?array $sira = null;

    /** Türkçe kurala göre büyük harfe çevirir: i → İ, ı → I. */
    public static function buyuk(string $metin): string
    {
        return mb_strtoupper(strtr($metin, ['i' => 'İ', 'ı' => 'I']), 'UTF-8');
    }

    /** Türkçe kurala göre küçük harfe çevirir: I → ı, İ → i. */
    public static function kucuk(string $metin): string
    {
        return mb_strtolower(strtr($metin, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
    }

    /** Yalnızca ilk harfi büyütür, geri kalanına dokunmaz. */
    public static function ilkHarfBuyuk(string $metin): string
    {
        if ($metin === '') {
            return '';
        }

        return self::buyuk(mb_substr($metin, 0, 1, 'UTF-8')) . mb_substr($metin, 1, null, 'UTF-8');
    }

    /** Her kelimenin ilk harfi büyük, geri kalanı küçük. Kelimeler boşluk ve tireden ayrılır, kesme işaretinden sonraki ek küçük kalır. */
    public static function baslik(string $metin): string
    {
        $parcalar = preg_split('/([\s\-]+)/u', self::kucuk($metin), -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parcalar === false) {
            return self::kucuk($metin);
        }

        return implode('', array_map(
            static fn (string $p, int $i): string => $i % 2 === 0 ? self::ilkHarfBuyuk($p) : $p,
            $parcalar,
            array_keys($parcalar),
        ));
    }

    /** Türkçe harfleri ASCII karşılığına çevirir: ş → s, ı → i, İ → I. */
    public static function asciiye(string $metin): string
    {
        return strtr($metin, [
            'ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u',
            'Ç' => 'C', 'Ğ' => 'G', 'İ' => 'I', 'Ö' => 'O', 'Ş' => 'S', 'Ü' => 'U',
        ]);
    }

    /** URL için slug: "İstanbul'da Şeker Fiyatları" → "istanbulda-seker-fiyatlari". */
    public static function slug(string $metin, string $ayrac = '-'): string
    {
        $s = strtolower(self::asciiye(self::kucuk($metin)));
        $s = (string) preg_replace('/[\'’`]/u', '', $s);
        $s = (string) preg_replace('/[^a-z0-9]+/', $ayrac, $s);

        return trim($s, $ayrac);
    }

    /** Türkçe alfabeye göre karşılaştırır. -1, 0 ya da 1 döner. Küçük harf aynı harfin büyüğünden önce gelir. */
    public static function karsilastir(string $a, string $b): int
    {
        $birinci = strcmp(self::anahtar($a, false), self::anahtar($b, false));
        if ($birinci !== 0) {
            return $birinci <=> 0;
        }

        return strcmp(self::anahtar($a, true), self::anahtar($b, true)) <=> 0;
    }

    /**
     * Dizi elemanlarını Türkçe alfabeye göre sıralar, anahtarlar korunmaz.
     *
     * @param list<string> $liste
     * @return list<string>
     */
    public static function sirala(array $liste): array
    {
        usort($liste, static fn (string $a, string $b): int => self::karsilastir($a, $b));

        return $liste;
    }

    /**
     * Sıralama anahtarı. Her harf alfabedeki sırasına göre iki haneli bir sayıya, alfabe dışı karakterler
     * harflerden önce gelecek şekilde kod noktasına çevrilir. $buyukKucuk true ise yalnızca büyük/küçük harf
     * farkı işaretlenir (ikinci aşama karşılaştırma).
     */
    private static function anahtar(string $metin, bool $buyukKucuk): string
    {
        $sira = self::siraTablosu();
        $anahtar = '';

        foreach (mb_str_split($metin, 1, 'UTF-8') as $karakter) {
            $kucuk = self::kucuk($karakter);
            if (isset($sira[$kucuk])) {
                $anahtar .= $buyukKucuk
                    ? ($kucuk === $karakter ? '0' : '1')
                    : $sira[$kucuk];
            } elseif (!$buyukKucuk) {
                // harf olmayan karakter: harflerden önce gelir (boşluk, noktalama, rakam), kod noktasına göre
                $anahtar .= sprintf('0%07d', mb_ord($karakter, 'UTF-8'));
            } else {
                $anahtar .= '0';
            }
        }

        return $anahtar;
    }

    /** @return array<string, string> */
    private static function siraTablosu(): array
    {
        if (self::$sira === null) {
            self::$sira = [];
            foreach (mb_str_split(self::ALFABE, 1, 'UTF-8') as $i => $harf) {
                self::$sira[$harf] = sprintf('%02d', $i + 10);
            }
        }

        return self::$sira;
    }
}

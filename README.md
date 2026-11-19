# tr-metin

Türkçe metin için büyük/küçük harf dönüşümü, başlık biçimi, slug ve alfabetik sıralama. PHP'nin `i`, `ı`, `İ`, `I` harflerindeki hatalı varsayılan davranışlarını giderir. Bağımlılığı yalnızca `mbstring`'dir.

## Sorun

PHP'nin yerleşik fonksiyonları Türkçe kurallarını bilmez. Aşağıdaki sonuçlar PHP 8.3'te ölçüldü:

| İfade | PHP'nin sonucu | Olması gereken |
|---|---|---|
| `mb_strtoupper('i')` | `I` | `İ` |
| `mb_strtolower('I')` | `i` | `ı` |
| `mb_strtolower('İ')` | `i̇` (3 bayt: `i` ve birleştirici nokta U+0307) | `i` |
| `mb_convert_case('iş', MB_CASE_TITLE)` | `Iş` | `İş` |
| `sort()` ile `çay cam zeytin ışık şeker ğ ördek oda üzüm uzun` | `cam oda uzun zeytin çay ördek üzüm ğ ışık şeker` | `cam çay ğ ışık oda ördek şeker uzun üzüm zeytin` |

`sort()` bayt değerine göre sıraladığı için `ç`, `ö`, `ü`, `ğ`, `ı`, `ş` harflerini `z`'den sonraya dizer.

## Kurulum

```bash
composer require sercanesiktas/tr-metin
```

Paket henüz Packagist'e eklenmemiştir. O zamana kadar depoyu klonlayıp `src/TrMetin.php` dosyasını `require` edebilirsin. PHP 8.1 veya üzeri ve `mbstring` gerekir.

## Kullanım

```php
use TrMetin\TrMetin;

TrMetin::buyuk('istanbul ışıkları');      // "İSTANBUL IŞIKLARI"
TrMetin::kucuk('İSTANBUL IŞIKLARI');      // "istanbul ışıkları"
TrMetin::ilkHarfBuyuk('izmir');           // "İzmir"
TrMetin::baslik("ahmet ÇELİK-yılmaz");    // "Ahmet Çelik-Yılmaz"
TrMetin::baslik("İSTANBUL'UN IŞIKLARI");  // "İstanbul'un Işıkları"

TrMetin::asciiye('çğıöşüÇĞİÖŞÜ');         // "cgiosuCGIOSU"
TrMetin::slug("İstanbul'da Şeker Fiyatları"); // "istanbulda-seker-fiyatlari"

TrMetin::sirala(['çay', 'cam', 'zeytin', 'şeker', 'ördek', 'oda']);
// ["cam", "çay", "oda", "ördek", "şeker", "zeytin"]

TrMetin::karsilastir('ışık', 'ilk');      // -1  (ı, i'den önce gelir)
```

| Metot | Açıklama |
|---|---|
| `buyuk($metin)` | Büyük harfe çevirir: `i` → `İ`, `ı` → `I`. |
| `kucuk($metin)` | Küçük harfe çevirir: `I` → `ı`, `İ` → `i`. |
| `ilkHarfBuyuk($metin)` | Yalnızca ilk harfi büyütür, kalanına dokunmaz. |
| `baslik($metin)` | Her kelimenin ilk harfi büyük, kalanı küçük. Kelimeler boşluk ve tireden ayrılır, kesme işaretinden sonraki ek küçük kalır. |
| `asciiye($metin)` | Türkçe harfleri ASCII karşılığına çevirir. |
| `slug($metin, $ayrac = '-')` | URL için slug üretir. |
| `karsilastir($a, $b)` | Türkçe alfabeye göre karşılaştırır, `-1`, `0` ya da `1` döner. |
| `sirala(array $liste)` | Diziyi Türkçe alfabeye göre sıralar. |

## Sıralama

Alfabe sırası `a b c ç d e f g ğ h ı i j k l m n o ö p q r s ş t u ü v w x y z` olarak alınır. `q`, `w` ve `x` Türkçe alfabede yoktur, Latin alfabedeki yerlerine konur. Küçük harf, aynı harfin büyüğünden önce gelir. Boşluk, noktalama ve rakamlar harflerden önce, kod noktasına göre sıralanır.

Sıralama, PHP'nin `intl` eklentisindeki `Collator('tr_TR')` ile karşılaştırılarak doğrulanır: testler 400 rastgele kelimeyi her iki yöntemle sıralar ve sonuçların aynı olmasını bekler. Üretimde `intl` kurulu ise `Collator` zaten Türkçe sıralamayı doğrudan yapar. Bu paket `intl` gerektirmeyen ortamlar (özellikle paylaşımlı hosting) için yazılmıştır.

## Sınırlar

- Slug yalnızca Latin harfleri ve rakamları korur. Diğer alfabelerdeki karakterler atılır.
- Sıralama yalnızca Latin harfli metinler için doğrulanmıştır. Aksanlı yabancı harfler (`é`, `ñ`) harf olarak tanınmaz ve alfabe dışı karakterler gibi davranır.
- `baslik()` yalnızca kelimelerin ilk harfini büyütür. "ve", "ile" gibi bağlaçları küçük bırakmaz.
- Ek uyumu (`İstanbul'da` ya da `İstanbul'de`) bu paketin kapsamında değildir.
- Yalnızca büyük/küçük harf dönüşümü için [tr-string](https://packagist.org/packages/netkod-bilisim/tr-string) gibi daha küçük paketler de vardır. Bu paket buna ek olarak slug ve sıralamayı kapsar.

## Test

Test bağımlılığı yoktur:

```bash
php tests/run.php
```

`ext-intl` kuruluysa ICU karşılaştırması da çalışır, kurulu değilse atlanır.

## Lisans

MIT, bkz. [LICENSE](LICENSE).

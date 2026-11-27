# Lidio PHP SDK

[![Tests](https://github.com/serkannyildirim/lidio-php-sdk/actions/workflows/tests.yml/badge.svg)](https://github.com/serkannyildirim/lidio-php-sdk/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/php-%3E%3D7.4-777bb4)
[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

Türkçe | **[English](README.md)**

[Lidio](https://www.lidio.com) ödeme API'si için resmi olmayan PHP SDK'sı. **Ortak ödeme sayfası (hosted payment)** akışını kapsar: ödemeyi başlatma, müşteriyi Lidio'nun 3D Secure ödeme sayfasına gönderme (tam sayfa veya popup), sonucu doğrulama ve ödeme bildirimlerini (IPN) doğrulama.

> Bu bir topluluk projesidir; Lidio ile bağlantılı değildir ve Lidio tarafından onaylanmamıştır. Canlıya geçmeden önce mutlaka Lidio test ortamında deneyin.

## Özellikler

- `StartHostedPaymentProcess`: zincirleme (fluent) ve doğrulamalı istek oluşturucu; doğru JSON tipleri, her ödeme aracı için dokümandaki alan yolları
- `GetHostedPaymentStatus`: `isPaid()`, `isPending()`, `isFailed()`, `isFraudCheckPending()`, `matchesOrder()` yardımcıları
- `ParametersHash` imza doğrulamalı bildirim (IPN) çözümleme
- TLS doğrulaması her zaman açık, tipli hata sınıfları, ek bağımlılık yok (sadece `ext-curl` ve `ext-json`)
- Değiştirilebilir HTTP katmanı (proxy, loglama, test)
- Çalışan örnek mağaza: sepet, popup (iframe) ve tam sayfa ödeme, dönüş sayfası, bildirim ucu

## Gereksinimler

- PHP 7.4 veya üstü (7.4, 8.0 – 8.4 ile test edildi)
- `ext-curl`, `ext-json`
- Lidio üye işyeri kodu (MerchantCode) ve API anahtarı. Bildirimleri doğrulamak için ayrıca API parolası (ApiPassword) gerekir; Lidio'dan isteyin.

## Kurulum

```bash
composer require serkannyildirim/lidio-php-sdk
```

## Hızlı başlangıç

### 1. İstemciyi oluşturun

```php
use Lidio\Config;
use Lidio\LidioClient;

$lidio = new LidioClient(Config::test(
    getenv('LIDIO_MERCHANT_CODE'),
    getenv('LIDIO_API_KEY'),       // "MxS2S " ön ekiyle ya da öneksiz
    getenv('LIDIO_API_PASSWORD')   // isteğe bağlı; bildirimler için gerekli
));
// Canlı ortam: Config::production(...)
```

Anahtarları koda ve repoya yazmayın (ortam değişkeni, secret yöneticisi vb. kullanın).

### 2. Ödemeyi başlatın

Ödemeyi başlatmadan **önce** siparişi (no, tutar, para birimi) kaydedin; sonucu bununla doğrulayacaksınız.

```php
use Lidio\HostedPayment\{Address, BasketItem, CardOptions, Customer, HostedPaymentRequest, ThreeDSecureMode};
use Lidio\Support\OrderId;

$orderId = OrderId::generate('SHOP');   // benzersiz, 20 karakter, tüm bankalarda geçerli
$amount  = 299.80;
// $db->siparisKaydet($orderId, $amount, 'TRY', 'bekliyor');

$request = HostedPaymentRequest::create($orderId, $amount, 'TRY')
    ->setCustomer(
        Customer::create()
            ->setId('musteri-42')
            ->setEmail('ayse@example.com')
            ->setName('Ayşe Yılmaz')
            ->setPhone('5551112233')          // veya +905551112233
    )
    ->addBasketItem(BasketItem::create('Seramik kupa', 149.90, 2)->setItemType(BasketItem::TYPE_PHYSICAL))
    ->setInvoiceAddress(Address::create()->setContactName('Ayşe Yılmaz')->setCity('İstanbul')->setCountry('Turkey'))
    ->setCardOptions(
        CardOptions::create()
            ->useInstallment()
            ->setNewCardThreeDSecureMode(ThreeDSecureMode::MANDATORY)
    )
    ->setDesign(HostedPaymentRequest::VIEW_COMPACT, 4)
    ->setReturnUrl('https://magaza.example/odeme/donus')
    ->setNotificationUrl('https://magaza.example/odeme/bildirim')
    ->setClient($_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? null);

$response = $lidio->startHostedPayment($request);

if ($response->isSuccess()) {
    header('Location: ' . $response->getRedirectUrl()); // 5 dakika içinde açılmalı
    exit;
}

echo 'Ödeme başlatılamadı: ' . $response->getResult(); // ör. InvalidPhone
```

`addPaymentInstrument()` çağrılmazsa sadece `NewCard` (yeni kart) sunulur. Diğer ödeme araçları:

```php
use Lidio\HostedPayment\PaymentInstrument;

$request
    ->addPaymentInstrument(PaymentInstrument::NEW_CARD)
    ->addPaymentInstrument(PaymentInstrument::STORED_CARD)
    ->addPaymentInstrument(PaymentInstrument::BKM_EXPRESS, ['paymentSecurity' => 'NoneThreeD']);
```

Ayrı bir metodu olmayan alanlar `setField('subscriptionConfig', [...])` ile verilebilir.

### 3. Dönüş sayfasında sonucu doğrulayın

Lidio, müşteriyi `OrderId`, `Result` gibi parametrelerle dönüş adresinize yönlendirir. **Bu değerler kullanıcı tarafından değiştirilebilir**; sadece siparişi bulmak için kullanın ve gerçek durumu Lidio'ya sorun:

```php
use Lidio\HostedPayment\ReturnParameters;

$params = ReturnParameters::fromArray($_GET);
$order  = $db->siparisBul($params->getOrderId());

$status = $lidio->getHostedPaymentStatus($order->id, $params->getSystemTransId());

if ($status->isPaid() && $status->matchesOrder($order->id, $order->amount, $order->currency)) {
    // Siparişi BİR KEZ "ödendi" yapın (bildirim önce ya da aynı anda gelebilir).
} elseif ($status->isFraudCheckPending()) {
    // Banka onayladı, Lidio fraud kontrolü sürüyor. Bildirimi bekleyin.
} elseif ($status->isPending()) {
    // Henüz kesinleşmedi (3D sürüyor, UnexpectedState, ...). Sonra tekrar kontrol edin.
} elseif ($status->isFailed()) {
    echo $status->getMessage();   // müşteriye uygun Türkçe mesaj; İngilizce için getMessage('en')
}
```

`matchesOrder()` **istenen** tutarı karşılaştırır. Tahsil edilen tutar (`getTotalAmountProcessed()`) müşterinin seçtiği taksit faizini içerdiği için daha yüksek olabilir.

### 4. Bildirimleri (IPN) işleyin

Lidio ödemeden sonra ve fraud kontrolü bittiğinde bildirim gönderir. İmzayı doğrulayın, ardından durumu `getHostedPaymentStatus()` ile teyit edin:

```php
use Lidio\Exception\InvalidSignatureException;
use Lidio\Notification\NotificationParser;

try {
    $notification = $lidio->notifications()->parse(
        file_get_contents('php://input'),
        NotificationParser::signatureFromServer($_SERVER)
    );
} catch (InvalidSignatureException $e) {
    http_response_code(403);
    exit;
}

$status = $lidio->getHostedPaymentStatus($notification->getOrderId(), $notification->getSystemTransId());
// ... dönüş sayfasındaki kontrollerin aynısı, tekrar gelirse yeniden işlemeden ...

echo 'OK';
```

Lidio'dan bildirim formatını **JSON**, başarı eşleşme metnini **`OK`** olarak ayarlamasını isteyin. Bildirim adresi internetten erişilebilir olmalıdır (yerelde ngrok gibi bir tünel kullanın).

## Popup (iframe) ile ödeme

Ödeme sayfası bir iframe içinde gösterilebilir (`VIEW_COMPACT` kullanın). Lidio sayfası üst pencereye `HeightChanged`, `ErrorOccurred` gibi mesajlar gönderir; iframe içinde açılan dönüş sayfanız da sonucu üst sayfaya iletebilir. Bkz. [`examples/index.php`](examples/index.php) ve [`examples/return.php`](examples/return.php).

Notlar:
- iframe modunda dönüş adresinde çerez kullanmayın; tarayıcılar üçüncü taraf çerezlerini engelleyebilir.
- `localhost` üzerinde Chrome, iframe içindeki Lidio sayfasının yerel dönüş adresinize yönlendirmesini engeller (Local Network Access). Popup akışını uçtan uca denemek için herkese açık bir adres kullanın (ngrok, test sunucusu). Tam sayfa akış localhost'ta çalışır.

## Hata yönetimi

| Hata sınıfı | Ne zaman |
|---|---|
| `Lidio\Exception\ValidationException` | İstek geçersiz; Lidio'ya hiçbir şey gönderilmedi. `getErrors()` sorunları listeler. |
| `Lidio\Exception\ConnectionException` | Lidio'ya ulaşılamadı (ağ, TLS, zaman aşımı). |
| `Lidio\Exception\ApiException` | Lidio kullanılamayan bir yanıt döndü (JSON değil, sonuç içermeyen HTTP hatası). |
| `Lidio\Exception\InvalidSignatureException` | Bildirim imzası yok ya da hatalı. |

Hepsi `Lidio\Exception\LidioException` sınıfından türer. `InvalidPhone`, `Refused`, `TransactionNotFound` gibi iş sonuçları hata fırlatmaz; yanıt nesnelerinden okunur.

## Gönderimden önce yapılan kontroller

- Sipariş no: harf, rakam, `_` veya `-` içeren 1–32 karakter. `OrderId::generate()` en katı banka kurallarına da uyan değerler üretir (sadece harf/rakam, en fazla 20 karakter).
- Tutar sıfırdan büyük ve en fazla 2 ondalıklı; para birimi Lidio listesinden.
- Müşteri zorunlu; telefon `5xxxxxxxxx` veya `+<ülke kodu><numara>`; e-posta geçerli olmalı.
- Dönüş ve bildirim adresleri tam `http(s)` adresi; ödeme araçları tanımlı olmalı.
- Sepet kalemleri verildiyse toplamları ödeme tutarına eşit olmalı (kargoyu da sepet kalemi olarak ekleyin).

## Örnek mağaza

```bash
composer install
export LIDIO_MERCHANT_CODE=... LIDIO_API_KEY=... LIDIO_API_PASSWORD=...
php -S localhost:8000 -t examples
```

http://localhost:8000 adresini açın. Ayrıntılar ve test kartları için [`examples/README.md`](examples/README.md).

## Canlıya geçiş kontrol listesi

- [ ] Canlı anahtarlar ortam değişkenlerinde, `Config::production(...)` kullanılıyor
- [ ] Sunucu IP adresiniz Lidio'ya tanımlı (aksi halde `InvalidCredential`)
- [ ] Canlı servis adresi Lidio ile teyit edildi (SDK dokümandaki `https://api.lidio.com` adresini kullanır; gerekirse `['base_url' => ...]` ile değiştirin)
- [ ] API parolası tanımlı; bildirim formatı JSON ve eşleşme metni `OK` olarak Lidio ile ayarlandı
- [ ] Siparişler veritabanında; durum güncellemeleri tekrar gelen bildirimlere karşı güvenli
- [ ] Fraud incelemesindeki siparişler son bildirim gelene kadar kargolanmıyor
- [ ] Bekleyen siparişleri belirli aralıklarla yeniden sorgulayan zamanlanmış bir iş var (bildirim kaybolursa diye)

## Testler

```bash
composer test                     # birim testleri
LIDIO_MERCHANT_CODE=... LIDIO_API_KEY=... composer test:integration   # Lidio test ortamına karşı
```

## Dokümantasyon

- Lidio API dokümanı: https://developer.lidio.com/docs/api-documentation
- Test kartları: https://developer.lidio.com/docs/api-documentation/74778508f967f-test-card-numbers

## Katkı

Issue ve pull request'ler memnuniyetle karşılanır. Değişiklikler için test ekleyip `composer test` çalıştırın.

## Lisans

[MIT](LICENSE)

# Example shop / Örnek mağaza

A small shop that uses the SDK end to end. / SDK'yı uçtan uca kullanan küçük bir mağaza.

| File | Purpose |
|---|---|
| `index.php` | Cart with quantity, popup payment and full-page payment |
| `start-payment.php` | Stores the order, starts the payment (redirect or JSON for the popup) |
| `return.php` | Return URL: confirms the status with Lidio, notifies the popup's parent page |
| `notification.php` | Notification URL: verifies the signature, confirms the status, answers `OK` |
| `bootstrap.php` | Client setup from environment variables and `sync_order()` (idempotent order update) |
| `lib/FileOrderStore.php` | JSON file order store (replace with a database) |

## Run / Çalıştırma

```bash
composer install
export LIDIO_MERCHANT_CODE=your-merchant-code
export LIDIO_API_KEY=your-api-key
export LIDIO_API_PASSWORD=your-api-password   # for notifications
export APP_URL=http://localhost:8000          # public URL when using ngrok
php -S localhost:8000 -t examples
```

Orders are written to `examples/var/orders/` (ignored by git).

To receive notifications and to test the popup end to end, expose the server with a tunnel and set `APP_URL` to the public URL:

```bash
ngrok http 8000
export APP_URL=https://<your-subdomain>.ngrok.app
```

## Test cards / Test kartları

Use the cards from Lidio's [test card page](https://developer.lidio.com/docs/api-documentation/74778508f967f-test-card-numbers). Some shared test cards may be temporarily locked by the bank (e.g. "max attempts exceeded"); try another bank's card in that case. The İşbank (EST) card shows a 3D simulator where you choose the result.

## Fraud review / Fraud incelemesi

In the test environment the fraud check can stay `InProcess` for a while after a successful 3D payment. The example then marks the order as `review` and shows "being reviewed"; the order becomes `paid` when Lidio sends the notification for the finished fraud check.

Test ortamında başarılı bir 3D ödemeden sonra fraud kontrolü bir süre `InProcess` kalabilir. Örnek bu durumda siparişi `review` olarak işaretler; fraud kontrolü bittiğinde Lidio'nun gönderdiği bildirimle sipariş `paid` olur.

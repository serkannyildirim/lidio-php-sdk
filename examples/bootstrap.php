<?php

/*
 * Shared setup for the examples. Configure with environment variables:
 *
 *   LIDIO_MERCHANT_CODE  merchant code (required)
 *   LIDIO_API_KEY        API key (required)
 *   LIDIO_API_PASSWORD   API password, required to verify notifications
 *   LIDIO_ENV            "test" (default) or "production"
 *   APP_URL              public base URL of this folder, e.g. https://abc.ngrok.app
 *                        (default: http://localhost:8000)
 *
 * Run:  php -S localhost:8000 -t examples
 */

declare(strict_types=1);

use Lidio\Config;
use Lidio\LidioClient;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/lib/FileOrderStore.php';

function lidio(): LidioClient
{
    static $client = null;
    if ($client === null) {
        $merchant = getenv('LIDIO_MERCHANT_CODE');
        $apiKey = getenv('LIDIO_API_KEY');
        if (!$merchant || !$apiKey) {
            http_response_code(500);
            exit('Set LIDIO_MERCHANT_CODE and LIDIO_API_KEY environment variables. See examples/README.md.');
        }

        $client = new LidioClient(new Config(
            $merchant,
            $apiKey,
            getenv('LIDIO_ENV') ?: 'test',
            getenv('LIDIO_API_PASSWORD') ?: null
        ));
    }

    return $client;
}

function app_url(string $path = ''): string
{
    return rtrim(getenv('APP_URL') ?: 'http://localhost:8000', '/') . '/' . ltrim($path, '/');
}

function orders(): FileOrderStore
{
    return new FileOrderStore(__DIR__ . '/var/orders');
}

/** Demo catalogue. Prices always come from the server, never from the browser. */
function product(): array
{
    return ['id' => 'mug-01', 'name' => 'Handmade Ceramic Mug', 'category' => 'Home', 'price' => 149.90];
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Asks Lidio for the payment status and applies it to the stored order exactly once.
 * Used by both the return page and the notification endpoint.
 *
 * @return array{state: string, message: string, order: ?array}
 *               state: paid | failed | pending | error
 */
function sync_order(string $orderId, ?string $systemTransId = null): array
{
    $store = orders();
    $order = $store->find($orderId);
    if ($order === null) {
        return ['state' => 'error', 'message' => 'Order not found.', 'order' => null];
    }
    if ($order['status'] === 'paid') {
        return ['state' => 'paid', 'message' => 'Your payment has been received.', 'order' => $order];
    }

    $status = lidio()->getHostedPaymentStatus($orderId, $systemTransId, array_filter([
        'clientIp' => $_SERVER['REMOTE_ADDR'] ?? null,
        'clientUserAgent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
    ]));

    if (!$status->isQuerySuccessful()) {
        return ['state' => 'error', 'message' => 'Could not get the payment status: ' . $status->getResult(), 'order' => $order];
    }
    if ($status->isFraudCheckPending()) {
        // The bank approved the payment; Lidio's fraud check is still running. Lidio sends a
        // notification when it finishes, and notification.php completes the order then.
        $order = $store->update($orderId, ['status' => 'review', 'systemTransId' => $status->getSystemTransId()]);

        return ['state' => 'pending', 'message' => 'Your payment was approved and is being reviewed. We will confirm your order shortly.', 'order' => $order];
    }
    if ($status->isPending()) {
        return ['state' => 'pending', 'message' => 'Your payment is not final yet. Please check again later.', 'order' => $order];
    }
    if ($status->isFailed()) {
        $order = $store->update($orderId, ['status' => 'failed', 'result' => $status->getPaymentResult()]);

        return ['state' => 'failed', 'message' => $status->getMessage(), 'order' => $order];
    }
    if ($status->isPaid() && $status->matchesOrder($orderId, (float) $order['amount'], $order['currency'])) {
        $order = $store->update($orderId, [
            'status' => 'paid',
            'systemTransId' => $status->getSystemTransId(),
            'charged' => $status->getTotalAmountProcessed(),
            'installments' => $status->getPayment() !== null ? $status->getPayment()->getInstallmentCount() : 0,
        ]);
        // Fulfil the order here (send e-mail, start shipping, ...). This block runs once per order.

        return ['state' => 'paid', 'message' => $status->getMessage(), 'order' => $order];
    }

    // Paid, but for a different amount/currency/order: never fulfil, investigate.
    error_log(sprintf('[lidio] Payment for %s does not match the stored order.', $orderId));

    return ['state' => 'error', 'message' => 'The payment does not match your order. Please contact us.', 'order' => $order];
}

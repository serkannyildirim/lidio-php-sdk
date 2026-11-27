<?php

/*
 * Return URL. Lidio redirects the customer's browser here after the payment.
 * The query string (OrderId, Result, ...) is NOT trusted; the result is confirmed with
 * GetHostedPaymentStatus inside sync_order().
 *
 * In the popup flow this page is loaded inside the iframe; it then posts the result to the
 * parent page (same origin) which closes the popup. Do not rely on cookies here: browsers may
 * block them inside third-party iframes.
 */

declare(strict_types=1);

use Lidio\Exception\LidioException;
use Lidio\HostedPayment\ReturnParameters;

require __DIR__ . '/bootstrap.php';

$params = ReturnParameters::fromArray($_GET);

if (!$params->hasOrderId()) {
    http_response_code(400);
    $result = ['state' => 'error', 'message' => 'Missing OrderId.', 'order' => null];
} else {
    try {
        $result = sync_order($params->getOrderId(), $params->getSystemTransId());
    } catch (LidioException $e) {
        error_log('[lidio] ' . $e->getMessage());
        $result = ['state' => 'error', 'message' => 'Could not reach the payment service. Your order status will be updated shortly.', 'order' => null];
    }
}

$titles = ['paid' => 'Payment successful', 'failed' => 'Payment failed', 'pending' => 'Payment pending', 'error' => 'Something went wrong'];
$charged = isset($result['order']['charged']) ? number_format((float) $result['order']['charged'], 2) . ' ' . $result['order']['currency'] : null;
$message = [
    'type' => 'lidio-result',
    'state' => $result['state'],
    'message' => $result['message'],
    'orderId' => $params->getOrderId(),
    'charged' => $result['state'] === 'paid' ? $charged : null,
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titles[$result['state']]) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body class="center">
<div class="card result <?= e($result['state']) ?>">
    <h1><?= e($titles[$result['state']]) ?></h1>
    <p><?= e($result['message']) ?></p>
    <?php if ($result['state'] === 'paid' && $charged !== null): ?>
        <p>Charged: <strong><?= e($charged) ?></strong></p>
    <?php endif; ?>
    <p><a href="index.php">Back to the cart</a></p>
</div>
<script>
    if (window.parent !== window) {
        window.parent.postMessage(<?= json_encode($message, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, window.location.origin);
    }
</script>
</body>
</html>

<?php

/*
 * Notification URL. Lidio posts here after payments and after fraud checks.
 *
 * 1. Verify the "ParametersHash" signature (needs LIDIO_API_PASSWORD).
 * 2. Confirm the result with GetHostedPaymentStatus and update the order once (sync_order()).
 * 3. Answer "OK". Tell Lidio to use "OK" as the success match string and JSON as the format.
 */

declare(strict_types=1);

use Lidio\Exception\InvalidSignatureException;
use Lidio\Exception\LidioException;
use Lidio\Notification\NotificationParser;

require __DIR__ . '/bootstrap.php';

function respond(int $status, string $body): void
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $body;
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(405, 'Method Not Allowed');
}

try {
    $notification = lidio()->notifications()->parse(
        (string) file_get_contents('php://input'),
        NotificationParser::signatureFromServer($_SERVER)
    );
} catch (InvalidSignatureException $e) {
    error_log('[lidio] Rejected notification: ' . $e->getMessage());
    respond(403, 'Invalid signature');
} catch (\LogicException $e) {
    error_log('[lidio] ' . $e->getMessage());
    respond(500, 'Not configured');
} catch (LidioException $e) {
    error_log('[lidio] ' . $e->getMessage());
    respond(400, 'Invalid body');
}

$orderId = $notification->getOrderId();
if ($orderId === null || orders()->find($orderId) === null) {
    error_log('[lidio] Notification for unknown order: ' . (string) $orderId);
    respond(200, 'OK'); // Not ours; do not make Lidio retry.
}

try {
    $result = sync_order($orderId, $notification->getSystemTransId());
} catch (LidioException $e) {
    error_log('[lidio] ' . $e->getMessage());
    respond(503, 'Retry later'); // No "OK": Lidio can retry.
}

if ($notification->isAutoCancelledByFraudControl() && ($result['order']['status'] ?? null) === 'paid') {
    // The order was paid earlier and fraud control cancelled it afterwards: stop fulfilment here.
    orders()->update($orderId, ['status' => 'cancelled', 'result' => 'FraudAutoCancelled']);
}

error_log(sprintf('[lidio] Notification %s => %s', $orderId, $result['state']));
respond($result['state'] === 'error' ? 503 : 200, $result['state'] === 'error' ? 'Retry later' : 'OK');

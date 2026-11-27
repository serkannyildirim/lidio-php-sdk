<?php

/*
 * Creates the order and starts a Lidio hosted payment.
 *
 *   POST (form)  quantity=2            -> redirects the browser to the Lidio payment page
 *   POST (JSON)  {"quantity": 2}       -> returns {"ok": true, "redirectUrl": "..."} for the popup flow
 */

declare(strict_types=1);

use Lidio\Exception\LidioException;
use Lidio\HostedPayment\Address;
use Lidio\HostedPayment\BasketItem;
use Lidio\HostedPayment\CardOptions;
use Lidio\HostedPayment\Customer;
use Lidio\HostedPayment\HostedPaymentRequest;
use Lidio\HostedPayment\ThreeDSecureMode;
use Lidio\Support\OrderId;

require __DIR__ . '/bootstrap.php';

$isJson = stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;

function fail(string $message, bool $isJson): void
{
    if ($isJson) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => $message]);
    } else {
        echo 'Payment could not be started: ' . e($message) . ' <a href="index.php">Back</a>';
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('POST only.');
}

$input = $isJson ? (json_decode((string) file_get_contents('php://input'), true) ?: []) : $_POST;
$quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
if ($quantity === false) {
    fail('Invalid quantity.', $isJson);
}

$product = product();
$amount = round($product['price'] * $quantity, 2);
$orderId = OrderId::generate('DEMO');

// 1) Store the order first, so the payment can be verified against it later.
orders()->save([
    'id' => $orderId,
    'amount' => $amount,
    'currency' => 'TRY',
    'items' => [['id' => $product['id'], 'quantity' => $quantity, 'price' => $product['price']]],
    'status' => 'pending',
    'createdAt' => date('c'),
]);

// 2) Build the request. In a real shop the customer data comes from your user/session.
$address = Address::create()
    ->setContactName('Jane Doe')
    ->setCountry('Turkey')
    ->setCity('Istanbul')
    ->setTown('Sariyer')
    ->setAddress('Example street 1')
    ->setPostalCode('34000');

$request = HostedPaymentRequest::create($orderId, $amount, 'TRY')
    ->setCustomer(Customer::create()->setId('customer-1')->setEmail('jane@example.com')->setName('Jane Doe')->setPhone('5551112233'))
    ->addBasketItem(
        BasketItem::create($product['name'], $product['price'], $quantity)
            ->setId($product['id'])
            ->setCategories($product['category'])
            ->setItemType(BasketItem::TYPE_PHYSICAL)
    )
    ->setInvoiceAddress($address)
    ->setDeliveryAddress($address)
    ->setCardOptions(
        CardOptions::create()
            ->useInstallment()
            ->setNewCardThreeDSecureMode(ThreeDSecureMode::MANDATORY)
            ->setNewCardCvvRequired()
    )
    ->setDesign(HostedPaymentRequest::VIEW_COMPACT, 4)
    ->setReturnUrl(app_url('return.php'))
    ->setNotificationUrl(app_url('notification.php'))
    ->setClient($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', $_SERVER['HTTP_USER_AGENT'] ?? null);

// 3) Start the payment.
try {
    $response = lidio()->startHostedPayment($request);
} catch (LidioException $e) {
    orders()->update($orderId, ['status' => 'failed', 'result' => get_class($e)]);
    error_log('[lidio] ' . $e->getMessage());
    fail('Payment service is not available, please try again.', $isJson);
}

if (!$response->isSuccess()) {
    orders()->update($orderId, ['status' => 'failed', 'result' => $response->getResult()]);
    fail($response->getResultMessage() ?: $response->getResult(), $isJson);
}

// 4) Send the customer to the payment page (must be opened within 5 minutes).
if ($isJson) {
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'orderId' => $orderId, 'redirectUrl' => $response->getRedirectUrl()]);
    exit;
}

header('Location: ' . $response->getRedirectUrl());

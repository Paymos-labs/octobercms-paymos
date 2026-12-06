<?php

declare(strict_types=1);

require_once __DIR__ . '/../classes/PaymosGateway.php';

use Paymos\Payments\Classes\PaymosGateway;

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $name): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  PASS: {$name}\n";
    } else {
        $failed++;
        echo "  FAIL: {$name}\n";
    }
}

// 1. Amount formatting
assertTrue(PaymosGateway::formatAmount('49.50') === '49.5', 'formats trailing zeros cleanly');
assertTrue(PaymosGateway::formatAmount('00100.00') === '100', 'strips leading and trailing zeros');
$threw = false;
try {
    PaymosGateway::formatAmount('0');
} catch (InvalidArgumentException) {
    $threw = true;
}
assertTrue($threw, 'rejects zero amount');

// 2. Credential validation
$credThrew = false;
try {
    new PaymosGateway('', 'sec', 'proj');
} catch (InvalidArgumentException) {
    $credThrew = true;
}
assertTrue($credThrew, 'rejects missing apiKey');

// 3. Invoice creation with canonical wire fields
$captured = [];
$gw = new PaymosGateway(
    'pm_test_key',
    'pm_test_secret',
    'proj_oc_1',
    'whsec_october_test',
    'https://api.paymos.io',
    function (string $method, string $url, array $headers, string $body) use (&$captured): array {
        $captured = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => json_decode($body, true)];
        return [
            'invoice_id' => 'inv_oc_123',
            'payment_url' => 'https://checkout.paymos.io/inv_oc_123',
            'status' => 'awaiting_client',
        ];
    }
);

$inv = $gw->createInvoice([
    'amount' => '29.90',
    'currency' => 'usdt',
    'external_order_id' => 'oc-order-1',
    'network' => 'trc20',
]);
assertTrue($inv['invoice_id'] === 'inv_oc_123', 'returns canonical invoice_id');
assertTrue($inv['payment_url'] === 'https://checkout.paymos.io/inv_oc_123', 'returns canonical payment_url');
assertTrue(($captured['body']['network'] ?? '') === 'TRC20', 'normalizes network to uppercase TRC20');
assertTrue(str_starts_with($captured['headers']['Authorization'] ?? '', 'Paymos pm_test_key:'), 'signs Authorization header');

// 4. Webhook HMAC-SHA256 verification (including dual-v1 rotation)
$ts = time();
$rawBody = json_encode(['event_id' => 'evt_1', 'event_type' => 'invoice.paid', 'data' => ['invoice_id' => 'inv_oc_123']]);
$sig = hash_hmac('sha256', "{$ts}.{$rawBody}", 'whsec_october_test');
$header = "t={$ts},v1=" . str_repeat('0', 64) . ",v1={$sig}";
assertTrue($gw->verifyWebhookSignature($rawBody, $header, 300, $ts), 'accepts valid dual-v1 X-Webhook-Signature');
assertTrue(!$gw->verifyWebhookSignature($rawBody . ' ', $header, 300, $ts), 'rejects tampered webhook body');
assertTrue(!$gw->verifyWebhookSignature($rawBody, $header, 300, $ts + 600), 'rejects stale webhook timestamp');

echo "\nResults: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);

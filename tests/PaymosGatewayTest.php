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
    new PaymosGateway('', 'sec', 'prj_1');
} catch (InvalidArgumentException) {
    $credThrew = true;
}
assertTrue($credThrew, 'rejects missing apiKey');

// 3. Canonical Paymos SDK conformance vectors (plugins/sdk-conformance/contract.json)
assertTrue(
    PaymosGateway::authorizationHeader(
        'pk_test_key',
        'sk_test_secret',
        '1700000000',
        'POST',
        '/v1/invoices',
        '',
        '{"amount":"10.00"}'
    ) === 'HMAC-SHA256 pk_test_key:AS+pbf8GlSGee9Oh5XhpasBpXB488AGEoqjDMx+dwak=',
    'matches canonical post_signing vector'
);
assertTrue(
    PaymosGateway::authorizationHeader(
        'pk_test_key',
        'sk_test_secret',
        '1700000000',
        'POST',
        '/v1/invoices/inv_74BPZFhr9qy9Uz2fbRkdJX/cancel',
        '',
        ''
    ) === 'HMAC-SHA256 pk_test_key:3vOr/bIyVDPQWapX33E1H5tdzAseP+orHIX0q/HNuR8=',
    'matches canonical post_empty_body_signing vector'
);
assertTrue(
    PaymosGateway::authorizationHeader(
        'pk_test_key',
        'sk_test_secret',
        '1700000000',
        'GET',
        '/v1/invoices',
        '?limit=50&project_id=prj%2Fa&status=paid&status=paid_over',
        ''
    ) === 'HMAC-SHA256 pk_test_key:O8M5GGSzzJAgj5w1jDViIWS4njJvohvnZi7+twuG+e0=',
    'matches canonical get_query_signing vector'
);

// 4. Invoice creation with canonical wire fields & headers
$captured = [];
$gw = new PaymosGateway(
    'pk_test_key',
    'sk_test_secret',
    'prj_oc_1',
    'whsec_test_secret',
    'https://api.paymos.io',
    function (string $method, string $url, array $headers, string $body) use (&$captured): array {
        $captured = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => json_decode($body, true)];
        return [
            'invoice_id' => 'inv_oc_123',
            'payment_url' => 'https://pay.paymos.io/i/inv_oc_123',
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
assertTrue($inv['payment_url'] === 'https://pay.paymos.io/i/inv_oc_123', 'returns canonical payment_url');
assertTrue(($captured['body']['network'] ?? '') === 'TRC20', 'normalizes network to uppercase TRC20');
assertTrue(str_starts_with($captured['headers']['Authorization'] ?? '', 'HMAC-SHA256 pk_test_key:'), 'signs HMAC-SHA256 Authorization header');
assertTrue(ctype_digit((string) ($captured['headers']['X-Request-Timestamp'] ?? '')), 'sends X-Request-Timestamp header');

// 5. Canonical dual-v1 webhook vector
$vecBody = '{"event_id":"evt_123","event_type":"invoice.paid","version":1,"occurred_at":1700000000,"data":{"invoice_id":"inv_123"}}';
$vecHdr = 't=1700000000,v1=ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff,v1=8f62822925c2d12af1b822edcc1e9392ce064c20d003cbbc11f131485348005b';
assertTrue($gw->verifyWebhookSignature($vecBody, $vecHdr, 300, 1700000000), 'matches canonical dual-v1 webhook vector');
assertTrue(!$gw->verifyWebhookSignature($vecBody . ' ', $vecHdr, 300, 1700000000), 'rejects tampered webhook body');
assertTrue(!$gw->verifyWebhookSignature($vecBody, $vecHdr, 300, 1700000600), 'rejects stale webhook timestamp');

echo "\nResults: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);

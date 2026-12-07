# Paymos Crypto Payments for October CMS

Official [Paymos](https://paymos.io) crypto payment gateway plugin for **October CMS**.

Accept 4 stablecoins (**USDT, USDC, USD1, DAI**) and **gold-backed XAUT** across **13 mainnet networks** for deposits (11 networks for withdrawals; NEAR and Sui are deposit-only) into a unified merchant balance per asset, with no forced conversion, no rolling reserves, and HMAC-SHA256 signed requests and webhooks.

- Website: [paymos.io](https://paymos.io)
- Documentation: [paymos.io/docs/overview](https://paymos.io/docs/overview)
- Server SDK Docs: [paymos.io/docs/server-sdks](https://paymos.io/docs/server-sdks)

## Installation

```bash
composer require paymos/payments-plugin
```

## Configuration

Open **Settings → Payments → Paymos Payments** in the October CMS backend and enter your Paymos Merchant API key (`pk_test_...` / `pk_live_...`), API secret, Project ID (`prj_...`), and Webhook signing secret (`whsec_...`).

## Usage

```php
use Paymos\Payments\Classes\PaymosGateway;
use Paymos\Payments\Models\Settings;

$gateway = new PaymosGateway(
    Settings::get('api_key'),
    Settings::get('api_secret'),
    Settings::get('project_id'),
    Settings::get('webhook_secret')
);

$invoice = $gateway->createInvoice([
    'amount' => '49.50',
    'currency' => 'USDT',
    'external_order_id' => 'order-1001',
    'network' => 'TRC20',
]);

// Redirect customer to $invoice['payment_url']
```

## License

MIT — © 2026 Paymos Labs

# Paymos Stablecoin Payments for October CMS

Official [Paymos](https://paymos.io) non-custodial stablecoin payment plugin for **October CMS**.

Accept **USDT, USDC, USD1, DAI, and gold-backed XAUT** across **13 blockchain networks** (TRON, Ethereum, Polygon, Arbitrum, Optimism, Base, BNB Smart Chain, Avalanche, Solana, TON, NEAR, Sui, Plasma) with 0% chargeback risk and HMAC-SHA256 verified webhooks.

- Website: [paymos.io](https://paymos.io)
- Documentation: [paymos.io/docs/overview](https://paymos.io/docs/overview)
- Server SDK Docs: [paymos.io/docs/server-sdks](https://paymos.io/docs/server-sdks)

## Installation

```bash
composer require paymos/oc-payments-plugin
```

## Configuration

Open **Settings → Payments → Paymos Payments** in the October CMS backend and enter your Paymos Merchant API key, API secret, Project ID, and Webhook signing secret.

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

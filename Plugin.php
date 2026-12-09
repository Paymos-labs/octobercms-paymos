<?php

declare(strict_types=1);

namespace Paymos\Payments;

use System\Classes\PluginBase;

/**
 * Official Paymos stablecoin payments plugin for October CMS.
 */
class Plugin extends PluginBase
{
    /**
     * Returns information about this plugin.
     *
     * @return array<string, string>
     */
    public function pluginDetails(): array
    {
        return [
            'name' => 'Paymos Crypto Payments',
            'description' => 'Accept stablecoins (USDT, USDC, USD1, DAI) and gold-backed XAUT across 13 mainnet networks via Paymos.',
            'author' => 'Paymos Labs',
            'icon' => 'icon-credit-card',
            'homepage' => 'https://paymos.io',
        ];
    }

    /**
     * Registers backend settings entry for Paymos credentials.
     *
     * @return array<string, array<string, mixed>>
     */
    public function registerSettings(): array
    {
        return [
            'settings' => [
                'label' => 'Paymos Payments',
                'description' => 'Configure Paymos Merchant API credentials and webhook signing secret.',
                'category' => 'Payments',
                'icon' => 'icon-credit-card',
                'class' => Models\Settings::class,
                'order' => 500,
                'keywords' => 'paymos stablecoin usdt usdc payments',
                'permissions' => ['paymos.payments.manage_settings'],
            ],
        ];
    }

    /**
     * Registers backend permissions for managing Paymos plugin settings.
     *
     * @return array<string, array<string, string>>
     */
    public function registerPermissions(): array
    {
        return [
            'paymos.payments.manage_settings' => [
                'tab' => 'Paymos Payments',
                'label' => 'Manage Paymos payment gateway settings and API credentials',
            ],
        ];
    }
}

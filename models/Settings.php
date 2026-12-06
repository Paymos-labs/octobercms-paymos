<?php

declare(strict_types=1);

namespace Paymos\Payments\Models;

use Model;

/**
 * October CMS backend settings model for Paymos credentials.
 */
class Settings extends Model
{
    /** @var array<int, string> */
    public $implement = ['System.Behaviors.SettingsModel'];

    public string $settingsCode = 'paymos_payments_settings';
    public string $settingsFields = 'fields.yaml';
}

<?php

namespace Pkp\Core\Models;

/**
 * One row of any *_settings table. Read through HasSettings, not directly.
 *
 * @property-read string $locale
 * @property-read string $setting_name
 * @property-read string|null $setting_value
 */
final class SettingRow extends Model
{
    protected $table = 'settings';
}

<?php

namespace App\Models;

use App\Support\Currency;
use Illuminate\Database\Eloquent\Model;

/**
 * Store-wide settings set by the super admin (docs/08-admin.md, part 2.12): currency (D-062),
 * tax_rate (D-072), default_commission_type and default_commission_value (D-099).
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function read(string $key, ?string $default = null): ?string
    {
        return static::query()->whereKey($key)->value('value') ?? $default;
    }

    public static function write(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        if ($key === 'currency') {
            Currency::forget();
        }
    }
}

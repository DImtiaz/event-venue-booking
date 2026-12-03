<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value venue settings, cached as one array.
 *
 * @property int $id
 * @property string $key
 * @property mixed $value
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const CACHE_KEY = 'settings.all';

    /** @var array<string, mixed> */
    public const DEFAULTS = [
        'venue_name' => 'Shapla Convention Hall',
        'venue_name_bn' => 'শাপলা কনভেনশন হল',
        'logo_path' => null,
        'address' => 'Plot 12, Road 3, Section 6, Mirpur, Dhaka 1216',
        'phone' => '01711000000',
        'vat_percent' => 0,
        'lunch_start' => '11:00',
        'lunch_end' => '16:00',
        'dinner_start' => '18:00',
        'dinner_end' => '23:00',
        'tentative_hold_days' => 3,
        'receipt_footer' => 'Advance is non-refundable within 30 days of the event. Thank you for choosing us.',
        'agreement_terms' => "An advance payment confirms the booking. The full balance is due 7 days before the event.\n"
            ."Cancellation more than 30 days before the event: the advance is refunded less a 10% service charge. Within 30 days: the advance is not refunded.\n"
            ."The guest count may be changed up to 7 days before the event. Catering is billed on the final count.\n"
            ."Events must end by the close of the booked shift. Extra time is charged per hour if the hall is free.\n"
            ."The customer is responsible for any damage to the hall, furniture or fittings during the event.\n"
            .'Outside catering is not allowed unless agreed in writing.',
    ];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** @return array<string, mixed> */
    public static function allValues(): array
    {
        /** @var array<string, mixed> $stored */
        $stored = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => static::query()->pluck('value', 'key')->all(),
        );

        return [...self::DEFAULTS, ...$stored];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::allValues()[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}

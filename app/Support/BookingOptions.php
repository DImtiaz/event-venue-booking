<?php

namespace App\Support;

use App\Enums\EventType;
use App\Enums\ShiftOption;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\Package;
use App\Models\Setting;

/** Choices offered by the booking form and filters. */
class BookingOptions
{
    /** @return array<string, mixed> */
    public static function forForm(?Booking $booking = null): array
    {
        $currentAddons = $booking?->addons->pluck('id')->all() ?? [];

        return [
            'halls' => Hall::query()
                ->where(fn ($q) => $q->where('is_active', true)->when($booking, fn ($q) => $q->orWhere('id', $booking?->hall_id)))
                ->orderBy('name')
                ->get(['id', 'name', 'capacity', 'base_rent']),
            'packages' => Package::query()
                ->where(fn ($q) => $q->where('is_active', true)->when($booking?->package_id, fn ($q) => $q->orWhere('id', $booking?->package_id)))
                ->orderBy('name')
                ->get(['id', 'name', 'price_per_guest', 'min_guests']),
            'addons' => Addon::query()
                ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $currentAddons))
                ->orderBy('name')
                ->get(['id', 'name', 'price_type', 'price']),
            ...self::shared(),
        ];
    }

    /** @return array<string, mixed> */
    public static function shared(): array
    {
        $times = self::shiftTimes();

        return [
            'shifts' => array_map(fn (ShiftOption $o): array => [
                'value' => $o->value,
                'time' => $times[$o->value],
            ], ShiftOption::cases()),
            'eventTypes' => array_map(fn (EventType $e): array => [
                'value' => $e->value,
                'label' => $e->label(),
            ], EventType::cases()),
        ];
    }

    /**
     * Shift time ranges from Settings, keyed by shift option (lunch → 11:00–16:00).
     *
     * @return array<string, string>
     */
    public static function shiftTimes(): array
    {
        $settings = Setting::allValues();

        return [
            ShiftOption::Lunch->value => "{$settings['lunch_start']}–{$settings['lunch_end']}",
            ShiftOption::Dinner->value => "{$settings['dinner_start']}–{$settings['dinner_end']}",
            ShiftOption::FullDay->value => "{$settings['lunch_start']}–{$settings['dinner_end']}",
        ];
    }
}

<?php

namespace App\Services;

use App\Enums\Shift;
use App\Models\BookingSlot;
use App\Models\Hall;
use Carbon\CarbonImmutable;

/**
 * Public view of which halls are free on a date. Says only free or booked,
 * never who booked.
 *
 * @phpstan-type HallAvailability array{id: int, name: string, slug: string, capacity: int, lunch: bool, dinner: bool, fits: bool}
 */
class AvailabilityService
{
    /**
     * @return list<HallAvailability>
     */
    public function forDate(CarbonImmutable $date, ?int $guests = null, ?int $hallId = null): array
    {
        $halls = Hall::query()
            ->where('is_active', true)
            ->when($hallId, fn ($q, int $id) => $q->whereKey($id))
            ->orderBy('capacity')
            ->get(['id', 'name', 'slug', 'capacity']);

        $taken = [];
        foreach (BookingSlot::query()
            ->whereIn('hall_id', $halls->modelKeys())
            ->whereDate('date', $date->toDateString())
            ->whereNotNull('active_key')
            ->get(['hall_id', 'shift']) as $slot) {
            $taken[$slot->hall_id][$slot->shift->value] = true;
        }

        $result = [];
        foreach ($halls as $hall) {
            $result[] = [
                'id' => $hall->id,
                'name' => $hall->name,
                'slug' => $hall->slug,
                'capacity' => $hall->capacity,
                'lunch' => ! isset($taken[$hall->id][Shift::Lunch->value]),
                'dinner' => ! isset($taken[$hall->id][Shift::Dinner->value]),
                'fits' => $guests === null || $guests <= $hall->capacity,
            ];
        }

        return $result;
    }
}

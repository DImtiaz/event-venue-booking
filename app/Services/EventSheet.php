<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ShiftOption;
use App\Models\Booking;
use App\Models\Hall;
use App\Support\BookingOptions;
use Carbon\CarbonImmutable;

/**
 * The staff sheet for one day: every live booking, grouped by hall and
 * ordered by shift. Carries no money figures.
 *
 * @phpstan-type SheetRow array{booking_no: string|null, status: string, shift: string, time: string, customer: string, phone: string, event_type: string, package: string|null, guests: int, addons: list<string>, notes: string|null}
 * @phpstan-type SheetHall array{name: string, capacity: int, rows: list<SheetRow>}
 */
class EventSheet
{
    /**
     * @return array{date: CarbonImmutable, halls: list<SheetHall>, events: int, guests: int}
     */
    public function forDate(CarbonImmutable $date): array
    {
        $times = BookingOptions::shiftTimes();

        $order = [ShiftOption::FullDay->value => 0, ShiftOption::Lunch->value => 1, ShiftOption::Dinner->value => 2];

        $bookings = Booking::query()
            ->with(['customer:id,name,phone', 'package:id,name', 'addons:id,name'])
            ->whereDate('event_date', $date->toDateString())
            ->where('status', '!=', BookingStatus::Cancelled)
            ->get()
            ->sortBy(fn (Booking $b): int => $order[$b->shift->value])
            ->groupBy('hall_id');

        $halls = [];
        $events = 0;
        $guests = 0;

        foreach (Hall::withTrashed()->whereIn('id', $bookings->keys())->orderBy('name')->get() as $hall) {
            $rows = [];

            foreach ($bookings[$hall->id] as $b) {
                $addons = [];
                foreach ($b->addons as $a) {
                    $addons[] = $a->pivot->quantity > 1 ? "{$a->name} × {$a->pivot->quantity}" : $a->name;
                }

                $rows[] = [
                    'booking_no' => $b->booking_no,
                    'status' => $b->status->value,
                    'shift' => $b->shift->label(),
                    'time' => $times[$b->shift->value] ?? '',
                    'customer' => $b->customer->name,
                    'phone' => $b->customer->phone,
                    'event_type' => $b->event_type->label(),
                    'package' => $b->package?->name,
                    'guests' => $b->guest_count,
                    'addons' => $addons,
                    'notes' => $b->notes,
                ];
                $events++;
                $guests += $b->guest_count;
            }

            $halls[] = ['name' => $hall->name, 'capacity' => $hall->capacity, 'rows' => $rows];
        }

        return ['date' => $date, 'halls' => $halls, 'events' => $events, 'guests' => $guests];
    }
}

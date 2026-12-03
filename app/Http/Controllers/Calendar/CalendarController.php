<?php

namespace App\Http\Controllers\Calendar;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Hall;
use App\Support\BookingOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Booking::class);

        return Inertia::render('calendar/index', [
            'halls' => Hall::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'shifts' => BookingOptions::shared()['shifts'],
        ]);
    }

    /** Bookings between two dates for FullCalendar; no money figures. */
    public function events(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Booking::class);

        $data = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
            'hall' => ['nullable', 'integer'],
            'cancelled' => ['nullable', 'boolean'],
        ]);

        $bookings = Booking::query()
            ->with(['customer:id,name', 'hall:id,name'])
            ->whereDate('event_date', '>=', substr($data['start'], 0, 10))
            ->whereDate('event_date', '<', substr($data['end'], 0, 10))
            ->when($data['hall'] ?? null, fn ($q, int|string $h) => $q->where('hall_id', $h))
            ->unless($request->boolean('cancelled'), fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled))
            ->orderBy('event_date')
            ->get()
            ->map(fn (Booking $b): array => [
                'id' => $b->id,
                'booking_no' => $b->booking_no,
                'date' => $b->event_date->toDateString(),
                'shift' => $b->shift->value,
                'status' => $b->status->value,
                'event_type' => $b->event_type->value,
                'hall' => $b->hall->name,
                'customer' => $b->customer->name,
                'guest_count' => $b->guest_count,
            ]);

        return response()->json($bookings);
    }
}

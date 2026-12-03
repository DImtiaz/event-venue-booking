<?php

namespace App\Http\Controllers\Bookings;

use App\Enums\ShiftOption;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\SlotLocker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Live price breakdown and slot availability for the booking form. */
class BookingQuoteController extends Controller
{
    public function __invoke(Request $request, BookingService $service, SlotLocker $slots): JsonResponse
    {
        $data = $request->validate([
            'booking' => ['nullable', 'integer'],
            'hall_id' => ['required', 'integer', 'exists:halls,id'],
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'shift' => ['required', Rule::enum(ShiftOption::class)],
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'guest_count' => ['required', 'integer', 'min:0', 'max:5000'],
            'addons' => ['array'],
            'addons.*.id' => ['required', 'integer'],
            'addons.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'discount' => ['nullable', 'integer', 'min:0'],
        ]);

        $existing = isset($data['booking']) ? Booking::query()->whereKey((int) $data['booking'])->first() : null;

        /** @var list<array{id: int, quantity?: int}> $addons */
        $addons = array_values($data['addons'] ?? []);

        $breakdown = $service->quote([
            'hall_id' => (int) $data['hall_id'],
            'shift' => $data['shift'],
            'package_id' => isset($data['package_id']) ? (int) $data['package_id'] : null,
            'guest_count' => (int) $data['guest_count'],
            'addons' => $addons,
            'discount' => (int) ($data['discount'] ?? 0),
        ], $existing);

        return response()->json([
            'breakdown' => $breakdown,
            'availability' => isset($data['event_date'])
                ? $slots->dayAvailability((int) $data['hall_id'], $data['event_date'], $existing?->id)
                : null,
        ]);
    }
}

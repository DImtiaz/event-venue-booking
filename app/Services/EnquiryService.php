<?php

namespace App\Services;

use App\Enums\EnquiryStatus;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\Hall;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Public enquiries and turning them into tentative bookings. */
class EnquiryService
{
    public function __construct(private readonly BookingService $bookings) {}

    /** @param array{name: string, phone: string, event_date: string, shift: string, hall_id: int|null, guest_count: int, event_type: string, message: string|null} $data */
    public function submit(array $data): Enquiry
    {
        return Enquiry::create([...$data, 'status' => EnquiryStatus::New]);
    }

    /**
     * Creates a tentative booking from the enquiry. The hall may be chosen at
     * conversion time when the enquirer left it open.
     */
    public function convert(Enquiry $enquiry, User $by, ?int $hallId = null): Booking
    {
        if ($enquiry->status !== EnquiryStatus::New) {
            throw ValidationException::withMessages(['enquiry' => __('Only new enquiries can be converted.')]);
        }

        $hallId ??= $enquiry->hall_id;

        if ($hallId === null) {
            throw ValidationException::withMessages(['hall_id' => __('Choose a hall for this booking.')]);
        }

        $hall = Hall::query()->where('is_active', true)->find($hallId);

        if ($hall === null) {
            throw ValidationException::withMessages(['hall_id' => __('That hall is not available for booking.')]);
        }

        if ($enquiry->event_date->isBefore(today())) {
            throw ValidationException::withMessages(['enquiry' => __('The event date has already passed.')]);
        }

        if ($enquiry->guest_count > $hall->capacity) {
            throw ValidationException::withMessages(['hall_id' => __(':hall seats :capacity, fewer than the :guests guests asked for.', [
                'hall' => $hall->name, 'capacity' => $hall->capacity, 'guests' => $enquiry->guest_count,
            ])]);
        }

        return DB::transaction(function () use ($enquiry, $by, $hall): Booking {
            $booking = $this->bookings->create([
                'customer' => ['phone' => $enquiry->phone, 'name' => $enquiry->name],
                'hall_id' => $hall->id,
                'event_date' => $enquiry->event_date->toDateString(),
                'shift' => $enquiry->shift->value,
                'event_type' => $enquiry->event_type->value,
                'package_id' => null,
                'guest_count' => $enquiry->guest_count,
                'addons' => [],
                'discount' => 0,
                'notes' => $enquiry->message,
            ], $by);

            $enquiry->update(['status' => EnquiryStatus::Converted, 'booking_id' => $booking->id, 'hall_id' => $hall->id]);

            ActivityLog::create([
                'user_id' => $by->id,
                'action' => 'enquiry_converted',
                'subject_type' => $booking->getMorphClass(),
                'subject_id' => $booking->id,
                'description' => "Converted enquiry from {$enquiry->name} into booking {$booking->booking_no}",
            ]);

            return $booking;
        });
    }

    public function close(Enquiry $enquiry): void
    {
        if ($enquiry->status === EnquiryStatus::Converted) {
            throw ValidationException::withMessages(['enquiry' => __('A converted enquiry cannot be closed.')]);
        }

        $enquiry->update(['status' => EnquiryStatus::Closed]);
    }

    public function reopen(Enquiry $enquiry): void
    {
        if ($enquiry->status === EnquiryStatus::Closed) {
            $enquiry->update(['status' => EnquiryStatus::New]);
        }
    }
}

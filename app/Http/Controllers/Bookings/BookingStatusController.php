<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bookings\CancelBookingRequest;
use App\Models\Booking;
use App\Services\BookingStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingStatusController extends Controller
{
    public function __construct(private readonly BookingStatusService $status) {}

    public function confirm(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('changeStatus', $booking);

        $this->status->confirm($booking, $request->user());
        $this->toast(__('Booking :no confirmed.', ['no' => $booking->booking_no]));

        return back();
    }

    public function complete(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('changeStatus', $booking);

        $this->status->complete($booking, $request->user());
        $this->toast(__('Booking :no marked as completed.', ['no' => $booking->booking_no]));

        return back();
    }

    public function cancel(CancelBookingRequest $request, Booking $booking): RedirectResponse
    {
        $this->authorize('changeStatus', $booking);

        $this->status->cancel(
            $booking,
            $request->user(),
            $request->string('reason')->trim()->toString(),
            $request->integer('refund_amount'),
        );
        $this->toast(__('Booking :no cancelled. The slot is free again.', ['no' => $booking->booking_no]));

        return back();
    }
}

<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Pdf\PdfRenderer;
use App\Support\AmountInWords;
use App\Support\BookingOptions;
use Symfony\Component\HttpFoundation\Response;

class BookingAgreementController extends Controller
{
    public function __invoke(Booking $booking, PdfRenderer $pdf): Response
    {
        $this->authorize('view', $booking);

        $booking->load(['customer', 'hall', 'package', 'creator:id,name', 'payments' => fn ($q) => $q->orderBy('paid_on')->orderBy('id'), 'installments']);

        $paid = (int) $booking->payments->sum('amount');

        return $pdf->inline('pdf.agreement', [
            'title' => "Booking agreement {$booking->booking_no}",
            'booking' => $booking,
            'breakdown' => $booking->price_breakdown,
            'shift' => $booking->shift->label(),
            'shiftTime' => BookingOptions::shiftTimes()[$booking->shift->value],
            'eventType' => $booking->event_type->label(),
            'paid' => $paid,
            'due' => max(0, $booking->total - $paid),
            'totalInWords' => AmountInWords::taka($booking->total),
        ], "Agreement-{$booking->booking_no}.pdf");
    }
}

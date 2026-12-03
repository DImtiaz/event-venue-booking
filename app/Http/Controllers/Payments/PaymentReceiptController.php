<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Pdf\PdfRenderer;
use App\Services\PaymentService;
use App\Support\AmountInWords;
use Symfony\Component\HttpFoundation\Response;

class PaymentReceiptController extends Controller
{
    public function __invoke(Payment $payment, PdfRenderer $pdf, PaymentService $payments): Response
    {
        $this->authorize('view', $payment);

        $payment->load(['booking.customer', 'booking.hall', 'receiver:id,name']);
        $booking = $payment->booking;

        return $pdf->inline('pdf.receipt', [
            'title' => "Money receipt {$payment->receipt_no}",
            'payment' => $payment,
            'booking' => $booking,
            'inWords' => AmountInWords::taka($payment->amount),
            'paidToDate' => $payments->paidUpTo($payment),
            'method' => $payment->method->label(),
            'shift' => $booking->shift->label(),
            'eventType' => $booking->event_type->label(),
        ], "{$payment->receipt_no}.pdf", 'A5-L');
    }
}

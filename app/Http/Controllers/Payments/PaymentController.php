<?php

namespace App\Http\Controllers\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\PaymentRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingStatusService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Payment::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = Payment::query()
            ->when($filters['q'] ?? null, function ($query, string $q) {
                $query->where(fn ($w) => $w
                    ->where('receipt_no', 'like', "%{$q}%")
                    ->orWhere('transaction_ref', 'like', "%{$q}%")
                    ->orWhereHas('booking', fn ($b) => $b->withTrashed()
                        ->where('booking_no', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('phone', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"))));
            })
            ->when($filters['method'] ?? null, fn ($q, string $m) => $q->where('method', $m))
            ->when($filters['from'] ?? null, fn ($q, string $d) => $q->whereDate('paid_on', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, string $d) => $q->whereDate('paid_on', '<=', $d));

        $user = $request->user();

        // Money totals are for admins only.
        $summary = $user->can('view-revenue')
            ? ['total' => (int) (clone $query)->sum('amount'), 'count' => (clone $query)->count()]
            : null;

        $payments = $query
            ->with(['booking' => fn ($q) => $q->withTrashed()->select('id', 'booking_no', 'customer_id'), 'booking.customer:id,name,phone', 'receiver:id,name'])
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Payment $p): array => [
                'id' => $p->id,
                'receipt_no' => $p->receipt_no,
                'paid_on' => $p->paid_on->toDateString(),
                'amount' => $p->amount,
                'method' => $p->method->value,
                'transaction_ref' => $p->transaction_ref,
                'booking' => ['id' => $p->booking->id, 'booking_no' => $p->booking->booking_no],
                'customer' => $p->booking->customer->name,
                'received_by' => $p->receiver?->name,
            ]);

        return Inertia::render('payments/index', [
            'payments' => $payments,
            'summary' => $summary,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'method' => $filters['method'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
        ]);
    }

    public function store(PaymentRequest $request, Booking $booking, BookingStatusService $status): RedirectResponse
    {
        $this->authorize('view', $booking);

        $payment = $this->payments->record($booking, $request->paymentData(), $request->user());

        if ($request->boolean('confirm_booking') && $booking->status === BookingStatus::Tentative) {
            $status->confirm($booking, $request->user());
            $this->toast(__('Payment :no recorded and booking confirmed.', ['no' => $payment->receipt_no]));
        } else {
            $this->toast(__('Payment :no recorded.', ['no' => $payment->receipt_no]));
        }

        return to_route('bookings.show', $booking);
    }

    public function update(PaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $payment);

        $this->payments->update($payment, $request->paymentData(), $request->user());
        $this->toast(__('Payment :no updated.', ['no' => $payment->receipt_no]));

        return to_route('bookings.show', $payment->booking_id);
    }

    public function destroy(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorize('delete', $payment);

        $this->payments->delete($payment, $request->user());
        $this->toast(__('Payment :no deleted.', ['no' => $payment->receipt_no]));

        return to_route('bookings.show', $payment->booking_id);
    }
}

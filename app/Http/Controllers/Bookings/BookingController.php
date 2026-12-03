<?php

namespace App\Http\Controllers\Bookings;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Bookings\BookingRequest;
use App\Models\Booking;
use App\Models\Hall;
use App\Services\BookingService;
use App\Services\BookingStatusService;
use App\Support\BookingOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Booking::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
            'hall' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $bookings = Booking::query()
            ->with(['customer:id,name,phone', 'hall:id,name'])
            ->withSum('payments', 'amount')
            ->when($filters['q'] ?? null, function ($query, string $q) {
                $query->where(fn ($w) => $w
                    ->where('booking_no', 'like', "%{$q}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('phone', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%")));
            })
            ->when($filters['status'] ?? null, fn ($q, string $s) => $q->where('status', $s))
            ->when($filters['hall'] ?? null, fn ($q, int|string $h) => $q->where('hall_id', $h))
            ->when($filters['from'] ?? null, fn ($q, string $d) => $q->whereDate('event_date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, string $d) => $q->whereDate('event_date', '<=', $d))
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Booking $b): array => [
                'id' => $b->id,
                'booking_no' => $b->booking_no,
                'event_date' => $b->event_date->toDateString(),
                'shift' => $b->shift->value,
                'event_type' => $b->event_type->value,
                'guest_count' => $b->guest_count,
                'status' => $b->status->value,
                'hall' => $b->hall->name,
                'customer' => ['name' => $b->customer->name, 'phone' => $b->customer->phone],
                'total' => $b->total,
                'due' => $b->dueAmount(),
                'can_edit' => $b->status->holdsSlot(),
            ]);

        return Inertia::render('bookings/index', [
            'bookings' => $bookings,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'status' => $filters['status'] ?? '',
                'hall' => isset($filters['hall']) ? (string) $filters['hall'] : '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'halls' => Hall::withTrashed()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Booking::class);

        $prefill = $request->validate([
            'hall_id' => ['nullable', 'integer'],
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'shift' => ['nullable', 'string'],
        ]);

        return Inertia::render('bookings/form', [
            'booking' => null,
            'prefill' => $prefill,
            ...BookingOptions::forForm(),
        ]);
    }

    public function store(BookingRequest $request, BookingService $service): RedirectResponse
    {
        $this->authorize('create', Booking::class);

        $booking = $service->create($request->bookingData(), $request->user());

        $this->toast(__('Booking :no saved as tentative.', ['no' => $booking->booking_no]));

        return to_route('bookings.show', $booking);
    }

    public function edit(Booking $booking): Response|RedirectResponse
    {
        if (! $booking->status->holdsSlot()) {
            $this->toast(__('Only tentative or confirmed bookings can be edited.'), 'error');

            return to_route('bookings.show', $booking);
        }

        $this->authorize('update', $booking);

        $booking->load(['customer', 'addons']);

        return Inertia::render('bookings/form', [
            'booking' => [
                'id' => $booking->id,
                'booking_no' => $booking->booking_no,
                'status' => $booking->status->value,
                'customer' => $booking->customer->only(['phone', 'name', 'alt_phone', 'address', 'nid']),
                'hall_id' => $booking->hall_id,
                'event_date' => $booking->event_date->toDateString(),
                'shift' => $booking->shift->value,
                'event_type' => $booking->event_type->value,
                'package_id' => $booking->package_id,
                'guest_count' => $booking->guest_count,
                'addons' => $booking->addons->map(fn ($a): array => ['id' => $a->id, 'quantity' => $a->pivot->quantity])->values(),
                'discount' => $booking->discount,
                'notes' => $booking->notes,
            ],
            'prefill' => [],
            ...BookingOptions::forForm($booking),
        ]);
    }

    public function update(BookingRequest $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $this->authorize('update', $booking);

        $service->update($booking, $request->bookingData(), $request->user());

        $this->toast(__('Booking :no updated.', ['no' => $booking->booking_no]));

        return to_route('bookings.show', $booking);
    }

    public function show(Request $request, Booking $booking): Response
    {
        $this->authorize('view', $booking);

        $booking->load([
            'customer', 'hall:id,name', 'package:id,name', 'creator:id,name', 'addons',
            'payments' => fn ($q) => $q->with('receiver:id,name')->orderBy('paid_on')->orderBy('id'),
            'installments',
        ]);

        $user = $request->user();
        $paid = (int) $booking->payments->sum('amount');
        $status = $booking->status;

        return Inertia::render('bookings/show', [
            'booking' => [
                'id' => $booking->id,
                'booking_no' => $booking->booking_no,
                'status' => $status->value,
                'event_date' => $booking->event_date->toDateString(),
                'shift' => $booking->shift->value,
                'event_type' => $booking->event_type->value,
                'guest_count' => $booking->guest_count,
                'hall' => $booking->hall->name,
                'package' => $booking->package?->name,
                'notes' => $booking->notes,
                'customer' => $booking->customer->only(['id', 'name', 'phone', 'alt_phone', 'address']),
                'breakdown' => $booking->price_breakdown,
                'total' => $booking->total,
                'paid' => $paid,
                'due' => max(0, $booking->total - $paid),
                'tentative_expires_at' => $booking->tentative_expires_at?->toIso8601String(),
                'cancel_reason' => $booking->cancel_reason,
                'refund_amount' => $booking->refund_amount,
                'created_by' => $booking->creator?->name,
            ],
            'payments' => $booking->payments->map(fn ($p): array => [
                'id' => $p->id,
                'receipt_no' => $p->receipt_no,
                'amount' => $p->amount,
                'method' => $p->method->value,
                'transaction_ref' => $p->transaction_ref,
                'paid_on' => $p->paid_on->toDateString(),
                'received_by' => $p->receiver?->name,
                'note' => $p->note,
                'can_edit' => $user->can('update', $p),
                'can_delete' => $user->can('delete', $p),
            ])->values(),
            'installments' => $booking->installments->map(fn ($i): array => [
                'id' => $i->id,
                'due_date' => $i->due_date->toDateString(),
                'amount' => $i->amount,
                'note' => $i->note,
                'overdue' => $status->holdsSlot() && $i->due_date->isBefore(today()) && $paid < $booking->installments->where('due_date', '<=', $i->due_date)->sum('amount'),
            ])->values(),
            'timeline' => $this->timeline($booking),
            'can' => [
                'edit' => $user->can('update', $booking),
                'confirm' => $status === BookingStatus::Tentative,
                'complete' => $status === BookingStatus::Confirmed && ! $booking->event_date->isAfter(today()),
                'cancel' => $status->holdsSlot(),
                'delete' => $user->can('delete', $booking),
                'add_payment' => $status !== BookingStatus::Cancelled,
                'plan_installments' => $user->can('update', $booking),
            ],
        ]);
    }

    public function destroy(Request $request, Booking $booking, BookingStatusService $status): RedirectResponse
    {
        $this->authorize('delete', $booking);

        $status->delete($booking, $request->user());
        $this->toast(__('Booking :no deleted.', ['no' => $booking->booking_no]));

        return to_route('bookings.index');
    }

    /**
     * Key moments of a booking, oldest first.
     *
     * @return list<array{type: string, at: string, by: string|null, amount?: int, detail?: string|null}>
     */
    private function timeline(Booking $booking): array
    {
        $created = $booking->created_at ?? now();
        $events = [['type' => 'created', 'at' => $created->toIso8601String(), 'by' => $booking->creator?->name]];

        foreach ($booking->payments as $payment) {
            // paid_on is a date; a same-day payment still comes after the booking was made.
            $at = $payment->paid_on->max($created);
            $events[] = ['type' => 'payment', 'at' => $at->toIso8601String(), 'by' => $payment->receiver?->name, 'amount' => $payment->amount];
        }

        foreach (['confirmed' => $booking->confirmed_at, 'completed' => $booking->completed_at] as $type => $at) {
            if ($at !== null) {
                $events[] = ['type' => $type, 'at' => $at->toIso8601String(), 'by' => null];
            }
        }

        if ($booking->cancelled_at !== null) {
            $events[] = ['type' => 'cancelled', 'at' => $booking->cancelled_at->toIso8601String(), 'by' => null, 'detail' => $booking->cancel_reason];
        }

        usort($events, fn (array $a, array $b): int => strcmp($a['at'], $b['at']));

        return $events;
    }
}

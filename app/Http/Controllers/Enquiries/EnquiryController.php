<?php

namespace App\Http\Controllers\Enquiries;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Hall;
use App\Services\EnquiryService;
use App\Services\SlotLocker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EnquiryController extends Controller
{
    public function __construct(private readonly EnquiryService $enquiries) {}

    public function index(Request $request, SlotLocker $slots): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(EnquiryStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? EnquiryStatus::New->value;

        $enquiries = Enquiry::query()
            ->with(['hall:id,name', 'booking:id,booking_no'])
            ->where('status', $status)
            ->when($filters['q'] ?? null, fn ($q, string $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->orderBy($status === EnquiryStatus::New->value ? 'created_at' : 'updated_at', 'desc')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Enquiry $e): array => [
                'id' => $e->id,
                'name' => $e->name,
                'phone' => $e->phone,
                'event_date' => $e->event_date->toDateString(),
                'shift' => $e->shift->value,
                'event_type' => $e->event_type->value,
                'guest_count' => $e->guest_count,
                'message' => $e->message,
                'status' => $e->status->value,
                'hall' => $e->hall ? ['id' => $e->hall->id, 'name' => $e->hall->name] : null,
                'booking' => $e->booking ? ['id' => $e->booking->id, 'booking_no' => $e->booking->booking_no] : null,
                'received_at' => $e->created_at?->toIso8601String(),
                'past' => $e->event_date->isBefore(today()),
                // Whether the asked-for slot is still open, for new enquiries with a hall.
                'slot_free' => $e->status === EnquiryStatus::New && $e->hall_id !== null
                    ? $slots->takenShifts($e->hall_id, $e->event_date, $e->shift) === []
                    : null,
            ]);

        return Inertia::render('enquiries/index', [
            'enquiries' => $enquiries,
            'filters' => ['status' => $status, 'q' => $filters['q'] ?? ''],
            'counts' => [
                'new' => Enquiry::where('status', EnquiryStatus::New)->count(),
            ],
            'halls' => Hall::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'capacity']),
        ]);
    }

    public function convert(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate(['hall_id' => ['nullable', 'integer']]);

        $booking = $this->enquiries->convert($enquiry, $request->user(), isset($data['hall_id']) ? (int) $data['hall_id'] : null);
        $this->toast(__('Enquiry converted into tentative booking :no.', ['no' => $booking->booking_no]));

        return to_route('bookings.show', $booking);
    }

    public function close(Enquiry $enquiry): RedirectResponse
    {
        $this->enquiries->close($enquiry);
        $this->toast(__('Enquiry closed.'));

        return back();
    }

    public function reopen(Enquiry $enquiry): RedirectResponse
    {
        $this->enquiries->reopen($enquiry);
        $this->toast(__('Enquiry reopened.'));

        return back();
    }
}

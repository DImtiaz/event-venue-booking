<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Admin reports. Every report has the same shape (columns, rows, totals) so
 * the page, the CSV and the PDF render from one source.
 *
 * @phpstan-type Column array{key: string, label: string, type: 'text'|'date'|'number'|'money'|'percent'}
 * @phpstan-type Report array{type: string, title: string, columns: list<Column>, rows: list<array<string, mixed>>, totals: array<string, int|float|string>|null}
 */
class ReportService
{
    public const TYPES = ['bookings', 'revenue-month', 'revenue-hall', 'dues', 'occupancy'];

    public function __construct(private readonly DashboardService $dashboard) {}

    /** @return Report */
    public function build(string $type, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return match ($type) {
            'bookings' => $this->bookings($from, $to),
            'revenue-month' => $this->revenueByMonth($from, $to),
            'revenue-hall' => $this->revenueByHall($from, $to),
            'dues' => $this->dues($from, $to),
            'occupancy' => $this->occupancy($from, $to),
            default => throw new \InvalidArgumentException("Unknown report [{$type}]."),
        };
    }

    /** @return Report */
    private function bookings(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $bookings = Booking::query()
            ->with(['customer:id,name,phone', 'hall:id,name'])
            ->withSum('payments', 'amount')
            ->whereDate('event_date', '>=', $from->toDateString())
            ->whereDate('event_date', '<=', $to->toDateString())
            ->orderBy('event_date')
            ->orderBy('hall_id')
            ->get();

        $rows = [];
        foreach ($bookings as $b) {
            $cancelled = $b->status === BookingStatus::Cancelled;
            $rows[] = [
                'booking_no' => $b->booking_no,
                'event_date' => $b->event_date->toDateString(),
                'shift' => $b->shift->label(),
                'hall' => $b->hall->name,
                'customer' => $b->customer->name,
                'phone' => $b->customer->phone,
                'guests' => $b->guest_count,
                'status' => ucfirst($b->status->value),
                'total' => $cancelled ? 0 : $b->total,
                'paid' => $b->paidAmount(),
                'due' => $cancelled ? 0 : $b->dueAmount(),
            ];
        }

        return [
            'type' => 'bookings',
            'title' => 'Bookings',
            'columns' => [
                ['key' => 'booking_no', 'label' => 'Booking no', 'type' => 'text'],
                ['key' => 'event_date', 'label' => 'Event date', 'type' => 'date'],
                ['key' => 'shift', 'label' => 'Shift', 'type' => 'text'],
                ['key' => 'hall', 'label' => 'Hall', 'type' => 'text'],
                ['key' => 'customer', 'label' => 'Customer', 'type' => 'text'],
                ['key' => 'phone', 'label' => 'Phone', 'type' => 'text'],
                ['key' => 'guests', 'label' => 'Guests', 'type' => 'number'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'text'],
                ['key' => 'total', 'label' => 'Total', 'type' => 'money'],
                ['key' => 'paid', 'label' => 'Paid', 'type' => 'money'],
                ['key' => 'due', 'label' => 'Due', 'type' => 'money'],
            ],
            'rows' => $rows,
            'totals' => [
                'booking_no' => trans_choice(':count booking|:count bookings', count($rows), [], 'en'),
                'guests' => array_sum(array_column($rows, 'guests')),
                'total' => array_sum(array_column($rows, 'total')),
                'paid' => array_sum(array_column($rows, 'paid')),
                'due' => array_sum(array_column($rows, 'due')),
            ],
        ];
    }

    /** @return Report */
    private function revenueByMonth(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = [];
        $month = $from->startOfMonth();

        while ($month->lessThanOrEqualTo($to)) {
            $start = $month->max($from);
            $end = $month->endOfMonth()->min($to);
            $payments = $this->payments($start, $end);

            $rows[] = [
                'month' => $month->format('F Y'),
                'payments' => (clone $payments)->count(),
                'revenue' => (int) $payments->sum('amount'),
            ];
            $month = $month->addMonthNoOverflow();
        }

        return [
            'type' => 'revenue-month',
            'title' => 'Revenue by month',
            'columns' => [
                ['key' => 'month', 'label' => 'Month', 'type' => 'text'],
                ['key' => 'payments', 'label' => 'Payments', 'type' => 'number'],
                ['key' => 'revenue', 'label' => 'Revenue', 'type' => 'money'],
            ],
            'rows' => $rows,
            'totals' => [
                'month' => 'Total',
                'payments' => array_sum(array_column($rows, 'payments')),
                'revenue' => array_sum(array_column($rows, 'revenue')),
            ],
        ];
    }

    /** @return Report */
    private function revenueByHall(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $sums = $this->payments($from, $to)
            ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->groupBy('bookings.hall_id')
            ->selectRaw('bookings.hall_id as hall_id, count(*) as payments, sum(payments.amount) as revenue')
            ->get()
            ->keyBy('hall_id');

        $rows = [];
        foreach (Hall::withTrashed()->orderBy('name')->get(['id', 'name']) as $hall) {
            $sum = $sums->get($hall->id);
            if ($sum === null && $hall->trashed()) {
                continue;
            }
            $rows[] = [
                'hall' => $hall->name,
                'payments' => (int) ($sum?->getAttribute('payments') ?? 0),
                'revenue' => (int) ($sum?->getAttribute('revenue') ?? 0),
            ];
        }

        $total = array_sum(array_column($rows, 'revenue'));
        foreach ($rows as &$row) {
            $row['share'] = $total > 0 ? round($row['revenue'] / $total * 100, 1) : 0.0;
        }
        unset($row);

        return [
            'type' => 'revenue-hall',
            'title' => 'Revenue by hall',
            'columns' => [
                ['key' => 'hall', 'label' => 'Hall', 'type' => 'text'],
                ['key' => 'payments', 'label' => 'Payments', 'type' => 'number'],
                ['key' => 'revenue', 'label' => 'Revenue', 'type' => 'money'],
                ['key' => 'share', 'label' => 'Share', 'type' => 'percent'],
            ],
            'rows' => $rows,
            'totals' => [
                'hall' => 'Total',
                'payments' => array_sum(array_column($rows, 'payments')),
                'revenue' => $total,
            ],
        ];
    }

    /**
     * Confirmed and completed bookings in the range that still owe money.
     *
     * @return Report
     */
    private function dues(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $overdue = collect($this->dashboard->overdue(CarbonImmutable::today()))->keyBy('id');

        $bookings = Booking::query()
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Completed])
            ->whereDate('event_date', '>=', $from->toDateString())
            ->whereDate('event_date', '<=', $to->toDateString())
            ->with(['customer:id,name,phone', 'hall:id,name'])
            ->withSum('payments', 'amount')
            ->orderBy('event_date')
            ->get()
            ->filter(fn (Booking $b): bool => $b->dueAmount() > 0);

        $rows = [];
        foreach ($bookings as $b) {
            $rows[] = [
                'booking_no' => $b->booking_no,
                'event_date' => $b->event_date->toDateString(),
                'hall' => $b->hall->name,
                'customer' => $b->customer->name,
                'phone' => $b->customer->phone,
                'status' => ucfirst($b->status->value),
                'total' => $b->total,
                'paid' => $b->paidAmount(),
                'due' => $b->dueAmount(),
                'overdue' => $overdue->has($b->id) ? 'Overdue' : '',
            ];
        }

        return [
            'type' => 'dues',
            'title' => 'Dues',
            'columns' => [
                ['key' => 'booking_no', 'label' => 'Booking no', 'type' => 'text'],
                ['key' => 'event_date', 'label' => 'Event date', 'type' => 'date'],
                ['key' => 'hall', 'label' => 'Hall', 'type' => 'text'],
                ['key' => 'customer', 'label' => 'Customer', 'type' => 'text'],
                ['key' => 'phone', 'label' => 'Phone', 'type' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'text'],
                ['key' => 'total', 'label' => 'Total', 'type' => 'money'],
                ['key' => 'paid', 'label' => 'Paid', 'type' => 'money'],
                ['key' => 'due', 'label' => 'Due', 'type' => 'money'],
                ['key' => 'overdue', 'label' => 'Overdue', 'type' => 'text'],
            ],
            'rows' => $rows,
            'totals' => [
                'booking_no' => trans_choice(':count booking|:count bookings', count($rows), [], 'en'),
                'total' => array_sum(array_column($rows, 'total')),
                'paid' => array_sum(array_column($rows, 'paid')),
                'due' => array_sum(array_column($rows, 'due')),
            ],
        ];
    }

    /**
     * Booked share of each hall's lunch and dinner shifts in the range.
     *
     * @return Report
     */
    private function occupancy(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $days = (int) $from->diffInDays($to) + 1;
        $rows = [];

        foreach (Hall::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']) as $hall) {
            $booked = $this->dashboard->bookedShifts($hall->id, $from, $to);
            $available = $days * 2;
            $rows[] = [
                'hall' => $hall->name,
                'booked' => $booked,
                'available' => $available,
                'occupancy' => round($booked / $available * 100, 1),
            ];
        }

        $booked = array_sum(array_column($rows, 'booked'));
        $available = array_sum(array_column($rows, 'available'));

        return [
            'type' => 'occupancy',
            'title' => 'Occupancy',
            'columns' => [
                ['key' => 'hall', 'label' => 'Hall', 'type' => 'text'],
                ['key' => 'booked', 'label' => 'Booked shifts', 'type' => 'number'],
                ['key' => 'available', 'label' => 'Available shifts', 'type' => 'number'],
                ['key' => 'occupancy', 'label' => 'Occupancy', 'type' => 'percent'],
            ],
            'rows' => $rows,
            'totals' => [
                'hall' => 'All halls',
                'booked' => $booked,
                'available' => $available,
                'occupancy' => $available > 0 ? round($booked / $available * 100, 1) : 0.0,
            ],
        ];
    }

    /** @return Builder<Payment> */
    private function payments(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Payment::query()
            ->whereDate('payments.paid_on', '>=', $from->toDateString())
            ->whereDate('payments.paid_on', '<=', $to->toDateString());
    }
}

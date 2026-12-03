<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\EnquiryStatus;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Enquiry;
use App\Models\Hall;
use App\Models\Installment;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Figures for the dashboard. operations() is safe for every staff member;
 * revenue() holds the money totals and must only be sent to admins.
 */
class DashboardService
{
    /** How far ahead "upcoming" looks, in days. */
    public const UPCOMING_DAYS = 14;

    /**
     * @return array{
     *     today: list<array<string, mixed>>,
     *     upcoming: list<array<string, mixed>>,
     *     expiring: list<array<string, mixed>>,
     *     overdue: list<array<string, mixed>>,
     *     enquiries: list<array<string, mixed>>,
     *     counts: array{today: int, upcoming: int, expiring: int, overdue: int, enquiries: int}
     * }
     */
    public function operations(CarbonImmutable $today): array
    {
        $events = fn (): Builder => Booking::query()
            ->active()
            ->with(['customer:id,name,phone', 'hall:id,name']);

        $today_ = $this->eventRows($events()->whereDate('event_date', $today->toDateString())->orderBy('hall_id')->get());

        $upcoming = $events()
            ->whereDate('event_date', '>', $today->toDateString())
            ->whereDate('event_date', '<=', $today->addDays(self::UPCOMING_DAYS)->toDateString())
            ->orderBy('event_date')
            ->orderBy('hall_id')
            ->get();

        $expiring = Booking::query()
            ->where('status', BookingStatus::Tentative)
            ->whereNotNull('tentative_expires_at')
            ->where('tentative_expires_at', '<=', $today->addDays(2)->endOfDay())
            ->with(['customer:id,name,phone', 'hall:id,name'])
            ->orderBy('tentative_expires_at')
            ->get();

        $overdue = $this->overdue($today);

        $enquiries = Enquiry::query()
            ->where('status', EnquiryStatus::New)
            ->with('hall:id,name')
            ->latest()
            ->get();

        return [
            'today' => $today_,
            'upcoming' => $this->eventRows($upcoming->take(8)),
            'expiring' => array_values($expiring->take(6)->values()->map(fn (Booking $b): array => [
                ...$this->eventRow($b),
                'expires_at' => $b->tentative_expires_at?->toIso8601String(),
            ])->all()),
            'overdue' => array_slice($overdue, 0, 6),
            'enquiries' => array_values($enquiries->take(5)->values()->map(fn (Enquiry $e): array => [
                'id' => $e->id,
                'name' => $e->name,
                'phone' => $e->phone,
                'event_date' => $e->event_date->toDateString(),
                'shift' => $e->shift->value,
                'hall' => $e->hall?->name,
                'guest_count' => $e->guest_count,
            ])->all()),
            'counts' => [
                'today' => count($today_),
                'upcoming' => $upcoming->count(),
                'expiring' => $expiring->count(),
                'overdue' => count($overdue),
                'enquiries' => $enquiries->count(),
            ],
        ];
    }

    /**
     * Money figures for admins: this month's takings, booked vs free shifts
     * this month and six months of revenue.
     *
     * @return array{
     *     month_revenue: int,
     *     previous_month_revenue: int,
     *     shifts: array{booked: int, free: int},
     *     chart: list<array{month: string, revenue: int}>
     * }
     */
    public function revenue(CarbonImmutable $today): array
    {
        $start = $today->startOfMonth();

        $chart = [];
        for ($n = 5; $n >= 0; $n--) {
            $month = $start->subMonthsNoOverflow($n);
            $chart[] = ['month' => $month->format('Y-m'), 'revenue' => $this->takings($month, $month->endOfMonth())];
        }

        $halls = Hall::query()->where('is_active', true)->count();
        $capacity = $halls * $start->daysInMonth * 2;
        $booked = $this->bookedShifts(null, $start, $start->endOfMonth());

        return [
            'month_revenue' => $chart[5]['revenue'],
            'previous_month_revenue' => $chart[4]['revenue'],
            'shifts' => ['booked' => $booked, 'free' => max(0, $capacity - $booked)],
            'chart' => $chart,
        ];
    }

    /**
     * Bookings with money owed past a deadline: the event has passed, or a
     * planned installment date has passed without enough paid.
     *
     * @return list<array<string, mixed>>
     */
    public function overdue(CarbonImmutable $today): array
    {
        $bookings = Booking::query()
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Completed])
            ->where(fn (Builder $q) => $q
                ->whereDate('event_date', '<', $today->toDateString())
                ->orWhereHas('installments', fn (Builder $i) => $i->whereDate('due_date', '<', $today->toDateString())))
            ->withSum('payments', 'amount')
            ->with(['customer:id,name,phone', 'hall:id,name', 'installments'])
            ->orderBy('event_date')
            ->get();

        $rows = [];

        foreach ($bookings as $booking) {
            $due = $booking->dueAmount();
            if ($due <= 0) {
                continue;
            }

            $since = $booking->event_date->isBefore($today) ? $booking->event_date : null;

            $planned = 0;
            foreach ($booking->installments as $installment) {
                /** @var Installment $installment */
                $planned += $installment->amount;
                if ($installment->due_date->isBefore($today) && $booking->paidAmount() < $planned) {
                    $since = $installment->due_date;
                    break;
                }
            }

            if ($since === null) {
                continue;
            }

            $rows[] = [...$this->eventRow($booking), 'due' => $due, 'overdue_since' => $since->toDateString()];
        }

        usort($rows, fn (array $a, array $b): int => strcmp($a['overdue_since'], $b['overdue_since']));

        return $rows;
    }

    /** Shifts taken by tentative, confirmed or completed bookings, optionally for one hall. */
    public function bookedShifts(?int $hallId, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return BookingSlot::query()
            ->when($hallId, fn (Builder $q, int $id) => $q->where('hall_id', $id))
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->whereHas('booking', fn (Builder $q) => $q->where('status', '!=', BookingStatus::Cancelled))
            ->count();
    }

    /** Payments received between two dates, inclusive. */
    public function takings(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) Payment::query()
            ->whereDate('paid_on', '>=', $from->toDateString())
            ->whereDate('paid_on', '<=', $to->toDateString())
            ->sum('amount');
    }

    /**
     * @param  iterable<Booking>  $bookings
     * @return list<array<string, mixed>>
     */
    private function eventRows(iterable $bookings): array
    {
        $rows = [];
        foreach ($bookings as $booking) {
            $rows[] = $this->eventRow($booking);
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function eventRow(Booking $b): array
    {
        return [
            'id' => $b->id,
            'booking_no' => $b->booking_no,
            'event_date' => $b->event_date->toDateString(),
            'shift' => $b->shift->value,
            'event_type' => $b->event_type->value,
            'guest_count' => $b->guest_count,
            'status' => $b->status->value,
            'hall' => $b->hall->name,
            'customer' => ['name' => $b->customer->name, 'phone' => $b->customer->phone],
        ];
    }
}

<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\EnquiryStatus;
use App\Enums\EventType;
use App\Enums\PaymentMethod;
use App\Enums\ShiftOption;
use App\Enums\SmsType;
use App\Models\ActivityLog;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Hall;
use App\Models\Installment;
use App\Models\Package;
use App\Models\Payment;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\BookingPriceCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

/**
 * Customers, ~60 bookings over the past and next 3 months, ~100 payments,
 * installment schedules, enquiries, SMS logs and activity entries.
 */
class DemoBookingSeeder extends Seeder
{
    private const BOOKING_COUNT = 60;

    /** Package to the event types it is sold for. */
    private const PACKAGE_EVENTS = [
        'Wedding' => [EventType::Wedding, EventType::Reception],
        'Gaye Holud' => [EventType::GayeHolud],
        'Akika' => [EventType::Akika],
        'Birthday' => [EventType::Birthday],
        'Corporate' => [EventType::Corporate],
    ];

    /** @var array<string, true> hall|date|shift keys held by active bookings */
    private array $taken = [];

    /** @var Collection<int, User> */
    private Collection $staff;

    public function __construct(private readonly BookingPriceCalculator $calculator) {}

    public function run(): void
    {
        $today = CarbonImmutable::today();
        $this->staff = User::all();

        $customers = Customer::factory()->count(40)->create();
        $halls = Hall::all();
        $packages = Package::all()->keyBy('name');
        $addons = Addon::all();

        $specs = [];
        $attempts = 0;
        while (count($specs) < self::BOOKING_COUNT && $attempts++ < 1000) {
            $spec = $this->makeSpec($today, $halls, $packages, $customers);
            if ($spec !== null) {
                $specs[] = $spec;
            }
        }

        // Insert in the order they were taken so booking numbers run with time.
        usort($specs, fn (array $a, array $b): int => $a['created_at'] <=> $b['created_at']);

        $payments = [];
        foreach ($specs as $spec) {
            $booking = $this->createBooking($spec, $addons, $today);
            array_push($payments, ...$this->planPayments($booking, $today));
        }

        usort($payments, fn (array $a, array $b): int => $a['paid_on'] <=> $b['paid_on']);
        foreach ($payments as $payment) {
            $this->recordPayment($payment);
        }

        $this->seedEnquiries($today, $halls);
    }

    /**
     * @param  Collection<int, Hall>  $halls
     * @param  Collection<string, Package>  $packages
     * @param  Collection<int, Customer>  $customers
     * @return array<string, mixed>|null
     */
    private function makeSpec(CarbonImmutable $today, Collection $halls, Collection $packages, Collection $customers): ?array
    {
        $date = $today->addDays(mt_rand(-90, 90));
        $hall = $halls->random();
        $shift = $this->pick([ShiftOption::Dinner, ShiftOption::Dinner, ShiftOption::Lunch, ShiftOption::FullDay]);

        $status = $this->statusFor($date, $today);

        $packageName = $this->pick(['Wedding', 'Wedding', 'Wedding', 'Gaye Holud', 'Gaye Holud', 'Akika', 'Birthday', 'Corporate']);
        $package = $packages[$packageName];
        $eventType = $this->pick(self::PACKAGE_EVENTS[$packageName]);

        if ($package->min_guests > $hall->capacity) {
            return null;
        }

        $key = fn (string $s): string => "{$hall->id}|{$date->toDateString()}|{$s}";
        $wanted = array_map(fn ($s) => $key($s->value), $shift->shifts());

        // Weddings dominate a hall; avoid holding the same slot twice. Past dates
        // follow the same rule so the calendar history looks believable.
        if ($status !== BookingStatus::Cancelled) {
            foreach ($wanted as $k) {
                if (isset($this->taken[$k])) {
                    return null;
                }
            }
            foreach ($wanted as $k) {
                $this->taken[$k] = true;
            }
        }

        $guests = (int) (round(mt_rand(max($package->min_guests, 50), $hall->capacity) / 10) * 10);

        // Booked 2 weeks to 4 months ahead, never in the future.
        $createdAt = $date->subDays(mt_rand(14, 120))->setTime(mt_rand(10, 20), mt_rand(0, 59));
        if ($status === BookingStatus::Tentative) {
            $createdAt = $today->subDays(mt_rand(0, 2))->setTime(mt_rand(10, 18), mt_rand(0, 59));
        }
        if ($createdAt->greaterThan(now())) {
            $createdAt = now()->subHours(mt_rand(2, 48))->toImmutable();
        }

        return [
            'customer' => $customers->random(),
            'hall' => $hall,
            'package' => $package,
            'event_type' => $eventType,
            'date' => $date,
            'shift' => $shift,
            'guests' => $guests,
            'status' => $status,
            'created_at' => $createdAt,
            'discount' => $this->pick([0, 0, 0, 5000, 10000]),
        ];
    }

    private function statusFor(CarbonImmutable $date, CarbonImmutable $today): BookingStatus
    {
        $roll = mt_rand(1, 100);

        if ($date->lessThan($today)) {
            return $roll <= 87 ? BookingStatus::Completed : BookingStatus::Cancelled;
        }

        return match (true) {
            $roll <= 70 => BookingStatus::Confirmed,
            $roll <= 87 => BookingStatus::Tentative,
            default => BookingStatus::Cancelled,
        };
    }

    /**
     * @param  array<string, mixed>  $spec
     * @param  Collection<int, Addon>  $addons
     */
    private function createBooking(array $spec, Collection $addons, CarbonImmutable $today): Booking
    {
        /** @var CarbonImmutable $createdAt */
        $createdAt = $spec['created_at'];
        /** @var BookingStatus $status */
        $status = $spec['status'];
        /** @var CarbonImmutable $date */
        $date = $spec['date'];

        $chosen = array_values($addons->random(mt_rand(1, 4))->map(fn (Addon $addon): array => [
            'addon' => $addon,
            'quantity' => 1,
        ])->all());

        $price = $this->calculator->calculate(
            $spec['hall'], $spec['shift'], $spec['package'], $spec['guests'], $chosen, 0, $spec['discount'],
        );

        $creator = $this->staff->random();
        $cancelledAt = $status === BookingStatus::Cancelled
            ? CarbonImmutable::createFromTimestamp(mt_rand($createdAt->getTimestamp(), min($date->getTimestamp(), now()->getTimestamp())))
            : null;

        $booking = Booking::create([
            'customer_id' => $spec['customer']->id,
            'hall_id' => $spec['hall']->id,
            'package_id' => $spec['package']->id,
            'event_date' => $date->toDateString(),
            'shift' => $spec['shift'],
            'event_type' => $spec['event_type'],
            'guest_count' => $spec['guests'],
            'subtotal' => $price['subtotal'],
            'vat_percent' => $price['vat_percent'],
            'vat_amount' => $price['vat_amount'],
            'discount' => $price['discount'],
            'total' => $price['total'],
            'price_breakdown' => $price,
            'status' => $status,
            'tentative_expires_at' => $status === BookingStatus::Tentative ? $createdAt->addDays(3) : null,
            'confirmed_at' => in_array($status, [BookingStatus::Confirmed, BookingStatus::Completed], true) ? $createdAt->addHours(mt_rand(1, 72)) : null,
            'completed_at' => $status === BookingStatus::Completed ? $date->addDay()->setTime(10, 0) : null,
            'cancelled_at' => $cancelledAt,
            'cancel_reason' => $cancelledAt ? $this->pick(['Family postponed the event', 'Moved to another venue', 'Guest list reduced, event cancelled', 'Bereavement in the family']) : null,
            'notes' => $this->pick([null, null, null, 'Bride side and groom side seated separately', 'Needs wheelchair access for grandparents', 'Vegetarian table for 20 guests']),
            'created_by' => $creator->id,
            'created_at' => $createdAt,
            'updated_at' => $cancelledAt ?? $createdAt,
        ]);

        foreach ($price['addons'] as $line) {
            $booking->addons()->attach($line['addon_id'], [
                'quantity' => $line['quantity'],
                'price_type' => $line['price_type'],
                'unit_price' => $line['unit_price'],
                'line_total' => $line['amount'],
            ]);
        }

        foreach ($spec['shift']->shifts() as $shift) {
            BookingSlot::create([
                'booking_id' => $booking->id,
                'hall_id' => $booking->hall_id,
                'date' => $booking->event_date,
                'shift' => $shift,
                'active_key' => $status->holdsSlot() ? BookingSlot::ACTIVE : null,
            ]);
        }

        $this->log($creator, 'created', $booking, "Created booking {$booking->booking_no}", $createdAt);

        if ($status === BookingStatus::Confirmed && $date->greaterThan($today->addDays(30))) {
            $this->planInstallments($booking, $createdAt);
        }

        if ($cancelledAt) {
            $this->log($this->staff->random(), 'cancelled', $booking, "Cancelled booking {$booking->booking_no}", $cancelledAt);
        }

        return $booking;
    }

    /** Advance, a mid payment and the balance a week before the event. */
    private function planInstallments(Booking $booking, CarbonImmutable $createdAt): void
    {
        $advance = $this->roundTo($booking->total * 0.3);
        $mid = $this->roundTo($booking->total * 0.4);
        $date = CarbonImmutable::parse($booking->event_date);

        $plan = [
            [$createdAt->addDay(), $advance, 'Advance'],
            [$date->subDays(30), $mid, 'Second installment'],
            [$date->subDays(7), $booking->total - $advance - $mid, 'Final balance'],
        ];

        foreach ($plan as [$due, $amount, $note]) {
            Installment::create([
                'booking_id' => $booking->id,
                'due_date' => $due->toDateString(),
                'amount' => $amount,
                'note' => $note,
            ]);
        }
    }

    /**
     * Decide the payments for one booking. Mixes fully paid, part paid and overdue.
     *
     * @return list<array{booking: Booking, amount: int, paid_on: CarbonImmutable}>
     */
    private function planPayments(Booking $booking, CarbonImmutable $today): array
    {
        $created = CarbonImmutable::parse($booking->created_at);
        $event = CarbonImmutable::parse($booking->event_date);
        $total = $booking->total;
        $advance = $this->roundTo($total * $this->pick([0.25, 0.3, 0.4, 0.5]));

        $at = function (CarbonImmutable $from, int $days) use ($today): CarbonImmutable {
            $day = $from->addDays($days);

            return $day->greaterThan($today) ? $today : $day;
        };

        $roll = mt_rand(1, 100);

        $plan = match ($booking->status) {
            BookingStatus::Tentative => [],
            BookingStatus::Cancelled => $roll <= 50 ? [[$advance, $at($created, 1)]] : [],
            BookingStatus::Completed => match (true) {
                // Most completed events settled in full, the rest left a due.
                $roll <= 40 => [[$advance, $at($created, 1)], [$total - $advance, $at($event, -mt_rand(0, 5))]],
                $roll <= 80 => [
                    [$advance, $at($created, 1)],
                    [$mid = $this->roundTo(($total - $advance) / 2), $at($event, -mt_rand(20, 40))],
                    [$total - $advance - $mid, $at($event, -mt_rand(0, 5))],
                ],
                $roll <= 92 => [[$advance, $at($created, 1)], [$this->roundTo(($total - $advance) * 0.6), $at($event, 0)]],
                default => [[$advance, $at($created, 1)]],
            },
            BookingStatus::Confirmed => match (true) {
                $roll <= 20 => [[$advance, $at($created, 1)], [$total - $advance, $at($created, mt_rand(5, 20))]],
                $roll <= 70 => [[$advance, $at($created, 1)], [$this->roundTo($total * 0.3), $at($created, mt_rand(10, 30))]],
                default => [[$advance, $at($created, 1)]],
            },
        };

        return array_map(
            fn (array $p): array => ['booking' => $booking, 'amount' => $p[0], 'paid_on' => $p[1]],
            array_values(array_filter($plan, fn (array $p): bool => $p[0] > 0)),
        );
    }

    /** @param array{booking: Booking, amount: int, paid_on: CarbonImmutable} $payment */
    private function recordPayment(array $payment): void
    {
        $booking = $payment['booking'];
        $method = $this->pick([PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Bkash, PaymentMethod::Bkash, PaymentMethod::Nagad, PaymentMethod::Bank, PaymentMethod::Cheque]);
        $receiver = $this->staff->random();
        $paidAt = $payment['paid_on']->setTime(mt_rand(10, 20), mt_rand(0, 59));

        $record = Payment::create([
            'booking_id' => $booking->id,
            'receipt_no' => Payment::nextReceiptNumber((int) $paidAt->format('Y')),
            'amount' => $payment['amount'],
            'method' => $method,
            'transaction_ref' => match ($method) {
                PaymentMethod::Cash => null,
                PaymentMethod::Bkash, PaymentMethod::Nagad => strtoupper(fake()->bothify('??#?##?#??')),
                PaymentMethod::Bank => 'TRF'.fake()->numerify('#########'),
                PaymentMethod::Cheque => 'CHQ '.fake()->numerify('#######'),
            },
            'paid_on' => $paidAt->toDateString(),
            'received_by' => $receiver->id,
            'note' => null,
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ]);

        $this->log($receiver, 'payment', $booking, "Recorded payment {$record->receipt_no} on {$booking->booking_no}", $paidAt);

        $customer = $booking->customer;
        $this->sms($customer->phone, SmsType::PaymentReceived, $booking, $paidAt,
            "প্রিয় {$customer->name}, বুকিং {$booking->booking_no}-এর জন্য ৳".number_format($record->amount)." গ্রহণ করা হয়েছে। রসিদ নং {$record->receipt_no}। — শাপলা কনভেনশন হল");

        if ($booking->status !== BookingStatus::Cancelled && $booking->payments()->count() === 1) {
            $this->sms($customer->phone, SmsType::BookingConfirmed, $booking, $paidAt->addMinute(),
                "প্রিয় {$customer->name}, আপনার বুকিং {$booking->booking_no} নিশ্চিত হয়েছে। তারিখ: {$booking->event_date->format('d/m/Y')}। — শাপলা কনভেনশন হল");
        }
    }

    /** @param Collection<int, Hall> $halls */
    private function seedEnquiries(CarbonImmutable $today, Collection $halls): void
    {
        $statuses = [...array_fill(0, 6, EnquiryStatus::New), EnquiryStatus::Converted, EnquiryStatus::Converted, EnquiryStatus::Closed, EnquiryStatus::Closed];
        $tentative = Booking::with('customer')->where('status', BookingStatus::Tentative)->get();

        foreach ($statuses as $i => $status) {
            $converted = $status === EnquiryStatus::Converted ? $tentative->get($i - 6) : null;
            $createdAt = $today->subDays(mt_rand(0, 10))->setTime(mt_rand(8, 22), mt_rand(0, 59));

            if ($converted !== null) {
                Enquiry::create([
                    'name' => $converted->customer->name,
                    'phone' => $converted->customer->phone,
                    'event_date' => $converted->event_date,
                    'shift' => $converted->shift,
                    'hall_id' => $converted->hall_id,
                    'guest_count' => $converted->guest_count,
                    'event_type' => $converted->event_type,
                    'message' => 'Please hold the date, we will pay the advance this week.',
                    'status' => EnquiryStatus::Converted,
                    'booking_id' => $converted->id,
                    'created_at' => $converted->created_at,
                    'updated_at' => $converted->created_at,
                ]);

                continue;
            }

            // Ask only for halls big enough for the guest count.
            $guests = $this->pick([80, 100, 150, 200, 250, 300]);
            $fitting = $halls->filter(fn ($h) => $h->capacity >= $guests)->pluck('id')->all();

            Enquiry::factory()->create([
                'hall_id' => $this->pick([null, ...$fitting]),
                'guest_count' => $guests,
                'status' => $status === EnquiryStatus::Converted ? EnquiryStatus::New : $status,
                'message' => $this->pick([
                    'Is the date available for my daughter\'s wedding? Need parking for 30 cars.',
                    'Assalamu alaikum, what is the price for Gaye Holud with decoration?',
                    'Corporate iftar for our office, around 120 people.',
                    'Need a quote for Akika with 100 guests.',
                    'Can we bring our own decorator?',
                    null,
                ]),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }

    private function log(User $user, string $action, Booking $booking, string $description, CarbonImmutable $at): void
    {
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => $booking->getMorphClass(),
            'subject_id' => $booking->id,
            'description' => $description,
            'created_at' => $at,
        ]);
    }

    private function sms(string $phone, SmsType $type, Booking $booking, CarbonImmutable $at, string $message): void
    {
        SmsLog::create([
            'phone' => $phone,
            'type' => $type,
            'locale' => 'bn',
            'message' => $message,
            'booking_id' => $booking->id,
            'driver' => 'log',
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    private function roundTo(float $amount, int $step = 1000): int
    {
        return (int) (round($amount / $step) * $step);
    }

    /**
     * @template T
     *
     * @param  array<int, T>  $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        return $items[mt_rand(0, count($items) - 1)];
    }
}

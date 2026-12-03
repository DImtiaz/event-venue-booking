<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ShiftOption;
use App\Exceptions\SlotUnavailableException;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Hall;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates and edits bookings: customer upsert, pricing snapshot, add-on lines
 * and slot holding, all in one transaction.
 *
 * @phpstan-type BookingInput array{
 *     customer: array{phone: string, name: string, alt_phone?: string|null, address?: string|null, nid?: string|null},
 *     hall_id: int,
 *     event_date: string,
 *     shift: string,
 *     event_type: string,
 *     package_id?: int|null,
 *     guest_count: int,
 *     addons?: list<array{id: int, quantity?: int}>,
 *     discount?: int,
 *     notes?: string|null
 * }
 *
 * @phpstan-import-type PriceBreakdown from BookingPriceCalculator
 */
class BookingService
{
    public function __construct(
        private readonly BookingPriceCalculator $calculator,
        private readonly SlotLocker $slots,
    ) {}

    /** @param BookingInput $data */
    public function create(array $data, User $by): Booking
    {
        $booking = $this->write(function () use ($data, $by): Booking {
            $customer = $this->upsertCustomer($data['customer']);
            $holdDays = (int) Setting::get('tentative_hold_days', 3);

            $booking = new Booking([
                'customer_id' => $customer->id,
                'status' => BookingStatus::Tentative,
                'tentative_expires_at' => now()->addDays($holdDays),
                'vat_percent' => (float) Setting::get('vat_percent', 0),
                'created_by' => $by->id,
            ]);

            return $this->fillAndSave($booking, $data);
        });

        ActivityLogger::record($by, 'created', $booking, "Created booking {$booking->booking_no}");

        return $booking;
    }

    /** @param BookingInput $data */
    public function update(Booking $booking, array $data, ?User $by = null): Booking
    {
        if (! $booking->status->holdsSlot()) {
            throw ValidationException::withMessages([
                'status' => __('Only tentative or confirmed bookings can be edited.'),
            ]);
        }

        $booking = $this->write(function () use ($booking, $data): Booking {
            $booking->customer_id = $this->upsertCustomer($data['customer'])->id;

            return $this->fillAndSave($booking, $data);
        });

        ActivityLogger::record($by, 'updated', $booking, "Edited booking {$booking->booking_no}");

        return $booking;
    }

    /**
     * Price a booking without saving it (live breakdown in the form).
     *
     * @param  array{hall_id: int, shift: string, package_id?: int|null, guest_count: int, addons?: list<array{id: int, quantity?: int}>, discount?: int}  $data
     * @return PriceBreakdown
     */
    public function quote(array $data, ?Booking $existing = null): array
    {
        $hall = Hall::withTrashed()->findOrFail($data['hall_id']);
        $vat = $existing !== null ? (float) $existing->vat_percent : (float) Setting::get('vat_percent', 0);

        return $this->price($hall, $data, $vat, $existing);
    }

    /**
     * Runs a booking write in a transaction, turning a lost slot into a form error.
     *
     * @param  \Closure(): Booking  $callback
     */
    private function write(\Closure $callback): Booking
    {
        try {
            // Retried on deadlock: the retry sees the winner's slot and fails cleanly below.
            return DB::transaction($callback, attempts: 3);
        } catch (SlotUnavailableException $e) {
            $names = implode(', ', array_map(fn ($s) => __(ucfirst($s->value)), $e->shifts));

            throw ValidationException::withMessages([
                'shift' => __('This hall is already booked for :shifts on that date.', ['shifts' => $names]),
            ]);
        }
    }

    /** @param BookingInput $data */
    private function fillAndSave(Booking $booking, array $data): Booking
    {
        $hall = Hall::withTrashed()->findOrFail($data['hall_id']);
        $breakdown = $this->price($hall, $data, (float) $booking->vat_percent, $booking->exists ? $booking : null);

        $booking->fill([
            'hall_id' => $hall->id,
            'package_id' => $data['package_id'] ?? null,
            'event_date' => $data['event_date'],
            'shift' => ShiftOption::from($data['shift']),
            'event_type' => $data['event_type'],
            'guest_count' => $data['guest_count'],
            'subtotal' => $breakdown['subtotal'],
            'vat_amount' => $breakdown['vat_amount'],
            'discount' => $breakdown['discount'],
            'total' => $breakdown['total'],
            'price_breakdown' => $breakdown,
            'notes' => $data['notes'] ?? null,
        ]);
        $booking->save();

        $lines = [];
        foreach ($breakdown['addons'] as $line) {
            $lines[$line['addon_id']] = [
                'quantity' => $line['quantity'],
                'price_type' => $line['price_type'],
                'unit_price' => $line['unit_price'],
                'line_total' => $line['amount'],
            ];
        }
        $booking->addons()->sync($lines);

        $this->slots->hold($booking);

        return $booking;
    }

    /**
     * Price with catalogue prices, except that an existing booking keeps the
     * prices it was sold at for the hall, package and add-ons it already has.
     *
     * @param  array{shift: string, package_id?: int|null, guest_count: int, addons?: list<array{id: int, quantity?: int}>, discount?: int}  $data
     * @return PriceBreakdown
     */
    private function price(Hall $hall, array $data, float $vat, ?Booking $existing): array
    {
        $snapshot = $existing !== null ? ($existing->price_breakdown ?? []) : [];

        if ($existing !== null && $existing->hall_id === $hall->id && isset($snapshot['hall']['rent_per_shift'])) {
            $hall = $hall->replicate();
            $hall->base_rent = (int) $snapshot['hall']['rent_per_shift'];
        }

        $package = null;
        if (! empty($data['package_id'])) {
            $package = Package::findOrFail($data['package_id']);

            if ($existing !== null && $existing->package_id === $package->id && isset($snapshot['package']['price_per_guest'])) {
                $package = $package->replicate();
                $package->price_per_guest = (int) $snapshot['package']['price_per_guest'];
            }
        }

        /** @var array<int, int> $soldAt unit price per add-on id at the time of sale */
        $soldAt = [];
        foreach ((array) ($snapshot['addons'] ?? []) as $line) {
            if (is_array($line) && isset($line['addon_id'], $line['unit_price'])) {
                $soldAt[(int) $line['addon_id']] = (int) $line['unit_price'];
            }
        }

        /** @var array<int, int> $quantities */
        $quantities = [];
        foreach ($data['addons'] ?? [] as $line) {
            $quantities[$line['id']] = $line['quantity'] ?? 1;
        }

        $addons = [];
        foreach (Addon::query()->whereIn('id', array_keys($quantities))->orderBy('name')->get() as $addon) {
            if (isset($soldAt[$addon->id])) {
                $id = $addon->id;
                $addon = $addon->replicate();
                $addon->id = $id;
                $addon->price = $soldAt[$id];
            }

            $addons[] = ['addon' => $addon, 'quantity' => $quantities[$addon->id]];
        }

        return $this->calculator->calculate(
            $hall,
            ShiftOption::from($data['shift']),
            $package,
            $data['guest_count'],
            $addons,
            $vat,
            (int) ($data['discount'] ?? 0),
        );
    }

    /** @param array{phone: string, name: string, alt_phone?: string|null, address?: string|null, nid?: string|null} $data */
    private function upsertCustomer(array $data): Customer
    {
        $customer = Customer::withTrashed()->firstOrNew(['phone' => $data['phone']]);

        $customer->fill(array_filter([
            'name' => $data['name'],
            'alt_phone' => $data['alt_phone'] ?? null,
            'address' => $data['address'] ?? null,
            'nid' => $data['nid'] ?? null,
        ], fn ($v) => $v !== null && $v !== ''));

        if ($customer->trashed()) {
            $customer->restore();
        }

        $customer->save();

        return $customer;
    }
}

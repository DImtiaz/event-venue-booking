<?php

namespace App\Http\Requests\Bookings;

use App\Enums\EventType;
use App\Enums\ShiftOption;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Hall;
use App\Models\Package;
use App\Services\SlotLocker;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    private function booking(): ?Booking
    {
        $booking = $this->route('booking');

        return $booking instanceof Booking ? $booking : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'discount' => $this->input('discount') === null || $this->input('discount') === '' ? 0 : $this->input('discount'),
            'package_id' => $this->input('package_id') ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $booking = $this->booking();
        $phone = ['regex:'.Customer::PHONE_REGEX];

        // Inactive catalogue items are refused for new choices but kept when already on the booking.
        $activeOrCurrent = fn (string $table, ?int $currentId) => Rule::exists($table, 'id')->where(
            fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('is_active', true)->when($currentId, fn ($q) => $q->orWhere('id', $currentId))),
        );

        $currentAddonIds = $booking?->addons()->pluck('addons.id')->all() ?? [];

        return [
            'customer.phone' => ['required', 'string', ...$phone],
            'customer.name' => ['required', 'string', 'max:100'],
            'customer.alt_phone' => ['nullable', 'string', ...$phone, 'different:customer.phone'],
            'customer.address' => ['nullable', 'string', 'max:255'],
            'customer.nid' => ['nullable', 'regex:/^(\d{10}|\d{13}|\d{17})$/'],

            'hall_id' => ['required', 'integer', $activeOrCurrent('halls', $booking?->hall_id)->whereNull('deleted_at')],
            // An existing booking may keep its date even if it has passed; new dates must not be in the past.
            'event_date' => $booking?->event_date->toDateString() === $this->input('event_date')
                ? ['required', 'date_format:Y-m-d']
                : ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'shift' => ['required', Rule::enum(ShiftOption::class)],
            'event_type' => ['required', Rule::enum(EventType::class)],
            'package_id' => ['nullable', 'integer', $activeOrCurrent('packages', $booking?->package_id)],
            'guest_count' => ['required', 'integer', 'min:1', 'max:5000'],
            'addons' => ['array'],
            'addons.*.id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('addons', 'id')->where(fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('is_active', true)->orWhereIn('id', $currentAddonIds))),
            ],
            'addons.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'discount' => ['integer', 'min:0', 'max:10000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'customer.phone.regex' => __('Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'),
            'customer.alt_phone.regex' => __('Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'),
            'customer.nid.regex' => __('NID must be 10, 13 or 17 digits.'),
            'event_date.after_or_equal' => __('The event date cannot be in the past.'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'customer.phone' => __('phone'),
            'customer.name' => __('name'),
            'hall_id' => __('hall'),
            'package_id' => __('package'),
            'guest_count' => __('guests'),
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['hall_id', 'event_date', 'shift', 'guest_count', 'package_id'])) {
                    return;
                }

                $hall = Hall::withTrashed()->find($this->integer('hall_id'));
                $guests = $this->integer('guest_count');

                if ($hall !== null && $guests > $hall->capacity) {
                    $validator->errors()->add('guest_count', __(':hall seats at most :capacity guests.', ['hall' => $hall->name, 'capacity' => $hall->capacity]));
                }

                $package = $this->filled('package_id') ? Package::find($this->integer('package_id')) : null;
                if ($package !== null && $guests < $package->min_guests) {
                    $validator->errors()->add('guest_count', __('The :package package needs at least :min guests.', ['package' => $package->name, 'min' => $package->min_guests]));
                }

                // Friendly early check; the unique index in SlotLocker is the real guard.
                $taken = app(SlotLocker::class)->takenShifts(
                    $this->integer('hall_id'),
                    $this->string('event_date')->toString(),
                    ShiftOption::from($this->string('shift')->toString()),
                    $this->booking()?->id,
                );

                if ($taken !== []) {
                    $names = implode(', ', array_map(fn ($s) => __(ucfirst($s->value)), $taken));
                    $validator->errors()->add('shift', __('This hall is already booked for :shifts on that date.', ['shifts' => $names]));
                }
            },
        ];
    }

    /**
     * @return array{
     *     customer: array{phone: string, name: string, alt_phone: string|null, address: string|null, nid: string|null},
     *     hall_id: int, event_date: string, shift: string, event_type: string, package_id: int|null,
     *     guest_count: int, addons: list<array{id: int, quantity: int}>, discount: int, notes: string|null
     * }
     */
    public function bookingData(): array
    {
        $nullable = fn (string $key): ?string => $this->filled($key) ? trim($this->string($key)->toString()) : null;

        /** @var array<int, array{id: int|string, quantity?: int|string|null}> $addons */
        $addons = $this->validated('addons', []);

        return [
            'customer' => [
                'phone' => $this->string('customer.phone')->toString(),
                'name' => trim($this->string('customer.name')->toString()),
                'alt_phone' => $nullable('customer.alt_phone'),
                'address' => $nullable('customer.address'),
                'nid' => $nullable('customer.nid'),
            ],
            'hall_id' => $this->integer('hall_id'),
            'event_date' => $this->string('event_date')->toString(),
            'shift' => $this->string('shift')->toString(),
            'event_type' => $this->string('event_type')->toString(),
            'package_id' => $this->filled('package_id') ? $this->integer('package_id') : null,
            'guest_count' => $this->integer('guest_count'),
            'addons' => array_values(array_map(fn (array $a): array => [
                'id' => (int) $a['id'],
                'quantity' => max(1, (int) ($a['quantity'] ?? 1)),
            ], $addons)),
            'discount' => $this->integer('discount'),
            'notes' => $nullable('notes'),
        ];
    }
}

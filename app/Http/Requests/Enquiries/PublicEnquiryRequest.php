<?php

namespace App\Http\Requests\Enquiries;

use App\Enums\EventType;
use App\Enums\ShiftOption;
use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicEnquiryRequest extends FormRequest
{
    /** Hidden field real visitors never see; bots tend to fill every input. */
    public const HONEYPOT = 'website';

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'regex:'.Customer::PHONE_REGEX],
            'event_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:+2 years'],
            'shift' => ['required', Rule::enum(ShiftOption::class)],
            'hall_id' => ['nullable', 'integer', Rule::exists('halls', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'guest_count' => ['required', 'integer', 'min:10', 'max:5000'],
            'event_type' => ['required', Rule::enum(EventType::class)],
            'message' => ['nullable', 'string', 'max:1000'],
            self::HONEYPOT => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter an 11-digit mobile number, e.g. 01712345678.'),
            'event_date.after_or_equal' => __('Choose today or a later date.'),
        ];
    }

    public function isSpam(): bool
    {
        return $this->filled(self::HONEYPOT);
    }

    /** @return array{name: string, phone: string, event_date: string, shift: string, hall_id: int|null, guest_count: int, event_type: string, message: string|null} */
    public function enquiryData(): array
    {
        return [
            'name' => $this->string('name')->trim()->toString(),
            'phone' => $this->string('phone')->toString(),
            'event_date' => $this->string('event_date')->toString(),
            'shift' => $this->string('shift')->toString(),
            'hall_id' => $this->filled('hall_id') ? $this->integer('hall_id') : null,
            'guest_count' => $this->integer('guest_count'),
            'event_type' => $this->string('event_type')->toString(),
            'message' => $this->filled('message') ? $this->string('message')->trim()->toString() : null,
        ];
    }
}

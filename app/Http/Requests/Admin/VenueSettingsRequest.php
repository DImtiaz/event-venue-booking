<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class VenueSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $time = ['required', 'date_format:H:i'];

        return [
            'venue_name' => ['required', 'string', 'max:100'],
            'venue_name_bn' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'vat_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'lunch_start' => $time,
            'lunch_end' => $time,
            'dinner_start' => $time,
            'dinner_end' => $time,
            'tentative_hold_days' => ['required', 'integer', 'min:1', 'max:30'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'agreement_terms' => ['nullable', 'string', 'max:3000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['phone.regex' => __('Enter a valid Bangladeshi mobile number (01XXXXXXXXX).')];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $pairs = [
                    ['lunch_start', 'lunch_end'],
                    ['lunch_end', 'dinner_start'],
                    ['dinner_start', 'dinner_end'],
                ];

                foreach ($pairs as [$from, $to]) {
                    if ($validator->errors()->hasAny([$from, $to])) {
                        continue;
                    }

                    if ($this->string($from)->toString() >= $this->string($to)->toString()) {
                        $validator->errors()->add($to, __('Shifts must run in order: lunch before dinner, each start before its end.'));
                    }
                }
            },
        ];
    }
}

<?php

namespace App\Http\Requests\Customers;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Customer|null $customer */
        $customer = $this->route('customer');
        $phone = ['regex:'.Customer::PHONE_REGEX];

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', ...$phone, Rule::unique('customers', 'phone')->ignore($customer)],
            'alt_phone' => ['nullable', 'string', ...$phone, 'different:phone'],
            'address' => ['nullable', 'string', 'max:255'],
            'nid' => ['nullable', 'regex:/^(\d{10}|\d{13}|\d{17})$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'),
            'alt_phone.regex' => __('Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'),
            'phone.unique' => __('A customer with this phone number already exists.'),
            'nid.regex' => __('NID must be 10, 13 or 17 digits.'),
        ];
    }
}

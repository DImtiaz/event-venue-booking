<?php

namespace App\Http\Requests\Payments;

use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'transaction_ref' => ['nullable', 'string', 'max:100', Rule::requiredIf(fn () => $this->input('method') !== PaymentMethod::Cash->value)],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
            'allow_overpayment' => ['boolean'],
            'confirm_booking' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'transaction_ref.required' => __('Enter the transaction, cheque or reference number.'),
            'paid_on.before_or_equal' => __('The payment date cannot be in the future.'),
        ];
    }

    /** @return array{amount: int, method: string, transaction_ref: string|null, paid_on: string, note: string|null, allow_overpayment: bool} */
    public function paymentData(): array
    {
        return [
            'amount' => $this->integer('amount'),
            'method' => $this->string('method')->toString(),
            'transaction_ref' => $this->filled('transaction_ref') ? $this->string('transaction_ref')->trim()->toString() : null,
            'paid_on' => $this->string('paid_on')->toString(),
            'note' => $this->filled('note') ? $this->string('note')->trim()->toString() : null,
            'allow_overpayment' => $this->boolean('allow_overpayment'),
        ];
    }
}

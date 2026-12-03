<?php

namespace App\Http\Requests\Payments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class InstallmentsRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'installments' => ['present', 'array', 'max:12'],
            'installments.*.due_date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'installments.*.amount' => ['required', 'integer', 'min:1'],
            'installments.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return list<array{due_date: string, amount: int, note: string|null}> */
    public function rows(): array
    {
        $rows = [];

        foreach ((array) $this->input('installments', []) as $row) {
            $rows[] = [
                'due_date' => (string) $row['due_date'],
                'amount' => (int) $row['amount'],
                'note' => isset($row['note']) && $row['note'] !== '' ? (string) $row['note'] : null,
            ];
        }

        return $rows;
    }
}

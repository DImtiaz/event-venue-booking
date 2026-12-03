<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /** Included items arrive as one textarea, one item per line. */
    protected function prepareForValidation(): void
    {
        $items = $this->input('included_items');

        if (is_string($items)) {
            $this->merge([
                'included_items' => array_values(array_filter(array_map('trim', preg_split('/\R/', $items) ?: []))),
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'included_items' => ['array', 'max:40'],
            'included_items.*' => ['string', 'max:100'],
            'price_per_guest' => ['required', 'integer', 'min:0', 'max:100000'],
            'min_guests' => ['required', 'integer', 'min:0', 'max:5000'],
            'is_active' => ['boolean'],
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use App\Models\Hall;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Hall|null $hall */
        $hall = $this->route('hall');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('halls', 'name')->ignore($hall)->withoutTrashed()],
            'capacity' => ['required', 'integer', 'min:1', 'max:5000'],
            'base_rent' => ['required', 'integer', 'min:0', 'max:10000000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
            'keep_photos' => ['array'],
            'keep_photos.*' => ['string', Rule::in($hall->photos ?? [])],
            'photos' => ['array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * Validated input in the shape SaveHall expects.
     *
     * @return array{name: string, capacity: int, base_rent: int, description: string|null, is_active: bool, keep_photos: list<string>}
     */
    public function hallData(): array
    {
        /** @var list<string> $keep */
        $keep = array_values($this->validated('keep_photos', []));

        return [
            'name' => $this->string('name')->trim()->toString(),
            'capacity' => $this->integer('capacity'),
            'base_rent' => $this->integer('base_rent'),
            'description' => $this->filled('description') ? $this->string('description')->toString() : null,
            'is_active' => $this->boolean('is_active', true),
            'keep_photos' => $keep,
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $total = count($this->input('keep_photos', [])) + count($this->file('photos', []));

                if ($total > Hall::MAX_PHOTOS) {
                    $validator->errors()->add('photos', __('A hall can have at most :max photos.', ['max' => Hall::MAX_PHOTOS]));
                }
            },
        ];
    }
}

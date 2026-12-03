<?php

namespace App\Actions\Admin;

use App\Models\Hall;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Creates or updates a hall, keeping the chosen photos and storing new uploads. */
class SaveHall
{
    /**
     * @param  array{name: string, capacity: int, base_rent: int, description?: string|null, is_active?: bool, keep_photos?: list<string>}  $data
     * @param  list<UploadedFile>  $uploads
     */
    public function handle(Hall $hall, array $data, array $uploads = []): Hall
    {
        $kept = $data['keep_photos'] ?? [];
        $removed = array_diff($hall->photos ?? [], $kept);

        $added = array_map(
            fn (UploadedFile $file): string => $file->store('halls', 'public')
                ?: throw new RuntimeException('Could not store hall photo.'),
            $uploads,
        );

        $hall->fill([
            'name' => $data['name'],
            'capacity' => $data['capacity'],
            'base_rent' => $data['base_rent'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'photos' => [...$kept, ...$added],
        ]);

        if (! $hall->exists || $hall->isDirty('name')) {
            $hall->slug = $this->uniqueSlug($data['name'], $hall->id);
        }

        $hall->save();

        Storage::disk('public')->delete(array_values($removed));

        return $hall;
    }

    private function uniqueSlug(string $name, ?int $ignoreId): string
    {
        $base = Str::slug($name) ?: 'hall';
        $slug = $base;
        $i = 2;

        while (Hall::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}

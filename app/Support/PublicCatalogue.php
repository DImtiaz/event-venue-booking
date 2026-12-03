<?php

namespace App\Support;

use App\Models\Hall;
use App\Models\Package;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/** Venue, halls and packages as shown on the public site. */
class PublicCatalogue
{
    /** @return list<array{id: int, name: string, slug: string, capacity: int, base_rent: int, description: string|null, photos: list<string>}> */
    public static function halls(): array
    {
        $halls = [];
        foreach (Hall::query()->where('is_active', true)->orderBy('capacity')->get() as $hall) {
            $halls[] = self::hall($hall);
        }

        return $halls;
    }

    /** @return array{id: int, name: string, slug: string, capacity: int, base_rent: int, description: string|null, photos: list<string>} */
    public static function hall(Hall $hall): array
    {
        return [
            'id' => $hall->id,
            'name' => $hall->name,
            'slug' => $hall->slug,
            'capacity' => $hall->capacity,
            'base_rent' => $hall->base_rent,
            'description' => $hall->description,
            'photos' => $hall->photoUrls(),
        ];
    }

    /** @return list<array{id: int, name: string, description: string|null, included_items: list<string>, price_per_guest: int, min_guests: int}> */
    public static function packages(): array
    {
        $packages = [];
        foreach (Package::query()->where('is_active', true)->orderBy('price_per_guest')->get() as $p) {
            $packages[] = [
                'id' => $p->id,
                'name' => $p->name,
                'description' => $p->description,
                'included_items' => $p->included_items ?? [],
                'price_per_guest' => $p->price_per_guest,
                'min_guests' => $p->min_guests,
            ];
        }

        return $packages;
    }

    /** @return array{name: string, name_bn: string|null, address: string, phone: string, logo_url: string|null} */
    public static function venue(): array
    {
        $s = Setting::allValues();
        $logo = $s['logo_path'] ?? null;

        return [
            'name' => (string) $s['venue_name'],
            'name_bn' => $s['venue_name_bn'] ?? null,
            'address' => (string) $s['address'],
            'phone' => (string) $s['phone'],
            'logo_url' => is_string($logo) ? Storage::disk('public')->url($logo) : null,
        ];
    }
}

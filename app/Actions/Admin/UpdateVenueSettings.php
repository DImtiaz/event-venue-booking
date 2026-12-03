<?php

namespace App\Actions\Admin;

use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class UpdateVenueSettings
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, ?UploadedFile $logo = null): void
    {
        $current = Setting::get('logo_path');

        if ($logo !== null || ($data['remove_logo'] ?? false)) {
            if (is_string($current)) {
                Storage::disk('public')->delete($current);
            }

            Setting::put('logo_path', $logo?->store('branding', 'public'));
        }

        foreach (array_keys(Setting::DEFAULTS) as $key) {
            if ($key === 'logo_path' || ! array_key_exists($key, $data)) {
                continue;
            }

            $value = match ($key) {
                'vat_percent' => (float) $data[$key],
                'tentative_hold_days' => (int) $data[$key],
                default => $data[$key],
            };

            Setting::put($key, $value);
        }

        $user = Auth::user();
        ActivityLogger::record($user instanceof User ? $user : null, 'updated', null, 'Updated venue settings');
    }
}

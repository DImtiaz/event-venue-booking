<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\UpdateVenueSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VenueSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class VenueSettingsController extends Controller
{
    public function edit(): Response
    {
        $settings = Setting::allValues();
        $logo = $settings['logo_path'] ?? null;

        return Inertia::render('admin/venue-settings', [
            'settings' => [
                ...$settings,
                'logo_url' => is_string($logo) ? Storage::disk('public')->url($logo) : null,
            ],
        ]);
    }

    public function update(VenueSettingsRequest $request, UpdateVenueSettings $update): RedirectResponse
    {
        $update->handle($request->safe()->except('logo'), $request->file('logo'));

        $this->toast(__('Settings saved.'));

        return to_route('admin.venue-settings.edit');
    }
}

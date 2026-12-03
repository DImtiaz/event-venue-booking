<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use App\Support\BookingOptions;
use App\Support\PublicCatalogue;
use Inertia\Inertia;
use Inertia\Response;

class SiteController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('public/home', [
            'venue' => PublicCatalogue::venue(),
            'halls' => PublicCatalogue::halls(),
            'packages' => PublicCatalogue::packages(),
            'shifts' => BookingOptions::shared()['shifts'],
        ]);
    }

    public function hall(Hall $hall): Response
    {
        abort_unless($hall->is_active, 404);

        return Inertia::render('public/hall', [
            'venue' => PublicCatalogue::venue(),
            'hall' => PublicCatalogue::hall($hall),
            'shifts' => BookingOptions::shared()['shifts'],
        ]);
    }
}

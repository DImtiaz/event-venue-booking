<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): Response
    {
        $today = CarbonImmutable::today();

        $props = ['operations' => $dashboard->operations($today)];

        // Money figures only ever leave the server for admins.
        if ($request->user()?->can('view-revenue')) {
            $props['revenue'] = $dashboard->revenue($today);
        }

        return Inertia::render('dashboard', $props);
    }
}

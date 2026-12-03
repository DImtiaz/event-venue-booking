<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Enquiries\PublicEnquiryRequest;
use App\Services\EnquiryService;
use App\Support\BookingOptions;
use App\Support\PublicCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class EnquiryController extends Controller
{
    public function create(Request $request): Response
    {
        $prefill = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'shift' => ['nullable', 'string', 'in:lunch,dinner,full_day'],
            'hall' => ['nullable', 'integer'],
            'guests' => ['nullable', 'integer'],
        ]);

        $halls = [];
        foreach (PublicCatalogue::halls() as $hall) {
            $halls[] = ['id' => $hall['id'], 'name' => $hall['name'], 'capacity' => $hall['capacity']];
        }

        return Inertia::render('public/enquiry', [
            'venue' => PublicCatalogue::venue(),
            'halls' => $halls,
            'prefill' => $prefill,
            'sent' => (bool) $request->session()->get('enquiry_sent', false),
            ...BookingOptions::shared(),
        ]);
    }

    public function store(PublicEnquiryRequest $request, EnquiryService $enquiries): RedirectResponse
    {
        // Bots get the same thank-you, so they cannot tell they were caught.
        if ($request->isSpam()) {
            Log::info('Enquiry honeypot triggered', ['ip' => $request->ip()]);
        } else {
            $enquiries->submit($request->enquiryData());
        }

        return to_route('enquiry.create')->with('enquiry_sent', true);
    }
}

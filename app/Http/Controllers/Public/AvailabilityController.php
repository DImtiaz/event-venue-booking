<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    /** Free/booked per hall and shift for one date. */
    public function __invoke(Request $request, AvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:+2 years'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'hall' => ['nullable', 'integer'],
        ]);

        return response()->json([
            'date' => $data['date'],
            'halls' => $availability->forDate(
                CarbonImmutable::parse($data['date']),
                isset($data['guests']) ? (int) $data['guests'] : null,
                isset($data['hall']) ? (int) $data['hall'] : null,
            ),
        ]);
    }
}

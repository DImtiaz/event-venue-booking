<?php

namespace App\Http\Controllers\Calendar;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Pdf\PdfRenderer;
use App\Services\EventSheet;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EventSheetController extends Controller
{
    public function __invoke(Request $request, EventSheet $sheet, PdfRenderer $pdf): Response
    {
        $this->authorize('viewAny', Booking::class);

        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = isset($data['date']) ? CarbonImmutable::parse($data['date']) : CarbonImmutable::today();

        return $pdf->inline('pdf.event-sheet', [
            'title' => 'Event sheet '.$date->toDateString(),
            ...$sheet->forDate($date),
        ], "Event-sheet-{$date->toDateString()}.pdf", 'A4-L');
    }
}

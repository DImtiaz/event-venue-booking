<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ReportRequest;
use App\Pdf\PdfRenderer;
use App\Services\ReportService;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(ReportRequest $request): InertiaResponse
    {
        $from = $request->from();
        $to = $request->to();

        return Inertia::render('reports/index', [
            'report' => $this->reports->build($request->reportType(), $from, $to),
            'filters' => [
                'type' => $request->reportType(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
        ]);
    }

    public function export(ReportRequest $request, PdfRenderer $pdf): Response
    {
        $from = $request->from();
        $to = $request->to();
        $report = $this->reports->build($request->reportType(), $from, $to);
        $name = "{$report['type']}-{$from->toDateString()}-to-{$to->toDateString()}";

        if ($request->validated('format') === 'pdf') {
            return $pdf->inline('pdf.report', [
                ...$report,
                'title' => $report['title'],
                'from' => $from,
                'to' => $to,
            ], "{$name}.pdf", count($report['columns']) > 5 ? 'A4-L' : 'A4');
        }

        return $this->csv($report, "{$name}.csv");
    }

    /** @param array{columns: list<array{key: string, label: string, type: string}>, rows: list<array<string, mixed>>, totals: array<string, int|float|string>|null} $report */
    private function csv(array $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // BOM so Excel opens Bangla names as UTF-8.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_column($report['columns'], 'label'), escape: '');

            foreach ($report['rows'] as $row) {
                fputcsv($out, array_map(fn (array $c) => $row[$c['key']] ?? '', $report['columns']), escape: '');
            }

            if ($report['totals'] !== null) {
                fputcsv($out, array_map(fn (array $c) => $report['totals'][$c['key']] ?? '', $report['columns']), escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

<?php

namespace App\Pdf;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

/**
 * Renders Blade views to PDF with mPDF, in the bundled Hind Siliguri font,
 * which covers both Bangla and English.
 */
class PdfRenderer
{
    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    public function make(string $view, array $data, string $format = 'A4'): Mpdf
    {
        $defaults = (new ConfigVariables)->getDefaults();
        $fonts = (new FontVariables)->getDefaults();
        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'tempDir' => $tempDir,
            'fontDir' => [...$defaults['fontDir'], resource_path('fonts')],
            'fontdata' => $fonts['fontdata'] + [
                'hindsiliguri' => [
                    'R' => 'HindSiliguri-Regular.ttf',
                    'B' => 'HindSiliguri-Bold.ttf',
                    'useOTL' => 0xFF,
                ],
            ],
            'default_font' => 'hindsiliguri',
            'margin_left' => 14,
            'margin_right' => 14,
            'margin_top' => 12,
            'margin_bottom' => 14,
        ]);

        $mpdf->SetTitle((string) ($data['title'] ?? ''));
        $mpdf->SetAuthor((string) Setting::get('venue_name'));
        $mpdf->WriteHTML(view($view, [...$data, 'venue' => $this->venue()])->render());

        return $mpdf;
    }

    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    public function inline(string $view, array $data, string $filename, string $format = 'A4'): Response
    {
        $pdf = $this->make($view, $data, $format)->Output($filename, Destination::STRING_RETURN);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * Venue details for document headers; the logo as a local file path for mPDF.
     *
     * @return array{name: string, name_bn: string|null, address: string, phone: string, logo: string|null, footer: string|null, terms: list<string>}
     */
    private function venue(): array
    {
        $settings = Setting::allValues();
        $logo = $settings['logo_path'] ?? null;

        return [
            'name' => (string) $settings['venue_name'],
            'name_bn' => $settings['venue_name_bn'] ?? null,
            'address' => (string) $settings['address'],
            'phone' => (string) $settings['phone'],
            'logo' => $logo && Storage::disk('public')->exists($logo) ? Storage::disk('public')->path($logo) : null,
            'footer' => $settings['receipt_footer'] ?? null,
            'terms' => array_values(array_filter(array_map('trim', explode("\n", (string) ($settings['agreement_terms'] ?? ''))))),
        ];
    }
}

<?php

namespace App\Http\Requests\Reports;

use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in(ReportService::TYPES)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'format' => ['nullable', Rule::in(['csv', 'pdf'])],
        ];
    }

    public function reportType(): string
    {
        return $this->validated('type') ?? 'bookings';
    }

    /** Defaults to the last six months, this month included. */
    public function from(): CarbonImmutable
    {
        $from = $this->validated('from');

        return $from ? CarbonImmutable::parse($from) : CarbonImmutable::today()->startOfMonth()->subMonthsNoOverflow(5);
    }

    public function to(): CarbonImmutable
    {
        $to = $this->validated('to');
        $to = $to ? CarbonImmutable::parse($to) : CarbonImmutable::today()->endOfMonth()->startOfDay();

        // Keep reports to two years so a typo cannot build a huge file.
        return $to->min($this->from()->addYears(2));
    }
}

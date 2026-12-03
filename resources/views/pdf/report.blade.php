@php
    $cell = function ($value, string $type) {
        if ($value === null || $value === '') return '';
        return match ($type) {
            'money' => 'Tk '.number_format((int) $value),
            'number' => number_format((int) $value),
            'percent' => number_format((float) $value, 1).'%',
            'date' => \Carbon\Carbon::parse($value)->format('d M Y'),
            default => (string) $value,
        };
    };
    $alignRight = fn (string $type) => in_array($type, ['money', 'number', 'percent'], true);
@endphp
<html>
<head>@include('pdf.partials.styles')</head>
<body>
@include('pdf.partials.header', ['slot' => new \Illuminate\Support\HtmlString(
    '<div style="font-size: 12pt;"><b>'.e($title).'</b></div>'
    .'<div class="muted">'.e($from->format('d M Y')).' – '.e($to->format('d M Y')).'</div>'
)])

<div class="title">{{ strtoupper($title) }}</div>

<table class="grid">
    <thead>
        <tr>
            @foreach ($columns as $column)
                <th class="{{ $alignRight($column['type']) ? 'right' : '' }}">{{ $column['label'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                @foreach ($columns as $column)
                    <td class="{{ $alignRight($column['type']) ? 'right' : '' }}">{{ $cell($row[$column['key']] ?? null, $column['type']) }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($columns) }}" class="muted">Nothing in this date range.</td></tr>
        @endforelse
        @if ($totals && count($rows) > 0)
            <tr class="total">
                @foreach ($columns as $column)
                    <td class="{{ $alignRight($column['type']) ? 'right' : '' }}">{{ $cell($totals[$column['key']] ?? null, $column['type']) }}</td>
                @endforeach
            </tr>
        @endif
    </tbody>
</table>

<p class="muted" style="margin-top: 10px; font-size: 8pt;">Generated {{ now()->format('d M Y, h:i A') }}</p>
</body>
</html>

<html>
<head>@include('pdf.partials.styles')</head>
<body>
@include('pdf.partials.header', ['slot' => new \Illuminate\Support\HtmlString(
    '<div style="font-size: 12pt;"><b>'.e($date->format('l, d M Y')).'</b></div>'
    .'<div class="muted">'.$events.' '.($events === 1 ? 'event' : 'events').' · '.number_format($guests).' guests</div>'
)])

<div class="title">DAILY EVENT SHEET / দৈনিক অনুষ্ঠান তালিকা</div>

@forelse ($halls as $hall)
    <h3>{{ $hall['name'] }} <span class="muted" style="font-weight: normal;">· seats {{ number_format($hall['capacity']) }}</span></h3>
    <table class="grid">
        <tr>
            <th width="12%">Shift</th>
            <th width="12%">Booking</th>
            <th width="17%">Customer</th>
            <th width="15%">Event / package</th>
            <th width="7%" class="right">Guests</th>
            <th width="19%">Add-ons</th>
            <th>Notes</th>
        </tr>
        @foreach ($hall['rows'] as $row)
            <tr>
                <td><b>{{ $row['shift'] }}</b><br><span class="muted">{{ $row['time'] }}</span></td>
                <td>{{ $row['booking_no'] }}@if ($row['status'] === 'tentative')<br><span class="tag">TENTATIVE</span>@endif</td>
                <td>{{ $row['customer'] }}<br><span class="muted">{{ $row['phone'] }}</span></td>
                <td>{{ $row['event_type'] }}@if ($row['package'])<br><span class="muted">{{ $row['package'] }}</span>@endif</td>
                <td class="right"><b>{{ number_format($row['guests']) }}</b></td>
                <td>{{ $row['addons'] ? implode(', ', $row['addons']) : '—' }}</td>
                <td>{{ $row['notes'] ?? '' }}</td>
            </tr>
        @endforeach
    </table>
@empty
    <p class="muted" style="text-align: center; margin-top: 40px;">No events booked for this day.</p>
@endforelse

<div class="muted" style="margin-top: 14px; font-size: 8pt;">Printed {{ now()->format('d M Y, g:i a') }}</div>
</body>
</html>

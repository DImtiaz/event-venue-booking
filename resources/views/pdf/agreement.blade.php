@php
    $taka = fn (int $n): string => '৳'.number_format($n);
@endphp
<html>
<head>@include('pdf.partials.styles')</head>
<body>
@include('pdf.partials.header', ['slot' => new \Illuminate\Support\HtmlString(
    '<div><span class="muted">Booking No / বুকিং নং:</span> <b>'.e($booking->booking_no).'</b></div>'
    .'<div><span class="muted">Issued / তারিখ:</span> '.now()->format('d M Y').'</div>'
)])

<div class="title">BOOKING AGREEMENT / বুকিং চুক্তিপত্র</div>

<table width="100%">
    <tr>
        <td width="50%" style="vertical-align: top; padding-right: 10px;">
            <h3>Customer / গ্রাহক</h3>
            <b>{{ $booking->customer->name }}</b><br>
            {{ $booking->customer->phone }}@if ($booking->customer->alt_phone), {{ $booking->customer->alt_phone }}@endif<br>
            @if ($booking->customer->address){{ $booking->customer->address }}<br>@endif
            @if ($booking->customer->nid)<span class="muted">NID:</span> {{ $booking->customer->nid }}@endif
        </td>
        <td width="50%" style="vertical-align: top; padding-left: 10px;">
            <h3>Event / অনুষ্ঠান</h3>
            <table class="grid">
                <tr><td class="muted">Date / তারিখ</td><td><b>{{ $booking->event_date->format('l, d M Y') }}</b></td></tr>
                <tr><td class="muted">Shift / শিফট</td><td>{{ $shift }} ({{ $shiftTime }})</td></tr>
                <tr><td class="muted">Hall / হল</td><td>{{ $booking->hall->name }}</td></tr>
                <tr><td class="muted">Event / অনুষ্ঠানের ধরন</td><td>{{ $eventType }}</td></tr>
                <tr><td class="muted">Guests / অতিথি</td><td>{{ number_format($booking->guest_count) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<h3>Price / মূল্য</h3>
<table class="grid">
    <tr><th>Item</th><th class="right" width="22%">Rate</th><th class="right" width="12%">Qty</th><th class="right" width="18%">Amount</th></tr>
    @if ($breakdown)
        <tr>
            <td>Hall rent — {{ $breakdown['hall']['name'] }}</td>
            <td class="right">{{ $taka($breakdown['hall']['rent_per_shift']) }} / shift</td>
            <td class="right">{{ $breakdown['hall']['shifts'] }}</td>
            <td class="right">{{ $taka($breakdown['hall']['amount']) }}</td>
        </tr>
        @if ($breakdown['package'])
            <tr>
                <td>Catering package — {{ $breakdown['package']['name'] }}</td>
                <td class="right">{{ $taka($breakdown['package']['price_per_guest']) }} / guest</td>
                <td class="right">{{ number_format($breakdown['package']['guests']) }}</td>
                <td class="right">{{ $taka($breakdown['package']['amount']) }}</td>
            </tr>
        @endif
        @foreach ($breakdown['addons'] as $addon)
            <tr>
                <td>{{ $addon['name'] }}</td>
                <td class="right">{{ $taka($addon['unit_price']) }}{{ $addon['price_type'] === 'per_guest' ? ' / guest' : '' }}</td>
                <td class="right">{{ number_format($addon['quantity']) }}</td>
                <td class="right">{{ $taka($addon['amount']) }}</td>
            </tr>
        @endforeach
        <tr><td colspan="3" class="right muted">Subtotal</td><td class="right">{{ $taka($breakdown['subtotal']) }}</td></tr>
        @if ($breakdown['vat_amount'] > 0)
            <tr><td colspan="3" class="right muted">VAT {{ rtrim(rtrim(number_format((float) $breakdown['vat_percent'], 2), '0'), '.') }}%</td><td class="right">{{ $taka($breakdown['vat_amount']) }}</td></tr>
        @endif
        @if ($breakdown['discount'] > 0)
            <tr><td colspan="3" class="right muted">Discount</td><td class="right">−{{ $taka($breakdown['discount']) }}</td></tr>
        @endif
    @endif
    <tr class="total"><td colspan="3" class="right">Total / মোট</td><td class="right">{{ $taka($booking->total) }}</td></tr>
</table>
<div class="muted" style="margin-top: 3px;">In words: {{ $totalInWords }}</div>

<h3>Payments / পরিশোধ</h3>
<table width="100%">
    <tr>
        <td width="50%" style="vertical-align: top; padding-right: 10px;">
            <table class="grid">
                <tr><th>Received</th><th>Receipt</th><th class="right">Amount</th></tr>
                @forelse ($booking->payments as $p)
                    <tr><td>{{ $p->paid_on->format('d M Y') }}</td><td>{{ $p->receipt_no }}</td><td class="right">{{ $taka($p->amount) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">No payment yet.</td></tr>
                @endforelse
                <tr class="total"><td colspan="2">Paid / পরিশোধিত</td><td class="right">{{ $taka($paid) }}</td></tr>
                <tr><td colspan="2"><b>Balance due / বাকি</b></td><td class="right"><b>{{ $taka($due) }}</b></td></tr>
            </table>
        </td>
        <td width="50%" style="vertical-align: top; padding-left: 10px;">
            @if ($booking->installments->isNotEmpty())
                <table class="grid">
                    <tr><th>Payment schedule / কিস্তি</th><th class="right">Amount</th></tr>
                    @foreach ($booking->installments as $i)
                        <tr><td>Due by {{ $i->due_date->format('d M Y') }}</td><td class="right">{{ $taka($i->amount) }}</td></tr>
                    @endforeach
                </table>
            @endif
        </td>
    </tr>
</table>

@if (count($venue['terms']) > 0)
    <h3>Terms and cancellation policy / শর্তাবলি</h3>
    <ol style="margin: 0; padding-left: 16px; font-size: 8.5pt; line-height: 1.3;">
        @foreach ($venue['terms'] as $term)
            <li>{{ $term }}</li>
        @endforeach
    </ol>
@endif

@if ($booking->notes)
    <h3>Notes / নোট</h3>
    <div>{{ $booking->notes }}</div>
@endif

<table class="sign" width="100%" style="page-break-inside: avoid;">
    <tr><td width="38%"></td><td width="24%"></td><td width="38%"></td></tr>
    <tr>
        <td class="line">Customer / গ্রাহক<br>{{ $booking->customer->name }}</td>
        <td style="padding: 0;"></td>
        <td class="line">For {{ $venue['name'] }}<br>কর্তৃপক্ষের পক্ষে</td>
    </tr>
</table>
</body>
</html>

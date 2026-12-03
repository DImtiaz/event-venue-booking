@php
    /** @var array{name: string, name_bn: string|null, address: string, phone: string, logo: string|null, footer: string|null} $venue */
    $taka = fn (int $n): string => '৳'.number_format($n);
@endphp
<html>
<head>
<style>
    body { font-family: hindsiliguri; font-size: 9.5pt; color: #1f2937; }
    .muted { color: #6b7280; }
    .header td { vertical-align: middle; }
    .venue { font-size: 15pt; font-weight: bold; }
    .title { text-align: center; margin: 8px 0 10px; }
    .title span { border: 1px solid #1f2937; padding: 4px 18px; font-weight: bold; font-size: 11pt; }
    table.grid { width: 100%; border-collapse: collapse; }
    table.grid td { padding: 5px 6px; border-bottom: 0.5px solid #e5e7eb; vertical-align: top; }
    table.grid td.label { width: 34%; color: #4b5563; }
    .amount { font-size: 14pt; font-weight: bold; }
    .summary td { padding: 3px 6px; }
    .sign td { padding-top: 36px; text-align: center; font-size: 8.5pt; }
    .sign td.line { border-top: 0.5px solid #6b7280; padding-top: 3px; }
    .footer { margin-top: 10px; font-size: 8pt; color: #6b7280; text-align: center; }
</style>
</head>
<body>
<table class="header" width="100%">
    <tr>
        @if ($venue['logo'])
            <td width="18%"><img src="{{ $venue['logo'] }}" style="max-height: 52px; max-width: 110px;"></td>
        @endif
        <td>
            <div class="venue">{{ $venue['name'] }}</div>
            @if ($venue['name_bn'])<div class="bn">{{ $venue['name_bn'] }}</div>@endif
            <div class="muted">{{ $venue['address'] }} · {{ $venue['phone'] }}</div>
        </td>
        <td width="30%" style="text-align: right;">
            <div><span class="muted">Receipt No / <span class="bn">রসিদ নং</span>:</span> <b>{{ $payment->receipt_no }}</b></div>
            <div><span class="muted">Date / <span class="bn">তারিখ</span>:</span> {{ $payment->paid_on->format('d M Y') }}</div>
        </td>
    </tr>
</table>

<div class="title"><span>MONEY RECEIPT / <span class="bn">টাকা প্রাপ্তির রসিদ</span></span></div>

<table class="grid">
    <tr>
        <td class="label">Received with thanks from<br><span class="bn">ধন্যবাদের সাথে গ্রহণ করা হলো</span></td>
        <td><b>{{ $booking->customer->name }}</b><br><span class="muted">{{ $booking->customer->phone }}</span></td>
    </tr>
    <tr>
        <td class="label">Amount / <span class="bn">টাকার পরিমাণ</span></td>
        <td class="amount">{{ $taka($payment->amount) }}</td>
    </tr>
    <tr>
        <td class="label">In words / <span class="bn">কথায়</span></td>
        <td>{{ $inWords }}</td>
    </tr>
    <tr>
        <td class="label">Payment method / <span class="bn">পরিশোধের মাধ্যম</span></td>
        <td>{{ $method }}@if ($payment->transaction_ref) · Ref: {{ $payment->transaction_ref }}@endif</td>
    </tr>
    <tr>
        <td class="label">For booking / <span class="bn">বুকিং</span></td>
        <td>
            <b>{{ $booking->booking_no }}</b> · {{ $booking->hall->name }}<br>
            {{ $booking->event_date->format('d M Y') }} · {{ $shift }} · {{ $eventType }}
        </td>
    </tr>
    @if ($payment->note)
        <tr>
            <td class="label">Note / <span class="bn">নোট</span></td>
            <td>{{ $payment->note }}</td>
        </tr>
    @endif
</table>

<table class="summary" width="60%" style="margin-top: 8px; margin-left: 40%;">
    <tr><td class="muted">Booking total / <span class="bn">মোট</span></td><td align="right">{{ $taka($booking->total) }}</td></tr>
    <tr><td class="muted">Paid to date / <span class="bn">এ পর্যন্ত পরিশোধ</span></td><td align="right">{{ $taka($paidToDate) }}</td></tr>
    <tr><td><b>Balance due / <span class="bn">বাকি</span></b></td><td align="right"><b>{{ $taka(max(0, $booking->total - $paidToDate)) }}</b></td></tr>
</table>

<table class="sign" width="100%">
    <tr><td width="36%"></td><td width="28%"></td><td width="36%"></td></tr>
    <tr>
        <td class="line">Customer signature / <span class="bn">গ্রাহকের স্বাক্ষর</span></td>
        <td style="padding: 0;"></td>
        <td class="line">Received by / <span class="bn">গ্রহণকারী</span>@if ($payment->receiver): {{ $payment->receiver->name }}@endif</td>
    </tr>
</table>

@if ($venue['footer'])
    <div class="footer">{{ $venue['footer'] }}</div>
@endif
</body>
</html>

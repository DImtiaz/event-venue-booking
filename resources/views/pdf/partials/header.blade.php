{{-- Venue letterhead shared by every document. --}}
<table class="header" width="100%">
    <tr>
        @if ($venue['logo'])
            <td width="16%"><img src="{{ $venue['logo'] }}" style="max-height: 52px; max-width: 110px;"></td>
        @endif
        <td>
            <div class="venue">{{ $venue['name'] }}</div>
            @if ($venue['name_bn'])<div>{{ $venue['name_bn'] }}</div>@endif
            <div class="muted">{{ $venue['address'] }} · {{ $venue['phone'] }}</div>
        </td>
        <td width="32%" style="text-align: right;">{{ $slot ?? '' }}</td>
    </tr>
</table>

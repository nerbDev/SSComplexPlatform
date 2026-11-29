<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>My Appointments</title>
    @include('client.appointments.print._styles')
</head>
<body>
<div class="header">
    <h1>MUNICIPALITY OF SUBIC</h1>
    <h2>SUBIC SPORTS COMPLEX</h2>
    <h3>{{ strtoupper($scopeLabel) }}</h3>
</div>

<table class="meta-table">
    <tr><td class="label">Client</td><td>{{ trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? '')) }}</td>
        <td class="label">Date Printed</td><td>{{ $printedAt->format('F j, Y g:i A') }}</td></tr>
    <tr><td class="label">Contact No.</td><td>{{ $client->phone_number ?? '—' }}</td>
        <td class="label">Email</td><td>{{ $client->email ?? '—' }}</td></tr>
</table>

<div class="summary-box">
    <table>
        <tr>
            <td><strong>Total appointments:</strong> {{ $summary['count'] }}</td>
            <td><strong>Total billed (excl. cancelled):</strong> ₱{{ number_format($summary['billed'], 2) }}</td>
            <td><strong>Total paid:</strong> ₱{{ number_format($summary['paid'], 2) }}</td>
        </tr>
        @if(count($summary['by_status']))
            <tr><td colspan="3" class="muted">
                @foreach($summary['by_status'] as $label => $n){{ $label }}: {{ $n }}{{ !$loop->last ? '  ·  ' : '' }}@endforeach
            </td></tr>
        @endif
    </table>
</div>

@if(count($rows))
    <table class="grid">
        <thead>
            <tr>
                <th style="width:9%">Ref. No.</th>
                <th style="width:17%">Activity</th>
                <th style="width:12%">Facility</th>
                <th style="width:14%">Date &amp; Time</th>
                <th style="width:9%">Type</th>
                <th style="width:10%">Status</th>
                <th class="amount" style="width:9%">Total</th>
                <th class="amount" style="width:9%">Paid</th>
                <th style="width:11%">GCash Ref.</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr>
                    <td>{{ $r['ref'] }}</td>
                    <td><strong>{{ $r['activity'] }}</strong></td>
                    <td>{{ $r['facility'] }}</td>
                    <td>{{ $r['date'] }}<br><span class="muted">{{ $r['time'] }}</span></td>
                    <td>{{ $r['type'] }}</td>
                    <td>{{ $r['status'] }}@if($r['resched'])<br><span class="muted">Rescheduled ×{{ $r['resched'] }}</span>@endif</td>
                    <td class="amount">{{ $r['total'] }}</td>
                    <td class="amount">{{ $r['paid'] }}</td>
                    <td>{{ $r['gcash_ref'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <p>No appointments found.</p>
@endif

<p class="note">
    System-generated list of your appointments; not an official Municipal receipt.
    Cancellations are non-refundable. Rescheduling a paid appointment incurs an additional
    {{ \App\Http\Controllers\Client\ReservationController::RESCHEDULING_FEE_PERCENT }}% fee.
</p>

<script type="text/php">
    if (isset($pdf)) {
        $font = $fontMetrics->getFont('DejaVu Sans');
        $pdf->page_text($pdf->get_width() - 110, $pdf->get_height() - 26, "Page {PAGE_NUM} of {PAGE_COUNT}", $font, 8, [0.4, 0.4, 0.4]);
    }
</script>
</body>
</html>
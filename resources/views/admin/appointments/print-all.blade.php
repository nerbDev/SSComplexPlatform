<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Appointments — Subic Sports Complex</title>
    @include('admin.appointments._print-styles')
    <style>@page{size:A4 landscape;margin:12mm;}</style>
</head>
<body>
<div class="toolbar">
    <button type="button" onclick="window.print()">Print</button>
    <button type="button" class="ghost" onclick="window.close()">Close</button>
</div>

<div class="sheet wide">
    <div class="doc-head">
        <div>
            <div class="org">Subic Sports Complex</div>
            <div class="doc-title">Appointment List</div>
        </div>
        <div class="ref">
            Total
            <strong>{{ $total }} {{ \Illuminate\Support\Str::plural('appointment', $total) }}</strong>
        </div>
    </div>

    <div class="meta">
        <span>Showing: <strong>{{ $filterLabel }}</strong></span>
        <span>Sorted by event date</span>
        <span>Printed by <strong>{{ $printedBy }}</strong>, {{ $printedAt }}</span>
    </div>

    @if(count($summary))
        <div class="chips">
            @foreach($summary as $s)
                <span class="chip">{{ $s['label'] }}: {{ $s['n'] }}</span>
            @endforeach
        </div>
    @endif

    @if($total)
        <table class="grid">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Activity</th>
                    <th>Facility</th>
                    <th>Date &amp; time</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $r)
                    <tr>
                        <td>{{ $r['id'] }}</td>
                        <td><strong>{{ $r['client'] }}</strong><br><span class="sub">{{ $r['contact'] ?? '—' }}</span></td>
                        <td>{{ $r['activity'] ?? '—' }}</td>
                        <td>{{ $r['facility'] ?? '—' }}</td>
                        <td>{{ $r['date'] ?? '—' }}<br><span class="sub">{{ $r['time'] }}</span></td>
                        <td>{{ $r['type'] }}</td>
                        <td>{{ $r['status'] }}</td>
                        <td>{{ $r['payment'] ?? '—' }}</td>
                        <td>{{ $r['total'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p style="margin-top:24px;color:var(--muted);">No appointments match this view.</p>
    @endif
</div>
</body>
</html>
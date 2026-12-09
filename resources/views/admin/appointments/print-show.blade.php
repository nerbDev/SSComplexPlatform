<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Appointment #{{ str_pad($id, 6, '0', STR_PAD_LEFT) }} — Subic Sports Complex</title>
    @include('admin.appointments._print-styles')
    <style>@page{size:A4 portrait;margin:14mm;}</style>
</head>
<body>
<div class="toolbar">
    <button type="button" onclick="window.print()">Print</button>
    <button type="button" class="ghost" onclick="window.close()">Close</button>
</div>

<div class="sheet">
    <div class="doc-head">
        <div>
            {{-- Optional logo: <img src="{{ asset('images/logo.png') }}" alt="" height="44"> --}}
            <div class="org">Subic Sports Complex</div>
            <div class="doc-title">Appointment Details</div>
        </div>
        <div class="ref">
            Appointment ID
            <strong>#{{ str_pad($id, 6, '0', STR_PAD_LEFT) }}</strong>
            <span class="badge">{{ $statusLabel }}</span>
        </div>
    </div>

    @foreach($sections as $title => $rows)
        <div class="section">
            <h2>{{ $title }}</h2>
            <table class="kv">
                @foreach($rows as $label => $value)
                    <tr>
                        <th>{{ $label }}</th>
                        <td>{{ filled($value) ? $value : '—' }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach

    @if(count($staff))
        <div class="section">
            <h2>Assigned staff</h2>
            <table class="grid">
                <thead><tr><th>Name</th><th>From</th><th>To</th></tr></thead>
                <tbody>
                    @foreach($staff as $s)
                        <tr>
                            <td><strong>{{ $s['name'] }}</strong></td>
                            <td>{{ $s['from'] ?? '—' }}</td>
                            <td>{{ $s['to'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="signatures">
        <div>Prepared by</div>
        <div>Noted by</div>
        <div>Client signature</div>
    </div>

    <div class="foot">
        <span>Printed by {{ $printedBy }}</span>
        <span>{{ $printedAt }}</span>
    </div>
</div>
</body>
</html>
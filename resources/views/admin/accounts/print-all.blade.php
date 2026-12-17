<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Accounts List</title>
    <style>
        * { box-sizing:border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color:#111; margin:0; padding:30px; }
        .head { display:flex; align-items:center; gap:14px; border-bottom:3px solid #1f7a4d; padding-bottom:12px; margin-bottom:14px; }
        .head img { height:60px; }
        .head h1 { margin:0; font-size:1.2rem; }
        .head p { margin:2px 0 0; font-size:.8rem; color:#555; }
        .meta { font-size:.8rem; color:#333; margin-bottom:12px; line-height:1.6; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:7px 8px; border:1px solid #ccc; font-size:.78rem; }
        th { background:#f3f6f4; }
        thead { display:table-header-group; }      /* repeat header on every printed page */
        tr { page-break-inside:avoid; }
        .cap { text-transform:capitalize; }
        .foot { margin-top:24px; font-size:.75rem; color:#555; display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px; }
        .toolbar { margin-bottom:16px; display:flex; gap:8px; }
        .toolbar button { padding:8px 16px; border:0; border-radius:8px; background:#1f7a4d; color:#fff; font-weight:600; cursor:pointer; }
        @media print { .toolbar { display:none; } body { padding:0; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button onclick="window.print()">🖨 Print</button>
        <button onclick="window.close()" style="background:#667085">Close</button>
    </div>

    <div class="head">
        <img src="{{ asset('images/logo/subic_lgu.png') }}" alt="Subic LGU">
        <div>
            <h1>Subic Sports Complex — User Accounts</h1>
            <p>Online Appointment and Facility Management System</p>
        </div>
    </div>

    <div class="meta">
        <strong>Total records:</strong> {{ $users->count() }}<br>
        <strong>Filters:</strong>
        Role: {{ !empty($filters['role']) ? ucfirst($filters['role']) : 'All' }} |
        Status: {{ ($filters['status'] ?? '') === 'active' ? 'Active' : (($filters['status'] ?? '') === 'inactive' ? 'Not active' : 'All') }} |
        Created from: {{ !empty($filters['from']) ? \Carbon\Carbon::parse($filters['from'])->format('M d, Y') : '—' }} |
        Created to: {{ !empty($filters['to']) ? \Carbon\Carbon::parse($filters['to'])->format('M d, Y') : '—' }}
        @if(!empty($filters['q'])) | Search: "{{ $filters['q'] }}" @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th><th>Name</th><th>Email</th><th>Phone</th>
                <th>Role</th><th>Status</th><th>Date created</th>
            </tr>
        </thead>
        <tbody>
        @forelse($users as $u)
            <tr>
                <td>#{{ $u->id }}</td>
                <td>{{ $u->first_name }} {{ $u->last_name }}</td>
                <td>{{ $u->email }}</td>
                <td>{{ $u->phone_number ?: '—' }}</td>
                <td class="cap">{{ $u->role }}</td>
                <td>{{ $u->is_active ? 'Active' : 'Not active' }}</td>
                <td>{{ optional($u->created_at)->format('M d, Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="7" style="text-align:center;padding:20px">No accounts match the selected filters.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="foot">
        <span>Printed by: {{ $printedBy->first_name }} {{ $printedBy->last_name }}</span>
        <span>Printed on: {{ $printedAt->format('F d, Y h:i A') }}</span>
    </div>
</body>
</html>
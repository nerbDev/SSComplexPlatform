<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Account #{{ $user->id }} - {{ $user->first_name }} {{ $user->last_name }}</title>
    <style>
        * { box-sizing:border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color:#111; margin:0; padding:30px; }
        .sheet { max-width:720px; margin:0 auto; }
        .head { display:flex; align-items:center; gap:14px; border-bottom:3px solid #1f7a4d; padding-bottom:12px; margin-bottom:20px; }
        .head img { height:60px; }
        .head h1 { margin:0; font-size:1.2rem; }
        .head p { margin:2px 0 0; font-size:.8rem; color:#555; }
        h2 { font-size:1rem; margin:0 0 10px; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:9px 10px; border:1px solid #ccc; font-size:.9rem; }
        th { width:35%; background:#f3f6f4; }
        .badge { font-weight:700; text-transform:capitalize; }
        .foot { margin-top:30px; font-size:.75rem; color:#555; display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px; }
        .sign { margin-top:50px; display:flex; justify-content:flex-end; }
        .sign div { border-top:1px solid #111; width:220px; text-align:center; padding-top:4px; font-size:.8rem; }
        .toolbar { max-width:720px; margin:0 auto 16px; display:flex; gap:8px; }
        .toolbar button { padding:8px 16px; border:0; border-radius:8px; background:#1f7a4d; color:#fff; font-weight:600; cursor:pointer; }
        @media print { .toolbar { display:none; } body { padding:0; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button onclick="window.print()">🖨 Print</button>
        <button onclick="window.close()" style="background:#667085">Close</button>
    </div>

    <div class="sheet">
        <div class="head">
            <img src="{{ asset('images/logo/subic_lgu.png') }}" alt="Subic LGU">
            <div>
                <h1>Subic Sports Complex — Account Record</h1>
                <p>Online Appointment and Facility Management System</p>
            </div>
        </div>

        <h2>Account #{{ $user->id }}</h2>
        <table>
            <tr><th>Full name</th><td>{{ $user->first_name }} {{ $user->last_name }}</td></tr>
            <tr><th>Email</th><td>{{ $user->email }}</td></tr>
            <tr><th>Phone number</th><td>{{ $user->phone_number ?: '—' }}</td></tr>
            <tr><th>Role</th><td class="badge">{{ $user->role }}</td></tr>
            <tr><th>Status</th><td class="badge">{{ $user->is_active ? 'Active' : 'Not active' }}</td></tr>
            <tr><th>Date created</th><td>{{ optional($user->created_at)->format('F d, Y h:i A') }}</td></tr>
            <tr><th>Last updated</th><td>{{ optional($user->updated_at)->format('F d, Y h:i A') }}</td></tr>
        </table>

        <div class="sign"><div>Admin signature</div></div>

        <div class="foot">
            <span>Printed by: {{ $printedBy->first_name }} {{ $printedBy->last_name }}</span>
            <span>Printed on: {{ $printedAt->format('F d, Y h:i A') }}</span>
        </div>
    </div>
</body>
</html>
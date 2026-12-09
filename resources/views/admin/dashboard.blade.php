@extends('layouts.admin')

@section('title', 'Dashboard')

@push('styles')
<style>
    .grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-bottom:18px;}
    .grid-2{display:grid;grid-template-columns:2.1fr 1fr;gap:18px;margin-bottom:18px;}
    .grid-2b{display:grid;grid-template-columns:1.7fr 1fr;gap:18px;margin-bottom:18px;}
    .grid-2c{display:grid;grid-template-columns:1fr 1fr;gap:18px;}
    .table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;}
    .table-scroll table{min-width:560px;}

    @media (max-width: 1180px){
        .grid-3{grid-template-columns:repeat(2,1fr);}
    }
    @media (max-width: 980px){
        .grid-2,.grid-2b,.grid-2c{grid-template-columns:1fr;}
    }
    @media (max-width: 640px){
        .grid-3{grid-template-columns:1fr;}
    }

    .stat-value{font-size:26px;font-weight:800;letter-spacing:-.4px;margin:2px 0 6px;}
    .stat-label{font-size:12.5px;font-weight:700;color:var(--ink-600);}
    .stat-row{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;}
    .spark{display:flex;align-items:flex-end;gap:3px;height:40px;}
    .spark i{display:block;width:6px;border-radius:3px 3px 0 0;background:var(--green-100);}
    .spark i.hi{background:var(--green-500);}
    .spark i.peak{background:var(--orange-500);}
    .stat-foot{margin-top:10px;font-size:11.5px;color:var(--ink-400);}

    /* top barangays inside the stat cards */
    .tops{margin-top:12px;display:flex;flex-direction:column;gap:7px;}
    .top-row{display:grid;grid-template-columns:minmax(0,1fr) 80px 28px;gap:10px;align-items:center;font-size:12px;font-weight:700;}
    .top-row .nm{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .top-row .tb{height:6px;border-radius:99px;background:rgba(14,28,23,.08);overflow:hidden;}
    .top-row .tb i{display:block;height:100%;background:var(--green-500);border-radius:99px;}
    .top-row .ct{text-align:right;color:var(--ink-600);}

    /* day tabs + week navigation */
    .week-nav{display:flex;align-items:center;gap:6px;}
    .week-nav a{width:30px;height:30px;border-radius:9px;display:flex;align-items:center;justify-content:center;background:var(--green-050);border:1px solid var(--line);font-weight:800;color:var(--ink-600);}
    .week-nav .lbl{font-size:12px;font-weight:700;color:var(--ink-600);padding:0 6px;}
    .day-tabs{display:flex;gap:6px;flex-wrap:wrap;}
    .day-tab{
        font-family:inherit;font-size:12px;font-weight:700;color:var(--ink-600);background:transparent;
        padding:7px 12px;border-radius:9px;cursor:pointer;border:1px solid transparent;
    }
    .day-tab:hover{background:var(--green-050);}
    .day-tab.active{background:var(--green-600);color:#fff;}
    .day-tab.today:not(.active){border-color:var(--green-500);}
    .day-tab .count{display:inline-block;margin-left:5px;font-size:10px;background:rgba(255,255,255,.25);border-radius:999px;padding:0 5px;}
    .day-tab:not(.active) .count{background:var(--green-100);color:var(--green-700);}
    .sched-day{font-size:12.5px;font-weight:700;color:var(--ink-600);margin:12px 0 2px;}

    .sched-table{width:100%;border-collapse:collapse;margin-top:6px;}
    .sched-table th{text-align:left;font-size:11px;text-transform:none;color:var(--ink-400);font-weight:700;padding:8px 10px;border-bottom:1px solid var(--line);}
    .sched-table td{padding:12px 10px;font-size:13px;border-bottom:1px solid var(--line);vertical-align:middle;}
    .sched-table tr:last-child td{border-bottom:none;}
    .client-cell{display:flex;align-items:center;gap:9px;font-weight:700;}
    .client-avatar{width:28px;height:28px;border-radius:8px;background:var(--green-100);color:var(--green-700);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex-shrink:0;}
    .unit-pill{font-size:11.5px;font-weight:700;padding:4px 10px;border-radius:999px;background:var(--green-050);color:var(--green-700);border:1px solid var(--green-100);white-space:nowrap;}
    .status-pill{font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;white-space:nowrap;}
    .status-pill.confirmed{background:var(--green-100);color:var(--green-700);}
    .status-pill.pending{background:var(--orange-100);color:#a85b1f;}
    .status-pill.completed{background:#eef2f0;color:var(--ink-600);}

    /* week overview card */
    .overview-total{font-size:34px;font-weight:800;letter-spacing:-.5px;}
    .overview-sub{font-size:12px;color:var(--ink-400);font-weight:600;margin-top:2px;}
    .track-row{display:flex;align-items:center;gap:12px;margin-top:16px;padding-top:14px;border-top:1px dashed var(--line);}
    .track-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;}
    .track-icon.paid{background:var(--green-100);color:var(--green-700);}
    .track-icon.free{background:var(--orange-100);color:var(--orange-500);}
    .track-name{font-size:13px;font-weight:700;}
    .track-count{font-size:11.5px;color:var(--ink-400);}
    .track-pct{margin-left:auto;font-weight:800;font-size:13px;}

    /* available hours table */
    .hours-table{width:100%;border-collapse:collapse;}
    .hours-table th{text-align:left;font-size:11px;color:var(--ink-400);font-weight:700;padding:8px 10px;border-bottom:1px solid var(--line);}
    .hours-table td{padding:12px 10px;font-size:13px;border-bottom:1px solid var(--line);}
    .hours-table tr:last-child td{border-bottom:none;}
    .unit-cell{display:flex;align-items:center;gap:10px;font-weight:700;}
    .unit-dot{width:9px;height:9px;border-radius:3px;}
    .bar-track{width:70px;height:6px;border-radius:99px;background:var(--green-050);overflow:hidden;}
    .bar-fill{height:100%;border-radius:99px;background:var(--green-500);}
    .bar-fill.warn{background:var(--orange-500);}
    .date-chip{font-family:inherit;font-size:12px;font-weight:700;color:var(--ink-600);background:var(--green-050);border:1px solid var(--line);padding:5px 9px;border-radius:9px;}

    /* after-hours notice inside the available-hours card */
    .hours-warn{
        margin-top:10px;padding:9px 12px;border-radius:10px;font-size:12px;font-weight:600;
        background:var(--orange-100);color:#a85b1f;border:1px solid rgba(239,141,61,.35);
    }
    .after-tag{
        display:inline-block;margin-left:6px;padding:1px 7px;border-radius:999px;font-size:10.5px;font-weight:700;
        background:var(--orange-100);color:#a85b1f;white-space:nowrap;
    }

    /* room status panel */
    .room-item{margin-bottom:16px;}
    .room-item:last-child{margin-bottom:0;}
    .room-top{display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:6px;}
    .room-top .name{font-weight:700;}
    .room-top .pct{font-weight:800;}
    .room-track{height:9px;border-radius:99px;background:var(--green-050);overflow:hidden;}
    .room-fill{height:100%;border-radius:99px;}

    /* needs attention + recent activity */
    .att-row{display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--line);}
    .att-row:last-child{border-bottom:none;}
    .att-row .n{min-width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;background:var(--green-100);color:var(--green-700);}
    .att-row .n.warn{background:var(--orange-100);color:#a85b1f;}
    .att-row .n.info{background:#e6f0fb;color:#2b5d9b;}
    .att-row .n.zero{background:#eef2f0;color:var(--ink-600);}
    .att-row .t{font-size:13px;font-weight:700;}
    .att-row .h{font-size:11.5px;color:var(--ink-400);font-weight:600;}
    .att-row .go{margin-left:auto;font-size:12px;font-weight:700;color:var(--green-700);white-space:nowrap;}
    .act-row{display:flex;gap:10px;padding:10px 0;border-bottom:1px solid var(--line);font-size:12.5px;}
    .act-row:last-child{border-bottom:none;}
    .act-dot{width:8px;height:8px;border-radius:50%;background:var(--green-500);margin-top:5px;flex-shrink:0;}
    .act-row .w{font-weight:800;}
    .act-row .when{color:var(--ink-400);font-size:11px;font-weight:600;margin-top:2px;}
</style>
@endpush

@section('content')

@php
    $statCards = [
        ['title' => 'Clients per Barangay', 'card' => $clientsPerBarangay, 'foot' => 'new this month'],
        ['title' => 'Appointments per Barangay', 'card' => $appointmentsPerBarangay, 'foot' => 'requested this month'],
    ];
@endphp

<div class="grid-3">
    @foreach($statCards as $sc)
        @php $c = $sc['card']; @endphp
        <div class="card">
            <div class="stat-label">{{ $sc['title'] }}</div>
            <div class="stat-row">
                <div>
                    <div class="stat-value">{{ number_format($c['total']) }}</div>
                    <span class="trend {{ $c['trend'] >= 0 ? 'up' : 'down' }}">
                        {{ $c['trend'] >= 0 ? '↑' : '↓' }} {{ abs($c['trend']) }}% vs last month
                    </span>
                </div>
                <div class="spark" title="Last 8 weeks">
                    @forelse($c['series'] as $v)
                        <i style="height:{{ max(4, $v) }}%" class="{{ $loop->last ? 'peak' : 'hi' }}"></i>
                    @empty
                        @for($i=0;$i<8;$i++)<i style="height:6%"></i>@endfor
                    @endforelse
                </div>
            </div>

            <div class="tops">
                @forelse($c['top'] as $t)
                    <div class="top-row"><span class="nm" title="{{ $t['name'] }}">{{ $t['name'] }}</span><span class="tb"><i style="width:{{ $t['pct'] }}%"></i></span><span class="ct">{{ $t['count'] }}</span></div>
                @empty
                    <div class="stat-foot" style="margin-top:0;">{{ $c['ready'] ? 'No barangay data yet.' : 'Run the barangay migration to see the breakdown.' }}</div>
                @endforelse
            </div>
            <div class="stat-foot">{{ $c['new'] }} {{ $sc['foot'] }} · sparkline = last 8 weeks</div>
        </div>
    @endforeach

    {{-- Total Appointments in Current Week --}}
    <div class="card">
        <div class="stat-label">Total Appointments This Week</div>
        <div class="stat-row">
            <div>
                <div class="stat-value">{{ $appointmentsThisWeek['total'] }}</div>
                <span class="trend {{ $appointmentsThisWeek['trend'] >= 0 ? 'up' : 'down' }}">
                    {{ $appointmentsThisWeek['trend'] >= 0 ? '↑' : '↓' }} {{ abs($appointmentsThisWeek['trend']) }}% than last week
                </span>
            </div>
            <div class="spark">
                @forelse($appointmentsThisWeek['series'] as $v)
                    <i style="height:{{ max(4, $v) }}%" class="{{ $loop->last ? 'peak' : 'hi' }}"></i>
                @empty
                    @for($i=0;$i<7;$i++)<i style="height:6%"></i>@endfor
                @endforelse
            </div>
        </div>
        <div class="stat-foot">Mon – Sun, current week · cancelled bookings not counted</div>
    </div>
</div>

<div class="grid-2">
    {{-- Appointment Schedule --}}
    <div class="card">
        <div class="card-head">
            <div class="card-title">Appointment Schedule</div>
            <div class="week-nav">
                <a href="{{ route('admin.dashboard', array_filter(['week' => $weekOffset - 1, 'date' => request('date')], fn($v) => $v !== null)) }}" title="Previous week">‹</a>
                <span class="lbl">{{ $weekOffset === 0 ? 'This week' : $weekLabel }}</span>
                <a href="{{ route('admin.dashboard', array_filter(['week' => $weekOffset + 1, 'date' => request('date')], fn($v) => $v !== null)) }}" title="Next week">›</a>
            </div>
        </div>

        <div class="day-tabs" id="dayTabs">
            @foreach($scheduleDays as $day)
                <button type="button" class="day-tab {{ $day['is_selected'] ? 'active' : '' }} {{ $day['is_today'] ? 'today' : '' }}" data-date="{{ $day['date'] }}">
                    {{ $day['label'] }} <span class="count">{{ $day['count'] }}</span>
                </button>
            @endforeach
        </div>
        <div class="sched-day" id="schedDay">{{ $scheduleLabel }}</div>

        <div id="schedBody">
            @if(!empty($scheduleAppointments))
                <div class="table-scroll">
                <table class="sched-table">
                    <thead><tr><th>Time</th><th>Client</th><th>Activity</th><th>Unit</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($scheduleAppointments as $appt)
                            <tr>
                                <td class="muted">{{ $appt['time'] }}</td>
                                <td><div class="client-cell"><div class="client-avatar">{{ $appt['initials'] }}</div>{{ $appt['client_name'] }}</div></td>
                                <td>{{ $appt['activity'] }}</td>
                                <td><span class="unit-pill">{{ $appt['unit'] }}</span></td>
                                <td><span class="status-pill {{ $appt['status_class'] }}">{{ $appt['status'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            @else
                <div class="empty-state">
                    <div class="e-icon">📅</div>
                    <div class="e-title">No appointments on this day</div>
                    <div class="e-sub">Bookings for the selected day will appear here.</div>
                </div>
            @endif
        </div>
    </div>

    {{-- This Week Overview (paid vs free-use) --}}
    <div class="card">
        <div class="card-head"><div class="card-title">This Week Overview</div></div>
        <div class="overview-total">{{ $weekOverview['total'] }}</div>
        <div class="overview-sub">Appointments scheduled for this week</div>

        <div class="track-row">
            <div class="track-icon paid">₱</div>
            <div><div class="track-name">Paid Appointments</div><div class="track-count">{{ $weekOverview['paid'] }} bookings</div></div>
            <div class="track-pct">{{ $weekOverview['paid_pct'] }}%</div>
        </div>
        <div class="track-row">
            <div class="track-icon free">✓</div>
            <div><div class="track-name">Free-use Appointments</div><div class="track-count">{{ $weekOverview['free_use'] }} bookings</div></div>
            <div class="track-pct">{{ $weekOverview['free_use_pct'] }}%</div>
        </div>
    </div>
</div>

<div class="grid-2b">
    {{-- Available Hours --}}
    <div class="card">
        <div class="card-head">
            <div class="card-title">Available Hours · {{ $asOfLabel }}</div>
            <form method="GET" action="{{ route('admin.dashboard') }}">
                @if($weekOffset)<input type="hidden" name="week" value="{{ $weekOffset }}">@endif
                <input class="date-chip" type="date" name="date" value="{{ $asOfDate }}" onchange="this.form.submit()" title="Pick a date">
            </form>
        </div>

        @if(!empty($availableHours))
            <div class="table-scroll">
            <table class="hours-table">
                <thead>
                    <tr><th>Unit</th><th>Capacity</th><th>Booked</th><th>Blocked</th><th>Utilization</th><th>Status</th><th>Available</th></tr>
                </thead>
                <tbody>
                    @foreach($availableHours as $unit)
                        <tr>
                            <td><div class="unit-cell"><span class="unit-dot" style="background: {{ $unit['color'] }}"></span>{{ $unit['name'] }}</div></td>
                            <td class="muted">{{ number_format($unit['capacity']) }} pax</td>
                            <td class="muted">
                                {{ $unit['booked_hours'] }} hrs
                                @if($unit['after_hours'] > 0)
                                    <span class="after-tag" title="Booked time outside the operating hours ({{ $hoursWindow['label'] }}) — not counted in this table">+{{ $unit['after_hours'] }} outside hrs</span>
                                @endif
                            </td>
                            <td class="muted" title="Planned maintenance and blocked slots">{{ $unit['blocked_hours'] }} hrs</td>
                            <td><div class="bar-track"><div class="bar-fill {{ $unit['utilization'] >= 80 ? 'warn' : '' }}" style="width:{{ $unit['utilization'] }}%"></div></div></td>
                            <td><span class="status-pill {{ $unit['status'] === 'Open' ? 'confirmed' : 'pending' }}">{{ $unit['status'] }}</span></td>
                            <td><strong>{{ $unit['available_hours'] }} hrs</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
            <div class="stat-foot">Operating day {{ $hoursWindow['label'] }}. Bookings, planned maintenance and blocked slots all reduce availability.</div>
            @if($hoursWindow['has_outside'])
                <div class="hours-warn">
                    Some bookings on this date fall outside the operating day ({{ $hoursWindow['label'] }}), so they are not counted in these hours. Review them in the Appointment Schedule above.
                </div>
            @endif
        @else
            <div class="empty-state">
                <div class="e-icon">🏟️</div>
                <div class="e-title">No facility data yet</div>
                <div class="e-sub">Function units will appear once configured.</div>
            </div>
        @endif
    </div>

    {{-- Facility Occupancy --}}
    <div class="card">
        <div class="card-head">
            <div class="card-title">Facility Occupancy</div>
            <div class="dropdown-chip" style="cursor:default;">{{ $asOfLabel }}</div>
        </div>

        @if(!empty($roomStatus))
            @foreach($roomStatus as $room)
                <div class="room-item">
                    <div class="room-top"><span class="name">{{ $room['name'] }}</span><span class="pct">{{ $room['percent'] }}%</span></div>
                    <div class="room-track"><div class="room-fill" style="width:{{ $room['percent'] }}%; background:{{ $room['percent'] >= 80 ? 'var(--orange-500)' : 'var(--green-500)' }}"></div></div>
                </div>
            @endforeach
        @else
            <div class="empty-state">
                <div class="e-icon">📍</div>
                <div class="e-title">No occupancy data</div>
                <div class="e-sub">Occupancy fills in as slots get booked.</div>
            </div>
        @endif
    </div>
</div>

<div style="margin-bottom:18px;">
    @include('partials.blocked-dates', [
        'limit'     => 6,
        'title'     => 'Upcoming blocked dates',
        'manageUrl' => route('admin.blocked-dates.index'),
    ])
</div>

<div class="grid-2c">
    {{-- Needs attention (shared + focus-area items) --}}
    <div class="card">
        <div class="card-head"><div class="card-title">Needs your attention</div></div>
        @forelse($attention as $a)
            <div class="att-row">
                <div class="n {{ $a['count'] ? $a['tone'] : 'zero' }}">{{ $a['count'] }}</div>
                <div><div class="t">{{ $a['label'] }}</div><div class="h">{{ $a['hint'] }}</div></div>
                <a class="go" href="{{ $a['url'] }}">Open →</a>
            </div>
        @empty
            <div class="empty-state"><div class="e-icon">✔</div><div class="e-title">All caught up</div></div>
        @endforelse
    </div>

    {{-- Recent activity (audit trail) --}}
    <div class="card">
        <div class="card-head">
            <div class="card-title">Recent activity</div>
            <a class="dropdown-chip" href="{{ route('admin.audit.index') }}">Audit trail →</a>
        </div>
        @forelse($recentActivity as $r)
            <div class="act-row">
                <span class="act-dot"></span>
                <div><div><span class="w">{{ $r['who'] }}</span> — {{ $r['text'] }}</div><div class="when">{{ $r['when'] }}</div></div>
            </div>
        @empty
            <div class="empty-state"><div class="e-icon">🕑</div><div class="e-title">No activity yet</div><div class="e-sub">Actions across the system will be listed here.</div></div>
        @endforelse
    </div>
</div>

@endsection

@push('scripts')
<script>
    const SCHEDULE_URL = @json($scheduleUrl);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function renderRows(rows){
        const box = document.getElementById('schedBody');
        if (!rows.length) {
            box.innerHTML = '<div class="empty-state"><div class="e-icon">📅</div><div class="e-title">No appointments on this day</div><div class="e-sub">Bookings for the selected day will appear here.</div></div>';
            return;
        }
        box.innerHTML = '<div class="table-scroll"><table class="sched-table"><thead><tr><th>Time</th><th>Client</th><th>Activity</th><th>Unit</th><th>Status</th></tr></thead><tbody>' +
            rows.map(r => `<tr>
                <td class="muted">${esc(r.time)}</td>
                <td><div class="client-cell"><div class="client-avatar">${esc(r.initials)}</div>${esc(r.client_name)}</div></td>
                <td>${esc(r.activity)}</td>
                <td><span class="unit-pill">${esc(r.unit)}</span></td>
                <td><span class="status-pill ${esc(r.status_class)}">${esc(r.status)}</span></td>
            </tr>`).join('') + '</tbody></table></div>';
    }

    document.querySelectorAll('#dayTabs .day-tab').forEach(tab => {
        tab.addEventListener('click', async () => {
            document.querySelectorAll('#dayTabs .day-tab').forEach(t => t.classList.toggle('active', t === tab));
            document.getElementById('schedBody').innerHTML = '<div class="empty-state"><div class="e-sub">Loading…</div></div>';
            try {
                const res = await fetch(SCHEDULE_URL + '?date=' + encodeURIComponent(tab.dataset.date), { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error(res.status);
                const data = await res.json();
                document.getElementById('schedDay').textContent = data.label;
                renderRows(data.rows);
            } catch (e) {
                document.getElementById('schedBody').innerHTML = '<div class="empty-state"><div class="e-title">Couldn\'t load that day</div><div class="e-sub">Please try again.</div></div>';
            }
        });
    });
</script>
@endpush
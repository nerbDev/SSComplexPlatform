@extends('layouts.admin')

@section('title', 'Blocked Dates')

@push('styles')
<style>
    .bd-toolbar{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;}
    .bd-tabs{display:flex;gap:8px;}
    .bd-tab{padding:7px 14px;border-radius:999px;font-size:12.5px;font-weight:700;border:1px solid var(--line);background:rgba(255,255,255,.7);}
    .bd-tab.on{background:var(--green-600);border-color:var(--green-600);color:#fff;}
    .bd-table{width:100%;border-collapse:collapse;font-size:13px;}
    .bd-table th,.bd-table td{text-align:left;padding:10px 8px;border-bottom:1px solid var(--line);vertical-align:top;}
    .bd-chip{display:inline-block;padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:700;background:var(--orange-100);color:#a85b1f;}
    .bd-chip.all{background:var(--green-100);color:var(--green-700);}
    .bd-actions{display:flex;gap:6px;}
    .bd-btn{padding:6px 11px;border-radius:9px;font-size:12px;font-weight:700;cursor:pointer;border:1px solid var(--line);background:#fff;color:var(--ink-900);}
    .bd-btn.danger{color:#a04a26;border-color:rgba(180,80,44,.35);}
    .bd-btn.primary{background:var(--green-600);border-color:var(--green-600);color:#fff;padding:10px 16px;font-size:13px;}
    .bd-modal{max-width:440px;text-align:left;max-height:92vh;overflow-y:auto;}
    .bd-field{margin-bottom:12px;}
    .bd-field label{display:block;font-size:12.5px;font-weight:700;color:var(--ink-600);margin-bottom:5px;}
    .bd-field input[type=date],.bd-field input[type=time],.bd-field input[type=text],.bd-field select{
        width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:10px;font-family:inherit;font-size:13.5px;background:#fff;color:var(--ink-900);
    }
    .bd-row2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
    .bd-check{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;margin:4px 0 12px;}
    .bd-error{color:var(--orange-500);font-size:12px;font-weight:700;margin-bottom:12px;}
</style>
@endpush

@section('content')
<div class="card">
    @if($errors->any())
        <div class="bd-error">{{ $errors->first() }}</div>
    @endif

    <div class="bd-toolbar">
        <div class="bd-tabs">
            <a class="bd-tab {{ $showPast ? '' : 'on' }}" href="{{ route('admin.blocked-dates.index') }}">Upcoming</a>
            <a class="bd-tab {{ $showPast ? 'on' : '' }}" href="{{ route('admin.blocked-dates.index', ['show' => 'past']) }}">Past</a>
        </div>
        <button type="button" class="bd-btn primary" onclick="openBlockModal()">+ Block a date</button>
    </div>

    @if($blocks->isEmpty())
        <div class="empty-state">
            <div class="e-icon">⛔</div>
            <div class="e-title">{{ $showPast ? 'No past blocks' : 'No blocked dates yet' }}</div>
            <div class="e-sub">Blocked dates and hours can't be booked by clients.</div>
        </div>
    @else
        <div class="table-scroll">
            <table class="bd-table">
                <thead><tr><th>Date</th><th>Time</th><th>Facility</th><th>Reason</th><th></th></tr></thead>
                <tbody>
                @foreach($blocks as $b)
                    <tr>
                        <td><strong>{{ $b->date->format('D, M j, Y') }}</strong></td>
                        <td>{{ $b->timeLabel() }}</td>
                        <td><span class="bd-chip {{ $b->unit ? '' : 'all' }}">{{ $b->unitLabel() }}</span></td>
                        <td>{{ $b->reason }}</td>
                        <td>
                            <div class="bd-actions">
                                <button type="button" class="bd-btn"
                                    data-url="{{ route('admin.blocked-dates.update', $b) }}"
                                    data-date="{{ $b->date->toDateString() }}"
                                    data-unit="{{ $b->unit }}"
                                    data-start="{{ $b->startHm() }}"
                                    data-end="{{ $b->endHm() }}"
                                    data-reason="{{ $b->reason }}"
                                    onclick="openEditModal(this)">Edit</button>
                                <button type="button" class="bd-btn danger"
                                    data-url="{{ route('admin.blocked-dates.destroy', $b) }}"
                                    data-label="{{ $b->date->format('M j, Y') }} ({{ $b->timeLabel() }})"
                                    onclick="openDeleteModal(this)">Remove</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Add / Edit modal (one form, reused) --}}
<div class="modal-overlay" id="blockModal">
    <div class="modal-box bd-modal">
        <div class="modal-title" id="blockModalTitle" style="text-align:left;">Block a date</div>
        <form method="POST" id="blockForm" action="{{ route('admin.blocked-dates.store') }}">
            @csrf
            <input type="hidden" name="_method" id="blockMethod" value="POST" disabled>

            <div class="bd-row2">
                <div class="bd-field">
                    <label id="dateLabel">Date</label>
                    <input type="date" name="date" id="bdDate" min="{{ now()->toDateString() }}" required>
                </div>
                <div class="bd-field" id="endDateWrap">
                    <label>Until (optional)</label>
                    <input type="date" name="end_date" id="bdEndDate" min="{{ now()->toDateString() }}">
                </div>
            </div>

            <div class="bd-field">
                <label>Facility</label>
                <select name="unit" id="bdUnit">
                    <option value="">All facilities</option>
                    @foreach($facilities as $f)
                        <option value="{{ $f->name }}">{{ $f->name }}</option>
                    @endforeach
                </select>
            </div>

            <label class="bd-check"><input type="checkbox" id="bdHoursToggle"> Block specific hours only (otherwise the whole day)</label>

            <div class="bd-row2" id="bdHoursRow" style="display:none;">
                <div class="bd-field"><label>From</label><input type="time" name="start_time" id="bdStart" disabled></div>
                <div class="bd-field"><label>To</label><input type="time" name="end_time" id="bdEnd" disabled></div>
            </div>

            <div class="bd-field">
                <label>Reason</label>
                <input type="text" name="reason" id="bdReason" maxlength="255" placeholder="e.g. Municipal event, maintenance, holiday" required>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeBlockModal()">Cancel</button>
                <button type="submit" class="btn-logout" style="background:var(--green-600);border-color:var(--green-600);" id="blockSubmit">Save</button>
            </div>
        </form>
    </div>
</div>

{{-- Delete modal --}}
<div class="modal-overlay" id="deleteModal">
    <div class="modal-box">
        <div class="modal-icon">⛔</div>
        <div class="modal-title">Remove this block?</div>
        <div class="modal-text" id="deleteText">This date or time will become bookable again.</div>
        <form method="POST" id="deleteForm">
            @csrf @method('DELETE')
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="document.getElementById('deleteModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="btn-logout">Remove</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const STORE_URL = @json(route('admin.blocked-dates.store'));
    const el = id => document.getElementById(id);

    function setHours(on, start = '', end = '') {
        el('bdHoursToggle').checked = on;
        el('bdHoursRow').style.display = on ? 'grid' : 'none';
        el('bdStart').disabled = !on; el('bdEnd').disabled = !on;
        el('bdStart').required = on;  el('bdEnd').required = on;
        el('bdStart').value = on ? start : ''; el('bdEnd').value = on ? end : '';
    }
    el('bdHoursToggle').addEventListener('change', e => setHours(e.target.checked));

    function openBlockModal() {
        el('blockModalTitle').textContent = 'Block a date';
        el('blockForm').action = STORE_URL;
        el('blockMethod').disabled = true;
        el('endDateWrap').style.display = 'block';
        el('bdDate').value = ''; el('bdEndDate').value = '';
        el('bdUnit').value = ''; el('bdReason').value = '';
        setHours(false);
        el('blockModal').classList.add('show');
    }

    function openEditModal(btn) {
        const d = btn.dataset;
        el('blockModalTitle').textContent = 'Edit blocked date';
        el('blockForm').action = d.url;
        el('blockMethod').value = 'PUT'; el('blockMethod').disabled = false;
        el('endDateWrap').style.display = 'none';
        el('bdEndDate').value = '';
        el('bdDate').value = d.date;
        el('bdUnit').value = d.unit || '';
        el('bdReason').value = d.reason || '';
        setHours(!!d.start, d.start, d.end);
        el('blockModal').classList.add('show');
    }

    function closeBlockModal() { el('blockModal').classList.remove('show'); }

    function openDeleteModal(btn) {
        el('deleteForm').action = btn.dataset.url;
        el('deleteText').textContent = `${btn.dataset.label} will become bookable again.`;
        el('deleteModal').classList.add('show');
    }

    ['blockModal', 'deleteModal'].forEach(id => el(id).addEventListener('click', e => {
        if (e.target === el(id)) el(id).classList.remove('show');
    }));
</script>
@endpush
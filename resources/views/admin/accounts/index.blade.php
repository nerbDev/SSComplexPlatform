@extends('layouts.admin')

@section('content')
<style>
    .acc-wrap { display:flex; flex-direction:column; gap:16px; }
    .acc-head { display:flex; flex-wrap:wrap; gap:12px; align-items:center; justify-content:space-between; }
    .acc-head h1 { font-size:1.4rem; margin:0; }
    .acc-btn { border:0; border-radius:10px; padding:9px 14px; font-size:.85rem; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:6px; }
    .acc-btn.primary { background:#1f7a4d; color:#fff; }
    .acc-btn.ghost { background:#eef3f0; color:#1f3d2e; }
    .acc-btn.warn { background:#fff1e0; color:#b45f06; }
    .acc-btn.danger { background:#fde8e8; color:#b42318; }
    .acc-btn.sm { padding:6px 10px; font-size:.78rem; }
    .acc-stats { display:flex; flex-wrap:wrap; gap:10px; }
    .acc-stat { background:#fff; border-radius:12px; padding:10px 16px; box-shadow:0 1px 4px rgba(0,0,0,.08); font-size:.85rem; }
    .acc-stat b { display:block; font-size:1.2rem; }
    .acc-filters { background:#fff; border-radius:12px; padding:14px; box-shadow:0 1px 4px rgba(0,0,0,.08);
        display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:10px; align-items:end; }
    .acc-filters label { font-size:.75rem; font-weight:600; display:block; margin-bottom:4px; color:#475467; }
    .acc-filters input, .acc-filters select, .acc-modal input, .acc-modal select {
        width:100%; padding:8px 10px; border:1px solid #d0d5dd; border-radius:8px; font-size:.85rem; background:#fff; }
    .acc-table-wrap { background:#fff; border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.08); overflow-x:auto; }
    .acc-table { width:100%; border-collapse:collapse; min-width:760px; }
    .acc-table th, .acc-table td { padding:11px 14px; text-align:left; font-size:.85rem; border-bottom:1px solid #eef0f2; vertical-align:middle; }
    .acc-table th { background:#f6f8f7; font-size:.75rem; text-transform:uppercase; letter-spacing:.03em; color:#475467; }
    .acc-badge { padding:3px 10px; border-radius:999px; font-size:.72rem; font-weight:700; }
    .acc-badge.active { background:#dcf5e7; color:#14683d; }
    .acc-badge.inactive { background:#fde8e8; color:#b42318; }
    .acc-badge.role { background:#e8f0fe; color:#1d4ed8; text-transform:capitalize; }
    .acc-actions { display:flex; flex-wrap:wrap; gap:6px; }
    .acc-alert { padding:10px 14px; border-radius:10px; font-size:.85rem; }
    .acc-alert.ok { background:#dcf5e7; color:#14683d; }
    .acc-alert.err { background:#fde8e8; color:#b42318; }
    .acc-empty { text-align:center; padding:30px; color:#667085; }

    .acc-modal { position:fixed; inset:0; background:rgba(0,0,0,.45); display:none; align-items:center; justify-content:center; padding:16px; z-index:2000; }
    .acc-modal.open { display:flex; }
    .acc-card { background:#fff; border-radius:14px; width:100%; max-width:520px; max-height:92vh; overflow-y:auto; padding:20px; }
    .acc-card h2 { margin:0 0 14px; font-size:1.1rem; }
    .acc-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    .acc-grid .full { grid-column:1 / -1; }
    .acc-grid label { font-size:.75rem; font-weight:600; display:block; margin-bottom:4px; color:#475467; }
    .acc-err { color:#b42318; font-size:.75rem; margin-top:3px; }
    .acc-foot { display:flex; justify-content:flex-end; gap:8px; margin-top:16px; }
    .acc-detail { display:grid; grid-template-columns:130px 1fr; gap:8px 12px; font-size:.85rem; }
    .acc-detail dt { color:#667085; font-weight:600; }
    .acc-detail dd { margin:0; word-break:break-word; }
    @media (max-width:520px){ .acc-grid { grid-template-columns:1fr; } .acc-detail { grid-template-columns:1fr; } }
</style>

<div class="acc-wrap">

    <div class="acc-head">
        <h1>User Accounts</h1>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="acc-btn ghost" target="_blank" href="{{ route('admin.accounts.print.all', request()->query()) }}">🖨 Print list</a>
            <button type="button" class="acc-btn primary" onclick="accOpenCreate()">+ Add account</button>
        </div>
    </div>

    @if(session('success')) <div class="acc-alert ok">{{ session('success') }}</div> @endif
    @if(session('error'))   <div class="acc-alert err">{{ session('error') }}</div> @endif

    <div class="acc-stats">
        <div class="acc-stat"><b>{{ $counts['all'] }}</b>Total accounts</div>
        <div class="acc-stat"><b>{{ $counts['active'] }}</b>Active</div>
        <div class="acc-stat"><b>{{ $counts['inactive'] }}</b>Not active</div>
    </div>

    {{-- FILTERS (GET form, so filters live in the URL and carry over to print) --}}
    <form method="GET" action="{{ route('admin.accounts.index') }}" class="acc-filters">
        <div>
            <label>Search</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, email, phone">
        </div>
        <div>
            <label>Role</label>
            <select name="role">
                <option value="">All</option>
                <option value="client" @selected(request('role')==='client')>Client</option>
                <option value="staff"  @selected(request('role')==='staff')>Staff</option>
            </select>
        </div>
        <div>
            <label>Status</label>
            <select name="status">
                <option value="">All</option>
                <option value="active"   @selected(request('status')==='active')>Active</option>
                <option value="inactive" @selected(request('status')==='inactive')>Not active</option>
            </select>
        </div>
        <div>
            <label>Created from</label>
            <input type="date" name="from" value="{{ request('from') }}">
        </div>
        <div>
            <label>Created to</label>
            <input type="date" name="to" value="{{ request('to') }}">
        </div>
        <div style="display:flex;gap:6px">
            <button class="acc-btn primary" type="submit">Filter</button>
            <a class="acc-btn ghost" href="{{ route('admin.accounts.index') }}">Reset</a>
        </div>
    </form>

    <div class="acc-table-wrap">
        <table class="acc-table">
            <thead>
                <tr>
                    <th>ID</th><th>Name</th><th>Email</th><th>Phone</th>
                    <th>Role</th><th>Status</th><th>Date created</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($users as $u)
                @php
                    $payload = [
                        'id' => $u->id,
                        'first_name' => $u->first_name,
                        'last_name' => $u->last_name,
                        'email' => $u->email,
                        'phone_number' => $u->phone_number,
                        'role' => $u->role,
                        'is_active' => (bool) $u->is_active,
                        'created_at' => optional($u->created_at)->format('M d, Y h:i A'),
                        'updated_at' => optional($u->updated_at)->format('M d, Y h:i A'),
                        'update_url' => route('admin.accounts.update', $u),
                    ];
                @endphp
                <tr>
                    <td>#{{ $u->id }}</td>
                    <td>{{ $u->first_name }} {{ $u->last_name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->phone_number ?: '—' }}</td>
                    <td><span class="acc-badge role">{{ $u->role }}</span></td>
                    <td>
                        <span class="acc-badge {{ $u->is_active ? 'active' : 'inactive' }}">
                            {{ $u->is_active ? 'Active' : 'Not active' }}
                        </span>
                    </td>
                    <td>{{ optional($u->created_at)->format('M d, Y') }}</td>
                    <td>
                        <div class="acc-actions">
                            <button type="button" class="acc-btn ghost sm" data-user="{{ json_encode($payload) }}" onclick="accOpenView(this)">View</button>
                            <button type="button" class="acc-btn ghost sm" data-user="{{ json_encode($payload) }}" onclick="accOpenEdit(this)">Edit</button>
                            <a class="acc-btn ghost sm" target="_blank" href="{{ route('admin.accounts.print.one', $u) }}">Print</a>

                            <form method="POST" action="{{ route('admin.accounts.toggle', $u) }}">
                                @csrf @method('PATCH')
                                <button class="acc-btn warn sm" type="submit">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>

                            <form method="POST" action="{{ route('admin.accounts.destroy', $u) }}"
                                  onsubmit="return confirm('Delete {{ addslashes($u->first_name.' '.$u->last_name) }}? This cannot be undone.')">
                                @csrf @method('DELETE')
                                <button class="acc-btn danger sm" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="acc-empty">No accounts match your filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
</div>

{{-- ============ CREATE / EDIT MODAL ============ --}}
<div class="acc-modal" id="accFormModal">
    <div class="acc-card">
        <h2 id="accFormTitle">Add account</h2>
        <form method="POST" id="accForm" action="{{ route('admin.accounts.store') }}">
            @csrf
            <input type="hidden" name="_method" id="accMethod" value="PUT" disabled>
            <input type="hidden" name="_mode" id="accMode" value="{{ old('_mode', 'create') }}">
            <input type="hidden" name="_id" id="accId" value="{{ old('_id') }}">

            <div class="acc-grid">
                <div>
                    <label>First name</label>
                    <input type="text" name="first_name" id="f_first" value="{{ old('first_name') }}" required>
                    @error('first_name') <div class="acc-err">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label>Last name</label>
                    <input type="text" name="last_name" id="f_last" value="{{ old('last_name') }}" required>
                    @error('last_name') <div class="acc-err">{{ $message }}</div> @enderror
                </div>
                <div class="full">
                    <label>Email</label>
                    <input type="email" name="email" id="f_email" value="{{ old('email') }}" required>
                    @error('email') <div class="acc-err">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label>Phone number</label>
                    <input type="text" name="phone_number" id="f_phone" value="{{ old('phone_number') }}">
                    @error('phone_number') <div class="acc-err">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label>Role</label>
                    <select name="role" id="f_role">
                        <option value="client" @selected(old('role')==='client')>Client</option>
                        <option value="staff"  @selected(old('role')==='staff')>Staff</option>
                    </select>
                    @error('role') <div class="acc-err">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label>Password <small id="accPwHint"></small></label>
                    <input type="password" name="password" id="f_pw" autocomplete="new-password">
                    @error('password') <div class="acc-err">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label>Confirm password</label>
                    <input type="password" name="password_confirmation" id="f_pw2" autocomplete="new-password">
                </div>
                <div class="full">
                    <input type="hidden" name="is_active" value="0">
                    <label style="display:flex;align-items:center;gap:8px;font-size:.85rem">
                        <input type="checkbox" name="is_active" id="f_active" value="1" style="width:auto"
                               @checked(old('is_active', 1))>
                        Account is active (can log in)
                    </label>
                </div>
            </div>

            <div class="acc-foot">
                <button type="button" class="acc-btn ghost" onclick="accClose('accFormModal')">Cancel</button>
                <button type="submit" class="acc-btn primary">Save</button>
            </div>
        </form>
    </div>
</div>

{{-- ============ VIEW MODAL ============ --}}
<div class="acc-modal" id="accViewModal">
    <div class="acc-card">
        <h2>Account details</h2>
        <dl class="acc-detail">
            <dt>ID</dt><dd id="v_id"></dd>
            <dt>Name</dt><dd id="v_name"></dd>
            <dt>Email</dt><dd id="v_email"></dd>
            <dt>Phone</dt><dd id="v_phone"></dd>
            <dt>Role</dt><dd id="v_role"></dd>
            <dt>Status</dt><dd id="v_status"></dd>
            <dt>Date created</dt><dd id="v_created"></dd>
            <dt>Last updated</dt><dd id="v_updated"></dd>
        </dl>
        <div class="acc-foot">
            <button type="button" class="acc-btn ghost" onclick="accClose('accViewModal')">Close</button>
        </div>
    </div>
</div>

<script>
    const accStoreUrl  = @json(route('admin.accounts.store'));
    const accUpdateTpl = @json(route('admin.accounts.update', '__ID__'));

    const accEl = id => document.getElementById(id);
    function accOpen(id)  { accEl(id).classList.add('open'); }
    function accClose(id) { accEl(id).classList.remove('open'); }

    function accSetMode(mode, id, url) {
        const create = mode === 'create';
        accEl('accForm').action = url;
        accEl('accMethod').disabled = create;          // PUT spoofing only on edit
        accEl('accMode').value = mode;
        accEl('accId').value = id || '';
        accEl('accFormTitle').textContent = create ? 'Add account' : 'Edit account';
        accEl('f_pw').required = create;
        accEl('f_pw2').required = create;
        accEl('accPwHint').textContent = create ? '' : '(leave blank to keep current)';
    }

    function accOpenCreate() {
        accEl('accForm').reset();
        ['f_first','f_last','f_email','f_phone'].forEach(i => accEl(i).value = '');
        accEl('f_role').value = 'client';
        accEl('f_active').checked = true;
        accSetMode('create', '', accStoreUrl);
        accOpen('accFormModal');
    }

    function accOpenEdit(btn) {
        const u = JSON.parse(btn.dataset.user);
        accEl('accForm').reset();
        accEl('f_first').value = u.first_name;
        accEl('f_last').value  = u.last_name;
        accEl('f_email').value = u.email;
        accEl('f_phone').value = u.phone_number || '';
        accEl('f_role').value  = u.role;
        accEl('f_active').checked = u.is_active;
        accSetMode('edit', u.id, u.update_url);
        accOpen('accFormModal');
    }

    function accOpenView(btn) {
        const u = JSON.parse(btn.dataset.user);
        accEl('v_id').textContent = '#' + u.id;
        accEl('v_name').textContent = u.first_name + ' ' + u.last_name;
        accEl('v_email').textContent = u.email;
        accEl('v_phone').textContent = u.phone_number || '—';
        accEl('v_role').textContent = u.role;
        accEl('v_status').textContent = u.is_active ? 'Active' : 'Not active';
        accEl('v_created').textContent = u.created_at || '—';
        accEl('v_updated').textContent = u.updated_at || '—';
        accOpen('accViewModal');
    }

    // click outside the card closes a modal
    document.querySelectorAll('.acc-modal').forEach(m =>
        m.addEventListener('mousedown', e => { if (e.target === m) m.classList.remove('open'); })
    );

    // Validation failed: reopen the form modal with the old input still in it
    @if($errors->any() && old('_mode'))
        (function () {
            const mode = @json(old('_mode'));
            const id   = @json(old('_id'));
            accSetMode(mode, id, mode === 'edit' ? accUpdateTpl.replace('__ID__', id) : accStoreUrl);
            accOpen('accFormModal');
        })();
    @endif
</script>
@endsection
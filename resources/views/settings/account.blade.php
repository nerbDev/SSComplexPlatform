@extends('layouts.' . $layout)

@section('title', 'Account Settings')

@push('styles')
    {{-- shared form / card / pill styles used by the other panels --}}
    @include('admin.ob._styles')
    <style>
        .lock{display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:10px;border:1px dashed var(--line);background:rgba(14,28,23,.04);font-size:13.5px;font-weight:700;color:var(--ink-600);}
        .lock small{margin-left:auto;font-size:11px;font-weight:700;color:var(--ink-400);}
        .id-chip{display:inline-block;font-size:12px;font-weight:800;padding:4px 10px;border-radius:999px;background:var(--green-100);color:var(--green-700);}
        .pw-wrap{position:relative;}
        .pw-wrap input{padding-right:64px;}
        .pw-wrap button{position:absolute;right:8px;top:50%;transform:translateY(-50%);font-family:inherit;font-size:11.5px;font-weight:800;color:var(--green-700);background:none;border:none;cursor:pointer;padding:6px;}
        .save-row{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:6px;}
        .btn-main{padding:11px 20px;border-radius:11px;border:none;background:var(--green-600);color:#fff;font-weight:800;font-size:13.5px;font-family:inherit;cursor:pointer;}
        .btn-main:hover{background:var(--green-700);}
        .btn-dark{background:var(--ink-900);}
        .photo{display:flex;align-items:center;gap:18px;flex-wrap:wrap;}
        .photo .pic{width:96px;height:96px;border-radius:50%;flex-shrink:0;overflow:hidden;display:flex;align-items:center;justify-content:center;
            background:linear-gradient(135deg,var(--green-500),var(--orange-500));color:#fff;font-size:34px;font-weight:800;box-shadow:0 8px 24px -10px rgba(7,35,26,.5);}
        .photo .pic img{width:100%;height:100%;object-fit:cover;display:block;}
        .photo .ctl{flex:1;min-width:220px;}
        .photo input[type=file]{width:100%;font-size:13px;margin-bottom:10px;}
        .stat-mini{display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:10px;margin-top:14px;}
        .stat-mini div{background:rgba(14,28,23,.05);border-radius:12px;padding:10px 12px;}
        .stat-mini b{display:block;font-size:20px;font-weight:800;}
        .stat-mini span{font-size:11.5px;font-weight:700;color:var(--ink-600);}
    </style>
@endpush

@section('content')

@if(session('settings_status'))<div class="flash ok">{{ session('settings_status') }}</div>@endif
@if($errors->any() && !$errors->hasBag('password'))<div class="flash err">Please fix the highlighted fields and try again.</div>@endif
@if($errors->hasBag('password'))<div class="flash err">{{ $errors->getBag('password')->first() }}</div>@endif
@if($errors->hasBag('avatar'))<div class="flash err">{{ $errors->getBag('avatar')->first() }}</div>@endif

<div class="two-col" style="grid-template-columns:1.5fr 1fr;">

    {{-- ============ Profile ============ --}}
    <div class="stack">
        {{-- ============ Profile photo ============ --}}
        <div class="card">
            <div class="card-head"><div class="card-title">Profile photo</div></div>
            @if($hasAvatar)
                <div class="photo">
                    <div class="pic" id="photoPic">
                        @if($avatarUrl)<img src="{{ $avatarUrl }}" alt="Your profile photo">@else{{ strtoupper(mb_substr($user->first_name ?? 'U', 0, 1)) }}@endif
                    </div>
                    <div class="ctl">
                        <form method="POST" action="{{ $routes['avatar'] }}" enctype="multipart/form-data">
                            @csrf
                            <input type="file" name="avatar" id="avatarInput" accept="image/png,image/jpeg,image/webp" required>
                            <div class="hint" style="margin:-4px 0 10px;">JPG, PNG or WebP · up to 2 MB · at least 100 × 100 px. It appears in the sidebar.</div>
                            <button type="submit" class="btn-main">Upload photo</button>
                        </form>
                        @if($avatarUrl)
                            <form method="POST" action="{{ $routes['avatar_remove'] }}" style="margin-top:8px;" onsubmit="return confirm('Remove your profile photo?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-sm b-danger">Remove photo</button>
                            </form>
                        @endif
                    </div>
                </div>
            @else
                <div class="note-banner">Profile photos become available after you run <code>php artisan migrate</code>.</div>
            @endif
        </div>

        <div class="card">
            <div class="card-head">
                <div class="card-title">Personal details</div>
                <span class="id-chip">Account ID #{{ $user->id }}</span>
            </div>

            <form method="POST" action="{{ $routes['profile'] }}">
                @csrf
                @method('PUT')

                <div class="fld-row">
                    <div class="fld">
                        <label for="first_name">First name</label>
                        <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $user->first_name) }}" maxlength="100" required autocomplete="given-name">
                        @error('first_name')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="fld">
                        <label for="last_name">Last name</label>
                        <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $user->last_name) }}" maxlength="100" required autocomplete="family-name">
                        @error('last_name')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="fld">
                    <label>Email (registered account)</label>
                    <div class="lock">🔒 {{ $user->email }} <small>Can't be changed here</small></div>
                    <div class="hint">Your email is how you sign in and receive notices, so it's locked. Ask an administrator if it must be corrected.</div>
                </div>

                <div class="fld">
                    <label for="phone_number">Phone number</label>
                    <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" maxlength="20" placeholder="09XX XXX XXXX" autocomplete="tel">
                    @error('phone_number')<div class="err">{{ $message }}</div>@enderror
                </div>

                @if($hasAddress)
                    <div class="fld">
                        <label for="address">Address (house no., street, purok)</label>
                        <input type="text" id="address" name="address" value="{{ old('address', $user->address) }}" maxlength="255" autocomplete="street-address">
                        @error('address')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="fld-row">
                        <div class="fld">
                            <label for="barangay">Barangay</label>
                            <input type="text" id="barangay" name="barangay" value="{{ old('barangay', $user->barangay) }}" maxlength="100">
                            @error('barangay')<div class="err">{{ $message }}</div>@enderror
                        </div>
                        <div class="fld">
                            <label for="city">City / Municipality</label>
                            <input type="text" id="city" name="city" value="{{ old('city', $user->city) }}" maxlength="100" autocomplete="address-level2">
                            @error('city')<div class="err">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="fld">
                        <label for="province">Province</label>
                        <input type="text" id="province" name="province" value="{{ old('province', $user->province) }}" maxlength="100" autocomplete="address-level1">
                        @error('province')<div class="err">{{ $message }}</div>@enderror
                    </div>
                @else
                    <div class="note-banner">Address fields appear after you run <code>php artisan migrate</code>.</div>
                @endif

                <div class="save-row">
                    <button type="submit" class="btn-main">Save changes</button>
                    <a class="f-link" href="{{ url()->current() }}">Reset</a>
                </div>
            </form>
        </div>

        {{-- ============ Password ============ --}}
        <div class="card">
            <div class="card-head"><div class="card-title">{{ $needsCurrentPassword ? 'Change password' : 'Set a password' }}</div></div>
            @unless($needsCurrentPassword)
                <div class="note-banner green">You signed up with Google, so you don't have a password yet. Set one below if you also want to sign in with your email and password.</div>
            @endunless

            <form method="POST" action="{{ $routes['password'] }}" id="pwForm">
                @csrf
                @method('PUT')

                @if($needsCurrentPassword)
                <div class="fld">
                    <label for="current_password">Current password</label>
                    <div class="pw-wrap"><input type="password" id="current_password" name="current_password" required autocomplete="current-password"><button type="button" data-show="current_password">Show</button></div>
                    @error('current_password', 'password')<div class="err">{{ $message }}</div>@enderror
                </div>
                @endif
                <div class="fld-row">
                    <div class="fld">
                        <label for="password">New password</label>
                        <div class="pw-wrap"><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"><button type="button" data-show="password">Show</button></div>
                        @error('password', 'password')<div class="err">{{ $message }}</div>@enderror
                        <div class="hint">At least 8 characters, different from your current password.</div>
                    </div>
                    <div class="fld">
                        <label for="password_confirmation">Confirm new password</label>
                        <div class="pw-wrap"><input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"><button type="button" data-show="password_confirmation">Show</button></div>
                        <div class="err" id="pwMismatch" style="display:none;">Passwords don't match yet.</div>
                    </div>
                </div>

                <div class="save-row"><button type="submit" class="btn-main btn-dark">{{ $needsCurrentPassword ? 'Update password' : 'Set password' }}</button></div>
            </form>
        </div>
    </div>

    {{-- ============ Account overview + data ============ --}}
    <div class="stack">
        <div class="card">
            <div class="card-head"><div class="card-title">Your account</div></div>
            <div class="d-row"><span class="d-label">Account ID</span><span class="d-value">#{{ $user->id }}</span></div>
            <div class="d-row"><span class="d-label">Role</span><span class="d-value">{{ $roleLabel }}</span></div>
            @if($focusLabel)
                <div class="d-row"><span class="d-label">Focus area</span><span class="d-value">{{ $focusLabel }}</span></div>
            @endif
            <div class="d-row"><span class="d-label">Email</span><span class="d-value">{{ $user->email }}</span></div>
            <div class="d-row"><span class="d-label">Sign-in methods</span><span class="d-value">{{ $needsCurrentPassword ? 'Email & password' : '' }}{{ $needsCurrentPassword && $googleLinked ? ' + ' : '' }}{{ $googleLinked ? 'Google' : '' }}</span></div>
            <div class="d-row"><span class="d-label">Member since</span><span class="d-value">{{ $user->created_at ? $user->created_at->format('M j, Y') : '—' }}</span></div>
            <div class="d-row"><span class="d-label">Previous sign-in</span><span class="d-value">{{ $previousLogin ? \Carbon\Carbon::parse($previousLogin)->format('M j, Y · g:i A') : 'First sign-in on record' }}</span></div>

            @if(count($summary))
                <div class="stat-mini">
                    @foreach($summary as [$label, $value])
                        <div><b>{{ number_format($value) }}</b><span>{{ $label }}</span></div>
                    @endforeach
                </div>
            @endif
            @if($focusLabel)
                <div class="hint" style="margin-top:12px;">Change your focus area from the dropdown at the top of the sidebar.</div>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">Your data</div></div>
            <div class="ap-text" style="margin-bottom:12px;">
                Download a copy of the information stored under your account (ID #{{ $user->id }}): your details, your recent activity{{ $user->role === 'client' ? ', and your bookings' : ($user->role === 'staff' ? ', and your event assignments' : '') }}.
            </div>
            <a class="btn-main btn-dark" style="display:inline-block;" href="{{ $routes['export'] }}">Download my data (JSON)</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-show]').forEach(btn => btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.show);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Hide' : 'Show';
    }));

    // live preview of the photo before uploading
    const avatarInput = document.getElementById('avatarInput');
    if (avatarInput) {
        avatarInput.addEventListener('change', () => {
            const f = avatarInput.files && avatarInput.files[0];
            if (!f) return;
            const pic = document.getElementById('photoPic');
            pic.innerHTML = '';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            pic.appendChild(img);
        });
    }

    const pw = document.getElementById('password'), pc = document.getElementById('password_confirmation'), warn = document.getElementById('pwMismatch');
    function checkMatch(){ warn.style.display = (pc.value && pw.value !== pc.value) ? '' : 'none'; }
    pw.addEventListener('input', checkMatch); pc.addEventListener('input', checkMatch);
    document.getElementById('pwForm').addEventListener('submit', e => { if (pw.value !== pc.value) { e.preventDefault(); checkMatch(); } });
</script>
@endpush
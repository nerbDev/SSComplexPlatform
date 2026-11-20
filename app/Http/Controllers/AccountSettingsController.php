<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Account Settings for every signed-in role (admin of either type, staff, client).
 *
 * The page is always about the logged-in user — there is no user id in the URL or the form, so nobody can open
 * or change someone else's account by editing a request. The registered email is shown but never writable here.
 *
 * Routes (one set per role prefix, same controller):  {admin|staff|client}.settings.edit | .profile | .password | .export
 */
class AccountSettingsController extends Controller
{
    private const ROLE_LABELS = ['admin' => 'Administrator', 'staff' => 'Staff', 'client' => 'Client'];

    /** Profile fields a user may change, and whether each one is stored in a column that must exist. */
    private const PROFILE_FIELDS = ['first_name', 'last_name', 'phone_number', 'address', 'barangay', 'city', 'province'];

    public function edit(Request $request): View
    {
        $user = $request->user();
        $role = $user->role;
        $cols = Schema::getColumnListing('users');

        $adminTypes = config('ssc.admin_types', []);

        return view('settings.account', [
            'layout'     => in_array($role, ['admin', 'staff', 'client'], true) ? $role : 'client',
            'user'       => $user,
            'roleLabel'  => self::ROLE_LABELS[$role] ?? ucfirst((string) $role),
            'focusLabel' => $role === 'admin' ? ($adminTypes[$user->admin_type]['label'] ?? 'Not set') : null,
            'hasAddress' => in_array('address', $cols, true) && in_array('city', $cols, true) && in_array('province', $cols, true),
            'hasBarangay' => in_array('barangay', $cols, true),
            'hasAvatar'  => in_array('avatar_path', $cols, true),
            'googleLinked' => !empty($user->google_id),
            // Accounts created through Google start with a random password nobody knows, so until they choose one
            // they can set it without typing a "current" password (they're already signed in through Google).
            'needsCurrentPassword' => !$this->hasNoOwnPassword($user),
            'avatarUrl'  => !empty($user->avatar_path) ? asset('storage/' . ltrim($user->avatar_path, '/')) : null,
            'routes'     => [
                'profile'  => route("{$role}.settings.profile"),
                'avatar'   => route("{$role}.settings.avatar"),
                'avatar_remove' => route("{$role}.settings.avatar.remove"),
                'password' => route("{$role}.settings.password"),
                'export'   => route("{$role}.settings.export"),
            ],
            'summary'    => $this->summary($user),
            'previousLogin' => Schema::hasTable('audit_logs')
                ? DB::table('audit_logs')->where('user_id', $user->id)->where('action', 'auth.login')->orderByDesc('id')->offset(1)->value('created_at')
                : null,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $name = ['required', 'string', 'max:100', "regex:/^[\\pL\\s.'\\-]+$/u"];

        $data = $request->validate([
            'first_name'   => $name,
            'last_name'    => $name,
            'phone_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\\-\\s()]{7,20}$/'],
            'address'      => ['nullable', 'string', 'max:255'],
            'barangay'     => ['nullable', 'string', 'max:100'],
            'city'         => ['nullable', 'string', 'max:100'],
            'province'     => ['nullable', 'string', 'max:100'],
        ], [
            'first_name.regex'   => 'Use letters, spaces, apostrophes, periods or hyphens only.',
            'last_name.regex'    => 'Use letters, spaces, apostrophes, periods or hyphens only.',
            'phone_number.regex' => 'Enter a valid phone number (digits, +, spaces, dashes, 7–20 characters).',
        ]);

        // Only whitelisted keys that exist as columns are ever written. `email`, `role`, `admin_type`
        // and `password` can never arrive through this form, even if someone adds them to the request.
        $columns = Schema::getColumnListing('users');
        $clean   = [];

        foreach (self::PROFILE_FIELDS as $field) {
            if (array_key_exists($field, $data) && in_array($field, $columns, true)) {
                $value = is_string($data[$field]) ? trim(preg_replace('/\s+/', ' ', $data[$field])) : $data[$field];
                $clean[$field] = $value === '' ? null : $value;
            }
        }

        $user->forceFill($clean);
        $changed = array_keys($user->getDirty());

        if (!$changed) {
            return back()->with('settings_status', 'Nothing to save — your details are already up to date.');
        }

        $user->save();

        // Field names only: the audit trail doesn't need (and shouldn't copy) the personal values.
        AuditLog::record('account.profile_updated', $user, 'Updated profile: ' . implode(', ', $changed));

        return redirect()->route("{$user->role}.settings.edit")->with('settings_status', 'Your details were saved.');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!Schema::hasColumn('users', 'avatar_path')) {
            return back()->with('settings_status', 'Run the latest migration first to enable profile photos.');
        }

        $request->validateWithBag('avatar', [
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=100,min_height=100'],
        ], [
            'avatar.image'      => 'Please choose an image file.',
            'avatar.mimes'      => 'The photo must be a JPG, PNG or WebP image.',
            'avatar.max'        => 'The photo must be 2 MB or smaller.',
            'avatar.dimensions' => 'The photo must be at least 100 × 100 pixels.',
        ]);

        // Laravel stores it under a random file name on the public disk; the previous photo is removed.
        $path = $request->file('avatar')->store('avatars', 'public');
        $old  = $user->avatar_path;

        $user->forceFill(['avatar_path' => $path])->save();

        if ($old && $old !== $path) {
            Storage::disk('public')->delete($old);
        }

        AuditLog::record('account.avatar_changed', $user, 'Profile photo updated');

        return redirect()->route("{$user->role}.settings.edit")->with('settings_status', 'Your profile photo was updated.');
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!Schema::hasColumn('users', 'avatar_path') || empty($user->avatar_path)) {
            return back();
        }

        Storage::disk('public')->delete($user->avatar_path);
        $user->forceFill(['avatar_path' => null])->save();

        AuditLog::record('account.avatar_removed', $user, 'Profile photo removed');

        return redirect()->route("{$user->role}.settings.edit")->with('settings_status', 'Your profile photo was removed.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $needsCurrent = !$this->hasNoOwnPassword($user);

        $request->validateWithBag('password', $needsCurrent ? [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ] : [
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'That isn\'t your current password.',
            'password.different'                => 'Your new password must be different from the current one.',
            'password.confirmed'                => 'The new password and its confirmation don\'t match.',
        ]);

        $update = [
            'password'       => Hash::make($request->input('password')),
            'remember_token' => Str::random(60), // signs out "remember me" sessions on other devices
        ];
        if (Schema::hasColumn('users', 'password_set_at')) {
            $update['password_set_at'] = now();
        }

        $user->forceFill($update)->save();

        AuditLog::record($needsCurrent ? 'account.password_changed' : 'account.password_set', $user, $needsCurrent ? 'Password changed' : 'Password set for an account created with Google');

        return redirect()->route("{$user->role}.settings.edit")->with('settings_status', 'Your password was changed.');
    }

    /** "Access my data": a JSON copy of this user's own account details and records. */
    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account'     => collect($user->only(['id', 'first_name', 'last_name', 'email', 'phone_number', 'address', 'barangay', 'city', 'province', 'role', 'admin_type']))
                ->merge(['member_since' => optional($user->created_at)->toIso8601String(), 'has_profile_photo' => !empty($user->avatar_path)])->all(),
        ];

        if (Schema::hasTable('audit_logs')) {
            $payload['recent_activity'] = DB::table('audit_logs')->where('user_id', $user->id)->orderByDesc('id')->limit(500)
                ->get(['created_at as when', 'action', 'description', 'ip_address'])->all();
        }

        if ($user->role === 'client') {
            $payload['appointments'] = Appointment::with('facility')->where('user_id', $user->id)->orderByDesc('event_date')->get()
                ->map(fn($a) => [
                    'id' => $a->id, 'activity' => $a->activity_title, 'facility' => $a->facility->name ?? null, 'status' => $a->status,
                    'date' => optional($a->event_date)->toDateString(), 'start' => $a->start_time, 'end' => $a->end_time, 'barangay' => $a->barangay ?? null,
                ])->all();
        }

        if ($user->role === 'staff' && Schema::hasTable('staff_assignments')) {
            $payload['assignments'] = DB::table('staff_assignments as sa')->join('appointments as a', 'a.id', '=', 'sa.appointment_id')
                ->where('sa.staff_id', $user->id)->orderByDesc('a.event_date')->limit(500)
                ->get(['a.activity_title as activity', 'a.event_date as date', 'sa.status'])->all();
        }

        AuditLog::record('account.data_exported', $user, 'Downloaded a copy of own account data');

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, "my-data-{$user->id}-" . now()->format('Ymd') . '.json', ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    /** True for an account created through Google that has never chosen a password of its own. */
    private function hasNoOwnPassword($user): bool
    {
        return !empty($user->google_id) && empty($user->password_set_at);
    }

    /** Small "what's on my account" stats, different per role. */
    private function summary($user): array
    {
        $rows = [];

        if ($user->role === 'client') {
            $rows[] = ['Bookings made', Appointment::where('user_id', $user->id)->count()];
            $rows[] = ['Events completed', Appointment::where('user_id', $user->id)->where('status', 'finished')->count()];
        } elseif ($user->role === 'staff') {
            if (Schema::hasTable('staff_assignments')) {
                $rows[] = ['Events assigned', DB::table('staff_assignments')->where('staff_id', $user->id)->where('status', 'assigned')->count()];
            }
            if (Schema::hasTable('visitor_logs')) {
                $rows[] = ['Visitors logged', DB::table('visitor_logs')->where('logged_by', $user->id)->count()];
            }
        }

        if (Schema::hasTable('audit_logs')) {
            $rows[] = ['Actions on record', DB::table('audit_logs')->where('user_id', $user->id)->count()];
        }

        return $rows;
    }
}
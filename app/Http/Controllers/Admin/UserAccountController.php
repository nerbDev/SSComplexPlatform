<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserAccountController extends Controller
{
    /** Only these roles are managed here. Admin accounts are never listed/edited/deleted. */
    private const ROLES = ['client', 'staff'];

    /**
     * One query builder used by the table AND the "print all" page,
     * so what you see on screen is exactly what gets printed.
     */
    private function filtered(Request $request)
    {
        $query = User::query()->whereIn('role', self::ROLES);

        // Search: name, email, phone
        if ($request->filled('q')) {
            $term = '%' . trim($request->q) . '%';
            $query->where(function ($w) use ($term) {
                $w->where('first_name', 'like', $term)
                  ->orWhere('last_name', 'like', $term)
                  ->orWhere('email', 'like', $term)
                  ->orWhere('phone_number', 'like', $term)
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", [$term]);
            });
        }

        // Role filter
        if (in_array($request->role, self::ROLES, true)) {
            $query->where('role', $request->role);
        }

        // Active / not active filter
        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        // Date created range (inclusive)
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /* ---------------------------------------------------------------- READ / SEARCH / FILTER */

    public function index(Request $request)
    {
        $users = $this->filtered($request)->paginate(10)->withQueryString();

        $base = User::whereIn('role', self::ROLES);
        $counts = [
            'all'      => (clone $base)->count(),
            'active'   => (clone $base)->where('is_active', true)->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
        ];

        return view('admin.accounts.index', compact('users', 'counts'));
    }

    /* ---------------------------------------------------------------- CREATE */

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name'   => ['required', 'string', 'max:100'],
            'last_name'    => ['required', 'string', 'max:100'],
            'email'        => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'role'         => ['required', Rule::in(self::ROLES)],
            'is_active'    => ['nullable', 'boolean'],
            'password'     => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = new User();
        $user->first_name   = $data['first_name'];
        $user->last_name    = $data['last_name'];
        $user->email        = $data['email'];
        $user->phone_number = $data['phone_number'] ?? null;
        $user->role         = $data['role'];
        $user->is_active    = (bool) ($data['is_active'] ?? true);
        $user->password     = Hash::make($data['password']);
        $user->save();

        return back()->with('success', 'Account created successfully.');
    }

    /* ---------------------------------------------------------------- UPDATE */

    public function update(Request $request, User $user)
    {
        if (!$this->isManageable($user)) {
            return redirect()->route('admin.accounts.index');
        }

        $data = $request->validate([
            'first_name'   => ['required', 'string', 'max:100'],
            'last_name'    => ['required', 'string', 'max:100'],
            'email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'role'         => ['required', Rule::in(self::ROLES)],
            'is_active'    => ['nullable', 'boolean'],
            'password'     => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->first_name   = $data['first_name'];
        $user->last_name    = $data['last_name'];
        $user->email        = $data['email'];
        $user->phone_number = $data['phone_number'] ?? null;
        $user->role         = $data['role'];
        $user->is_active    = (bool) ($data['is_active'] ?? false);

        // blank password = keep the current one
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return back()->with('success', 'Account updated successfully.');
    }

    /** Quick activate / deactivate button in the table. */
    public function toggle(User $user)
    {
        if (!$this->isManageable($user)) {
            return redirect()->route('admin.accounts.index');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        return back()->with('success', 'Account ' . ($user->is_active ? 'activated' : 'deactivated') . '.');
    }

    /* ---------------------------------------------------------------- DELETE */

    public function destroy(User $user)
    {
        if (!$this->isManageable($user) || $user->id === Auth::id()) {
            return redirect()->route('admin.accounts.index');
        }

        try {
            $user->delete();
        } catch (QueryException $e) {
            // Foreign keys (appointments, payments, etc.) can block deleting a user with records.
            return back()->with('error', 'This account has linked records (appointments, payments, etc.) and cannot be deleted. Deactivate it instead.');
        }

        return back()->with('success', 'Account deleted.');
    }

    /* ---------------------------------------------------------------- PRINT */

    /** One account, by ID. */
    public function printOne(User $user)
    {
        if (!$this->isManageable($user)) {
            return redirect()->route('admin.accounts.index');
        }

        return view('admin.accounts.print-one', [
            'user'      => $user,
            'printedBy' => Auth::user(),
            'printedAt' => now(),
        ]);
    }

    /** All accounts that match the current filters (no pagination). */
    public function printAll(Request $request)
    {
        return view('admin.accounts.print-all', [
            'users'     => $this->filtered($request)->get(),
            'filters'   => $request->only(['q', 'role', 'status', 'from', 'to']),
            'printedBy' => Auth::user(),
            'printedAt' => now(),
        ]);
    }

    private function isManageable(User $user): bool
    {
        return in_array($user->role, self::ROLES, true);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/**
 * "Continue with Google" for both the sign-in and sign-up panels (they use the same button).
 *
 *  1. redirect():  sends the browser to Google's account chooser.
 *  2. callback():  Google sends the person back with a verified profile. We then
 *       - find the account by google_id, else by the same email (and link Google to it), else create a new client account;
 *       - sign them in and send them to the right dashboard for their role.
 *
 * Needs:  composer require laravel/socialite,  GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET / GOOGLE_REDIRECT_URI in .env,
 *         and the 'google' entry in config/services.php.
 */
class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) { // the person pressed "Cancel" on Google's screen
            return $this->fail('Google sign-in was cancelled.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('Google sign-in failed: ' . $e->getMessage());

            return $this->fail('Google sign-in didn\'t work this time. Please try again.');
        }

        $raw   = is_array($google->user ?? null) ? $google->user : [];
        $email = Str::lower(trim((string) $google->getEmail()));

        // Only trust an email address Google itself has verified.
        $verified = $raw['email_verified'] ?? $raw['verified_email'] ?? false;
        if ($email === '' || !filter_var($verified, FILTER_VALIDATE_BOOLEAN)) {
            return $this->fail('Your Google account\'s email isn\'t verified, so we can\'t use it to sign in.');
        }

        $user    = User::where('google_id', $google->getId())->first();
        $created = false;
        $linked  = false;

        if (!$user) {
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user) {
                // Same email as an existing SSC account: connect Google to it.
                $user->forceFill([
                    'google_id'         => $google->getId(),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
                $linked = true;
            } else {
                $given  = (string) ($raw['given_name'] ?? Str::before((string) $google->getName(), ' '));
                $family = (string) ($raw['family_name'] ?? trim(Str::after((string) $google->getName(), ' ')));

                $user = new User();
                $user->forceFill([
                    'first_name'        => $given !== '' ? $given : 'Google',
                    'last_name'         => $family,
                    'email'             => $email,
                    'role'              => 'client',
                    // Random password nobody knows. password_set_at stays empty until the person chooses one.
                    'password'          => Hash::make(Str::random(40)),
                    'google_id'         => $google->getId(),
                    'email_verified_at' => now(),
                ])->save();
                $created = true;
            }
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        AuditLog::record(
            $created ? 'auth.registered' : 'auth.login',
            $user,
            $created ? 'New client account created with Google'
                     : ($linked ? 'Signed in with Google (Google linked to the existing account)' : 'Signed in with Google')
        );
        $welcome = $created
            ? 'Account created with Google. Welcome to SSC!'
            : 'Successfully logged in with Google!';

        return redirect()->route($this->home($user))->with('status', $welcome);
    }

    private function home(User $user): string
    {
        return match ($user->role) {
            'admin' => 'admin.dashboard',
            'staff' => 'staff.dashboard',
            default => 'client.dashboard',
        };
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('account.show')->with('auth_error', $message);
    }
}
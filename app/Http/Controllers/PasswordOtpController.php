<?php

namespace App\Http\Controllers;

use App\Mail\PasswordOtpMail;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * "Forgot password" with an emailed one-time code, driven by the modal on the sign-in page.
 *
 *  send():   POST email            -> emails a 6-digit code (valid 10 min). Always answers the same way, so nobody can
 *                                     use it to discover which emails are registered.
 *  reset():  POST email+code+new password -> checks the code, saves the new password, burns the code.
 *
 * Safeguards: only a keyed hash of the code is stored; max 5 wrong tries per code; 60 s between emails; 5 emails per
 * hour per address; the routes are rate-limited; a code works once. Table: password_reset_otps.
 */
class PasswordOtpController extends Controller
{
    private const TTL_MINUTES    = 10;
    private const MAX_ATTEMPTS   = 5;
    private const COOLDOWN_SECS  = 60;
    private const MAX_PER_HOUR   = 5;

    public function send(Request $request): JsonResponse
    {
        $data  = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = Str::lower(trim($data['email']));

        // Same answer whether or not the email exists (or we skipped sending), to prevent account discovery.
        $answer = response()->json([
            'ok'       => true,
            'message'  => 'If that email is registered, we sent a 6-digit code. It expires in ' . self::TTL_MINUTES . ' minutes.',
            'cooldown' => self::COOLDOWN_SECS,
        ]);

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$user) {
            return $answer;
        }

        $last = DB::table('password_reset_otps')->where('email', $email)->orderByDesc('id')->first();
        if ($last && Carbon::parse($last->created_at)->gt(now()->subSeconds(self::COOLDOWN_SECS))) {
            return $answer;
        }
        if (DB::table('password_reset_otps')->where('email', $email)->where('created_at', '>=', now()->subHour())->count() >= self::MAX_PER_HOUR) {
            return $answer;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Any earlier unused code stops working the moment a new one is issued.
        DB::table('password_reset_otps')->where('email', $email)->whereNull('used_at')->update(['used_at' => now(), 'updated_at' => now()]);

        DB::table('password_reset_otps')->insert([
            'email'      => $email,
            'code_hash'  => $this->hash($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'attempts'   => 0,
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            Mail::to($user->email)->send(new PasswordOtpMail($user, $code, self::TTL_MINUTES));
        } catch (\Throwable $e) {
            // Still answer generically; the real reason goes to storage/logs/laravel.log (usually mail settings in .env).
            Log::error('Password OTP email failed: ' . $e->getMessage());
        }

        return $answer;
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email', 'max:255'],
            'code'     => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'code.digits'        => 'Enter the 6-digit code from the email.',
            'password.min'       => 'Your new password needs at least 8 characters.',
            'password.confirmed' => 'The two passwords don\'t match.',
        ]);

        $email = Str::lower(trim($data['email']));
        $bad   = fn(string $msg) => response()->json(['ok' => false, 'message' => $msg, 'errors' => ['code' => [$msg]]], 422);
        $generic = 'That code is invalid or has expired. Please request a new one.';

        $otp  = DB::table('password_reset_otps')->where('email', $email)->whereNull('used_at')->orderByDesc('id')->first();
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$otp || !$user || Carbon::parse($otp->expires_at)->isPast() || $otp->attempts >= self::MAX_ATTEMPTS) {
            return $bad($generic);
        }

        if (!hash_equals($otp->code_hash, $this->hash($data['code']))) {
            DB::table('password_reset_otps')->where('id', $otp->id)->increment('attempts');
            $left = self::MAX_ATTEMPTS - ($otp->attempts + 1);

            return $bad($left > 0 ? "Incorrect code. {$left} " . ($left === 1 ? 'try' : 'tries') . ' left.' : $generic);
        }

        $update = [
            'password'       => Hash::make($data['password']),
            'remember_token' => Str::random(60), // signs out "remember me" sessions elsewhere
        ];
        if (Schema::hasColumn('users', 'password_set_at')) {
            $update['password_set_at'] = now();
        }
        if (Schema::hasColumn('users', 'email_verified_at') && empty($user->email_verified_at)) {
            $update['email_verified_at'] = now(); // they just proved they own the inbox
        }

        $user->forceFill($update)->save();

        DB::table('password_reset_otps')->where('id', $otp->id)->update(['used_at' => now(), 'updated_at' => now()]);

        AuditLog::record('auth.password_reset', $user, 'Password reset with an emailed one-time code');

        return response()->json(['ok' => true, 'message' => 'Your password was updated. You can sign in now.']);
    }

    /** Keyed hash, so a leaked table can't be reversed without the app key. */
    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
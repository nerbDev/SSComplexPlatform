<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\DeleteAllOtpMail;
use App\Models\Appointment;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Delete all appointments" protected by an emailed one-time code.
 *
 *  1. sendOtp(): emails a 6-digit code to the LOGGED-IN admin's own address.
 *  2. destroy(): checks the code, then deletes every appointment in one transaction.
 *
 * The code is stored hashed in the cache, expires after OTP_TTL_MINUTES, is single-use,
 * dies after MAX_ATTEMPTS wrong tries, and can only be re-sent every RESEND_COOLDOWN seconds.
 * Both endpoints answer JSON (the modal on the appointment list calls them with fetch).
 */
class AppointmentDeleteAllController extends Controller
{
    private const OTP_TTL_MINUTES = 5;
    private const RESEND_COOLDOWN = 60; // seconds
    private const MAX_ATTEMPTS    = 5;

    public function sendOtp(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->email) {
            return $this->fail('Your admin account has no email address on file.', 422);
        }

        $total = Appointment::count();
        if ($total === 0) {
            return $this->fail('There are no appointments to delete.', 422);
        }

        if (Cache::has($this->key($user, 'cooldown'))) {
            return $this->fail('Please wait a moment before requesting another code.', 429);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->key($user, 'otp'), [
            'hash'       => Hash::make($otp),
            'attempts'   => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES)->timestamp,
        ], now()->addMinutes(self::OTP_TTL_MINUTES));

        $adminName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: 'Admin';

        try {
            Mail::to($user->email)->send(new DeleteAllOtpMail($otp, self::OTP_TTL_MINUTES, $total, $adminName));
        } catch (Throwable $e) {
            Cache::forget($this->key($user, 'otp'));
            report($e);

            return $this->fail('We could not send the email. Check the mail settings (.env) and try again.', 500);
        }

        Cache::put($this->key($user, 'cooldown'), true, now()->addSeconds(self::RESEND_COOLDOWN));

        return response()->json([
            'ok'         => true,
            'email'      => $this->mask($user->email),
            'expires_in' => self::OTP_TTL_MINUTES,
            'cooldown'   => self::RESEND_COOLDOWN,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $otp  = trim((string) $request->input('otp', ''));

        if (!preg_match('/^\d{6}$/', $otp)) {
            return $this->fail('Enter the 6-digit code from your email.', 422);
        }

        $key    = $this->key($user, 'otp');
        $record = Cache::get($key);

        if (!$record) {
            return $this->fail('That code has expired or was never requested. Send a new code.', 422);
        }

        if (!Hash::check($otp, $record['hash'])) {
            $record['attempts']++;

            if ($record['attempts'] >= self::MAX_ATTEMPTS) {
                Cache::forget($key);

                return $this->fail('Too many wrong codes. Send a new code to try again.', 429);
            }

            // keep the ORIGINAL expiry, only the attempt counter changes
            Cache::put($key, $record, Carbon::createFromTimestamp($record['expires_at']));

            return $this->fail('Wrong code. ' . (self::MAX_ATTEMPTS - $record['attempts']) . ' attempt(s) left.', 422);
        }

        Cache::forget($key); // single use

        try {
            $count = DB::transaction(function () use ($user) {
                // One query on purpose: no per-row model events. Child rows follow the foreign keys.
                $deleted = Appointment::query()->delete();

                AuditLog::record(
                    'admin.appointments.deleted_all',
                    $user,
                    "Admin deleted ALL appointments ({$deleted} deleted), confirmed by email code"
                );

                return $deleted;
            });
        } catch (QueryException $e) {
            report($e);

            return $this->fail(
                'The database blocked the delete because other records still depend on these appointments. Nothing was deleted.',
                409
            );
        }

        $message = "Deleted {$count} " . Str::plural('appointment', $count) . '.';
        $request->session()->flash('status', $message);

        return response()->json([
            'ok'       => true,
            'message'  => $message,
            'redirect' => route('admin.appointments.index'),
        ]);
    }

    private function key($user, string $part): string
    {
        return "admin-delete-all:{$user->id}:{$part}";
    }

    private function mask(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1) . str_repeat('•', max(mb_strlen($local) - 1, 2)) . '@' . $domain;
    }

    private function fail(string $message, int $status): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => $message], $status);
    }
}
<?php

namespace App\Observers;

use App\Mail\AppointmentStatusMail;
use App\Models\Appointment;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Two jobs, both triggered by Eloquent model events on Appointment:
 *
 *  1. Audit trail safety net: every status change writes one `appointment.status_changed` entry (from → to).
 *  2. Gmail / email notification: the client is emailed when a request is first received (created) and on EVERY
 *     status change (updated), using AppointmentStatusMail. A mail problem never blocks the action itself —
 *     it is logged to storage/logs/laravel.log and the app carries on.
 *
 * Turn the emails off without touching code with SSC_STATUS_EMAILS=false in .env.
 * (Bulk updates through the query builder skip model events, so they neither log nor email.)
 */
class AppointmentObserver
{
    public function created(Appointment $appointment): void
    {
        $this->notify($appointment, null);
    }

    public function updated(Appointment $appointment): void
    {
        if (!$appointment->wasChanged('status')) {
            return;
        }

        $from = $appointment->getOriginal('status') ?? '—';
        $to   = $appointment->status;

        AuditLog::record(
            'appointment.status_changed',
            $appointment,
            "Status changed: {$from} → {$to} (\"{$appointment->activity_title}\")"
        );

        $this->notify($appointment, $from === '—' ? null : $from);
    }

    private function notify(Appointment $appointment, ?string $from): void
    {
        if (!config('ssc.notifications.status_emails', true)) {
            return;
        }

        try {
            $appointment->loadMissing(['client', 'facility']);

            $email = $appointment->client->email ?? null;
            if (!$email) {
                return;
            }

            Mail::to($email)->send(new AppointmentStatusMail($appointment, $from));
        } catch (\Throwable $e) {
            Log::warning("Status email for appointment #{$appointment->id} failed: " . $e->getMessage());
        }
    }
}
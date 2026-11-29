<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Printing service for the client "My Appointments" module.
 *  - show(): printable slip for ONE appointment (owner only).
 *  - all():  printable report of the client's appointments (?scope=all|active|history).
 */
class AppointmentPrintController extends Controller
{
    /** Keep in sync with how MyAppointmentController splits the Active / History tabs. */
    private const HISTORY_STATUSES = ['finished', 'cancelled'];

    private const STATUS_LABELS = [
        'pending'           => 'Pending',
        'verified'          => 'Verified',
        'payment_submitted' => 'Payment submitted',
        'receipt_confirmed' => 'Receipt confirmed',
        'form_submitted'    => 'Form submitted',
        'scheduled'         => 'Scheduled',
        'finished'          => 'Finished',
        'rescheduled'       => 'Rescheduled',
        'cancelled'         => 'Cancelled',
    ];

    private const TYPE_LABELS = [
        'appointment'      => 'Appointment',
        'room_reservation' => 'Room Reservation',
        'free_use'         => 'Free Use',
    ];

    private const SCOPES = [
        'all'     => 'All Appointments',
        'active'  => 'Active Appointments',
        'history' => 'Past Appointments (History)',
    ];

    public function show(Request $request, Appointment $appointment)
    {
        // Only the owner can print their own appointment.
        abort_unless($appointment->user_id === $request->user()->id, 404);

        $appointment->load(['client', 'facility', 'payment', 'commitmentAcknowledgment', 'reschedulingFees', 'feedback']);

        $ref = $this->ref($appointment);

        $pdf = Pdf::loadView('client.appointments.print-single', [
            'appointment'  => $appointment,
            'ref'          => $ref,
            'statusLabels' => self::STATUS_LABELS,
            'typeLabels'   => self::TYPE_LABELS,
            'printedAt'    => now(),
        ])->setPaper('a4', 'portrait');

        AuditLog::record('client.appointments.printed', $appointment, "Client printed appointment slip {$ref}");

        return $this->output($pdf, $request, "{$ref}-appointment-slip.pdf");
    }

    public function all(Request $request)
    {
        $user  = $request->user();
        $scope = $request->query('scope', 'all');
        if (!isset(self::SCOPES[$scope])) {
            $scope = 'all';
        }

        $appointments = Appointment::with(['facility', 'payment', 'reschedulingFees'])
            ->where('user_id', $user->id)
            ->when($scope === 'active',  fn($q) => $q->whereNotIn('status', self::HISTORY_STATUSES))
            ->when($scope === 'history', fn($q) => $q->whereIn('status', self::HISTORY_STATUSES))
            ->orderByDesc('event_date')
            ->orderByDesc('start_time')
            ->get();

        $money = fn($v) => $v === null ? '—' : '₱' . number_format((float) $v, 2);
        $time  = fn($v) => $v ? Carbon::parse($v)->format('g:i A') : '—';

        $rows = $appointments->map(function (Appointment $a) use ($money, $time) {
            $p      = $a->payment;
            $isFree = $a->booking_type === 'free_use' || $a->track === 'free_use';

            return [
                'ref'          => $this->ref($a),
                'activity'     => $a->activity_title,
                'facility'     => $a->facility->name ?? '—',
                'date'         => $a->event_date ? $a->event_date->format('M j, Y') : '—',
                'time'         => $time($a->start_time) . ' – ' . $time($a->end_time),
                'type'         => self::TYPE_LABELS[$a->booking_type] ?? ucfirst((string) $a->booking_type),
                'status'       => self::STATUS_LABELS[$a->status] ?? ucfirst(str_replace('_', ' ', $a->status)),
                'resched'      => $a->reschedulingFees->count(),
                'total'        => $isFree ? 'Free' : $money($p?->total_amount),
                'paid'         => $isFree ? '—' : $money($p?->downpayment_amount),
                'gcash_ref'    => $p?->gcash_reference ?: '—',
            ];
        })->all();

        $summary = [
            'count'    => $appointments->count(),
            'by_status' => $appointments->groupBy('status')->map->count()
                ->mapWithKeys(fn($c, $s) => [self::STATUS_LABELS[$s] ?? $s => $c])->all(),
            'billed'   => $appointments->where('status', '!=', 'cancelled')
                ->sum(fn($a) => (float) ($a->payment->total_amount ?? 0)),
            'paid' => $appointments->sum(fn($a) => (float) ($a->payment->downpayment_amount ?? 0))
                    + $appointments->sum(fn($a) => (float) $a->reschedulingFees
                   ->whereNotNull('confirmed_at')->sum('fee_amount')),
        ];

        $pdf = Pdf::loadView('client.appointments.print-all', [
            'client'     => $user,
            'rows'       => $rows,
            'summary'    => $summary,
            'scopeLabel' => self::SCOPES[$scope],
            'printedAt'  => now(),
        ])->setPaper('a4', 'landscape');

        return $this->output($pdf, $request, 'SSC-my-appointments-' . $scope . '-' . now()->format('Ymd') . '.pdf');
    }

    private function ref(Appointment $a): string
    {
        return 'SSC-' . str_pad($a->id, 6, '0', STR_PAD_LEFT);
    }

    private function output($pdf, Request $request, string $file)
    {
        return $request->boolean('download') ? $pdf->download($file) : $pdf->stream($file);
    }
}
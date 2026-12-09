<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Printable appointment pages (admin side). Both are standalone HTML pages meant to be
 * opened in a new tab and printed (Print button / Ctrl+P).
 *
 *  - show(): ONE appointment, every detail (same data as the Review modal, plus assigned
 *            staff, cancellation info and signature lines).
 *  - all():  a table of appointments.
 *              ?scope=filtered  -> applies the list's own filters (mode / status / q)
 *              (no scope)       -> prints every appointment
 */
class AppointmentPrintController extends Controller
{
    public function show(Request $request, Appointment $appointment): View
    {
        $appointment->load([
            'client', 'facility', 'payment', 'commitmentAcknowledgment',
            'verifiedBy', 'cancelledBy', 'assignedStaff',
        ]);

        $a       = $appointment;
        $client  = $a->client;
        $payment = $a->payment;
        $ack     = $a->commitmentAcknowledgment;

        $person = fn($u) => $u ? (trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: null) : null;
        $money  = fn($v) => $v === null ? null : '₱' . number_format((float) $v, 2);
        $dt     = fn($v) => $v ? Carbon::parse($v)->format('M j, Y g:i A') : null;
        $day    = fn($v) => $v ? Carbon::parse($v)->format('M j, Y') : null;
        $tm     = fn($v) => $v ? Carbon::parse($v)->format('g:i A') : null;
        $label  = fn($v) => $v ? ucfirst(str_replace(['_', '-'], ' ', (string) $v)) : null;

        $sections = [];

        $sections['Client'] = [
            'Name'     => $person($client) ?? 'Unnamed client',
            'Contact'  => $client->phone_number ?? null,
            'Email'    => $client->email ?? null,
            'Barangay' => $a->barangay ?: ($client->barangay ?? null),
        ];

        $sections['Booking'] = [
            'Activity'           => $a->activity_title,
            'Facility'           => $a->facility->name ?? null,
            'Date'               => $day($a->event_date),
            'Time'               => ($tm($a->start_time) ?? '—') . ' – ' . ($tm($a->end_time) ?? '—'),
            'Type'               => AppointmentController::TYPE_LABELS[$a->booking_type] ?? $label($a->booking_type),
            'Rate'               => $label($a->rate_type),
            'Aircon'             => $a->aircon === null ? null : ($a->aircon ? 'Yes' : 'No'),
            'Expected attendees' => $a->expected_attendees,
            'Requested on'       => $dt($a->created_at),
            'Status'             => AppointmentController::STATUS_LABELS[$a->status] ?? $label($a->status),
        ];

        if ($a->cancelled_at || $a->status === 'cancelled') {
            $by = trim(($person($a->cancelledBy) ?? '') . ($a->cancelled_by_role ? ' (' . $label($a->cancelled_by_role) . ')' : ''));
            $sections['Cancellation'] = [
                'Cancelled on' => $dt($a->cancelled_at),
                'Cancelled by' => $by ?: null,
                'Reason'       => $a->cancellation_reason,
            ];
        }

        if ($payment) {
            $sections['Payment'] = [
                'Payment status'     => $label($payment->status),
                'Total'              => $money($payment->total_amount),
                'Downpayment'        => $money($payment->downpayment_amount),
                'Balance'            => $money($payment->balance_amount),
                'Balance due'        => $day($payment->balance_due_date),
                'GCash reference'    => $payment->gcash_reference,
                'Paid on'            => $dt($payment->paid_at),
                'Receipt confirmed'  => $dt($payment->receipt_confirmed_at),
                'Payment Order Slip' => $payment->receipt_path ? 'On file' : null,
                'Proof of payment'   => $payment->proof_of_payment_path ? 'On file' : null,
                'Client note'        => $payment->client_notes,
            ];
        } elseif ($a->track === 'free_use') {
            $sections['Free-use approval'] = [
                'Approval form' => $a->approval_form_path ? 'Attached' : null,
                'Submitted on'  => $dt($a->approval_form_submitted_at),
            ];
        }

        $sections['Verification & commitment'] = [
            'Verified by'                  => $person($a->verifiedBy),
            'Verified on'                  => $dt($a->verified_at),
            'Commitment form acknowledged' => $ack ? $dt($ack->created_at) : null,
        ];

        if ($a->notes) {
            $sections['Notes'] = ['Notes' => $a->notes];
        }

        $staff = $a->assignedStaff
            ->filter(fn($s) => $s->pivot->status === 'assigned')
            ->map(fn($s) => [
                'name' => $person($s) ?: 'Staff #' . $s->id,
                'from' => $tm($s->pivot->start_time),
                'to'   => $tm($s->pivot->end_time),
            ])->values()->all();

        return view('admin.appointments.print-show', [
            'id'          => $a->id,
            'statusLabel' => AppointmentController::STATUS_LABELS[$a->status] ?? $label($a->status),
            'sections'    => $sections,
            'staff'       => $staff,
            'printedBy'   => $this->printedBy($request),
            'printedAt'   => now()->format('M j, Y g:i A'),
        ]);
    }

    public function all(Request $request): View
    {
        $filtered = $request->query('scope') === 'filtered';
        $mode     = $request->query('mode') === 'scheduled' ? 'scheduled' : 'all';
        $status   = $request->query('status');
        $search   = trim((string) $request->query('q', ''));
        $labels   = AppointmentController::STATUS_LABELS;

        // Same filters as the admin list (AppointmentController@listing).
        $appointments = Appointment::with(['client', 'facility', 'payment'])
            ->when($filtered && $mode === 'scheduled', fn($x) => $x->where('status', 'scheduled'))
            ->when($filtered && $mode === 'all' && $status && isset($labels[$status]), fn($x) => $x->where('status', $status))
            ->when($filtered && $search !== '', function ($x) use ($search) {
                $x->where(function ($w) use ($search) {
                    $w->where('activity_title', 'like', "%{$search}%")
                      ->orWhereHas('client', fn($c) => $c
                          ->where('first_name', 'like', "%{$search}%")
                          ->orWhere('last_name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('event_date')->orderBy('start_time')
            ->get();

        $tm = fn($v) => $v ? Carbon::parse($v)->format('g:i A') : '—';

        $rows = $appointments->map(function (Appointment $a) use ($labels, $tm) {
            $c = $a->client;
            return [
                'id'       => $a->id,
                'client'   => trim(($c->first_name ?? '') . ' ' . ($c->last_name ?? '')) ?: 'Unnamed client',
                'contact'  => $c->phone_number ?? null,
                'activity' => $a->activity_title,
                'facility' => $a->facility->name ?? null,
                'date'     => $a->event_date ? $a->event_date->format('M j, Y') : null,
                'time'     => $tm($a->start_time) . ' – ' . $tm($a->end_time),
                'type'     => AppointmentController::TYPE_LABELS[$a->booking_type] ?? ucfirst((string) $a->booking_type),
                'status'   => $labels[$a->status] ?? ucfirst(str_replace('_', ' ', $a->status)),
                'payment'  => $a->payment ? ucfirst(str_replace(['_', '-'], ' ', (string) $a->payment->status)) : null,
                'total'    => $a->payment && $a->payment->total_amount !== null
                                ? '₱' . number_format((float) $a->payment->total_amount, 2) : null,
            ];
        })->all();

        $byStatus = $appointments->countBy('status');
        $summary  = collect($labels)
            ->map(fn($l, $k) => ['label' => $l, 'n' => $byStatus[$k] ?? 0])
            ->filter(fn($s) => $s['n'] > 0)
            ->values()->all();

        if ($filtered) {
            $parts   = [];
            $parts[] = $mode === 'scheduled'
                ? 'Scheduled appointments'
                : (($status && isset($labels[$status])) ? 'Status: ' . $labels[$status] : 'All statuses');
            if ($search !== '') {
                $parts[] = 'Search: "' . $search . '"';
            }
            $filterLabel = implode(' · ', $parts);
        } else {
            $filterLabel = 'All appointments';
        }

        return view('admin.appointments.print-all', [
            'rows'        => $rows,
            'total'       => count($rows),
            'summary'     => $summary,
            'filterLabel' => $filterLabel,
            'printedBy'   => $this->printedBy($request),
            'printedAt'   => now()->format('M j, Y g:i A'),
        ]);
    }

    private function printedBy(Request $request): string
    {
        $u = $request->user();

        return trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: ($u->email ?? 'Admin');
    }
}
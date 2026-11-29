<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Appointment Slip {{ $ref }}</title>
    @include('client.appointments.print._styles')
</head>
<body>
@php
    $client  = $appointment->client;
    $payment = $appointment->payment;
    $isFree  = $appointment->booking_type === 'free_use' || $appointment->track === 'free_use';
    $money   = fn($v) => $v === null ? '—' : '₱' . number_format((float) $v, 2);
    $dt      = fn($v) => $v ? \Carbon\Carbon::parse($v)->format('M j, Y g:i A') : '—';
    $tm      = fn($v) => $v ? \Carbon\Carbon::parse($v)->format('g:i A') : '—';
    $status  = $statusLabels[$appointment->status] ?? ucfirst(str_replace('_', ' ', $appointment->status));
    $type    = $typeLabels[$appointment->booking_type] ?? ucfirst((string) $appointment->booking_type);
@endphp

<div class="header">
    <h1>MUNICIPALITY OF SUBIC</h1>
    <h2>SUBIC SPORTS COMPLEX</h2>
    <h3>APPOINTMENT SLIP</h3>
</div>

<table class="meta-table">
    <tr><td class="label">Reference No.</td><td>{{ $ref }}</td>
        <td class="label">Date Printed</td><td>{{ $printedAt->format('F j, Y g:i A') }}</td></tr>
    <tr><td class="label">Booking Type</td><td>{{ $type }}</td>
        <td class="label">Status</td><td><strong>{{ $status }}</strong></td></tr>
</table>

<div class="section-title">I. CLIENT DETAILS</div>
<table class="meta-table">
    <tr><td class="label">Name</td><td>{{ trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? '')) ?: '—' }}</td>
        <td class="label">Contact No.</td><td>{{ $client->phone_number ?? '—' }}</td></tr>
    <tr><td class="label">Email</td><td>{{ $client->email ?? '—' }}</td>
        <td class="label">Barangay</td><td>{{ $appointment->barangay ?? ($client->barangay ?? '—') }}</td></tr>
</table>

<div class="section-title">II. APPOINTMENT DETAILS</div>
<table class="meta-table">
    <tr><td class="label">Event / Activity</td><td colspan="3">{{ $appointment->activity_title }}</td></tr>
    <tr><td class="label">Facility</td><td>{{ $appointment->facility->name ?? '—' }}</td>
        <td class="label">Date</td><td>{{ $appointment->event_date ? $appointment->event_date->format('F j, Y') : '—' }}</td></tr>
    <tr><td class="label">Time</td><td>{{ $tm($appointment->start_time) }} – {{ $tm($appointment->end_time) }}</td>
        <td class="label">Expected Attendees</td><td>{{ $appointment->expected_attendees ?? '—' }}</td></tr>
    @if(!$isFree)
        <tr><td class="label">Mode of Rent</td>
            <td colspan="3">{{ $appointment->rate_type ? ucfirst(str_replace('_', ' ', $appointment->rate_type)) : '—' }}{{ $appointment->aircon !== null ? ($appointment->aircon ? ' (with aircon)' : ' (without aircon)') : '' }}</td></tr>
    @endif
    <tr><td class="label">Date Requested</td><td colspan="3">{{ $dt($appointment->created_at) }}</td></tr>
</table>

<div class="section-title">III. PROCESSING STATUS</div>
<table class="meta-table">
    <tr><td class="label">Verified by Staff</td><td>{{ $appointment->verified_at ? $dt($appointment->verified_at) : 'Not yet verified' }}</td>
        <td class="label">Commitment Form</td><td>{{ $appointment->commitmentAcknowledgment ? 'Acknowledged ' . $dt($appointment->commitmentAcknowledgment->created_at) : '—' }}</td></tr>
    @if($isFree)
        <tr><td class="label">Approval Form</td>
            <td colspan="3">{{ $appointment->approval_form_path ? 'Submitted ' . $dt($appointment->approval_form_submitted_at) : 'Not yet submitted' }}</td></tr>
    @endif
</table>

<div class="section-title">IV. BILLING &amp; PAYMENT</div>
@if($isFree)
    <p>Free-use appointment — no payment required.</p>
@elseif(!$payment)
    <p>No payment submitted yet.</p>
@else
    <table class="grid">
        <thead><tr><th>Description</th><th class="amount">Amount</th></tr></thead>
        <tbody>
            <tr><td>Rental ({{ $appointment->rate_type ? ucfirst(str_replace('_', ' ', $appointment->rate_type)) : 'Base' }})</td><td class="amount">{{ $money($payment->base_amount) }}</td></tr>
            <tr><td>Ingress (before event)</td><td class="amount">{{ $money($payment->ingress_before) }}</td></tr>
            <tr><td>Ingress (after event)</td><td class="amount">{{ $money($payment->ingress_after) }}</td></tr>
            <tr class="total-row"><td>TOTAL</td><td class="amount">{{ $money($payment->total_amount) }}</td></tr>
            <tr class="total-row"><td>Amount Paid</td><td class="amount">{{ $money($payment->downpayment_amount) }}</td></tr>
            @if((float) $payment->balance_amount > 0)
                <tr><td>Remaining Balance{{ $payment->balance_due_date ? ' (due ' . \Carbon\Carbon::parse($payment->balance_due_date)->format('M j, Y') . ')' : '' }}</td>
                    <td class="amount">{{ $money($payment->balance_amount) }}</td></tr>
            @endif
        </tbody>
    </table>
    <table class="meta-table">
        <tr><td class="label">Payment Status</td><td>{{ ucfirst(str_replace(['_', '-'], ' ', (string) $payment->status)) }}</td>
            <td class="label">GCash Reference</td><td>{{ $payment->gcash_reference ?: '—' }}</td></tr>
        <tr><td class="label">Date Paid</td><td>{{ $dt($payment->paid_at ?? $payment->created_at) }}</td>
            <td class="label">Receipt Confirmed</td><td>{{ $dt($payment->receipt_confirmed_at) }}</td></tr>
    </table>
@endif

@if($appointment->reschedulingFees->count())
    <div class="section-title">V. RESCHEDULING HISTORY</div>
    <table class="grid">
        <thead>
            <tr>
                <th>Date Filed</th>
                <th>Original Schedule</th>
                <th>New Schedule</th>
                <th class="amount">Fee ({{ $appointment->reschedulingFees->first()->fee_percent ? rtrim(rtrim(number_format($appointment->reschedulingFees->first()->fee_percent, 2), '0'), '.') . '%' : '' }})</th>
                <th>Status</th>
                <th>GCash Ref.</th>
            </tr>
        </thead>
        <tbody>
            @foreach($appointment->reschedulingFees as $fee)
                <tr>
                    <td>{{ $dt($fee->submitted_at ?? $fee->created_at) }}</td>
                    <td>
                        {{ $fee->original_date ? $fee->original_date->format('M j, Y') : '—' }}<br>
                        <span class="muted">{{ $tm($fee->original_start_time) }} – {{ $tm($fee->original_end_time) }}</span>
                    </td>
                    <td>
                        {{ $fee->new_date ? $fee->new_date->format('M j, Y') : '—' }}<br>
                        <span class="muted">{{ $tm($fee->new_start_time) }} – {{ $tm($fee->new_end_time) }}</span>
                    </td>
                    <td class="amount">{{ $money($fee->fee_amount) }}</td>
                    <td>
                        {{ ucfirst(str_replace('_', ' ', (string) ($fee->status ?: '—'))) }}
                        @if($fee->confirmed_at)<br><span class="muted">Confirmed {{ $fee->confirmed_at->format('M j, Y') }}</span>@endif
                    </td>
                    <td>{{ $fee->gcash_reference ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if($appointment->status === 'cancelled')
    <div class="section-title">CANCELLATION</div>
    <table class="meta-table">
        <tr><td class="label">Cancelled On</td><td>{{ $dt($appointment->cancelled_at) }}</td>
            <td class="label">Cancelled By</td><td>{{ $appointment->cancelled_by_role ? ucfirst($appointment->cancelled_by_role) : '—' }}</td></tr>
        <tr><td class="label">Reason</td><td colspan="3">{{ $appointment->cancellation_reason ?: '—' }}</td></tr>
    </table>
@endif

@if($appointment->status === 'finished')
    <div class="section-title">FEEDBACK</div>
    <p>{{ $appointment->feedback ? 'Feedback submitted — thank you.' : 'No feedback submitted yet.' }}</p>
@endif

<p class="note">
    This slip is a system-generated record of your appointment and is not an official Municipal receipt.
    Cancellations are non-refundable ({{ \App\Http\Controllers\Client\ReservationController::CANCELLATION_REFUND_PERCENT }}% cashback).
    Rescheduling a paid appointment incurs an additional {{ \App\Http\Controllers\Client\ReservationController::RESCHEDULING_FEE_PERCENT }}% fee.
</p>

<table class="sig-table">
    <tr>
        <td><div class="sig-line">Client's Signature</div></td>
        <td><div class="sig-line">Received by (SSC Staff)</div></td>
    </tr>
</table>
</body>
</html>
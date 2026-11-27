<?php

namespace App\Mail;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * "Your booking is now …" email, sent to the client on EVERY appointment status change (and when a request is first
 * received). The wording per status lives in copy() so it can be edited in one place.
 */
class AppointmentStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Appointment $appointment, public ?string $fromStatus = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[SSC] ' . self::copy($this->appointment)['headline'] . ' — ' . $this->appointment->activity_title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.appointment-status', with: [
            'c'      => self::copy($this->appointment),
            'labels' => [$this->fromStatus ? ucfirst(str_replace('_', ' ', $this->fromStatus)) : null, ucfirst(str_replace('_', ' ', $this->appointment->status))],
        ]);
    }

    /** @return array{headline:string,body:string,next:?string,tone:string} */
    public static function copy(Appointment $a): array
    {
        $free = $a->track === 'free_use';
        $when = $a->event_date->format('F j, Y') . ', ' . Carbon::parse($a->start_time)->format('g:i A') . ' – ' . Carbon::parse($a->end_time)->format('g:i A');
        $where = $a->facility->name ?? 'Subic Sports Complex';

        return match ($a->status) {
            'pending' => [
                'headline' => 'We received your request', 'tone' => 'info',
                'body' => "Your booking request for “{$a->activity_title}” at {$where} on {$when} is now pending. Our staff will review it shortly.",
                'next' => 'Nothing to do yet — we\'ll email you again once staff has verified it.',
            ],
            'verified' => [
                'headline' => 'Your request was verified', 'tone' => 'good',
                'body' => "Staff verified your booking for “{$a->activity_title}” ({$where}, {$when}).",
                'next' => $free
                    ? 'Next: open My Appointments and attach your Mayor-approved form.'
                    : 'Next: open My Appointments and press Pay to settle the amount through GCash.',
            ],
            'payment_submitted' => [
                'headline' => 'Payment submitted', 'tone' => 'info',
                'body' => "We recorded your GCash payment for “{$a->activity_title}”. Your Payment Order Slip has been generated.",
                'next' => 'Next: review the slip and confirm receipt in My Appointments so the admin can schedule your event.',
            ],
            'receipt_confirmed' => [
                'headline' => 'Receipt confirmed', 'tone' => 'good',
                'body' => "Your payment details for “{$a->activity_title}” are now with the admin for scheduling ({$where}, {$when}).",
                'next' => 'We\'ll email you as soon as the date is confirmed.',
            ],
            'form_submitted' => [
                'headline' => 'Approval form received', 'tone' => 'good',
                'body' => "We received your approval form for “{$a->activity_title}”. It is now with the admin for scheduling ({$where}, {$when}).",
                'next' => 'We\'ll email you as soon as the date is confirmed.',
            ],
            'scheduled' => [
                'headline' => 'Your event is scheduled', 'tone' => 'good',
                'body' => "Good news — “{$a->activity_title}” is confirmed at {$where} on {$when}.",
                'next' => 'Please arrive a little early and bring a valid ID. You can see the details in My Appointments.',
            ],
            'finished' => [
                'headline' => 'Event finished — thank you', 'tone' => 'info',
                'body' => "“{$a->activity_title}” at {$where} on {$a->event_date->format('F j, Y')} is now marked finished. Thank you for choosing the Subic Sports Complex.",
                'next' => 'We\'ll send a short feedback request soon — it takes under a minute.',
            ],
            'cancelled' => [
                'headline' => 'Your booking was cancelled', 'tone' => 'warn',
                'body' => "The booking “{$a->activity_title}” ({$where}, {$when}) has been cancelled.",
                'next' => 'Cancelled bookings are not refunded under SSC policy unless SSC opens a refund for you. If you didn\'t ask for this, please contact the SSC office.',
            ],
            'rescheduled' => [
                'headline' => 'Please choose a new schedule', 'tone' => 'warn',
                'body' => "Staff asked for “{$a->activity_title}” ({$where}, {$when}) to be rescheduled.",
                'next' => 'Open My Appointments to see the details, or contact the SSC office.',
            ],
            default => [
                'headline' => 'Booking update', 'tone' => 'info',
                'body' => "The status of “{$a->activity_title}” changed to " . str_replace('_', ' ', $a->status) . '.',
                'next' => null,
            ],
        };
    }
}
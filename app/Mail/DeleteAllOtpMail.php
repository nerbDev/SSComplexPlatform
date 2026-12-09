<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent immediately (not queued) so the code arrives while the admin is looking at the modal. */
class DeleteAllOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $otp,
        public int $minutes,
        public int $total,
        public string $adminName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your code to confirm deleting all appointments');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-delete-all-otp');
    }
}
<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AppointmentCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $details) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Appointment CANCELLED: ' . $this->details['doctor_name'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.appointment_cancelled', // We will create this view next
        );
    }
}
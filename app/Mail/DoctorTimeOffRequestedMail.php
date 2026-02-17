<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DoctorTimeOffRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $mailData;

    public function __construct(array $mailData)
    {
        $this->mailData = $mailData;
    }

    public function build()
    {
        return $this->subject('Doctor Time-Off Request Submitted')
            ->view('emails.doctor_timeoff_requested', [
                'details' => $this->mailData,
            ]);
    }
}


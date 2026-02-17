<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DoctorTimeOffStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $mailData;

    public function __construct(array $mailData)
    {
        $this->mailData = $mailData;
    }

    public function build()
    {
        $status = strtolower((string) ($this->mailData['status'] ?? 'updated'));
        $subject = "Time-Off Request {$status}";

        return $this->subject($subject)
            ->view('emails.doctor_timeoff_status', [
                'details' => $this->mailData,
            ]);
    }
}


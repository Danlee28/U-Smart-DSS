<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentAccountCreated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $studentName)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your U-Smart DSS account was created');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.student-account-created', with: ['studentName' => $this->studentName]);
    }
}

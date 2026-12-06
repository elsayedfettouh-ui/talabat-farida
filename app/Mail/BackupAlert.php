<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The backup alert email to ALERT_MAIL_TO (D-190). Same words as the text message, no technical reason. */
class BackupAlert extends Mailable
{
    public function __construct(public readonly string $text) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('backup.mail_subject'));
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p dir="rtl" lang="ar">'.e($this->text).'</p>');
    }
}

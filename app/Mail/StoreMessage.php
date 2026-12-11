<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Every store email in one Arabic, right-to-left template with the logo (docs/14-egypt.md,
 * part 4, D-225): order messages, merchant decisions, sign-up codes and password links.
 * The words are the same as lang/ar/orders.php notify. The buyer's never name a merchant (D-036).
 */
class StoreMessage extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  string  $title  The subject, without the store's name.
     * @param  list<string>  $lines  Paragraphs, plain text.
     */
    public function __construct(
        public readonly string $title,
        public readonly array $lines,
        public readonly ?string $url = null,
        public readonly ?string $button = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('store.name').': '.$this->title);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.message');
    }
}

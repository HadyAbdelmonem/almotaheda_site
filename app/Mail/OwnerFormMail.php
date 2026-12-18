<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A plain owner alert for the site's forms (contact, wholesale), so a new
 * message reaches the shop owner's inbox the way a new order does.
 */
class OwnerFormMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<string, string> $lines */
    public function __construct(public string $subjectLine, public array $lines) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.owner-form',
            with: ['lines' => $this->lines, 'heading' => $this->subjectLine],
        );
    }
}

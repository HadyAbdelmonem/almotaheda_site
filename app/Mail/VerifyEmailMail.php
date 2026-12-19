<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The confirmation link a customer clicks to prove the email on the account is
 * theirs. The link is a temporary signed URL (7 days) built by
 * EmailVerificationController::signedUrl().
 */
class VerifyEmailMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'أكد بريدك الإلكتروني — الصفا للتوريدات الكهربائية');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verify-email',
            with: ['url' => $this->url, 'name' => $this->user->name],
        );
    }
}

<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a producer that the platform made a profile with their published work, and gives them the link to keep it or
 * delete it. Unlike the other emails, it is not stored in the emails table: the link carries the key, and the account
 * only keeps its hash. It only informs, so it must never carry promotion.
 */
class ClaimProfileEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $userName,
        public string $url,
        public string $expiresAt,
        public string $privacyUrl,
    ) {}

    /**
     * Replies reach a real inbox: the producer may want to ask where their data came from.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: config('mail.contact_email'),
            subject: trans('emails.claim_profile_subject', ['app_name' => config('app.name')]),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.claim_profile',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}

<?php

namespace App\Mail;

use App\Models\Business;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ChatbotCapacityMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public int $used, public int $limit) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Website assistant is nearing its daily reply limit',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.chatbot-capacity',
        );
    }

    /**
     * Sent straight away, the same way a new support message is, so the warning
     * arrives even when no queue worker is running.
     */
    public static function deliver(int $used, int $limit): bool
    {
        $email = config('mail.support.address') ?: Business::current()->email;

        if (! is_string($email) || $email === '') {
            return false;
        }

        try {
            Mail::to($email)->send(new self($used, $limit));

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}

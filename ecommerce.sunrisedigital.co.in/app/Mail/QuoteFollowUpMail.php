<?php

namespace App\Mail;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class QuoteFollowUpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Quote $quote) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your quote for '.$this->quote->service->name.' is still waiting',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.quote-follow-up',
        );
    }

    public static function deliver(Quote $quote): bool
    {
        if (blank($quote->email)) {
            return false;
        }

        try {
            $quote->loadMissing('service');
            Mail::to($quote->email)->send(new self($quote));

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}

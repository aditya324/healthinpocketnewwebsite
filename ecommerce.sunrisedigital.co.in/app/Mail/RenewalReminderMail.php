<?php

namespace App\Mail;

use App\Models\Subscription;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RenewalReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Subscription $subscription,
        public CarbonInterface $renewsAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your '.$this->subscription->name.' renews on '.$this->renewsAt->format('j M Y'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.renewal-reminder',
        );
    }

    public static function deliver(Subscription $subscription, CarbonInterface $renewsAt): bool
    {
        $email = $subscription->order?->email ?? $subscription->user?->email;

        if (blank($email)) {
            return false;
        }

        try {
            Mail::to($email)->send(new self($subscription, $renewsAt));

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}

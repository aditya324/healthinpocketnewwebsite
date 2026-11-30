<?php

namespace App\Mail;

use App\Models\WishlistItem;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class WishlistDealMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public WishlistItem $item) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->item->service->name.' is on deal',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.wishlist-deal',
        );
    }

    public static function deliver(WishlistItem $item): bool
    {
        $email = $item->user?->email;

        if (blank($email)) {
            return false;
        }

        try {
            $item->loadMissing(['service', 'user']);
            Mail::to($email)->send(new self($item));

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}

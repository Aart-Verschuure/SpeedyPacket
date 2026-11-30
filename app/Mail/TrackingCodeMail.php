<?php

namespace App\Mail;

use App\Models\package;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * De e-mail met de track & trace-code die de ontvanger na de bestelling krijgt.
 */
class TrackingCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public package $package) {}

    /**
     * Stuurt de mail naar de ontvanger. Lukt het versturen niet (de mailserver
     * is bijvoorbeeld niet bereikbaar), dan wordt de fout gelogd maar gaat de
     * bestelling gewoon door: de code staat ook in het overzicht.
     */
    public static function sendFor(package $package): void
    {
        $email = $package->receiverEmail();

        if ($email === null) {
            return;
        }

        try {
            Mail::to($email)->send(new self($package));
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Je track & trace-code: '.$this->package->tracking_code);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.tracking-code', with: [
            'order' => $this->package->order,
            'url' => route('volgen', ['code' => $this->package->tracking_code]),
        ]);
    }
}

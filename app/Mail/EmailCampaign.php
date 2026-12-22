<?php

namespace App\Mail;

use App\Models\Campaign;
use App\Models\CampaignMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class EmailCampaign extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Campaign $campaign,
        public CampaignMail $mail
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->campaign->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.email-campaign',
            with: [
                'body' => $this->getBody(),
                'openingsUrl' => URL::signedRoute('tracking.openings', ['mail' => $this->mail]),
            ]
        );
    }

    /**
     * Replace every link in the campaign body with a signed tracking link
     * that redirects to the original destination.
     */
    public function getBody(): string
    {
        $body = (string) $this->campaign->body;

        if (! $this->campaign->track_click) {
            return $body;
        }

        return preg_replace_callback(
            '#href="([^"]*)"#',
            fn (array $match) => 'href="'.e(URL::signedRoute('tracking.clicks', [
                'mail' => $this->mail,
                'f' => html_entity_decode($match[1]),
            ])).'"',
            $body
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

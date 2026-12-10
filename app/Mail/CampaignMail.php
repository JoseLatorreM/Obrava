<?php

namespace App\Mail;

use App\Models\EmailCampaign;
use App\Models\EmailContact;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

/**
 * Correo de campaña.
 *
 * El remitente sale de la campaña, no de la configuración global, para no
 * mezclarlo con el correo transaccional. Siempre incluye baja en un clic.
 */
class CampaignMail extends Mailable
{
    public function __construct(
        public readonly EmailCampaign $campaign,
        public readonly EmailContact $contact,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->campaign->from_email, $this->campaign->from_name),
            subject: $this->campaign->subject,
            replyTo: $this->campaign->reply_to
                ? [new Address($this->campaign->reply_to)]
                : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->html(),
            text: $this->text(),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    private function unsubscribeUrl(): string
    {
        return URL::signedRoute('email.unsubscribe', ['contact' => $this->contact->id]);
    }

    private function html(): string
    {
        $url = e($this->unsubscribeUrl());

        $footer = '<p style="margin-top:24px;padding-top:12px;border-top:1px solid #e2e8f0;'
            .'font-size:12px;line-height:1.6;color:#64748b;font-family:Arial,sans-serif">'
            .'OBRAVA.CL · Abastecimiento industrial B2B · Santiago, Chile<br>'
            .'Recibes este correo porque tu empresa solicitó información o está registrada en OBRAVA.CL.<br>'
            .'<a href="'.$url.'" style="color:#64748b">Darme de baja</a>'
            .'</p>';

        return $this->campaign->body_html."\n".$footer;
    }

    private function text(): string
    {
        $body = trim((string) ($this->campaign->body_text ?? ''));

        if ($body === '') {
            $body = trim(html_entity_decode(strip_tags($this->campaign->body_html)));
        }

        return $body."\n\n—\nOBRAVA.CL · Santiago, Chile\n"
            .'Recibes este correo porque tu empresa solicitó información o está registrada en OBRAVA.CL.'."\n"
            .'Darte de baja: '.$this->unsubscribeUrl();
    }
}

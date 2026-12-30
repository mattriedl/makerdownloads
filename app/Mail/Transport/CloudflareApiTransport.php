<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * Sends mail through Cloudflare Email Sending's REST API (send_raw) over HTTPS, for servers whose
 * host blocks outgoing SMTP ports. Set MAIL_MAILER=cloudflare, CLOUDFLARE_EMAIL_ACCOUNT_ID and
 * CLOUDFLARE_EMAIL_TOKEN (an API token with Email Sending: Edit).
 */
class CloudflareApiTransport extends AbstractTransport
{
    public function __construct(private string $accountId, private string $token)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $envelope = $message->getEnvelope();
        $recipients = array_map(fn ($a) => $a->getAddress(), $envelope->getRecipients());

        $response = Http::withToken($this->token)->acceptJson()->timeout(30)
            ->post("https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/email/sending/send_raw", [
                'from' => $envelope->getSender()->getAddress(),
                'recipients' => array_values($recipients),
                'mime_message' => $message->toString(),
            ]);

        if (! $response->successful() || ! $response->json('success')) {
            $errors = collect($response->json('errors') ?? [])->pluck('message')->implode('; ');
            throw new TransportException('Cloudflare Email Sending failed (HTTP '.$response->status().'): '.($errors ?: substr($response->body(), 0, 300)));
        }
    }

    public function __toString(): string
    {
        return 'cloudflare-api';
    }
}

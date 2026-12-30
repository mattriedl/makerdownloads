<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class CloudflareMailTransportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.mailers.cloudflare.account_id' => 'acc123', 'mail.mailers.cloudflare.token' => 'tok456',
            'mail.from.address' => 'report@example.com', 'mail.from.name' => 'Example']);
    }

    public function test_sends_the_raw_message_to_cloudflare(): void
    {
        Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true, 'errors' => [], 'result' => ['queued' => ['owner@example.com']]])]);

        Mail::mailer('cloudflare')->raw('Hello there', fn ($m) => $m->to('owner@example.com')->subject('Test subject'));

        Http::assertSent(function (Request $r) {
            return $r->url() === 'https://api.cloudflare.com/client/v4/accounts/acc123/email/sending/send_raw'
                && $r->hasHeader('Authorization', 'Bearer tok456')
                && $r['from'] === 'report@example.com'
                && $r['recipients'] === ['owner@example.com']
                && str_contains($r['mime_message'], 'Subject: Test subject')
                && str_contains($r['mime_message'], 'Hello there');
        });
    }

    public function test_a_refused_send_raises_an_error(): void
    {
        Http::fake(['api.cloudflare.com/*' => Http::response(['success' => false, 'errors' => [['code' => 10001, 'message' => 'Destination not verified']]], 400)]);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Destination not verified');

        Mail::mailer('cloudflare')->raw('Hello', fn ($m) => $m->to('someone@example.com')->subject('x'));
    }
}

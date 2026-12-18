<?php

use Illuminate\Http\Client\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(fn () => config([
    'mail.mailers.smtp2go.api_key' => 'api-test-key',
    'mail.from' => ['address' => 'noreply@example.com', 'name' => 'Toko'],
]));

it('sends mail through the SMTP2GO API with the API key', function () {
    Http::fake(['api.smtp2go.com/*' => Http::response(['request_id' => 'r1', 'data' => ['succeeded' => 1, 'failed' => 0, 'email_id' => 'e1']])]);

    Mail::mailer('smtp2go')->html('<p>Halo</p>', function (Message $message): void {
        $message->to('budi@example.com', 'Budi')->cc('cc@example.com')->bcc('bcc@example.com')
            ->subject('Pembayaran berhasil')
            ->attachData('isi', 'nota.txt', ['mime' => 'text/plain']);
    });

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.smtp2go.com/v3/email/send'
        && $request->hasHeader('X-Smtp2go-Api-Key', 'api-test-key')
        && $request['sender'] === '"Toko" <noreply@example.com>'
        && $request['to'] === ['"Budi" <budi@example.com>']
        && $request['cc'] === ['cc@example.com']
        && $request['bcc'] === ['bcc@example.com']
        && $request['subject'] === 'Pembayaran berhasil'
        && $request['html_body'] === '<p>Halo</p>'
        && $request['attachments'] === [['filename' => 'nota.txt', 'fileblob' => base64_encode('isi'), 'mimetype' => 'text/plain']]);
});

it('fails the send when SMTP2GO rejects it, so a queued mail is retried', function () {
    Http::fake(['api.smtp2go.com/*' => Http::response(['data' => ['error_code' => 'E_ApiResponseCodes.API_EXCEPTION', 'error' => 'Invalid API key']], 401)]);

    Mail::mailer('smtp2go')->raw('Halo', fn (Message $message) => $message->to('budi@example.com')->subject('Tes'));
})->throws(TransportException::class, 'Invalid API key');

it('fails the send when SMTP2GO accepts the request but delivers to nobody', function () {
    Http::fake(['api.smtp2go.com/*' => Http::response(['data' => ['succeeded' => 0, 'failed' => 1, 'failures' => ['budi@example.com']]])]);

    Mail::mailer('smtp2go')->raw('Halo', fn (Message $message) => $message->to('budi@example.com')->subject('Tes'));
})->throws(TransportException::class);

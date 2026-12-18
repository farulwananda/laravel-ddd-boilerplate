<?php

namespace App\Shared\Infrastructure\Mail;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;
use Symfony\Component\Mime\Part\DataPart;

/**
 * Laravel mailer transport `smtp2go`: sends through the SMTP2GO HTTP API with an API key
 * (https://developers.smtp2go.com/docs/send-an-email). Written here because the SMTP2GO PHP packages
 * don't support this Laravel version yet. A failed send throws, so a queued mail is retried.
 */
final class Smtp2goTransport extends AbstractTransport
{
    private const ENDPOINT = 'https://api.smtp2go.com/v3/email/send';

    public function __construct(private string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $original = $message->getOriginalMessage();
        if (! $original instanceof Message) {
            throw new TransportException('SMTP2GO needs a structured message, not a raw MIME string.');
        }

        $email = MessageConverter::toEmail($original);
        $envelope = $message->getEnvelope();
        $addresses = fn (array $list): array => array_map(fn (Address $address): string => $address->toString(), $list);

        $files = ['attachments' => [], 'inlines' => []];
        foreach ($email->getAttachments() as $attachment) {
            $files[$this->isInline($attachment) ? 'inlines' : 'attachments'][] = [
                'filename' => $this->isInline($attachment) ? $attachment->getContentId() : ($attachment->getFilename() ?? 'attachment'),
                'fileblob' => base64_encode($attachment->getBody()),
                'mimetype' => $attachment->getMediaType().'/'.$attachment->getMediaSubtype(),
            ];
        }

        $payload = array_filter([
            'sender' => $envelope->getSender()->toString(),
            'to' => $addresses($email->getTo()),
            'cc' => $addresses($email->getCc()),
            'bcc' => $addresses($email->getBcc()),
            'subject' => (string) $email->getSubject(),
            'html_body' => $email->getHtmlBody() === null ? null : (string) $email->getHtmlBody(),
            'text_body' => $email->getTextBody() === null ? null : (string) $email->getTextBody(),
            'custom_headers' => array_map(
                fn (Address $address): array => ['header' => 'Reply-To', 'value' => $address->toString()],
                $email->getReplyTo(),
            ),
            ...$files,
        ], fn (mixed $value): bool => $value !== null && $value !== []);

        try {
            $response = Http::withHeaders(['X-Smtp2go-Api-Key' => $this->apiKey])
                ->acceptJson()
                ->timeout(30)
                ->post(self::ENDPOINT, $payload);
        } catch (ConnectionException $exception) {
            throw new TransportException('SMTP2GO could not be reached: '.$exception->getMessage(), 0, $exception);
        }

        if ($response->failed() || (int) $response->json('data.succeeded', 0) < 1) {
            $error = $response->json('data.error') ?? json_encode($response->json('data.failures')) ?: 'unknown error';

            throw new TransportException("SMTP2GO did not send the email (HTTP {$response->status()}): {$error}");
        }

        $message->setMessageId((string) $response->json('data.email_id', $message->getMessageId()));
    }

    private function isInline(DataPart $attachment): bool
    {
        return $attachment->getDisposition() === 'inline' && $attachment->hasContentId();
    }

    public function __toString(): string
    {
        return 'smtp2go+api://api.smtp2go.com';
    }
}

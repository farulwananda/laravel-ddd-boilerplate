<?php

namespace App\Shared\Messaging;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * One handler's delivery of one message: recorded as processed in the same transaction as the handler's changes,
 * so it runs to the end once, and a failure is retried.
 */
final class DeliverMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    /** @param  class-string<MessageHandler>  $handler */
    public function __construct(public readonly string $handler, public readonly string $messageId) {}

    public function handle(Outbox $outbox): void
    {
        $message = $outbox->restore(OutboxMessage::query()->where('message_id', $this->messageId)->firstOrFail());

        DB::transaction(function () use ($message): void {
            $first = ProcessedMessage::query()->insertOrIgnore(['consumer' => $this->handler::consumer(), 'message_id' => $this->messageId, 'processed_at' => now()]);

            if ($first === 1) {
                app($this->handler)->handle($message);
            }
        });
    }
}

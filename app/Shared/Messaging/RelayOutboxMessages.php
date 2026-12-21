<?php

namespace App\Shared\Messaging;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Hands each message not yet relayed to its handlers' queue. Runs after every commit that records a message and
 * every minute (`messages:relay`) for any the first run missed. A message relayed twice is harmless: each handler
 * skips a message it already processed.
 */
final class RelayOutboxMessages implements ShouldQueue
{
    use Queueable;

    public function handle(Outbox $outbox): void
    {
        OutboxMessage::query()->whereNull('relayed_at')->chunkById(100, function (Collection $messages) use ($outbox): void {
            foreach ($messages as $message) {
                foreach ($outbox->handlersFor($message->name) as $handler) {
                    DeliverMessage::dispatch($handler, $message->message_id);
                }
                $message->update(['relayed_at' => now()]);
            }
        });
    }
}

<?php

namespace App\Shared\Messaging;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * Messages between modules. A module records a message inside the transaction that makes the change, so the change
 * and the message commit together; after the commit the relay hands it to each subscribed handler on the queue.
 * No transaction spans two modules: each handler changes its own module in its own transaction.
 */
class Outbox
{
    /** @var array<string, class-string<Message>> */
    private array $messages = [];

    /** @var array<string, list<class-string<MessageHandler>>> */
    private array $handlers = [];

    /**
     * @param  class-string<Message>  $message
     * @param  class-string<MessageHandler>  $handler
     */
    public function subscribe(string $message, string $handler): void
    {
        $this->messages[$message::name()] = $message;
        $this->handlers[$message::name()][] = $handler;
    }

    /** @throws LogicException outside a transaction: the message would not commit with the change it reports */
    public function record(Message $message): void
    {
        DB::transactionLevel() > 0 || throw new LogicException('Record a message inside the transaction that makes the change.');

        OutboxMessage::create(['message_id' => (string) Str::ulid(), 'name' => $message::name(), 'payload' => $message->toPayload(), 'occurred_at' => now()]);
        DB::afterCommit(fn () => RelayOutboxMessages::dispatch());
    }

    /** @return list<class-string<MessageHandler>> */
    public function handlersFor(string $name): array
    {
        return $this->handlers[$name] ?? [];
    }

    public function restore(OutboxMessage $row): Message
    {
        $class = $this->messages[$row->name] ?? throw new LogicException("No module subscribes to {$row->name}.");

        return $class::fromPayload($row->payload);
    }
}

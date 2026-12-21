<?php

namespace App\Shared\Messaging;

/**
 * Reacts to a message of another module (or its own). Runs from the queue, at least once: the outbox records each
 * handler's delivery in the handler's own transaction, so a retry after a failure runs it again and a repeat after
 * success is skipped. A handler subscribes to one message (Outbox::subscribe) and checks it gets that one.
 */
interface MessageHandler
{
    /**
     * The name this handler records in `processed_messages`, `<module>.<action>` (e.g. `order.mark-paid`): fixed, and
     * the same in every language, so a port of the module picks up where this one left off.
     */
    public static function consumer(): string;

    public function handle(Message $message): void;
}

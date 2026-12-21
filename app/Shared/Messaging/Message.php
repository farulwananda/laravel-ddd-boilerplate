<?php

namespace App\Shared\Messaging;

/**
 * A fact one module tells the others, sent through the outbox as JSON so a module in another language can read it
 * too. The payload holds only JSON values (strings, ints, bools, lists and maps of them) and public ids, never
 * models or PHP objects. A change that breaks readers gets a new name (`order.paid.v2`), not a new shape.
 */
interface Message
{
    /** The name on the wire, with its version, e.g. `order.paid.v1`. */
    public static function name(): string;

    /** @return array<string, mixed> */
    public function toPayload(): array;

    /** @param  array<string, mixed>  $payload */
    public static function fromPayload(array $payload): static;
}

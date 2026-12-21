<?php

namespace App\Shared\Console;

use App\Shared\Messaging\Outbox;
use App\Shared\Messaging\RelayOutboxMessages;
use Illuminate\Console\Command;

final class RelayOutboxCommand extends Command
{
    protected $signature = 'messages:relay';

    protected $description = 'Relay outbox messages that were not handed to their handlers yet';

    public function handle(Outbox $outbox): int
    {
        (new RelayOutboxMessages)->handle($outbox);

        return self::SUCCESS;
    }
}

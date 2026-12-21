<?php

use App\Shared\Console\RelayOutboxCommand;
use App\Shared\Messaging\OutboxMessage;
use App\Shared\Messaging\ProcessedMessage;
use Illuminate\Support\Facades\Schedule;

Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('activitylog:clean')->daily();
Schedule::command(RelayOutboxCommand::class)->everyMinute()->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [OutboxMessage::class, ProcessedMessage::class]])->daily();

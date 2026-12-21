<?php

namespace App\Shared\Messaging;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A message a consumer has handled, so a repeated delivery is skipped.
 *
 * @property int $id
 * @property string $consumer
 * @property string $message_id
 * @property Carbon $processed_at
 */
class ProcessedMessage extends Model
{
    use MassPrunable;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        return static::query()->where('processed_at', '<=', now()->subDays(OutboxMessage::KEEP_DAYS));
    }
}

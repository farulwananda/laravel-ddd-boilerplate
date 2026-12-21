<?php

namespace App\Shared\Messaging;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A message written in the same transaction as the change it reports. Readers in other languages poll this table
 * by `id` and record what they handled in `processed_messages` under their own consumer name.
 *
 * @property int $id
 * @property string $message_id
 * @property string $name
 * @property array<string, mixed> $payload
 * @property Carbon $occurred_at
 * @property Carbon|null $relayed_at
 */
class OutboxMessage extends Model
{
    use MassPrunable;

    public const KEEP_DAYS = 30;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['payload' => 'array', 'occurred_at' => 'datetime', 'relayed_at' => 'datetime'];
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        return static::query()->where('relayed_at', '<=', now()->subDays(self::KEEP_DAYS));
    }
}

<?php

namespace App\Shared\Domain;

use Illuminate\Database\Eloquent\Concerns\HasUlids;

/**
 * Gives a model a lowercase ULID `public_id`, filled on create, that routes and API payloads use instead of the
 * numeric key. The numeric `id` stays the primary key for foreign keys and joins and never leaves the API.
 */
trait HasPublicId
{
    use HasUlids;

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, is_string($value) ? strtolower($value) : $value, $field);
    }
}

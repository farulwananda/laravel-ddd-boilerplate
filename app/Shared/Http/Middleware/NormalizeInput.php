<?php

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Normalizes input by naming convention before route binding and validation, the same way in every project:
 * - Public ids are lowercase ULIDs (HasPublicId) that clients may send in upper case: ULID-shaped route parameters
 *   and `id`/`*_id` fields are lowercased, so lookups compare exactly.
 * - Query strings and form posts carry booleans as text: `is_*`/`has_*` fields with "true"/"false"/"1"/"0" (or 1/0)
 *   become real booleans, so they validate and filter like JSON booleans.
 * Other values pass unchanged. For a JSON request, Laravel's `request` bag is the JSON body.
 */
class NormalizeInput
{
    private const ULID = '/^[0-9a-hjkmnp-tv-z]{26}$/i';

    public function handle(Request $request, Closure $next): Response
    {
        foreach ($request->route()?->parameters() ?? [] as $name => $value) {
            $request->route()->setParameter($name, $this->publicId($value));
        }

        $request->query->replace($this->normalizeArray($request->query->all()));
        $request->request->replace($this->normalizeArray($request->request->all()));

        return $next($request);
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    private function normalizeArray(array $payload): array
    {
        foreach ($payload as $key => $value) {
            $key = (string) $key;
            $payload[$key] = match (true) {
                is_array($value) => $this->normalizeArray($value),
                $key === 'id' || str_ends_with($key, '_id') => $this->publicId($value),
                str_starts_with($key, 'is_') || str_starts_with($key, 'has_') => $this->boolean($value),
                default => $value,
            };
        }

        return $payload;
    }

    private function publicId(mixed $value): mixed
    {
        return is_string($value) && preg_match(self::ULID, $value) === 1 ? strtolower($value) : $value;
    }

    private function boolean(mixed $value): mixed
    {
        return match (true) {
            $value === 1, is_string($value) && in_array(strtolower(trim($value)), ['1', 'true'], true) => true,
            $value === 0, is_string($value) && in_array(strtolower(trim($value)), ['0', 'false'], true) => false,
            default => $value,
        };
    }
}

<?php

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns "true"/"false"/"1"/"0" (and 1/0) into real booleans for every `is_*` and `has_*` field in the query, form
 * and JSON body, so query strings and form posts validate and filter like JSON booleans. Other values pass unchanged.
 */
class NormalizeBooleanInput
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query->all() !== []) {
            $request->query->replace($this->normalizeArray($request->query->all()));
        }

        if ($request->request->all() !== []) {
            $request->request->replace($this->normalizeArray($request->request->all()));
        }

        if ($request->isJson() && $request->json()->all() !== []) {
            $request->merge($this->normalizeArray($request->json()->all()));
        }

        return $next($request);
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    private function normalizeArray(array $payload): array
    {
        foreach ($payload as $key => $value) {
            $payload[$key] = is_array($value) ? $this->normalizeArray($value) : $this->normalizeValue((string) $key, $value);
        }

        return $payload;
    }

    private function normalizeValue(string $key, mixed $value): mixed
    {
        if (! str_starts_with($key, 'is_') && ! str_starts_with($key, 'has_')) {
            return $value;
        }

        return match (true) {
            $value === 1, is_string($value) && in_array(strtolower(trim($value)), ['1', 'true'], true) => true,
            $value === 0, is_string($value) && in_array(strtolower(trim($value)), ['0', 'false'], true) => false,
            default => $value,
        };
    }
}

<?php

namespace App\Shared\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A success response: `ApiResource::make(['data' => ..., 'meta' => ...])` puts those keys in the envelope, and
 * `make(null)` sends no body.
 */
class ApiResource extends JsonResource
{
    protected int $statusCode = 200;

    protected ?string $message = null;

    public function message(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function status(int $statusCode): static
    {
        $this->statusCode = $statusCode;

        return $this;
    }

    public function toResponse($request): JsonResponse
    {
        $body = $this->resource === null ? [] : $this->resolve($request);

        return response()->json(ApiEnvelope::envelope($this->statusCode, true, $this->message ?? __('api.ok'), $body), $this->statusCode);
    }
}

<?php

namespace App\Shared\Http;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A success response: `ApiResource::make(['data' => ..., 'meta' => ...])` keeps its keys, any other body
 * (a subclass's toArray) goes under `data`, and `make(null)` sends no `data`.
 */
class ApiResource extends JsonResource
{
    protected int $statusCode = 200;

    protected ?string $message = null;

    /**
     * @param  LengthAwarePaginator<array-key, mixed>  $page
     * @return array{current_page:int,last_page:int,per_page:int,total:int} the `meta` of a page of a list
     */
    public static function pageMeta(LengthAwarePaginator $page): array
    {
        return ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()];
    }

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
        if ($this->resource !== null && ! array_key_exists('data', $body)) {
            $body = ['data' => $body];
        }

        return response()->json(ApiEnvelope::envelope($this->statusCode, true, $this->message ?? __('api.ok'), $body), $this->statusCode);
    }
}

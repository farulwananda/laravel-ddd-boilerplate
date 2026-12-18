<?php

namespace App\Shared\Http;

use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class Controller
{
    /**
     * Standard `{data, meta: {current_page, last_page, per_page, total, ...$meta}}` response for a page of a list.
     *
     * @param  LengthAwarePaginator<array-key, mixed>  $page
     * @param  class-string<JsonResource>|Closure(array<array-key, mixed>): mixed  $data  the resource for each item, or a mapper from the page's items to `data`
     * @param  array<string, mixed>  $meta
     */
    protected function paginated(LengthAwarePaginator $page, string|Closure $data, array $meta = []): ApiResource
    {
        return ApiResource::make([
            'data' => $data instanceof Closure ? $data($page->items()) : $data::collection($page->items()),
            'meta' => ApiResource::pageMeta($page) + $meta,
        ]);
    }
}

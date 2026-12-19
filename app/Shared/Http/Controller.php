<?php

namespace App\Shared\Http;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class Controller
{
    private const PER_PAGE = 15;

    private const MAX_PER_PAGE = 100;

    /**
     * One page of a list as `{data, meta: {current_page, last_page, per_page, total}}`. The client picks the page with
     * `page` and its size with `per_page` (1 to 100, default 15).
     *
     * @param  class-string<JsonResource>  $resource
     */
    protected function paginated(Builder $query, string $resource): ApiResource
    {
        $page = $query->paginate(max(1, min(request()->integer('per_page', self::PER_PAGE), self::MAX_PER_PAGE)));

        return ApiResource::make([
            'data' => $resource::collection($page->items()),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }
}

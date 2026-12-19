<?php

namespace App\Modules\Catalog\Http\Client\Controllers;

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Http\Client\Resources\CategoryResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Closure;

class CategoryController extends Controller
{
    public function index(): ApiResource
    {
        return ApiResource::make(['data' => CategoryResource::collection(Category::withCount($this->activeProductsCount())->orderBy('name')->get())]);
    }

    public function show(Category $category): ApiResource
    {
        return ApiResource::make(['data' => CategoryResource::make($category->loadCount($this->activeProductsCount()))]);
    }

    /**
     * Clients count only the products they can see.
     *
     * @return array<string, Closure>
     */
    private function activeProductsCount(): array
    {
        return ['products' => fn ($query) => $query->active()];
    }
}

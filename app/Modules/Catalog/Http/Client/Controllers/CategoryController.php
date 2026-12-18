<?php

namespace App\Modules\Catalog\Http\Client\Controllers;

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Http\Client\Resources\CategoryResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;

class CategoryController extends Controller
{
    public function index(): ApiResource
    {
        return ApiResource::make(['data' => CategoryResource::collection(
            Category::withCount(['products' => fn ($query) => $query->active()])->orderBy('name')->get(),
        )]);
    }

    public function show(Category $category): ApiResource
    {
        return ApiResource::make(['data' => CategoryResource::make($category->loadCount(['products' => fn ($query) => $query->active()]))]);
    }
}

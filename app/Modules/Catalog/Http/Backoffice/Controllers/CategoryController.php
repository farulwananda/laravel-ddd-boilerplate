<?php

namespace App\Modules\Catalog\Http\Backoffice\Controllers;

use App\Modules\Catalog\Application\Actions\SaveCategoryAction;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Http\Backoffice\Requests\CategoryRequest;
use App\Modules\Catalog\Http\Backoffice\Resources\CategoryResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(): ApiResource
    {
        return ApiResource::make(['data' => CategoryResource::collection(Category::withCount('products')->orderBy('name')->get())]);
    }

    public function show(Category $category): ApiResource
    {
        return ApiResource::make(['data' => CategoryResource::make($category->loadCount('products'))]);
    }

    public function store(CategoryRequest $request, SaveCategoryAction $saveCategory): ApiResource
    {
        return ApiResource::make(['data' => CategoryResource::make($saveCategory->execute($request->string('name')->toString()))])
            ->status(Response::HTTP_CREATED)
            ->message(__('api.catalog.category_created'));
    }

    public function update(CategoryRequest $request, Category $category, SaveCategoryAction $saveCategory): ApiResource
    {
        return ApiResource::make(['data' => CategoryResource::make($saveCategory->execute($request->string('name')->toString(), $category))])
            ->message(__('api.catalog.category_updated'));
    }

    public function destroy(Category $category): ApiResource
    {
        if ($category->products()->exists()) {
            throw ValidationException::withMessages(['category' => __('api.catalog.category_has_products')]);
        }

        $category->delete();

        return ApiResource::make(null)->message(__('api.catalog.category_deleted'));
    }
}

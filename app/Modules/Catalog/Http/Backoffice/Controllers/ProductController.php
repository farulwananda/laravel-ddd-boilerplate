<?php

namespace App\Modules\Catalog\Http\Backoffice\Controllers;

use App\Modules\Catalog\Application\Actions\SaveProductAction;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Http\Backoffice\Requests\ProductRequest;
use App\Modules\Catalog\Http\Backoffice\Resources\ProductResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    /**
     * All products, including inactive ones. Filters: `category_id`, `is_active`, `search`.
     */
    public function index(Request $request): ApiResource
    {
        $products = Product::query()
            ->with('category')
            ->when($request->string('category_id')->lower()->toString(), fn ($query, string $categoryId) => $query->whereRelation('category', 'public_id', $categoryId))
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->string('search')->trim()->toString(), fn ($query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->latest('id')
            ->paginate(min($request->integer('per_page', 15), 100));

        return $this->paginated($products, ProductResource::class);
    }

    public function show(Product $product): ApiResource
    {
        return ApiResource::make(['data' => ProductResource::make($product->load('category'))]);
    }

    public function store(ProductRequest $request, SaveProductAction $saveProduct): ApiResource
    {
        return ApiResource::make(['data' => ProductResource::make($saveProduct->execute($request->toData())->load('category'))])
            ->status(Response::HTTP_CREATED)
            ->message(__('api.catalog.product_created'));
    }

    public function update(ProductRequest $request, Product $product, SaveProductAction $saveProduct): ApiResource
    {
        return ApiResource::make(['data' => ProductResource::make($saveProduct->execute($request->toData(), $product)->load('category'))])
            ->message(__('api.catalog.product_updated'));
    }

    public function destroy(Product $product): ApiResource
    {
        $product->delete();

        return ApiResource::make(null)->message(__('api.catalog.product_deleted'));
    }
}

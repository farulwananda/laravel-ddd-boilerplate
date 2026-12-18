<?php

namespace App\Modules\Catalog\Http\Client\Controllers;

use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Http\Client\Resources\ProductResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Active products, filterable by `category_id` and searchable by `search`.
     */
    public function index(Request $request): ApiResource
    {
        $products = Product::query()
            ->active()
            ->with('category')
            ->when($request->string('category_id')->lower()->toString(), fn ($query, string $categoryId) => $query->whereRelation('category', 'public_id', $categoryId))
            ->when($request->string('search')->trim()->toString(), fn ($query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->latest('id')
            ->paginate(min($request->integer('per_page', 15), 100));

        return $this->paginated($products, ProductResource::class);
    }

    public function show(Product $product): ApiResource
    {
        abort_unless($product->is_active, 404);

        return ApiResource::make(['data' => ProductResource::make($product->load('category'))]);
    }
}

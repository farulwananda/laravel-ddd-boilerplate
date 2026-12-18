<?php

namespace App\Modules\Catalog\Http\Client\Resources;

use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => $this->price,
            'in_stock' => $this->stock > 0,
            'category' => CategoryResource::make($this->whenLoaded('category')),
        ];
    }
}

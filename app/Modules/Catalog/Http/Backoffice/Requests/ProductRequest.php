<?php

namespace App\Modules\Catalog\Http\Backoffice\Requests;

use App\Modules\Catalog\Application\Data\ProductData;
use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'ulid', 'exists:categories,public_id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toData(): ProductData
    {
        return new ProductData(
            categoryId: Category::where('public_id', strtolower($this->string('category_id')))->value('id'),
            name: $this->string('name')->toString(),
            description: $this->input('description'),
            price: $this->integer('price'),
            stock: $this->integer('stock'),
            isActive: $this->boolean('is_active', true),
        );
    }
}

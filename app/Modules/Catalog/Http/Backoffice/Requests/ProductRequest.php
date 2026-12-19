<?php

namespace App\Modules\Catalog\Http\Backoffice\Requests;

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

    /**
     * The product's attributes, with the category's public id turned into its key.
     *
     * @return array<string, mixed>
     */
    public function productAttributes(): array
    {
        return [
            ...$this->safe()->except('category_id'),
            'category_id' => Category::where('public_id', $this->validated('category_id'))->value('id'),
        ];
    }
}

<?php

namespace App\Modules\Catalog\Http\Backoffice\Requests;

use App\Modules\Catalog\Domain\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255', $this->uniqueSlug(...)],
        ];
    }

    /**
     * Names that differ only in punctuation or case ("Kopi & Susu", "kopi susu") make the same slug, which must be
     * unique.
     */
    private function uniqueSlug(string $attribute, mixed $value, Closure $fail): void
    {
        $category = $this->route('category');
        $taken = Category::where('slug', Category::slugFor((string) $value))
            ->when($category instanceof Category ? $category->getKey() : null, fn ($query, int $id) => $query->whereKeyNot($id))
            ->exists();

        if ($taken) {
            $fail('validation.unique')->translate();
        }
    }
}

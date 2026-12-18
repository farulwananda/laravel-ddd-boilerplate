<?php

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Support\Str;

final class SaveCategoryAction
{
    /**
     * Create a category, or rename the given one.
     */
    public function execute(string $name, ?Category $category = null): Category
    {
        $category ??= new Category;
        $category->fill(['name' => $name, 'slug' => Str::slug($name)])->save();

        return $category;
    }
}

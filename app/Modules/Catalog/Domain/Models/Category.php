<?php

namespace App\Modules\Catalog\Domain\Models;

use App\Shared\Domain\HasPublicId;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name'])]
#[UseFactory(CategoryFactory::class)]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasPublicId, LogsCatalogChanges;

    /**
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::set(fn (string $value): array => ['name' => $value, 'slug' => self::slugFor($value)]);
    }

    /**
     * A name with no letters or digits ("!!!") gets a random slug, so it neither ends up empty nor clashes.
     */
    public static function slugFor(string $name): string
    {
        return Str::slug($name) ?: Str::lower(Str::random(8));
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}

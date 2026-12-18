<?php

namespace Database\Seeders;

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Kopi' => [['Kopi Gayo 250g', 85000], ['Kopi Toraja 250g', 90000], ['Kopi Kintamani 250g', 80000]],
            'Teh' => [['Teh Hijau Premium', 45000], ['Teh Melati', 25000]],
            'Camilan' => [['Keripik Singkong Balado', 18000], ['Kacang Mete Panggang', 65000]],
        ];

        foreach ($catalog as $categoryName => $products) {
            $category = Category::create(['name' => $categoryName, 'slug' => Str::slug($categoryName)]);

            foreach ($products as [$name, $price]) {
                Product::factory()->for($category)->create([
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'price' => $price,
                ]);
            }
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Services\CustomIdGenerator;
use Illuminate\Database\Seeder;

class CustomIdBackfillSeeder extends Seeder
{
    public function run(): void
    {
        $generator = app(CustomIdGenerator::class);

        // Generate codes for existing categories.
        Category::withTrashed()
            ->whereNull('category_code')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->each(function (Category $category) use ($generator) {
                $category->category_code = $generator->generate(
                    'category',
                    'CAT'
                );

                $category->save();
            });

        // Generate codes for existing products.
        Product::withTrashed()
            ->whereNull('product_code')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->each(function (Product $product) use ($generator) {
                $product->product_code = $generator->generate(
                    'product',
                    'PRD'
                );

                $product->save();
            });
    }
}

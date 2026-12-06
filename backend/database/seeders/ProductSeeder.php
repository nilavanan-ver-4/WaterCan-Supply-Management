<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => '20L Cans', 'slug' => '20l-cans', 'description' => '20 litre water cans for home and office delivery.'],
            ['name' => 'Bottles', 'slug' => 'bottles', 'description' => '1L and 5L bottled water.'],
        ];

        $categoryIds = [];
        foreach ($categories as $cat) {
            $category = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'meta_title' => $cat['name'],
                    'meta_keyword' => $cat['name'],
                    'meta_description' => $cat['description'],
                    'status' => 0,
                ]
            );
            $categoryIds[$cat['slug']] = $category->id;
        }

        $products = [
            [
                'category' => '20l-cans',
                'name' => 'Surya 20L Can',
                'brand' => 'Surya',
                'small_description' => '20 litre purified drinking water can.',
                'original_price' => 50,
                'selling_price' => 40,
                'quantity' => 200,
                'unit' => '20L',
                'capacity_litres' => 20,
                'low_stock_threshold' => 20,
            ],
            [
                'category' => 'bottles',
                'name' => 'Surya 1L Bottle',
                'brand' => 'Surya',
                'small_description' => '1 litre bottled water.',
                'original_price' => 30,
                'selling_price' => 25,
                'quantity' => 300,
                'unit' => '1L',
                'capacity_litres' => 1,
                'low_stock_threshold' => 30,
            ],
            [
                'category' => 'bottles',
                'name' => 'Surya 5L Bottle',
                'brand' => 'Surya',
                'small_description' => '5 litre bottled water.',
                'original_price' => 80,
                'selling_price' => 65,
                'quantity' => 150,
                'unit' => '5L',
                'capacity_litres' => 5,
                'low_stock_threshold' => 15,
            ],
        ];

        foreach ($products as $p) {
            Product::updateOrCreate(
                ['slug' => Str::slug($p['name'])],
                [
                    'category_id' => $categoryIds[$p['category']],
                    'name' => $p['name'],
                    'brand' => $p['brand'],
                    'small_description' => $p['small_description'],
                    'original_price' => $p['original_price'],
                    'selling_price' => $p['selling_price'],
                    'quantity' => $p['quantity'],
                    'unit' => $p['unit'],
                    'capacity_litres' => $p['capacity_litres'],
                    'low_stock_threshold' => $p['low_stock_threshold'],
                    'status' => 0,
                    'trending' => 0,
                    'meta_title' => $p['name'],
                    'meta_keyword' => $p['name'],
                ]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            ['name' => 'Electronics', 'slug' => 'electronics', 'children' => [
                ['name' => 'Laptops', 'slug' => 'laptops'],
                ['name' => 'Smartphones', 'slug' => 'smartphones'],
            ]],
            ['name' => 'Fashion & Apparel', 'slug' => 'fashion', 'children' => [
                ['name' => 'T-Shirts', 'slug' => 't-shirts'],
                ['name' => 'Shoes', 'slug' => 'shoes'],
            ]],
            ['name' => 'Home & Living', 'slug' => 'home-living', 'children' => [
                ['name' => 'Mugs', 'slug' => 'mugs'],
            ]],
        ];

        foreach ($tree as $root) {
            $parent = Category::firstOrCreate(
                ['slug' => $root['slug'], 'parent_id' => null],
                ['name' => $root['name'], 'is_active' => true, 'sort_order' => 0]
            );

            foreach ($root['children'] as $child) {
                Category::firstOrCreate(
                    ['slug' => $child['slug'], 'parent_id' => $parent->id],
                    ['name' => $child['name'], 'is_active' => true, 'sort_order' => 0]
                );
            }
        }
    }
}

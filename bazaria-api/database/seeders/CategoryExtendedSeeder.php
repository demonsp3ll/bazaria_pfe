<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategoryExtendedSeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            ['name' => 'Electronics', 'slug' => 'electronics', 'children' => [
                ['name' => 'Laptops',      'slug' => 'laptops'],
                ['name' => 'Smartphones',  'slug' => 'smartphones'],
                ['name' => 'Tablets',      'slug' => 'tablets'],
                ['name' => 'Headphones',   'slug' => 'headphones'],
                ['name' => 'Cameras',      'slug' => 'cameras'],
            ]],
            ['name' => 'Fashion & Apparel', 'slug' => 'fashion', 'children' => [
                ['name' => 'T-Shirts', 'slug' => 't-shirts'],
                ['name' => 'Hoodies',  'slug' => 'hoodies'],
                ['name' => 'Dresses',  'slug' => 'dresses'],
                ['name' => 'Shoes',    'slug' => 'shoes'],
            ]],
            ['name' => 'Jewelry', 'slug' => 'jewelry', 'children' => [
                ['name' => 'Rings',      'slug' => 'rings'],
                ['name' => 'Necklaces',  'slug' => 'necklaces'],
                ['name' => 'Bracelets',  'slug' => 'bracelets'],
                ['name' => 'Earrings',   'slug' => 'earrings'],
            ]],
            ['name' => 'Home & Living', 'slug' => 'home-living', 'children' => [
                ['name' => 'Mugs',     'slug' => 'mugs'],
                ['name' => 'Candles',  'slug' => 'candles'],
                ['name' => 'Pillows',  'slug' => 'pillows'],
                ['name' => 'Wall Art', 'slug' => 'wall-art'],
            ]],
            ['name' => 'Beauty', 'slug' => 'beauty', 'children' => [
                ['name' => 'Skincare', 'slug' => 'skincare'],
                ['name' => 'Makeup',   'slug' => 'makeup'],
                ['name' => 'Perfume',  'slug' => 'perfume'],
            ]],
            ['name' => 'Toys & Games', 'slug' => 'toys-games', 'children' => [
                ['name' => 'Board Games', 'slug' => 'board-games'],
                ['name' => 'Puzzles',     'slug' => 'puzzles'],
            ]],
            ['name' => 'Books', 'slug' => 'books', 'children' => [
                ['name' => 'Fiction',     'slug' => 'books-fiction'],
                ['name' => 'Non-Fiction', 'slug' => 'books-nonfiction'],
            ]],
            ['name' => 'Sports & Outdoors', 'slug' => 'sports-outdoors', 'children' => [
                ['name' => 'Fitness Equipment', 'slug' => 'fitness-equipment'],
                ['name' => 'Camping Gear',      'slug' => 'camping-gear'],
            ]],
            ['name' => 'Furniture', 'slug' => 'furniture', 'children' => [
                ['name' => 'Chairs',   'slug' => 'chairs'],
                ['name' => 'Tables',   'slug' => 'tables'],
                ['name' => 'Lighting', 'slug' => 'lighting'],
            ]],
            ['name' => 'Kitchen & Dining', 'slug' => 'kitchen-dining', 'children' => [
                ['name' => 'Cookware', 'slug' => 'cookware'],
                ['name' => 'Knives',   'slug' => 'knives'],
                ['name' => 'Drinkware','slug' => 'drinkware'],
            ]],
            ['name' => 'Pet Supplies', 'slug' => 'pet-supplies', 'children' => [
                ['name' => 'Dog Collars', 'slug' => 'dog-collars'],
                ['name' => 'Cat Trees',   'slug' => 'cat-trees'],
            ]],
            ['name' => 'Automotive', 'slug' => 'automotive', 'children' => [
                ['name' => 'Car Accessories', 'slug' => 'car-accessories'],
            ]],
        ];

        $this->seedTree($tree);
    }

    private function seedTree(array $nodes, ?int $parentId = null, int $sortBase = 0): void
    {
        $i = 0;
        foreach ($nodes as $n) {
            $cat = Category::firstOrCreate(
                ['slug' => $n['slug'], 'parent_id' => $parentId],
                ['name' => $n['name'], 'is_active' => true, 'sort_order' => $sortBase + $i]
            );


            $cat->update([
                'name'       => $n['name'],
                'is_active'  => $n['is_active'] ?? true,
                'sort_order' => $sortBase + $i,
            ]);

            if (!empty($n['children'])) {
                $this->seedTree($n['children'], $cat->id, 0);
            }
            $i++;
        }
    }
}

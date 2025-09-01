<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tag;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            'handmade',
            'eco-friendly',
            'organic',
            'vintage',
            'minimalist',
            'bohemian',
            'recycled',
            'local',
            'fair-trade',
            'customizable'
        ];

        foreach ($tags as $name) {
            Tag::firstOrCreate(['name' => $name, 'slug' => \Str::slug($name)]);
        }
    }
}

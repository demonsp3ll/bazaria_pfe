<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
{
    return [
        'name' => $this->faker->words(2, true),
        'slug' => $this->faker->unique()->slug(),
        'description' => $this->faker->sentence(),
        'image' => null,
        'parent_id' => null,
        'sort_order' => $this->faker->numberBetween(1, 10),
        'is_active' => true,
    ];
}

}

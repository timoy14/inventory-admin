<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        /** @var string $name words() returns a string when $asText is true */
        $name = fake()->unique()->words(3, true);

        return [
            'seller_id' => User::factory()->seller(),
            'category_id' => null,
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'description' => fake()->paragraph(),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-????-####')),
            'price' => fake()->randomFloat(2, 1, 500),
            'stock' => fake()->numberBetween(10, 100),
            'images' => [],
            'status' => ProductStatus::Active,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => ProductStatus::Inactive]);
    }

    public function withCategory(): static
    {
        return $this->state(['category_id' => Category::factory()]);
    }

    public function outOfStock(): static
    {
        return $this->state(['stock' => 0]);
    }
}

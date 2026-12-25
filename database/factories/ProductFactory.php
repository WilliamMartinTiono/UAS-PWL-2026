<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->unique()->numerify('BRG-######');

        return [
            'code' => $code, 'barcode' => $code, 'name' => fake()->unique()->words(3, true), 'unit' => 'pcs',
            'sell_price' => 10000, 'buy_price' => 7000, 'stock' => 10, 'min_stock' => 0,
        ];
    }
}

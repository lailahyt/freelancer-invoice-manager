<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\InvoiceCalculator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'description' => fake()->randomElement([
                'Website design',
                'Front-end development',
                'Logo and brand identity',
                'SEO audit',
                'Content writing',
                'Monthly maintenance',
            ]),
            'quantity' => fake()->randomElement(['1', '1.5', '2', '4', '8', '12.5']),
            // Cents: $25.00 up to $250.00
            'unit_price' => fake()->randomElement([2500, 4500, 6500, 8000, 12000, 25000]),
            'line_total' => fn(array $attributes) => (new InvoiceCalculator())
                ->lineTotal($attributes['quantity'], $attributes['unit_price']),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Services\InvoiceCalculator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Default state: an unpaid invoice that is not due yet, with all amounts at 0.
 * Use withItems() to add line items and have the amounts calculated.
 *
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            // The client always belongs to the same user as the invoice.
            'client_id' => fn(array $attributes) => Client::factory()
                ->create(['user_id' => $attributes['user_id']])
                ->id,
            'number' => 'INV-' . str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'issue_date' => today()->subDays(fake()->numberBetween(0, 10)),
            'due_date' => fn(array $attributes) => Carbon::parse($attributes['issue_date'])->addDays(14),
            'status' => Invoice::STATUS_UNPAID,
            'paid_at' => null,
            'discount_percent' => fake()->randomElement(['0', '0', '5', '10']),
            'tax_percent' => fake()->randomElement(['0', '0', '8.25']),
            'subtotal' => 0,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total' => 0,
            'notes' => null,
            'bill_to_name' => fake()->company(),
            'bill_to_email' => fake()->userName() . '@example.com',
            'bill_to_address' => fake()->streetAddress() . "\n" . fake()->city(),
            'from_name' => fake()->company(),
            'from_address' => fake()->streetAddress() . "\n" . fake()->city(),
            'payment_notes' => 'Demo payment notes. Please use the invoice number as the reference.',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn() => [
            'status' => Invoice::STATUS_PAID,
            'paid_at' => now(),
        ]);
    }

    /**
     * Unpaid and already past its due date.
     */
    public function overdue(): static
    {
        return $this->state(fn() => [
            'issue_date' => today()->subDays(21),
            'due_date' => today()->subDays(7),
            'status' => Invoice::STATUS_UNPAID,
            'paid_at' => null,
        ]);
    }

    /**
     * Add line items after the invoice is created, then calculate and save the amounts.
     */
    public function withItems(int $count = 2): static
    {
        return $this->afterCreating(function (Invoice $invoice) use ($count): void {
            $items = InvoiceItem::factory()
                ->count($count)
                ->create(['invoice_id' => $invoice->id]);

            $result = (new InvoiceCalculator())->calculate(
                $items->map(fn(InvoiceItem $item) => [
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                ])->all(),
                $invoice->discount_percent,
                $invoice->tax_percent,
            );

            $invoice->forceFill([
                'subtotal' => $result['subtotal'],
                'discount_amount' => $result['discount_amount'],
                'tax_amount' => $result['tax_amount'],
                'total' => $result['total'],
            ])->save();
        });
    }
}

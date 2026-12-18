<?php

namespace Tests\Feature\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;

/**
 * Helpers shared by the invoice feature tests.
 * All values are strings and fixed dates, like a browser would send them.
 *
 * @mixin \Tests\TestCase
 */
trait BuildsInvoiceData
{
    /**
     * A valid form payload: one item of $100.00, 10% discount, 8.25% tax.
     * Stage 2 test case: subtotal 10000, discount 1000, tax 743, total 9743 (cents).
     *
     * @param  array<string, mixed>  $overrides  replaces whole keys (items too)
     * @return array<string, mixed>
     */
    protected function invoiceData(Client $client, array $overrides = []): array
    {
        return array_merge([
            'client_id' => $client->id,
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-15',
            'items' => [
                ['description' => 'Website design', 'quantity' => '1', 'unit_price' => '100.00'],
            ],
            'discount_percent' => '10',
            'tax_percent' => '8.25',
            'notes' => 'Thank you!',
        ], $overrides);
    }

    /**
     * Creates an invoice through the real form route, as the user would.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function createInvoiceAs(User $user, Client $client, array $overrides = []): Invoice
    {
        /** @var \Tests\TestCase $this */
        $this->actingAs($user)
            ->post(route('invoices.store'), $this->invoiceData($client, $overrides))
            ->assertSessionHasNoErrors();

        return Invoice::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
    }
}

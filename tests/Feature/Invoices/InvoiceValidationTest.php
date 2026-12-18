<?php

namespace Tests\Feature\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvoiceValidationTest extends TestCase
{
    use BuildsInvoiceData;
    use RefreshDatabase;

    private User $user;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->client = Client::factory()->for($this->user)->create();
    }

    /**
     * Every case replaces keys of a valid payload and names the field that must get the error.
     *
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidInput(): array
    {
        $item = ['description' => 'Task', 'quantity' => '1', 'unit_price' => '10.00'];

        $withItem = static fn(array $changes): array => [
            'items' => [array_merge($item, $changes)],
        ];

        return [
            // Items
            'items missing' => [['items' => null], 'items'],
            'items empty' => [['items' => []], 'items'],
            'items is text' => [['items' => 'abc'], 'items'],
            '51 items' => [['items' => array_fill(0, 51, $item)], 'items'],
            'description empty' => [$withItem(['description' => '']), 'items.0.description'],
            'description missing' => [['items' => [['quantity' => '1', 'unit_price' => '10']]], 'items.0.description'],
            'description 256 characters' => [$withItem(['description' => str_repeat('a', 256)]), 'items.0.description'],
            'description is a list' => [$withItem(['description' => ['x']]), 'items.0.description'],

            // Quantity
            'quantity 0' => [$withItem(['quantity' => '0']), 'items.0.quantity'],
            'quantity 0.00' => [$withItem(['quantity' => '0.00']), 'items.0.quantity'],
            'quantity negative' => [$withItem(['quantity' => '-1']), 'items.0.quantity'],
            'quantity text' => [$withItem(['quantity' => 'abc']), 'items.0.quantity'],
            'quantity empty' => [$withItem(['quantity' => '']), 'items.0.quantity'],
            'quantity too large' => [$withItem(['quantity' => '100000.01']), 'items.0.quantity'],
            'quantity 3 decimals' => [$withItem(['quantity' => '1.234']), 'items.0.quantity'],
            'quantity exponent' => [$withItem(['quantity' => '1e3']), 'items.0.quantity'],
            'quantity is a list' => [$withItem(['quantity' => ['1']]), 'items.0.quantity'],

            // Unit price
            'price negative' => [$withItem(['unit_price' => '-5']), 'items.0.unit_price'],
            'price text' => [$withItem(['unit_price' => 'abc']), 'items.0.unit_price'],
            'price empty' => [$withItem(['unit_price' => '']), 'items.0.unit_price'],
            'price too large' => [$withItem(['unit_price' => '1000000.01']), 'items.0.unit_price'],
            'price 3 decimals' => [$withItem(['unit_price' => '1.234']), 'items.0.unit_price'],

            // Discount and tax
            'discount 101' => [['discount_percent' => '101'], 'discount_percent'],
            'discount 100.01' => [['discount_percent' => '100.01'], 'discount_percent'],
            'discount negative' => [['discount_percent' => '-1'], 'discount_percent'],
            'discount text' => [['discount_percent' => 'abc'], 'discount_percent'],
            'discount 3 decimals' => [['discount_percent' => '1.234'], 'discount_percent'],
            'tax 101' => [['tax_percent' => '101'], 'tax_percent'],
            'tax 100.01' => [['tax_percent' => '100.01'], 'tax_percent'],
            'tax negative' => [['tax_percent' => '-1'], 'tax_percent'],
            'tax text' => [['tax_percent' => 'abc'], 'tax_percent'],

            // Notes
            'notes 1001 characters' => [['notes' => str_repeat('n', 1001)], 'notes'],

            // Client
            'client missing' => [['client_id' => null], 'client_id'],
            'client not a number' => [['client_id' => 'abc'], 'client_id'],
            'client does not exist' => [['client_id' => 999999], 'client_id'],

            // Dates
            'issue date empty' => [['issue_date' => ''], 'issue_date'],
            'issue date text' => [['issue_date' => 'not-a-date'], 'issue_date'],
            'issue date impossible' => [['issue_date' => '2026-13-45'], 'issue_date'],
            'issue date other format' => [['issue_date' => '01/12/2026'], 'issue_date'],
            'due date empty' => [['due_date' => ''], 'due_date'],
            'due date text' => [['due_date' => 'tomorrow'], 'due_date'],
            'due date before issue date' => [['issue_date' => '2026-12-10', 'due_date' => '2026-12-09'], 'due_date'],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected_and_nothing_is_saved(array $changes, string $errorKey): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoiceData($this->client, $changes))
            ->assertSessionHasErrors($errorKey);

        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, InvoiceItem::query()->count());
        $this->assertSame(1, $this->user->fresh()->next_invoice_number);
    }

    public function test_an_invoice_without_items_is_rejected_with_a_clear_message(): void
    {
        $this->actingAs($this->user)
            ->from(route('invoices.create'))
            ->post(route('invoices.store'), $this->invoiceData($this->client, ['items' => []]))
            ->assertRedirect(route('invoices.create'))
            ->assertSessionHasErrors(['items' => 'Add at least one item.']);
    }

    public function test_quantity_zero_negative_price_and_discount_101_have_clear_messages(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoiceData($this->client, [
                'items' => [['description' => 'Task', 'quantity' => '0', 'unit_price' => '-5']],
                'discount_percent' => '101',
            ]))
            ->assertSessionHasErrors([
                'items.0.quantity' => 'The quantity must be greater than 0.',
                'items.0.unit_price' => 'The unit price cannot be negative.',
                'discount_percent' => 'The discount may not be greater than 100.',
            ]);
    }

    public function test_a_due_date_before_the_issue_date_has_a_clear_message(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoiceData($this->client, [
                'issue_date' => '2026-12-10',
                'due_date' => '2026-12-09',
            ]))
            ->assertSessionHasErrors(['due_date' => 'The due date cannot be before the issue date.']);
    }

    public function test_the_client_of_another_user_is_rejected(): void
    {
        $other = User::factory()->create();
        $otherClient = Client::factory()->for($other)->create();

        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoiceData($otherClient))
            ->assertSessionHasErrors(['client_id' => 'Please choose one of your clients.']);

        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(1, $this->user->fresh()->next_invoice_number);
        $this->assertSame(1, $other->fresh()->next_invoice_number);
    }
}

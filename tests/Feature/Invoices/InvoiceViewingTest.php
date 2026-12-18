<?php

namespace Tests\Feature\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InvoiceViewingTest extends TestCase
{
    use BuildsInvoiceData;
    use RefreshDatabase;

    private User $user;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Alex Morgan', 'business_name' => 'Morgan Digital Studio']);
        $this->client = Client::factory()->for($this->user)->create(['name' => 'Jamie Lee', 'company' => 'Acme Co']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeInvoice(array $attributes = []): Invoice
    {
        return Invoice::factory()->create(array_merge([
            'user_id' => $this->user->id,
            'client_id' => $this->client->id,
            'bill_to_name' => 'Acme Co',
        ], $attributes));
    }

    // ---- Index ----

    public function test_the_empty_list_shows_the_empty_state_with_a_create_button(): void
    {
        $this->actingAs($this->user)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertSeeText('No invoices yet')
            ->assertSee(route('invoices.create'), false)
            ->assertSeeText('Create invoice');
    }

    public function test_the_list_shows_number_client_dates_total_and_status(): void
    {
        $this->makeInvoice([
            'number' => 'INV-0001',
            'issue_date' => '2026-11-01',
            'due_date' => '2026-11-15',
            'total' => 125000,
        ]);

        $this->actingAs($this->user)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertSeeText('INV-0001')
            ->assertSeeText('Acme Co')
            ->assertSeeText('Nov 1, 2026')
            ->assertSeeText('Nov 15, 2026')
            ->assertSeeText('$1,250.00')
            ->assertSee(route('invoices.show', Invoice::query()->firstOrFail()), false)
            ->assertSee('<th scope="col" class="d-none d-lg-table-cell">Issue date</th>', false);
    }

    public function test_the_list_shows_unpaid_overdue_and_paid_badges(): void
    {
        $this->makeInvoice(['number' => 'INV-0001']);
        $this->makeInvoice(['number' => 'INV-0002', 'issue_date' => today()->subDays(21), 'due_date' => today()->subDays(7)]);
        $this->makeInvoice(['number' => 'INV-0003', 'status' => Invoice::STATUS_PAID, 'paid_at' => now()]);

        $html = $this->actingAs($this->user)->get(route('invoices.index'))->assertOk()->getContent();

        $this->assertStringContainsString('status-badge-unpaid', $html);
        $this->assertStringContainsString('status-badge-overdue', $html);
        $this->assertStringContainsString('status-badge-paid', $html);
    }

    public function test_the_newest_invoice_comes_first(): void
    {
        $this->makeInvoice(['number' => 'INV-0001', 'issue_date' => '2026-10-01', 'due_date' => '2026-10-15']);
        $this->makeInvoice(['number' => 'INV-0003', 'issue_date' => '2026-12-01', 'due_date' => '2026-12-15']);
        $this->makeInvoice(['number' => 'INV-0002', 'issue_date' => '2026-11-01', 'due_date' => '2026-11-15']);

        $this->actingAs($this->user)
            ->get(route('invoices.index'))
            ->assertSeeInOrder(['INV-0003', 'INV-0002', 'INV-0001']);
    }

    public function test_the_list_has_ten_invoices_per_page(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeInvoice([
                'number' => sprintf('INV-%04d', $i),
                'issue_date' => Carbon::parse('2026-01-01')->addDays($i),
                'due_date' => Carbon::parse('2026-02-01')->addDays($i),
            ]);
        }

        $this->actingAs($this->user)
            ->get(route('invoices.index'))
            ->assertSeeText('INV-0012')
            ->assertSeeText('INV-0003')
            ->assertDontSeeText('INV-0002')
            ->assertDontSeeText('INV-0001');

        $this->actingAs($this->user)
            ->get(route('invoices.index', ['page' => 2]))
            ->assertSeeText('INV-0002')
            ->assertSeeText('INV-0001')
            ->assertDontSeeText('INV-0012');
    }

    public function test_a_page_past_the_end_goes_back_to_the_last_page(): void
    {
        $this->makeInvoice(['number' => 'INV-0001']);

        $this->actingAs($this->user)
            ->get(route('invoices.index', ['page' => 5]))
            ->assertRedirect(route('invoices.index', ['page' => 1]));
    }

    public function test_the_list_only_contains_the_invoices_of_the_logged_in_user(): void
    {
        $other = User::factory()->create();
        $otherClient = Client::factory()->for($other)->create();
        Invoice::factory()->create([
            'user_id' => $other->id,
            'client_id' => $otherClient->id,
            'number' => 'INV-7777',
            'bill_to_name' => 'Secret Company',
        ]);
        $this->makeInvoice(['number' => 'INV-0001']);

        $this->actingAs($this->user)
            ->get(route('invoices.index'))
            ->assertSeeText('INV-0001')
            ->assertDontSeeText('INV-7777')
            ->assertDontSeeText('Secret Company');
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $invoice = $this->makeInvoice();

        $this->get(route('invoices.index'))->assertRedirect(route('login'));
        $this->get(route('invoices.show', $invoice))->assertRedirect(route('login'));
        $this->delete(route('invoices.destroy', $invoice))->assertRedirect(route('login'));

        $this->assertNotNull($invoice->fresh());
    }

    // ---- Show ----

    public function test_the_details_page_shows_the_saved_data_items_and_summary(): void
    {
        // Due date is Dec 15, so "today" is fixed before it. Otherwise the badge would say Overdue.
        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));

        $this->user->forceFill([
            'business_address' => "12 Example Street\nAustin, TX",
            'payment_notes' => 'Pay by bank transfer.',
        ])->save();
        $this->client->update(['email' => 'jamie@example.com', 'address' => "99 Sample Road\nDallas, TX"]);

        $invoice = $this->createInvoiceAs($this->user, $this->client, [
            'items' => [
                ['description' => 'Consulting', 'quantity' => '2.5', 'unit_price' => '19.99'],
                ['description' => 'Review', 'quantity' => '0.33', 'unit_price' => '10'],
            ],
            'discount_percent' => '10',
            'tax_percent' => '8.25',
            'notes' => 'Thank you for your business.',
        ]);

        // Subtotal 5328, discount 533 (532.8 rounded), after discount 4795, tax 396 (395.59 rounded), total 5191.
        $this->actingAs($this->user)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSeeText('INV-0001')
            ->assertSeeText('Dec 1, 2026')
            ->assertSeeText('Dec 15, 2026')
            ->assertSeeText('Morgan Digital Studio')
            ->assertSeeText('12 Example Street')
            ->assertSeeText('Acme Co')
            ->assertSeeText('jamie@example.com')
            ->assertSeeText('99 Sample Road')
            ->assertSeeText('Consulting')
            ->assertSeeText('2.5')
            ->assertSeeText('$19.99')
            ->assertSeeText('$49.98')
            ->assertSeeText('$3.30')
            ->assertSeeText('$53.28')
            ->assertSeeText('$5.33')
            ->assertSeeText('$3.96')
            ->assertSeeText('$51.91')
            ->assertSeeText('Thank you for your business.')
            ->assertSeeText('Pay by bank transfer.')
            ->assertSeeText('Unpaid');

        $this->assertSame(5191, $invoice->fresh()->total);
    }

    public function test_an_unpaid_invoice_shows_edit_and_a_delete_confirmation(): void
    {
        $invoice = $this->makeInvoice(['number' => 'INV-0001']);

        $this->actingAs($this->user)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee(route('invoices.edit', $invoice), false)
            ->assertSee('id="delete-invoice"', false)
            ->assertSee(route('invoices.destroy', $invoice), false)
            ->assertSeeText('Delete invoice?')
            ->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_a_paid_invoice_has_no_edit_or_delete_button(): void
    {
        $invoice = $this->makeInvoice(['status' => Invoice::STATUS_PAID, 'paid_at' => now()]);

        $this->actingAs($this->user)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSeeText('Paid')
            ->assertDontSee(route('invoices.edit', $invoice), false)
            ->assertDontSee('id="delete-invoice"', false);
    }

    public function test_another_user_cannot_see_the_invoice(): void
    {
        $other = User::factory()->create();
        $invoice = $this->makeInvoice(['number' => 'INV-0001', 'bill_to_name' => 'Secret Company']);

        $this->actingAs($other)
            ->get(route('invoices.show', $invoice))
            ->assertForbidden()
            ->assertDontSee('Secret Company');
    }

    // ---- Delete ----

    public function test_an_unpaid_invoice_can_be_deleted_with_its_items(): void
    {
        $invoice = $this->makeInvoice(['number' => 'INV-0001']);
        InvoiceItem::factory()->count(2)->create(['invoice_id' => $invoice->id]);

        $this->actingAs($this->user)
            ->delete(route('invoices.destroy', $invoice))
            ->assertRedirect(route('invoices.index'))
            ->assertSessionHas('success', 'Invoice INV-0001 deleted.');

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
        $this->assertDatabaseMissing('invoice_items', ['invoice_id' => $invoice->id]);
    }

    public function test_a_paid_invoice_cannot_be_deleted(): void
    {
        $invoice = $this->makeInvoice(['status' => Invoice::STATUS_PAID, 'paid_at' => now()]);

        $this->actingAs($this->user)->delete(route('invoices.destroy', $invoice))->assertForbidden();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
    }

    public function test_another_user_cannot_delete_the_invoice(): void
    {
        $other = User::factory()->create();
        $invoice = $this->makeInvoice();

        $this->actingAs($other)->delete(route('invoices.destroy', $invoice))->assertForbidden();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
    }

    public function test_deleting_does_not_give_the_number_back(): void
    {
        $first = $this->createInvoiceAs($this->user, $this->client);

        $this->actingAs($this->user)->delete(route('invoices.destroy', $first));

        $this->assertSame(2, $this->user->fresh()->next_invoice_number);
    }
}

<?php

namespace Tests\Feature\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceUpdateTest extends TestCase
{
    use BuildsInvoiceData;
    use RefreshDatabase;

    private User $user;

    private Client $client;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Alex Morgan',
            'business_name' => 'Morgan Digital Studio',
            'business_address' => '12 Example Street',
            'payment_notes' => 'Old payment notes',
        ]);

        $this->client = Client::factory()->for($this->user)->create([
            'name' => 'Jamie Lee',
            'company' => 'Acme Co',
            'email' => 'jamie@example.com',
        ]);

        $this->invoice = $this->createInvoiceAs($this->user, $this->client);
    }

    public function test_the_edit_page_is_filled_with_the_saved_values(): void
    {
        $invoice = $this->createInvoiceAs($this->user, $this->client, [
            'items' => [['description' => 'Consulting', 'quantity' => '2.5', 'unit_price' => '19.99']],
            'discount_percent' => '7.5',
            'tax_percent' => '',
            'notes' => 'Saved note',
        ]);

        $html = $this->actingAs($this->user)->get(route('invoices.edit', $invoice))->assertOk()->getContent();

        $this->assertStringContainsString('value="Consulting"', $html);
        $this->assertStringContainsString('value="2.5"', $html);
        $this->assertStringContainsString('value="19.99"', $html);
        $this->assertStringContainsString('value="7.5"', $html);
        $this->assertStringContainsString('Saved note', $html);
        $this->assertStringContainsString('value="2026-12-01"', $html);
        $this->assertStringContainsString('value="2026-12-15"', $html);
        $this->assertMatchesRegularExpression('#<option value="' . $this->client->id . '"\s+selected#', $html);
        $this->assertStringContainsString(route('invoices.update', $invoice), $html);
        $this->assertStringContainsString('name="_method" value="PUT"', $html);
    }

    public function test_update_recalculates_everything_and_replaces_the_items(): void
    {
        $this->actingAs($this->user)
            ->put(route('invoices.update', $this->invoice), $this->invoiceData($this->client, [
                'items' => [
                    ['description' => 'Consulting', 'quantity' => '2.5', 'unit_price' => '19.99'],
                    ['description' => 'Review', 'quantity' => '0.33', 'unit_price' => '10'],
                ],
                'discount_percent' => '',
                'tax_percent' => '',
            ]))
            ->assertRedirect(route('invoices.show', $this->invoice))
            ->assertSessionHas('success', 'Invoice INV-0001 updated.');

        $invoice = $this->invoice->fresh();

        $this->assertSame(5328, $invoice->subtotal);
        $this->assertSame(0, $invoice->discount_amount);
        $this->assertSame(0, $invoice->tax_amount);
        $this->assertSame(5328, $invoice->total);
        $this->assertSame(['Consulting', 'Review'], $invoice->items()->orderBy('id')->pluck('description')->all());
        $this->assertSame(2, InvoiceItem::query()->count());
    }

    public function test_the_number_and_the_counter_do_not_change_on_update(): void
    {
        $this->actingAs($this->user)
            ->put(route('invoices.update', $this->invoice), $this->invoiceData($this->client, ['number' => 'INV-0099']));

        $this->assertSame('INV-0001', $this->invoice->fresh()->number);
        $this->assertSame(2, $this->user->fresh()->next_invoice_number);
    }

    public function test_totals_and_protected_fields_sent_on_update_are_ignored(): void
    {
        $other = User::factory()->create();

        $this->actingAs($this->user)
            ->put(route('invoices.update', $this->invoice), $this->invoiceData($this->client, [
                'total' => 1,
                'subtotal' => 1,
                'status' => 'paid',
                'paid_at' => '2026-12-01 10:00:00',
                'user_id' => $other->id,
            ]))
            ->assertSessionHasNoErrors();

        $invoice = $this->invoice->fresh();

        $this->assertSame(9743, $invoice->total);
        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->status);
        $this->assertNull($invoice->paid_at);
        $this->assertSame($this->user->id, $invoice->user_id);
    }

    public function test_update_can_move_the_invoice_to_another_client_of_the_same_user(): void
    {
        $second = Client::factory()->for($this->user)->create(['name' => 'Pat Kim', 'company' => null]);

        $this->actingAs($this->user)
            ->put(route('invoices.update', $this->invoice), $this->invoiceData($second))
            ->assertSessionHasNoErrors();

        $invoice = $this->invoice->fresh();

        $this->assertSame($second->id, $invoice->client_id);
        $this->assertSame('Pat Kim', $invoice->bill_to_name);
    }

    public function test_the_snapshot_is_refreshed_when_an_unpaid_invoice_is_saved(): void
    {
        $this->client->update(['name' => 'Jamie Changed', 'company' => 'New Company Ltd', 'email' => 'new@example.com']);
        $this->user->forceFill([
            'business_name' => 'New Studio Name',
            'business_address' => 'New Address 1',
            'payment_notes' => 'New payment notes',
        ])->save();

        $this->actingAs($this->user)
            ->put(route('invoices.update', $this->invoice), $this->invoiceData($this->client))
            ->assertSessionHasNoErrors();

        $invoice = $this->invoice->fresh();

        $this->assertSame('New Company Ltd', $invoice->bill_to_name);
        $this->assertSame('new@example.com', $invoice->bill_to_email);
        $this->assertSame('New Studio Name', $invoice->from_name);
        $this->assertSame('New Address 1', $invoice->from_address);
        $this->assertSame('New payment notes', $invoice->payment_notes);
    }

    public function test_changing_the_client_or_profile_alone_does_not_change_a_saved_invoice(): void
    {
        $this->client->update(['name' => 'Jamie Changed', 'company' => 'New Company Ltd']);
        $this->user->forceFill(['business_name' => 'New Studio Name'])->save();

        $invoice = $this->invoice->fresh();

        $this->assertSame('Acme Co', $invoice->bill_to_name);
        $this->assertSame('Morgan Digital Studio', $invoice->from_name);

        $this->actingAs($this->user)
            ->get(route('invoices.show', $invoice))
            ->assertSeeText('Acme Co')
            ->assertDontSeeText('New Company Ltd')
            // The sidebar shows the live business name, so only the "From" block is checked.
            ->assertSee('<p class="invoice-party-name">Morgan Digital Studio</p>', false)
            ->assertDontSee('<p class="invoice-party-name">New Studio Name</p>', false);
    }

    public function test_invalid_update_input_changes_nothing(): void
    {
        $this->actingAs($this->user)
            ->put(route('invoices.update', $this->invoice), $this->invoiceData($this->client, [
                'items' => [['description' => 'Bad', 'quantity' => '0', 'unit_price' => '5']],
            ]))
            ->assertSessionHasErrors('items.0.quantity');

        $this->assertSame(9743, $this->invoice->fresh()->total);
        $this->assertSame(['Website design'], $this->invoice->items()->pluck('description')->all());
    }

    public function test_the_client_of_another_user_is_rejected_on_update(): void
    {
        $other = User::factory()->create();
        $otherClient = Client::factory()->for($other)->create();

        $this->actingAs($this->user)
            ->put(route('invoices.update', $this->invoice), $this->invoiceData($otherClient))
            ->assertSessionHasErrors('client_id');

        $this->assertSame($this->client->id, $this->invoice->fresh()->client_id);
    }

    public function test_another_user_cannot_open_or_change_the_invoice(): void
    {
        $other = User::factory()->create();
        $otherClient = Client::factory()->for($other)->create();

        $this->actingAs($other)->get(route('invoices.edit', $this->invoice))->assertForbidden();

        $this->actingAs($other)
            ->put(route('invoices.update', $this->invoice), $this->invoiceData($otherClient, [
                'items' => [['description' => 'Hacked', 'quantity' => '1', 'unit_price' => '1']],
            ]))
            ->assertForbidden();

        $this->assertSame(9743, $this->invoice->fresh()->total);
        $this->assertSame(['Website design'], $this->invoice->items()->pluck('description')->all());
        $this->assertSame($this->user->id, $this->invoice->fresh()->user_id);
    }

    public function test_a_paid_invoice_cannot_be_opened_for_editing_or_changed(): void
    {
        $paid = Invoice::factory()->paid()->create([
            'user_id' => $this->user->id,
            'client_id' => $this->client->id,
            'number' => 'INV-0050',
            'total' => 5000,
        ]);

        $this->actingAs($this->user)->get(route('invoices.edit', $paid))->assertForbidden();

        $this->actingAs($this->user)
            ->put(route('invoices.update', $paid), $this->invoiceData($this->client))
            ->assertForbidden();

        $this->assertSame(5000, $paid->fresh()->total);
        $this->assertSame(Invoice::STATUS_PAID, $paid->fresh()->status);
    }

    public function test_the_service_refuses_to_change_an_invoice_that_was_paid_in_the_meantime(): void
    {
        // The request started when the invoice was unpaid, then it was paid before the lock.
        $stale = Invoice::query()->findOrFail($this->invoice->id);
        Invoice::query()->whereKey($this->invoice->id)->update(['status' => Invoice::STATUS_PAID]);

        $this->expectException(AuthorizationException::class);

        try {
            app(InvoiceService::class)->update($stale, $this->invoiceData($this->client));
        } finally {
            $this->assertSame(9743, $this->invoice->fresh()->total);
        }
    }

    public function test_guests_cannot_edit_or_update(): void
    {
        // setUp() logged the user in while creating the invoice. Make this request a real guest.
        $this->app['auth']->forgetGuards();

        $this->get(route('invoices.edit', $this->invoice))->assertRedirect(route('login'));
        $this->put(route('invoices.update', $this->invoice), $this->invoiceData($this->client))
            ->assertRedirect(route('login'));
    }
}

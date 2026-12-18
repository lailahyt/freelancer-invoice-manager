<?php

namespace Tests\Feature\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class InvoiceCreationTest extends TestCase
{
    use BuildsInvoiceData;
    use RefreshDatabase;

    private User $user;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Alex Morgan',
            'business_name' => 'Morgan Digital Studio',
            'business_address' => "12 Example Street\nAustin, TX",
            'payment_notes' => 'Pay by bank transfer. Use the invoice number.',
        ]);

        $this->client = Client::factory()->for($this->user)->create([
            'name' => 'Jamie Lee',
            'company' => 'Acme Co',
            'email' => 'jamie@example.com',
            'address' => "99 Sample Road\nDallas, TX",
        ]);
    }

    // ---- Totals ----

    public function test_stage_two_case_with_discount_and_tax_is_saved_in_cents(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoiceData($this->client))
            ->assertSessionHasNoErrors();

        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame(10000, $invoice->subtotal);
        $this->assertSame(1000, $invoice->discount_amount);
        $this->assertSame(743, $invoice->tax_amount);
        $this->assertSame(9743, $invoice->total);
        $this->assertSame('10.00', $invoice->discount_percent);
        $this->assertSame('8.25', $invoice->tax_percent);
    }

    public function test_rounding_case_is_half_up_on_the_discount_and_on_the_tax(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoiceData($this->client, [
                'items' => [['description' => 'Small job', 'quantity' => '1', 'unit_price' => '10.05']],
            ]))
            ->assertSessionHasNoErrors();

        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame(1005, $invoice->subtotal);
        $this->assertSame(101, $invoice->discount_amount);
        $this->assertSame(75, $invoice->tax_amount);
        $this->assertSame(979, $invoice->total);
    }

    public function test_decimal_quantities_are_rounded_per_line(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoiceData($this->client, [
                'items' => [
                    ['description' => 'Consulting', 'quantity' => '2.5', 'unit_price' => '19.99'],
                    ['description' => 'Review', 'quantity' => '0.33', 'unit_price' => '10'],
                ],
                'discount_percent' => '',
                'tax_percent' => '',
            ]))
            ->assertSessionHasNoErrors();

        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame([4998, 330], $invoice->items()->orderBy('id')->pluck('line_total')->all());
        $this->assertSame([1999, 1000], $invoice->items()->orderBy('id')->pluck('unit_price')->all());
        $this->assertSame(5328, $invoice->subtotal);
        $this->assertSame(0, $invoice->discount_amount);
        $this->assertSame(0, $invoice->tax_amount);
        $this->assertSame(5328, $invoice->total);
    }

    public function test_an_empty_or_missing_discount_and_tax_count_as_zero(): void
    {
        $data = $this->invoiceData($this->client);
        unset($data['discount_percent'], $data['tax_percent']);

        $this->actingAs($this->user)->post(route('invoices.store'), $data)->assertSessionHasNoErrors();

        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame('0.00', $invoice->discount_percent);
        $this->assertSame('0.00', $invoice->tax_percent);
        $this->assertSame(10000, $invoice->total);
    }

    public function test_totals_and_other_protected_fields_sent_by_the_browser_are_ignored(): void
    {
        $other = User::factory()->create();

        $data = $this->invoiceData($this->client, [
            'subtotal' => 1,
            'discount_amount' => 1,
            'tax_amount' => 1,
            'total' => 1,
            'status' => 'paid',
            'paid_at' => '2026-12-01 10:00:00',
            'number' => 'INV-9999',
            'user_id' => $other->id,
            'bill_to_name' => 'Fake Name',
            'from_name' => 'Fake Sender',
            'items' => [[
                'description' => 'Website design',
                'quantity' => '1',
                'unit_price' => '100.00',
                'line_total' => '1',
                'invoice_id' => '999',
            ]],
        ]);

        $this->actingAs($this->user)->post(route('invoices.store'), $data)->assertSessionHasNoErrors();

        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame($this->user->id, $invoice->user_id);
        $this->assertSame('INV-0001', $invoice->number);
        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->status);
        $this->assertNull($invoice->paid_at);
        $this->assertSame(10000, $invoice->subtotal);
        $this->assertSame(1000, $invoice->discount_amount);
        $this->assertSame(743, $invoice->tax_amount);
        $this->assertSame(9743, $invoice->total);
        $this->assertSame('Acme Co', $invoice->bill_to_name);
        $this->assertSame('Morgan Digital Studio', $invoice->from_name);
        $this->assertSame(10000, $invoice->items()->firstOrFail()->line_total);
        $this->assertSame($invoice->id, $invoice->items()->firstOrFail()->invoice_id);
    }

    public function test_the_largest_allowed_values_are_accepted(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoiceData($this->client, [
                'items' => [['description' => str_repeat('a', 255), 'quantity' => '100000', 'unit_price' => '1000000.00']],
                'discount_percent' => '0',
                'tax_percent' => '100',
                'notes' => str_repeat('n', 1000),
            ]))
            ->assertSessionHasNoErrors();

        $invoice = Invoice::query()->firstOrFail();

        // 100000 x $1,000,000.00 = $100,000,000,000.00 = 10,000,000,000,000 cents.
        $this->assertSame(10_000_000_000_000, $invoice->subtotal);
        $this->assertSame(10_000_000_000_000, $invoice->tax_amount);
        $this->assertSame(20_000_000_000_000, $invoice->total);
    }

    public function test_fifty_items_are_accepted_and_the_same_day_for_issue_and_due_date(): void
    {
        $items = array_fill(0, 50, ['description' => 'Task', 'quantity' => '1', 'unit_price' => '1.00']);

        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoiceData($this->client, [
                'items' => $items,
                'issue_date' => '2026-12-10',
                'due_date' => '2026-12-10',
                'discount_percent' => '',
                'tax_percent' => '',
            ]))
            ->assertSessionHasNoErrors();

        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame(50, $invoice->items()->count());
        $this->assertSame(5000, $invoice->total);
    }

    public function test_a_zero_unit_price_is_allowed(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoiceData($this->client, [
                'items' => [['description' => 'Free review', 'quantity' => '1', 'unit_price' => '0']],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Invoice::query()->firstOrFail()->total);
    }

    public function test_after_saving_the_user_is_sent_to_the_new_invoice_with_a_message(): void
    {
        $response = $this->actingAs($this->user)->post(route('invoices.store'), $this->invoiceData($this->client));

        $invoice = Invoice::query()->firstOrFail();

        $response->assertRedirect(route('invoices.show', $invoice));
        $response->assertSessionHas('success', 'Invoice INV-0001 created.');
    }

    // ---- Snapshot ----

    public function test_the_client_and_the_business_profile_are_copied_onto_the_invoice(): void
    {
        $invoice = $this->createInvoiceAs($this->user, $this->client);

        $this->assertSame('Acme Co', $invoice->bill_to_name);
        $this->assertSame('jamie@example.com', $invoice->bill_to_email);
        $this->assertSame("99 Sample Road\nDallas, TX", $invoice->bill_to_address);
        $this->assertSame('Morgan Digital Studio', $invoice->from_name);
        $this->assertSame("12 Example Street\nAustin, TX", $invoice->from_address);
        $this->assertSame('Pay by bank transfer. Use the invoice number.', $invoice->payment_notes);
    }

    public function test_the_client_name_is_used_when_the_client_has_no_company(): void
    {
        $client = Client::factory()->for($this->user)->create(['name' => 'Solo Person', 'company' => null]);

        $this->assertSame('Solo Person', $this->createInvoiceAs($this->user, $client)->bill_to_name);
    }

    public function test_the_user_name_is_used_when_there_is_no_business_name(): void
    {
        $user = User::factory()->create(['name' => 'Sam Rivera', 'business_name' => null]);
        $client = Client::factory()->for($user)->create();

        $this->assertSame('Sam Rivera', $this->createInvoiceAs($user, $client)->from_name);
    }

    // ---- Invoice numbers ----

    public function test_two_invoices_in_a_row_get_sequential_numbers(): void
    {
        $first = $this->createInvoiceAs($this->user, $this->client);
        $second = $this->createInvoiceAs($this->user, $this->client);

        $this->assertSame('INV-0001', $first->number);
        $this->assertSame('INV-0002', $second->number);
        $this->assertSame(3, $this->user->fresh()->next_invoice_number);
    }

    public function test_numbers_are_counted_per_user(): void
    {
        $other = User::factory()->create();
        $otherClient = Client::factory()->for($other)->create();

        $this->createInvoiceAs($this->user, $this->client);
        $this->createInvoiceAs($this->user, $this->client);
        $otherFirst = $this->createInvoiceAs($other, $otherClient);

        $this->assertSame('INV-0001', $otherFirst->number);
        $this->assertSame(3, $this->user->fresh()->next_invoice_number);
        $this->assertSame(2, $other->fresh()->next_invoice_number);
    }

    public function test_a_number_is_not_used_again_after_its_invoice_is_deleted(): void
    {
        $this->createInvoiceAs($this->user, $this->client);
        $second = $this->createInvoiceAs($this->user, $this->client);

        $this->actingAs($this->user)->delete(route('invoices.destroy', $second))->assertRedirect(route('invoices.index'));

        $third = $this->createInvoiceAs($this->user, $this->client);

        $this->assertSame('INV-0003', $third->number);
    }

    public function test_the_number_grows_beyond_four_digits(): void
    {
        $this->user->forceFill(['next_invoice_number' => 9999])->save();

        $a = $this->createInvoiceAs($this->user, $this->client);
        $b = $this->createInvoiceAs($this->user, $this->client);

        $this->assertSame('INV-9999', $a->number);
        $this->assertSame('INV-10000', $b->number);
    }

    // ---- Transaction ----

    public function test_nothing_is_saved_and_the_number_is_not_used_when_saving_an_item_fails(): void
    {
        InvoiceItem::creating(function (): void {
            throw new RuntimeException('Simulated failure while saving an item.');
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->user)->post(route('invoices.store'), $this->invoiceData($this->client));
            $this->fail('The simulated failure should have stopped the request.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated failure while saving an item.', $exception->getMessage());
        } finally {
            InvoiceItem::flushEventListeners();
        }

        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, InvoiceItem::query()->count());
        $this->assertSame(1, $this->user->fresh()->next_invoice_number);
    }

    // ---- Create page ----

    public function test_the_create_page_shows_only_the_users_own_clients_and_the_form(): void
    {
        $other = User::factory()->create();
        Client::factory()->for($other)->create(['name' => 'Secret Client of Another User']);

        $this->actingAs($this->user)
            ->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('data-invoice-form', false)
            ->assertSeeText('Jamie Lee')
            ->assertDontSeeText('Secret Client of Another User')
            ->assertSeeText('Summary')
            ->assertSee('value="' . today()->toDateString() . '"', false)
            ->assertSee('value="' . today()->addDays(14)->toDateString() . '"', false);
    }

    public function test_the_create_page_points_to_add_client_when_the_user_has_no_clients(): void
    {
        $newUser = User::factory()->create();

        $this->actingAs($newUser)
            ->get(route('invoices.create'))
            ->assertOk()
            ->assertSeeText('Add a client first')
            ->assertSee(route('clients.create'), false)
            ->assertDontSee('data-invoice-form', false);
    }

    public function test_old_values_including_the_item_rows_stay_in_the_form_after_an_error(): void
    {
        $html = $this->actingAs($this->user)
            ->followingRedirects()
            ->from(route('invoices.create'))
            ->post(route('invoices.store'), $this->invoiceData($this->client, [
                'items' => [
                    ['description' => 'First task', 'quantity' => '2', 'unit_price' => '50.00'],
                    ['description' => 'Second task', 'quantity' => '0', 'unit_price' => '75.50'],
                ],
                'notes' => 'Keep this note',
            ]))
            ->assertOk()
            ->getContent();

        $this->assertSame(0, Invoice::query()->count());
        $this->assertStringContainsString('value="First task"', $html);
        $this->assertStringContainsString('value="Second task"', $html);
        $this->assertStringContainsString('value="75.50"', $html);
        $this->assertStringContainsString('value="50.00"', $html);
        $this->assertStringContainsString('Keep this note', $html);
        $this->assertMatchesRegularExpression('#<option value="' . $this->client->id . '"\s+selected#', $html);
        $this->assertStringContainsString('items[1][description]', $html);
        $this->assertStringContainsString('The quantity must be greater than 0.', $html);
    }

    public function test_user_text_is_escaped_in_the_form_and_on_the_invoice(): void
    {
        $payload = '<script>alert(1)</script>';

        $this->actingAs($this->user)
            ->followingRedirects()
            ->from(route('invoices.create'))
            ->post(route('invoices.store'), $this->invoiceData($this->client, [
                'items' => [['description' => $payload, 'quantity' => '0', 'unit_price' => '1']],
            ]))
            ->assertDontSee($payload, false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        $invoice = $this->createInvoiceAs($this->user, $this->client, [
            'items' => [['description' => $payload, 'quantity' => '1', 'unit_price' => '1']],
            'notes' => $payload,
        ]);

        $this->actingAs($this->user)
            ->get(route('invoices.show', $invoice))
            ->assertDontSee($payload, false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('invoices.create'))->assertRedirect(route('login'));
        $this->post(route('invoices.store'), $this->invoiceData($this->client))->assertRedirect(route('login'));

        $this->assertSame(0, Invoice::query()->count());
    }
}

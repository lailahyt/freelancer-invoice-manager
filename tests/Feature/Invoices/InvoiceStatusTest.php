<?php

namespace Tests\Feature\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InvoiceStatusTest extends TestCase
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
     * @param  array<string, mixed>  $attributes
     */
    private function makeInvoice(array $attributes = []): Invoice
    {
        return Invoice::factory()->create(array_merge([
            'user_id' => $this->user->id,
            'client_id' => $this->client->id,
        ], $attributes));
    }

    // ---- Mark as paid ----

    public function test_mark_as_paid_sets_the_status_and_the_payment_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 10:30:00'));
        $invoice = $this->makeInvoice(['number' => 'INV-0001']);

        $this->actingAs($this->user)
            ->post(route('invoices.mark-paid', $invoice))
            ->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHas('success', 'Invoice INV-0001 marked as paid.');

        $invoice = $invoice->fresh();

        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame('2026-12-18 10:30:00', $invoice->paid_at->toDateTimeString());
        $this->assertSame('paid', $invoice->display_status);
    }

    public function test_the_badge_updated_flash_holds_the_invoice_id(): void
    {
        $invoice = $this->makeInvoice();

        $this->actingAs($this->user)
            ->post(route('invoices.mark-paid', $invoice))
            ->assertSessionHas('badge_updated', $invoice->id);

        $this->actingAs($this->user)
            ->post(route('invoices.mark-unpaid', $invoice))
            ->assertSessionHas('badge_updated', $invoice->id);
    }

    public function test_the_money_and_the_items_do_not_change_when_marking_as_paid(): void
    {
        $invoice = $this->createInvoiceAs($this->user, $this->client);

        $this->actingAs($this->user)->post(route('invoices.mark-paid', $invoice));

        $invoice = $invoice->fresh();

        $this->assertSame(9743, $invoice->total);
        $this->assertSame(1, $invoice->items()->count());
    }

    public function test_the_payment_time_cannot_be_set_from_the_browser(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 10:30:00'));
        $invoice = $this->makeInvoice();

        $this->actingAs($this->user)
            ->post(route('invoices.mark-paid', $invoice), ['paid_at' => '2020-01-01 00:00:00', 'status' => 'unpaid']);

        $this->assertSame('2026-12-18 10:30:00', $invoice->fresh()->paid_at->toDateTimeString());
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
    }

    public function test_the_details_page_of_an_unpaid_invoice_has_mark_as_paid_but_no_unpaid_button(): void
    {
        $invoice = $this->makeInvoice();

        $this->actingAs($this->user)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('action="' . route('invoices.mark-paid', $invoice) . '"', false)
            ->assertSeeText('Mark as paid')
            ->assertSee(route('invoices.edit', $invoice), false)
            ->assertDontSee('id="mark-unpaid-invoice"', false)
            ->assertDontSeeText('Paid on');
    }

    public function test_the_details_page_of_a_paid_invoice_hides_edit_and_delete(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 10:30:00'));
        $invoice = $this->makeInvoice();
        $this->actingAs($this->user)->post(route('invoices.mark-paid', $invoice));

        $this->actingAs($this->user)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSeeText('Paid on')
            ->assertSeeText('Dec 18, 2026')
            ->assertSeeText('Mark as unpaid')
            ->assertDontSee(route('invoices.edit', $invoice), false)
            ->assertDontSee('id="delete-invoice"', false)
            ->assertDontSee('action="' . route('invoices.mark-paid', $invoice) . '"', false);
    }

    public function test_mark_as_unpaid_asks_for_confirmation_in_a_modal(): void
    {
        $invoice = $this->makeInvoice(['status' => Invoice::STATUS_PAID, 'paid_at' => now()]);

        $this->actingAs($this->user)
            ->get(route('invoices.show', $invoice))
            ->assertSee('id="mark-unpaid-invoice"', false)
            ->assertSee('data-bs-target="#mark-unpaid-invoice"', false)
            ->assertSee('action="' . route('invoices.mark-unpaid', $invoice) . '"', false)
            ->assertSeeText('Mark as unpaid?')
            ->assertSeeText($invoice->number);
    }

    // ---- Locking a paid invoice ----

    public function test_a_paid_invoice_is_locked_on_the_server(): void
    {
        $invoice = $this->createInvoiceAs($this->user, $this->client);
        $this->actingAs($this->user)->post(route('invoices.mark-paid', $invoice));

        // Opening the edit page by its URL is refused.
        $this->actingAs($this->user)->get(route('invoices.edit', $invoice))->assertForbidden();

        // So is sending the form straight to the URL.
        $this->actingAs($this->user)
            ->put(route('invoices.update', $invoice), $this->invoiceData($this->client, [
                'items' => [['description' => 'Changed', 'quantity' => '1', 'unit_price' => '1']],
            ]))
            ->assertForbidden();

        $this->actingAs($this->user)->delete(route('invoices.destroy', $invoice))->assertForbidden();

        $invoice = $invoice->fresh();

        $this->assertNotNull($invoice);
        $this->assertSame(9743, $invoice->total);
        $this->assertSame(['Website design'], $invoice->items()->pluck('description')->all());
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
    }

    // ---- Mark as unpaid ----

    public function test_mark_as_unpaid_clears_the_payment_time_and_unlocks_the_invoice(): void
    {
        $invoice = $this->createInvoiceAs($this->user, $this->client);
        $this->actingAs($this->user)->post(route('invoices.mark-paid', $invoice));

        $this->actingAs($this->user)->get(route('invoices.edit', $invoice))->assertForbidden();

        $this->actingAs($this->user)
            ->post(route('invoices.mark-unpaid', $invoice))
            ->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHas('success', 'Invoice INV-0001 marked as unpaid.');

        $invoice = $invoice->fresh();

        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->status);
        $this->assertNull($invoice->paid_at);

        // The invoice can be opened for editing and changed again.
        $this->actingAs($this->user)->get(route('invoices.edit', $invoice))->assertOk();

        $this->actingAs($this->user)
            ->put(route('invoices.update', $invoice), $this->invoiceData($this->client, [
                'items' => [['description' => 'Changed', 'quantity' => '1', 'unit_price' => '50']],
                'discount_percent' => '',
                'tax_percent' => '',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(5000, $invoice->fresh()->total);

        // And it can be deleted again.
        $this->actingAs($this->user)->delete(route('invoices.destroy', $invoice))->assertRedirect(route('invoices.index'));
        $this->assertNull($invoice->fresh());
    }

    // ---- Wrong state, other users, guests ----

    public function test_an_invoice_that_is_already_paid_cannot_be_marked_as_paid_again(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 10:30:00'));
        $invoice = $this->makeInvoice();
        $this->actingAs($this->user)->post(route('invoices.mark-paid', $invoice));

        $this->travelTo(Carbon::parse('2026-12-19 08:00:00'));

        $this->actingAs($this->user)->post(route('invoices.mark-paid', $invoice))->assertForbidden();

        $this->assertSame('2026-12-18 10:30:00', $invoice->fresh()->paid_at->toDateTimeString());
    }

    public function test_an_unpaid_invoice_cannot_be_marked_as_unpaid(): void
    {
        $invoice = $this->makeInvoice();

        $this->actingAs($this->user)->post(route('invoices.mark-unpaid', $invoice))->assertForbidden();

        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->fresh()->status);
    }

    public function test_another_user_cannot_change_the_status(): void
    {
        $other = User::factory()->create();
        $unpaid = $this->makeInvoice(['number' => 'INV-0001']);
        $paid = $this->makeInvoice(['number' => 'INV-0002', 'status' => Invoice::STATUS_PAID, 'paid_at' => now()]);

        $this->actingAs($other)->post(route('invoices.mark-paid', $unpaid))->assertForbidden();
        $this->actingAs($other)->post(route('invoices.mark-unpaid', $paid))->assertForbidden();

        $this->assertSame(Invoice::STATUS_UNPAID, $unpaid->fresh()->status);
        $this->assertNull($unpaid->fresh()->paid_at);
        $this->assertSame(Invoice::STATUS_PAID, $paid->fresh()->status);
        $this->assertNotNull($paid->fresh()->paid_at);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $invoice = $this->makeInvoice();

        $this->post(route('invoices.mark-paid', $invoice))->assertRedirect(route('login'));
        $this->post(route('invoices.mark-unpaid', $invoice))->assertRedirect(route('login'));

        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->fresh()->status);
    }

    public function test_the_status_routes_only_accept_post(): void
    {
        $invoice = $this->makeInvoice();

        $this->actingAs($this->user)->get(route('invoices.mark-paid', $invoice))->assertStatus(405);
        $this->actingAs($this->user)->get(route('invoices.mark-unpaid', $invoice))->assertStatus(405);
    }

    public function test_the_service_refuses_a_status_change_when_the_invoice_changed_in_the_meantime(): void
    {
        $service = app(InvoiceService::class);

        // Paid by another request after this one loaded the invoice.
        $stale = $this->makeInvoice();
        Invoice::query()->whereKey($stale->id)->update(['status' => Invoice::STATUS_PAID, 'paid_at' => now()]);

        try {
            $service->markPaid($stale);
            $this->fail('An invoice that is already paid must not be marked as paid again.');
        } catch (AuthorizationException) {
            $this->assertSame(Invoice::STATUS_PAID, $stale->fresh()->status);
        }

        // Made unpaid by another request after this one loaded the invoice.
        $paid = $this->makeInvoice(['status' => Invoice::STATUS_PAID, 'paid_at' => now()]);
        $staleUnpaid = Invoice::query()->findOrFail($paid->id);
        Invoice::query()->whereKey($paid->id)->update(['status' => Invoice::STATUS_UNPAID, 'paid_at' => null]);

        $this->expectException(AuthorizationException::class);

        $service->markUnpaid($staleUnpaid);
    }

    // ---- Overdue ----

    public function test_an_invoice_due_today_is_not_overdue_and_one_due_yesterday_is_overdue(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 12:00:00'));

        $dueToday = $this->makeInvoice(['number' => 'INV-0001', 'issue_date' => '2026-12-01', 'due_date' => '2026-12-18']);
        $dueYesterday = $this->makeInvoice(['number' => 'INV-0002', 'issue_date' => '2026-12-01', 'due_date' => '2026-12-17']);
        $dueTomorrow = $this->makeInvoice(['number' => 'INV-0003', 'issue_date' => '2026-12-01', 'due_date' => '2026-12-19']);

        $this->assertSame('unpaid', $dueToday->display_status);
        $this->assertSame('overdue', $dueYesterday->display_status);
        $this->assertSame('unpaid', $dueTomorrow->display_status);

        $this->assertSame(['INV-0002'], Invoice::query()->overdue()->pluck('number')->all());
    }

    public function test_the_overdue_check_follows_the_calendar_day_at_the_edges_of_the_day(): void
    {
        $invoice = $this->makeInvoice(['issue_date' => '2026-12-01', 'due_date' => '2026-12-18']);

        $this->travelTo(Carbon::parse('2026-12-18 23:59:59'));
        $this->assertSame('unpaid', $invoice->fresh()->display_status);
        $this->assertSame(0, Invoice::query()->overdue()->count());

        $this->travelTo(Carbon::parse('2026-12-19 00:00:00'));
        $this->assertSame('overdue', $invoice->fresh()->display_status);
        $this->assertSame(1, Invoice::query()->overdue()->count());
    }

    public function test_a_paid_invoice_is_never_overdue(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 12:00:00'));

        $invoice = $this->makeInvoice([
            'issue_date' => '2026-10-01',
            'due_date' => '2026-10-15',
            'status' => Invoice::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $this->assertSame('paid', $invoice->display_status);
        $this->assertSame(0, Invoice::query()->overdue()->count());
    }

    public function test_marking_an_overdue_invoice_as_paid_and_back_shows_the_right_badges(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 12:00:00'));
        $invoice = $this->makeInvoice(['issue_date' => '2026-11-01', 'due_date' => '2026-11-15']);

        $this->actingAs($this->user)->get(route('invoices.show', $invoice))->assertSee('status-badge-overdue', false);

        $this->actingAs($this->user)->post(route('invoices.mark-paid', $invoice));
        $this->actingAs($this->user)->get(route('invoices.show', $invoice))
            ->assertSee('status-badge-paid', false)
            ->assertDontSee('status-badge-overdue', false);

        $this->actingAs($this->user)->post(route('invoices.mark-unpaid', $invoice));
        $this->actingAs($this->user)->get(route('invoices.show', $invoice))->assertSee('status-badge-overdue', false);
    }
}

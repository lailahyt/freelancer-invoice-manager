<?php

namespace Tests\Feature\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvoiceFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        // "Today" is fixed, so the overdue cases do not depend on the real date.
        $this->travelTo(Carbon::parse('2026-12-18 12:00:00'));

        $this->user = User::factory()->create();
        $this->client = Client::factory()->for($this->user)->create();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeInvoice(string $number, string $dueDate, bool $paid = false, array $attributes = []): Invoice
    {
        return Invoice::factory()->create(array_merge([
            'user_id' => $this->user->id,
            'client_id' => $this->client->id,
            'number' => $number,
            'bill_to_name' => 'Acme Co',
            'issue_date' => '2026-10-01',
            'due_date' => $dueDate,
            'status' => $paid ? Invoice::STATUS_PAID : Invoice::STATUS_UNPAID,
            'paid_at' => $paid ? now() : null,
        ], $attributes));
    }

    /**
     * Six invoices, plus one of another user that must never show up:
     *
     * 0001 unpaid, due next week        -> All, Unpaid
     * 0002 unpaid, due TODAY            -> All, Unpaid       (not overdue)
     * 0003 unpaid, due YESTERDAY        -> All, Unpaid, Overdue
     * 0004 unpaid, due long ago         -> All, Unpaid, Overdue
     * 0005 paid, due long ago           -> All, Paid
     * 0006 paid, not due yet            -> All, Paid
     */
    private function seedInvoices(): void
    {
        $this->makeInvoice('INV-0001', '2026-12-25');
        $this->makeInvoice('INV-0002', '2026-12-18');
        $this->makeInvoice('INV-0003', '2026-12-17');
        $this->makeInvoice('INV-0004', '2026-11-01');
        $this->makeInvoice('INV-0005', '2026-11-01', paid: true);
        $this->makeInvoice('INV-0006', '2026-12-30', paid: true);

        $other = User::factory()->create();
        Invoice::factory()->create([
            'user_id' => $other->id,
            'client_id' => Client::factory()->for($other)->create()->id,
            'number' => 'INV-7777',
            'bill_to_name' => 'Secret Company',
            'issue_date' => '2026-10-01',
            'due_date' => '2026-11-01',
        ]);
    }

    /**
     * The invoice numbers in the table of a response, sorted.
     *
     * @return list<string>
     */
    private function numbersIn(TestResponse $response): array
    {
        preg_match_all('#<td><a href="[^"]+">(INV-\d+)</a></td>#', $response->getContent(), $matches);

        $numbers = $matches[1];
        sort($numbers);

        return $numbers;
    }

    // ---- What each tab contains ----

    public function test_all_shows_every_invoice_of_the_user(): void
    {
        $this->seedInvoices();

        $response = $this->actingAs($this->user)->get(route('invoices.index'))->assertOk();

        $this->assertSame(['INV-0001', 'INV-0002', 'INV-0003', 'INV-0004', 'INV-0005', 'INV-0006'], $this->numbersIn($response));
        $response->assertViewHas('invoices', fn($invoices) => $invoices->total() === 6);
    }

    public function test_unpaid_shows_every_unpaid_invoice_including_the_overdue_ones(): void
    {
        $this->seedInvoices();

        $response = $this->actingAs($this->user)->get(route('invoices.index', ['status' => 'unpaid']))->assertOk();

        $this->assertSame(['INV-0001', 'INV-0002', 'INV-0003', 'INV-0004'], $this->numbersIn($response));
        $response->assertViewHas('invoices', fn($invoices) => $invoices->total() === 4);
    }

    public function test_overdue_shows_only_unpaid_invoices_past_their_due_date(): void
    {
        $this->seedInvoices();

        $response = $this->actingAs($this->user)->get(route('invoices.index', ['status' => 'overdue']))->assertOk();

        // 0002 is due today, so it is not here. 0005 is past due but paid, so it is not here either.
        $this->assertSame(['INV-0003', 'INV-0004'], $this->numbersIn($response));
        $response->assertViewHas('invoices', fn($invoices) => $invoices->total() === 2);
    }

    public function test_paid_shows_only_paid_invoices(): void
    {
        $this->seedInvoices();

        $response = $this->actingAs($this->user)->get(route('invoices.index', ['status' => 'paid']))->assertOk();

        $this->assertSame(['INV-0005', 'INV-0006'], $this->numbersIn($response));
        $response->assertViewHas('invoices', fn($invoices) => $invoices->total() === 2);
    }

    public function test_no_tab_shows_the_invoices_of_another_user(): void
    {
        $this->seedInvoices();

        foreach (['all', 'unpaid', 'overdue', 'paid'] as $status) {
            $this->actingAs($this->user)
                ->get(route('invoices.index', ['status' => $status]))
                ->assertDontSeeText('INV-7777')
                ->assertDontSeeText('Secret Company');
        }
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function unknownFilters(): array
    {
        return [
            'unknown word' => [['status' => 'bogus']],
            'empty' => [['status' => '']],
            'upper case' => [['status' => 'PAID']],
            'a list' => [['status' => ['paid']]],
            'sql' => [['status' => "paid' OR '1'='1"]],
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[DataProvider('unknownFilters')]
    public function test_an_unknown_status_value_counts_as_all(array $query): void
    {
        $this->seedInvoices();

        $response = $this->actingAs($this->user)->get(route('invoices.index', $query))->assertOk();

        $this->assertCount(6, $this->numbersIn($response));
        $response->assertViewHas('status', 'all');
    }

    // ---- Tab bar ----

    public function test_the_tab_bar_links_to_every_filter(): void
    {
        $this->seedInvoices();

        $this->actingAs($this->user)
            ->get(route('invoices.index'))
            ->assertSee('<a href="' . route('invoices.index') . '"', false)
            ->assertSee(route('invoices.index', ['status' => 'unpaid']), false)
            ->assertSee(route('invoices.index', ['status' => 'overdue']), false)
            ->assertSee(route('invoices.index', ['status' => 'paid']), false)
            ->assertSee('aria-label="Filter invoices"', false);
    }

    /**
     * @return array<string, array{0: string|null, 1: string}>
     */
    public static function activeTabs(): array
    {
        return [
            'all by default' => [null, 'All'],
            'all' => ['all', 'All'],
            'unpaid' => ['unpaid', 'Unpaid'],
            'overdue' => ['overdue', 'Overdue'],
            'paid' => ['paid', 'Paid'],
            'unknown value' => ['bogus', 'All'],
        ];
    }

    #[DataProvider('activeTabs')]
    public function test_the_active_tab_follows_the_query(?string $status, string $label): void
    {
        $this->seedInvoices();

        $html = $this->actingAs($this->user)
            ->get(route('invoices.index', $status === null ? [] : ['status' => $status]))
            ->getContent();

        $this->assertSame(1, substr_count($html, 'aria-current="true"'));
        $this->assertSame(1, substr_count($html, 'tab-active'));
        $this->assertMatchesRegularExpression(
            '#class="tab tab-active"\s+aria-current="true"\s*>' . $label . '</a>#',
            $html,
        );
    }

    // ---- Pagination ----

    public function test_pagination_keeps_the_filter(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeInvoice(sprintf('INV-%04d', $i), '2026-12-25', attributes: [
                'issue_date' => Carbon::parse('2026-01-01')->addDays($i),
            ]);
        }
        $this->makeInvoice('INV-0099', '2026-12-25', paid: true);

        $first = $this->actingAs($this->user)->get(route('invoices.index', ['status' => 'unpaid']))->assertOk();

        $this->assertCount(10, $this->numbersIn($first));
        $first->assertSee('status=unpaid&amp;page=2', false);

        $second = $this->actingAs($this->user)
            ->get(route('invoices.index', ['status' => 'unpaid', 'page' => 2]))
            ->assertOk();

        $this->assertSame(['INV-0001', 'INV-0002'], $this->numbersIn($second));
        $second->assertDontSeeText('INV-0099');
        $second->assertSee('status=unpaid', false);
    }

    public function test_a_page_past_the_end_goes_back_to_the_last_page_of_the_same_filter(): void
    {
        $this->makeInvoice('INV-0001', '2026-12-25');

        $this->actingAs($this->user)
            ->get(route('invoices.index', ['status' => 'unpaid', 'page' => 5]))
            ->assertRedirect(route('invoices.index', ['status' => 'unpaid', 'page' => 1]));
    }

    // ---- Empty states ----

    public function test_a_user_without_invoices_sees_the_general_empty_state_on_all(): void
    {
        $this->actingAs($this->user)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertSeeText('No invoices yet')
            ->assertSeeText('Create invoice');
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function emptyTabs(): array
    {
        return [
            'unpaid' => ['unpaid', 'No unpaid invoices'],
            'overdue' => ['overdue', 'No overdue invoices'],
            'paid' => ['paid', 'No paid invoices'],
        ];
    }

    #[DataProvider('emptyTabs')]
    public function test_every_tab_has_its_own_empty_state_for_a_user_without_invoices(string $status, string $title): void
    {
        $this->actingAs($this->user)
            ->get(route('invoices.index', ['status' => $status]))
            ->assertOk()
            ->assertSeeText($title)
            ->assertDontSeeText('No invoices yet')
            // The tabs stay, so the user can go to another tab.
            ->assertSee('aria-label="Filter invoices"', false);
    }

    public function test_a_tab_without_matches_shows_its_empty_state_while_other_tabs_have_invoices(): void
    {
        // Only unpaid invoices that are not due yet.
        $this->makeInvoice('INV-0001', '2026-12-25');

        $this->actingAs($this->user)
            ->get(route('invoices.index', ['status' => 'overdue']))
            ->assertSeeText('No overdue invoices')
            ->assertDontSeeText('INV-0001');

        $this->actingAs($this->user)
            ->get(route('invoices.index', ['status' => 'paid']))
            ->assertSeeText('No paid invoices');

        $this->actingAs($this->user)
            ->get(route('invoices.index', ['status' => 'unpaid']))
            ->assertSeeText('INV-0001')
            ->assertDontSeeText('No unpaid invoices');
    }

    public function test_the_filter_needs_a_login(): void
    {
        $this->get(route('invoices.index', ['status' => 'paid']))->assertRedirect(route('login'));
    }
}

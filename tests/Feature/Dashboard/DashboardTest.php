<?php

namespace Tests\Feature\Dashboard;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // "Today" is fixed, so overdue and "this month" do not depend on the real date.
        $this->travelTo(Carbon::parse('2026-12-18 12:00:00'));

        $this->user = User::factory()->create(['name' => 'Jane Freelancer']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeInvoice(User $owner, string $number, int $total, array $attributes = []): Invoice
    {
        return Invoice::factory()->create(array_merge([
            'user_id' => $owner->id,
            'client_id' => Client::factory()->for($owner)->create()->id,
            'number' => $number,
            'bill_to_name' => 'Acme Co',
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'status' => Invoice::STATUS_UNPAID,
            'paid_at' => null,
            'total' => $total,
        ], $attributes));
    }

    /**
     * Known data, in cents. Today is 2026-12-18.
     *
     * Unpaid:  0001 next week 10000, 0002 due TODAY 20000, 0003 due yesterday 30000, 0004 long overdue 40000
     * Paid:    0005 paid 12-01 00:00:00 (first second of the month) 50000
     *          0006 paid 12-31 23:59:59 (last second of the month)  60000
     *          0007 paid 11-30 23:59:59 (last month)                70000  -> not counted
     *          0008 paid 01-01 00:00:00 (next month)                80000  -> not counted
     * Another user (nothing of this may be counted): unpaid 90000, overdue 95000, paid this month 99000.
     *
     * Total Unpaid = 10000 + 20000 + 30000 + 40000 = 100000
     * Overdue      = 30000 + 40000                  = 70000
     * Paid This Month = 50000 + 60000               = 110000
     */
    private function seedKnownData(): void
    {
        $this->makeInvoice($this->user, 'INV-0001', 10000, ['due_date' => '2026-12-25']);
        $this->makeInvoice($this->user, 'INV-0002', 20000, ['due_date' => '2026-12-18']);
        $this->makeInvoice($this->user, 'INV-0003', 30000, ['due_date' => '2026-12-17']);
        $this->makeInvoice($this->user, 'INV-0004', 40000, ['due_date' => '2026-10-01']);

        $paid = ['status' => Invoice::STATUS_PAID];
        $this->makeInvoice($this->user, 'INV-0005', 50000, $paid + ['paid_at' => '2026-12-01 00:00:00']);
        $this->makeInvoice($this->user, 'INV-0006', 60000, $paid + ['paid_at' => '2026-12-31 23:59:59']);
        $this->makeInvoice($this->user, 'INV-0007', 70000, $paid + ['paid_at' => '2026-11-30 23:59:59']);
        $this->makeInvoice($this->user, 'INV-0008', 80000, $paid + ['paid_at' => '2027-01-01 00:00:00']);

        $other = User::factory()->create();
        $this->makeInvoice($other, 'INV-0001', 90000, ['due_date' => '2026-12-25']);
        $this->makeInvoice($other, 'INV-0002', 95000, ['due_date' => '2026-10-01']);
        $this->makeInvoice($other, 'INV-0003', 99000, $paid + ['paid_at' => '2026-12-10 10:00:00']);
    }

    /**
     * The text and the data-value (cents) of the stat-card with this label.
     *
     * @return array{text: string, cents: string}
     */
    private function stat(string $html, string $label): array
    {
        $found = preg_match(
            '#<p class="stat-value" data-value="(\d+)">([^<]*)</p>\s*<p class="stat-label">' . preg_quote($label, '#') . '</p>#',
            $html,
            $matches,
        );

        $this->assertSame(1, $found, "The stat-card \"{$label}\" was not found.");

        return ['text' => $matches[2], 'cents' => $matches[1]];
    }

    public function test_the_three_numbers_match_the_hand_calculation(): void
    {
        $this->seedKnownData();

        $html = $this->actingAs($this->user)->get(route('dashboard'))->assertOk()->getContent();

        $this->assertSame(['text' => '$1,000.00', 'cents' => '100000'], $this->stat($html, 'Total Unpaid'));
        $this->assertSame(['text' => '$700.00', 'cents' => '70000'], $this->stat($html, 'Overdue'));
        $this->assertSame(['text' => '$1,100.00', 'cents' => '110000'], $this->stat($html, 'Paid This Month'));
    }

    public function test_an_invoice_due_today_is_unpaid_but_not_overdue(): void
    {
        $this->makeInvoice($this->user, 'INV-0001', 20000, ['due_date' => '2026-12-18']);

        $html = $this->actingAs($this->user)->get(route('dashboard'))->getContent();

        $this->assertSame('20000', $this->stat($html, 'Total Unpaid')['cents']);
        $this->assertSame('0', $this->stat($html, 'Overdue')['cents']);
    }

    public function test_the_month_starts_and_ends_at_midnight(): void
    {
        $paid = ['status' => Invoice::STATUS_PAID];
        $this->makeInvoice($this->user, 'INV-0001', 100, $paid + ['paid_at' => '2026-11-30 23:59:59']);
        $this->makeInvoice($this->user, 'INV-0002', 200, $paid + ['paid_at' => '2026-12-01 00:00:00']);
        $this->makeInvoice($this->user, 'INV-0003', 400, $paid + ['paid_at' => '2026-12-31 23:59:59']);
        $this->makeInvoice($this->user, 'INV-0004', 800, $paid + ['paid_at' => '2027-01-01 00:00:00']);

        // In December only the two December payments count.
        $december = $this->actingAs($this->user)->get(route('dashboard'))->getContent();
        $this->assertSame('600', $this->stat($december, 'Paid This Month')['cents']);

        // One second after midnight on New Year's Day it is January: only the 1 January payment counts.
        $this->travelTo(Carbon::parse('2027-01-01 00:00:01'));
        $january = $this->actingAs($this->user)->get(route('dashboard'))->getContent();
        $this->assertSame('800', $this->stat($january, 'Paid This Month')['cents']);

        // The last second of December is still December.
        $this->travelTo(Carbon::parse('2026-12-31 23:59:59'));
        $lastSecond = $this->actingAs($this->user)->get(route('dashboard'))->getContent();
        $this->assertSame('600', $this->stat($lastSecond, 'Paid This Month')['cents']);
    }

    public function test_the_amounts_are_added_in_cents_without_rounding_errors(): void
    {
        // 0.10 + 0.20 would be 0.30000000000000004 as floats. In cents it is exactly 30.
        $this->makeInvoice($this->user, 'INV-0001', 10);
        $this->makeInvoice($this->user, 'INV-0002', 20);
        $this->makeInvoice($this->user, 'INV-0003', 123456789);

        $html = $this->actingAs($this->user)->get(route('dashboard'))->getContent();

        $this->assertSame(['text' => '$1,234,568.19', 'cents' => '123456819'], $this->stat($html, 'Total Unpaid'));
    }

    public function test_marking_an_invoice_as_paid_changes_the_numbers(): void
    {
        $invoice = $this->makeInvoice($this->user, 'INV-0001', 45000, ['due_date' => '2026-12-01']);

        $before = $this->actingAs($this->user)->get(route('dashboard'))->getContent();
        $this->assertSame('45000', $this->stat($before, 'Total Unpaid')['cents']);
        $this->assertSame('45000', $this->stat($before, 'Overdue')['cents']);
        $this->assertSame('0', $this->stat($before, 'Paid This Month')['cents']);

        $this->actingAs($this->user)->post(route('invoices.mark-paid', $invoice))->assertRedirect();

        $after = $this->actingAs($this->user)->get(route('dashboard'))->getContent();
        $this->assertSame('0', $this->stat($after, 'Total Unpaid')['cents']);
        $this->assertSame('0', $this->stat($after, 'Overdue')['cents']);
        $this->assertSame('45000', $this->stat($after, 'Paid This Month')['cents']);

        // Back to unpaid: the numbers go back.
        $this->actingAs($this->user)->post(route('invoices.mark-unpaid', $invoice))->assertRedirect();

        $again = $this->actingAs($this->user)->get(route('dashboard'))->getContent();
        $this->assertSame('45000', $this->stat($again, 'Total Unpaid')['cents']);
        $this->assertSame('0', $this->stat($again, 'Paid This Month')['cents']);
    }

    public function test_the_greeting_is_in_the_top_bar_and_the_page_title_stays_dashboard(): void
    {
        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertSee('<h1 class="app-topbar-title">Welcome back, Jane Freelancer</h1>', false)
            ->assertSee('<title>Dashboard | ', false);
    }

    public function test_the_name_in_the_greeting_is_escaped(): void
    {
        $user = User::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Welcome back, &lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_recent_invoices_shows_the_five_newest_of_this_user_only(): void
    {
        // Seven invoices, issue dates 1..7 December. The two oldest must not show up.
        foreach (range(1, 7) as $day) {
            $this->makeInvoice($this->user, sprintf('INV-%04d', $day), $day * 1000, [
                'issue_date' => sprintf('2026-12-%02d', $day),
                'due_date' => '2026-12-31',
                'bill_to_name' => "Client {$day}",
            ]);
        }

        $other = User::factory()->create();
        $this->makeInvoice($other, 'INV-9999', 5000, ['issue_date' => '2026-12-17', 'bill_to_name' => 'Other Secret Client']);

        $response = $this->actingAs($this->user)->get(route('dashboard'))->assertOk();

        $response->assertSeeInOrder(['INV-0007', 'INV-0006', 'INV-0005', 'INV-0004', 'INV-0003']);
        $response->assertDontSee('INV-0002')->assertDontSee('INV-0001');
        $response->assertDontSee('INV-9999')->assertDontSee('Other Secret Client');
    }

    public function test_each_recent_invoice_row_shows_its_data_and_links_to_the_detail_page(): void
    {
        $invoice = $this->makeInvoice($this->user, 'INV-0001', 123456, [
            'bill_to_name' => 'Bluebird Bakery',
            'due_date' => '2026-12-31',
        ]);
        $overdue = $this->makeInvoice($this->user, 'INV-0002', 5000, [
            'due_date' => '2026-12-10',
            'issue_date' => '2026-11-01',
        ]);
        $paid = $this->makeInvoice($this->user, 'INV-0003', 7000, [
            'status' => Invoice::STATUS_PAID,
            'paid_at' => '2026-12-05 09:00:00',
            'issue_date' => '2026-10-01',
        ]);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertSee('href="' . route('invoices.show', $invoice) . '"', false)
            ->assertSee('href="' . route('invoices.show', $overdue) . '"', false)
            ->assertSee('href="' . route('invoices.show', $paid) . '"', false)
            ->assertSeeText('Bluebird Bakery')
            ->assertSeeText('Dec 31, 2026')
            ->assertSeeText('$1,234.56')
            ->assertSee('status-badge-unpaid', false)
            ->assertSee('status-badge-overdue', false)
            ->assertSee('status-badge-paid', false);
    }

    public function test_the_client_name_in_the_table_is_escaped(): void
    {
        $this->makeInvoice($this->user, 'INV-0001', 1000, ['bill_to_name' => '<img src=x onerror=alert(1)>']);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    public function test_a_user_without_invoices_sees_zero_amounts_and_an_empty_state(): void
    {
        $html = $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('No invoices yet')
            ->assertSee('href="' . route('invoices.create') . '"', false)
            ->assertSeeText('Create invoice')
            ->assertDontSee('<table', false)
            ->getContent();

        foreach (['Total Unpaid', 'Overdue', 'Paid This Month'] as $label) {
            $this->assertSame(['text' => '$0.00', 'cents' => '0'], $this->stat($html, $label));
        }

        // The empty state has the one primary button, so the top "New invoice" button is not shown twice.
        $this->assertStringNotContainsString('New invoice', $html);
    }

    public function test_another_users_invoices_do_not_make_the_dashboard_look_busy(): void
    {
        $other = User::factory()->create();
        $this->makeInvoice($other, 'INV-0001', 99900);

        $html = $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertSeeText('No invoices yet')
            ->getContent();

        $this->assertSame('0', $this->stat($html, 'Total Unpaid')['cents']);
    }

    public function test_the_new_invoice_button_is_shown_when_there_are_invoices(): void
    {
        $this->makeInvoice($this->user, 'INV-0001', 1000);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertSeeText('New invoice')
            ->assertSee('href="' . route('invoices.create') . '"', false);
    }

    public function test_the_phone_layout_hooks_exist(): void
    {
        $this->makeInvoice($this->user, 'INV-0001', 1000);

        $html = $this->actingAs($this->user)->get(route('dashboard'))->getContent();

        // One column of cards on phones is done in dashboard.css; the markup must carry the class.
        $this->assertStringContainsString('class="dashboard-stats"', $html);

        // The Due date column (header and cells) is hidden below 992px.
        $this->assertSame(
            2,
            preg_match_all('#class="d-none d-lg-table-cell"[^>]*>(Due date|Dec \d+, 2026)<#', $html),
        );
    }

    public function test_the_dashboard_still_shows_the_page_menu_with_one_active_item(): void
    {
        $html = $this->actingAs($this->user)->get(route('dashboard'))->getContent();

        $this->assertSame(2, substr_count($html, 'aria-current="page"'));
    }
}

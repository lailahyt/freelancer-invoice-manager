<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Creates (or resets) the demo account with fictional data.
 * All invoice dates are relative to today, so the demo always shows overdue invoices.
 * Safe to run again: the previous demo account and its data are removed first.
 */
class DemoSeeder extends Seeder
{
    private const DEMO_EMAIL = 'demo@example.com';

    public function run(InvoiceCalculator $calculator): void
    {
        DB::transaction(function () use ($calculator): void {
            $this->removeExistingDemoAccount();

            $user = $this->createDemoUser();
            $clients = $this->createClients($user);

            $this->createInvoices($user, $clients, $calculator);
        });
    }

    private function removeExistingDemoAccount(): void
    {
        $existing = User::where('email', self::DEMO_EMAIL)->where('is_demo', true)->first();

        if ($existing === null) {
            return;
        }

        // Order matters: invoices (their items go with them), then clients, then the user.
        Invoice::where('user_id', $existing->id)->delete();
        Client::where('user_id', $existing->id)->delete();
        $existing->delete();
    }

    private function createDemoUser(): User
    {
        return User::forceCreate([
            'name' => 'Alex Morgan',
            'email' => self::DEMO_EMAIL,
            'email_verified_at' => now(),
            'password' => Hash::make('demo12345'),
            'business_name' => 'Morgan Digital Studio',
            'business_address' => "100 Sample Avenue\nExampleville, EX 00000\nUnited States",
            'payment_notes' => "Demo data only, no real account.\nBank transfer to Example Bank, account 0000-0000-0000.\nPlease use the invoice number as the payment reference.",
            'next_invoice_number' => 1,
            'is_demo' => true,
        ]);
    }

    /**
     * @return list<Client>
     */
    private function createClients(User $user): array
    {
        $rows = [
            ['name' => 'Maria Santos', 'email' => 'maria.santos@example.com', 'company' => 'Bluebird Bakery', 'address' => "48 Maple Street\nSpringfield, EX 00001"],
            ['name' => 'Daniel Whitfield', 'email' => 'daniel.whitfield@example.com', 'company' => 'Pinecrest Legal', 'address' => "7 Harbor Road, Suite 12\nRiverton, EX 00002"],
            ['name' => 'Priya Nair', 'email' => 'priya.nair@example.com', 'company' => 'Lumen Analytics', 'address' => "220 Market Square\nLakeview, EX 00003"],
            ['name' => 'Tomas Lindqvist', 'email' => 'tomas.lindqvist@example.com', 'company' => 'Harbor Fitness Studio', 'address' => "15 Cedar Lane\nFairhaven, EX 00004"],
            ['name' => 'Hannah Brooks', 'email' => 'hannah.brooks@example.com', 'company' => 'Orchard Lane Books', 'address' => "93 Orchard Lane\nGreenfield, EX 00005"],
        ];

        $clients = [];

        foreach ($rows as $row) {
            $clients[] = Client::forceCreate($row + ['user_id' => $user->id]);
        }

        return $clients;
    }

    /**
     * @param  list<Client>  $clients
     */
    private function createInvoices(User $user, array $clients, InvoiceCalculator $calculator): void
    {
        $blueprints = $this->blueprints(CarbonImmutable::today());

        // Oldest first, so INV-0001 is the oldest invoice.
        usort($blueprints, fn(array $a, array $b) => $a['issue_date'] <=> $b['issue_date']);

        foreach ($blueprints as $index => $blueprint) {
            $client = $clients[$blueprint['client']];

            $items = array_map(fn(array $row) => [
                'description' => $row[0],
                'quantity' => $row[1],
                'unit_price' => $row[2],
            ], $blueprint['items']);

            $result = $calculator->calculate($items, $blueprint['discount'], $blueprint['tax']);

            $createdAt = $blueprint['issue_date']->setTime(9, 0)->toDateTimeString();
            $paidAt = $blueprint['paid_at']?->toDateTimeString();

            $invoice = Invoice::forceCreate([
                'user_id' => $user->id,
                'client_id' => $client->id,
                'number' => sprintf('INV-%04d', $index + 1),
                'issue_date' => $blueprint['issue_date']->toDateString(),
                'due_date' => $blueprint['due_date']->toDateString(),
                'status' => $blueprint['status'],
                'paid_at' => $paidAt,
                'discount_percent' => $blueprint['discount'],
                'tax_percent' => $blueprint['tax'],
                'subtotal' => $result['subtotal'],
                'discount_amount' => $result['discount_amount'],
                'tax_amount' => $result['tax_amount'],
                'total' => $result['total'],
                'notes' => null,
                // Copy of the client data (company name when there is one, otherwise the person's name).
                'bill_to_name' => $client->company ?: $client->name,
                'bill_to_email' => $client->email,
                'bill_to_address' => $client->address,
                // Copy of the business profile.
                'from_name' => $user->business_name ?: $user->name,
                'from_address' => $user->business_address,
                'payment_notes' => $user->payment_notes,
                'created_at' => $createdAt,
                'updated_at' => $paidAt ?? $createdAt,
            ]);

            foreach ($result['items'] as $line) {
                $invoice->items()->forceCreate([
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'line_total' => $line['line_total'],
                ]);
            }
        }

        $user->forceFill(['next_invoice_number' => count($blueprints) + 1])->save();
    }

    /**
     * 12 invoices: 6 paid (3 last month, 3 this month), 3 unpaid and not due yet
     * (one due today), and 3 overdue. Items are [description, quantity, unit price in cents].
     *
     * @return list<array<string, mixed>>
     */
    private function blueprints(CarbonImmutable $today): array
    {
        return [
            // Paid last month
            $this->paid(0, $this->paidLastMonth($today, 3), 21, 14, '0', '0', [
                ['Brand identity design', '1', 120000],
                ['Logo usage guidelines (PDF)', '1', 35000],
            ]),
            $this->paid(1, $this->paidLastMonth($today, 10), 25, 30, '0', '8.25', [
                ['Website redesign: homepage and layouts', '1', 280000],
                ['Responsive front-end development (hours)', '24', 6500],
                ['Content migration (hours)', '6.5', 5500],
            ]),
            $this->paid(2, $this->paidLastMonth($today, 18), 20, 14, '10', '0', [
                ['Monthly SEO audit', '1', 90000],
                ['Keyword research report', '1', 45000],
                ['On-page optimization (hours)', '8.5', 6000],
            ]),

            // Paid this month
            $this->paid(3, $this->paidThisMonth($today, 1), 16, 14, '0', '0', [
                ['Mobile app UI design (screens)', '12', 18000],
                ['Interactive prototype in Figma', '1', 40000],
            ]),
            $this->paid(4, $this->paidThisMonth($today, 3), 12, 14, '5', '0', [
                ['Landing page copywriting', '1', 60000],
                ['Revision rounds (hours)', '3.5', 4500],
            ]),
            $this->paid(0, $this->paidThisMonth($today, 6), 10, 14, '0', '8.25', [
                ['Website maintenance retainer', '1', 45000],
                ['Plugin updates and security review (hours)', '2', 7500],
            ]),

            // Unpaid, not due yet (the last one is due today, which is not overdue)
            $this->open(1, $today->addDays(21), 30, '0', '8.25', [
                ['Dashboard development, sprint 1 (hours)', '40', 7000],
                ['API integration (hours)', '16', 7500],
                ['Project management (hours)', '4', 5000],
            ]),
            $this->open(2, $today->addDays(9), 14, '0', '0', [
                ['Email newsletter template design', '2', 22000],
                ['Template coding (hours)', '5.5', 6000],
            ]),
            $this->open(3, $today, 14, '0', '0', [
                ['Product photo retouching (images)', '30', 1200],
            ]),

            // Overdue: unpaid and past the due date
            $this->open(4, $today->subDays(4), 14, '0', '8.25', [
                ['Annual website hosting and support', '1', 36000],
                ['Domain and SSL renewal', '1', 4500],
            ]),
            $this->open(0, $today->subDays(16), 14, '5', '0', [
                ['Social media graphics pack (posts)', '20', 2500],
                ['Campaign banner set', '3', 8000],
                ['Art direction (hours)', '2.5', 7500],
            ]),
            $this->open(2, $today->subDays(38), 30, '10', '0', [
                ['Brand strategy workshop', '1', 150000],
                ['Workshop summary report', '1', 50000],
                ['Follow-up consulting (hours)', '4', 9000],
                ['Stakeholder interviews (sessions)', '3', 12000],
            ]),
        ];
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int}>  $items
     * @return array<string, mixed>
     */
    private function paid(int $client, CarbonImmutable $paidAt, int $daysIssuedBeforePaid, int $termDays, string $discount, string $tax, array $items): array
    {
        $issueDate = $paidAt->startOfDay()->subDays($daysIssuedBeforePaid);

        return [
            'client' => $client,
            'status' => Invoice::STATUS_PAID,
            'paid_at' => $paidAt,
            'issue_date' => $issueDate,
            'due_date' => $issueDate->addDays($termDays),
            'discount' => $discount,
            'tax' => $tax,
            'items' => $items,
        ];
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int}>  $items
     * @return array<string, mixed>
     */
    private function open(int $client, CarbonImmutable $dueDate, int $termDays, string $discount, string $tax, array $items): array
    {
        return [
            'client' => $client,
            'status' => Invoice::STATUS_UNPAID,
            'paid_at' => null,
            'issue_date' => $dueDate->subDays($termDays),
            'due_date' => $dueDate,
            'discount' => $discount,
            'tax' => $tax,
            'items' => $items,
        ];
    }

    /**
     * A day in the previous month (day offset 3 = the 4th).
     */
    private function paidLastMonth(CarbonImmutable $today, int $dayOffset): CarbonImmutable
    {
        return $today->startOfMonth()->subMonthNoOverflow()->addDays($dayOffset)->setTime(14, 0);
    }

    /**
     * A day in the current month, never later than today even early in the month.
     */
    private function paidThisMonth(CarbonImmutable $today, int $dayOffset): CarbonImmutable
    {
        return $today->startOfMonth()->addDays(min($dayOffset, $today->day - 1))->setTime(9, 30);
    }
}

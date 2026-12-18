<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Creates and updates unpaid invoices, and moves them between unpaid and paid.
 *
 * Everything the browser sends about money is only input. The amounts are always
 * calculated here with InvoiceCalculator, in cents, and saved in one transaction.
 */
final class InvoiceService
{
    public function __construct(private readonly InvoiceCalculator $calculator) {}

    /**
     * @param  array<string, mixed>  $data  validated form data (strings)
     */
    public function create(User $user, array $data): Invoice
    {
        return DB::transaction(function () use ($user, $data): Invoice {
            // Lock the user's row so two requests cannot take the same number.
            $owner = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $number = $this->formatNumber((int) $owner->next_invoice_number);
            $owner->next_invoice_number = (int) $owner->next_invoice_number + 1;
            $owner->save();

            $client = $owner->clients()->findOrFail($data['client_id']);

            $invoice = $owner->invoices()->make($this->formFields($data));
            $invoice->forceFill(['number' => $number, 'status' => Invoice::STATUS_UNPAID]);

            $calculation = $this->fill($invoice, $owner, $client, $data);
            $this->saveItems($invoice, $calculation);

            return $invoice;
        });
    }

    /**
     * @param  array<string, mixed>  $data  validated form data (strings)
     */
    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data): Invoice {
            // Lock the invoice row, then read it again: it may have been paid a moment ago.
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== Invoice::STATUS_UNPAID) {
                throw new AuthorizationException('Paid invoices cannot be changed.');
            }

            $owner = User::query()->findOrFail($locked->user_id);
            $client = $owner->clients()->findOrFail($data['client_id']);

            $locked->fill($this->formFields($data));

            $calculation = $this->fill($locked, $owner, $client, $data);

            $locked->items()->delete();
            $this->saveItems($locked, $calculation);

            return $locked;
        });
    }

    /**
     * Unpaid -> paid, with the payment time set by the server.
     */
    public function markPaid(Invoice $invoice): Invoice
    {
        return $this->changeStatus(
            $invoice,
            from: Invoice::STATUS_UNPAID,
            to: Invoice::STATUS_PAID,
            paidAt: now(),
            message: 'This invoice is already paid.',
        );
    }

    /**
     * Paid -> unpaid, and the payment time is cleared. The invoice can be edited again.
     */
    public function markUnpaid(Invoice $invoice): Invoice
    {
        return $this->changeStatus(
            $invoice,
            from: Invoice::STATUS_PAID,
            to: Invoice::STATUS_UNPAID,
            paidAt: null,
            message: 'This invoice is not marked as paid.',
        );
    }

    /**
     * The row is locked and read again, so two requests at the same time cannot both
     * change the same invoice from the same status.
     */
    private function changeStatus(Invoice $invoice, string $from, string $to, mixed $paidAt, string $message): Invoice
    {
        return DB::transaction(function () use ($invoice, $from, $to, $paidAt, $message): Invoice {
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== $from) {
                throw new AuthorizationException($message);
            }

            $locked->forceFill(['status' => $to, 'paid_at' => $paidAt])->save();

            return $locked;
        });
    }

    /**
     * Number format: INV-0001. Four digits, or more when needed.
     */
    private function formatNumber(int $number): string
    {
        return sprintf('INV-%04d', $number);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function formFields(array $data): array
    {
        return [
            'client_id' => $data['client_id'],
            'issue_date' => $data['issue_date'],
            'due_date' => $data['due_date'],
            'discount_percent' => $this->percent($data['discount_percent'] ?? null),
            'tax_percent' => $this->percent($data['tax_percent'] ?? null),
            'notes' => $data['notes'] ?? null,
        ];
    }

    /**
     * An empty percent is 0.
     */
    private function percent(mixed $value): string
    {
        return ($value === null || $value === '') ? '0' : (string) $value;
    }

    /**
     * Calculates the amounts, copies the client and the business profile onto the
     * invoice (snapshot) and saves it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>  the calculation result (amounts in cents)
     */
    private function fill(Invoice $invoice, User $owner, Client $client, array $data): array
    {
        $lines = [];

        foreach (array_values($data['items']) as $item) {
            $lines[] = [
                'description' => (string) $item['description'],
                'quantity' => (string) $item['quantity'],
                'unit_price' => Money::parse((string) $item['unit_price']),
            ];
        }

        $calculation = $this->calculator->calculate(
            $lines,
            $this->percent($data['discount_percent'] ?? null),
            $this->percent($data['tax_percent'] ?? null),
        );

        $invoice->forceFill([
            'subtotal' => $calculation['subtotal'],
            'discount_amount' => $calculation['discount_amount'],
            'tax_amount' => $calculation['tax_amount'],
            'total' => $calculation['total'],

            // Snapshot of the client.
            'bill_to_name' => filled($client->company) ? $client->company : $client->name,
            'bill_to_email' => $client->email,
            'bill_to_address' => $client->address,

            // Snapshot of the business profile.
            'from_name' => $owner->displayName(),
            'from_address' => $owner->business_address,
            'payment_notes' => $owner->payment_notes,
        ]);

        $invoice->save();

        return $calculation;
    }

    /**
     * @param  array<string, mixed>  $calculation
     */
    private function saveItems(Invoice $invoice, array $calculation): void
    {
        foreach ($calculation['items'] as $line) {
            $item = new InvoiceItem([
                'description' => $line['description'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
            ]);
            $item->forceFill(['line_total' => $line['line_total']]);

            $invoice->items()->save($item);
        }
    }
}

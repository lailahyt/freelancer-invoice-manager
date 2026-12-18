<?php

namespace App\Http\Controllers;

use App\Http\Requests\Invoices\StoreInvoiceRequest;
use App\Http\Requests\Invoices\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Services\InvoicePdf;
use App\Services\InvoiceService;
use App\Support\DecimalText;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly InvoicePdf $pdfs,
    ) {}

    /**
     * Tabs of the invoice list. The key is the value of ?status=. "all" is the default.
     */
    public const STATUS_FILTERS = ['all', 'unpaid', 'overdue', 'paid'];

    /**
     * The logged-in user's invoices, newest first, 10 per page, filtered by ?status=.
     *
     * - unpaid: every unpaid invoice, including the overdue ones
     * - overdue: unpaid and the due date is before today
     * - paid: paid invoices
     * - anything else: all invoices
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', Invoice::class);

        $status = $this->statusFilter($request);
        $query = $request->user()->invoices();

        match ($status) {
            'unpaid' => $query->unpaid(),
            'overdue' => $query->overdue(),
            'paid' => $query->paid(),
            default => null,
        };

        // The filter stays in the pagination links.
        $filterQuery = $status === 'all' ? [] : ['status' => $status];

        $invoices = $query
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->appends($filterQuery);

        // After deleting the last invoice of a page, go back to the last page that still exists.
        if ($invoices->isEmpty() && $invoices->currentPage() > 1) {
            return redirect()->route('invoices.index', $filterQuery + ['page' => $invoices->lastPage()]);
        }

        return view('invoices.index', ['invoices' => $invoices, 'status' => $status]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Invoice::class);

        return view('invoices.create', [
            'clients' => $this->clientsOf($request),
            'invoice' => new Invoice([
                'issue_date' => today()->toDateString(),
                'due_date' => today()->addDays(14)->toDateString(),
                'discount_percent' => '0',
                'tax_percent' => '0',
            ]),
            'formItems' => [['description' => '', 'quantity' => '1', 'unit_price' => '']],
        ]);
    }

    /**
     * The invoice is built through the user's relation and InvoiceService. Totals,
     * status, number and user_id from the browser are never used.
     */
    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $invoice = $this->invoices->create($request->user(), $request->validated());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->number} created.");
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        return view('invoices.show', ['invoice' => $invoice->load('items')]);
    }

    /**
     * Downloads the invoice as a PDF named after its number (INV-0001.pdf).
     * Same rule as the details page: only the owner, and paid invoices too.
     */
    public function pdf(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        return $this->pdfs->download($invoice);
    }

    public function edit(Request $request, Invoice $invoice): View
    {
        Gate::authorize('update', $invoice);

        $invoice->load('items');

        return view('invoices.edit', [
            'clients' => $this->clientsOf($request),
            'invoice' => $invoice,
            'formItems' => $invoice->items->map(fn($item) => [
                'description' => $item->description,
                'quantity' => DecimalText::trim((string) $item->quantity),
                'unit_price' => Money::toDecimalString((int) $item->unit_price),
            ])->all(),
        ]);
    }

    /**
     * UpdateInvoiceRequest checks with InvoicePolicy that the invoice is the user's and unpaid.
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $invoice = $this->invoices->update($invoice, $request->validated());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->number} updated.");
    }

    /**
     * The number is not given back: next_invoice_number on the user only goes up.
     */
    public function destroy(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('delete', $invoice);

        $number = $invoice->number;
        $invoice->delete();

        return redirect()
            ->route('invoices.index')
            ->with('success', "Invoice {$number} deleted.");
    }

    /**
     * Unpaid -> paid. paid_at is set by the server.
     */
    public function markPaid(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('markPaid', $invoice);

        $invoice = $this->invoices->markPaid($invoice);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->number} marked as paid.")
            // Read by the badge animation in a later stage. Nothing animates yet.
            ->with('badge_updated', $invoice->id);
    }

    /**
     * Paid -> unpaid. paid_at is cleared and the invoice is unlocked.
     */
    public function markUnpaid(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('markUnpaid', $invoice);

        $invoice = $this->invoices->markUnpaid($invoice);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->number} marked as unpaid.")
            ->with('badge_updated', $invoice->id);
    }

    /**
     * The tab named in ?status=. An unknown value (or a list) means "all".
     */
    private function statusFilter(Request $request): string
    {
        $status = $request->query('status');

        return is_string($status) && in_array($status, self::STATUS_FILTERS, true) ? $status : 'all';
    }

    /**
     * Only the user's own clients can be chosen.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, \App\Models\Client>
     */
    private function clientsOf(Request $request)
    {
        return $request->user()->clients()->orderBy('name')->orderBy('id')->get();
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\Invoices\StoreInvoiceRequest;
use App\Http\Requests\Invoices\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Support\DecimalText;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoices) {}

    /**
     * The logged-in user's invoices, newest first, 10 per page.
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', Invoice::class);

        $invoices = $request->user()
            ->invoices()
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(10);

        // After deleting the last invoice of a page, go back to the last page that still exists.
        if ($invoices->isEmpty() && $invoices->currentPage() > 1) {
            return redirect()->route('invoices.index', ['page' => $invoices->lastPage()]);
        }

        return view('invoices.index', ['invoices' => $invoices]);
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
     * Only the user's own clients can be chosen.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, \App\Models\Client>
     */
    private function clientsOf(Request $request)
    {
        return $request->user()->clients()->orderBy('name')->orderBy('id')->get();
    }
}

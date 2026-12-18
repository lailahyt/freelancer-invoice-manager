<?php

namespace App\Http\Requests\Invoices;

use App\Models\Invoice;

class UpdateInvoiceRequest extends StoreInvoiceRequest
{
    /**
     * Same rules as creating an invoice. Only the owner may change it, and only while it is unpaid.
     */
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice instanceof Invoice
            && ($this->user()?->can('update', $invoice) ?? false);
    }
}

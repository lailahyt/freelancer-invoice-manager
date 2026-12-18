<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class InvoicePolicy
{
    /**
     * Every logged-in user has an invoice list. The list itself only contains their own invoices.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Only the owner can see an invoice (and its PDF later).
     */
    public function view(User $user, Invoice $invoice): bool
    {
        return $this->owns($user, $invoice);
    }

    /**
     * Only the owner can change an invoice, and only while it is unpaid.
     */
    public function update(User $user, Invoice $invoice): Response
    {
        if (! $this->owns($user, $invoice)) {
            return Response::deny();
        }

        return $this->isUnpaid($invoice)
            ? Response::allow()
            : Response::deny('Paid invoices cannot be changed.');
    }

    /**
     * Only the owner can delete an invoice, and only while it is unpaid.
     */
    public function delete(User $user, Invoice $invoice): Response
    {
        if (! $this->owns($user, $invoice)) {
            return Response::deny();
        }

        return $this->isUnpaid($invoice)
            ? Response::allow()
            : Response::deny('Paid invoices cannot be deleted.');
    }

    /**
     * Only the owner can mark an unpaid invoice as paid.
     */
    public function markPaid(User $user, Invoice $invoice): Response
    {
        if (! $this->owns($user, $invoice)) {
            return Response::deny();
        }

        return $this->isUnpaid($invoice)
            ? Response::allow()
            : Response::deny('This invoice is already paid.');
    }

    /**
     * Only the owner can bring a paid invoice back to unpaid. This is the way to unlock it.
     */
    public function markUnpaid(User $user, Invoice $invoice): Response
    {
        if (! $this->owns($user, $invoice)) {
            return Response::deny();
        }

        return $invoice->status === Invoice::STATUS_PAID
            ? Response::allow()
            : Response::deny('This invoice is not marked as paid.');
    }

    private function owns(User $user, Invoice $invoice): bool
    {
        return (int) $invoice->user_id === (int) $user->id;
    }

    private function isUnpaid(Invoice $invoice): bool
    {
        return $invoice->status === Invoice::STATUS_UNPAID;
    }
}

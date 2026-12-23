@extends('layouts.app')

@section('title', $invoice->number)

@section('content')
    @use('App\Support\DecimalText')
    @use('App\Support\Money')

    <div class="invoice-layout">
        <div class="invoice-main">
            <x-card>
                <div class="invoice-head">
                    <div class="invoice-head-title">
                        <h2 class="invoice-number h3">{{ $invoice->number }}</h2>
                        {{-- badge_updated is a flash value set by Mark as paid / unpaid. It plays the badge animation once. --}}
                        <x-status-badge :status="$invoice->display_status" :updated="(int) session('badge_updated') === $invoice->id" />
                    </div>

                    <div class="row-actions">
                        {{-- The one primary button of this page. --}}
                        <a href="{{ route('invoices.pdf', $invoice) }}" class="btn btn-primary" data-loading-link
                            data-loading-label="Preparing…">Download PDF</a>

                        {{-- Unpaid: Mark as paid. Paid: Mark as unpaid (with a confirmation), which unlocks the invoice. --}}
                        @can('markPaid', $invoice)
                            <form method="POST" action="{{ route('invoices.mark-paid', $invoice) }}" data-prevent-double-submit>
                                @csrf
                                <button type="submit" class="btn btn-outline-primary">Mark as paid</button>
                            </form>
                        @endcan
                        @can('markUnpaid', $invoice)
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                                data-bs-target="#mark-unpaid-invoice">Mark as unpaid</button>
                        @endcan
                        @can('update', $invoice)
                            <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-outline-primary">Edit</a>
                        @endcan
                        @can('delete', $invoice)
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                                data-bs-target="#delete-invoice">Delete</button>
                        @endcan
                    </div>
                </div>

                <dl class="invoice-dates">
                    <div>
                        <dt>Issue date</dt>
                        <dd>{{ $invoice->issue_date->format('M j, Y') }}</dd>
                    </div>
                    <div>
                        <dt>Due date</dt>
                        <dd>{{ $invoice->due_date->format('M j, Y') }}</dd>
                    </div>
                    @if ($invoice->paid_at)
                        <div>
                            <dt>Paid on</dt>
                            <dd>{{ $invoice->paid_at->format('M j, Y') }}</dd>
                        </div>
                    @endif
                </dl>

                {{-- From and Bill to come from the copy saved on the invoice, not from the live profile. --}}
                <div class="invoice-parties">
                    <div>
                        <h3 class="invoice-party-title">From</h3>
                        <p class="invoice-party-name">{{ $invoice->from_name }}</p>
                        @if ($invoice->from_address)
                            <p class="preserve-lines">{{ $invoice->from_address }}</p>
                        @endif
                    </div>
                    <div>
                        <h3 class="invoice-party-title">Bill to</h3>
                        <p class="invoice-party-name">{{ $invoice->bill_to_name }}</p>
                        @if ($invoice->bill_to_email)
                            <p>{{ $invoice->bill_to_email }}</p>
                        @endif
                        @if ($invoice->bill_to_address)
                            <p class="preserve-lines">{{ $invoice->bill_to_address }}</p>
                        @endif
                    </div>
                </div>
            </x-card>

            <x-card class="card-flush">
                <div class="table-responsive">
                    <table class="table data-table">
                        <thead>
                            <tr>
                                <th scope="col">Description</th>
                                <th scope="col" class="num">Qty</th>
                                <th scope="col" class="num">Unit price</th>
                                <th scope="col" class="num">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td>{{ $item->description }}</td>
                                    <td class="num">{{ DecimalText::trim((string) $item->quantity) }}</td>
                                    <td class="num">{{ Money::format((int) $item->unit_price) }}</td>
                                    <td class="num">{{ Money::format((int) $item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            @if ($invoice->notes)
                <x-card title="Notes">
                    <p class="preserve-lines invoice-text">{{ $invoice->notes }}</p>
                </x-card>
            @endif
        </div>

        <div class="invoice-side">
            <x-summary-card :subtotal="Money::format($invoice->subtotal)" :discount-percent="DecimalText::trim((string) $invoice->discount_percent)" :discount="Money::format($invoice->discount_amount)" :tax-percent="DecimalText::trim((string) $invoice->tax_percent)" :tax="Money::format($invoice->tax_amount)"
                :total="Money::format($invoice->total)" />

            @if ($invoice->payment_notes)
                <x-card title="Payment details">
                    <p class="preserve-lines invoice-text">{{ $invoice->payment_notes }}</p>
                </x-card>
            @endif
        </div>
    </div>

    @can('markUnpaid', $invoice)
        <div class="modal fade" id="mark-unpaid-invoice" tabindex="-1" aria-labelledby="mark-unpaid-invoice-title"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('invoices.mark-unpaid', $invoice) }}" data-prevent-double-submit>
                        @csrf

                        <div class="modal-header">
                            <h2 class="modal-title h3" id="mark-unpaid-invoice-title">Mark as unpaid?</h2>
                        </div>

                        <div class="modal-body">
                            <p><strong>{{ $invoice->number }}</strong> will be unpaid again and you can edit it.</p>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Mark as unpaid</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    @can('delete', $invoice)
        <div class="modal fade" id="delete-invoice" tabindex="-1" aria-labelledby="delete-invoice-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" data-prevent-double-submit>
                        @csrf
                        @method('DELETE')

                        <div class="modal-header">
                            <h2 class="modal-title h3" id="delete-invoice-title">Delete invoice?</h2>
                        </div>

                        <div class="modal-body">
                            <p>You are about to delete <strong>{{ $invoice->number }}</strong>. This cannot be undone.</p>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection

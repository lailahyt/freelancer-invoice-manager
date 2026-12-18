@use('App\Support\DecimalText')
@use('App\Support\Money')
<!DOCTYPE html>
<html lang="en">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>{{ $invoice->number }}</title>
    <style>
        @include('pdf._styles')
    </style>
</head>

<body>
    {{-- Business on the left, invoice number and dates on the right. From the copy saved on the invoice. --}}
    <table class="header">
        <tr>
            <td class="header-left">
                @if ($logo)
                    <img src="{{ $logo['src'] }}" width="{{ $logo['width'] }}" height="{{ $logo['height'] }}"
                        alt="" class="logo"><br>
                @endif
                <p class="business-name">{{ $invoice->from_name }}</p>
                @if ($invoice->from_address)
                    <div class="muted">@include('pdf._lines', ['text' => $invoice->from_address])</div>
                @endif
            </td>
            <td class="header-right right">
                <p class="doc-title">INVOICE</p>
                <table class="meta">
                    <tr>
                        <td class="label right">Invoice number</td>
                        <td class="value right">{{ $invoice->number }}</td>
                    </tr>
                    <tr>
                        <td class="label right">Issue date</td>
                        <td class="value right">{{ $invoice->issue_date->format('M j, Y') }}</td>
                    </tr>
                    <tr>
                        <td class="label right">Due date</td>
                        <td class="value right">{{ $invoice->due_date->format('M j, Y') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Client, from the copy saved on the invoice --}}
    <p class="section-label">Bill to</p>
    <p class="client-name">{{ $invoice->bill_to_name }}</p>
    @if ($invoice->bill_to_email)
        <div>{{ $invoice->bill_to_email }}</div>
    @endif
    @if ($invoice->bill_to_address)
        <div class="muted">@include('pdf._lines', ['text' => $invoice->bill_to_address])</div>
    @endif

    <table class="items">
        <thead>
            <tr>
                <th class="col-description">Description</th>
                <th class="col-quantity right">Qty</th>
                <th class="col-price right">Unit price</th>
                <th class="col-amount right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>@include('pdf._lines', ['text' => $item->description])</td>
                    <td class="right">{{ DecimalText::trim((string) $item->quantity) }}</td>
                    <td class="right">{{ Money::format((int) $item->unit_price) }}</td>
                    <td class="right">{{ Money::format((int) $item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- The same numbers as on the screen: they were calculated when the invoice was saved. --}}
    <table class="summary-wrap">
        <tr>
            <td class="summary-spacer"></td>
            <td>
                <table class="summary">
                    <tr>
                        <td>Subtotal</td>
                        <td class="right">{{ Money::format($invoice->subtotal) }}</td>
                    </tr>
                    <tr>
                        <td>Discount ({{ DecimalText::trim((string) $invoice->discount_percent) }}%)</td>
                        <td class="right">{{ Money::format($invoice->discount_amount) }}</td>
                    </tr>
                    <tr>
                        <td>Tax ({{ DecimalText::trim((string) $invoice->tax_percent) }}%)</td>
                        <td class="right">{{ Money::format($invoice->tax_amount) }}</td>
                    </tr>
                    <tr class="total">
                        <td>Total</td>
                        <td class="right">{{ Money::format($invoice->total) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($invoice->notes)
        <div class="text-block">
            <p class="section-label">Notes</p>
            <p>@include('pdf._lines', ['text' => $invoice->notes])</p>
        </div>
    @endif

    @if ($invoice->payment_notes)
        <div class="text-block">
            <p class="section-label">Payment details</p>
            <p>@include('pdf._lines', ['text' => $invoice->payment_notes])</p>
        </div>
    @endif
</body>

</html>

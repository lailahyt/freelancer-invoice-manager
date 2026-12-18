{{--
    Subtotal, discount, tax and total (docs/DESIGN.md: summary-card).
    In the invoice form the data-summary values are replaced by JavaScript as a preview;
    the server always calculates the real numbers again when the invoice is saved.
--}}
@props([
    'subtotal' => '$0.00',
    'discountPercent' => '0',
    'discount' => '$0.00',
    'taxPercent' => '0',
    'tax' => '$0.00',
    'total' => '$0.00',
])

<section {{ $attributes->class(['card', 'summary-card']) }} aria-labelledby="summary-heading">
    <div class="card-body">
        <h2 class="card-heading h3" id="summary-heading">Summary</h2>

        <dl class="summary-list">
            <div class="summary-row">
                <dt>Subtotal</dt>
                <dd data-summary="subtotal">{{ $subtotal }}</dd>
            </div>
            <div class="summary-row">
                <dt>Discount (<span data-summary="discount-percent">{{ $discountPercent }}</span>%)</dt>
                <dd data-summary="discount">{{ $discount }}</dd>
            </div>
            <div class="summary-row">
                <dt>Tax (<span data-summary="tax-percent">{{ $taxPercent }}</span>%)</dt>
                <dd data-summary="tax">{{ $tax }}</dd>
            </div>
            <div class="summary-row summary-total">
                <dt>Total</dt>
                <dd data-summary="total">{{ $total }}</dd>
            </div>
        </dl>
    </div>
</section>
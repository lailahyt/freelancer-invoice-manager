{{--
    One service row. Also used inside the <template> for new rows, where $index is __INDEX__.
    $item is an array with description, quantity and unit_price (text, as typed).
--}}
@php
    $descriptionError = $errors->first("items.$index.description");
    $quantityError = $errors->first("items.$index.quantity");
    $unitPriceError = $errors->first("items.$index.unit_price");
@endphp

<div class="item-row-shell" data-item-row>
    <div class="item-row-clip">
        <div class="item-row">
            <div class="field item-description">
                <label for="item-{{ $index }}-description" class="form-label">Description</label>
                <input type="text" id="item-{{ $index }}-description"
                    name="items[{{ $index }}][description]" value="{{ $item['description'] ?? '' }}"
                    maxlength="255" required autocomplete="off"
                    @if ($descriptionError) aria-invalid="true" aria-describedby="item-{{ $index }}-description-error" @endif
                    @class(['form-control', 'is-invalid' => $descriptionError !== ''])>
                @if ($descriptionError)
                    <p class="field-error" id="item-{{ $index }}-description-error" role="alert">
                        {{ $descriptionError }}</p>
                @endif
            </div>

            <div class="field">
                <label for="item-{{ $index }}-quantity" class="form-label">Quantity</label>
                <input type="number" id="item-{{ $index }}-quantity" name="items[{{ $index }}][quantity]"
                    value="{{ $item['quantity'] ?? '' }}" min="0.01" max="100000" step="0.01"
                    inputmode="decimal" required data-item-quantity
                    @if ($quantityError) aria-invalid="true" aria-describedby="item-{{ $index }}-quantity-error" @endif
                    @class(['form-control', 'is-invalid' => $quantityError !== ''])>
                @if ($quantityError)
                    <p class="field-error" id="item-{{ $index }}-quantity-error" role="alert">
                        {{ $quantityError }}</p>
                @endif
            </div>

            <div class="field">
                <label for="item-{{ $index }}-unit-price" class="form-label">Unit price ($)</label>
                <input type="number" id="item-{{ $index }}-unit-price"
                    name="items[{{ $index }}][unit_price]" value="{{ $item['unit_price'] ?? '' }}"
                    min="0" max="1000000" step="0.01" inputmode="decimal" required data-item-unit-price
                    @if ($unitPriceError) aria-invalid="true" aria-describedby="item-{{ $index }}-unit-price-error" @endif
                    @class(['form-control', 'is-invalid' => $unitPriceError !== ''])>
                @if ($unitPriceError)
                    <p class="field-error" id="item-{{ $index }}-unit-price-error" role="alert">
                        {{ $unitPriceError }}</p>
                @endif
            </div>

            <div class="field item-amount">
                <span class="form-label" id="item-{{ $index }}-amount-label">Amount</span>
                <output class="item-amount-value" aria-labelledby="item-{{ $index }}-amount-label"
                    data-item-total>$0.00</output>
            </div>

            <button type="button" class="btn btn-outline-primary item-remove" data-remove-item
                aria-label="Remove item">Remove</button>
        </div>
    </div>
</div>

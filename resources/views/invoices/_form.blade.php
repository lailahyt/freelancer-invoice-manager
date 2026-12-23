{{--
    Shared by the create and edit pages.
    $action, $method (POST or PUT), $invoice, $clients, $formItems (rows to show when there is no old input), $cancelUrl.
--}}
@use('App\Support\DecimalText')

@if ($clients->isEmpty())
    <x-card>
        <x-empty-state title="Add a client first" message="You need at least one client before you can create an invoice."
            action-label="Add client" :action-url="route('clients.create')" />
    </x-card>
@else
    @php
        // Old input (after a validation error) wins over the saved values.
        $rows = old('items');
        if (!is_array($rows) || $rows === []) {
            $rows = $formItems;
        }
        $rows = array_values($rows);

        $selectedClient = (string) old('client_id', $invoice->client_id);
        $discountValue =
            $invoice->discount_percent === null ? '' : DecimalText::trim((string) $invoice->discount_percent);
        $taxValue = $invoice->tax_percent === null ? '' : DecimalText::trim((string) $invoice->tax_percent);
    @endphp

    <form method="POST" action="{{ $action }}" class="invoice-layout" data-invoice-form data-max-items="50"
        data-prevent-double-submit>
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="invoice-main">
            <x-card title="Client and dates">
                <div class="invoice-fields">
                    <div class="field invoice-field-wide">
                        <label for="client_id" class="form-label">Client</label>
                        <select id="client_id" name="client_id" required @class(['form-select', 'is-invalid' => $errors->has('client_id')])
                            @if ($errors->has('client_id')) aria-invalid="true" aria-describedby="client_id-error" @endif>
                            <option value="">Choose a client</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected($selectedClient === (string) $client->id)>
                                    {{ $client->name }}@if ($client->company)
                                        ({{ $client->company }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('client_id')
                            <p class="field-error" id="client_id-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-field name="issue_date" label="Issue date" type="date" :value="$invoice->issue_date?->toDateString()" required />
                    <x-field name="due_date" label="Due date" type="date" :value="$invoice->due_date?->toDateString()" required />
                </div>
            </x-card>

            <x-card title="Services">
                @error('items')
                    <p class="field-error items-error" role="alert">{{ $message }}</p>
                @enderror

                <div class="items-list" data-items-list>
                    @foreach ($rows as $index => $item)
                        @include('invoices._item-row', [
                            'index' => $index,
                            'item' => is_array($item) ? $item : [],
                        ])
                    @endforeach
                </div>

                <div class="items-footer">
                    <button type="button" class="btn btn-outline-primary" data-add-item>Add item</button>
                </div>

                {{-- Blueprint for new rows. JavaScript replaces __INDEX__ with the next row number. --}}
                <template data-item-template>
                    @include('invoices._item-row', [
                        'index' => '__INDEX__',
                        'item' => ['description' => '', 'quantity' => '1', 'unit_price' => ''],
                    ])
                </template>
            </x-card>

            <x-card title="Discount, tax and notes">
                <div class="invoice-fields">
                    <x-field name="discount_percent" label="Discount (%)" type="number" :value="$discountValue"
                        min="0" max="100" step="0.01" inputmode="decimal"
                        help="Optional. Empty means 0." />
                    <x-field name="tax_percent" label="Tax (%)" type="number" :value="$taxValue" min="0"
                        max="100" step="0.01" inputmode="decimal" help="Optional. Empty means 0." />
                    <div class="invoice-field-wide">
                        <x-field name="notes" label="Notes" type="textarea" rows="3" :value="$invoice->notes"
                            maxlength="1000" help="Optional. Shown on the invoice." />
                    </div>
                </div>
            </x-card>
        </div>

        <div class="invoice-side">
            <x-summary-card />

            <p class="field-help invoice-preview-note">
                This total is a preview. The server calculates the final amounts when you save.
            </p>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" data-loading-label="Saving…">Save</button>
                <a href="{{ $cancelUrl }}" class="btn btn-outline-primary">Cancel</a>
            </div>
        </div>
    </form>
@endif

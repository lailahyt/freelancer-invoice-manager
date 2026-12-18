<?php

namespace App\Http\Requests\Invoices;

use App\Models\Invoice;
use App\Rules\DecimalAmount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Invoice::class) ?? false;
    }

    /**
     * Only these fields are accepted. user_id, number, status and every amount are not here
     * on purpose: the server decides them.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // The client must belong to the logged-in user.
            'client_id' => [
                'required',
                'integer',
                Rule::exists('clients', 'id')->where('user_id', $this->user()->id),
            ],
            'issue_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:issue_date'],

            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            // Quantity: more than 0, up to 100000.00
            'items.*.quantity' => ['required', new DecimalAmount(1, 10_000_000)],
            // Unit price in dollars: 0 or more, up to 1,000,000.00 (compared in cents)
            'items.*.unit_price' => ['required', new DecimalAmount(0, 100_000_000)],

            // Empty means 0. Between 0 and 100.00.
            'discount_percent' => ['nullable', new DecimalAmount(0, 10_000)],
            'tax_percent' => ['nullable', new DecimalAmount(0, 10_000)],

            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client_id' => 'client',
            'issue_date' => 'issue date',
            'due_date' => 'due date',
            'items.*.description' => 'description',
            'items.*.quantity' => 'quantity',
            'items.*.unit_price' => 'unit price',
            'discount_percent' => 'discount',
            'tax_percent' => 'tax',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Please choose a client.',
            'client_id.integer' => 'Please choose one of your clients.',
            'client_id.exists' => 'Please choose one of your clients.',
            'due_date.after_or_equal' => 'The due date cannot be before the issue date.',
            'items.required' => 'Add at least one item.',
            'items.min' => 'Add at least one item.',
            'items.max' => 'An invoice can have at most 50 items.',
        ];
    }

    /**
     * Keep only plain values, and number the item rows 0, 1, 2... again. Browsers can send
     * arrays where text is expected. This keeps such input out of the rules and out of the
     * old() values shown after a failed save.
     */
    protected function prepareForValidation(): void
    {
        $plain = static fn(mixed $value): ?string => is_scalar($value) ? (string) $value : null;

        $items = $this->input('items');
        $cleanItems = null;

        if (is_array($items)) {
            $cleanItems = [];

            foreach (array_values($items) as $item) {
                $item = is_array($item) ? $item : [];

                $cleanItems[] = [
                    'description' => $plain($item['description'] ?? null),
                    'quantity' => $plain($item['quantity'] ?? null),
                    'unit_price' => $plain($item['unit_price'] ?? null),
                ];
            }
        }

        $this->merge([
            'client_id' => $plain($this->input('client_id')),
            'issue_date' => $plain($this->input('issue_date')),
            'due_date' => $plain($this->input('due_date')),
            'discount_percent' => $plain($this->input('discount_percent')),
            'tax_percent' => $plain($this->input('tax_percent')),
            'notes' => $plain($this->input('notes')),
            'items' => $cleanItems,
        ]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PAID = 'paid';

    /**
     * Only the fields a user may type in the form.
     * user_id, number, status, paid_at, the bill_to_* / from_* copies and all
     * amounts (subtotal, discount_amount, tax_amount, total) are set by the server only.
     *
     * @var list<string>
     */
    protected $fillable = [
        'client_id',
        'issue_date',
        'due_date',
        'discount_percent',
        'tax_percent',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'discount_percent' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'tax_amount' => 'integer',
            'total' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * The status shown to the user: "paid", "unpaid", or "overdue".
     * Overdue = unpaid and the due date is before today (app timezone).
     * An invoice due today is not overdue yet.
     */
    protected function displayStatus(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->status === self::STATUS_PAID) {
                return 'paid';
            }

            if ($this->due_date !== null && $this->due_date->lt(today())) {
                return 'overdue';
            }

            return 'unpaid';
        });
    }

    public function scopePaid(Builder $query): void
    {
        $query->where('status', self::STATUS_PAID);
    }

    /**
     * All unpaid invoices, including the overdue ones.
     */
    public function scopeUnpaid(Builder $query): void
    {
        $query->where('status', self::STATUS_UNPAID);
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', self::STATUS_UNPAID)
            ->where('due_date', '<', today()->toDateString());
    }
}

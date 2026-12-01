<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreditNote extends Model
{
    protected $fillable = [
        'credit_note_no',
        'credit_note_year',
        'sequence',
        'credit_date',
        'invoice_id',
        'client_id',
        'reason',
        'selected_amount',
        'charge_amount',
        'total_amount',
        'refunded_amount',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'credit_date'     => 'date',
            'selected_amount' => 'decimal:2',
            'charge_amount'   => 'decimal:2',
            'total_amount'    => 'decimal:2',
            'refunded_amount' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(CreditNoteItem::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Credit granted but not yet handed back to the customer. */
    public function getUnrefundedAmountAttribute(): float
    {
        return round(max(0, (float) $this->total_amount - (float) $this->refunded_amount), 2);
    }
}

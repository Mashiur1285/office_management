<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CreditNoteItem extends Model
{
    protected $fillable = [
        'credit_note_id',
        'invoice_item_id',
        'source_type',
        'source_id',
        'description',
        'line_amount',
        'charge_amount',
        'credit_amount',
    ];

    protected function casts(): array
    {
        return [
            'line_amount'   => 'decimal:2',
            'charge_amount' => 'decimal:2',
            'credit_amount' => 'decimal:2',
        ];
    }

    public function creditNote(): BelongsTo
    {
        return $this->belongsTo(CreditNote::class);
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    /** The booking this credit gives back. */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}

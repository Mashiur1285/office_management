<?php

namespace App\Models\Concerns;

use App\Models\Agent;
use App\Models\Client;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

/**
 * Shared behaviour for every sellable service module (visa, hotel, transport,
 * tour package, other services). Keeps reference numbering, money maths,
 * payment roll-up and the common relations in one place so each module only
 * has to describe what makes it different.
 */
trait ServiceBooking
{
    public static function bootServiceBooking(): void
    {
        static::creating(function (self $model) {
            $model->booking_ref = $model->booking_ref ?: static::nextBookingRef();
            $model->created_by ??= Auth::id();
        });

        static::saving(function (self $model) {
            $model->recalculateMoney();
        });

        static::saved(function (self $model) {
            $model->syncPaymentStatus();
        });
    }

    /**
     * Per-module prefix, e.g. "VSA" -> VSA-2026-0001.
     */
    abstract public static function refPrefix(): string;

    public static function nextBookingRef(): string
    {
        $prefix = static::refPrefix();
        $year   = now()->format('Y');

        $last = static::withoutGlobalScopes()
            ->where('booking_ref', 'like', "{$prefix}-{$year}-%")
            ->orderByDesc('id')
            ->value('booking_ref');

        $sequence = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

        return sprintf('%s-%s-%04d', $prefix, $year, $sequence);
    }

    /**
     * Net receivable from the customer. Modules that price by a unit rate
     * (rooms x nights, vehicles x days, per pax) override deriveSellingPrice().
     */
    public function recalculateMoney(): void
    {
        $this->deriveSellingPrice();

        $this->total_amount = round(
            (float) $this->selling_price
            + (float) $this->service_charge
            + (float) $this->additional_charge
            - (float) $this->discount,
            2
        );
    }

    /**
     * Hook for rate-driven modules. Flat-priced modules keep the entered value.
     */
    protected function deriveSellingPrice(): void
    {
        // no-op by default
    }

    public function syncPaymentStatus(): void
    {
        $paid  = $this->total_paid_amount;
        $total = (float) $this->total_amount;

        $status = match (true) {
            (float) $this->refund_amount > 0 && $paid <= 0 => 'refunded',
            $paid <= 0                                     => 'unpaid',
            $paid + 0.01 < $total                          => 'partial',
            default                                        => 'paid',
        };

        if ($this->payment_status !== $status) {
            static::withoutEvents(fn () => $this->newQuery()
                ->whereKey($this->getKey())
                ->update(['payment_status' => $status]));

            $this->setAttribute('payment_status', $status);
            $this->syncOriginalAttribute('payment_status');
        }
    }

    /* ------------------------------------------------------------------ */
    /* Relations                                                           */
    /* ------------------------------------------------------------------ */

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /* ------------------------------------------------------------------ */
    /* Derived money                                                       */
    /* ------------------------------------------------------------------ */

    public function getTotalPaidAmountAttribute(): float
    {
        $payments = $this->relationLoaded('payments')
            ? $this->payments
            : $this->payments()->get();

        $received = (float) $payments->where('type', 'payment')->sum('amount');
        $returned = (float) $payments->where('type', 'refund')->sum('amount');

        return round($received - $returned, 2);
    }

    public function getDueAmountAttribute(): float
    {
        return round(max(0, (float) $this->total_amount - $this->total_paid_amount), 2);
    }

    /**
     * What the agency actually earns: selling side minus what we paid the
     * supplier and minus whatever the referrer takes.
     */
    public function getGrossProfitAttribute(): float
    {
        return round(
            (float) $this->total_amount
            - (float) $this->purchase_price
            - (float) $this->referrer_commission,
            2
        );
    }

    public function getTotalAmountBdtAttribute(): float
    {
        return round((float) $this->total_amount * (float) ($this->exchange_rate ?: 1), 2);
    }

    public function getGrossProfitBdtAttribute(): float
    {
        return round($this->gross_profit * (float) ($this->exchange_rate ?: 1), 2);
    }

    /* ------------------------------------------------------------------ */
    /* Attachments                                                         */
    /* ------------------------------------------------------------------ */

    /**
     * @return array<int, string>
     */
    public function attachmentPaths(): array
    {
        return array_values(array_filter($this->attachment_paths ?? []));
    }

    /* ------------------------------------------------------------------ */
    /* Scopes                                                              */
    /* ------------------------------------------------------------------ */

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            foreach (static::searchableColumns() as $column) {
                $q->orWhere($column, 'like', "%{$term}%");
            }
        });
    }

    /**
     * @return array<int, string>
     */
    abstract public static function searchableColumns(): array;
}

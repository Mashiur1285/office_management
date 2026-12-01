<?php

namespace App\Services;

use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * What the agency owes the airlines, hotels and agents it buys from.
 *
 * Cost of sales says what a booking cost; this says how much of that has
 * actually been handed over, and therefore what is still payable.
 */
class SupplierLedger
{
    /** @return array{cost: float, paid: float, payable: float} */
    public function balanceFor(Model $booking): array
    {
        $cost = round((float) ($booking->{$this->costFieldFor($booking)} ?? 0), 2);

        $paid = round((float) SupplierPayment::query()
            ->where('payable_type', $booking->getMorphClass())
            ->where('payable_id', $booking->getKey())
            ->sum('amount'), 2);

        return [
            'cost'    => $cost,
            'paid'    => $paid,
            'payable' => round(max(0, $cost - $paid), 2),
        ];
    }

    /**
     * Every booking the agency still owes money on.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function openBookings(?string $module = null, ?string $supplier = null): Collection
    {
        $rows = collect();

        foreach (ClientAccountSummary::CATEGORIES as $key => $category) {
            if ($module && $module !== $key) {
                continue;
            }

            $modelClass = $category['model'];
            $morph      = (new $modelClass)->getMorphClass();

            $records = $modelClass::query()->with('client:id,name')->get();

            $paidByBooking = SupplierPayment::query()
                ->where('payable_type', $morph)
                ->whereIn('payable_id', $records->modelKeys())
                ->groupBy('payable_id')
                ->selectRaw('payable_id, SUM(amount) as paid')
                ->pluck('paid', 'payable_id');

            foreach ($records as $record) {
                $cost = round((float) ($record->{$category['cost']} ?? 0), 2);

                // Nothing was bought, or the booking is off.
                if ($cost <= 0 || $record->status === 'cancelled') {
                    continue;
                }

                $paid    = round((float) ($paidByBooking[$record->getKey()] ?? 0), 2);
                $payable = round(max(0, $cost - $paid), 2);
                $name    = trim((string) ($record->supplier_name ?? '')) ?: 'Unassigned supplier';

                if ($supplier && $supplier !== $name) {
                    continue;
                }

                $rows->push([
                    'key'            => $key,
                    'id'             => $record->getKey(),
                    'module_label'   => $category['label'],
                    'icon'           => $category['icon'],
                    'supplier_name'  => $name,
                    'client_name'    => $record->client?->name,
                    'booking_ref'    => app(ClientAccountSummary::class)->bookingRef($record, $key),
                    'detail'         => app(ClientAccountSummary::class)->recordDetail($record, $key),
                    'cost_amount'    => $cost,
                    'paid_amount'    => $paid,
                    'payable_amount' => $payable,
                    'is_settled'     => $payable <= 0.01,
                    'show_url'       => '/' . $category['slug'] . '/' . $record->getKey(),
                ]);
            }
        }

        return $rows->sortByDesc('payable_amount')->values();
    }

    /**
     * The same bookings rolled up per supplier — the figure to act on.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function bySupplier(Collection $bookings): Collection
    {
        return $bookings
            ->groupBy('supplier_name')
            ->map(fn (Collection $rows, string $name) => [
                'supplier_name'  => $name,
                'booking_count'  => $rows->count(),
                'cost_amount'    => round((float) $rows->sum('cost_amount'), 2),
                'paid_amount'    => round((float) $rows->sum('paid_amount'), 2),
                'payable_amount' => round((float) $rows->sum('payable_amount'), 2),
            ])
            ->sortByDesc('payable_amount')
            ->values();
    }

    /** Air tickets keep their cost in a column of their own. */
    private function costFieldFor(Model $booking): string
    {
        foreach (ClientAccountSummary::CATEGORIES as $category) {
            if ($booking instanceof $category['model']) {
                return $category['cost'];
            }
        }

        return 'purchase_price';
    }
}

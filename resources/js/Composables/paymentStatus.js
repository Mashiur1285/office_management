/**
 * Payment state of a booking, for a status badge.
 * Counts only money already received — never what is typed in the Pay box.
 */
export function paymentStatus({ due, paid, refunded = false, priced = true }) {
    if (refunded && due <= 0) {
        return { label: 'Refunded', class: 'bg-gray-100 text-gray-700' };
    }

    if (due > 0) {
        return paid > 0
            ? { label: 'Partial Due', class: 'bg-amber-100 text-amber-800' }
            : { label: 'Due', class: 'bg-rose-100 text-rose-700' };
    }

    if (paid > 0) {
        return { label: 'Paid', class: 'bg-emerald-100 text-emerald-700' };
    }

    return priced
        ? { label: 'No Due', class: 'bg-gray-100 text-gray-600' }
        : { label: 'Not Priced', class: 'bg-gray-100 text-gray-600' };
}

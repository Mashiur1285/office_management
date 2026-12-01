/**
 * Helpers shared by every service module form (visa, hotel, transport, tour,
 * other services). Keeps the common sourcing / referral / pricing / workflow
 * fields in one place so the module forms only describe what is unique.
 */

/**
 * Laravel serialises date casts as full ISO timestamps; <input type="date">
 * only accepts YYYY-MM-DD.
 */
export function toDateInput(value) {
    if (! value) return '';
    if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)) return value;

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';

    return date.toISOString().slice(0, 10);
}

export function today() {
    return new Date().toISOString().slice(0, 10);
}

/** Numeric field default that keeps 0 instead of an empty string. */
export function num(value, fallback = 0) {
    return value === null || value === undefined || value === '' ? fallback : Number(value);
}

/**
 * The field block that ServiceFormShell (sourcing + referral + pricing +
 * workflow + attachments) reads and writes.
 */
export function serviceDefaults(record, { defaultStatus = 'inquiry', supplierPayment = true } = {}) {
    const base = {
        client_id:      record?.client_id ?? null,
        agent_id:       record?.agent_id ?? null,
        supplier_name:  record?.supplier_name ?? '',
        supplier_phone: record?.supplier_phone ?? '',
        contact_type:   record?.contact_type ?? 'self',

        referrer_name:                record?.referrer_name ?? '',
        referrer_phone:               record?.referrer_phone ?? '',
        referrer_commission:          num(record?.referrer_commission),
        referrer_commission_status:   record?.referrer_commission_status ?? 'pending',
        referrer_disbursement_method: record?.referrer_disbursement_method ?? '',
        referrer_paid_at:             toDateInput(record?.referrer_paid_at),

        currency:          record?.currency ?? 'BDT',
        exchange_rate:     num(record?.exchange_rate, 1),
        service_charge:    num(record?.service_charge),
        additional_charge: num(record?.additional_charge),
        discount:          num(record?.discount),
        refund_amount:     num(record?.refund_amount),
        refund_status:     record?.refund_status ?? '',

        status: record?.status ?? defaultStatus,
        notes:  record?.notes ?? '',

        attachments:         [],
        removed_attachments: [],
    };

    if (supplierPayment) {
        base.paid_to_supplier = record?.paid_to_supplier ?? false;
        base.supplier_paid_at = toDateInput(record?.supplier_paid_at);
    }

    return base;
}

/** Rows helper for repeatable sub-tables (passengers, travellers, itinerary). */
export function repeatable(record, key, blank) {
    const rows = record?.[key];
    if (! Array.isArray(rows) || rows.length === 0) return [];

    return rows.map((row) => ({ ...blank, ...row }));
}

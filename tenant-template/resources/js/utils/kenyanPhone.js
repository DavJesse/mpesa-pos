/**
 * Normalize Kenyan Safaricom/Airtel numbers (07xx, 01xx, 7xx, 1xx, +254xx, 254xx)
 * to canonical 12-digit 254XXXXXXXXX format.
 */
export function normalizeKenyanPhone(raw) {
    let cleaned = String(raw ?? '').replace(/\D+/g, '');
    if (!cleaned) {
        return null;
    }

    if (cleaned.length === 10 && cleaned.startsWith('0')) {
        cleaned = `254${cleaned.slice(1)}`;
    } else if (
        cleaned.length === 9 &&
        (cleaned.startsWith('7') || cleaned.startsWith('1'))
    ) {
        cleaned = `254${cleaned}`;
    }

    return /^254[17]\d{8}$/.test(cleaned) ? cleaned : null;
}

export function isValidKenyanPhone(raw) {
    return Boolean(normalizeKenyanPhone(raw));
}

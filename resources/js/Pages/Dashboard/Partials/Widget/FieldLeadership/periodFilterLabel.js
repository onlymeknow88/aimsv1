const FULL_MONTHS = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const SHORT_MONTHS = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
];

function parseNumericList(value) {
    if (Array.isArray(value)) {
        return value.map(Number).filter((n) => Number.isInteger(n) && n > 0);
    }
    if (typeof value === 'string' && value.trim() !== '') {
        return value.split(',').map((s) => Number(s.trim())).filter((n) => Number.isInteger(n) && n > 0);
    }
    return [];
}

/**
 * Format active dashboard filter (years & months) into a concise Indonesian period label.
 *
 * @param {Object} filters - { years, months }
 * @returns {string}
 */
export function formatFilterPeriodLabel(filters = {}) {
    const years = [...new Set(parseNumericList(filters.years))].sort((a, b) => a - b);
    const months = [...new Set(parseNumericList(filters.months))]
        .filter((m) => m >= 1 && m <= 12)
        .sort((a, b) => a - b);

    const yearLabel = years.join(', ');

    if (months.length === 0) {
        return yearLabel ? `Tahun ${yearLabel}` : '';
    }

    if (months.length >= 12) {
        return yearLabel ? `Semua Bulan ${yearLabel}` : 'Semua Bulan';
    }

    const useFullMonth = months.length === 1 && years.length <= 1;
    const monthNames = months.map((m) => (useFullMonth ? FULL_MONTHS[m - 1] : SHORT_MONTHS[m - 1]));
    const monthLabel = monthNames.join(', ');

    return yearLabel ? `${monthLabel} ${yearLabel}` : monthLabel;
}

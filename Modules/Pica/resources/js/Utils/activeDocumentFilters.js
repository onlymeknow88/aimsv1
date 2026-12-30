/**
 * Utilitas pembangun parameter query dan pengecekan status filter aktif
 * untuk halaman Active Document dan Export Excel PICA.
 */

/**
 * Membangun parameter query API / export dari state filter Active Document.
 */
export function buildActiveDocumentQueryParams(filters = {}) {
    const cleanDeptIds = Array.isArray(filters.departmentIds)
        ? filters.departmentIds.map((id) => String(id).trim()).filter(Boolean)
        : [];

    return {
        search:          filters.search || undefined,
        status:          filters.status || undefined,
        source:          filters.source || undefined,
        type:            filters.type || undefined,
        month:           filters.month || undefined,
        year:            filters.year || undefined,
        date_from:       filters.dateFrom || undefined,
        date_to:         filters.dateTo || undefined,
        target_from:     filters.targetFrom || undefined,
        target_to:       filters.targetTo || undefined,
        settlement_from: filters.settlementFrom || undefined,
        settlement_to:   filters.settlementTo || undefined,
        location_id:     filters.locationId || undefined,
        department_ids:  cleanDeptIds.length > 0 ? cleanDeptIds.join(',') : undefined,
    };
}

/**
 * Menentukan apakah terdapat minimal satu filter yang aktif.
 */
export function hasActiveDocumentFilters(filters = {}) {
    return Boolean(
        filters.search ||
        filters.status ||
        filters.source ||
        filters.type ||
        filters.month ||
        filters.year ||
        filters.dateFrom ||
        filters.dateTo ||
        filters.locationId ||
        (Array.isArray(filters.departmentIds) && filters.departmentIds.length > 0)
    );
}

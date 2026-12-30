/**
 * Utilitas pembangun opsi dropdown pengguna (Auditor, PJA, KTT/PJO) pada modul PICA
 * tanpa menampilkan alamat email.
 */

function formatUserNameWithCompany(user) {
    if (!user?.name) return '';
    return user.company_name ? `${user.name} (${user.company_name})` : user.name;
}

/**
 * Membangun opsi Auditor terdaftar yang difilter sesuai perusahaan atau AMI, tanpa email.
 */
export function buildAuditorOptions(users = [], companyId = '', amiCompanyId = null) {
    return (users || [])
        .filter((u) => {
            if (!companyId) return true;
            return (
                u.company_id === companyId ||
                (amiCompanyId && u.company_id === amiCompanyId) ||
                (u.company_name &&
                    (u.company_name.toLowerCase().includes('demomining') ||
                        u.company_name.toLowerCase().includes('ami')))
            );
        })
        .map((u) => ({
            id: u.id,
            name: formatUserNameWithCompany(u),
        }));
}

/**
 * Memformat label chip/badge auditor terpilih tanpa menampilkan email.
 */
export function formatAuditorBadgeLabel(auditorValue, users = []) {
    const user = (users || []).find((u) => u.id === auditorValue);
    return user ? formatUserNameWithCompany(user) : auditorValue;
}

function mapPjaOption(manager) {
    return {
        id: manager.id,
        name: `${manager.user.name} (PJA)${manager.area_name ? ` — ${manager.area_name}` : ''}`,
    };
}

/**
 * Membangun opsi PJA sesuai lokasi/departemen aktif, tanpa email.
 */
export function buildPjaOptions(
    managers = [],
    locationId = '',
    departmentId = '',
    locationList = [],
    currentPjaId = ''
) {
    const validManagers = (managers || []).filter((m) => m.user);
    const activeDeptId =
        departmentId ||
        (locationId ? (locationList || []).find((l) => l.id === locationId)?.department_id : null);

    let list = [];
    if (locationId || activeDeptId) {
        const matchingLoc = locationId
            ? validManagers.filter((m) => m.location_ids?.includes(locationId))
            : [];
        const otherInDept = validManagers.filter((m) => {
            const inLoc = locationId && m.location_ids?.includes(locationId);
            if (inLoc) return false;
            return activeDeptId && (m.department_ids || []).includes(activeDeptId);
        });

        list = [...matchingLoc.map(mapPjaOption), ...otherInDept.map(mapPjaOption)];
    }

    if (list.length === 0) {
        list = validManagers.map(mapPjaOption);
    }

    if (currentPjaId && !list.some((item) => item.id === currentPjaId)) {
        list.unshift({
            id: currentPjaId,
            name: 'PJA Terpilih',
        });
    }

    return list;
}

/**
 * Membangun opsi KTT/PJO untuk modul PICA tanpa email.
 */
export function buildPjoOptions(users = [], currentPjoId = '') {
    const list = (users || []).map((u) => ({
        id: u.id,
        name: `${u.name} (${u.company_name || 'KTT/PJO'})`,
    }));

    if (currentPjoId && !list.some((item) => item.id === currentPjoId)) {
        list.unshift({
            id: currentPjoId,
            name: 'KTT/PJO Terpilih',
        });
    }

    return list;
}

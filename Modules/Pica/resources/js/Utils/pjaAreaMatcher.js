/**
 * Utilitas Pemeriksa Kesesuaian Lokasi dan PJA (Area Manager).
 * Diadaptasi dari standar alur modul FieldLeadership.
 */

/**
 * Memeriksa apakah lokasi kerja sesuai dengan area yang diampu oleh PJA terpilih.
 *
 * @param {string|number|null} locationId
 * @param {string|number|null} pjaId
 * @param {Array} managers - Daftar data area manager dari master data
 * @returns {boolean|null} true jika sesuai, false jika tidak sesuai (salah area), null jika salah satu belum dipilih
 */
export function checkAreaSuitability(locationId, pjaId, managers = []) {
    if (!locationId || !pjaId) return null;

    const targetPjaId = String(pjaId).trim();
    const targetLocId = String(locationId).trim();

    const mgr = (managers || []).find(m => String(m.id).trim() === targetPjaId);
    if (!mgr) return false;

    let locIds = [];
    if (Array.isArray(mgr.location_ids)) {
        locIds = mgr.location_ids.map(id => String(id).trim());
    } else if (typeof mgr.location_ids === 'string') {
        locIds = mgr.location_ids.split(',').map(s => s.trim());
    }

    return locIds.includes(targetLocId);
}

/**
 * Menyelesaikan auto-select PJA saat lokasi dipilih.
 * Mengikuti prinsip FieldLeadership:
 * HANYA mengisi PJA jika PJA saat ini masih kosong.
 * Jika PJA sudah terisi (dipilih user atau sebelumnya sudah ada), TIDAK BOLEH menimpa pilihan tersebut.
 *
 * @param {string|number|null} locationId
 * @param {string|number|null} currentPjaId
 * @param {Array} managers
 * @returns {string|number|null}
 */
export function resolveMatchingPja(locationId, currentPjaId, managers = []) {
    if (currentPjaId) {
        return currentPjaId;
    }

    if (!locationId || !managers || !managers.length) {
        return null;
    }

    const targetLoc = String(locationId).trim();
    const matchingMgr = managers.find(m => {
        let locIds = [];
        if (Array.isArray(m.location_ids)) {
            locIds = m.location_ids.map(id => String(id).trim());
        } else if (typeof m.location_ids === 'string') {
            locIds = m.location_ids.split(',').map(s => s.trim());
        }
        return locIds.includes(targetLoc);
    });

    return matchingMgr ? matchingMgr.id : null;
}

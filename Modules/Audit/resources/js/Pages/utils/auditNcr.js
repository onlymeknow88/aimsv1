// Helper murni (tanpa JSX) untuk logika status & NCR audit.
//
// Dipakai: FixPlan, NonConformance/Index, NonConformance/Detail,
// Criteria/Detail. Satu sumber kebenaran agar select option, Summernote,
// dan daftar NCR konsisten — diuji via auditNcr.test.js (node --test).

// Data lama menyimpan status lowercase ("non confirmance") — petakan ke
// kanonis agar select tampil benar dan seksi NCR tidak hilang.
export const canonStatus = (s) => {
    const m = {
        confirmance: 'Confirmance',
        'non confirmance': 'Non Confirmance',
        'non relation': 'Non Relation',
    };
    const k = (s ?? '').toLowerCase().trim();
    return m[k] ?? (s ?? '');
};

// Relasi NCR dibaca dari snake_case (Eloquent) dengan fallback camelCase.
export const ncrOf = (s) => s?.non_confirmance ?? s?.nonConfirmance ?? null;

export const statusOf = (s) => (s?.status ?? '').toLowerCase();

// Baris NCR lama yang statusnya sudah dibalik ke Confirmance/Non Relation
// jangan ikut tampil (datanya tetap tersimpan, tidak dihapus).
export const isNcr = (s) => {
    const st = statusOf(s);
    return st === 'non confirmance'
        || (!!ncrOf(s) && st !== 'confirmance' && st !== 'non relation');
};

// Kumpulkan NCR dari semua kedalaman (anak/cucu sub-kriteria ikut tampil).
// Mengembalikan node + `ncr` ter-normalisasi ({} bila hanya berstatus NCR).
export const collectNcr = (nodes) => {
    const out = [];
    (nodes ?? []).forEach((s) => {
        if (isNcr(s)) out.push({ ...s, ncr: ncrOf(s) ?? {} });
        out.push(...collectNcr(s?.children ?? []));
    });
    return out;
};

// Cari satu NCR (termasuk di anak/cucu) beserta judul sub-kriterianya.
export const findNcr = (criteria, ncrId) => {
    let found = null;
    const visit = (nodes) => {
        (nodes ?? []).forEach((s) => {
            const ncr = ncrOf(s);
            if (!found && ncr?.id === ncrId) {
                found = { ...ncr, subTitle: s.title };
            }
            visit(s?.children ?? []);
        });
    };
    (criteria ?? []).forEach((c) => visit(c?.sub_criteria ?? []));
    return found;
};

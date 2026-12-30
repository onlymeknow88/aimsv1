import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import {
    canonStatus,
    ncrOf,
    statusOf,
    isNcr,
    collectNcr,
    findNcr,
} from './auditNcr.js';

// Kontrak tampilan yang dipakai FixPlan, Ketidaksesuaian, dan Detail:
// - status legacy lowercase harus diperlakukan sama dengan kanonis
//   (select option tidak boleh blank, seksi NCR tidak boleh hilang)
// - relasi NCR dibaca dari snake_case maupun camelCase
// - NCR di anak/cucu sub-kriteria harus ikut terkumpul
// - NCR lama yang statusnya dibalik tidak tampil tapi tidak hilang

describe('canonStatus', () => {
    it('memetakan lowercase ke kanonis', () => {
        assert.equal(canonStatus('non confirmance'), 'Non Confirmance');
        assert.equal(canonStatus('confirmance'), 'Confirmance');
        assert.equal(canonStatus('non relation'), 'Non Relation');
    });

    it('memangkas spasi dan abaikan kapital', () => {
        assert.equal(canonStatus('  NON CONFIRMANCE '), 'Non Confirmance');
    });

    it('melewatkan nilai kosong dan tak dikenal apa adanya', () => {
        assert.equal(canonStatus(''), '');
        assert.equal(canonStatus(null), '');
        assert.equal(canonStatus(undefined), '');
        assert.equal(canonStatus('STATUS_NGACO'), 'STATUS_NGACO');
    });
});

describe('ncrOf', () => {
    it('membaca snake_case', () => {
        assert.deepEqual(ncrOf({ non_confirmance: { id: 'a' } }), { id: 'a' });
    });

    it('membaca camelCase sebagai fallback', () => {
        assert.deepEqual(ncrOf({ nonConfirmance: { id: 'b' } }), { id: 'b' });
    });

    it('mengutamakan snake_case dan null bila tidak ada', () => {
        assert.deepEqual(ncrOf({ non_confirmance: { id: 'a' }, nonConfirmance: { id: 'b' } }), { id: 'a' });
        assert.equal(ncrOf({ status: 'Non Confirmance' }), null);
        assert.equal(ncrOf(null), null);
    });
});

describe('isNcr', () => {
    it('true untuk status NCR lowercase (data legacy)', () => {
        assert.equal(isNcr({ status: 'non confirmance' }), true);
    });

    it('true untuk status NCR kanonis tanpa baris relasi', () => {
        assert.equal(isNcr({ status: 'Non Confirmance', non_confirmance: null }), true);
    });

    it('true untuk relasi NCR + status legacy', () => {
        assert.equal(isNcr({ status: 'non confirmance', non_confirmance: { id: 'x' } }), true);
    });

    it('false untuk relasi NCR yang statusnya dibalik', () => {
        assert.equal(isNcr({ status: 'Confirmance', non_confirmance: { id: 'x' } }), false);
        assert.equal(isNcr({ status: 'Non Relation', non_confirmance: { id: 'x' } }), false);
    });

    it('false untuk baris biasa', () => {
        assert.equal(isNcr({ status: 'Confirmance' }), false);
        assert.equal(isNcr({ status: '' }), false);
        assert.equal(isNcr({}), false);
    });
});

describe('collectNcr', () => {
    const payload = [
        {
            id: 'c1',
            sub_criteria: [
                { id: 's1', title: 'I.1', status: 'Confirmance', non_confirmance: null, children: [] },
                { id: 's2', title: 'I.2', status: 'non confirmance', non_confirmance: { id: 'n2', non_confirmance_number: 'NCR-001' }, children: [] },
                {
                    id: 's3', title: 'II.2', status: '', non_confirmance: null,
                    children: [
                        { id: 's31', title: 'II.2.1', status: 'Non Confirmance', non_confirmance: null, children: [] },
                        {
                            id: 's32', title: 'II.2.2', status: '', non_confirmance: null,
                            children: [
                                { id: 's321', title: 'II.2.2.1', status: 'CONFIRMANCE'.toLowerCase().replace('confirmance', 'non confirmance'), non_confirmance: { id: 'n321' }, children: [] },
                            ],
                        },
                    ],
                },
                { id: 's4', title: 'I.3', status: 'Confirmance', non_confirmance: { id: 'stale' }, children: [] },
            ],
        },
    ];

    it('mengumpulkan NCR top-level, anak, dan cucu', () => {
        const ids = collectNcr(payload[0].sub_criteria).map((s) => s.id);
        assert.deepEqual(ids, ['s2', 's31', 's321']);
    });

    it('menyertakan ncr ter-normalisasi ({} bila hanya status)', () => {
        const rows = collectNcr(payload[0].sub_criteria);
        assert.deepEqual(rows[0].ncr, { id: 'n2', non_confirmance_number: 'NCR-001' });
        assert.deepEqual(rows[1].ncr, {});
    });

    it('mengembalikan array kosong untuk payload kosong', () => {
        assert.deepEqual(collectNcr([]), []);
        assert.deepEqual(collectNcr(null), []);
    });
});

describe('findNcr', () => {
    const criteria = [
        {
            id: 'c1',
            sub_criteria: [
                {
                    id: 's1', title: 'Induk', non_confirmance: null,
                    children: [{ id: 's11', title: 'Anak', non_confirmance: { id: 'n11', non_confirmance_number: 'NCR-009' }, children: [] }],
                },
            ],
        },
    ];

    it('menemukan NCR di anak beserta judul sub', () => {
        assert.deepEqual(findNcr(criteria, 'n11'), {
            id: 'n11', non_confirmance_number: 'NCR-009', subTitle: 'Anak',
        });
    });

    it('null bila tidak ketemu', () => {
        assert.equal(findNcr(criteria, 'tidak-ada'), null);
        assert.equal(findNcr([], 'n11'), null);
    });
});

describe('statusOf', () => {
    it('selalu lowercase aman-null', () => {
        assert.equal(statusOf({ status: 'Non Confirmance' }), 'non confirmance');
        assert.equal(statusOf({}), '');
        assert.equal(statusOf(null), '');
    });
});

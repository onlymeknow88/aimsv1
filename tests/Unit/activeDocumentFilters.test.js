import test from 'node:test';
import assert from 'node:assert/strict';
import {
    buildActiveDocumentQueryParams,
    hasActiveDocumentFilters,
} from '../../Modules/Pica/resources/js/Utils/activeDocumentFilters.js';

test('activeDocumentFilters suite', async (t) => {
    await t.test('buildActiveDocumentQueryParams serializes location_id and comma-joined department_ids', () => {
        const params = buildActiveDocumentQueryParams({
            search: 'FL001',
            status: 'Open',
            source: 'Field Leadership',
            type: '',
            month: '12',
            year: '2026',
            dateFrom: '2026-12-01',
            dateTo: '2026-12-10',
            locationId: 'loc-1',
            departmentIds: ['dept-a', 'dept-b'],
        });

        assert.equal(params.location_id, 'loc-1');
        assert.equal(params.department_ids, 'dept-a,dept-b');
        assert.equal(params.type, undefined);
    });

    await t.test('buildActiveDocumentQueryParams omits location_id and department_ids when empty', () => {
        const params = buildActiveDocumentQueryParams({
            locationId: '',
            departmentIds: [],
        });

        assert.equal(params.location_id, undefined);
        assert.equal(params.department_ids, undefined);
    });

    await t.test('hasActiveDocumentFilters detects locationId and non-empty departmentIds', () => {
        assert.equal(hasActiveDocumentFilters({}), false);
        assert.equal(hasActiveDocumentFilters({ locationId: 'loc-1', departmentIds: [] }), true);
        assert.equal(hasActiveDocumentFilters({ locationId: '', departmentIds: ['dept-a'] }), true);
    });
});

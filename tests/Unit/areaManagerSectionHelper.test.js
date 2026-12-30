import test from 'node:test';
import assert from 'node:assert/strict';
import {
    formatAreaManagerLabel,
    getAvailableAreaManagers,
    getEditableManagerLocations,
    getLocationOtherSections,
    getSectionAreaLocationList,
    mergeManagerLocationsOnSave,
    syncAreaManagerIdsOnLocationChange,
} from '../../resources/js/Pages/Admin/Section/Utils/areaManagerSectionHelper.js';

const sampleManagers = [
    {
        id: 'mgr-1',
        user_id: 'usr-1',
        user: { name: 'Romli Burham Safrudin', email: 'romli@example.com' },
        area_locations: [
            { id: 'loc-a', name: 'Land Clearing' },
            { id: 'loc-b', name: 'Disposal' },
        ],
    },
    {
        id: 'mgr-2',
        user_id: 'usr-2',
        user: { name: 'Thedy Senjaya', email: 'thedy@example.com' },
        area_locations: [
            { id: 'loc-b', name: 'Disposal' },
            { id: 'loc-c', name: 'Workshop PT BMC' },
            { id: 'loc-d', name: 'Office SIS' },
        ],
    },
    {
        id: 'mgr-3',
        user_id: 'usr-3',
        user: { name: 'Manager Kosong', email: 'kosong@example.com' },
        area_locations: [],
    },
];

test('getAvailableAreaManagers', async (t) => {
    await t.test('returns empty array when no area locations are checked', () => {
        assert.deepEqual(getAvailableAreaManagers(sampleManagers, []), []);
    });

    await t.test('returns only managers that have at least one checked area location', () => {
        const result = getAvailableAreaManagers(sampleManagers, ['loc-a']);
        assert.deepEqual(result.map((m) => m.id), ['mgr-1']);
    });

    await t.test('returns all matching managers when multiple locations are checked', () => {
        const result = getAvailableAreaManagers(sampleManagers, ['loc-b']);
        assert.deepEqual(result.map((m) => m.id), ['mgr-1', 'mgr-2']);
    });
});

test('syncAreaManagerIdsOnLocationChange', async (t) => {
    await t.test('auto-checks managers belonging to newly checked area locations without duplicating', () => {
        const result = syncAreaManagerIdsOnLocationChange(
            sampleManagers,
            ['loc-a'],
            ['loc-a', 'loc-b'],
            ['mgr-1']
        );
        assert.deepEqual(result, ['mgr-1', 'mgr-2']);
    });

    await t.test('unchecks managers that no longer have any checked location while keeping ones that still match', () => {
        const result = syncAreaManagerIdsOnLocationChange(
            sampleManagers,
            ['loc-a', 'loc-b'],
            ['loc-a'],
            ['mgr-1', 'mgr-2']
        );
        assert.deepEqual(result, ['mgr-1']);
    });

    await t.test('returns empty array when all locations are unchecked', () => {
        const result = syncAreaManagerIdsOnLocationChange(
            sampleManagers,
            ['loc-a'],
            [],
            ['mgr-1']
        );
        assert.deepEqual(result, []);
    });
});

test('formatAreaManagerLabel', async (t) => {
    await t.test('shows only locations checked in the current section instead of all manager locations', () => {
        const label = formatAreaManagerLabel(sampleManagers[1], ['loc-c']);
        assert.equal(label, 'Thedy Senjaya (Workshop PT BMC)');
    });

    await t.test('truncates when matching locations exceed maxShown', () => {
        const manyLocManager = {
            id: 'mgr-many',
            user: { name: 'Andi' },
            area_locations: [
                { id: '1', name: 'Loc 1' },
                { id: '2', name: 'Loc 2' },
                { id: '3', name: 'Loc 3' },
                { id: '4', name: 'Loc 4' },
            ],
        };
        const label = formatAreaManagerLabel(manyLocManager, ['1', '2', '3', '4'], 2);
        assert.equal(label, 'Andi (Loc 1, Loc 2, +2 lainnya)');
    });

    await t.test('falls back to tidak ada lokasi when manager has no locations', () => {
        const label = formatAreaManagerLabel(sampleManagers[2], ['loc-a']);
        assert.equal(label, 'Manager Kosong (tidak ada lokasi)');
    });
});

test('editing area manager preserves out-of-section locations', async (t) => {
    await t.test('getEditableManagerLocations returns only locations belonging to current section', () => {
        const editable = getEditableManagerLocations(sampleManagers[1], ['loc-b', 'loc-c']);
        assert.deepEqual(editable, ['loc-b', 'loc-c']);
    });

    await t.test('mergeManagerLocationsOnSave preserves locations outside current section while applying section edits', () => {
        // sampleManagers[1] has ['loc-b', 'loc-c', 'loc-d']; current section has ['loc-b', 'loc-c']
        // User unchecks 'loc-b' and keeps 'loc-c' -> 'loc-d' (from another section) must be preserved
        const merged = mergeManagerLocationsOnSave(sampleManagers[1], ['loc-c'], ['loc-b', 'loc-c']);
        assert.deepEqual(merged, ['loc-d', 'loc-c']);
    });
});

test('getSectionAreaLocationList', async (t) => {
    const locations = [
        { id: 'l-z', name: 'Zeta Hauling', department_id: 'dept-1', sections: [{ id: 'sec-1', name: 'HAULING', department_id: 'dept-1' }] },
        { id: 'l-a', name: 'Alpha Hauling', department_id: 'dept-1', sections: [{ id: 'sec-1', name: 'HAULING', department_id: 'dept-1' }] },
        { id: 'l-other-sec', name: 'Beta MIA', department_id: 'dept-1', sections: [{ id: 'sec-2', name: 'MIA', department_id: 'dept-1' }] },
        { id: 'l-unassigned-dept1', name: 'Camp Baru', department_id: 'dept-1', sections: [] },
        { id: 'l-orphan-other-dept', name: 'Project Area Supporting Facilities', department_id: 'dept-2', sections: [] },
    ];

    await t.test('hides other-department orphans and hides same-department other-section locations by default while sorting checked first', () => {
        const res = getSectionAreaLocationList({
            areaLocations: locations,
            departmentId: 'dept-1',
            selectedLocationIds: ['l-z', 'l-a'],
            editSectionId: 'sec-1',
            showOtherSectionLocations: false,
        });

        assert.deepEqual(res.items.map((l) => l.id), ['l-a', 'l-z', 'l-unassigned-dept1']);
        assert.equal(res.otherSectionLocationsCount, 1);
    });

    await t.test('includes same-department other-section locations when toggle is enabled', () => {
        const res = getSectionAreaLocationList({
            areaLocations: locations,
            departmentId: 'dept-1',
            selectedLocationIds: ['l-z'],
            editSectionId: 'sec-1',
            showOtherSectionLocations: true,
        });

        assert.deepEqual(res.items.map((l) => l.id), ['l-z', 'l-a', 'l-unassigned-dept1', 'l-other-sec']);
        assert.equal(res.otherSectionLocationsCount, 1);
        assert.deepEqual(getLocationOtherSections(locations[2], 'sec-1').map((s) => s.name), ['MIA']);
    });

    await t.test('keeps unchecked location visible in unassigned group when editing current section', () => {
        const res = getSectionAreaLocationList({
            areaLocations: locations,
            departmentId: 'dept-1',
            selectedLocationIds: ['l-z'],
            editSectionId: 'sec-1',
            showOtherSectionLocations: false,
        });

        assert.deepEqual(res.items.map((l) => l.id), ['l-z', 'l-a', 'l-unassigned-dept1']);
    });
});

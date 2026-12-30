import test from 'node:test';
import assert from 'node:assert/strict';
import { checkAreaSuitability, resolveMatchingPja } from '../../Modules/Pica/resources/js/Utils/pjaAreaMatcher.js';

test('pjaAreaMatcher suite', async (t) => {
    const sampleManagers = [
        {
            id: 'pja-guntur',
            user_id: 'user-guntur',
            user: { name: 'Guntur Pasaribu' },
            location_ids: ['loc-kontainer-reward', 'loc-gudang-reward'],
            location_id: 'loc-kontainer-reward',
        },
        {
            id: 'pja-rusman',
            user_id: 'user-rusman',
            user: { name: 'Rusman Achmad' },
            location_ids: ['loc-ert-station', 'loc-ert-913-haju'],
            location_id: 'loc-ert-station',
        },
    ];

    await t.test('checkAreaSuitability returns true when location belongs to PJA', () => {
        const result = checkAreaSuitability('loc-kontainer-reward', 'pja-guntur', sampleManagers);
        assert.equal(result, true);
    });

    await t.test('checkAreaSuitability returns false when location does NOT belong to PJA (salah area)', () => {
        // Kasus screenshot user: Rusman Achmad dipilih untuk area Kontainer Reward
        const result = checkAreaSuitability('loc-kontainer-reward', 'pja-rusman', sampleManagers);
        assert.equal(result, false);
    });

    await t.test('checkAreaSuitability returns null when location or pja is empty', () => {
        assert.equal(checkAreaSuitability('', 'pja-rusman', sampleManagers), null);
        assert.equal(checkAreaSuitability('loc-kontainer-reward', '', sampleManagers), null);
        assert.equal(checkAreaSuitability(null, null, sampleManagers), null);
    });

    await t.test('checkAreaSuitability handles numeric vs string ID safely', () => {
        const managersWithNumeric = [
            { id: 10, location_ids: [100, '200'] },
        ];
        assert.equal(checkAreaSuitability('100', '10', managersWithNumeric), true);
        assert.equal(checkAreaSuitability(200, 10, managersWithNumeric), true);
        assert.equal(checkAreaSuitability('300', '10', managersWithNumeric), false);
    });

    await t.test('resolveMatchingPja auto-selects PJA only if currentPjaId is empty', () => {
        const autoSelected = resolveMatchingPja('loc-kontainer-reward', '', sampleManagers);
        assert.equal(autoSelected, 'pja-guntur');

        const autoSelectedNull = resolveMatchingPja('loc-kontainer-reward', null, sampleManagers);
        assert.equal(autoSelectedNull, 'pja-guntur');
    });

    await t.test('resolveMatchingPja preserves existing currentPjaId without overwriting', () => {
        // Jika user sudah memilih Rusman Achmad, perubahan lokasi tidak boleh menimpa pilihan user
        const preserved = resolveMatchingPja('loc-kontainer-reward', 'pja-rusman', sampleManagers);
        assert.equal(preserved, 'pja-rusman');
    });

    await t.test('resolveMatchingPja returns null if no manager covers the location and currentPjaId is empty', () => {
        const result = resolveMatchingPja('loc-unknown', '', sampleManagers);
        assert.equal(result, null);
    });
});

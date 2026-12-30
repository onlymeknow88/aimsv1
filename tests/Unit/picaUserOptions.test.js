import test from 'node:test';
import assert from 'node:assert/strict';
import {
    buildAuditorOptions,
    formatAuditorBadgeLabel,
    buildPjaOptions,
    buildPjoOptions,
} from '../../Modules/Pica/resources/js/Utils/picaUserOptions.js';

test('picaUserOptions suite', async (t) => {
    const sampleUsers = [
        {
            id: 'u-1',
            name: 'Andreas Sujono',
            email: 'demo.user78@example.com',
            company_id: 'comp-ami',
            company_name: 'DemoMining Minerals Indonesia',
        },
        {
            id: 'u-2',
            name: 'Budi Santoso',
            email: 'demo.user79@example.com',
            company_id: 'comp-vendor',
            company_name: '',
        },
        {
            id: 'u-3',
            name: 'Citra Lestari',
            email: 'demo.user80@example.com',
            company_id: 'comp-other',
            company_name: 'PT Other',
        },
    ];

    await t.test('buildAuditorOptions removes email property and never embeds email in label', () => {
        const opts = buildAuditorOptions(sampleUsers, '', 'comp-ami');

        assert.equal(opts.length, 3);
        for (const opt of opts) {
            assert.equal('email' in opt, false);
            assert.equal(opt.name.includes('@'), false);
        }
        assert.equal(opts[0].name, 'Andreas Sujono (DemoMining Minerals Indonesia)');
        assert.equal(opts[1].name, 'Budi Santoso');
    });

    await t.test('buildAuditorOptions filters by selected company or AMI', () => {
        const opts = buildAuditorOptions(sampleUsers, 'comp-vendor', 'comp-ami');
        assert.deepEqual(opts.map((o) => o.id), ['u-1', 'u-2']);
    });

    await t.test('formatAuditorBadgeLabel omits email even when company_name is empty', () => {
        assert.equal(
            formatAuditorBadgeLabel('u-1', sampleUsers),
            'Andreas Sujono (DemoMining Minerals Indonesia)'
        );
        assert.equal(formatAuditorBadgeLabel('u-2', sampleUsers), 'Budi Santoso');
        assert.equal(formatAuditorBadgeLabel('Manual Auditor', sampleUsers), 'Manual Auditor');
    });

    await t.test('buildPjaOptions omits email property and preserves area label', () => {
        const managers = [
            {
                id: 'pja-1',
                user: { name: 'Rusman Achmad', email: 'demo.user81@example.com' },
                area_name: 'Pit North',
                location_ids: ['loc-1'],
                department_ids: ['dept-1'],
            },
        ];

        const opts = buildPjaOptions(managers, 'loc-1', 'dept-1', [], '');
        assert.equal(opts.length, 1);
        assert.equal('email' in opts[0], false);
        assert.equal(opts[0].name, 'Rusman Achmad (PJA) — Pit North');
    });

    await t.test('buildPjoOptions omits email property and never falls back to email', () => {
        const opts = buildPjoOptions(sampleUsers, '');
        assert.equal(opts.length, 3);
        for (const opt of opts) {
            assert.equal('email' in opt, false);
            assert.equal(opt.name.includes('@'), false);
        }
        assert.equal(opts[0].name, 'Andreas Sujono (DemoMining Minerals Indonesia)');
        assert.equal(opts[1].name, 'Budi Santoso (KTT/PJO)');
    });

    await t.test('buildPjaOptions and buildPjoOptions include fallback entry for missing selected id', () => {
        const pjaOpts = buildPjaOptions([], '', '', [], 'pja-missing');
        assert.deepEqual(pjaOpts, [{ id: 'pja-missing', name: 'PJA Terpilih' }]);

        const pjoOpts = buildPjoOptions([], 'pjo-missing');
        assert.deepEqual(pjoOpts, [{ id: 'pjo-missing', name: 'KTT/PJO Terpilih' }]);
    });
});

import test from 'node:test';
import assert from 'node:assert/strict';
import { formatFilterPeriodLabel } from '../../resources/js/Pages/Dashboard/Partials/Widget/FieldLeadership/periodFilterLabel.js';

test('formatFilterPeriodLabel suite', async (t) => {
    await t.test('formats single month and single year with full month name', () => {
        assert.equal(
            formatFilterPeriodLabel({ years: [2026], months: [12] }),
            'Desember 2026'
        );
    });

    await t.test('formats multiple months and single year with short month names', () => {
        assert.equal(
            formatFilterPeriodLabel({ years: [2026], months: [11, 12] }),
            'Nov, Des 2026'
        );
    });

    await t.test('formats all 12 months as Semua Bulan', () => {
        assert.equal(
            formatFilterPeriodLabel({ years: [2026], months: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12] }),
            'Semua Bulan 2026'
        );
    });

    await t.test('formats multiple years concisely with short month name', () => {
        assert.equal(
            formatFilterPeriodLabel({ years: [2025, 2026], months: [12] }),
            'Des 2025, 2026'
        );
    });

    await t.test('accepts comma-separated string filters', () => {
        assert.equal(
            formatFilterPeriodLabel({ years: '2026', months: '11,12' }),
            'Nov, Des 2026'
        );
    });

    await t.test('formats year-only when months is empty', () => {
        assert.equal(
            formatFilterPeriodLabel({ years: [2026], months: [] }),
            'Tahun 2026'
        );
    });
});

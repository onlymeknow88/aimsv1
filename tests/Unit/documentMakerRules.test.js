import test from 'node:test';
import assert from 'node:assert/strict';
import {
    isPolicyMode,
    canSelectModuleOption,
    isDepartmentEmployeesPjMode,
    getPjFetchParams,
    validateMakerForm,
    mapTaxonomyOption,
    isOptionDisabled,
} from '../../Modules/DocumentSystem/resources/js/Pages/Maker/Utils/makerFormRules.js';

test('documentMakerRules suite', async (t) => {
    await t.test('isPolicyMode detects module with has_document_number === false or non-6 index', () => {
        assert.equal(isPolicyMode({ id: '1', index: '1', name: 'Kebijakan', has_document_number: false }), true);
        assert.equal(isPolicyMode({ id: '8', index: '8', name: 'Dokumen Perusahaan', has_document_number: true }), true);
        assert.equal(isPolicyMode({ id: '6', index: '6', name: 'Documentation', has_document_number: true }), false);
        assert.equal(isPolicyMode(null), false);
    });

    await t.test('canSelectModuleOption restricts non-6 modules to DC-IMS / direct-publish users', () => {
        const mod6 = { id: '6', index: '6', name: 'Documentation', has_document_number: true };
        const mod8 = { id: '8', index: '8', name: 'Dokumen Perusahaan', has_document_number: false };

        assert.equal(canSelectModuleOption(mod6, false), true);
        assert.equal(canSelectModuleOption(mod8, false), false);
        assert.equal(canSelectModuleOption(mod8, true), true);
    });

    await t.test('isDepartmentEmployeesPjMode detects category pj_source === department_employees', () => {
        assert.equal(isDepartmentEmployeesPjMode({ id: 'c1', pj_source: 'department_employees' }), true);
        assert.equal(isDepartmentEmployeesPjMode({ id: 'c2', pj_source: 'default' }), false);
        assert.equal(isDepartmentEmployeesPjMode(null), false);
    });

    await t.test('getPjFetchParams resolves KTT for policy, department employees for TMP, and business process otherwise', () => {
        assert.deepEqual(
            getPjFetchParams({ isPolicy: true, isDeptEmployeesPj: false, company: 'comp-1', businessProcess: 'bp-1', department: 'dept-1', category: 'cat-1' }),
            { mode: 'ktt', company_id: 'comp-1' }
        );

        assert.deepEqual(
            getPjFetchParams({ isPolicy: false, isDeptEmployeesPj: true, company: 'comp-1', businessProcess: 'bp-1', department: 'dept-1', category: 'cat-tmp' }),
            { mode: 'department_employees', category_id: 'cat-tmp', department_id: 'dept-1' }
        );

        assert.deepEqual(
            getPjFetchParams({ isPolicy: false, isDeptEmployeesPj: false, company: 'comp-1', businessProcess: 'bp-1', department: 'dept-1', category: 'cat-1' }),
            { department_id: 'bp-1' }
        );

        assert.equal(
            getPjFetchParams({ isPolicy: true, isDeptEmployeesPj: false, company: '', businessProcess: 'bp-1', department: 'dept-1', category: 'cat-1' }),
            null
        );
    });

    await t.test('validateMakerForm skips business_process_id and document_level in policy mode and requires files for publish', () => {
        const policyErrors = validateMakerForm({
            isPolicy: true,
            company: 'comp-1',
            businessProcess: '',
            department: 'dept-1',
            uploadType: 'document',
            documentLevel: '',
            title: 'Kebijakan K3',
            docCreated: '2026-12-14',
            filesCount: 0,
            existingAttachmentsCount: 0,
            saveType: 'publish',
        });

        assert.equal(policyErrors.business_process_id, undefined);
        assert.equal(policyErrors.document_level, undefined);
        assert.ok(Array.isArray(policyErrors.files));

        const validPolicyErrors = validateMakerForm({
            isPolicy: true,
            company: 'comp-1',
            businessProcess: '',
            department: 'dept-1',
            uploadType: 'document',
            documentLevel: '',
            title: 'Kebijakan K3',
            docCreated: '2026-12-14',
            filesCount: 1,
            existingAttachmentsCount: 0,
            saveType: 'publish',
        });

        assert.deepEqual(validPolicyErrors, {});
    });

    await t.test('mapTaxonomyOption marks inactive items as disabled while keeping them visible', () => {
        const activeOpt = mapTaxonomyOption({ id: 'm1', index: '1', name: 'Kebijakan', has_document_number: false, is_active: true });
        const inactiveOpt = mapTaxonomyOption({ id: 'm4', index: '4', name: 'Implementasi', has_document_number: true, is_active: false });

        assert.equal(activeOpt.disabled, false);
        assert.equal(isOptionDisabled(activeOpt), false);

        assert.equal(inactiveOpt.name, '4. Implementasi');
        assert.equal(inactiveOpt.disabled, true);
        assert.equal(isOptionDisabled(inactiveOpt), true);
    });
});

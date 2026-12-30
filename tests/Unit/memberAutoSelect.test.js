import test from 'node:test';
import assert from 'node:assert/strict';
import { resolveInitialMembers } from '../../Modules/FieldLeadership/resources/js/Utils/memberAutoSelect.js';

test('resolveInitialMembers suite', async (t) => {
    const emptyMembers = [{ type: '', employee_id: '' }];
    const userMember = { type: 'Internal', employee_id: 'emp-123' };

    await t.test('auto-selects currentUserMember on create when first row is empty', () => {
        const result = resolveInitialMembers({
            isEdit: false,
            currentMembers: emptyMembers,
            currentUserMember: userMember,
        });
        assert.deepEqual(result, [{ type: 'Internal', employee_id: 'emp-123' }]);
    });

    await t.test('does not overwrite members on edit', () => {
        const existing = [{ type: 'Contractor', employee_id: 'emp-999' }];
        const result = resolveInitialMembers({
            isEdit: true,
            currentMembers: existing,
            currentUserMember: userMember,
        });
        assert.deepEqual(result, existing);
    });

    await t.test('does not overwrite if user already filled or modified members on create', () => {
        const userEdited = [{ type: 'Contractor', employee_id: '' }];
        const result = resolveInitialMembers({
            isEdit: false,
            currentMembers: userEdited,
            currentUserMember: userMember,
        });
        assert.deepEqual(result, userEdited);
    });

    await t.test('keeps empty row when currentUserMember is null', () => {
        const result = resolveInitialMembers({
            isEdit: false,
            currentMembers: emptyMembers,
            currentUserMember: null,
        });
        assert.deepEqual(result, emptyMembers);
    });
});

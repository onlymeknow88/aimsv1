/**
 * Resolves the initial `members` list for the Field Leadership observation form.
 *
 * On create, if the user has not yet modified the default single empty row and
 * `currentUserMember` is available, pre-selects the logged-in user in row 0.
 *
 * @param {{
 *   isEdit: boolean,
 *   currentMembers: Array<{ type: string, employee_id: string }>,
 *   currentUserMember: { type: string, employee_id: string } | null
 * }} params
 * @returns {Array<{ type: string, employee_id: string }>}
 */
export function resolveInitialMembers({ isEdit, currentMembers, currentUserMember }) {
    if (isEdit || !currentUserMember?.type || !currentUserMember?.employee_id) {
        return currentMembers;
    }

    const isDefaultEmpty =
        Array.isArray(currentMembers) &&
        currentMembers.length === 1 &&
        !currentMembers[0]?.type &&
        !currentMembers[0]?.employee_id;

    if (!isDefaultEmpty) {
        return currentMembers;
    }

    return [{ type: currentUserMember.type, employee_id: currentUserMember.employee_id }];
}

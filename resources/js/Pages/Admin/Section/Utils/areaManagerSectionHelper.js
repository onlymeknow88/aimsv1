export function getManagerLocationIds(manager) {
    return (manager?.area_locations || []).map((location) => location.id);
}

export function getAvailableAreaManagers(areaManagers = [], selectedLocationIds = []) {
    if (!Array.isArray(selectedLocationIds) || selectedLocationIds.length === 0) {
        return [];
    }

    const selectedSet = new Set(selectedLocationIds);
    return areaManagers.filter((manager) =>
        getManagerLocationIds(manager).some((id) => selectedSet.has(id))
    );
}

export function syncAreaManagerIdsOnLocationChange(
    areaManagers = [],
    prevLocationIds = [],
    nextLocationIds = [],
    currentManagerIds = []
) {
    const prevSet = new Set(prevLocationIds || []);
    const nextSet = new Set(nextLocationIds || []);
    const addedLocationIds = (nextLocationIds || []).filter((id) => !prevSet.has(id));

    const validExistingIds = (currentManagerIds || []).filter((managerId) => {
        const manager = areaManagers.find((item) => item.id === managerId);
        return manager && getManagerLocationIds(manager).some((locId) => nextSet.has(locId));
    });

    if (addedLocationIds.length === 0) {
        return validExistingIds;
    }

    const addedSet = new Set(addedLocationIds);
    const autoAddedManagerIds = areaManagers
        .filter((manager) => getManagerLocationIds(manager).some((locId) => addedSet.has(locId)))
        .map((manager) => manager.id);

    return Array.from(new Set([...validExistingIds, ...autoAddedManagerIds]));
}

export function formatAreaManagerLabel(manager, selectedLocationIds = [], maxShown = 3) {
    const name = manager?.user?.name || manager?.user?.email || 'Manager tanpa user';
    const allLocations = manager?.area_locations || [];
    const hasSelectedFilter = Array.isArray(selectedLocationIds) && selectedLocationIds.length > 0;
    const selectedSet = hasSelectedFilter ? new Set(selectedLocationIds) : null;

    const visibleLocations = selectedSet
        ? allLocations.filter((loc) => selectedSet.has(loc.id))
        : allLocations;

    if (visibleLocations.length === 0) {
        return `${name} (tidak ada lokasi)`;
    }

    const shownNames = visibleLocations.slice(0, maxShown).map((loc) => loc.name);
    const remaining = visibleLocations.length - shownNames.length;
    const locationText = remaining > 0
        ? `${shownNames.join(', ')}, +${remaining} lainnya`
        : shownNames.join(', ');

    return `${name} (${locationText})`;
}

export function getEditableManagerLocations(manager, selectedLocationIds = []) {
    const selectedSet = new Set(selectedLocationIds || []);
    return getManagerLocationIds(manager).filter((id) => selectedSet.has(id));
}

export function mergeManagerLocationsOnSave(manager, nextSectionLocationIds = [], selectedLocationIds = []) {
    const selectedSet = new Set(selectedLocationIds || []);
    const outsideLocations = getManagerLocationIds(manager).filter((id) => !selectedSet.has(id));
    return Array.from(new Set([...outsideLocations, ...(nextSectionLocationIds || [])]));
}

export function getLocationOtherSections(location, editSectionId = null) {
    return (location?.sections || []).filter((sec) => sec.id !== editSectionId);
}

export function getSectionAreaLocationList({
    areaLocations = [],
    departmentId = '',
    selectedLocationIds = [],
    editSectionId = null,
    showOtherSectionLocations = false,
}) {
    const selectedSet = new Set(selectedLocationIds || []);
    const selectedItems = [];
    const unassignedItems = [];
    const otherSectionItems = [];

    for (const loc of areaLocations) {
        const isSelected = selectedSet.has(loc.id);
        const sections = loc.sections || [];
        const locDeptId = loc.department_id || sections.find((sec) => sec.department_id)?.department_id || null;

        const inOtherDepartment =
            (locDeptId && departmentId && locDeptId !== departmentId) ||
            sections.some((sec) => sec.department_id && sec.department_id !== departmentId);

        if (!isSelected && ((!departmentId && locDeptId) || inOtherDepartment)) {
            continue;
        }

        const otherSections = getLocationOtherSections(loc, editSectionId);

        if (isSelected) {
            selectedItems.push(loc);
        } else if (otherSections.length === 0) {
            unassignedItems.push(loc);
        } else {
            otherSectionItems.push(loc);
        }
    }

    const byName = (a, b) => (a.name || '').localeCompare(b.name || '');

    return {
        items: [
            ...selectedItems.sort(byName),
            ...unassignedItems.sort(byName),
            ...(showOtherSectionLocations ? otherSectionItems.sort(byName) : []),
        ],
        otherSectionLocationsCount: otherSectionItems.length,
    };
}

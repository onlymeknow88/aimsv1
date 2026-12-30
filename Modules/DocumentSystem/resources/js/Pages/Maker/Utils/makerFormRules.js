export function isPolicyMode(selectedModule) {
    if (!selectedModule) return false;
    if (selectedModule.has_document_number === false || selectedModule.has_document_number === 0) {
        return true;
    }
    if (selectedModule.index !== undefined && selectedModule.index !== null && String(selectedModule.index) !== '') {
        return String(selectedModule.index) !== '6';
    }
    return false;
}

export function canSelectModuleOption(mod, canDirectPublish) {
    if (!mod) return false;
    return !isPolicyMode(mod) || Boolean(canDirectPublish);
}

export function isDepartmentEmployeesPjMode(selectedCategory) {
    if (!selectedCategory) return false;
    return selectedCategory.pj_source === 'department_employees';
}

export function getPjFetchParams({
    isPolicy,
    isDeptEmployeesPj,
    company,
    businessProcess,
    department,
    category,
}) {
    if (isPolicy) {
        return company ? { mode: 'ktt', company_id: company } : null;
    }

    if (isDeptEmployeesPj) {
        return department
            ? { mode: 'department_employees', category_id: category, department_id: department }
            : null;
    }

    return businessProcess ? { department_id: businessProcess } : null;
}

export function validateMakerForm({
    isPolicy,
    company,
    businessProcess,
    department,
    uploadType,
    documentLevel,
    title,
    docCreated,
    parentDocumentId,
    sopNumber,
    winNumber,
    formNumber,
    filesCount,
    existingAttachmentsCount,
    saveType,
    existingValidationErrors = {},
}) {
    const errors = {};

    if (!company) errors.company_id = ['Perusahaan wajib dipilih.'];
    if (!isPolicy && !businessProcess) errors.business_process_id = ['Bisnis Proses wajib dipilih.'];
    if (!department) errors.department_id = ['Departemen wajib dipilih.'];
    if (!uploadType) errors.upload_type = ['Jenis upload wajib dipilih.'];
    if (!isPolicy && !documentLevel) errors.document_level = ['Document level wajib dipilih.'];
    if (!title || !String(title).trim()) errors.title = ['Judul dokumen wajib diisi.'];
    if (!docCreated) errors.doc_created = ['Tanggal pembuatan dokumen wajib diisi.'];

    if (!isPolicy && uploadType === 'document') {
        if (documentLevel === 'WIN' || documentLevel === 'FORM') {
            if (!parentDocumentId) errors.parent_document = ['SOP Number wajib dipilih.'];
            if (documentLevel === 'WIN' && (!winNumber || !String(winNumber).trim())) {
                errors.sop_add_win = ['Nomor WIN wajib diisi.'];
            }
            if (documentLevel === 'FORM' && (!formNumber || !String(formNumber).trim())) {
                errors.sop_add_form = ['Nomor Form wajib diisi.'];
            }
        } else if (documentLevel === 'SOP' || documentLevel === 'TS' || documentLevel === 'MN') {
            if (!sopNumber || !String(sopNumber).trim()) errors.sop_number = ['Nomor Dokumen wajib diisi.'];
        }
    }

    if ((saveType === 'review' || saveType === 'publish') && filesCount === 0 && existingAttachmentsCount === 0) {
        errors.files = ['Berkas dokumen / lampiran utama wajib diunggah sebelum mengajukan atau mempublikasikan dokumen.'];
    }

    if (!isPolicy) {
        if (existingValidationErrors.sop_number?.[0]?.includes('sudah')) {
            errors.sop_number = existingValidationErrors.sop_number;
        }
        if (existingValidationErrors.sop_add_win?.[0]?.includes('sudah')) {
            errors.sop_add_win = existingValidationErrors.sop_add_win;
        }
        if (existingValidationErrors.sop_add_form?.[0]?.includes('sudah')) {
            errors.sop_add_form = existingValidationErrors.sop_add_form;
        }
    }

    return errors;
}

export function isOptionDisabled(opt) {
    if (!opt) return false;
    return opt.disabled === true || opt.is_active === false || opt.is_active === 0;
}

export function mapTaxonomyOption(item) {
    const isActive = item?.is_active === undefined || item?.is_active === null
        ? true
        : (item.is_active === true || item.is_active === 1);

    return {
        id: item.id,
        index: item.index,
        name: item.index ? `${item.index}. ${item.name}` : item.name,
        has_document_number: item.has_document_number,
        pj_source: item.pj_source || 'default',
        is_active: isActive,
        disabled: !isActive,
    };
}

import { useState, useEffect, useRef } from 'react';
import axios from 'axios';

const emptyForm = {
    source: '',
    source_id: '',
    type: '',
    date: '',
    ccow_id: '',
    company_id: '',
    department_id: '',
    section_id: '',
    location_id: '',
    location_detail: '',
    company_detail: '',
    pja_id: '',
    pjo_id: '',
    auditor: '',
    auditors: [],
    non_compliance: '',
    non_compliance_root_cause: '',
    corrective_action: '',
    target_settlement_date: '',
    remarks: '',
};

const toDateInput = (val) => {
    if (!val) return '';
    return String(val).substring(0, 10);
};

export default function usePicaForm(docId = null) {
    const [form, setFormState]         = useState(emptyForm);
    const [newFiles, setNewFiles]      = useState([]);
    const [existingFiles, setExisting] = useState([]);
    const [deletedFiles, setDeletedFiles] = useState([]);
    const [errors, setErrors]          = useState({});
    const [submitting, setSubmitting]  = useState(false);
    const isSubmittingRef              = useRef(false);
    const [masterData, setMasterData]  = useState({ companies: [], ccowCompanies: [], departments: [], sections: [], locations: [], users: [], managers: [], sources: [], types: [], typesBySource: {} });
    const [loadingDoc, setLoadingDoc]  = useState(Boolean(docId));
    const [isLocked, setIsLocked]      = useState(false);
    const [lockedReason, setLockedReason] = useState('');
    const [docData, setDocData]        = useState(null);

    // Load master data
    useEffect(() => {
        axios.get('/api/pica/master-data')
            .then(res => setMasterData(res.data?.result ?? {}))
            .catch(() => {});
    }, []);

    // Load existing document for Edit
    useEffect(() => {
        if (!docId) return;
        setLoadingDoc(true);
        axios.get(`/api/pica/documents/${docId}`)
            .then(res => {
                const doc = res.data?.result;
                if (!doc) return;
                setDocData(doc);
                if (doc.status === 'Closed') {
                    setIsLocked(true);
                    setLockedReason('Dokumen berstatus Closed tidak dapat diedit.');
                    return;
                }
                if (doc.can_edit === false) {
                    setIsLocked(true);
                    if (doc.status === 'On Review PJA') {
                        setLockedReason('Dokumen sedang dalam tahap On Review PJA dan tidak dapat diubah.');
                    } else if (doc.status === 'On Review CRS') {
                        setLockedReason('Dokumen sedang dalam tahap Evaluator OHS dan hanya dapat diedit oleh tim CRS Reviewer atau Admin.');
                    } else {
                        setLockedReason('Anda tidak memiliki wewenang untuk mengedit dokumen ini. Dokumen hanya dapat diedit oleh pembuat dokumen (creator).');
                    }
                    return;
                }
                setFormState({
                    source:                    doc.source              ?? '',
                    source_id:                 doc.source_id           ?? '',
                    type:                      doc.type                ?? '',
                    date:                      toDateInput(doc.date),
                    ccow_id:                   doc.ccow_id             ?? '',
                    company_id:                doc.company_id          ?? '',
                    department_id:             doc.department_id       ?? doc.section?.department_id ?? '',
                    section_id:                doc.section_id          ?? '',
                    location_id:               doc.location_id         ?? '',
                    location_detail:           doc.location_detail     ?? '',
                    company_detail:            doc.company_detail      ?? '',
                    pja_id:                    doc.pja_id              ?? '',
                    pjo_id:                    doc.pjo_id              ?? '',
                    auditor:                   doc.auditor             ?? '',
                    auditors:                  doc.auditors?.map(a => a.user_id || a.name) ?? (doc.auditor ? [doc.auditor] : []),
                    non_compliance:            doc.non_compliance      ?? '',
                    non_compliance_root_cause: doc.non_compliance_root_cause ?? '',
                    corrective_action:         doc.corrective_action   ?? '',
                    target_settlement_date:    toDateInput(doc.target_settlement_date),
                    remarks:                   doc.remarks             ?? '',
                });
                setExisting(doc.pica_files ?? []);
            })
            .catch(() => {})
            .finally(() => setLoadingDoc(false));
    }, [docId]);

    const setField = (field, value) => {
        setFormState(prev => ({ ...prev, [field]: value }));
        setErrors(prev => ({ ...prev, [field]: null }));
    };

    const setFields = (fieldsObj) => {
        setFormState(prev => ({ ...prev, ...fieldsObj }));
        setErrors(prev => {
            const next = { ...prev };
            Object.keys(fieldsObj).forEach(k => {
                delete next[k];
            });
            return next;
        });
    };

    const addFiles = (files) => {
        const allowed = ['pdf', 'png', 'jpg', 'jpeg', 'doc', 'docx'];
        const valid = Array.from(files).filter(f => {
            const ext = (f.name.split('.').pop() || '').toLowerCase();
            return allowed.includes(ext);
        });
        if (valid.length < files.length) {
            alert('Beberapa berkas dilewati karena format tidak didukung (.pdf, .png, .jpg, .jpeg, .doc, .docx)');
        }
        setNewFiles(prev => [...prev, ...valid]);
    };

    const removeNewFile = (index) => {
        setNewFiles(prev => prev.filter((_, i) => i !== index));
    };

    const removeExistingFile = (fileId) => {
        setExisting(prev => prev.filter(f => f.id !== fileId));
        setDeletedFiles(prev => [...prev, fileId]);
    };

    const validate = (action = 'draft') => {
        const e = {};
        if (!form.source)                 e.source = 'Source wajib diisi.';
        if (!form.company_id)             e.company_id = 'Perusahaan wajib dipilih.';
        if (!form.non_compliance)         e.non_compliance = 'Deskripsi non-compliance wajib diisi.';
        if (!form.corrective_action)      e.corrective_action = 'Corrective action wajib diisi.';
        if (!form.target_settlement_date) e.target_settlement_date = 'Target tanggal selesai wajib diisi.';
        if (action === 'submit' && !form.pja_id) {
            e.pja_id = 'PJA (Penanggung Jawab Area) wajib dipilih saat mengajukan review.';
        }
        setErrors(e);
        return Object.keys(e).length === 0;
    };

    const handleSubmit = async (e, action = 'draft') => {
        if (e?.preventDefault) e.preventDefault();
        if (isSubmittingRef.current || submitting) return false;
        if (!validate(action)) return false;

        isSubmittingRef.current = true;
        setSubmitting(true);
        const fd = new FormData();
        Object.entries(form).forEach(([k, v]) => {
            if (k === 'auditors' && Array.isArray(v)) {
                v.forEach(val => { if (val) fd.append('auditors[]', val); });
            } else if (v !== '' && v !== null && !Array.isArray(v)) fd.append(k, v);
        });
        if (action) {
            fd.append('action', action);
        }
        newFiles.forEach(f => fd.append('files[]', f));
        deletedFiles.forEach(id => fd.append('deleted_files[]', id));

        try {
            if (docId) {
                fd.append('_method', 'PUT');
                await axios.post(`/api/pica/documents/${docId}`, fd, { headers: { 'Content-Type': 'multipart/form-data' } });
                return true;
            } else {
                const res = await axios.post('/api/pica/documents', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
                return res.data?.result?.id ?? true;
            }
        } catch (err) {
            const serverErrors = err.response?.data?.errors ?? {};
            setErrors(serverErrors);
            return false;
        } finally {
            isSubmittingRef.current = false;
            setSubmitting(false);
        }
    };

    return {
        form, setField, setFields,
        newFiles, addFiles, removeNewFile,
        existingFiles, removeExistingFile,
        errors, submitting, handleSubmit,
        masterData, loadingDoc, isLocked, lockedReason, docData,
    };
}
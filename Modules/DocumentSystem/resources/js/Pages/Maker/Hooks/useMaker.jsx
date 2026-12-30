import { useState, useEffect, useCallback, useRef, useMemo } from 'react';
import axios from 'axios';
import {
    isPolicyMode,
    canSelectModuleOption,
    isDepartmentEmployeesPjMode,
    getPjFetchParams,
    mapTaxonomyOption,
} from '../Utils/makerFormRules';

export default function useMaker(document = null, formType = 'standard', canDirectPublish = false) {
    const [loading, setLoading] = useState(false);
    // Use a ref for tracking initial load to avoid stale closures and race conditions
    const isFirstLoad = useRef(true);
    const isCategoryFirstLoad = useRef(true);

    const storageKey = document?.id 
        ? `aims_${formType}_edit_draft_${document.id}` 
        : `aims_${formType}_create_draft`;

    const getInitialDraft = () => {
        if (typeof window === 'undefined') return null;
        try {
            const raw = localStorage.getItem(storageKey);
            if (raw) {
                const parsed = JSON.parse(raw);
                return parsed;
            }
        } catch (e) {
            console.error('Error reading draft from localStorage', e);
        }
        return null;
    };

    const initialDraft = useRef(getInitialDraft()).current;
    const hasInitialDraft = !document && !!initialDraft && Object.keys(initialDraft).length > 0;
    const [hasRestoredDraft, setHasRestoredDraft] = useState(hasInitialDraft);

    // Master data lists from API
    const [companies, setCompanies] = useState([]);
    const [businessProcesses, setBusinessProcesses] = useState([]);
    const [departments, setDepartments] = useState([]);
    const [pjs, setPjs] = useState([]);
    const [employees, setEmployees] = useState([]);
    const [modules, setModules] = useState([]);
    const [categories, setCategories] = useState([]);
    const [mappings, setMappings] = useState([]);
    const [fetchError, setFetchError] = useState('');
    const [saveError, setSaveError] = useState('');
    const [validationErrors, setValidationErrors] = useState({});

    // Form States (restore from localStorage if creating new, otherwise use document or empty)
    const [company, setCompany] = useState(() => initialDraft?.company ?? document?.company_id ?? '');
    const [businessProcess, setBusinessProcess] = useState(() => initialDraft?.businessProcess ?? document?.business_process_id ?? '');
    const [department, setDepartment] = useState(() => initialDraft?.department ?? document?.department_id ?? '');
    const [pj, setPj] = useState(() => initialDraft?.pj ?? document?.area_manager_id ?? '');
    const [module, setModule] = useState(() => initialDraft?.module ?? document?.module_id ?? document?.mapping?.category?.module_id ?? '');
    const [category, setCategory] = useState(() => initialDraft?.category ?? document?.category_id ?? document?.mapping?.category_id ?? '');
    const [mapping, setMapping] = useState(() => initialDraft?.mapping ?? document?.mapping_id ?? '');

    const [uploadType, setUploadType] = useState(() => initialDraft?.uploadType ?? document?.upload_type ?? '');
    const [documentLevel, setDocumentLevel] = useState(() => initialDraft?.documentLevel ?? document?.document_level ?? '');
    const [sopNumber, setSopNumber] = useState(() => {
        const initial = initialDraft?.sopNumber ?? document?.sop_number;
        if (initial !== null && initial !== undefined && String(initial).trim() !== '') return String(initial);

        // Fallback data legacy: sop_number kosong, ambil segmen angka terakhir nomor dokumen.
        const number = document?.document_number || '';
        const match = number.match(/-(\d+)$/);
        return match ? match[1] : '';
    });
    const [winNumber, setWinNumber] = useState(() => initialDraft?.winNumber ?? document?.sop_add_win ?? '');
    const [formNumber, setFormNumber] = useState(() => initialDraft?.formNumber ?? document?.sop_add_form ?? '');
    const [manualDocNumber, setManualDocNumber] = useState(() => initialDraft?.manualDocNumber ?? document?.document_number ?? '');
    const [title, setTitle] = useState(() => initialDraft?.title ?? document?.title ?? '');
    const [revision, setRevision] = useState(() => initialDraft?.revision ?? document?.revision ?? '0');
    const [description, setDescription] = useState(() => initialDraft?.description ?? document?.description ?? '');
    const [invitedEmails, setInvitedEmails] = useState(() => {
        if (initialDraft?.invitedEmails) return initialDraft.invitedEmails;
        return (
            document?.invited_people?.map(p => p.email) || 
            document?.people?.map(p => p.email) || 
            document?.peoples?.map(p => p.email) || 
            []
        );
    });
    const [files, setFiles] = useState([]);
    const [activeSops, setActiveSops] = useState([]);
    const [parentDocumentId, setParentDocumentId] = useState(() => initialDraft?.parentDocumentId ?? document?.parent_document ?? '');
    const [docCreated, setDocCreated] = useState(() => {
        if (initialDraft?.docCreated) return initialDraft.docCreated;
        return document?.doc_created ? document.doc_created.split('T')[0] : new Date().toISOString().split('T')[0];
    });

    // Fetch initial companies, departments, modules on mount
    useEffect(() => {
        axios.get('/api/document-system/companies').then(res => {
            const list = res.data?.result || [];
            const data = list.map(c => ({
                id: c.id,
                name: c.document_code ? `${c.company_name} (${c.document_code})` : c.company_name,
                company_name: c.company_name,
                code: c.document_code
            }));
            setCompanies(data);
        });
        axios.get('/api/document-system/business-processes').then(res => {
            const list = res.data?.result || [];
            const data = list.map(b => ({ id: b.id, name: b.name, document_code: b.document_code }));
            setBusinessProcesses(data);
        });
        axios.get('/api/document-system/departments').then(res => {
            const list = res.data?.result || [];
            const data = list.map(d => ({ id: d.id, name: d.document_code ? `${d.name} (${d.document_code})` : d.name, document_code: d.document_code }));
            setDepartments(data);
        });
        axios.get('/api/document-system/modules').then(res => {
            const list = res.data?.result || [];
            const mappedMods = list.map(item => {
                const opt = mapTaxonomyOption(item);
                const allowed = canSelectModuleOption(opt, canDirectPublish);
                return allowed ? opt : { ...opt, disabled: true };
            });
            setModules(mappedMods);

            if (!canDirectPublish && !document) {
                const docMod = mappedMods.find(m => String(m.index) === '6' && !m.disabled);
                const currentMod = mappedMods.find(m => String(m.id) === String(initialDraft?.module));
                if (docMod && (!currentMod || currentMod.disabled)) {
                    setModule(docMod.id);
                    axios.get(`/api/document-system/categories?module_id=${docMod.id}&active_only=1`).then(cRes => {
                        const cList = cRes.data?.result || [];
                        setCategories(cList.map(mapTaxonomyOption));
                    });
                }
            }
        });

        // Muat seluruh daftar karyawan aktif untuk pilihan "Mengetahui"
        axios.get('/api/document-system/employees').then(res => {
            setEmployees(res.data?.result || []);
        }).catch(err => {
            console.error("Error loading initial employees", err);
        });

        // Pre-fetch cascaded data when editing OR restoring from localStorage
        const bpId = document?.business_process_id || document?.department_id || initialDraft?.businessProcess;
        const modId = document?.module_id || document?.mapping?.category?.module_id || initialDraft?.module;
        const catId = document?.category_id || document?.mapping?.category_id || initialDraft?.category;

        if (bpId) {
            axios.get(`/api/document-system/pjs-by-department?department_id=${bpId}`).then(res => {
                setPjs(res.data?.result || []);
            });
        }
        if (modId) {
            axios.get(`/api/document-system/categories?module_id=${modId}&active_only=1`).then(res => {
                const list = res.data?.result || [];
                setCategories(list.map(mapTaxonomyOption));
            });
        }
        if (catId) {
            axios.get(`/api/document-system/mappings?category_id=${catId}&active_only=1`).then(res => {
                const list = res.data?.result || [];
                setMappings(list.map(mapTaxonomyOption));
            });
        }
    }, [document, canDirectPublish]);

    // Autosave to localStorage on form field changes
    const isRestoredRef = useRef(false);
    useEffect(() => {
        if (typeof window === 'undefined') return;

        // Skip the very first run to prevent overwriting stored draft with defaults
        if (!isRestoredRef.current) {
            isRestoredRef.current = true;
            return;
        }

        const draftData = {
            company,
            businessProcess,
            department,
            pj,
            module,
            category,
            mapping,
            uploadType,
            documentLevel,
            sopNumber,
            winNumber,
            formNumber,
            title,
            description,
            invitedEmails,
            parentDocumentId,
            docCreated,
            revision,
            updatedAt: Date.now()
        };

        const hasContent = !!(
            company || businessProcess || department || pj || module || category || mapping ||
            documentLevel || sopNumber || winNumber || formNumber || title || description ||
            (invitedEmails && invitedEmails.length > 0) || parentDocumentId
        );

        if (hasContent) {
            try {
                localStorage.setItem(storageKey, JSON.stringify(draftData));
            } catch (e) {
                console.error('Failed to save draft to localStorage', e);
            }
        }
    }, [
        storageKey, company, businessProcess, department, pj, module, category, mapping,
        uploadType, documentLevel, sopNumber, winNumber, formNumber,
        title, description, invitedEmails, parentDocumentId, docCreated, revision
    ]);

    // Clear draft helper
    const clearDraft = useCallback(() => {
        if (typeof window !== 'undefined') {
            try {
                localStorage.removeItem(storageKey);
            } catch (e) {}
        }
        setCompany('');
        setBusinessProcess('');
        setDepartment('');
        setPj('');
        setModule('');
        setCategory('');
        setMapping('');
        setCategories([]);
        setMappings([]);
        setPjs([]);
        setUploadType('');
        setDocumentLevel('');
        setSopNumber('');
        setWinNumber('');
        setFormNumber('');
        setTitle('');
        setDescription('');
        setInvitedEmails([]);
        setFiles([]);
        setParentDocumentId('');
        setDocCreated(new Date().toISOString().split('T')[0]);
        setHasRestoredDraft(false);
    }, [storageKey]);

    // Cascade Wrapper Setters
    const changeCompany = (val) => {
        setCompany(val);
        setParentDocumentId('');
        setSopNumber('');
        setWinNumber('');
        setFormNumber('');
    };

    const selectedModule = useMemo(
        () => modules.find(m => String(m.id) === String(module)) || null,
        [modules, module]
    );
    const selectedCategory = useMemo(
        () => categories.find(c => String(c.id) === String(category)) || null,
        [categories, category]
    );
    const isPolicy = useMemo(() => isPolicyMode(selectedModule), [selectedModule]);
    const isDeptEmployeesPj = useMemo(() => isDepartmentEmployeesPjMode(selectedCategory), [selectedCategory]);

    // Reset hidden fields automatically when switching into policy mode
    useEffect(() => {
        if (isPolicy) {
            setBusinessProcess('');
            setDocumentLevel('');
            setParentDocumentId('');
            setSopNumber('');
            setWinNumber('');
            setFormNumber('');
        }
    }, [isPolicy]);

    // Fetch PJ dynamically based on mode (Policy=KTT, TMP=Dept Employees, Default=Business Process Head)
    useEffect(() => {
        const paramsObj = getPjFetchParams({
            isPolicy,
            isDeptEmployeesPj,
            company,
            businessProcess,
            department,
            category,
        });

        if (!paramsObj) {
            setPjs([]);
            if (isPolicy || isDeptEmployeesPj) {
                setPj('');
            }
            return;
        }

        const qs = new URLSearchParams(paramsObj).toString();
        axios.get(`/api/document-system/pjs-by-department?${qs}`).then(res => {
            const list = res.data?.result || [];
            setPjs(list);
            if (isPolicy) {
                setPj(list.length > 0 ? list[0].id : '');
            } else if (list.length > 0 && !list.some(item => String(item.id) === String(pj) || String(item.user_id) === String(pj))) {
                // Keep existing PJ only if it belongs to the new list
                setPj('');
            }
        }).catch(() => {
            setPjs([]);
        });
    }, [isPolicy, isDeptEmployeesPj, company, businessProcess, department, category]);

    const changeBusinessProcess = (val) => {
        setBusinessProcess(val);
        if (!isPolicy && !isDeptEmployeesPj) {
            setPj('');
        }
        setParentDocumentId('');
        setSopNumber('');
        setWinNumber('');
        setFormNumber('');
    };

    const changeDepartment = (val) => {
        setDepartment(val);
        if (isDeptEmployeesPj) {
            setPj('');
        }
    };

    const changeModule = (val) => {
        setModule(val);
        setCategory('');
        setMapping('');
        setMappings([]);
        setPj('');
        setBusinessProcess('');
        setDocumentLevel('');
        setParentDocumentId('');
        if (val) {
            axios.get(`/api/document-system/categories?module_id=${val}&active_only=1`).then(res => {
                const list = res.data?.result || [];
                const mappedCats = list.map(mapTaxonomyOption);
                setCategories(mappedCats);

                // Auto-select single category only to load its mappings (keep mapping unselected)
                if (mappedCats.length === 1 && !mappedCats[0].disabled) {
                    const onlyCatId = mappedCats[0].id;
                    setCategory(onlyCatId);
                    axios.get(`/api/document-system/mappings?category_id=${onlyCatId}&active_only=1`).then(mRes => {
                        const mList = mRes.data?.result || [];
                        setMappings(mList.map(mapTaxonomyOption));
                        setMapping('');
                    });
                }
            });
        } else {
            setCategories([]);
        }
    };

    const changeCategory = (val) => {
        setCategory(val);
        setMapping('');
        if (val) {
            axios.get(`/api/document-system/mappings?category_id=${val}&active_only=1`).then(res => {
                const list = res.data?.result || [];
                setMappings(list.map(mapTaxonomyOption));
            });
        } else {
            setMappings([]);
        }
    };

    const changeMapping = (val) => {
        setMapping(val);
        // Reset parent SOP jika mapping diubah agar tidak ada inkonsistensi nomor
        setParentDocumentId('');
        setWinNumber('');
        setFormNumber('');
    };

    // Fetch active SOPs whenever company, businessProcess, department, module, category, or mapping changes
    // SOP strictly difilter berdasarkan CCOW (company) terpilih
    useEffect(() => {
        if (!company) {
            setActiveSops([]);
            return;
        }

        const params = new URLSearchParams();
        params.append('company_id', company);
        if (businessProcess) params.append('business_process_id', businessProcess);
        if (department) params.append('department_id', department);

        if (mapping) params.append('mapping_id', mapping);
        else if (category) params.append('category_id', category);
        else if (module) params.append('module_id', module);

        axios.get(`/api/document-system/active-sops?${params.toString()}`)
            .then(res => {
                setActiveSops(res.data?.result || []);
            })
            .catch(err => {
                console.error("Error loading active SOPs", err);
                setActiveSops([]);
            });
    }, [company, businessProcess, department, module, category, mapping]);

    // Fetch autonumber suggestion whenever Company, Business Process, or Document Level changes (only if creating a new one)
    useEffect(() => {
        if (!document && company && businessProcess && documentLevel) {
            if ((documentLevel === 'WIN' || documentLevel === 'FORM') && !parentDocumentId) {
                if (documentLevel === 'WIN') setWinNumber('');
                else setFormNumber('');
                return;
            }

            let url = `/api/document-system/generate-number?company_id=${company}&business_process_id=${businessProcess}&department_id=${businessProcess}&level=${documentLevel}`;
            if ((documentLevel === 'WIN' || documentLevel === 'FORM') && parentDocumentId) {
                url += `&parent_document=${parentDocumentId}`;
            }

            axios.get(url)
                .then(res => {
                    const data = res.data?.result;
                    if (data && data.next_code) {
                        if (documentLevel === 'WIN') {
                            setWinNumber(data.next_code);
                        } else if (documentLevel === 'FORM') {
                            setFormNumber(data.next_code);
                        } else {
                            setSopNumber(data.next_code);
                        }
                    }
                })
                .catch(err => console.error("Error generating next number", err));
        }
    }, [company, businessProcess, department, documentLevel, document, parentDocumentId]);

    // Realtime check for duplicate document number
    useEffect(() => {
        const compObj = companies.find(c => c.id === company);
        const compCode = compObj?.document_code || compObj?.code || 'MAC';
        const bpObj = businessProcesses.find(d => d.id === businessProcess);
        const bpCode = bpObj?.document_code || bpObj?.code || '';

        let docNumToTest = '';
        let targetField = 'sop_number';

        if (uploadType === 'document') {
            if (documentLevel === 'SOP' && compCode && bpCode && sopNumber && sopNumber.trim()) {
                docNumToTest = `${compCode}-${bpCode}-${sopNumber.trim()}`;
                targetField = 'sop_number';
            } else if (documentLevel === 'TS' && compCode && bpCode && sopNumber && sopNumber.trim()) {
                docNumToTest = `TS-${compCode}-${bpCode}-${sopNumber.trim()}`;
                targetField = 'sop_number';
            } else if (documentLevel === 'MN' && compCode && bpCode && sopNumber && sopNumber.trim()) {
                docNumToTest = `MN-${compCode}-${bpCode}-${sopNumber.trim()}`;
                targetField = 'sop_number';
            } else if (documentLevel === 'WIN' && winNumber && winNumber.trim()) {
                targetField = 'sop_add_win';
                const parentDoc = activeSops.find(s => s.id == parentDocumentId);
                const parentNum = parentDoc ? (parentDoc.clean_code || parentDoc.document_number || '').replace(/^(SOP|WIN|FORM|F)-/i, '') : `${compCode}-${bpCode}`;
                docNumToTest = `WIN-${parentNum}-${winNumber.trim()}`;
            } else if (documentLevel === 'FORM' && formNumber && formNumber.trim()) {
                targetField = 'sop_add_form';
                const parentDoc = activeSops.find(s => s.id == parentDocumentId);
                const parentNum = parentDoc ? (parentDoc.clean_code || parentDoc.document_number || '').replace(/^(SOP|WIN|FORM|F)-/i, '') : `${compCode}-${bpCode}`;
                docNumToTest = `F-${parentNum}-${formNumber.trim()}`;
            }
        }

        if (!docNumToTest) return;

        // Saat mengedit dokumen/revisi yang sudah ada dan nomor tidak diubah,
        // jangan anggap duplikat: baris lama dengan nomor sama adalah riwayat revisi.
        if (document?.id && docNumToTest === (document.document_number || '')) {
            setValidationErrors(prev => {
                if (!prev[targetField] || !prev[targetField][0]?.includes('sudah')) return prev;
                const next = { ...prev };
                delete next[targetField];
                return next;
            });
            return;
        }

        const timer = setTimeout(() => {
            axios.get(`/api/document-system/check-number?number=${encodeURIComponent(docNumToTest)}&revision=${encodeURIComponent(revision ?? '0')}&exclude_id=${document?.id || ''}`)
                .then(res => {
                    if (res.data?.result?.exists) {
                        const serverMessage = res.data.result.message || `Nomor dokumen '${docNumToTest}' sudah ada di sistem. Silakan gunakan nomor berikutnya.`;
                        setValidationErrors(prev => ({
                            ...prev,
                            [targetField]: [serverMessage]
                        }));
                    } else {
                        setValidationErrors(prev => {
                            if (!prev[targetField] || !prev[targetField][0]?.includes('sudah')) return prev;
                            const next = { ...prev };
                            delete next[targetField];
                            return next;
                        });
                    }
                })
                .catch(() => {});
        }, 400);

        return () => clearTimeout(timer);
    }, [company, businessProcess, documentLevel, sopNumber, winNumber, formNumber, parentDocumentId, uploadType, companies, businessProcesses, activeSops, document, revision]);

    const handleSave = useCallback(async (statusType) => {
        setLoading(true);
        try {
            const formData = new FormData();
            formData.append('company_id', company);
            formData.append('business_process_id', isPolicy ? '' : (businessProcess || ''));
            formData.append('department_id', department || '');
            formData.append('area_manager_id', pj || '');
            formData.append('module_id', module || '');
            formData.append('category_id', category || '');
            formData.append('mapping_id', mapping || '');
            formData.append('upload_type', uploadType);
            formData.append('document_level', isPolicy ? '' : documentLevel);
            if (isPolicy && manualDocNumber) {
                formData.append('document_number', manualDocNumber);
            }
            formData.append('title', title);
            formData.append('revision', revision ?? '0');
            formData.append('description', description);
            formData.append('doc_created', docCreated);
            // Target status: Draft = 2, Submit for Review = 1, Direct Publish = 5
            let targetStatus = statusType === 'draft' ? '2' : (statusType === 'publish' ? '5' : '1');
            if (statusType !== 'publish' && document?.status && ['1', '3', '6'].includes(String(document.status))) {
                targetStatus = statusType === 'draft' ? '2' : String(document.status);
            }
            formData.append('status', targetStatus);

            if (!isPolicy) {
                if (documentLevel === 'SOP' || documentLevel === 'TS' || documentLevel === 'MN') {
                    formData.append('sop_number', sopNumber);
                } else if (documentLevel === 'WIN') {
                    formData.append('sop_number', sopNumber);
                    formData.append('sop_add_win', winNumber);
                    formData.append('parent_document', parentDocumentId);
                } else if (documentLevel === 'FORM') {
                    formData.append('sop_number', sopNumber);
                    formData.append('sop_add_form', formNumber);
                    formData.append('parent_document', parentDocumentId);
                }
            }

            formData.append('has_invited_emails', '1');
            invitedEmails.forEach((email, index) => {
                formData.append(`invited_emails[${index}]`, email);
            });

            files.forEach((file, index) => {
                formData.append(`files[${index}]`, file);
            });

            const url = document?.id 
                ? `/api/document-system/documents/${document.id}` 
                : '/api/document-system/documents';

            const res = await axios.post(url, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });

            const savedDoc = res.data?.result;
            const finalStatus = savedDoc?.status ? String(savedDoc.status) : String(targetStatus);

            // Clear localStorage draft on successful submission
            if (typeof window !== 'undefined') {
                try {
                    localStorage.removeItem(storageKey);
                } catch (e) {}
            }

            // Redirect otomatis & reload data ke tabel yang sesuai
            if (statusType === 'draft' || finalStatus === '2') {
                window.location.href = '/document-system/draft';
            } else if (['1', '3', '4', '6'].includes(finalStatus) || statusType === 'review') {
                window.location.href = '/document-system/ongoing';
            } else if (['5', '7'].includes(finalStatus)) {
                window.location.href = '/document-system/active';
            } else {
                window.location.href = '/document-system/active';
            }
        } catch (err) {
            console.error('Submit document failed', err);
            const data = err.response?.data;
            if (data?.errors) {
                const normalizedErrors = { ...data.errors };
                Object.keys(data.errors).forEach(key => {
                    if (key.startsWith('files.')) {
                        normalizedErrors.files = (normalizedErrors.files || []).concat(data.errors[key]);
                    }
                });
                setValidationErrors(normalizedErrors);
                const errMsg = typeof data?.meta?.message === 'string'
                    ? data.meta.message
                    : (data?.message ?? 'Terdapat kesalahan pada formulir. Silakan periksa kembali.');
                setSaveError(errMsg);
            } else if (data?.meta?.message) {
                setSaveError(typeof data.meta.message === 'string' ? data.meta.message : 'Terdapat kesalahan validasi.');
                if (typeof data.meta.message === 'object') {
                    setValidationErrors(data.meta.message);
                }
            } else {
                setSaveError(data?.message ?? 'Gagal menyimpan dokumen. Silakan periksa kembali formulir.');
            }
            throw err;
        } finally {
            setLoading(false);
        }
    }, [storageKey, company, businessProcess, department, pj, module, category, mapping, uploadType, documentLevel, manualDocNumber, isPolicy, title, description, docCreated, sopNumber, winNumber, formNumber, parentDocumentId, invitedEmails, files, document, revision]);

    return {
        loading,
        saveError, setSaveError,
        validationErrors, setValidationErrors,
        fetchError,
        isPolicy,
        isDeptEmployeesPj,
        companies, businessProcesses, departments, pjs, employees, modules, categories, mappings, activeSops,
        company, setCompany: changeCompany,
        businessProcess, setBusinessProcess: changeBusinessProcess,
        department, setDepartment: changeDepartment,
        pj, setPj,
        module, setModule: changeModule,
        category, setCategory: changeCategory,
        mapping, setMapping: changeMapping,
        uploadType, setUploadType,
        documentLevel, setDocumentLevel,
        manualDocNumber, setManualDocNumber,
        sopNumber, setSopNumber,
        winNumber, setWinNumber,
        formNumber, setFormNumber,
        title, setTitle,
        revision, setRevision,
        description, setDescription,
        invitedEmails, setInvitedEmails,
        files, setFiles,
        parentDocumentId, setParentDocumentId,
        docCreated, setDocCreated,
        handleSave,
        hasRestoredDraft,
        dismissRestoredDraft: () => setHasRestoredDraft(false),
        clearDraft
    };
}

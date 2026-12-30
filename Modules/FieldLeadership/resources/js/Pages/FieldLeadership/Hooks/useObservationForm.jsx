import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

import axios from 'axios';
import { router } from '@inertiajs/react';
import { resolveInitialMembers } from '../../../Utils/memberAutoSelect';

export const PTO_QUESTIONS = [
    { key: 'q1', text: 'Risiko di area kerja anda telah dilakukan pengendalian dan tidak membahayakan anda?', has_answer: true  },
    { key: 'q2', text: 'Apakah tersedia pengendalian penting tersedia untuk melindungi Anda?',                             has_answer: true  },
    { key: 'q3', text: 'Bagaimana Anda mengetahui pengendalian penting tersebut efektif?',                                 has_answer: false },
    { key: 'q4', text: 'Apakah semua langkah kerja di dalam SOP/INK/JSA telah sesuai dengan pekerjaan yang dilakukan?',         has_answer: true  },
    { key: 'q5', text: 'Pekerja memahami SOP sesuai dengan pekerjaan?',                                                   has_answer: true  },
    { key: 'q6', text: 'Apakah ada opportunity untuk proses SOP/INK/JSA yang lebih efisien, produktif dan aman?',         has_answer: true  },
    { key: 'q7', text: 'Apakah APD yang digunakan sesuai dengan pekerjaan?',                                              has_answer: true  },
];

function blankRisk(categories = [], isHazardReport = false) {
    return {
        description:  '',
        category_id:  isHazardReport ? (categories.find(c => c.name === 'Kondisi Tidak Aman')?.id ?? '') : '',
        type_id:      '',
        potency_id:   '',
        due_date:     '',
        repaired:     false,
        repair_action: '',
        type_action:  '',
        supervisor:   '',
        files:        [],   // File[] — lampiran temuan risiko
        filesCA:      [],   // File[] — lampiran tindakan perbaikan
    };
}

/**
 * useObservationForm
 *
 * Handles master data loading, form state, cascading dropdowns,
 * create (POST) and edit (PUT) submission for Field Leadership FieldLeadership.
 *
 * @param {string|null} editId  - UUID of the observation to edit, or null for create
 */
export default function useObservationForm(editId = null) {
    const isEdit = !!editId;

    // ── Master data ───────────────────────────────────────────────────────────
    const [masterLoading, setMasterLoading] = useState(true);
    const [limitParam,      setLimitParam]      = useState(null);
    const [ccows,           setCcows]           = useState([]);
    const [companies,       setCompanies]       = useState([]);
    const [categories,      setCategories]      = useState([]);
    const [typeKtaTta,      setTypeKtaTta]      = useState([]);
    const [potencies,       setPotencies]       = useState([]);
    const [memberInternals,        setMemberInternals]        = useState([]);
    const [memberContractors,      setMemberContractors]      = useState([]);
    const [memberSubcontractors,    setMemberSubcontractors]    = useState([]);
    const [memberSubsubcontractors, setMemberSubsubcontractors] = useState([]);
    const [memberExternals,        setMemberExternals]        = useState([]);

    // ── Cascading dropdowns ───────────────────────────────────────────────────
    const [departmentsList,   setDepartmentsList]   = useState([]);
    const [sectionsList,      setSectionsList]      = useState([]);
    const [areaLocationsList, setAreaLocationsList] = useState([]);
    const [pjaList,           setPjaList]           = useState([]);

    // ── Form fields ───────────────────────────────────────────────────────────
    const [date,                  setDate]                  = useState(new Date().toISOString().split('T')[0]);
    const [ccowId,                setCcowId]                = useState('');
    const [companyId,             setCompanyId]             = useState('');
    const [detailCompany,         setDetailCompany]         = useState('');
    const [departmentId,          setDepartmentId]          = useState('');
    const [sectionId,             setSectionId]             = useState('');
    const [areaLocationId,        setAreaLocationId]        = useState('');
    const [detailLocation,        setDetailLocation]        = useState('');
    const [pjaId,                 setPjaId]                 = useState('');
    const [pjoId,                 setPjoId]                 = useState('');
    const [isAreaSuitable,        setIsAreaSuitable]        = useState(false);
    const [isImmediateAction,     setIsImmediateAction]     = useState(false);
    const [type,                  setType]                  = useState('Planned Task Observation');
    const [job,                   setJob]                   = useState('');
    const [visitTime,             setVisitTime]             = useState('');
    const [personilOnReview,      setPersonilOnReview]      = useState('');
    const [personilOnReviewName,  setPersonilOnReviewName]  = useState('');

    // ── PTO Answers ───────────────────────────────────────────────────────────
    const [answers, setAnswers] = useState(
        PTO_QUESTIONS.reduce((acc, q) => ({ ...acc, [q.key]: { question: q.text, answer: '', description: '' } }), {})
    );

    // ── Dynamic lists ─────────────────────────────────────────────────────────
    const [hasRiskObserved, setHasRiskObserved] = useState(false);
    const [members, setMembers] = useState([{ type: '', employee_id: '' }]);
    const [positiveConditions, setPositiveConditions] = useState([{ description: '', files: [], existingFiles: [] }]);
    const [riskConditions, setRiskConditions] = useState([blankRisk()]);

    // ── UI state ──────────────────────────────────────────────────────────────
    const [submitting, setSubmitting] = useState(false);
    const [errors,     setErrors]     = useState({});
    const [docStatus,  setDocStatus]  = useState(null);

    const isHazardReport = type === 'Hazard Report';
    const isPTO          = type === 'Planned Task Observation';

    const limitMember   = limitParam?.max_item_member              ?? 5;
    const maxPositive   = limitParam?.max_item_positive_condition  ?? 5;
    const maxRisk       = limitParam?.max_item_risk_condition      ?? 0;

    // ── 1. Load all master data on mount via single endpoint ─────────────────
    useEffect(() => {
        setMasterLoading(true);

        // master-data returns ccows, companies, categories, kta_tta, potencies,
        // employees_internal, employees_external, params, questions, types
        Promise.all([
            axios.get('/api/field-leadership/master-data').catch(() => ({ data: { result: {} } })),
            axios.get('/api/field-leadership/masters/limit-parameters').catch(() => ({ data: { result: null } })),
        ]).then(([md, lim]) => {
            const r = md.data?.result ?? {};
            setCcows(r.ccows                    ?? []);
            setCompanies(r.companies            ?? []);
            setCategories(r.categories          ?? []);
            setTypeKtaTta(r.kta_tta             ?? []);
            setPotencies(r.potencies            ?? []);
            setMemberInternals(r.employees_internal               ?? []);
            setMemberContractors(r.employees_contractor           ?? []);
            setMemberSubcontractors(r.employees_subcontractor     ?? []);
            setMemberSubsubcontractors(r.employees_subsubcontractor ?? []);
            setMemberExternals(r.employees_external               ?? []);
            if (!isEdit && r.current_user_member) {
                setMembers(prev => resolveInitialMembers({
                    isEdit,
                    currentMembers: prev,
                    currentUserMember: r.current_user_member,
                }));
            }
            setLimitParam(lim.data?.result      ?? null);
        }).finally(() => setMasterLoading(false));
    }, []);

    // ── 2. Load existing observation for edit ─────────────────────────────────
    useEffect(() => {
        if (!isEdit) return;

        axios.get(`/api/field-leadership/${editId}`)
            .then(res => {
                const d = res.data?.result;
                if (!d) return;

                const obs = d.observation;
                setDocStatus(obs.status ?? null);

                // Populate header fields
                setDate(obs.date ?? '');
                setCcowId(obs.ccow_id ?? '');
                setCompanyId(obs.company_id ?? '');
                setDetailCompany(obs.detail_company ?? '');
                setDepartmentId(obs.department_id ?? '');
                setSectionId(obs.section_id ?? '');
                setAreaLocationId(obs.area_location_id ?? '');
                setDetailLocation(obs.detail_location ?? '');
                setPjaId(obs.pja_id ?? '');
                setPjoId(obs.pjo_id ?? '');
                setIsAreaSuitable(!!obs.is_area_suitable);
                setIsImmediateAction(!!obs.is_immediate_action);
                setType(obs.type ?? 'Planned Task Observation');
                setJob(obs.job ?? '');
                setVisitTime(obs.visit_time ? String(obs.visit_time) : '');
                setPersonilOnReview(obs.personil_on_review ? String(obs.personil_on_review) : '');
                setPersonilOnReviewName(obs.personil_on_review_name ?? '');

                // Members
                if (d.members?.length) {
                    setMembers(d.members.map(m => ({ type: m.type, employee_id: m.employee_id })));
                }

                // Positives
                if (d.positives?.length) {
                    setPositiveConditions(d.positives.map(p => ({
                        id:            p.id,
                        description:   p.description || '',
                        existingFiles: p.files || [],
                        files:         [],
                    })));
                }

                // PTO Questions
                if (d.question_ptos?.length) {
                    const newAnswers = { ...answers };
                    d.question_ptos.forEach((q, idx) => {
                        const key = PTO_QUESTIONS[idx]?.key;
                        if (key) {
                            newAnswers[key] = {
                                question:    PTO_QUESTIONS[idx].text,
                                answer:      q.answer ?? '',
                                description: q.description ?? '',
                            };
                        }
                    });
                    setAnswers(newAnswers);
                }

                // Risks
                if (d.risks?.length) {
                    setHasRiskObserved(true);
                    setRiskConditions(d.risks.map(r => ({
                        id:              r.id,
                        description:     r.risk_condition ?? '',
                        category_id:     r.category_id   ?? '',
                        type_id:         r.type_id        ?? '',
                        potency_id:      r.potency_id     ?? '',
                        due_date:        r.due_date        ?? '',
                        repaired:        !!(r.repair_action),
                        repair_action:   r.repair_action  ?? '',
                        type_action:     r.type_action    ?? '',
                        supervisor:      r.supervisor     ?? '',
                        files:           [],
                        filesCA:         [],
                        existingFiles:   (r.files || []).filter(f => f.type === 'Temuan Risiko'),
                        existingFilesCA: (r.files || []).filter(f => f.type === 'Tindakan Perbaikan'),
                    })));
                } else {
                    setHasRiskObserved(false);
                }
            })
            .catch(err => console.error('Load edit data failed', err));
    }, [editId, isEdit]);

    // ── 3. Departments — no company_id FK, load all once ───────────────────
    useEffect(() => {
        axios.get('/api/field-leadership/masters/departments')
            .then(res => setDepartmentsList(res.data?.result ?? []))
            .catch(() => setDepartmentsList([]));
    }, []);

    // ── 4. Sections — filter by department ───────────────────────────────────
    useEffect(() => {
        if (!departmentId) { setSectionsList([]); setSectionId(''); return; }
        axios.get('/api/field-leadership/masters/sections', { params: { department_id: departmentId } })
            .then(res => setSectionsList(res.data?.result ?? []))
            .catch(() => setSectionsList([]));
    }, [departmentId]);

    // ── 5. Locations + PJA — filtered by section via pivot tables ──────────────
    useEffect(() => {
        const params = sectionId ? { section_id: sectionId } : {};
        if (!sectionId) {
            setAreaLocationsList([]);
            setAreaLocationId('');
            setPjaList([]);
            setPjaId('');
            return;
        }
        Promise.all([
            axios.get('/api/field-leadership/masters/locations', { params }),
            axios.get('/api/field-leadership/masters/pja',       { params }),
        ]).then(([loc, pja]) => {
            setAreaLocationsList(loc.data?.result ?? []);
            setPjaList(pja.data?.result ?? []);
        }).catch(() => {});
    }, [sectionId]);

    // Auto-cek kesesuaian area dari areaLocationId dan pjaId
    useEffect(() => {
        if (!areaLocationId || !pjaId) {
            if (!editId) setIsAreaSuitable(false);
            return;
        }

        const selectedPja = pjaList.find(p => String(p.id) === String(pjaId));
        if (selectedPja) {
            const locIds = selectedPja.location_ids
                ? selectedPja.location_ids.split(',').map(s => s.trim())
                : [];
            const suitable = locIds.includes(String(areaLocationId));
            setIsAreaSuitable(suitable);
        }
    }, [areaLocationId, pjaId, pjaList, editId]);

    // Auto-pilih PJA jika areaLocationId dipilih dan pjaId masih kosong
    useEffect(() => {
        if (!areaLocationId || pjaId || !pjaList.length) return;
        const matchingPja = pjaList.find(p => {
            if (!p.location_ids) return false;
            const ids = p.location_ids.split(',').map(s => s.trim());
            return ids.includes(String(areaLocationId));
        });
        if (matchingPja) {
            setPjaId(matchingPja.id);
            setIsAreaSuitable(true);
        }
    }, [areaLocationId, pjaId, pjaList]);

    // Auto-fill detailCompany, pjoId, dan ccowId ketika companyId berubah
    useEffect(() => {
        if (!companyId) {
            setDetailCompany('');
            setPjoId('');
            setCcowId('');
            return;
        }
        const comp = companies.find(c => String(c.id) === String(companyId));
        if (comp) {
            setDetailCompany(comp.company_name ?? comp.name ?? '');
            if (comp.user_id) setPjoId(comp.user_id);
            const resolvedCcow = comp.ccow_id || comp.parent_company_id || (String(comp.type || '').toUpperCase() === 'INTERNAL' ? comp.id : '');
            if (resolvedCcow) setCcowId(resolvedCcow);
        }
    }, [companyId, companies]);

    // ── 4. Member helpers ─────────────────────────────────────────────────────
    const addMember = () => {
        if (!limitMember || members.length < limitMember) {
            setMembers(prev => [...prev, { type: '', employee_id: '' }]);
        }
    };
    const removeMember = (idx) => {
        if (members.length > 1) setMembers(prev => prev.filter((_, i) => i !== idx));
    };
    const updateMember = (idx, field, value) => {
        setMembers(prev => {
            const next = [...prev];
            next[idx] = { ...next[idx], [field]: value };
            if (field === 'type') next[idx].employee_id = '';
            return next;
        });
    };

    // ── 5. Positive condition helpers ─────────────────────────────────────────
    const addPositiveCondition = () => {
        if (!maxPositive || positiveConditions.length < maxPositive) {
            setPositiveConditions(prev => [...prev, { description: '', files: [], existingFiles: [] }]);
        }
    };
    const removePositiveCondition = (idx) => {
        if (positiveConditions.length > 1) setPositiveConditions(prev => prev.filter((_, i) => i !== idx));
    };
    const updatePositiveCondition = (idx, fieldOrValue, maybeValue) => {
        setPositiveConditions(prev => {
            const next = [...prev];
            if (maybeValue !== undefined) {
                next[idx] = { ...next[idx], [fieldOrValue]: maybeValue };
            } else if (typeof fieldOrValue === 'object' && fieldOrValue !== null) {
                next[idx] = { ...next[idx], ...fieldOrValue };
            } else {
                next[idx] = { ...next[idx], description: fieldOrValue };
            }
            return next;
        });
    };

    // ── 6. Risk condition helpers ─────────────────────────────────────────────
    const updateHasRiskObserved = (val) => {
        setHasRiskObserved(val);
        if (val && (!riskConditions || riskConditions.length === 0)) {
            setRiskConditions([blankRisk(categories, isHazardReport)]);
        }
    };

    // ── Otomatisasi buka/tutup temuan risiko berdasarkan jawaban PTO ───────────
    const hasNegativePtoAnswer = useMemo(() => {
        if (type !== 'Planned Task Observation') return false;
        return Object.values(answers).some(a => a?.answer === 'Tidak');
    }, [type, answers]);

    const prevHasNegativeRef = useRef(false);

    useEffect(() => {
        if (hasNegativePtoAnswer && !prevHasNegativeRef.current) {
            // Transisi false -> true: otomatis buka form temuan risiko (YA)
            updateHasRiskObserved(true);
        } else if (!hasNegativePtoAnswer && prevHasNegativeRef.current) {
            // Transisi true -> false: otomatis tutup form temuan risiko (TIDAK)
            updateHasRiskObserved(false);
        }
        prevHasNegativeRef.current = hasNegativePtoAnswer;
    }, [hasNegativePtoAnswer]);
    const addRiskCondition = () => {
        if (!maxRisk || riskConditions.length < maxRisk) {
            setRiskConditions(prev => [...prev, blankRisk(categories, isHazardReport)]);
        }
    };
    const removeRiskCondition = (idx) => {
        if (riskConditions.length > 1) setRiskConditions(prev => prev.filter((_, i) => i !== idx));
    };
    const updateRiskCondition = (idx, field, value) => {
        setRiskConditions(prev => {
            const next = [...prev];
            next[idx] = { ...next[idx], [field]: value };
            return next;
        });
    };

    // ── 7. Submit ─────────────────────────────────────────────────────────────
    /**
     * @param {'Draft'|'Publish'} submitType
     */
    const handleSubmit = useCallback(async (submitType) => {
        setSubmitting(true);

        // ── Frontend validation ───────────────────────────────────────────────
        const frontendErrors = {};
        const isPublish = submitType === 'Publish';
        const riskRequired = isHazardReport || hasRiskObserved;

        // Validasi dasar (berlaku baik Draft maupun Publish)
        if (!date)      frontendErrors.date       = ['Tanggal wajib diisi.'];
        if (!companyId) frontendErrors.company_id = ['Perusahaan wajib dipilih.'];
        if (!pjaId)     frontendErrors.pja_id     = ['Penanggung Jawab Area wajib dipilih.'];
        if (visitTime && parseInt(visitTime, 10) > 30) {
            frontendErrors.visit_time = ['Jumlah waktu kunjungan maksimal 30 menit.'];
        }
        if (personilOnReview && parseInt(personilOnReview, 10) > 5) {
            frontendErrors.personil_on_review = ['Jumlah personil yang diamati maksimal 5 orang.'];
        }

        if (isPublish) {
            if (!departmentId) frontendErrors.department_id = ['Department wajib dipilih.'];
            if (!sectionId)    frontendErrors.section_id    = ['Section wajib dipilih.'];
            if (!areaLocationId) frontendErrors.area_location_id = ['Area lokasi wajib dipilih.'];
            if (!detailLocation || !detailLocation.trim()) frontendErrors.detail_location = ['Detail lokasi wajib diisi.'];
            if (!type)         frontendErrors.type          = ['Jenis Field Leadership wajib dipilih.'];
            if (personilOnReview === '' || personilOnReview === null || personilOnReview === undefined) {
                frontendErrors.personil_on_review = ['Jumlah personil yang diamati wajib diisi.'];
            } else if (parseInt(personilOnReview, 10) > 5) {
                frontendErrors.personil_on_review = ['Jumlah personil yang diamati maksimal 5 orang.'];
            }
            if (!personilOnReviewName || !personilOnReviewName.trim()) {
                frontendErrors.personil_on_review_name = ['Nama personil yang diamati wajib diisi.'];
            }
            if (!job || !job.trim()) {
                frontendErrors.job = ['Tugas / SOP / WI yang diamati wajib diisi.'];
            }
            if (!visitTime || parseInt(visitTime, 10) <= 0) {
                frontendErrors.visit_time = ['Jumlah waktu kunjungan minimal 1 menit.'];
            } else if (parseInt(visitTime, 10) > 30) {
                frontendErrors.visit_time = ['Jumlah waktu kunjungan maksimal 30 menit.'];
            }

            // Anggota Tim (minimal 1)
            const filledMembers = members.filter(m => m.type || m.employee_id);
            if (filledMembers.length === 0) {
                frontendErrors.members = ['Minimal 1 anggota tim wajib ditambahkan.'];
            } else {
                members.forEach((m, idx) => {
                    if (!m.type) frontendErrors[`members.${idx}.type`] = ['Tipe anggota wajib dipilih.'];
                    if (!m.employee_id) frontendErrors[`members.${idx}.employee_id`] = ['Nama anggota tim wajib dipilih.'];
                });
            }

            // Kondisi Positif (minimal 1, khusus non-hazard)
            if (!isHazardReport) {
                const filledPositives = positiveConditions.filter(p => p.description && p.description.trim());
                if (filledPositives.length === 0) {
                    frontendErrors.positives = ['Minimal 1 kondisi positif wajib diisi.'];
                }
            }

            // Pertanyaan PTO (khusus PTO)
            if (isPTO) {
                PTO_QUESTIONS.forEach((q, idx) => {
                    if (q.has_answer && !answers[q.key]?.answer) {
                        frontendErrors[`questions.${idx}.answer`] = ['Jawaban pertanyaan wajib dipilih.'];
                    }
                });
            }

            // Temuan Risiko & Lampiran
            if (riskRequired) {
                const filledRisks = riskConditions.filter(r => r.description && r.description.trim());
                if (filledRisks.length === 0) {
                    frontendErrors.risks = ['Minimal 1 temuan risiko wajib diisi.'];
                } else {
                    riskConditions.forEach((r, idx) => {
                        if (!r.description || !r.description.trim()) {
                            frontendErrors[`risks.${idx}.description`] = ['Deskripsi temuan risiko wajib diisi.'];
                        }
                        if (!isHazardReport && !r.category_id) {
                            frontendErrors[`risks.${idx}.category_id`] = ['Kategori risiko wajib dipilih.'];
                        }
                        if (!r.type_id) {
                            frontendErrors[`risks.${idx}.type_id`] = ['Jenis KTA / TTA wajib dipilih.'];
                        }
                        if (!r.potency_id) {
                            frontendErrors[`risks.${idx}.potency_id`] = ['Tingkat risiko / potensi wajib dipilih.'];
                        }

                        // Lampiran Temuan Risiko Wajib
                        const totalRiskFiles = (r.files?.length || 0) + (r.existingFiles?.length || 0);
                        if (totalRiskFiles === 0) {
                            frontendErrors[`risks.${idx}.files`] = ['Lampiran temuan risiko wajib diunggah.'];
                        }

                        // Tindakan perbaikan langsung
                        if (r.repaired) {
                            if (!r.repair_action || !r.repair_action.trim()) {
                                frontendErrors[`risks.${idx}.repair_action`] = ['Tindakan perbaikan wajib diisi.'];
                            }
                            if (!r.type_action) {
                                frontendErrors[`risks.${idx}.type_action`] = ['Jenis tindakan perbaikan wajib dipilih.'];
                            }
                            if (!r.supervisor || !r.supervisor.trim()) {
                                frontendErrors[`risks.${idx}.supervisor`] = ['Nama pengawas (yang melakukan perbaikan) wajib diisi.'];
                            }
                            const totalCaFiles = (r.filesCA?.length || 0) + (r.existingFilesCA?.length || 0);
                            if (totalCaFiles === 0) {
                                frontendErrors[`risks.${idx}.filesCA`] = ['Lampiran tindakan perbaikan wajib diunggah.'];
                            }
                        }
                    });
                }
            }
        }

        if (Object.keys(frontendErrors).length > 0) {
            setErrors(frontendErrors);
            setSubmitting(false);
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        setErrors({});

        // Build questions array (only for PTO)
        const formattedQuestions = isPTO
            ? PTO_QUESTIONS.map(q => ({
                question:    q.text,
                answer:      answers[q.key]?.answer      ?? '',
                description: answers[q.key]?.description ?? '',
            }))
            : [];

        const validMembers   = members.filter(m => m.type && m.employee_id);
        const validPositives = !isHazardReport ? positiveConditions.filter(p => p.description && p.description.trim()) : [];
        const kta_uta_id     = categories.find(c => c.name === 'Kondisi Tidak Aman')?.id ?? null;

        const validRisks = riskRequired
            ? riskConditions.filter(r => r.description && r.description.trim()).map((r, idx) => ({
                ...r,
                category_id:   isHazardReport ? kta_uta_id : (r.category_id || null),
                type_id:       r.type_id    || null,
                potency_id:    r.potency_id || null,
                due_date:      r.due_date,
                repaired:      r.repaired,
                repair_action: r.repaired ? (r.repair_action || '') : '',
                type_action:   r.repaired ? (r.type_action   || null) : null,
                supervisor:    r.repaired ? (r.supervisor    || null) : null,
                existing_file_ids:    (r.existingFiles || []).map(f => f.id),
                existing_file_ca_ids: (r.existingFilesCA || []).map(f => f.id),
            }))
            : [];

        // Build FormData to support file uploads
        const form = new FormData();
        const append = (key, val) => { if (val !== null && val !== undefined) form.append(key, val); };

        append('date',                    date);
        append('ccow_id',                 ccowId           || '');
        append('company_id',              companyId        || '');
        append('detail_company',          detailCompany);
        append('department_id',           departmentId     || '');
        append('section_id',              sectionId        || '');
        append('area_location_id',        areaLocationId   || '');
        append('detail_location',         detailLocation   || '');
        append('pja_id',                  pjaId);
        append('pjo_id',                  pjoId            || '');
        append('type',                    type);
        append('job',                     job              || '');
        append('visit_time',              visitTime ? parseInt(visitTime, 10) : '');
        append('is_area_suitable',        isAreaSuitable ? '1' : '0');
        append('is_immediate_action',     isImmediateAction ? '1' : '0');
        append('has_risk_condition',      riskRequired ? '1' : '0');
        append('personil_on_review',      personilOnReview     ? parseInt(personilOnReview, 10) : '');
        append('personil_on_review_name', personilOnReviewName || '');
        append('publish',                 submitType === 'Draft' ? 'Draft' : 'Publish');

        // Members
        validMembers.forEach((m, i) => {
            form.append(`members[${i}][type]`,        m.type);
            form.append(`members[${i}][employee_id]`, m.employee_id);
        });

        // Positives
        validPositives.forEach((p, i) => {
            if (p.id) form.append(`positives[${i}][id]`, p.id);
            form.append(`positives[${i}][description]`, p.description);

            (p.existingFiles || []).forEach(f => {
                form.append(`positives[${i}][existing_file_ids][]`, f.id);
            });
            (p.files || []).forEach(file => {
                form.append(`positives[${i}][files][]`, file);
            });
        });

        // Questions (PTO)
        formattedQuestions.forEach((q, i) => {
            form.append(`questions[${i}][question]`,    q.question);
            form.append(`questions[${i}][answer]`,      q.answer);
            form.append(`questions[${i}][description]`, q.description);
        });

        // Risks + file attachments
        validRisks.forEach((r, i) => {
            form.append(`risks[${i}][description]`,   r.description);
            form.append(`risks[${i}][category_id]`,   r.category_id   || '');
            form.append(`risks[${i}][type_id]`,       r.type_id       || '');
            form.append(`risks[${i}][potency_id]`,    r.potency_id    || '');
            form.append(`risks[${i}][due_date]`,      r.due_date      || '');
            form.append(`risks[${i}][repaired]`,      r.repaired ? '1' : '0');
            form.append(`risks[${i}][repair_action]`, r.repair_action || '');
            form.append(`risks[${i}][type_action]`,   r.type_action   || '');
            form.append(`risks[${i}][supervisor]`,    r.supervisor    || '');

            // File existing yang dipertahankan
            (r.existing_file_ids ?? []).forEach(fId => form.append(`risks[${i}][existing_file_ids][]`, fId));
            (r.existing_file_ca_ids ?? []).forEach(fId => form.append(`risks[${i}][existing_file_ca_ids][]`, fId));

            // Lampiran baru
            (r.files  ?? []).forEach(f => form.append(`risks[${i}][files][]`,   f));
            (r.filesCA ?? []).forEach(f => form.append(`risks[${i}][filesCA][]`, f));
        });

        const headers = { 'Content-Type': 'multipart/form-data' };

        try {
            if (isEdit) {
                await axios.post(`/api/field-leadership/${editId}?_method=PUT`, form, { headers });
            } else {
                await axios.post('/api/field-leadership', form, { headers });
            }
            router.visit('/field-leadership');
        } catch (err) {
            if (err.response?.status === 422) {
                setErrors(err.response.data?.errors ?? {});
                // Scroll to top so user sees the errors
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                alert('Terjadi kesalahan saat menyimpan data. Silakan coba lagi.');
            }
        } finally {
            setSubmitting(false);
        }
    }, [
        isEdit, editId, isPTO, isHazardReport,
        date, ccowId, companyId, detailCompany, departmentId, sectionId,
        areaLocationId, detailLocation, pjaId, pjoId, isAreaSuitable, isImmediateAction, type,
        job, visitTime, personilOnReview, personilOnReviewName,
        answers, members, positiveConditions, riskConditions, categories,
    ]);

    return {
        // Meta
        isEdit,
        docStatus,
        masterLoading,
        submitting,
        errors,

        // Master data
        limitParam,
        limitMember,
        maxPositive,
        maxRisk,
        ccows,
        companies,
        categories,
        typeKtaTta,
        potencies,
        memberInternals,
        memberContractors,
        memberSubcontractors,
        memberSubsubcontractors,
        memberExternals,

        // Cascading lists
        departmentsList,
        sectionsList,
        areaLocationsList,
        pjaList,

        // Form fields
        date,           setDate,
        ccowId,         setCcowId,
        companyId,      setCompanyId,
        detailCompany,  setDetailCompany,
        departmentId,   setDepartmentId,
        sectionId,      setSectionId,
        areaLocationId, setAreaLocationId,
        detailLocation, setDetailLocation,
        pjaId,          setPjaId,
        pjoId,          setPjoId,
        isAreaSuitable, setIsAreaSuitable,
        isImmediateAction, setIsImmediateAction,
        type,           setType,
        job,            setJob,
        visitTime,      setVisitTime,
        personilOnReview,     setPersonilOnReview,
        personilOnReviewName, setPersonilOnReviewName,

        // PTO
        isPTO,
        PTO_QUESTIONS,
        answers,        setAnswers,

        // Lists
        isHazardReport,
        hasRiskObserved,
        setHasRiskObserved: updateHasRiskObserved,
        hasNegativePtoAnswer,
        members,
        positiveConditions,
        riskConditions,

        // Member actions
        addMember, removeMember, updateMember,

        // Positive actions
        addPositiveCondition, removePositiveCondition, updatePositiveCondition,

        // Risk actions
        addRiskCondition, removeRiskCondition, updateRiskCondition,

        // Submit
        handleSubmit,
    };
}

import React, { useState, useEffect, useMemo } from 'react';
import { Head, usePage } from '@inertiajs/react';
import { AlertTriangle, ArrowLeft, CheckCircle2, Save, Send, Upload, X } from 'lucide-react';
import axios from 'axios';
import FileDropzone from '@/Components/FileDropzone';
import SearchableSelect from '@/Components/SearchableSelect';
import usePicaForm from './Hooks/usePicaForm';
import { checkAreaSuitability, resolveMatchingPja } from '../../Utils/pjaAreaMatcher';
import {
    buildAuditorOptions,
    formatAuditorBadgeLabel,
    buildPjaOptions,
    buildPjoOptions,
} from '../../Utils/picaUserOptions';

// Style disamakan dengan FieldLeadership Create.jsx:
// satu card besar (1100px) berisi section-section flat.
const S = {
    label: { fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' },
    input: { width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box' },
    textarea: { width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box', minHeight: '80px', resize: 'vertical' },
    title: { fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginTop: 0 },
    error: { fontSize: '11px', color: 'var(--danger)', marginTop: '4px' },
    card: { marginBottom: '32px' },
    dateInput: { width: '100%', maxWidth: '280px', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box' },
};
const row2 = { display: 'grid', gridTemplateColumns: 'repeat(2, minmax(0, 1fr))', gap: '16px' };

const SOURCES = [
    'Audit',
    'Field Leadership',
    'Inspeksi',
    'Meeting',
    'Monitoring',
    'NCR Report',
    'OSPEK',
    'Investigasi Kecelakaan',
    'Tujuan, Sasaran & Program',
];
const TYPES = [
    'Internal Audit',
    'Eksternal Audit',
    'Plan Task Observation (PTO)',
    'Take Time Talk (TTT)',
    'Hazard Report (HR)',
    'Inspeksi',
    'Meeting',
    'Monitoring - IHOH',
    'Monitoring - ENV',
    'NCR Report',
    'OSPEK',
    'Investigasi Kecelakaan',
    'Tujuan, Sasaran & Program',
];

const DEFAULT_TYPES_BY_SOURCE = {
    'Audit': ['Internal Audit', 'Eksternal Audit'],
    'Field Leadership': ['Plan Task Observation (PTO)', 'Take Time Talk (TTT)', 'Hazard Report (HR)'],
    'Inspeksi': ['Inspeksi'],
    'Meeting': ['Meeting'],
    'Monitoring': ['Monitoring - IHOH', 'Monitoring - ENV'],
    'NCR Report': ['NCR Report'],
    'OSPEK': ['OSPEK'],
    'Investigasi Kecelakaan': ['Investigasi Kecelakaan'],
    'Tujuan, Sasaran & Program': ['Tujuan, Sasaran & Program'],
};

export default function EditPica() {
    const { id } = usePage().props;
    const {
        form, setField, setFields,
        newFiles, addFiles, removeNewFile,
        existingFiles, removeExistingFile,
        errors, submitting, handleSubmit,
        masterData, loadingDoc, isLocked, lockedReason, docData,
    } = usePicaForm(id);

    const [showConfirm, setShowConfirm]       = useState(false);
    const [pendingAction, setPendingAction]   = useState('draft');
    const [customAuditor, setCustomAuditor]   = useState('');

    const sourceList = masterData.sources?.length ? masterData.sources : SOURCES;
    const sourceOptions = useMemo(() => {
        const list = [...sourceList];
        if (form.source && !list.includes(form.source)) {
            list.push(form.source);
        }
        return list.map(s => ({ id: s, name: s }));
    }, [sourceList, form.source]);

    const typesBySource = (masterData.typesBySource && Object.keys(masterData.typesBySource).length > 0)
        ? masterData.typesBySource
        : DEFAULT_TYPES_BY_SOURCE;

    const availableTypes = useMemo(() => {
        if (!form.source) return [];
        const matched = typesBySource[form.source] || [];
        if (form.type && !matched.includes(form.type)) {
            return [...matched, form.type];
        }
        return matched;
    }, [form.source, form.type, typesBySource]);

    const typeOptions = useMemo(() => availableTypes.map(t => ({ id: t, name: t })), [availableTypes]);

    const handleSourceChange = (val) => {
        setField('source', val);
        const valid = typesBySource[val] || [];
        if (valid.length === 1) {
            setField('type', valid[0]);
        } else if (!valid.includes(form.type)) {
            setField('type', '');
        }
    };

    const companyList = masterData.companies || [];
    const companyOptions = useMemo(() => companyList.map(c => ({
        id: c.id,
        name: c.company_name || c.name,
    })), [companyList]);

    const deptList = masterData.departments?.length ? masterData.departments : masterData.sections || [];
    const departmentOptions = useMemo(() => deptList.map(d => ({
        id: d.id,
        name: d.name,
    })), [deptList]);

    const locationList = masterData.locations || [];
    const filteredLocations = useMemo(() => {
        let list = locationList;
        if (form.department_id) {
            const matched = list.filter(l =>
                l.department_id === form.department_id ||
                (Array.isArray(l.department_ids) && l.department_ids.includes(form.department_id))
            );
            if (matched.length > 0) list = matched;
        }
        if (form.location_id && !list.some(l => l.id === form.location_id)) {
            const current = locationList.find(l => l.id === form.location_id);
            if (current) list = [current, ...list];
        }

        // Jika PJA sudah dipilih, prioritaskan area lokasi milik PJA tersebut di urutan teratas
        if (form.pja_id) {
            const mgr = (masterData.managers || []).find(m => m.id === form.pja_id);
            if (mgr?.location_ids?.length) {
                const pjaLocs = list.filter(l => mgr.location_ids.includes(l.id));
                const otherLocs = list.filter(l => !mgr.location_ids.includes(l.id));
                return [
                    ...pjaLocs,
                    ...otherLocs,
                ];
            }
        }

        return list;
    }, [locationList, form.department_id, form.location_id, form.pja_id, masterData.managers]);

    const locationOptions = useMemo(() => filteredLocations.map(l => ({
        id: l.id,
        name: l.name,
    })), [filteredLocations]);

    const auditorOptions = useMemo(
        () => buildAuditorOptions(masterData.users, form.company_id, masterData.amiCompanyId),
        [masterData.users, masterData.amiCompanyId, form.company_id]
    );

    const pjaOptions = useMemo(
        () => buildPjaOptions(masterData.managers, form.location_id, form.department_id, locationList, form.pja_id),
        [masterData.managers, form.location_id, form.department_id, form.pja_id, locationList]
    );

    // Auto-sync PJA hanya jika form.location_id dipilih dan form.pja_id masih kosong (mengikuti modul FieldLeadership)
    useEffect(() => {
        if (!form.location_id || form.pja_id || !locationList.length) return;
        const matchingPjaId = resolveMatchingPja(form.location_id, form.pja_id, masterData.managers);
        if (matchingPjaId) {
            setField('pja_id', matchingPjaId);
        }
    }, [form.location_id, form.pja_id, locationList, masterData.managers]);

    const isAreaSuitable = useMemo(() => {
        return checkAreaSuitability(form.location_id, form.pja_id, masterData.managers);
    }, [form.pja_id, form.location_id, masterData.managers]);

    const handleLocationChange = (val) => {
        const updates = { location_id: val };
        const selectedLoc = locationList.find(l => String(l.id) === String(val));
        if (selectedLoc) {
            if (selectedLoc.section_id) {
                updates.section_id = selectedLoc.section_id;
            }
            if (!form.department_id && selectedLoc.department_id) {
                updates.department_id = selectedLoc.department_id;
            }
            // Auto-select PJA hanya jika pja_id belum dipilih sama sekali
            if (!form.pja_id) {
                const matchingPjaId = resolveMatchingPja(val, form.pja_id, masterData.managers);
                if (matchingPjaId) {
                    updates.pja_id = matchingPjaId;
                }
            }
        }
        setFields(updates);
    };

    const handlePjaChange = (val) => {
        // Pemilihan PJA tidak boleh menimpa atau mengubah location_id yang dipilih user (mengikuti modul FieldLeadership)
        setField('pja_id', val);
    };

    const pjoOptions = useMemo(
        () => buildPjoOptions(masterData.users, form.pjo_id),
        [masterData.users, form.pjo_id]
    );

    const onSubmit = async () => {
        const ok = await handleSubmit(null, pendingAction);
        if (ok) {
            if (pendingAction === 'submit') {
                try {
                    await axios.post(`/api/pica/documents/${id}/approval`, { action: 'submit' });
                } catch (err) {}
            }
            window.location.href = `/pica/detail/${id}`;
        }
        setShowConfirm(false);
    };

    if (loadingDoc) {
        return (
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', minHeight: '100vh' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-secondary)' }}>Memuat data...</span>
            </div>
        );
    }

    if (isLocked) {
        return (
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', minHeight: '100vh', flexDirection: 'column', gap: '12px' }}>
                <AlertTriangle size={32} style={{ color: '#f59e0b' }} />
                <p style={{ fontSize: '14px', fontWeight: 700, color: 'var(--text-primary)' }}>Dokumen tidak dapat diedit</p>
                <p style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>{lockedReason || 'Dokumen tidak dapat diedit.'}</p>
                <a href={`/pica/detail/${id}`} style={{ padding: '8px 16px', border: '1px solid var(--border-color)', borderRadius: '8px', fontSize: '13px', textDecoration: 'none', color: 'var(--primary)', fontWeight: 600 }}>Kembali ke Detail</a>
            </div>
        );
    }

    return (
        <>
            <Head title="Edit PICA" />

            <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
                {/* Back navigation — gaya FieldLeadership CreateHeader */}
                <div style={{
                    display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                    marginBottom: '24px', borderBottom: '1px solid var(--border-color)',
                    paddingBottom: '12px', maxWidth: '1100px', margin: '0 auto 24px auto',
                }}>
                    <a
                        href={`/pica/detail/${id}`}
                        style={{
                            display: 'inline-flex', alignItems: 'center', gap: '8px',
                            color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px',
                        }}
                    >
                        <ArrowLeft size={16} /> Kembali ke Detail
                    </a>
                    <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>
                        Siklus Pembaharuan PICA
                    </span>
                </div>

                <div style={{ display: 'flex', justifyContent: 'center' }}>
                <div style={{ width: '100%', maxWidth: '1100px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px', boxShadow: 'var(--shadow-premium)' }}>

                <div style={S.card}>
                    <p style={S.title}>Informasi Dasar</p>
                    <div style={{ ...row2, marginBottom: '16px' }}>
                        <div>
                            <label style={S.label}>Source <span style={{ color: 'var(--danger)' }}>*</span></label>
                            <SearchableSelect
                                options={sourceOptions}
                                value={form.source}
                                onChange={handleSourceChange}
                                placeholder="Pilih source..."
                                triggerStyle={{ minHeight: '38px', fontSize: '12px' }}
                            />
                            {errors.source && <p style={S.error}>{errors.source}</p>}
                        </div>
                        <div>
                            <label style={S.label}>Tipe PICA</label>
                            <SearchableSelect
                                options={typeOptions}
                                value={form.type}
                                onChange={val => setField('type', val)}
                                placeholder={form.source ? "Pilih tipe..." : "Pilih source terlebih dahulu"}
                                disabled={!form.source}
                                triggerStyle={{ minHeight: '38px', fontSize: '12px' }}
                            />
                        </div>
                    </div>
                    <div>
                        <label style={S.label}>Tanggal Temuan</label>
                        <input type="date" value={form.date} onChange={e => setField('date', e.target.value)} style={S.dateInput} />
                    </div>
                </div>

                <div style={S.card}>
                    <p style={S.title}>Detail Perusahaan & Lokasi</p>
                    <div style={{ ...row2, marginBottom: '16px' }}>
                        <div>
                            <label style={S.label}>Perusahaan <span style={{ color: 'var(--danger)' }}>*</span></label>
                            <SearchableSelect
                                options={companyOptions}
                                value={form.company_id}
                                onChange={val => setField('company_id', val)}
                                placeholder="Pilih perusahaan..."
                                triggerStyle={{ minHeight: '38px', fontSize: '12px' }}
                            />
                            {errors.company_id && <p style={S.error}>{errors.company_id}</p>}
                        </div>
                        <div>
                            <label style={S.label}>Departemen</label>
                            <SearchableSelect
                                options={departmentOptions}
                                value={form.department_id}
                                onChange={val => {
                                    setField('department_id', val);
                                    if (form.location_id) {
                                        const currentLoc = locationList.find(l => l.id === form.location_id);
                                        const isMatch = currentLoc && (
                                            currentLoc.department_id === val ||
                                            (Array.isArray(currentLoc.department_ids) && currentLoc.department_ids.includes(val))
                                        );
                                        if (!isMatch) {
                                            setField('location_id', '');
                                            setField('section_id', '');
                                        }
                                    }
                                }}
                                placeholder="Pilih departemen..."
                                triggerStyle={{ minHeight: '38px', fontSize: '12px' }}
                            />
                        </div>
                    </div>
                    <div style={{ ...row2, marginBottom: '16px' }}>
                        <div>
                            <label style={S.label}>Lokasi</label>
                            <SearchableSelect
                                options={locationOptions}
                                value={form.location_id}
                                onChange={handleLocationChange}
                                placeholder={form.department_id ? "Pilih lokasi..." : "Pilih departemen atau lokasi..."}
                                triggerStyle={{ minHeight: '38px', fontSize: '12px' }}
                            />
                            {form.department_id && (
                                <p style={{ fontSize: '10px', color: '#64748b', marginTop: '4px' }}>
                                    {filteredLocations.length !== locationList.length
                                        ? `${filteredLocations.length} area lokasi tersedia untuk departemen ini.`
                                        : 'Menampilkan semua area lokasi (departemen ini belum memiliki pemetaan lokasi khusus).'}
                                </p>
                            )}
                        </div>
                        <div>
                            <label style={S.label}>Detail Lokasi</label>
                            <input type="text" value={form.location_detail} onChange={e => setField('location_detail', e.target.value)} style={{ ...S.input, height: '38px' }} placeholder="Detail lokasi" />
                        </div>
                    </div>
                    <div style={{ marginBottom: '16px' }}>
                        <label style={S.label}>Auditor / Inspektor (Multi)</label>
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px', marginBottom: '8px' }}>
                            <div>
                                <SearchableSelect
                                    options={auditorOptions}
                                    value=""
                                    onChange={val => {
                                        if (val && !form.auditors.includes(val)) {
                                            setField('auditors', [...form.auditors, val]);
                                        }
                                    }}
                                    placeholder="Pilih auditor terdaftar..."
                                    triggerStyle={{ minHeight: '38px', fontSize: '12px' }}
                                />
                            </div>
                            <div>
                                <input
                                    type="text"
                                    placeholder="Atau ketik nama manual + Enter"
                                    value={customAuditor}
                                    onChange={e => setCustomAuditor(e.target.value)}
                                    onKeyDown={e => {
                                        if (e.key === 'Enter') {
                                            e.preventDefault();
                                            const val = customAuditor.trim();
                                            if (val && !form.auditors.includes(val)) {
                                                setField('auditors', [...form.auditors, val]);
                                            }
                                            setCustomAuditor('');
                                        }
                                    }}
                                    style={{ ...S.input, height: '38px' }}
                                />
                            </div>
                        </div>
                        {form.auditors.length > 0 && (
                            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px' }}>
                                {form.auditors.map((aud, idx) => {
                                    const label = formatAuditorBadgeLabel(aud, masterData.users);
                                    return (
                                        <span key={idx} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', backgroundColor: '#eff6ff', border: '1px solid #bfdbfe', color: '#1e40af', padding: '4px 10px', borderRadius: '16px', fontSize: '11px', fontWeight: 600 }}>
                                            {label}
                                            <button type="button" onClick={() => setField('auditors', form.auditors.filter((_, i) => i !== idx))} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#1e40af', display: 'flex', padding: 0 }}><X size={12} /></button>
                                        </span>
                                    );
                                })}
                            </div>
                        )}
                        <div style={{ fontSize: '10px', color: '#64748b', marginTop: '4px' }}>
                            Nama auditor difilter sesuai perusahaan/CCOW yang dipilih. Pilih dari daftar atau ketik nama manual lalu tekan Enter.
                        </div>
                    </div>
                </div>

                <div style={S.card}>
                    <p style={S.title}>Detail Temuan</p>
                    <div style={{ marginBottom: '16px' }}>
                        <label style={S.label}>Deskripsi Non-Compliance <span style={{ color: 'var(--danger)' }}>*</span></label>
                        <textarea value={form.non_compliance} onChange={e => setField('non_compliance', e.target.value)} style={S.textarea} />
                        {errors.non_compliance && <p style={S.error}>{errors.non_compliance}</p>}
                    </div>
                    <div style={{ marginBottom: '16px' }}>
                        <label style={S.label}>Akar Masalah</label>
                        <textarea value={form.non_compliance_root_cause} onChange={e => setField('non_compliance_root_cause', e.target.value)} style={S.textarea} />
                    </div>
                    <div>
                        <label style={S.label}>Corrective Action <span style={{ color: 'var(--danger)' }}>*</span></label>
                        <textarea value={form.corrective_action} onChange={e => setField('corrective_action', e.target.value)} style={S.textarea} />
                        {errors.corrective_action && <p style={S.error}>{errors.corrective_action}</p>}
                    </div>
                </div>

                <div style={S.card}>
                    <p style={S.title}>Target & Penanggung Jawab</p>
                    <div style={{ ...row2, marginBottom: '16px' }}>
                        <div style={{ minWidth: 0 }}>
                            <label style={S.label}>Target Tanggal Selesai <span style={{ color: 'var(--danger)' }}>*</span></label>
                            <input type="date" value={form.target_settlement_date} onChange={e => setField('target_settlement_date', e.target.value)} style={S.dateInput} />
                            {errors.target_settlement_date && <p style={S.error}>{errors.target_settlement_date}</p>}
                        </div>
                        <div style={{ minWidth: 0 }}>
                            <label style={S.label}>Catatan (Remarks)</label>
                            <input type="text" value={form.remarks} onChange={e => setField('remarks', e.target.value)} style={S.input} />
                        </div>
                    </div>
                    <div style={row2}>
                        <div style={{ minWidth: 0 }}>
                            <label style={S.label}>PJA (Penanggung Jawab Area)</label>
                            <SearchableSelect
                                options={pjaOptions}
                                value={form.pja_id}
                                onChange={handlePjaChange}
                                placeholder="Pilih PJA..."
                                triggerStyle={{ minHeight: '38px', fontSize: '12px' }}
                            />
                            {errors.pja_id && <p style={S.error}>{errors.pja_id}</p>}
                            {form.pja_id && form.location_id && (
                                <div style={{
                                    marginTop: '8px',
                                    padding: '6px 10px',
                                    borderRadius: '6px',
                                    fontSize: '11px',
                                    display: 'flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    backgroundColor: isAreaSuitable ? 'rgba(34, 197, 94, 0.08)' : 'rgba(239, 68, 68, 0.08)',
                                    border: `1px solid ${isAreaSuitable ? 'rgba(34, 197, 94, 0.25)' : 'rgba(239, 68, 68, 0.25)'}`,
                                    color: isAreaSuitable ? '#16a34a' : '#dc2626',
                                    fontWeight: 600,
                                    width: '100%',
                                    boxSizing: 'border-box',
                                }}>
                                    {isAreaSuitable ? (
                                        <>
                                            <CheckCircle2 size={14} style={{ flexShrink: 0 }} />
                                            <span>Area kerja sesuai dengan PJA yang ditunjuk.</span>
                                        </>
                                    ) : (
                                        <>
                                            <AlertTriangle size={14} style={{ flexShrink: 0 }} />
                                            <span>Area kerja tidak sesuai dengan PJA yang ditunjuk (salah area).</span>
                                        </>
                                    )}
                                </div>
                            )}
                        </div>
                        <div style={{ minWidth: 0 }}>
                            <label style={S.label}>KTT / PJO</label>
                            <SearchableSelect
                                options={pjoOptions}
                                value={form.pjo_id}
                                onChange={val => setField('pjo_id', val)}
                                placeholder="Pilih KTT / PJO..."
                                triggerStyle={{ minHeight: '38px', fontSize: '12px' }}
                            />
                        </div>
                    </div>
                </div>

                <div style={S.card}>
                    <p style={S.title}>File Lampiran</p>
                    {existingFiles.length > 0 && (
                        <div style={{ marginBottom: '12px' }}>
                            <p style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '8px' }}>FILE EXISTING</p>
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                                {existingFiles.map(f => (
                                    <div key={f.id} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '8px 12px', backgroundColor: '#f1f5f9', borderRadius: '6px', fontSize: '12px' }}>
                                        <span style={{ color: 'var(--text-primary)' }}>{f.file ? f.file.split('/').pop() : f.id}</span>
                                        <button
                                            type="button"
                                            onClick={async () => {
                                                if (window.confirm('Hapus lampiran ini?')) {
                                                    removeExistingFile(f.id);
                                                    try {
                                                        await axios.delete(`/api/pica/files/${f.id}`);
                                                    } catch {}
                                                }
                                            }}
                                            style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#ef4444', fontSize: '12px', fontWeight: 600 }}
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}
                    <FileDropzone onFileDrop={addFiles} accept=".pdf,.png,.jpg,.jpeg,.doc,.docx" />
                    {newFiles.length > 0 && (
                        <div style={{ marginTop: '12px', display: 'flex', flexDirection: 'column', gap: '6px' }}>
                            {newFiles.map((f, i) => (
                                <div key={i} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '8px 12px', backgroundColor: '#f1f5f9', borderRadius: '6px', fontSize: '12px' }}>
                                    <span>{f.name}</span>
                                    <button type="button" onClick={() => removeNewFile(i)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#ef4444', fontSize: '12px', fontWeight: 600 }}>Hapus</button>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                {/* Footer — gaya FieldLeadership CreateFooter */}
                <div style={{
                    borderTop: '1px solid var(--border-color)',
                    paddingTop: '24px',
                    display: 'flex', justifyContent: 'flex-end',
                    alignItems: 'center', gap: '12px',
                    flexWrap: 'wrap',
                }}>
                    <a
                        href={`/pica/detail/${id}`}
                        style={{
                            display: 'inline-flex', alignItems: 'center',
                            height: '40px', padding: '0 20px',
                            border: '1px solid var(--border-color)', borderRadius: '8px',
                            textDecoration: 'none', color: 'var(--text-secondary)',
                            fontSize: '12px', fontWeight: 600,
                        }}
                    >
                        Batal
                    </a>
                    <button
                        type="button"
                        onClick={() => { setPendingAction('draft'); setShowConfirm(true); }}
                        disabled={submitting}
                        style={{
                            height: '40px', padding: '0 20px',
                            backgroundColor: '#e2e8f0', border: 'none', borderRadius: '8px',
                            color: 'var(--text-primary)', fontSize: '12px', fontWeight: 600,
                            cursor: submitting ? 'not-allowed' : 'pointer',
                            opacity: submitting ? 0.7 : 1,
                            display: 'inline-flex', alignItems: 'center', gap: '6px',
                        }}
                    >
                        <Save size={13} />
                        {submitting && pendingAction === 'draft' ? 'Menyimpan...' : 'Simpan Draft'}
                    </button>
                    <button
                        type="button"
                        onClick={() => { setPendingAction('submit'); setShowConfirm(true); }}
                        disabled={submitting}
                        style={{
                            height: '40px', padding: '0 24px',
                            backgroundColor: 'var(--primary)', border: 'none', borderRadius: '8px',
                            color: '#fff', fontSize: '12px', fontWeight: 600,
                            cursor: submitting ? 'not-allowed' : 'pointer',
                            opacity: submitting ? 0.7 : 1,
                            display: 'inline-flex', alignItems: 'center', gap: '6px',
                        }}
                    >
                        <Send size={13} />
                        {submitting && pendingAction === 'submit' ? 'Mengirim...' : (
                            docData?.requested === 'Return Document' ? 'Kirim Perbaikan' : 'Submit for Review'
                        )}
                    </button>
                </div>

                </div>
                </div>
            </div>

            {showConfirm && (
                <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.6)', backdropFilter: 'blur(4px)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000 }}>
                    <div style={{ backgroundColor: '#fff', borderRadius: '16px', padding: '28px', maxWidth: '420px', width: '90%' }}>
                        <h3 style={{ fontSize: '15px', fontWeight: 800, margin: '0 0 8px 0' }}>
                            {pendingAction === 'submit'
                                ? (docData?.requested === 'Return Document' ? 'Konfirmasi Kirim Perbaikan' : 'Konfirmasi Submit for Review')
                                : 'Konfirmasi Simpan Perubahan'}
                        </h3>
                        <p style={{ fontSize: '13px', color: 'var(--text-secondary)', margin: '0 0 20px 0' }}>
                            {pendingAction === 'submit'
                                ? (docData?.requested === 'Return Document'
                                    ? 'Dokumen perbaikan akan dikirim kembali untuk review. Lanjutkan?'
                                    : 'Dokumen akan diajukan ke PJA untuk direview. Lanjutkan?')
                                : 'Perubahan akan disimpan sebagai draft. Lanjutkan?'}
                        </p>
                        <div style={{ display: 'flex', gap: '10px', justifyContent: 'flex-end' }}>
                            <button onClick={() => setShowConfirm(false)} style={{ padding: '8px 16px', border: '1px solid var(--border-color)', borderRadius: '8px', fontSize: '13px', fontWeight: 600, cursor: 'pointer', backgroundColor: '#fff' }}>Batal</button>
                            <button onClick={onSubmit} disabled={submitting} style={{ padding: '8px 20px', background: 'linear-gradient(135deg, #1d4ed8, #153B73)', color: '#fff', border: 'none', borderRadius: '8px', fontSize: '13px', fontWeight: 700, cursor: 'pointer' }}>
                                {submitting ? 'Memproses...' : (pendingAction === 'submit' ? 'Ya, Kirim' : 'Ya, Simpan')}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
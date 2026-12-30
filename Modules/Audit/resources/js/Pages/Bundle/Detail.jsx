import { Head } from '@inertiajs/react';
import { AlertCircle, ArrowLeft, Loader2, Pencil, Plus, Trash2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import ConfirmationModal from '@/Components/ConfirmationModal';
import PageLoader from '@/Components/PageLoader';
import SearchableSelect from '@/Components/SearchableSelect';
import useAuditMaster from '../Hooks/useAuditMaster';
import DetailRightSidebar from './Partials/DetailRightSidebar';

const S = {
    label: { fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' },
    input: { width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box' },
    title: { fontSize: '13px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginTop: '24px' },
};

const STATUS_CONFIG = {
    'Draft': { text: 'DRAFT', color: '#64748b', bg: '#f1f5f9' },
    'On Progress': { text: 'ON PROGRESS', color: 'var(--accent)', bg: 'rgba(255,140,36,0.1)' },
    'Need Review': { text: 'NEED REVIEW', color: 'var(--accent)', bg: 'rgba(255,140,36,0.1)' },
    'In Review': { text: 'IN REVIEW', color: 'var(--info)', bg: 'rgba(45,127,249,0.1)' },
    'ON_GOING': { text: 'ON GOING', color: 'var(--info)', bg: 'rgba(45,127,249,0.1)' },
    'Approved': { text: 'APPROVED', color: 'var(--success)', bg: 'rgba(34,197,94,0.1)' },
    'Rejected': { text: 'REJECTED', color: 'var(--danger)', bg: 'rgba(239,68,68,0.1)' },
    'Rejected With Notes': { text: 'REJECTED', color: 'var(--danger)', bg: 'rgba(239,68,68,0.1)' },
};

export default function BundleDetail({ category, base, id }) {
    const { master, loading: masterLoading, error: masterError } = useAuditMaster();
    const [audit, setAudit] = useState(null);
    const [loading, setLoading] = useState(true);
    const [evaluators, setEvaluators] = useState([]);
    const [teamForm, setTeamForm] = useState({ audit_team_role_id: '', name: '', registration_number: '' });
    const [teamModal, setTeamModal] = useState(false);
    const [saving, setSaving] = useState(false);
    const [confirm, setConfirm] = useState({ open: false, status: '' });
    const [formError, setFormError] = useState('');
    const [editingInfo, setEditingInfo] = useState(false);
    const [infoForm, setInfoForm] = useState({ title: '', company_id: '', audit_type: '', start_at: '', end_at: '' });
    const [infoErrors, setInfoErrors] = useState({});
    const [infoSaving, setInfoSaving] = useState(false);
    const [isMobile, setIsMobile] = useState(false);

    useEffect(() => {
        const check = () => setIsMobile(window.innerWidth <= 768);
        check();
        window.addEventListener('resize', check);
        return () => window.removeEventListener('resize', check);
    }, []);

    const fetchDetail = () => {
        setLoading(true);
        setFormError('');
        axios.get(`/api/audit/bundles/${id}`)
            .then((res) => {
                const data = res.data?.result;
                setAudit(data);
                setEvaluators((data?.evaluators ?? []).map((e) => e.user_id));
            })
            .catch((e) => setFormError(e?.response?.data?.message ?? 'Gagal memuat detail audit'))
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        fetchDetail();
        // Muat ulang saat tab kembali fokus agar tidak menampilkan data basi
        // setelah simpan dari halaman lain (regresi UAT: harus refresh manual).
        const onVisible = () => { if (document.visibilityState === 'visible') fetchDetail(); };
        const onPageShow = () => fetchDetail();
        document.addEventListener('visibilitychange', onVisible);
        window.addEventListener('pageshow', onPageShow);
        return () => {
            document.removeEventListener('visibilitychange', onVisible);
            window.removeEventListener('pageshow', onPageShow);
        };
    }, [id]);

    const saveStatus = (status) => {
        setSaving(true);
        setFormError('');
        axios.post(`/api/audit/bundles/${id}/status`, { status, evaluator_ids: evaluators })
            .then(() => { setConfirm({ open: false, status: '' }); fetchDetail(); })
            .catch((e) => setFormError(e?.response?.data?.message ?? 'Gagal menyimpan status'))
            .finally(() => setSaving(false));
    };

    const saveTeam = () => {
        setSaving(true);
        setFormError('');
        axios.post(`/api/audit/bundles/${id}/teams`, teamForm)
            .then(() => { setTeamModal(false); setTeamForm({ audit_team_role_id: '', name: '', registration_number: '' }); fetchDetail(); })
            .catch((e) => {
                if (e.response?.data?.errors) {
                    const msgs = Object.values(e.response.data.errors).flat();
                    setFormError(msgs[0] ?? 'Gagal menyimpan tim');
                } else setFormError(e?.response?.data?.message ?? 'Gagal menyimpan tim');
            })
            .finally(() => setSaving(false));
    };

    const deleteTeam = (teamId) => {
        setFormError('');
        axios.delete(`/api/audit/bundles/${id}/teams/${teamId}`).then(() => fetchDetail()).catch((e) => setFormError(e?.response?.data?.message ?? 'Gagal menghapus tim'));
    };

    const toDateInput = (v) => (v ?? '').toString().slice(0, 10);
    const startEditInfo = () => {
        setInfoErrors({});
        setInfoForm({
            title: audit.title ?? '',
            company_id: audit.company_id ?? '',
            audit_type: audit.audit_type ?? '',
            start_at: toDateInput(audit.start_at),
            end_at: toDateInput(audit.end_at),
        });
        setEditingInfo(true);
    };
    const saveInfo = () => {
        setInfoSaving(true);
        setInfoErrors({});
        setFormError('');
        axios.put(`/api/audit/bundles/${id}`, infoForm)
            .then(() => { setEditingInfo(false); fetchDetail(); })
            .catch((e) => {
                if (e.response?.data?.errors) setInfoErrors(e.response.data.errors);
                else setFormError(e?.response?.data?.message ?? 'Gagal menyimpan informasi umum');
            })
            .finally(() => setInfoSaving(false));
    };

    if (loading || masterLoading) {
        return (<><Head title="Detail Audit" /><PageLoader title="Memuat detail audit..." /></>);
    }
    if (!audit) {
        return (
            <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
                <Head title="Detail Audit" />
                <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', gap: '12px', padding: '60px 20px' }}>
                    <AlertCircle size={32} style={{ color: 'var(--danger)' }} />
                    <p style={{ fontSize: '14px', color: 'var(--text-secondary)' }}>Audit tidak ditemukan.</p>
                    <a href={`${base}/`} style={{ color: 'var(--primary)', fontSize: '13px' }}>← Kembali ke daftar</a>
                </div>
            </div>
        );
    }

    const progress = audit.progress ?? 0;
    const status = STATUS_CONFIG[audit.status] ?? { text: audit.status, color: '#64748b', bg: '#f1f5f9' };

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
            <Head title={audit.audit_number} />
            <div style={{ maxWidth: '1280px', margin: '0 auto' }}>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '24px', borderBottom: '1px solid var(--border-color)', paddingBottom: '12px', flexWrap: 'wrap', gap: '10px' }}>
                <a href={`${base}/`} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px' }}>
                    <ArrowLeft size={16} /> Kembali ke List {category}
                </a>
                <span style={{ fontSize: '11px', fontWeight: 700, backgroundColor: status.bg, color: status.color, padding: '2px 10px', borderRadius: '12px' }}>
                    {status.text}
                </span>
            </div>
            <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: '0 0 20px' }}>{audit.audit_number}</h1>

            {/* Grid 2 kolom ala DocumentSystem: konten + right sidebar */}
            <div style={{ display: 'grid', gridTemplateColumns: isMobile ? '1fr' : '1fr 300px', gap: isMobile ? '16px' : '24px', alignItems: 'start' }}>
            <div style={{ order: isMobile ? 1 : 1 }}>
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px' }}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', ...S.title, marginTop: 0 }}>
                    <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--primary)', margin: 0 }}>Informasi Umum</h4>
                    {!editingInfo && (
                        <button onClick={startEditInfo} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '6px 12px', backgroundColor: '#fff', border: '1px solid var(--primary)', color: 'var(--primary)', borderRadius: '6px', fontSize: '11px', fontWeight: 600, cursor: 'pointer' }}>
                            <Pencil size={12} /> Ubah
                        </button>
                    )}
                </div>
                <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                    <div>
                        <label style={S.label}>Judul</label>
                        {editingInfo
                            ? (<><input value={infoForm.title} onChange={(e) => setInfoForm((p) => ({ ...p, title: e.target.value }))} style={{ ...S.input, borderColor: infoErrors.title ? '#ef4444' : 'var(--border-color)' }} />
                                {infoErrors.title && <span style={{ fontSize: '11px', color: '#ef4444' }}>{infoErrors.title[0]}</span>}</>)
                            : (<input value={audit.title ?? ''} disabled style={S.input} />)}
                    </div>
                    <div>
                        <label style={S.label}>Nama Perusahaan</label>
                        {editingInfo
                            ? (<><SearchableSelect
                                    options={(master.companies ?? []).map((c) => ({ id: c.id, name: c.name }))}
                                    value={infoForm.company_id}
                                    onChange={(v) => setInfoForm((p) => ({ ...p, company_id: v }))}
                                    placeholder="-- Pilih Perusahaan --"
                                />
                                {infoErrors.company_id && <span style={{ fontSize: '11px', color: '#ef4444' }}>{infoErrors.company_id[0]}</span>}</>)
                            : (<input value={audit.company?.company_name ?? ''} disabled style={S.input} />)}
                    </div>
                    <div>
                        <label style={S.label}>Jenis Audit</label>
                        {editingInfo
                            ? (<><select value={infoForm.audit_type} onChange={(e) => setInfoForm((p) => ({ ...p, audit_type: e.target.value }))} style={{ ...S.input, borderColor: infoErrors.audit_type ? '#ef4444' : 'var(--border-color)' }}>
                                    <option value="">-- Pilih Jenis --</option>
                                    {[...new Set([...(master.audit_types ?? []), infoForm.audit_type].filter(Boolean))].map((t) => (<option key={t} value={t}>{t}</option>))}
                                </select>
                                {infoErrors.audit_type && <span style={{ fontSize: '11px', color: '#ef4444' }}>{infoErrors.audit_type[0]}</span>}</>)
                            : (<input value={audit.audit_type ?? ''} disabled style={S.input} />)}
                    </div>
                    <div>
                        <label style={S.label}>Periode Audit</label>
                        {editingInfo
                            ? (<div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px' }}>
                                <input type="date" value={infoForm.start_at} onChange={(e) => setInfoForm((p) => ({ ...p, start_at: e.target.value }))} style={{ ...S.input, borderColor: infoErrors.start_at ? '#ef4444' : 'var(--border-color)' }} />
                                <input type="date" value={infoForm.end_at} onChange={(e) => setInfoForm((p) => ({ ...p, end_at: e.target.value }))} style={{ ...S.input, borderColor: infoErrors.end_at ? '#ef4444' : 'var(--border-color)' }} />
                                {(infoErrors.start_at || infoErrors.end_at) && <span style={{ fontSize: '11px', color: '#ef4444' }}>{(infoErrors.start_at ?? infoErrors.end_at)[0]}</span>}
                            </div>)
                            : (<input
                                value={`${audit.start_at ? new Date(audit.start_at).toLocaleDateString('id-ID') : '-'} - ${audit.end_at ? new Date(audit.end_at).toLocaleDateString('id-ID') : '-'}`}
                                disabled
                                style={S.input}
                            />)}
                    </div>
                    <div>
                        <label style={S.label}>Status Audit</label>
                        <input value={audit.status ?? ''} disabled style={S.input} />
                    </div>
                </div>
                {editingInfo && (
                    <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', paddingTop: '16px' }}>
                        <button onClick={() => setEditingInfo(false)} style={{ padding: '8px 16px', border: '1px solid var(--border-color)', borderRadius: '6px', backgroundColor: '#fff', cursor: 'pointer', fontSize: '12px' }}>Batal</button>
                        <button onClick={saveInfo} disabled={infoSaving} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '8px 16px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: 600 }}>
                            {infoSaving && <Loader2 size={14} />} Simpan
                        </button>
                    </div>
                )}

                <h4 style={S.title}>Tim Audit</h4>
                {(audit.auditors ?? []).map((a) => (
                    <div key={a.id} style={{ marginBottom: '16px', paddingBottom: '16px', borderBottom: '1px solid var(--border-color)' }}>
                        <div style={{ marginBottom: '12px' }}>
                            <label style={S.label}>Role</label>
                            <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
                                <input value={a.role?.name ?? ''} disabled style={{ ...S.input, flex: 1 }} />
                                <button onClick={() => deleteTeam(a.id)} style={{ border: '1px solid #fca5a5', background: '#fef2f2', color: '#ef4444', borderRadius: '6px', padding: '8px', cursor: 'pointer', flexShrink: 0 }}>
                                    <Trash2 size={14} />
                                </button>
                            </div>
                        </div>
                        <div style={{ marginBottom: '12px' }}>
                            <label style={S.label}>Nama</label>
                            <input value={a.name ?? ''} disabled style={S.input} />
                        </div>
                        <div>
                            <label style={S.label}>Nomor Registrasi</label>
                            <input value={a.registration_number ?? ''} disabled style={S.input} />
                        </div>
                    </div>
                ))}
                <button onClick={() => setTeamModal(true)} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '8px 14px', backgroundColor: '#fff', border: '1px solid var(--primary)', color: 'var(--primary)', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                    <Plus size={14} /> Tambah Tim
                </button>

                <h4 style={S.title}>Evaluator Dokumen Audit</h4>
                <SearchableSelect
                    options={(master.users ?? []).map((u) => ({ id: u.id, name: `${u.name} (${u.email})` }))}
                    value={evaluators}
                    onChange={setEvaluators}
                    placeholder="-- Pilih Evaluator --"
                    isMulti
                />

                <div style={{ marginTop: '16px', fontSize: '12px', color: 'var(--text-secondary)' }}>
                    {masterError && <span style={{ color: '#ef4444' }}>{masterError}</span>}
                </div>

                <div style={{ marginTop: '16px', fontSize: '12px', color: 'var(--text-secondary)' }}>
                    Progress: <strong>{progress} %</strong>
                </div>

                <div style={{ display: 'flex', justifyContent: 'flex-end', alignItems: 'center', gap: '8px', paddingTop: '24px' }}>
                    {formError && <span style={{ fontSize: '12px', color: '#ef4444', marginRight: 'auto' }}>{formError}</span>}
                    {category !== 'SMKP' && (
                        <button onClick={() => setConfirm({ open: true, status: 'Draft' })} style={{ padding: '9px 20px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', fontWeight: 600, backgroundColor: '#fff', color: 'var(--text-secondary)', cursor: 'pointer' }}>
                            Simpan Draft
                        </button>
                    )}
                    <button onClick={() => setConfirm({ open: true, status: 'On Progress' })} style={{ padding: '9px 20px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                        Simpan & Lanjutkan
                    </button>
                </div>
            </div>

            {teamModal && (
                <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.4)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 9999, padding: '20px' }}>
                    <div style={{ backgroundColor: '#fff', borderRadius: '12px', padding: '24px', width: '100%', maxWidth: '480px' }}>
                        <h3 style={{ fontSize: '15px', fontWeight: 800, margin: '0 0 16px' }}>Tim Auditor</h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                            <div>
                                <label style={S.label}>Role</label>
                                <select value={teamForm.audit_team_role_id} onChange={(e) => setTeamForm((p) => ({ ...p, audit_team_role_id: e.target.value }))} style={S.input}>
                                    <option value="">-- Pilih Role --</option>
                                    {(master.team_roles ?? []).map((r) => (<option key={r.id} value={r.id}>{r.name}</option>))}
                                </select>
                            </div>
                            <div>
                                <label style={S.label}>Nama</label>
                                <input value={teamForm.name} onChange={(e) => setTeamForm((p) => ({ ...p, name: e.target.value }))} style={S.input} autoComplete="off" />
                            </div>
                            <div>
                                <label style={S.label}>Nomor Registrasi</label>
                                <input value={teamForm.registration_number} onChange={(e) => setTeamForm((p) => ({ ...p, registration_number: e.target.value }))} style={S.input} autoComplete="off" />
                            </div>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', marginTop: '20px' }}>
                            <button onClick={() => setTeamModal(false)} style={{ padding: '8px 16px', border: '1px solid var(--border-color)', borderRadius: '6px', backgroundColor: '#fff', cursor: 'pointer', fontSize: '12px' }}>Batal</button>
                            <button onClick={saveTeam} disabled={saving} style={{ padding: '8px 16px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: 600 }}>
                                {saving && <Loader2 size={14} />} Simpan
                            </button>
                        </div>
                    </div>
                </div>
            )}

            <ConfirmationModal
                isOpen={confirm.open}
                type={confirm.status === 'Draft' ? 'draft' : 'review'}
                confirmText={confirm.status === 'Draft' ? 'Simpan Draft' : 'Simpan & Lanjutkan'}
                loading={saving}
                onConfirm={() => saveStatus(confirm.status)}
                onCancel={() => setConfirm({ open: false, status: '' })}
            />
            </div>
            <aside style={{ order: isMobile ? 3 : 2 }}>
                <DetailRightSidebar
                    category={category}
                    base={base}
                    id={id}
                    audit={audit}
                    activeSeg=""
                    progress={progress}
                    statusText={status.text}
                    statusColor={status.color}
                    statusBg={status.bg}
                />
            </aside>
            </div>
            </div>
        </div>
    );
}

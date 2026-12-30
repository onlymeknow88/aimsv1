import { Head } from '@inertiajs/react';
import { AlertCircle, ArrowLeft, Loader2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import CriteriaTreeSidebar from './Partials/CriteriaTreeSidebar';
import RichText from '../Components/RichText';
import { canonStatus, ncrOf } from '../utils/auditNcr.js';

const S = {
    label: { fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' },
    input: { width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box' },
};

export default function CriteriaDetail({ category, base, id, criteriaId }) {
    const [detail, setDetail] = useState(null);
    const [loading, setLoading] = useState(true);
    const [form, setForm] = useState({});
    const [saving, setSaving] = useState(false);
    const [tab, setTab] = useState('summary');
    const [locForms, setLocForms] = useState({});
    const [locSaving, setLocSaving] = useState(false);

    const [fetchError, setFetchError] = useState('');
    const fetchAll = () => {
        setFetchError('');
        axios.get(`/api/audit/bundles/${id}/criteria/${criteriaId}`)
            .then((res) => {
                const d = res.data?.result;
                setDetail(d);
                const s = d?.sub ?? {};
                const ncr = ncrOf(s) ?? {};
                setForm({
                    point: s.point ?? '',
                    description: s.description ?? '',
                    system_references: s.system_references ?? '',
                    current_system_verification: s.current_system_verification ?? '',
                    status: canonStatus(s.status),
                    fix_recommendation: s.confirmance?.fix_recommendation ?? '',
                    non_confirmance_number: ncr?.non_confirmance_number ?? '',
                    problem_description: ncr?.problem_description ?? '',
                    area_location_department: ncr?.area_location_department ?? '',
                    proof: ncr?.proof ?? '',
                    non_confirmance_description: ncr?.non_confirmance_description ?? '',
                    category: ncr?.category ?? '',
                    due_date: ncr?.due_date ? String(ncr.due_date).substring(0, 10) : '',
                    audit_team_id: ncr?.audit_team_id ?? s.confirmance?.audit_team_id ?? '',
                    auditor_date: ncr?.auditor_date ? String(ncr.auditor_date).substring(0, 10) : (s.confirmance?.auditor_date ? String(s.confirmance.auditor_date).substring(0, 10) : ''),
                    auditee: ncr?.auditee ?? '',
                    auditee_date: ncr?.auditee_date ? String(ncr.auditee_date).substring(0, 10) : (s.confirmance?.auditee_date ? String(s.confirmance.auditee_date).substring(0, 10) : ''),
                    root_cause_investigation: ncr?.root_cause_investigation ?? '',
                    fix_action: ncr?.fix_action ?? '',
                    is_critical: !!s.is_critical,
                    is_critical_done: !!s.is_critical_done,
                });
            })
            .catch((e) => setFetchError(e?.response?.data?.message ?? 'Gagal memuat kriteria'))
            .finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, [id, criteriaId]);

    const set = (f, v) => { dirtyRef.current = true; setForm((p) => ({ ...p, [f]: v })); };

    const [saveError, setSaveError] = useState('');
    const [saveOk, setSaveOk] = useState('');
    // FIX-022 UAT: peringatan bila ada perubahan belum tersimpan.
    const dirtyRef = React.useRef(false);
    useEffect(() => {
        const onBefore = (e) => {
            if (dirtyRef.current) { e.preventDefault(); e.returnValue = ''; }
        };
        window.addEventListener('beforeunload', onBefore);
        return () => window.removeEventListener('beforeunload', onBefore);
    }, []);
    const save = () => {
        setSaving(true);
        setSaveError('');
        setSaveOk('');
        // FIX-022: optimistic locking — tolak bila berubah sejak dimuat.
        axios.put(`/api/audit/bundles/${id}/criteria/${criteriaId}`, { ...form, expected_updated_at: detail?.sub?.updated_at ?? null })
            .then(() => { dirtyRef.current = false; setSaveOk('Tersimpan.'); fetchAll(); })
            .catch((e) => {
                setSaveError(e?.response?.data?.message ?? 'Gagal menyimpan');
                if (e?.response?.status === 409) fetchAll();
            })
            .finally(() => setSaving(false));
    };

    const locRow = (locId) => (detail?.location_rows ?? []).find((r) => r.audit_location_id === locId) ?? {};
    const locDefaults = (locId) => ({
        point: locRow(locId).point ?? '',
        status: canonStatus(locRow(locId).status),
        description: locRow(locId).description ?? '',
        fix_recommendation: locRow(locId).fix_recommendation ?? '',
        problem_description: locRow(locId).problem_description ?? '',
        area_location_department: locRow(locId).area_location_department ?? '',
        proof: locRow(locId).proof ?? '',
        non_confirmance_description: locRow(locId).non_confirmance_description ?? '',
        category: locRow(locId).category ?? '',
        due_date: locRow(locId).due_date ? String(locRow(locId).due_date).substring(0, 10) : '',
        audit_team_id: locRow(locId).audit_team_id ?? '',
        auditor_date: locRow(locId).auditor_date ? String(locRow(locId).auditor_date).substring(0, 10) : '',
        auditee: locRow(locId).auditee ?? '',
        auditee_date: locRow(locId).auditee_date ? String(locRow(locId).auditee_date).substring(0, 10) : '',
        root_cause_investigation: locRow(locId).root_cause_investigation ?? '',
        fix_action: locRow(locId).fix_action ?? '',
        is_critical: !!locRow(locId).is_critical,
        is_critical_done: !!locRow(locId).is_critical_done,
    });
    const locForm = (locId) => locForms[locId] ?? locDefaults(locId);
    // Pakai state terbaru (p) sebagai basis, bukan closure locForms —
    // kalau tidak, ketikan cepat di Summernote menimpa perubahan sebelumnya
    // (terasa seperti select/input ke-reset).
    const setLoc = (locId, f, v) => { dirtyRef.current = true; setLocForms((p) => ({ ...p, [locId]: { ...(p[locId] ?? locDefaults(locId)), [f]: v } })); };

    const saveLoc = (locId) => {
        setLocSaving(true);
        setSaveError('');
        setSaveOk('');
        const row = (detail?.location_rows ?? []).find((r) => r.audit_location_id === locId) ?? {};
        axios.put(`/api/audit/bundles/${id}/criteria/${criteriaId}/locations/${locId}`, { ...locForm(locId), expected_updated_at: row.updated_at ?? detail?.sub?.updated_at ?? null })
            .then(() => { dirtyRef.current = false; setSaveOk('Tersimpan.'); fetchAll(); })
            .catch((e) => {
                setSaveError(e?.response?.data?.message ?? 'Gagal menyimpan');
                if (e?.response?.status === 409) fetchAll();
            })
            .finally(() => setLocSaving(false));
    };

    if (loading) {
        return (<><Head title="Detail Kriteria" /><PageLoader title="Memuat..." /></>);
    }
    if (fetchError) {
        return (
            <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
                <Head title="Detail Kriteria" />
                <div style={{ maxWidth: '900px', margin: '0 auto' }}>
                    <a href={`${base}/detail/${id}/criteria`} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px', marginBottom: '16px' }}>
                        <ArrowLeft size={16} /> Kembali ke Kriteria Audit
                    </a>
                    <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid #fecaca', borderRadius: '12px', padding: '20px', color: '#ef4444', fontSize: '13px' }}>
                        {fetchError}
                    </div>
                </div>
            </div>
        );
    }
    if (!detail?.sub) {
        return (
            <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
                <Head title="Detail Kriteria" />
                <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', gap: '12px', padding: '60px 20px' }}>
                    <AlertCircle size={32} style={{ color: 'var(--danger)' }} />
                    <p style={{ fontSize: '14px', color: 'var(--text-secondary)' }}>Kriteria tidak ditemukan.</p>
                    <a href={`${base}/detail/${id}/criteria`} style={{ color: 'var(--primary)', fontSize: '13px' }}>← Kembali ke kriteria</a>
                </div>
            </div>
        );
    }

    const sub = detail?.sub ?? {};
    const isSMKP = category === 'SMKP';
    const showConfirm = form.status === 'Confirmance';
    const showNonConfirm = form.status === 'Non Confirmance';
    const locations = detail?.locations ?? [];
    const showLocTabs = isSMKP && locations.length > 0;
    const lf = tab !== 'summary' ? locForm(tab) : null;
    // Kunci blade detail-smkp per tab lokasi juga
    const locLocked = isSMKP && !!lf?.is_critical && !lf?.is_critical_done;
    const locLockProps = locLocked ? { disabled: true } : {};
    // Kunci blade detail-smkp: saat kritikal & belum tindak lanjut, semua input dikunci
    const locked = isSMKP && !!form.is_critical && !form.is_critical_done;
    const lockProps = locked ? { disabled: true } : {};

    return (
<div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
            <div style={{ maxWidth: '1280px', margin: '0 auto' }}>
            <Head title="Detail Kriteria Audit" />
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '12px', flexWrap: 'wrap', gap: '10px' }}>
                <a href={`${base}/detail/${id}/criteria`} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px' }}>
                    <ArrowLeft size={16} /> Kembali ke Kriteria Audit
                </a>
            </div>
            <div style={{ display: 'flex', gap: '24px', alignItems: 'flex-start', flexWrap: 'wrap' }}>
            <div style={{ flex: '1 1 600px', minWidth: 0 }}>
            <h1 style={{ fontSize: '18px', fontWeight: 800, color: 'var(--primary)', margin: '0 0 4px' }}>Kriteria Audit</h1>
            <p style={{ fontSize: '12px', margin: '0 0 8px' }}>{sub.title}</p>
            {(detail?.parents ?? []).length > 0 && (
                <div style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: '0 0 20px' }}>
                    <span style={{ fontWeight: 700 }}>Referensi:</span>
                    <ul style={{ margin: '4px 0 0', paddingLeft: '18px' }}>
                        {(detail?.parents ?? []).map((p) => (<li key={p.id}>{p.title}</li>))}
                    </ul>
                </div>
            )}
            {((detail?.parents ?? []).length === 0) && <div style={{ height: '12px' }} />}

            {showLocTabs && (
                <div style={{ display: 'flex', gap: '8px', marginBottom: '16px', flexWrap: 'wrap' }}>
                    <button onClick={() => setTab('summary')} style={{ padding: '6px 14px', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer', border: '1px solid var(--border-color)', backgroundColor: tab === 'summary' ? 'var(--primary)' : '#fff', color: tab === 'summary' ? '#fff' : 'var(--text-primary)' }}>
                        Ringkasan
                    </button>
                    {locations.map((l) => {
                        // Lokasi yang belum dinilai ditandai kuning (temuan UAT 28.1).
                        const row = (detail?.location_rows ?? []).find((r) => r.audit_location_id === l.id) ?? {};
                        const scored = row.point !== null && row.point !== undefined && row.point !== '' ? true : (row.status !== null && row.status !== undefined && row.status !== '');
                        const isActive = tab === l.id;
                        return (
                            <button key={l.id} onClick={() => setTab(l.id)} title={scored ? 'Sudah dinilai' : 'Belum dinilai'} style={{ padding: '6px 14px', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer', border: `1px solid ${!scored && !isActive ? '#facc15' : 'var(--border-color)'}`, backgroundColor: isActive ? 'var(--primary)' : (!scored ? '#fef9c3' : '#fff'), color: isActive ? '#fff' : 'var(--text-primary)' }}>
                                {l.location}
                            </button>
                        );
                    })}
                </div>
            )}

            {(tab === 'summary' || !showLocTabs) && (

            <div style={{ maxWidth: '900px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px', display: 'flex', flexDirection: 'column', gap: '16px' }}>
                {showLocTabs && (
                    <h4 style={{ fontSize: '14px', fontWeight: 800, margin: 0 }}>RINGKASAN DARI SETIAP LOKASI</h4>
                )}
                <div>
                    <label style={S.label}>Nilai Sub Elemen</label>
                    <select value={form.point} onChange={(e) => set('point', e.target.value)} style={S.input} {...lockProps}>
                        <option value="">-- Pilih Nilai --</option>
                        {(sub.points ?? []).map((p) => (
                            <option key={p.id} value={p.point}>{p.point}{p.tooltip ? ` - ${p.tooltip}` : ''}</option>
                        ))}
                    </select>
                </div>
                <div>
                    <label style={S.label}>Keterangan</label>
                    <RichText value={form.description} onChange={(v) => set('description', v)} placeholder="Keterangan Audit" disabled={locked} />
                </div>
                {!isSMKP && (
                    <>
                        <div>
                            <label style={S.label}>Referensi Sistem</label>
                            <RichText value={form.system_references} onChange={(v) => set('system_references', v)} placeholder="Referensi Sistem" disabled={locked} />
                        </div>
                        <div>
                            <label style={S.label}>Verifikasi Sistem Saat Ini</label>
                            <RichText value={form.current_system_verification} onChange={(v) => set('current_system_verification', v)} placeholder="Verifikasi Sistem saat ini" disabled={locked} />
                        </div>
                    </>
                )}
                <div>
                    <label style={S.label}>Status</label>
                    <select value={form.status} onChange={(e) => set('status', e.target.value)} style={S.input} {...lockProps}>
                        <option value="">-- Pilih Status --</option>
                        <option value="Confirmance">Confirmance</option>
                        <option value="Non Confirmance">Non Confirmance</option>
                        <option value="Non Relation">Non Relation</option>
                    </select>
                </div>

                {showConfirm && (
                    <div>
                        <label style={S.label}>Rekomendasi Peluang Perbaikan</label>
                        <RichText value={form.fix_recommendation} onChange={(v) => set('fix_recommendation', v)} placeholder="Rekomendasi Peluang Perbaikan" disabled={locked} />
                    </div>
                )}

                {showNonConfirm && (
                    <>
                        <div>
                            <label style={S.label}>Nomor Ketidaksesuaian</label>
                            <input value={form.non_confirmance_number} disabled style={S.input} placeholder="Terisi otomatis saat simpan" />
                        </div>
                        <div>
                            <label style={S.label}>Uraian Masalah</label>
                            <RichText value={form.problem_description} onChange={(v) => set('problem_description', v)} placeholder="Uraian Masalah" disabled={locked} />
                        </div>
                        <div>
                            <label style={S.label}>Area / Lokasi & Departemen</label>
                            <RichText value={form.area_location_department} onChange={(v) => set('area_location_department', v)} placeholder="Area / Lokasi & Departemen" disabled={locked} />
                        </div>
                        <div>
                            <label style={S.label}>Bukti</label>
                            <RichText value={form.proof} onChange={(v) => set('proof', v)} placeholder="Bukti" disabled={locked} />
                        </div>
                        <div>
                            <label style={S.label}>Deskripsi</label>
                            <RichText value={form.non_confirmance_description} onChange={(v) => set('non_confirmance_description', v)} placeholder="Deskripsi" disabled={locked} />
                        </div>
                        {isSMKP && (
                            <div>
                                <label style={S.label}>Kategori</label>
                                <div style={{ display: 'flex', gap: '8px' }}>
                                    {['critical', 'mayor', 'minor'].map((c) => (
                                        <label key={c} style={{ fontSize: '12px', display: 'flex', alignItems: 'center', gap: '4px', textTransform: 'capitalize' }}>
                                            <input type="radio" checked={form.category === c} onChange={() => set('category', c)} /> {c === 'critical' ? 'Kritikal' : c}
                                        </label>
                                    ))}
                                </div>
                            </div>
                        )}
                        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: '16px' }}>
                            <div>
                                <label style={S.label}>Batas Waktu Perbaikan</label>
                                <input type="date" value={form.due_date} onChange={(e) => set('due_date', e.target.value)} style={S.input} {...lockProps} />
                            </div>
                            <div>
                                <label style={S.label}>Nama Auditor</label>
                                <select value={form.audit_team_id} onChange={(e) => set('audit_team_id', e.target.value)} style={S.input} {...lockProps}>
                                    <option value="">-- Pilih Auditor --</option>
                                    {(detail?.teams ?? []).map((t) => (<option key={t.id} value={t.id}>{t.name}</option>))}
                                </select>
                            </div>
                        </div>
                        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: '16px' }}>
                            <div>
                                <label style={S.label}>Tanggal (Auditor)</label>
                                <input type="date" value={form.auditor_date} onChange={(e) => set('auditor_date', e.target.value)} style={S.input} {...lockProps} />
                            </div>
                            <div>
                                <label style={S.label}>Nama Auditi</label>
                                <input value={form.auditee} onChange={(e) => set('auditee', e.target.value)} style={S.input} {...lockProps} />
                            </div>
                        </div>
                        <div>
                            <label style={S.label}>Tanggal (Auditi)</label>
                            <input type="date" value={form.auditee_date} onChange={(e) => set('auditee_date', e.target.value)} style={S.input} {...lockProps} />
                        </div>
                        <div>
                            <label style={S.label}>Investigasi Akar Masalah</label>
                            <RichText value={form.root_cause_investigation} onChange={(v) => set('root_cause_investigation', v)} placeholder="Investigasi Akar Masalah" disabled={locked} />
                        </div>
                        <div>
                            <label style={S.label}>Tindakan Perbaikan</label>
                            <RichText value={form.fix_action} onChange={(v) => set('fix_action', v)} placeholder="Tindakan Perbaikan" disabled={locked} />
                        </div>
                    </>
                )}

                {isSMKP && (
                    <div style={{ display: 'flex', gap: '16px' }}>
                        <label style={{ fontSize: '12px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <input type="checkbox" checked={!!form.is_critical} onChange={(e) => set('is_critical', e.target.checked)} /> Kategori kritikal
                        </label>
                        <label style={{ fontSize: '12px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <input type="checkbox" checked={!!form.is_critical_done} onChange={(e) => set('is_critical_done', e.target.checked)} /> Sudah tindak lanjut
                        </label>
                    </div>
                )}

                {saveError && <p style={{ fontSize: '12px', color: '#ef4444' }}>{saveError}</p>}
                {saveOk && <p style={{ fontSize: '12px', color: '#16a34a', fontWeight: 600 }}>{saveOk}</p>}
                <div style={{ display: 'flex', justifyContent: 'flex-end', paddingTop: '8px' }}>
                    <button onClick={save} disabled={saving} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '9px 20px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                        {saving && <Loader2 size={14} />} Simpan
                    </button>
                </div>
            </div>
            )}

            {showLocTabs && tab !== 'summary' && lf && (
                <div style={{ maxWidth: '900px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px', display: 'flex', flexDirection: 'column', gap: '16px' }}>
                    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: '16px' }}>
                        <div>
                            <label style={S.label}>Nilai Sub Elemen</label>
                            <select value={lf.point} onChange={(e) => setLoc(tab, 'point', e.target.value)} style={S.input} {...locLockProps}>
                                <option value="">-- Pilih Nilai --</option>
                                {(sub.points ?? []).map((p) => (
                                    <option key={p.id} value={p.point}>{p.point}{p.tooltip ? ` - ${p.tooltip}` : ''}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label style={S.label}>Status</label>
                            <select value={lf.status} onChange={(e) => setLoc(tab, 'status', e.target.value)} style={S.input} {...locLockProps}>
                                <option value="">-- Pilih Status --</option>
                                <option value="Confirmance">Confirmance</option>
                                <option value="Non Confirmance">Non Confirmance</option>
                                <option value="Non Relation">Non Relation</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label style={S.label}>Keterangan</label>
                        <RichText value={lf.description} onChange={(v) => setLoc(tab, 'description', v)} placeholder="Keterangan Audit" disabled={locLocked} />
                    </div>
                    {lf.status === 'Confirmance' && (
                        <div>
                            <label style={S.label}>Rekomendasi Peluang Perbaikan</label>
                            <RichText value={lf.fix_recommendation} onChange={(v) => setLoc(tab, 'fix_recommendation', v)} placeholder="Rekomendasi Peluang Perbaikan" disabled={locLocked} />
                        </div>
                    )}
                    {lf.status === 'Non Confirmance' && (
                        <>
                            <div>
                                <label style={S.label}>Uraian Masalah</label>
                                <RichText value={lf.problem_description} onChange={(v) => setLoc(tab, 'problem_description', v)} placeholder="Uraian Masalah" disabled={locLocked} />
                            </div>
                            <div>
                                <label style={S.label}>Area / Lokasi & Departemen</label>
                                <RichText value={lf.area_location_department} onChange={(v) => setLoc(tab, 'area_location_department', v)} placeholder="Area / Lokasi & Departemen" disabled={locLocked} />
                            </div>
                            <div>
                                <label style={S.label}>Bukti</label>
                                <RichText value={lf.proof} onChange={(v) => setLoc(tab, 'proof', v)} placeholder="Bukti" disabled={locLocked} />
                            </div>
                            <div>
                                <label style={S.label}>Deskripsi</label>
                                <RichText value={lf.non_confirmance_description} onChange={(v) => setLoc(tab, 'non_confirmance_description', v)} placeholder="Deskripsi" disabled={locLocked} />
                            </div>
                            <div>
                                <label style={S.label}>Kategori</label>
                                <div style={{ display: 'flex', gap: '8px' }}>
                                    {['critical', 'mayor', 'minor'].map((c) => (
                                        <label key={c} style={{ fontSize: '12px', display: 'flex', alignItems: 'center', gap: '4px', textTransform: 'capitalize' }}>
                                            <input type="radio" checked={lf.category === c} onChange={() => setLoc(tab, 'category', c)} /> {c === 'critical' ? 'Kritikal' : c}
                                        </label>
                                    ))}
                                </div>
                            </div>
                            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: '16px' }}>
                                <div>
                                    <label style={S.label}>Batas Waktu Perbaikan</label>
                                    <input type="date" value={lf.due_date} onChange={(e) => setLoc(tab, 'due_date', e.target.value)} style={S.input} {...locLockProps} />
                                </div>
                                <div>
                                    <label style={S.label}>Nama Auditor</label>
                                    <select value={lf.audit_team_id} onChange={(e) => setLoc(tab, 'audit_team_id', e.target.value)} style={S.input} {...locLockProps}>
                                        <option value="">-- Pilih Auditor --</option>
                                        {(detail?.teams ?? []).map((t) => (<option key={t.id} value={t.id}>{t.name}</option>))}
                                    </select>
                                </div>
                            </div>
                            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: '16px' }}>
                                <div>
                                    <label style={S.label}>Tanggal (Auditor)</label>
                                    <input type="date" value={lf.auditor_date} onChange={(e) => setLoc(tab, 'auditor_date', e.target.value)} style={S.input} {...locLockProps} />
                                </div>
                                <div>
                                    <label style={S.label}>Nama Auditi</label>
                                    <input value={lf.auditee} onChange={(e) => setLoc(tab, 'auditee', e.target.value)} style={S.input} {...locLockProps} />
                                </div>
                            </div>
                            <div>
                                <label style={S.label}>Tanggal (Auditi)</label>
                                <input type="date" value={lf.auditee_date} onChange={(e) => setLoc(tab, 'auditee_date', e.target.value)} style={S.input} {...locLockProps} />
                            </div>
                            <div>
                                <label style={S.label}>Investigasi Akar Masalah</label>
                                <RichText value={lf.root_cause_investigation} onChange={(v) => setLoc(tab, 'root_cause_investigation', v)} placeholder="Investigasi Akar Masalah" disabled={locLocked} />
                            </div>
                            <div>
                                <label style={S.label}>Tindakan Perbaikan</label>
                                <RichText value={lf.fix_action} onChange={(v) => setLoc(tab, 'fix_action', v)} placeholder="Tindakan Perbaikan" disabled={locLocked} />
                            </div>
                        </>
                    )}
                    <div style={{ display: 'flex', gap: '16px' }}>
                        <label style={{ fontSize: '12px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <input type="checkbox" checked={!!lf.is_critical} onChange={(e) => setLoc(tab, 'is_critical', e.target.checked)} /> Kategori kritikal
                        </label>
                        <label style={{ fontSize: '12px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <input type="checkbox" checked={!!lf.is_critical_done} onChange={(e) => setLoc(tab, 'is_critical_done', e.target.checked)} /> Sudah tindak lanjut
                        </label>
                    </div>
                    {saveError && <p style={{ fontSize: '12px', color: '#ef4444' }}>{saveError}</p>}
                    {saveOk && <p style={{ fontSize: '12px', color: '#16a34a', fontWeight: 600 }}>{saveOk}</p>}
                    <div style={{ display: 'flex', justifyContent: 'flex-end', paddingTop: '8px' }}>
                        <button onClick={() => saveLoc(tab)} disabled={locSaving} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '9px 20px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                            {locSaving && <Loader2 size={14} />} Simpan Lokasi
                        </button>
                    </div>
                </div>
            )}
            </div>
            <aside style={{ flex: '0 0 280px', minWidth: '240px' }}>
                <CriteriaTreeSidebar id={id} base={base} selected={criteriaId} target="criteria" />
            </aside>
            </div>
            </div>
        </div>
    );
}

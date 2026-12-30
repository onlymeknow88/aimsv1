import { Head } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import SearchableSelect from '@/Components/SearchableSelect';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';
import RichText from '../Components/RichText';
import useAuditMaster from '../Hooks/useAuditMaster';

const S = {
    label: { fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' },
    input: { width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box' },
    title: { fontSize: '13px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginTop: 0 },
};

export default function PlanIndex({ category, base, id }) {
    const [plan, setPlan] = useState(null);
    const [audit, setAudit] = useState(null);
    const [criteria, setCriteria] = useState([]);
    const [exceptions, setExceptions] = useState([]);
    const [form, setForm] = useState({ company_id: '', address: '', site_address: '', purpose: '', audit_scope: '', audit_criteria_reference: '', relevant_document: '', facility: '', reporting_distribution: '' });
    const { master, loading: masterLoading } = useAuditMaster();
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState({});
    const [saved, setSaved] = useState(false);

    const fetchAll = () => {
        setLoading(true);
        Promise.all([
            axios.get(`/api/audit/bundles/${id}/plan`),
            // include_excluded: opsi pengecualian yang sudah disimpan harus
            // tetap tampil di dropdown (FIX-015 UAT).
            axios.get(`/api/audit/bundles/${id}/criteria`, { params: { include_excluded: 1 } }),
        ]).then(([planRes, critRes]) => {
            const p = planRes.data?.result?.plan;
            const a = planRes.data?.result?.audit ?? null;
            setPlan(p);
            setAudit(a);
            setForm({
                company_id: a?.company_id ?? '',
                address: p?.detail?.address ?? '',
                site_address: p?.detail?.site_address ?? '',
                purpose: p?.detail?.purpose ?? '',
                audit_scope: p?.detail?.audit_scope ?? '',
                audit_criteria_reference: p?.detail?.audit_criteria_reference ?? '',
                relevant_document: p?.detail?.relevant_document ?? '',
                facility: p?.detail?.facility ?? '',
                reporting_distribution: p?.detail?.reporting_distribution ?? '',
            });
            const crits = critRes.data?.result?.criteria ?? [];
            const flat = [];
            // Urutkan dari I, II, III... (roman) lalu numerik, agar dropdown selalu runtut.
            const romanVal = (r) => {
                const map = { I: 1, V: 5, X: 10, L: 50, C: 100, D: 500, M: 1000 };
                let v = 0, prev = 0;
                for (const ch of (r ?? '').toUpperCase()) {
                    const cur = map[ch] ?? 0;
                    v += cur > prev ? cur - 2 * prev : cur;
                    prev = cur;
                }
                return v;
            };
            const cmpSeg = (a, b) => {
                const ra = /^[IVXLCDM]+$/i.test(a ?? ''), rb = /^[IVXLCDM]+$/i.test(b ?? '');
                if (ra && rb) return romanVal(a) - romanVal(b);
                if (ra !== rb) return ra ? -1 : 1;
                const na = parseInt(a, 10), nb = parseInt(b, 10);
                if (!isNaN(na) && !isNaN(nb)) return na - nb;
                return String(a ?? '').localeCompare(String(b ?? ''));
            };
            const cmpCode = (ta, tb) => {
                const pa = ((ta ?? '').trim().split(/\s+/)[0] ?? '').split('.');
                const pb = ((tb ?? '').trim().split(/\s+/)[0] ?? '').split('.');
                const l = Math.max(pa.length, pb.length);
                for (let i = 0; i < l; i++) {
                    if (pa[i] === undefined) return -1;
                    if (pb[i] === undefined) return 1;
                    const d = cmpSeg(pa[i], pb[i]);
                    if (d !== 0) return d;
                }
                return 0;
            };
            const walk = (nodes, trail) => {
                const ordered = [...(nodes ?? [])].sort((a, b) => cmpCode(a.title, b.title));
                ordered.forEach((s) => {
                    const label = trail ? `${trail} › ${s.title}` : s.title;
                    flat.push({ id: s.id, name: s.excluded ? `${label} (dikecualikan)` : label });
                    walk(s.children ?? s.all_children ?? [], label);
                });
            };
            [...crits].sort((a, b) => cmpCode(a.title, b.title))
                .forEach((c) => walk(c.sub_criteria ?? [], c.title ?? ''));
            setCriteria(flat);
            setExceptions(planRes.data?.result?.excluded_criteria_ids ?? []);
        }).finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, [id]);

    const save = () => {
        setSaving(true);
        setErrors({});
        setSaved(false);
        axios.put(`/api/audit/bundles/${id}/plan`, { ...form, exceptions: category === 'SMKP' ? exceptions : undefined })
            .then(() => { setSaved(true); fetchAll(); })
            .catch((err) => {
                if (err.response?.data?.errors) setErrors(err.response.data.errors);
                else if (err.response?.data?.message) setErrors({ form: [err.response.data.message] });
            })
            .finally(() => setSaving(false));
    };

    if (loading || masterLoading) {
        return (<><Head title="Rencana Audit" /><PageLoader title="Memuat rencana audit..." /></>);
    }

    const set = (f, v) => setForm((p) => ({ ...p, [f]: v }));
    const auditDate = audit && (audit.start_at || audit.end_at)
        ? `${audit.start_at ? new Date(audit.start_at).toLocaleDateString('id-ID') : '-'} - ${audit.end_at ? new Date(audit.end_at).toLocaleDateString('id-ID') : '-'}`
        : '';

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="plan">
            <Head title="Rencana Audit" />
            <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: '0 0 4px' }}>Rencana Audit</h1>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '12px', margin: '0 0 20px', flexWrap: 'wrap' }}>
                <p style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: 0 }}>
                    {audit?.title} — {audit?.company?.company_name}
                </p>
                <div style={{ display: 'flex', gap: '8px' }}>
                    <a href={`/api/audit/bundles/${id}/export/plan/pdf`} style={{ padding: '6px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '11px', fontWeight: 600, backgroundColor: '#fff', color: 'var(--text-primary)', textDecoration: 'none' }}>Export PDF</a>
                    <a href={`/api/audit/bundles/${id}/export/plan/doc`} style={{ padding: '6px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '11px', fontWeight: 600, backgroundColor: '#fff', color: 'var(--text-primary)', textDecoration: 'none' }}>Export Word</a>
                </div>
            </div>
            <div style={{ maxWidth: '900px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px' }}>
                <h4 style={S.title}>Rencana Audit</h4>
                <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                    <div>
                        <label style={S.label}>Jenis Audit</label>
                        <input value={audit?.audit_type ?? ''} disabled style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Kriteria Audit</label>
                        <RichText value={form.audit_criteria_reference} onChange={(v) => set('audit_criteria_reference', v)} placeholder="Kriteria Audit" />
                    </div>
                    <div>
                        <label style={S.label}>Nama Perusahaan</label>
                        <SearchableSelect
                            options={(master.companies ?? []).map((c) => ({ id: c.id, name: c.name }))}
                            value={form.company_id}
                            onChange={(v) => set('company_id', v)}
                            placeholder="-- Pilih Perusahaan --"
                        />
                        {errors.company_id && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.company_id[0]}</span>}
                    </div>
                    <div>
                        <label style={S.label}>Alamat</label>
                        <textarea value={form.address} onChange={(e) => set('address', e.target.value)} rows={3} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Alamat Site</label>
                        <textarea value={form.site_address} onChange={(e) => set('site_address', e.target.value)} rows={3} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Tanggal Pelaksanaan Audit</label>
                        <input value={auditDate} disabled style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Tujuan Audit</label>
                        <RichText value={form.purpose} onChange={(v) => set('purpose', v)} placeholder="Tujuan Audit" />
                    </div>
                    <div>
                        <label style={S.label}>Ruang Lingkup Audit</label>
                        <RichText value={form.audit_scope} onChange={(v) => set('audit_scope', v)} placeholder="Ruang Lingkup Audit" />
                    </div>
                    {category === 'SMKP' && (
                        <div>
                            <label style={S.label}>Pengecualian Kriteria</label>
                            <SearchableSelect options={criteria} value={exceptions} onChange={setExceptions} placeholder="-- Pilih kriteria dikecualikan --" isMulti selectedUnit="Kriteria" />
                        </div>
                    )}
                    <div>
                        <label style={S.label}>Tim Audit</label>
                        {(audit?.auditors ?? []).map((a) => (
                            <input key={a.id} value={`${a.role?.name ?? ''} : ${a.name ?? ''}`} disabled style={{ ...S.input, marginBottom: '8px' }} />
                        ))}
                        {(audit?.auditors ?? []).length === 0 && (
                            <input value="-" disabled style={S.input} />
                        )}
                    </div>
                    <div>
                        <label style={S.label}>Dokumentasi Relevan</label>
                        <RichText value={form.relevant_document} onChange={(v) => set('relevant_document', v)} placeholder="Dokumentasi Relevan" />
                    </div>
                    <div>
                        <label style={S.label}>Fasilitas</label>
                        <RichText value={form.facility} onChange={(v) => set('facility', v)} placeholder="Fasilitas" />
                    </div>
                    <div>
                        <label style={S.label}>Distribusi Laporan</label>
                        <RichText value={form.reporting_distribution} onChange={(v) => set('reporting_distribution', v)} placeholder="Distribusi Laporan" />
                    </div>
                </div>
                <div style={{ display: 'flex', justifyContent: 'flex-end', alignItems: 'center', gap: '12px', paddingTop: '24px' }}>
                    {saved && <span style={{ fontSize: '12px', color: 'var(--success, #16a34a)', fontWeight: 600 }}>Tersimpan.</span>}
                    {errors.form && <span style={{ fontSize: '12px', color: '#ef4444' }}>{errors.form[0]}</span>}
                    <button onClick={save} disabled={saving} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '9px 20px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                        {saving && <Loader2 size={14} />} Simpan
                    </button>
                </div>
            </div>
        </AuditDetailLayout>
    );
}

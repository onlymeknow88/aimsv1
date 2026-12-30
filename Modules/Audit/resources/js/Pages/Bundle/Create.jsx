import { Head, router } from '@inertiajs/react';
import { ArrowLeft, ClipboardList, Loader2 } from 'lucide-react';
import React, { useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import SearchableSelect from '@/Components/SearchableSelect';
import useAuditMaster from '../Hooks/useAuditMaster';

const S = {
    label: { fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' },
    input: { width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box' },
    title: { fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginTop: 0 },
    card: { marginBottom: '32px' },
    error: { fontSize: '11px', color: 'var(--danger, #ef4444)', marginTop: '4px' },
};
const row2 = { display: 'grid', gridTemplateColumns: '1fr', gap: '16px' };

export default function BundleCreate({ category, base }) {
    const { master, loading, error: masterError } = useAuditMaster();
    const [form, setForm] = useState({
        title: '', company_id: '', audit_type: '', smk3_level: '', start_at: '', end_at: '',
    });
    const [errors, setErrors] = useState({});
    const [saving, setSaving] = useState(false);

    const set = (f, v) => setForm((p) => ({ ...p, [f]: v }));

    const handleSubmit = () => {
        setSaving(true);
        setErrors({});
        axios.post('/api/audit/bundles', { ...form, audit_category: category })
            .then((res) => {
                const id = res.data?.result?.id;
                if (id) router.visit(`${base}/detail/${id}`);
            })
            .catch((err) => {
                if (err.response?.data?.errors) {
                    setErrors(err.response.data.errors);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            })
            .finally(() => setSaving(false));
    };

    if (loading) {
        return (<><Head title={`Tambah Audit ${category}`} /><PageLoader title="Memuat data master..." /></>);
    }

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
            <Head title={`Tambah Audit ${category}`} />
            <div style={{ maxWidth: '1100px', margin: '0 auto' }}>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '24px', borderBottom: '1px solid var(--border-color)', paddingBottom: '12px', flexWrap: 'wrap', gap: '10px' }}>
                <a href={`${base}/`} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px' }}>
                    <ArrowLeft size={16} /> Kembali ke List {category}
                </a>
                <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                    <div style={{ width: '32px', height: '32px', borderRadius: '8px', backgroundColor: 'var(--primary)', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                        <ClipboardList size={16} color="#fff" />
                    </div>
                    <div>
                        <h2 style={{ fontSize: '15px', fontWeight: 800, color: 'var(--text-primary)', margin: 0 }}>Audit {category} Baru</h2>
                        <p style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: 0 }}>Isi data umum audit untuk memulai tahapan</p>
                    </div>
                </div>
            </div>

            <div style={{ width: '100%', maxWidth: '900px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px', boxShadow: 'var(--shadow-premium, 0 4px 24px rgba(0,0,0,0.06))' }}>
                    {masterError && <p style={{ fontSize: '12px', color: '#ef4444', backgroundColor: '#fef2f2', border: '1px solid #fecaca', borderRadius: '6px', padding: '8px 12px', marginTop: 0 }}>{masterError}</p>}<div style={S.card}>
                        <h3 style={S.title}>Informasi Umum</h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                            <div>
                                <label style={S.label}>Judul <span style={{ color: 'var(--danger)' }}>*</span></label>
                                <input value={form.title} onChange={(e) => set('title', e.target.value)} style={{ ...S.input, borderColor: errors.title ? '#ef4444' : 'var(--border-color)' }} placeholder="Judul audit" />
                                {errors.title && <span style={S.error}>{errors.title[0]}</span>}
                            </div>
                            <div style={row2}>
                                <div>
                                    <label style={S.label}>Nama Perusahaan <span style={{ color: 'var(--danger)' }}>*</span></label>
                                    <SearchableSelect
                                        options={(master.companies ?? []).map((c) => ({ id: c.id, name: c.name }))}
                                        value={form.company_id}
                                        onChange={(v) => set('company_id', v)}
                                        placeholder="-- Pilih Perusahaan --"
                                    />
                                    {errors.company_id && <span style={S.error}>{errors.company_id[0]}</span>}
                                </div>
                                <div>
                                    <label style={S.label}>Jenis Audit <span style={{ color: 'var(--danger)' }}>*</span></label>
                                    <select value={form.audit_type} onChange={(e) => set('audit_type', e.target.value)} style={{ ...S.input, borderColor: errors.audit_type ? '#ef4444' : 'var(--border-color)' }}>
                                        <option value="">-- Pilih Jenis --</option>
                                        {(master.audit_types ?? []).map((t) => (<option key={t} value={t}>{t}</option>))}
                                    </select>
                                    {errors.audit_type && <span style={S.error}>{errors.audit_type[0]}</span>}
                                </div>
                            </div>
                            {category === 'SMK3' && (
                                <div>
                                    <label style={S.label}>Tingkat Audit <span style={{ color: 'var(--danger)' }}>*</span></label>
                                    <select value={form.smk3_level} onChange={(e) => set('smk3_level', e.target.value)} style={S.input}>
                                        <option value="">-- Pilih Tingkat --</option>
                                        <option value="1">1 - Tingkat Awal</option>
                                        <option value="2">2 - Tingkat Transisi</option>
                                        <option value="3">3 - Tingkat Lanjutan</option>
                                    </select>
                                    {errors.smk3_level && <span style={S.error}>{errors.smk3_level[0]}</span>}
                                </div>
                            )}
                            <div style={row2}>
                                <div>
                                    <label style={S.label}>Tanggal Mulai <span style={{ color: 'var(--danger)' }}>*</span></label>
                                    <input type="date" value={form.start_at} onChange={(e) => set('start_at', e.target.value)} style={{ ...S.input, borderColor: errors.start_at ? '#ef4444' : 'var(--border-color)' }} />
                                    {errors.start_at && <span style={S.error}>{errors.start_at[0]}</span>}
                                </div>
                                <div>
                                    <label style={S.label}>Tanggal Selesai <span style={{ color: 'var(--danger)' }}>*</span></label>
                                    <input type="date" value={form.end_at} onChange={(e) => set('end_at', e.target.value)} style={{ ...S.input, borderColor: errors.end_at ? '#ef4444' : 'var(--border-color)' }} />
                                    {errors.end_at && <span style={S.error}>{errors.end_at[0]}</span>}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style={{ borderTop: '1px solid var(--border-color)', paddingTop: '24px', display: 'flex', justifyContent: 'flex-end', alignItems: 'center', gap: '12px', flexWrap: 'wrap' }}>
                        <a href={`${base}/`} style={{ display: 'inline-flex', alignItems: 'center', height: '40px', padding: '0 20px', border: '1px solid var(--border-color)', borderRadius: '8px', textDecoration: 'none', color: 'var(--text-secondary)', fontSize: '12px', fontWeight: 600 }}>
                            Batal
                        </a>
                        <button
                            type="button"
                            onClick={handleSubmit}
                            disabled={saving}
                            style={{ height: '40px', padding: '0 24px', backgroundColor: 'var(--primary)', border: 'none', borderRadius: '8px', color: '#fff', fontSize: '12px', fontWeight: 600, cursor: saving ? 'not-allowed' : 'pointer', opacity: saving ? 0.7 : 1, display: 'inline-flex', alignItems: 'center', gap: '6px' }}
                        >
                            {saving && <Loader2 size={14} />} {saving ? 'Menyimpan...' : 'Simpan'}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}

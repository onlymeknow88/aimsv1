import { Head } from '@inertiajs/react';
import { ArrowLeft, Loader2, Pencil, Plus } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import CriteriaTreeSidebar from '../Criteria/Partials/CriteriaTreeSidebar';
import RichText from '../Components/RichText';

const S = {
    label: { fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' },
    input: { width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box' },
};

export default function MethodDetail({ category, base, id, criteriaId }) {
    const [detail, setDetail] = useState(null);
    const [loading, setLoading] = useState(true);
    const [modal, setModal] = useState(false);
    const [editingSample, setEditingSample] = useState(null);
    const [form, setForm] = useState({ audit_method_id: '', sample: '' });
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState({});

    const [fetchError, setFetchError] = useState('');
    const [deleteError, setDeleteError] = useState('');
    const fetchAll = () => {
        setFetchError('');
        axios.get(`/api/audit/bundles/${id}/criteria/${criteriaId}`)
            .then((res) => setDetail(res.data?.result))
            .catch((e) => setFetchError(e?.response?.data?.message ?? 'Gagal memuat'))
            .finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, [id, criteriaId]);

    const startEditSample = (m) => {
        setErrors({});
        setEditingSample(m);
        setForm({ audit_method_id: m.id, sample: m.pivot?.sample ?? '' });
        setModal(true);
    };
    const closeModal = () => {
        setModal(false);
        setEditingSample(null);
        setForm({ audit_method_id: '', sample: '' });
    };

    const save = () => {
        setSaving(true);
        setErrors({});
        const req = editingSample
            ? axios.put(`/api/audit/bundles/${id}/criteria/${criteriaId}/samples/${editingSample.id}`, { sample: form.sample })
            : axios.post(`/api/audit/bundles/${id}/criteria/${criteriaId}/samples`, form);
        req.then(() => { closeModal(); fetchAll(); })
            .catch((err) => {
                if (err.response?.data?.errors) setErrors(err.response.data.errors);
            })
            .finally(() => setSaving(false));
    };

    if (loading) {
        return (<><Head title="Metode dan Sampel" /><PageLoader title="Memuat..." /></>);
    }
    if (fetchError) {
        return (
            <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
                <Head title="Metode dan Sampel" />
                <div style={{ maxWidth: '900px', margin: '0 auto' }}>
                    <a href={`${base}/detail/${id}/method`} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px', marginBottom: '16px' }}>
                        <ArrowLeft size={16} /> Kembali ke Metode dan Sampel
                    </a>
                    <div style={{ backgroundColor: '#fff', border: '1px solid #fecaca', borderRadius: '12px', padding: '20px', color: '#ef4444', fontSize: '13px' }}>
                        {fetchError}
                    </div>
                </div>
            </div>
        );
    }

    const sub = detail?.sub ?? {};

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
            <div style={{ maxWidth: '1280px', margin: '0 auto' }}>
            <Head title="Metode dan Sampel" />
            <div style={{ display: 'flex', gap: '24px', alignItems: 'flex-start', flexWrap: 'wrap' }}>
            <div style={{ flex: '1 1 600px', minWidth: 0 }}>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '12px', flexWrap: 'wrap', gap: '10px' }}>
                <a href={`${base}/detail/${id}/method`} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px' }}>
                    <ArrowLeft size={16} /> Kembali ke Metode dan Sampel
                </a>
            </div>
            <h1 style={{ fontSize: '18px', fontWeight: 800, color: 'var(--primary)', margin: '0 0 4px' }}>Metode dan Sampel Audit</h1>
            <h4 style={{ fontSize: '13px', margin: '0 0 20px' }}>{sub.title}</h4>
            {deleteError && <p style={{ fontSize: '12px', color: '#ef4444', marginBottom: '12px' }}>{deleteError}</p>}

            {(sub.sample_methods ?? []).map((m, i) => (
                <div key={m.id} style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '16px', marginBottom: '12px' }}>
                    <label style={S.label}>Metode</label>
                    <input value={m.name} disabled style={{ ...S.input, marginBottom: '12px' }} />
                    <label style={S.label}>Sampel</label>
                    <div className="rich-html" style={{ ...S.input, backgroundColor: '#f8fafc', minHeight: '60px' }} dangerouslySetInnerHTML={{ __html: m.pivot?.sample || '-' }} />
                    <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '6px', marginTop: '8px' }}>
                        <button onClick={() => startEditSample(m)} style={{ border: '1px solid #bfdbfe', background: '#eff6ff', color: '#1d4ed8', borderRadius: '6px', padding: '4px 10px', fontSize: '11px', fontWeight: 600, cursor: 'pointer', display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
                            <Pencil size={11} /> Ubah
                        </button>
                        <button onClick={() => axios.delete(`/api/audit/bundles/${id}/criteria/${criteriaId}/samples/${m.id}`).then(() => fetchAll()).catch((e) => setDeleteError(e?.response?.data?.message ?? 'Gagal menghapus sampel'))} style={{ border: '1px solid #fca5a5', background: '#fef2f2', color: '#ef4444', borderRadius: '6px', padding: '4px 10px', fontSize: '11px', fontWeight: 600, cursor: 'pointer' }}>
                            Hapus
                        </button>
                    </div>
                    {i < sub.sample_methods.length - 1 && <hr />}
                </div>
            ))}

            <button onClick={() => { setEditingSample(null); setForm({ audit_method_id: '', sample: '' }); setErrors({}); setModal(true); }} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '8px 14px', backgroundColor: '#fff', border: '1px solid var(--primary)', color: 'var(--primary)', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                <Plus size={14} /> Tambah Metode dan Sampel
            </button>

            {modal && (
                <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.4)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 9999, padding: '20px' }}>
                    <div style={{ backgroundColor: '#fff', borderRadius: '12px', padding: '24px', width: '100%', maxWidth: '560px' }}>
                        <h3 style={{ fontSize: '15px', fontWeight: 800, margin: '0 0 16px' }}>{editingSample ? 'Ubah Sampel Audit' : 'Metode dan Sampel Audit'}</h3>
                        {editingSample ? (
                            <>
                                <label style={S.label}>Metode</label>
                                <input value={editingSample.name} disabled style={{ ...S.input, marginBottom: '12px' }} />
                            </>
                        ) : (
                            <>
                                <label style={S.label}>Metode</label>
                                <select value={form.audit_method_id} onChange={(e) => setForm((p) => ({ ...p, audit_method_id: e.target.value }))} style={{ ...S.input, marginBottom: '12px', borderColor: errors.audit_method_id ? '#ef4444' : 'var(--border-color)' }}>
                                    <option value="">-- Pilih Metode --</option>
                                    {(detail?.methods ?? [])
                                        .filter((m) => !(sub.sample_methods ?? []).some((sm) => sm.id === m.id))
                                        .map((m) => (<option key={m.id} value={m.id}>{m.name}</option>))}
                                </select>
                                {errors.audit_method_id && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.audit_method_id[0]}</span>}
                            </>
                        )}
                        <label style={S.label}>Sampel Audit</label>
                        <RichText value={form.sample} onChange={(v) => setForm((p) => ({ ...p, sample: v }))} placeholder="Sampel audit" />
                        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', marginTop: '20px' }}>
                            <button onClick={closeModal} style={{ padding: '8px 16px', border: '1px solid var(--border-color)', borderRadius: '6px', backgroundColor: '#fff', cursor: 'pointer', fontSize: '12px' }}>Batal</button>
                            <button onClick={save} disabled={saving} style={{ padding: '8px 16px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: 600 }}>
                                {saving && <Loader2 size={14} />} Simpan
                            </button>
                        </div>
                    </div>
                </div>
            )}
            </div>
            <aside style={{ flex: '0 0 280px', minWidth: '240px' }}>
                <CriteriaTreeSidebar id={id} base={base} selected={criteriaId} target="method" />
            </aside>
            </div>
            </div>
        </div>
    );
}

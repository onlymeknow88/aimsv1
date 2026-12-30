import { Head, router } from '@inertiajs/react';
import { ArrowLeft, Loader2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';

const S = {
    label: { fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' },
    input: { width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box' },
};

const Err = ({ msg }) => !msg ? null : <span style={{ fontSize: '11px', color: '#ef4444' }}>{msg}</span>;

export function MandayForm({ initial, onSubmit, saving, errors = {} }) {
    const [form, setForm] = useState(initial ?? { minimum_people: '', maximum_people: '', high_risk: '', medium_risk: '', low_risk: '' });

    useEffect(() => {
        if (initial) setForm(initial);
    }, [initial?.minimum_people, initial?.maximum_people, initial?.high_risk, initial?.medium_risk, initial?.low_risk]);

    const set = (f, v) => setForm((p) => ({ ...p, [f]: v }));

    return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
            <h4 style={{ fontSize: '13px', fontWeight: 700, margin: 0 }}>Jumlah Tenaga Kerja</h4>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
                <div>
                    <label style={S.label}>Minimum</label>
                    <input value={form.minimum_people} onChange={(e) => set('minimum_people', e.target.value)} placeholder="1" style={{ ...S.input, borderColor: errors.minimum_people ? '#ef4444' : 'var(--border-color)' }} />
                    <Err msg={errors.minimum_people?.[0]} />
                </div>
                <div>
                    <label style={S.label}>Maksimum</label>
                    <input value={form.maximum_people} onChange={(e) => set('maximum_people', e.target.value)} placeholder="5" style={{ ...S.input, borderColor: errors.maximum_people ? '#ef4444' : 'var(--border-color)' }} />
                    <Err msg={errors.maximum_people?.[0]} />
                </div>
            </div>
            <h4 style={{ fontSize: '13px', fontWeight: 700, margin: 0 }}>Jumlah Hari Kerja Auditor</h4>
            <div>
                <label style={S.label}>Risiko Tinggi</label>
                <input value={form.high_risk} onChange={(e) => set('high_risk', e.target.value)} style={{ ...S.input, borderColor: errors.high_risk ? '#ef4444' : 'var(--border-color)' }} />
                <Err msg={errors.high_risk?.[0]} />
            </div>
            <div>
                <label style={S.label}>Risiko Menengah</label>
                <input value={form.medium_risk} onChange={(e) => set('medium_risk', e.target.value)} style={{ ...S.input, borderColor: errors.medium_risk ? '#ef4444' : 'var(--border-color)' }} />
                <Err msg={errors.medium_risk?.[0]} />
            </div>
            <div>
                <label style={S.label}>Risiko Rendah</label>
                <input value={form.low_risk} onChange={(e) => set('low_risk', e.target.value)} style={{ ...S.input, borderColor: errors.low_risk ? '#ef4444' : 'var(--border-color)' }} />
                <Err msg={errors.low_risk?.[0]} />
            </div>
            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', paddingTop: '8px' }}>
                <a href="/audit/mandays" style={{ padding: '9px 20px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', fontWeight: 600, backgroundColor: '#fff', color: 'var(--text-secondary)', textDecoration: 'none' }}>
                    Batal
                </a>
                <button onClick={() => onSubmit(form)} disabled={saving} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '9px 20px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                    {saving && <Loader2 size={14} />} Simpan
                </button>
            </div>
        </div>
    );
}

export function MandayCreatePage() {
    const [saving, setSaving] = useState(false);

    const [formErrors, setFormErrors] = useState({});
    const submit = (form) => {
        setSaving(true);
        setFormErrors({});
        axios.post('/api/audit/mandays', form)
            .then(() => router.visit('/audit/mandays'))
            .catch((err) => {
                if (err.response?.data?.errors) setFormErrors(err.response.data.errors);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            })
            .finally(() => setSaving(false));
    };

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
            <div style={{ maxWidth: '1100px', margin: '0 auto' }}>
            <Head title="Buat Mandays" />
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '24px', borderBottom: '1px solid var(--border-color)', paddingBottom: '12px', flexWrap: 'wrap', gap: '10px' }}>
                <a href="/audit/mandays" style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px' }}>
                    <ArrowLeft size={16} /> Kembali ke Master Mandays
                </a>
                <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>Siklus Pembuatan Mandays Baru</span>
            </div>
            <div style={{ width: '100%', maxWidth: '900px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px' }}>
                <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginTop: 0 }}>Master Mandays</h3>
                <MandayForm onSubmit={submit} saving={saving} errors={formErrors} />
            </div>
            </div>
        </div>
    );
}

export function MandayEditPage({ id }) {
    const [initial, setInitial] = useState(null);
    const [saving, setSaving] = useState(false);
    const [loading, setLoading] = useState(true);
    const [formErrors, setFormErrors] = useState({});

    useEffect(() => {
        axios.get('/api/audit/mandays').then((res) => {
            const found = (res.data?.result?.data ?? []).find((r) => r.id === id);
            if (found) {
                const byName = {};
                (found.severities ?? []).forEach((s) => { byName[(s.name ?? '').toLowerCase()] = s.pivot?.value; });
                const pick = (...keys) => {
                    for (const k of keys) {
                        const hit = Object.entries(byName).find(([name]) => name.includes(k));
                        if (hit) return hit[1];
                    }
                    return '';
                };
                setInitial({
                    minimum_people: found.minimum_people,
                    maximum_people: found.maximum_people,
                    high_risk: pick('tinggi', 'high'),
                    medium_risk: pick('sedang', 'medium'),
                    low_risk: pick('rendah', 'low'),
                });
            }
        }).finally(() => setLoading(false));
    }, [id]);

    const submit = (form) => {
        setSaving(true);
        setFormErrors({});
        axios.put(`/api/audit/mandays/${id}`, form)
            .then(() => router.visit('/audit/mandays'))
            .catch((err) => {
                if (err.response?.data?.errors) setFormErrors(err.response.data.errors);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            })
            .finally(() => setSaving(false));
    };

    if (loading) {
        return (<><Head title="Edit Mandays" /><PageLoader title="Memuat..." /></>);
    }

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
            <div style={{ maxWidth: '1100px', margin: '0 auto' }}>
            <Head title="Edit Mandays" />
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '24px', borderBottom: '1px solid var(--border-color)', paddingBottom: '12px', flexWrap: 'wrap', gap: '10px' }}>
                <a href="/audit/mandays" style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px' }}>
                    <ArrowLeft size={16} /> Kembali ke Master Mandays
                </a>
                <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>Siklus Pembaharuan Mandays</span>
            </div>
            <div style={{ width: '100%', maxWidth: '900px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px' }}>
                <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginTop: 0 }}>Master Mandays</h3>
                <MandayForm initial={initial} onSubmit={submit} saving={saving} errors={formErrors} />
            </div>
            </div>
        </div>
    );
}

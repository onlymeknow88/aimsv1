import { Head } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';
import AuditInfoHeader from '../Components/AuditInfoHeader';
import RichText from '../Components/RichText';

export default function FixIndex({ category, base, id }) {
    const [items, setItems] = useState([]);
    const [recs, setRecs] = useState({});
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);

    const fetchAll = () => {
        axios.get(`/api/audit/bundles/${id}/criteria`)
            .then((res) => {
                const list = [];
                (res.data?.result?.criteria ?? []).forEach((c) =>
                    (c.sub_criteria ?? []).forEach((s) => {
                        if (s.confirmance) list.push({ ...s });
                    }));
                setItems(list);
                const init = {};
                list.forEach((s) => { init[s.confirmance.id] = s.confirmance.fix_recommendation ?? ''; });
                setRecs(init);
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, [id]);

    const [notice, setNotice] = useState({ ok: '', err: '' });
    const save = () => {
        setSaving(true);
        setNotice({ ok: '', err: '' });
        axios.put(`/api/audit/bundles/${id}/fix-recommendation`, { recommendations: recs })
            .then(() => { setNotice({ ok: 'Tersimpan.', err: '' }); fetchAll(); })
            .catch((e) => setNotice({ ok: '', err: e?.response?.data?.message ?? 'Gagal menyimpan' }))
            .finally(() => setSaving(false));
    };

    if (loading) {
        return (<><Head title="Rekomendasi Perbaikan" /><PageLoader title="Memuat..." /></>);
    }

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="fix-recommendation">
            <Head title="Rekomendasi dan Peluang Perbaikan" />
            <AuditInfoHeader id={id} title="REKOMENDASI DAN PELUANG UNTUK PERBAIKAN" />
            <h6 style={{ fontSize: '12px', fontWeight: 700, margin: '0 0 12px' }}>Uraian Rekomendasi dan Peluang untuk Perbaikan</h6>
            {items.map((s) => (
                <div key={s.id} style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '16px', marginBottom: '12px' }}>
                    <div style={{ fontSize: '11px', color: 'var(--text-secondary)', marginBottom: '4px' }}>{s.title}</div>
                    <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' }}>
                        Rekomendasi dan Peluang untuk Perbaikan
                    </label>
                    <RichText
                        value={recs[s.confirmance.id] ?? ''}
                        onChange={(v) => setRecs((p) => ({ ...p, [s.confirmance.id]: v }))}
                        placeholder="Rekomendasi dan perbaikan"
                    />
                </div>
            ))}
            {items.length === 0 && <p style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>Belum ada data conformance.</p>}
            <div style={{ display: 'flex', justifyContent: 'flex-end', alignItems: 'center', gap: '12px', marginTop: '8px' }}>
                {notice.ok && <span style={{ fontSize: '12px', color: 'var(--success, #16a34a)', fontWeight: 600 }}>{notice.ok}</span>}
                {notice.err && <span style={{ fontSize: '12px', color: '#ef4444' }}>{notice.err}</span>}
                <button onClick={save} disabled={saving} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '9px 20px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                    {saving && <Loader2 size={14} />} Simpan
                </button>
            </div>
        </AuditDetailLayout>
    );
}

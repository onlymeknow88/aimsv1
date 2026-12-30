import { Head } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';
import AuditInfoHeader from '../Components/AuditInfoHeader';
import RichText from '../Components/RichText';

export default function ConformanceIndex({ category, base, id }) {
    const [items, setItems] = useState([]);
    const [descriptions, setDescriptions] = useState({});
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);

    const fetchAll = () => {
        axios.get(`/api/audit/bundles/${id}/conformances`)
            .then((res) => {
                const list = res.data?.result ?? [];
                setItems(list);
                const init = {};
                list.forEach((cf) => { init[cf.audit_sub_criteria_id] = cf.sub_criteria?.description ?? ''; });
                setDescriptions(init);
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, [id]);

    const [notice, setNotice] = useState({ ok: '', err: '' });
    const save = () => {
        setSaving(true);
        setNotice({ ok: '', err: '' });
        axios.put(`/api/audit/bundles/${id}/conformance`, { descriptions })
            .then(() => { setNotice({ ok: 'Tersimpan.', err: '' }); fetchAll(); })
            .catch((e) => setNotice({ ok: '', err: e?.response?.data?.message ?? 'Gagal menyimpan' }))
            .finally(() => setSaving(false));
    };

    if (loading) {
        return (<><Head title="Kesesuaian Audit" /><PageLoader title="Memuat..." /></>);
    }

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="conformance">
            <Head title="Kesesuaian Audit" />
            <AuditInfoHeader id={id} title="KESESUAIAN AUDIT" />
            <h6 style={{ fontSize: '12px', fontWeight: 700, margin: '0 0 12px' }}>Uraian Kesesuaian Audit</h6>
            {items.map((cf) => (
                <div key={cf.id} style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '16px', marginBottom: '12px' }}>
                    <div style={{ fontSize: '11px', color: 'var(--text-secondary)', marginBottom: '4px' }}>{cf.sub_criteria?.title}</div>
                    <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' }}>Keterangan</label>
                    <RichText
                        value={descriptions[cf.audit_sub_criteria_id] ?? ''}
                        onChange={(v) => setDescriptions((p) => ({ ...p, [cf.audit_sub_criteria_id]: v }))}
                        placeholder="Keterangan Audit"
                    />
                </div>
            ))}
            {items.length === 0 && <p style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>Belum ada data kesesuaian. Nilai sub kriteria sebagai Confirmance terlebih dahulu.</p>}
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

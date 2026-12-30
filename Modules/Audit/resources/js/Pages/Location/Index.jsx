import { Head } from '@inertiajs/react';
import { Loader2, Pencil, Trash2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';

export default function LocationIndex({ category, base, id }) {
    const [locations, setLocations] = useState([]);
    const [loading, setLoading] = useState(true);
    const [modal, setModal] = useState({ open: false, id: null, value: '' });
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState({});
    const [deleteError, setDeleteError] = useState('');

    const fetchAll = () => {
        setLoading(true);
        axios.get(`/api/audit/bundles/${id}/locations`)
            .then((res) => setLocations(res.data?.result ?? []))
            .finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, [id]);

    const save = () => {
        setSaving(true);
        setErrors({});
        const req = modal.id
            ? axios.put(`/api/audit/bundles/${id}/locations/${modal.id}`, { location: modal.value })
            : axios.post(`/api/audit/bundles/${id}/locations`, { location: modal.value });
        req.then(() => { setModal({ open: false, id: null, value: '' }); fetchAll(); })
            .catch((err) => {
                if (err.response?.data?.errors) setErrors(err.response.data.errors);
                else if (err.response?.data?.message) setErrors({ location: [err.response.data.message] });
            })
            .finally(() => setSaving(false));
    };

    if (loading) {
        return (<><Head title="Master Lokasi" /><PageLoader title="Memuat lokasi..." /></>);
    }

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="location">
            <Head title="Master Lokasi" />
            <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: '0 0 20px' }}>Master Lokasi</h1>
            {deleteError && <p style={{ fontSize: '12px', color: '#ef4444', margin: '0 0 12px' }}>{deleteError}</p>}
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden' }}>
                <div style={{ padding: '12px 16px' }}>
                    <button onClick={() => setModal({ open: true, id: null, value: '' })} style={{ backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', padding: '8px 14px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                        + Tambah Lokasi
                    </button>
                </div>
                <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
                    <thead>
                        <tr style={{ backgroundColor: '#f8fafc', textAlign: 'left' }}>
                            <th style={{ padding: '10px 12px', width: '50px' }}>No</th>
                            <th style={{ padding: '10px 12px' }}>Nama Lokasi</th>
                            <th style={{ padding: '10px 12px', width: '100px', textAlign: 'center' }}>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {locations.length === 0 && (
                            <tr><td colSpan={3} style={{ padding: '24px', textAlign: 'center', color: 'var(--text-secondary)' }}>Data tidak ditemukan</td></tr>
                        )}
                        {locations.map((loc, i) => (
                            <tr key={loc.id} style={{ borderTop: '1px solid var(--border-color)' }}>
                                <td style={{ padding: '10px 12px' }}>{i + 1}</td>
                                <td style={{ padding: '10px 12px' }}>{loc.location}</td>
                                <td style={{ padding: '10px 12px', textAlign: 'center' }}>
                                    <button onClick={() => setModal({ open: true, id: loc.id, value: loc.location })} style={{ border: '1px solid var(--border-color)', background: '#fff', borderRadius: '6px', padding: '4px 8px', cursor: 'pointer', marginRight: '6px' }}>
                                        <Pencil size={13} />
                                    </button>
                                    <button onClick={() => axios.delete(`/api/audit/bundles/${id}/locations/${loc.id}`).then(() => fetchAll()).catch((e) => setDeleteError(e?.response?.data?.message ?? 'Gagal menghapus lokasi'))} style={{ border: '1px solid #fca5a5', background: '#fef2f2', color: '#ef4444', borderRadius: '6px', padding: '4px 8px', cursor: 'pointer' }}>
                                        <Trash2 size={13} />
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            {modal.open && (
                <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.4)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 9999, padding: '20px' }}>
                    <div style={{ backgroundColor: '#fff', borderRadius: '12px', padding: '24px', width: '100%', maxWidth: '420px' }}>
                        <h3 style={{ fontSize: '15px', fontWeight: 800, margin: '0 0 16px' }}>{modal.id ? 'Ubah Lokasi' : 'Tambah Lokasi'}</h3>
                        <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' }}>Nama Lokasi</label>
                        <input value={modal.value} onChange={(e) => setModal((p) => ({ ...p, value: e.target.value }))} autoComplete="off" style={{ width: '100%', padding: '8px 12px', border: `1px solid ${errors.location ? '#ef4444' : 'var(--border-color)'}`, borderRadius: '6px', fontSize: '12px', boxSizing: 'border-box' }} />
                        {errors.location && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.location[0]}</span>}
                        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', marginTop: '20px' }}>
                            <button onClick={() => setModal({ open: false, id: null, value: '' })} style={{ padding: '8px 16px', border: '1px solid var(--border-color)', borderRadius: '6px', backgroundColor: '#fff', cursor: 'pointer', fontSize: '12px' }}>Batal</button>
                            <button onClick={save} disabled={saving} style={{ padding: '8px 16px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: 600 }}>
                                {saving && <Loader2 size={14} />} Simpan
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AuditDetailLayout>
    );
}

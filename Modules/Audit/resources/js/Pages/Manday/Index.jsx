import { Head } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import DeleteConfirmModal from '@/Components/DeleteConfirmModal';
import PageLoader from '@/Components/PageLoader';
import AuditLayout from '@Audit/Layouts/AuditLayout';

export default function MandayIndex() {
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const [del, setDel] = useState({ open: false, item: null });
    const [deleting, setDeleting] = useState(false);

    // Global: 1 master berlaku semua standar. Cari nilai per nama (ID/EN) agar tak tergantung urutan.
    const severityValue = (row, keywords) => {
        const found = (row.severities ?? []).find((s) =>
            keywords.some((k) => (s.name ?? '').toLowerCase().includes(k))
        );
        return found?.pivot?.value ?? '-';
    };

    const fetchAll = () => {
        setLoading(true);
        // FIX-013 UAT: tampil memanjang scroll (tanpa halaman).
        axios.get('/api/audit/mandays', { params: { limit: 100 } })
            .then((res) => {
                const r = res.data?.result ?? {};
                setItems(r.data ?? []);
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, []);

    const confirmDelete = () => {
        setDeleting(true);
        axios.delete(`/api/audit/mandays/${del.item.id}`)
            .then(() => { setDel({ open: false, item: null }); fetchAll(); })
            .catch(() => {})
            .finally(() => setDeleting(false));
    };

    if (loading) {
        return (<><Head title="Master Mandays" /><PageLoader title="Memuat..." /></>);
    }

    return (
        <AuditLayout>
            <Head title="Master Mandays" />
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px' }}>
                <div>
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>Master Mandays</h1>
                    <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>Berlaku global untuk semua standar (SMKP / SMK3 / ISO)</span>
                </div>
                <a href="/audit/mandays/create" style={{ padding: '8px 14px', backgroundColor: 'var(--primary)', color: '#fff', borderRadius: '6px', fontSize: '12px', fontWeight: 600, textDecoration: 'none' }}>
                    + Buat Mandays
                </a>
            </div>
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
                    <thead>
                        <tr style={{ backgroundColor: '#f8fafc', textAlign: 'left' }}>
                            <th style={{ padding: '10px 12px' }}>No</th>
                            <th style={{ padding: '10px 12px' }}>Jumlah Tenaga Kerja</th>
                            <th style={{ padding: '10px 12px' }}>Risiko Tinggi</th>
                            <th style={{ padding: '10px 12px' }}>Risiko Menengah</th>
                            <th style={{ padding: '10px 12px' }}>Risiko Rendah</th>
                            <th style={{ padding: '10px 12px', textAlign: 'center' }}>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {items.map((row, i) => (
                            <tr key={row.id} style={{ borderTop: '1px solid var(--border-color)' }}>
                                <td style={{ padding: '10px 12px' }}>{i + 1}</td>
                                <td style={{ padding: '10px 12px' }}>{row.minimum_people} - {row.maximum_people}</td>
                                <td style={{ padding: '10px 12px' }}>{severityValue(row, ['tinggi', 'high'])}</td>
                                <td style={{ padding: '10px 12px' }}>{severityValue(row, ['sedang', 'medium'])}</td>
                                <td style={{ padding: '10px 12px' }}>{severityValue(row, ['rendah', 'low'])}</td>
                                <td style={{ padding: '10px 12px', textAlign: 'center', display: 'flex', gap: '6px', justifyContent: 'center' }}>
                                    <a href={`/audit/mandays/edit/${row.id}`} style={{ border: '1px solid var(--border-color)', background: '#fff', borderRadius: '6px', padding: '4px 8px', color: 'var(--text-primary)' }}>
                                        <Pencil size={13} />
                                    </a>
                                    <button onClick={() => setDel({ open: true, item: row })} style={{ border: '1px solid #fca5a5', background: '#fef2f2', color: '#ef4444', borderRadius: '6px', padding: '4px 8px', cursor: 'pointer' }}>
                                        <Trash2 size={13} />
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <DeleteConfirmModal
                isOpen={del.open}
                itemName={`mandays ${del.item?.minimum_people}-${del.item?.maximum_people}`}
                deleting={deleting}
                onConfirm={confirmDelete}
                onClose={() => setDel({ open: false, item: null })}
            />
        </AuditLayout>
    );
}

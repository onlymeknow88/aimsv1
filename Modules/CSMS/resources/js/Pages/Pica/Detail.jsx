import axios from 'axios';
import { AlertTriangle, ArrowLeft, CheckCircle, XCircle } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import { Head, usePage } from '@inertiajs/react';

import CSMSLayout from '../../Layouts/CSMSLayout';
import PageLoader from '@/Components/PageLoader';

const card = { backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '20px', marginBottom: '20px', boxShadow: 'var(--shadow-sm)' };
const label = { fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', textTransform: 'uppercase', marginBottom: '4px', display: 'block' };
const value = { fontSize: '13px', color: 'var(--text-primary)', fontWeight: 600 };

const STATUS_COLOR = {
    'Open':    { color: '#FF8C24', bg: 'rgba(255,140,36,0.08)' },
    'Closed':  { color: '#2FBF71', bg: 'rgba(47,191,113,0.08)' },
    'Overdue': { color: '#ef4444', bg: 'rgba(239,68,68,0.08)' },
};

function StatusBadge({ status }) {
    const c = STATUS_COLOR[status] ?? { color: '#64748b', bg: 'rgba(100,116,139,0.1)' };
    return (
        <span style={{ color: c.color, backgroundColor: c.bg, padding: '4px 12px', borderRadius: '20px', fontSize: '11px', fontWeight: 700 }}>
            {status ?? '-'}
        </span>
    );
}

export default function PicaDetail() {
    const { id } = usePage().props;
    const [data, setData]     = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError]   = useState(false);

    useEffect(() => {
        axios.get(`/api/csms/picas/${id}`)
            .then((res) => setData(res.data?.result?.pica ?? null))
            .catch(() => setError(true))
            .finally(() => setLoading(false));
    }, [id]);

    if (loading) {
        return (
            <CSMSLayout>
                <Head title="Detail PICA CSMS" />
                <PageLoader title="Memuat data PICA..." />
            </CSMSLayout>
        );
    }

    if (error || !data) {
        return (
            <CSMSLayout>
                <Head title="Detail PICA CSMS" />
                <div style={{ textAlign: 'center', padding: '80px 20px' }}>
                    <AlertTriangle size={40} style={{ color: 'var(--danger, #ef4444)', marginBottom: '16px' }} />
                    <p style={{ fontSize: '14px', color: 'var(--text-secondary)', margin: '0 0 20px' }}>
                        Data PICA tidak ditemukan.
                    </p>
                    <a href="/csms/pica/lists" style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '13px' }}>
                        <ArrowLeft size={16} /> Kembali ke daftar PICA
                    </a>
                </div>
            </CSMSLayout>
        );
    }

    const { bidding, checklist } = data;
    const overdue = data.status === 'Overdue';

    return (
        <CSMSLayout>
            <Head title={`PICA: ${data.description ?? ''}`} />

            <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px' }}>
                {/* Top bar */}
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '24px', borderBottom: '1px solid var(--border-color)', paddingBottom: '12px', flexWrap: 'wrap', gap: '10px' }}>
                    <a href="/csms/pica/lists" style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px' }}>
                        <ArrowLeft size={16} /> Kembali ke daftar PICA
                    </a>
                    <StatusBadge status={data.status} />
                </div>

                {/* Temuan */}
                <div style={card}>
                    <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--primary)', margin: '0 0 16px', textTransform: 'uppercase' }}>
                        Temuan
                    </h4>
                    <p style={{ fontSize: '14px', color: 'var(--text-primary)', margin: 0, whiteSpace: 'normal', lineHeight: 1.6 }}>
                        {data.description ?? '-'}
                    </p>
                </div>

                {/* Meta */}
                <div style={{ ...card, display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '20px' }}>
                    <div>
                        <span style={label}>Perusahaan</span>
                        <span style={value}>{bidding?.company_name ?? '-'}</span>
                    </div>
                    <div>
                        <span style={label}>CCOW</span>
                        <span style={value}>{bidding?.ccow_name ?? '-'}</span>
                    </div>
                    <div>
                        <span style={label}>PIC</span>
                        <span style={value}>{data.pic ?? '-'}</span>
                    </div>
                    <div>
                        <span style={label}>Due Date</span>
                        <span style={{ ...value, color: overdue ? '#ef4444' : 'var(--text-primary)', fontWeight: overdue ? 700 : 600 }}>
                            {data.due_date ? new Date(data.due_date).toLocaleDateString('id-ID') : '-'}
                            {overdue && ' (terlambat)'}
                        </span>
                    </div>
                </div>

                {/* FIX-024: item checklist pemicu */}
                <div style={card}>
                    <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--primary)', margin: '0 0 16px', textTransform: 'uppercase' }}>
                        Item Checklist Pemicu
                    </h4>
                    {checklist ? (
                        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '16px' }}>
                            <div>
                                <span style={label}>Kriteria</span>
                                <span style={{ ...value, fontWeight: 400, whiteSpace: 'normal' }}>
                                    {checklist.crtiteria ?? '-'}
                                </span>
                            </div>
                            <div>
                                <span style={label}>Point</span>
                                <span style={{ ...value, fontWeight: 400 }}>{checklist.point ?? '-'}</span>
                            </div>
                            <div>
                                <span style={label}>Jawaban Audit</span>
                                <span style={{
                                    ...value,
                                    color: checklist.value === 'Tidak' || checklist.value === 'N/A' ? '#ef4444' : 'var(--text-primary)',
                                }}>
                                    {checklist.value ?? '-'}
                                </span>
                            </div>
                        </div>
                    ) : (
                        <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: 0 }}>
                            PICA ini tidak tertaut ke item checklist tertentu.
                        </p>
                    )}
                </div>

                {/* Dokumen asal */}
                {bidding && (
                    <div style={card}>
                        <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--primary)', margin: '0 0 12px', textTransform: 'uppercase' }}>
                            Dokumen Asal
                        </h4>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '16px', flexWrap: 'wrap' }}>
                            <span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>
                                {bidding.criteria} &middot; {bidding.status} &middot; {bidding.csms_doc_number ?? bidding.license_number ?? '-'}
                            </span>
                            <a href={`/csms/bidding/detail/${bidding.id}`} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', color: 'var(--primary)', fontSize: '12px', fontWeight: 600, textDecoration: 'none' }}>
                                Lihat detail dokumen <ArrowLeft size={12} style={{ transform: 'rotate(180deg)' }} />
                            </a>
                        </div>
                    </div>
                )}

                {data.status === 'Closed' && (
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#2FBF71', fontSize: '12px', fontWeight: 600 }}>
                        <CheckCircle size={16} /> Tindakan ini telah diselesaikan.
                    </div>
                )}
                {data.status === 'Open' && (
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: 'var(--text-secondary)', fontSize: '12px' }}>
                        <XCircle size={16} /> Gunakan tombol "Closed" pada daftar PICA untuk menandai selesai.
                    </div>
                )}
            </div>
        </CSMSLayout>
    );
}

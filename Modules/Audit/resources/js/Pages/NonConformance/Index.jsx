import { Head } from '@inertiajs/react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';
import AuditInfoHeader from '../Components/AuditInfoHeader';
import { collectNcr } from '../utils/auditNcr.js';

export default function NonConformanceIndex({ category, base, id }) {
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const isSMKP = category === 'SMKP';

    useEffect(() => {
        axios.get(`/api/audit/bundles/${id}/criteria`)
            .then((res) => {
                const list = [];
                (res.data?.result?.criteria ?? []).forEach((c) =>
                    list.push(...collectNcr(c.sub_criteria ?? [])));
                setItems(list);
            })
            .finally(() => setLoading(false));
    }, [id]);

    if (loading) {
        return (<><Head title="Ketidaksesuaian Audit" /><PageLoader title="Memuat..." /></>);
    }

    const counts = { critical: 0, mayor: 0, minor: 0 };
    items.forEach((s) => {
        const cat = (s.ncr.category ?? '').toLowerCase();
        if (counts[cat] !== undefined) counts[cat] += 1;
    });

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="non-conformance">
            <Head title="Ketidaksesuaian Audit" />
            <AuditInfoHeader id={id} title="KETIDAKSESUAIAN AUDIT" />
            <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: '0 0 16px' }}>
                Data ketidaksesuaian diisi melalui menu <a href={`${base}/detail/${id}/criteria`} style={{ color: 'var(--primary)' }}>Kriteria Audit</a> dengan memilih status "Non Confirmance".
            </p>
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
                    <thead>
                        <tr style={{ backgroundColor: '#f8fafc', textAlign: 'left' }}>
                            <th style={{ padding: '10px 12px', width: '50px' }}>No</th>
                            <th style={{ padding: '10px 12px' }}>Nomor Ketidaksesuaian</th>
                            <th style={{ padding: '10px 12px' }}>Deskripsi</th>
                            <th style={{ padding: '10px 12px' }}>Kategori</th>
                            <th style={{ padding: '10px 12px' }}>Batas Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        {items.length === 0 && (
                            <tr><td colSpan={5} style={{ padding: '24px', textAlign: 'center', color: 'var(--text-secondary)' }}>Data tidak ditemukan</td></tr>
                        )}
                        {items.map((s, i) => (
                            <tr key={s.id} style={{ borderTop: '1px solid var(--border-color)' }}>
                                <td style={{ padding: '10px 12px' }}>{i + 1}</td>
                                <td style={{ padding: '10px 12px' }}>
                                    {s.ncr.id ? (
                                        <a href={`${base}/detail/${id}/non-conformance/${s.ncr.id}`} style={{ color: 'var(--primary)', fontWeight: 700 }}>
                                            {s.ncr.non_confirmance_number ?? '-'}
                                        </a>
                                    ) : (
                                        <span style={{ color: 'var(--text-secondary)' }}>
                                            {s.ncr.non_confirmance_number ?? 'Belum bernomor — buka detail kriteria lalu Simpan ulang'}
                                        </span>
                                    )}
                                </td>
                                <td style={{ padding: '10px 12px' }}>{(s.ncr.problem_description ?? '').replace(/<[^>]*>/g, '')}</td>
                                <td style={{ padding: '10px 12px', textTransform: 'capitalize' }}>{s.ncr.category ?? '-'}</td>
                                <td style={{ padding: '10px 12px' }}>{s.ncr.due_date ? new Date(s.ncr.due_date).toLocaleDateString('id-ID') : '-'}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            {isSMKP && (
                <p style={{ fontSize: '12px', color: 'var(--text-secondary)', marginTop: '12px' }}>
                    Jumlah Temuan Kritikal {counts.critical} · Mayor {counts.mayor} · Minor {counts.minor}
                </p>
            )}
        </AuditDetailLayout>
    );
}

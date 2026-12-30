import { Head } from '@inertiajs/react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';
import AuditInfoHeader from '../Components/AuditInfoHeader';
import { collectNcr } from '../utils/auditNcr.js';

const strip = (html) => (html ?? '').replace(/<[^>]*>/g, '');

export default function FixPlan({ category, base, id }) {
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);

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
        return (<><Head title="Rencana Tindak Lanjut" /><PageLoader title="Memuat..." /></>);
    }

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="fix-plan">
            <Head title="Rencana Tindak Lanjut Audit" />
            <AuditInfoHeader id={id} title="RENCANA TINDAK LANJUT AUDIT" />
            <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: '0 0 16px' }}>
                Isi tindak lanjut dan rekomendasi melalui menu <a href={`${base}/detail/${id}/criteria`} style={{ color: 'var(--primary)' }}>Kriteria Audit</a>.
            </p>
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden' }}>
                <div style={{ overflowX: 'auto' }}>
                    <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px', minWidth: '900px' }}>
                        <thead>
                            <tr style={{ backgroundColor: '#f8fafc', textAlign: 'left' }}>
                                <th style={{ padding: '10px 12px', width: '40px' }}>No</th>
                                <th style={{ padding: '10px 12px' }}>Nomor</th>
                                <th style={{ padding: '10px 12px' }}>Deskripsi</th>
                                <th style={{ padding: '10px 12px' }}>Akar Permasalahan</th>
                                <th style={{ padding: '10px 12px' }}>Tindakan Koreksi</th>
                                <th style={{ padding: '10px 12px' }}>Penanggung Jawab</th>
                                <th style={{ padding: '10px 12px' }}>Batas Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.length === 0 && (
                                <tr><td colSpan={7} style={{ padding: '24px', textAlign: 'center', color: 'var(--text-secondary)' }}>Data tidak ditemukan</td></tr>
                            )}
                            {items.map((s, i) => (
                                <tr key={s.id} style={{ borderTop: '1px solid var(--border-color)' }}>
                                    <td style={{ padding: '10px 12px' }}>{i + 1}</td>
                                    <td style={{ padding: '10px 12px' }}>{s.ncr.non_confirmance_number ?? '-'}</td>
                                    <td style={{ padding: '10px 12px' }}>{strip(s.ncr.problem_description)}</td>
                                    <td style={{ padding: '10px 12px' }}>{strip(s.ncr.root_cause_investigation)}</td>
                                    <td style={{ padding: '10px 12px' }}>{strip(s.ncr.fix_action)}</td>
                                    <td style={{ padding: '10px 12px' }}>{s.ncr.auditee ?? '-'}</td>
                                    <td style={{ padding: '10px 12px' }}>{s.ncr.due_date ? new Date(s.ncr.due_date).toLocaleDateString('id-ID') : '-'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuditDetailLayout>
    );
}

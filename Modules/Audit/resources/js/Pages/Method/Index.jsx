import { Head, router } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';
import AuditInfoHeader from '../Components/AuditInfoHeader';

const roman = (n) => {
    const map = [[10, 'X'], [9, 'IX'], [5, 'V'], [4, 'IV'], [1, 'I']];
    let out = '';
    let num = n;
    map.forEach(([v, s]) => { while (num >= v) { out += s; num -= v; } });
    return out;
};
const codeOf = (title) => (title ?? '').split(' ')[0];
const nameOf = (title) => (title ?? '').split(' ').slice(1).join(' ');

export default function MethodIndex({ category, base, id }) {
    const [module, setModule] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        axios.get(`/api/audit/bundles/${id}/criteria`)
            .then((res) => setModule(res.data?.result))
            .finally(() => setLoading(false));
    }, [id]);

    if (loading) {
        return (<><Head title="Metode dan Sampel" /><PageLoader title="Memuat metode..." /></>);
    }

    const goTo = (subId) => router.visit(`${base}/detail/${id}/method/${subId}`);

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="method">
            <Head title="Metode dan Sampel" />
            <AuditInfoHeader id={id} title="METODE DAN SAMPEL AUDIT" showProgress />
            <div style={{ display: 'flex', gap: '8px', marginBottom: '16px' }}>
                <a href={`/api/audit/bundles/${id}/export/method/pdf`} style={{ padding: '6px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '11px', fontWeight: 600, backgroundColor: '#fff', color: 'var(--text-primary)', textDecoration: 'none' }}>Export PDF</a>
                <a href={`/api/audit/bundles/${id}/export/method/doc`} style={{ padding: '6px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '11px', fontWeight: 600, backgroundColor: '#fff', color: 'var(--text-primary)', textDecoration: 'none' }}>Export Word</a>
            </div>
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
                    <thead>
                        <tr style={{ backgroundColor: '#f8fafc', textAlign: 'left' }}>
                            <th style={{ padding: '10px 12px', width: '60px' }}>No</th>
                            <th style={{ padding: '10px 12px' }} colSpan={3}>Kriteria</th>
                        </tr>
                    </thead>
                    <tbody>
                        {(module?.criteria ?? []).map((c, ci) => (
                            <React.Fragment key={c.id}>
                                <tr style={{ borderTop: '1px solid var(--border-color)', backgroundColor: '#f1f5f9' }}>
                                    <td style={{ padding: '10px 12px', fontWeight: 800, textAlign: 'center' }}>{roman(ci + 1)}</td>
                                    <td style={{ padding: '10px 12px', fontWeight: 700 }} colSpan={3}>{nameOf(c.title)}</td>
                                </tr>
                                {(c.sub_criteria ?? []).map((s) => (
                                    <React.Fragment key={s.id}>
                                        <tr style={{ borderTop: '1px solid var(--border-color)' }}>
                                            <td style={{ padding: '8px 12px' }} />
                                            <td style={{ padding: '8px 12px' }}>{codeOf(s.title)}</td>
                                            <td style={{ padding: '8px 12px' }} colSpan={2}>
                                                {nameOf(s.title)}{' '}
                                                {(s.children ?? []).length === 0 && !!s.has_point && (
                                                    <button onClick={() => goTo(s.id)} style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: 'var(--primary)' }} aria-label="Detail">
                                                        <Pencil size={13} />
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                        {(s.children ?? []).map((k) => {
                                            const isLeaf = (k.children ?? []).length === 0;
                                            return (
                                                <tr key={k.id} style={{ borderTop: '1px solid var(--border-color)' }}>
                                                    <td style={{ padding: '8px 12px' }} />
                                                    <td style={{ padding: '8px 12px' }}>{codeOf(k.title)}</td>
                                                    <td style={{ padding: '8px 12px' }} colSpan={2}>
                                                        {nameOf(k.title)}{' '}
                                                        {isLeaf && !!k.has_point && (
                                                            <button onClick={() => goTo(k.id)} style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: 'var(--primary)' }} aria-label="Detail">
                                                                <Pencil size={13} />
                                                            </button>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </React.Fragment>
                                ))}
                            </React.Fragment>
                        ))}
                    </tbody>
                </table>
            </div>
        </AuditDetailLayout>
    );
}

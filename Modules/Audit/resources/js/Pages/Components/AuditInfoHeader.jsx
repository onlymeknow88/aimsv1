import React, { useEffect, useState } from 'react';
import axios from 'axios';

// Blok judul h3 tengah + info Judul/Perusahaan/Tanggal persis blade
// (plan/schedule/method/conformance/non-conformance/fix/...).
export default function AuditInfoHeader({ id, title, showProgress = false }) {
    const [audit, setAudit] = useState(null);

    useEffect(() => {
        axios.get(`/api/audit/bundles/${id}`)
            .then((res) => setAudit(res.data?.result))
            .catch(() => {});
    }, [id]);

    const dateFmt = (v) => (v ? new Date(v).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '-');

    const row = (label, value) => (
        <div style={{ display: 'grid', gridTemplateColumns: '160px 1fr', fontSize: '12px', padding: '2px 0' }}>
            <span>{label}</span>
            <span>: {value}</span>
        </div>
    );

    return (
        <div style={{ marginBottom: '20px' }}>
            <h3 style={{ textAlign: 'center', fontSize: '17px', fontWeight: 800, margin: '0 0 16px' }}>{title}</h3>
            {row('Judul', audit?.title ?? '...')}
            {row('Nama Perusahaan', audit?.company?.company_name ?? '...')}
            {row('Tanggal Audit', `${dateFmt(audit?.start_at)} - ${dateFmt(audit?.end_at)}`)}
            {showProgress && row('Progress', `${audit?.progress ?? 0} %`)}
        </div>
    );
}

import { AlertTriangle, ArrowLeft, CheckCircle, Paperclip, Send, Undo2 } from 'lucide-react';
import { Head, usePage } from '@inertiajs/react';
import axios from 'axios';
import BlobPreviewModal from '@/Components/BlobPreviewModal';
import React, { useCallback, useEffect, useState } from 'react';
import KoLayout from '../../Layouts/KoLayout';

const card = { backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '24px', boxShadow: 'var(--shadow-sm)' };
const sectionTitle = { fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginBottom: '12px', textTransform: 'uppercase' };

const ACTIONS_BY_STATUS = {
    'Open': ['submit'],
    'Under Admin Verification': ['approve', 'return'],
    'Under Coordinator Verification': ['solve', 'return'],
    'Returned': ['submit'],
    'Solved': [],
};
const ACTION_LABEL = { submit: 'Submit', approve: 'Approve', solve: 'Solve', return: 'Return' };
// Alur status temuan (parity IssueReportStatus + API verify).
const FLOW = ['Open', 'Under Admin Verification', 'Under Coordinator Verification', 'Solved'];

function InfoRow({ label, value, href }) {
    return (
        <div style={{ display: 'flex', borderBottom: '1px solid #f8fafc', paddingBottom: '8px', marginBottom: '8px', fontSize: '12px' }}>
            <span style={{ width: '200px', flexShrink: 0, fontWeight: 600, color: 'var(--text-secondary)' }}>{label}</span>
            {href
                ? <a href={href} style={{ fontWeight: 600, color: 'var(--primary)', textDecoration: 'none' }}>{value || '—'}</a>
                : <span style={{ fontWeight: 500, color: 'var(--text-primary)' }}>{value || '—'}</span>}
        </div>
    );
}

export default function IssueDetail() {
    const { id } = usePage().props;
    const [doc, setDoc] = useState(null);
    const [loading, setLoading] = useState(true);
    const [acting, setActing] = useState(false);
    const [previewFile, setPreviewFile] = useState(null);

    const fetchDoc = useCallback(() => {
        setLoading(true);
        axios.get(`/api/ko/issues/${id}`)
            .then(res => setDoc(res.data?.result ?? null))
            .catch(() => {})
            .finally(() => setLoading(false));
    }, [id]);

    useEffect(() => { fetchDoc(); }, [fetchDoc]);

    const doAction = async (action) => {
        let message = '';
        if (action === 'return') {
            message = window.prompt('Alasan pengembalian temuan:') ?? '';
            if (!message.trim()) return;
        } else if (!confirm(`${ACTION_LABEL[action]} temuan ini?`)) {
            return;
        }
        setActing(true);
        try {
            await axios.post(`/api/ko/issues/${id}/verify`, { action, message });
            fetchDoc();
        } catch {}
        finally { setActing(false); }
    };

    const handlePreview = (f) => {
        setPreviewFile({
            id: f.id,
            file_name: f.name || (f.attachment ? f.attachment.split('/').pop() : 'Lampiran'),
            name: f.name,
            type: 'ko_issue',
            path: f.attachment,
        });
    };

    if (loading) return (
        <KoLayout>
            <Head title="Detail Temuan KO" />
            <div style={{ padding: '40px', textAlign: 'center', fontSize: '12px', color: 'var(--text-secondary)' }}>Memuat detail temuan...</div>
        </KoLayout>
    );
    if (!doc) return (
        <KoLayout>
            <Head title="Detail Temuan KO" />
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', minHeight: '60vh', flexDirection: 'column', gap: '12px' }}>
                <p style={{ fontSize: '14px', fontWeight: 700, color: 'var(--text-primary)' }}>Temuan tidak ditemukan.</p>
                <a href="/ko/issues" style={{ color: 'var(--primary)', fontSize: '13px' }}>← Kembali ke daftar</a>
            </div>
        </KoLayout>
    );

    const unit = doc.ko_unit ?? {};
    const proposal = doc.ko_proposal ?? {};
    const field = doc.ko_commissioning_field ?? {};
    const actions = ACTIONS_BY_STATUS[doc.status] ?? [];
    const flowIdx = FLOW.indexOf(doc.status);

    return (
        <KoLayout>
            <Head title={`Temuan ${unit.call_sign ?? ''}`} />

            <div style={{ marginBottom: '20px', display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '10px' }}>
                <a href="/ko/issues" style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px' }}>
                    <ArrowLeft size={16} /> Kembali ke Issue Report
                </a>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
                    <span style={{ fontSize: '11px', fontWeight: 700, padding: '3px 10px', borderRadius: '20px', backgroundColor: 'rgba(255,140,36,0.1)', color: '#FF8C24' }}>{doc.status}</span>
                    {actions.map(a => (
                        <button key={a} onClick={() => doAction(a)} disabled={acting}
                            style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '8px 14px', borderRadius: '6px', fontSize: '11px', fontWeight: 700, cursor: 'pointer', border: a === 'return' ? '1px solid var(--danger)' : 'none', backgroundColor: a === 'return' ? '#fff' : 'var(--primary)', color: a === 'return' ? 'var(--danger)' : '#fff', opacity: acting ? 0.7 : 1 }}>
                            {a === 'return' ? <Undo2 size={13} /> : a === 'submit' ? <Send size={13} /> : <CheckCircle size={13} />}
                            {ACTION_LABEL[a]}
                        </button>
                    ))}
                </div>
            </div>

            <div style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>
                <div style={card}>
                    <h4 style={sectionTitle}>Temuan</h4>
                    <InfoRow label="Tanggal" value={doc.created_at ? new Date(doc.created_at).toLocaleDateString('id-ID') : ''} />
                    <InfoRow label="Desc Temuan" value={doc.note} />
                    <InfoRow label="Kode Bahaya" value={doc.hazard_code} />
                    <InfoRow label="Item Komisioning" value={field.number ? `${field.number} — ${String(field.question ?? '').replace(/<[^>]*>/g, '').slice(0, 120)}` : ''} />
                    {doc.returned_message && <InfoRow label="Pesan Return" value={doc.returned_message} />}
                </div>

                <div style={card}>
                    <h4 style={sectionTitle}>Alur Status</h4>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap' }}>
                        {FLOW.map((s, i) => (
                            <React.Fragment key={s}>
                                <span style={{ fontSize: '11px', fontWeight: 700, padding: '5px 12px', borderRadius: '20px',
                                    backgroundColor: doc.status === 'Returned' ? 'rgba(148,163,184,0.15)' : i < flowIdx ? 'rgba(47,191,113,0.15)' : i === flowIdx ? 'var(--primary)' : 'rgba(148,163,184,0.12)',
                                    color: doc.status === 'Returned' ? '#64748b' : i <= flowIdx ? (i === flowIdx ? '#fff' : '#2FBF71') : '#94a3b8' }}>
                                    {s}
                                </span>
                                {i < FLOW.length - 1 && <span style={{ color: '#cbd5e1' }}>→</span>}
                            </React.Fragment>
                        ))}
                        {doc.status === 'Returned' && (
                            <span style={{ fontSize: '11px', fontWeight: 700, padding: '5px 12px', borderRadius: '20px', backgroundColor: 'rgba(239,68,68,0.12)', color: '#ef4444' }}>Returned</span>
                        )}
                    </div>
                </div>

                <div style={card}>
                    <h4 style={sectionTitle}>Unit</h4>
                    <InfoRow label="Call Sign" value={unit.call_sign} />
                    <InfoRow label="Merk / Brand" value={unit.ko_brand?.name} />
                    <InfoRow label="Serial Number" value={unit.serial_number} />
                    <InfoRow label="Identity Number" value={unit.identity_number} />
                    <InfoRow label="Kategori SPIP" value={unit.ko_spip_unit?.ko_spip_type?.ko_spip_category?.name} />
                    <InfoRow label="Klasifikasi SPIP" value={unit.ko_spip_unit?.ko_spip_type?.name} />
                    <InfoRow label="Deskripsi SPIP" value={unit.ko_spip_unit?.name} />
                </div>

                <div style={card}>
                    <h4 style={sectionTitle}>Proposal Terkait</h4>
                    {proposal.id ? (
                        <>
                            <InfoRow label="Nomor Proposal" value={proposal.number} href={`/ko/proposals/${proposal.id}`} />
                            <InfoRow label="Perusahaan" value={proposal.company?.company_name} />
                            <InfoRow label="CCOW" value={proposal.ccow?.company_name} />
                            <InfoRow label="Area" value={proposal.area} />
                            <InfoRow label="Status Proposal" value={proposal.status} />
                        </>
                    ) : (
                        <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: 0 }}>Temuan tanpa proposal terkait.</p>
                    )}
                </div>

                <div style={card}>
                    <h4 style={sectionTitle}>Lampiran ({(doc.attachments ?? []).length})</h4>
                    {!doc.attachments?.length ? (
                        <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: 0 }}>Belum ada lampiran.</p>
                    ) : (
                        doc.attachments.map(f => (
                            <div key={f.id} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', border: '1px solid #f1f5f9', borderRadius: '8px', padding: '8px 12px', marginBottom: '8px', fontSize: '12px' }}>
                                <span style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', fontWeight: 600, color: 'var(--text-primary)' }}>
                                    <AlertTriangle size={13} style={{ color: 'var(--text-secondary)' }} />
                                    {f.name || String(f.attachment ?? '').split('/').pop()}
                                    <span style={{ fontWeight: 400, color: 'var(--text-secondary)', fontSize: '11px' }}>{f.size ?? ''}</span>
                                </span>
                                <button type="button" onClick={() => handlePreview(f)}
                                    style={{ display: 'inline-flex', alignItems: 'center', gap: '5px', fontSize: '11px', fontWeight: 700, color: 'var(--primary)', background: 'rgba(59,130,246,0.08)', border: '1px solid rgba(59,130,246,0.2)', borderRadius: '5px', padding: '4px 10px', cursor: 'pointer' }}>
                                    <Paperclip size={12} /> Preview
                                </button>
                            </div>
                        ))
                    )}
                </div>
            </div>

            {previewFile && (
                <BlobPreviewModal attachment={previewFile} onClose={() => setPreviewFile(null)} />
            )}
        </KoLayout>
    );
}

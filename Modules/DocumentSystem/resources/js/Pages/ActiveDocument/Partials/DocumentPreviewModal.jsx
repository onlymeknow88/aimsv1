import React, { useState } from 'react';
import { X, FileText, Download, Clock, CheckCircle2 } from 'lucide-react';

export default function DocumentPreviewModal({ doc, onClose, onDownload }) {
    const [downloadInfo, setDownloadInfo] = useState(null);

    if (!doc) return null;

    const handleDownloadClick = () => {
        const isStampedDoc = Boolean(doc?.uncontrolled_file_path) || (doc?.attachments || []).some(
            att => (att.file_name || '').toUpperCase().startsWith('FINAL_')
                || ((att.path || '').split('/').pop() || '').toUpperCase().startsWith('FINAL_')
        );

        if (isStampedDoc) {
            const now = new Date();
            const dateStr = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
            const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
            setDownloadInfo({ date: dateStr, time: timeStr });
        } else {
            setDownloadInfo(null);
        }

        if (onDownload) {
            onDownload(doc);
        }
    };

    return (
        <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15, 23, 42, 0.6)', backdropFilter: 'blur(4px)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000, padding: '20px' }}>
            <div style={{ backgroundColor: 'var(--card-bg)', borderRadius: '16px', width: '95vw', maxWidth: '850px', padding: '28px', boxShadow: 'var(--shadow-lg)' }}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px', borderBottom: '1px solid var(--border-color)', paddingBottom: '14px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                        <FileText size={20} style={{ color: 'var(--primary)' }} />
                        <h3 style={{ fontSize: '15px', fontWeight: 700, color: 'var(--text-primary)', margin: 0 }}>Detail & Pratinjau Dokumen</h3>
                    </div>
                    <X size={18} style={{ cursor: 'pointer', color: 'var(--text-muted)' }} onClick={onClose} />
                </div>

                <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                    <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px', backgroundColor: '#f8fafc', padding: '16px', borderRadius: '10px', border: '1px solid var(--border-color)' }}>
                        <div>
                            <span style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-muted)', display: 'block', marginBottom: '2px' }}>NO. DOKUMEN</span>
                            <span style={{ fontSize: '13px', fontWeight: 700, color: 'var(--primary)' }}>{doc.document_number || '-'}</span>
                        </div>
                        <div>
                            <span style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-muted)', display: 'block', marginBottom: '2px' }}>LEVEL &amp; REVISI</span>
                            <span style={{ fontSize: '12.5px', fontWeight: 600 }}>{doc.document_level || '-'} (Rev {doc.revision ?? 0})</span>
                        </div>
                        <div>
                            <span style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-muted)', display: 'block', marginBottom: '2px' }}>PERUSAHAAN (CCOW)</span>
                            <span style={{ fontSize: '12px', fontWeight: 600 }}>{doc.company?.company_name || '-'}</span>
                        </div>
                        <div>
                            <span style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-muted)', display: 'block', marginBottom: '2px' }}>STATUS</span>
                            <span style={{ fontSize: '12px', fontWeight: 700, color: String(doc.status) === '5' ? 'var(--success)' : 'var(--text-primary)' }}>
                                {String(doc.status) === '5' ? 'ACTIVE' : doc.status}
                            </span>
                        </div>
                    </div>
                    <div>
                        <span style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-muted)', display: 'block', marginBottom: '4px' }}>JUDUL DOKUMEN</span>
                        <span style={{ fontSize: '14px', fontWeight: 700, color: 'var(--text-primary)' }}>{doc.title}</span>
                    </div>
                    {doc.description && (
                        <div>
                            <span style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-muted)', display: 'block', marginBottom: '4px' }}>DESKRIPSI</span>
                            <div style={{ fontSize: '12px', color: 'var(--text-secondary)', lineHeight: '1.6', backgroundColor: '#fafafa', padding: '12px', borderRadius: '8px', border: '1px solid #f1f5f9' }} dangerouslySetInnerHTML={{ __html: doc.description }} />
                        </div>
                    )}
                </div>

                {downloadInfo && (
                    <div style={{
                        marginTop: '16px',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '8px',
                        backgroundColor: '#f0fdf4',
                        border: '1px solid #bbf7d0',
                        color: '#15803d',
                        borderRadius: '8px',
                        padding: '8px 14px',
                        fontSize: '11px',
                        fontWeight: 600
                    }}>
                        <CheckCircle2 size={14} />
                        <span>Dokumen diunduh pada {downloadInfo.date}, pukul {downloadInfo.time}</span>
                    </div>
                )}

                <button onClick={handleDownloadClick} style={{ width: '100%', marginTop: '20px', padding: '12px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '8px', fontWeight: 700, cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px', fontSize: '12px' }}>
                    <Download size={15} /> Download Dokumen
                </button>
            </div>
        </div>
    );
}

import React, { useState } from 'react';
import axios from 'axios';
import { Clock, Download, Eye, History, Paperclip, Trash2 } from 'lucide-react';

const cardStyle = {
    backgroundColor: 'var(--card-bg)',
    border: '1px solid var(--border-color)',
    borderRadius: '12px',
    padding: '20px',
    boxShadow: 'var(--shadow-sm)',
};

const isSystemActivity = (desc) => {
    const d = (desc || '').toLowerCase();
    return d.includes('submit for review') ||
           d.includes('approved by') ||
           d.includes('rejected by') ||
           d.includes('closed') ||
           d.includes('resubmitted') ||
           d.includes('created');
};

function formatFileSize(bytes) {
    const b = Number(bytes);
    if (!b || isNaN(b)) return '';
    if (b < 1024) return `${b} B`;
    if (b < 1024 * 1024) return `${(b / 1024).toFixed(1)} KB`;
    return `${(b / (1024 * 1024)).toFixed(1)} MB`;
}

export default function DetailActivity({ doc, onRefresh, onPreviewFile, isFullWidth = false }) {
    const [deletingId, setDeletingId] = useState(null);

    if (!doc) return null;

    const activities = doc.activities || [];
    const isClosed   = doc.status === 'Closed';

    const handleDeleteActivity = async (activityId) => {
        if (!window.confirm('Apakah Anda yakin ingin menghapus catatan aktivitas ini?')) return;
        setDeletingId(activityId);
        try {
            await axios.delete(`/api/pica/activities/${activityId}`);
            onRefresh && onRefresh();
        } catch (err) {
            alert(err.response?.data?.message || 'Gagal menghapus aktivitas.');
        } finally {
            setDeletingId(null);
        }
    };

    return (
        <div style={cardStyle}>
            {/* Header */}
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', borderBottom: '1px solid var(--border-color)', paddingBottom: '12px', marginBottom: '16px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <div style={{ width: '28px', height: '28px', borderRadius: '6px', backgroundColor: 'rgba(21,59,115,0.08)', color: 'var(--primary)', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                        <History size={15} />
                    </div>
                    <div>
                        <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary)', margin: 0 }}>Timeline Aktivitas & Catatan</h4>
                        <span style={{ fontSize: '11px', color: 'var(--text-secondary)' }}>Riwayat perubahan, persetujuan, dan catatan dari alur dokumen</span>
                    </div>
                </div>
                <span style={{ fontSize: '11px', fontWeight: 700, padding: '2px 8px', borderRadius: '12px', backgroundColor: '#f1f5f9', color: 'var(--text-secondary)' }}>
                    {activities.length} Entri
                </span>
            </div>

            {/* Activity List Feed */}
            <div style={{ display: 'flex', flexDirection: 'column', gap: '12px', maxHeight: isFullWidth ? '600px' : '420px', overflowY: 'auto', paddingRight: '4px' }}>
                {activities.length === 0 ? (
                    <div style={{ textAlign: 'center', padding: '28px 16px', color: 'var(--text-muted)', fontSize: '12px', backgroundColor: '#f8fafc', borderRadius: '8px', border: '1px dashed var(--border-color)' }}>
                        Belum ada riwayat aktivitas untuk dokumen PICA ini.
                    </div>
                ) : (
                    [...activities].reverse().map(act => {
                        const isAuto = isSystemActivity(act.description);
                        const descLower = (act.description || '').toLowerCase();
                        const isRejected = descLower.includes('rejected by');
                        const isApproved = descLower.includes('approved by');

                        let borderLeft = '3px solid #cbd5e1';
                        let cardBg = '#ffffff';
                        if (isRejected) {
                            borderLeft = '3px solid #ef4444';
                            cardBg = '#fffbfb';
                        } else if (isApproved) {
                            borderLeft = '3px solid #22c55e';
                            cardBg = '#fbfdfb';
                        } else if (isAuto) {
                            borderLeft = '3px solid #3b82f6';
                            cardBg = '#fafcff';
                        }

                        return (
                            <div
                                key={act.id}
                                style={{
                                    border: '1px solid #e2e8f0',
                                    borderLeft,
                                    borderRadius: '8px',
                                    padding: '12px 14px',
                                    backgroundColor: cardBg,
                                    boxShadow: '0 1px 2px rgba(0,0,0,0.02)',
                                }}
                            >
                                {/* Header item: User, Type badge, Timestamp, Action */}
                                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px', marginBottom: '6px' }}>
                                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
                                        <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text-primary)' }}>
                                            {act.user?.name ?? 'Sistem'}
                                        </span>
                                        {isRejected ? (
                                            <span style={{ fontSize: '9px', fontWeight: 800, padding: '2px 6px', borderRadius: '4px', backgroundColor: '#fee2e2', color: '#b91c1c', letterSpacing: '0.04em' }}>
                                                DITOLAK
                                            </span>
                                        ) : isApproved ? (
                                            <span style={{ fontSize: '9px', fontWeight: 800, padding: '2px 6px', borderRadius: '4px', backgroundColor: '#dcfce7', color: '#15803d', letterSpacing: '0.04em' }}>
                                                DISETUJUI
                                            </span>
                                        ) : isAuto ? (
                                            <span style={{ fontSize: '9px', fontWeight: 800, padding: '2px 6px', borderRadius: '4px', backgroundColor: '#e0f2fe', color: '#0369a1', letterSpacing: '0.04em' }}>
                                                SISTEM
                                            </span>
                                        ) : (
                                            <span style={{ fontSize: '9px', fontWeight: 800, padding: '2px 6px', borderRadius: '4px', backgroundColor: '#f1f5f9', color: '#475569', letterSpacing: '0.04em' }}>
                                                CATATAN
                                            </span>
                                        )}
                                    </div>

                                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                        <div style={{ fontSize: '10px', color: 'var(--text-muted)', display: 'flex', alignItems: 'center', gap: '4px' }}>
                                            <Clock size={11} />
                                            {act.created_at ? new Date(act.created_at).toLocaleString('id-ID', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: 'short', year: 'numeric' }) : '-'}
                                        </div>

                                        {!isAuto && !isClosed && (
                                            <button
                                                type="button"
                                                onClick={() => handleDeleteActivity(act.id)}
                                                disabled={deletingId === act.id}
                                                style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#94a3b8', padding: '2px', display: 'flex', alignItems: 'center' }}
                                                title="Hapus aktivitas"
                                            >
                                                <Trash2 size={12} style={{ color: '#ef4444' }} />
                                            </button>
                                        )}
                                    </div>
                                </div>

                                {/* Deskripsi aktivitas */}
                                <p style={{ fontSize: '12px', color: 'var(--text-primary)', margin: '4px 0 8px 0', lineHeight: '1.5', whiteSpace: 'pre-wrap' }}>
                                    {act.description}
                                </p>

                                {/* Lampiran berkas aktivitas */}
                                {act.files && act.files.length > 0 && (
                                    <div style={{ marginTop: '8px', display: 'flex', flexDirection: 'column', gap: '6px', borderTop: '1px dashed #e2e8f0', paddingTop: '8px' }}>
                                        <span style={{ fontSize: '10px', fontWeight: 700, color: 'var(--text-secondary)', textTransform: 'uppercase' }}>Lampiran Berkas:</span>
                                        <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
                                            {act.files.map(f => {
                                                const fileName = f.file ? f.file.split('/').pop() : 'Berkas Lampiran';
                                                return (
                                                    <div
                                                        key={f.id}
                                                        style={{
                                                            display: 'inline-flex',
                                                            alignItems: 'center',
                                                            gap: '6px',
                                                            padding: '5px 8px',
                                                            borderRadius: '6px',
                                                            backgroundColor: '#f8fafc',
                                                            border: '1px solid #cbd5e1',
                                                            fontSize: '11px',
                                                        }}
                                                    >
                                                        <Paperclip size={12} style={{ color: 'var(--primary)', flexShrink: 0 }} />
                                                        <span style={{ maxWidth: '180px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', color: 'var(--text-primary)', fontWeight: 600 }} title={fileName}>
                                                            {fileName}
                                                        </span>
                                                        {f.size && (
                                                            <span style={{ fontSize: '10px', color: 'var(--text-muted)' }}>({formatFileSize(f.size)})</span>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() => onPreviewFile && onPreviewFile(f, 'activity')}
                                                            style={{
                                                                display: 'inline-flex',
                                                                alignItems: 'center',
                                                                gap: '3px',
                                                                padding: '2px 6px',
                                                                borderRadius: '4px',
                                                                border: '1px solid #cbd5e1',
                                                                backgroundColor: '#fff',
                                                                color: 'var(--primary)',
                                                                fontSize: '10px',
                                                                fontWeight: 600,
                                                                cursor: 'pointer',
                                                            }}
                                                            title="Pratinjau Berkas"
                                                        >
                                                            <Eye size={10} /> Preview
                                                        </button>
                                                        <a
                                                            href={`/api/pica/activity-files/${f.id}/download`}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            style={{
                                                                display: 'inline-flex',
                                                                alignItems: 'center',
                                                                gap: '3px',
                                                                padding: '2px 6px',
                                                                borderRadius: '4px',
                                                                border: 'none',
                                                                backgroundColor: 'var(--primary)',
                                                                color: '#fff',
                                                                fontSize: '10px',
                                                                fontWeight: 600,
                                                                textDecoration: 'none',
                                                            }}
                                                            title="Unduh Berkas"
                                                        >
                                                            <Download size={10} /> Unduh
                                                        </a>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    </div>
                                )}
                            </div>
                        );
                    })
                )}
            </div>
        </div>
    );
}

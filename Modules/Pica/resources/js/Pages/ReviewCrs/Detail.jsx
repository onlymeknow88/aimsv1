import React, { useCallback, useEffect, useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import { AlertTriangle, ArrowLeft, CheckCircle2, FileText, MessageSquare, SearchCheck } from 'lucide-react';
import axios from 'axios';
import BlobPreviewModal from '@/Components/BlobPreviewModal';
import ConfirmationModal from '@/Components/ConfirmationModal';
import StatusBadge from '../ActiveDocument/Partials/StatusBadge';
import DetailSidebar from '../ActiveDocument/Partials/Detail/DetailSidebar';
import DetailInfo from '../ActiveDocument/Partials/Detail/DetailInfo';
import DetailActivity from '../ActiveDocument/Partials/Detail/DetailActivity';
import ApprovalTimeline from '../ActiveDocument/Partials/Detail/ApprovalTimeline';

export default function ReviewCrsDetail() {
    const { id, isDirectReview = false, hideHeader = false } = usePage().props;
    const [doc, setDoc]                     = useState(null);
    const [loading, setLoading]             = useState(true);
    const [actionLoading, setActionLoading] = useState(null);
    const [modalConfig, setModalConfig]     = useState(null);
    const [actionNote, setActionNote]       = useState('');
    const [modalError, setModalError]       = useState('');
    const [previewFile, setPreviewFile]     = useState(null);
    const [actionFiles, setActionFiles]     = useState([]);
    const [isMobile, setIsMobile]           = useState(false);
    const [activeTab, setActiveTab]         = useState(() => {
        if (typeof window !== 'undefined') {
            const urlParams = new URLSearchParams(window.location.search);
            const t = urlParams.get('tab');
            if (['info', 'activity', 'approval'].includes(t)) return t;
        }
        return 'info';
    });

    useEffect(() => {
        const check = () => setIsMobile(window.innerWidth <= 768);
        check();
        window.addEventListener('resize', check);
        return () => window.removeEventListener('resize', check);
    }, []);

    const fetchDoc = useCallback(() => {
        setLoading(true);
        axios.get(`/api/pica/documents/${id}`)
            .then(res => setDoc(res.data?.result ?? null))
            .catch(() => {})
            .finally(() => setLoading(false));
    }, [id]);

    useEffect(() => { fetchDoc(); }, [fetchDoc]);

    const handlePreviewFile = (file, type = 'pica') => {
        setPreviewFile({
            id: file.id,
            file_name: file.file ? file.file.split('/').pop() : 'Dokumen',
            type: type === 'activity' ? 'pica_activity' : 'pica_file',
            path: file.file,
            file_type: file.type_file || (file.file ? file.file.split('.').pop() : ''),
        });
    };

    const handleOpenModal = (action) => {
        if (action === 'approve_crs') {
            setModalConfig({
                action: 'approve_crs',
                title: 'Persetujuan Dokumen CRS',
                message: `Apakah Anda yakin ingin menyetujui dokumen ${doc?.identity_id ?? ''}? Status dokumen akan berubah menjadi Open (aktif).`,
                requireNote: false,
                notePlaceholder: 'Tuliskan catatan persetujuan CRS (opsional)...',
                confirmLabel: 'Ya, Setujui CRS',
                confirmBg: '#15803d',
            });
        } else if (action === 'reject_crs') {
            setModalConfig({
                action: 'reject_crs',
                title: 'Penolakan Dokumen CRS (Return Document)',
                message: `Dokumen ${doc?.identity_id ?? ''} akan dikembalikan ke Maker untuk diperbaiki. Alasan penolakan CRS wajib diisi.`,
                requireNote: true,
                allowFiles: true,
                notePlaceholder: 'Tuliskan alasan penolakan CRS dan rekomendasi perbaikan (wajib)...',
                confirmLabel: 'Tolak & Kembalikan',
                confirmBg: '#dc2626',
            });
        }
        setActionNote('');
        setActionFiles([]);
        setModalError('');
    };

    const closeModal = () => {
        setModalConfig(null);
        setActionNote('');
        setActionFiles([]);
        setModalError('');
    };

    const handleConfirmModal = async () => {
        if (!modalConfig) return;
        const trimmed = actionNote.trim();
        if (modalConfig.requireNote && !trimmed) {
            setModalError('Alasan penolakan (catatan) wajib diisi.');
            return;
        }
        setActionLoading(modalConfig.action);
        setModalError('');
        try {
            const formData = new FormData();
            formData.append('action', modalConfig.action);
            if (trimmed) formData.append('note', trimmed);
            actionFiles.forEach(file => formData.append('files[]', file));

            await axios.post(`/api/pica/documents/${id}/approval`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            setModalConfig(null);
            setActionNote('');
            setActionFiles([]);
            fetchDoc();
        } catch (err) {
            setModalError(err.response?.data?.meta?.message || err.response?.data?.message || 'Gagal memproses review CRS.');
        } finally {
            setActionLoading(null);
        }
    };

    if (loading) return (
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', minHeight: '100vh' }}>
            <span style={{ fontSize: '13px', color: 'var(--text-secondary)' }}>Memuat data...</span>
        </div>
    );

    if (!doc) return (
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', minHeight: '100vh' }}>
            <span style={{ fontSize: '13px', color: '#ef4444' }}>Dokumen tidak ditemukan.</span>
        </div>
    );

    return (
        <>
            <Head title={`Review CRS — ${doc.identity_id ?? 'Detail'}`} />

            {/* Top Bar */}
            <div style={{ backgroundColor: 'var(--card-bg)', borderBottom: '1px solid var(--border-color)', padding: '14px 24px', display: 'flex', alignItems: 'center', justifyContent: 'space-between', position: 'sticky', top: 0, zIndex: 90, flexWrap: 'wrap', gap: '10px' }}>
                {(!hideHeader && !isDirectReview) && (
                    <a href="/pica/review-crs" style={{ display: 'flex', alignItems: 'center', gap: '8px', color: 'var(--text-secondary)', fontSize: '13px', textDecoration: 'none', fontWeight: 600 }}>
                        <ArrowLeft size={14} /> Kembali ke Review CRS
                    </a>
                )}
                <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                    <SearchCheck size={15} style={{ color: 'var(--primary)' }} />
                    <span style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)' }}>{doc.identity_id}</span>
                    <StatusBadge status={doc.status} />
                </div>
                <div style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap' }}>
                    {Boolean(doc.can_edit) && (
                        <a
                            href={`/pica/edit/${id}`}
                            style={{ padding: '7px 14px', borderRadius: '6px', border: '1px solid var(--border-color)', fontSize: '12px', fontWeight: 700, textDecoration: 'none', color: 'var(--text-primary)', backgroundColor: '#fff' }}
                        >
                            Edit
                        </a>
                    )}
                    {doc.status === 'On Review CRS' && Boolean(doc.can_review_crs) && (
                        <>
                            <button
                                onClick={() => handleOpenModal('approve_crs')}
                                disabled={Boolean(actionLoading)}
                                style={{ padding: '7px 14px', borderRadius: '6px', border: 'none', backgroundColor: 'rgba(47,191,113,0.1)', color: '#2FBF71', fontSize: '12px', fontWeight: 700, cursor: 'pointer' }}
                            >
                                Approve CRS
                            </button>
                            <button
                                onClick={() => handleOpenModal('reject_crs')}
                                disabled={Boolean(actionLoading)}
                                style={{ padding: '7px 14px', borderRadius: '6px', border: 'none', backgroundColor: 'rgba(239,68,68,0.08)', color: '#ef4444', fontSize: '12px', fontWeight: 700, cursor: 'pointer' }}
                            >
                                Reject CRS
                            </button>
                        </>
                    )}
                </div>
            </div>

            <div style={{ padding: '24px' }}>
                {/* Banner Status Return Document */}
                {doc.requested === 'Return Document' && (
                    <div style={{
                        backgroundColor: '#fff1f2',
                        border: '1px solid #fecdd3',
                        borderRadius: '12px',
                        padding: '14px 18px',
                        marginBottom: '20px',
                        display: 'flex',
                        alignItems: 'flex-start',
                        gap: '12px',
                    }}>
                        <AlertTriangle size={20} style={{ color: '#e11d48', marginTop: '2px', flexShrink: 0 }} />
                        <div style={{ flex: 1 }}>
                            <h4 style={{ margin: '0 0 4px 0', fontSize: '13px', fontWeight: 800, color: '#9f1239' }}>
                                Dokumen Dikembalikan ({doc.rejected_by_stage === 'crs' ? 'Review CRS' : 'Review PJA'})
                            </h4>
                            <p style={{ margin: 0, fontSize: '12px', color: '#be123c', lineHeight: '1.5' }}>
                                Dokumen ini dikembalikan ke Maker untuk dilakukan revisi atau perbaikan.
                            </p>
                        </div>
                    </div>
                )}

                {/* Navigation Tabs */}
                <div style={{
                    display: 'flex',
                    gap: '8px',
                    borderBottom: '1px solid var(--border-color)',
                    marginBottom: '20px',
                    overflowX: 'auto',
                    paddingBottom: '8px',
                }}>
                    <button
                        type="button"
                        onClick={() => setActiveTab('info')}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            padding: '8px 14px',
                            borderRadius: '6px',
                            border: 'none',
                            fontSize: '12px',
                            fontWeight: 700,
                            cursor: 'pointer',
                            backgroundColor: activeTab === 'info' ? 'var(--primary)' : '#f1f5f9',
                            color: activeTab === 'info' ? '#fff' : 'var(--text-secondary)',
                            transition: 'all 0.15s ease',
                        }}
                    >
                        <FileText size={13} />
                        <span>Informasi Dokumen & Temuan</span>
                    </button>

                    <button
                        type="button"
                        onClick={() => setActiveTab('activity')}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            padding: '8px 14px',
                            borderRadius: '6px',
                            border: 'none',
                            fontSize: '12px',
                            fontWeight: 700,
                            cursor: 'pointer',
                            backgroundColor: activeTab === 'activity' ? 'var(--primary)' : '#f1f5f9',
                            color: activeTab === 'activity' ? '#fff' : 'var(--text-secondary)',
                            transition: 'all 0.15s ease',
                        }}
                    >
                        <MessageSquare size={13} />
                        <span>Timeline Aktivitas & Catatan</span>
                        <span style={{
                            fontSize: '10px',
                            padding: '1px 6px',
                            borderRadius: '10px',
                            backgroundColor: activeTab === 'activity' ? 'rgba(255,255,255,0.25)' : '#e2e8f0',
                            color: activeTab === 'activity' ? '#fff' : 'var(--text-primary)',
                            fontWeight: 800,
                        }}>
                            {doc.activities?.length ?? 0}
                        </span>
                    </button>

                    <button
                        type="button"
                        onClick={() => setActiveTab('approval')}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            padding: '8px 14px',
                            borderRadius: '6px',
                            border: 'none',
                            fontSize: '12px',
                            fontWeight: 700,
                            cursor: 'pointer',
                            backgroundColor: activeTab === 'approval' ? 'var(--primary)' : '#f1f5f9',
                            color: activeTab === 'approval' ? '#fff' : 'var(--text-secondary)',
                            transition: 'all 0.15s ease',
                        }}
                    >
                        <CheckCircle2 size={13} />
                        <span>Riwayat Tahapan Approval</span>
                    </button>
                </div>

                {/* Tab Views */}
                {activeTab === 'info' && (
                    <div style={{
                        display: 'grid',
                        gridTemplateColumns: isMobile ? '1fr' : '280px 1fr',
                        gap: isMobile ? '16px' : '20px',
                        alignItems: 'start',
                    }}>
                        <aside>
                            <DetailSidebar doc={doc} />
                        </aside>
                        <main>
                            <DetailInfo doc={doc} onPreviewFile={handlePreviewFile} />
                        </main>
                    </div>
                )}

                {activeTab === 'activity' && (
                    <div style={{
                        display: 'grid',
                        gridTemplateColumns: isMobile ? '1fr' : '280px 1fr',
                        gap: isMobile ? '16px' : '20px',
                        alignItems: 'start',
                    }}>
                        <aside>
                            <DetailSidebar doc={doc} />
                        </aside>
                        <main>
                            <DetailActivity doc={doc} onRefresh={fetchDoc} onPreviewFile={handlePreviewFile} isFullWidth={true} />
                        </main>
                    </div>
                )}

                {activeTab === 'approval' && (
                    <div style={{
                        display: 'grid',
                        gridTemplateColumns: isMobile ? '1fr' : '280px 1fr',
                        gap: isMobile ? '16px' : '20px',
                        alignItems: 'start',
                    }}>
                        <aside>
                            <DetailSidebar doc={doc} />
                        </aside>
                        <main>
                            <ApprovalTimeline doc={doc} />
                        </main>
                    </div>
                )}
            </div>

            {/* File Preview Modal */}
            {previewFile && (
                <BlobPreviewModal
                    attachment={previewFile}
                    onClose={() => setPreviewFile(null)}
                />
            )}

            {/* Action Approval / Reject CRS Modal — komponen konfirmasi seragam dengan Field Leadership */}
            <ConfirmationModal
                isOpen={Boolean(modalConfig)}
                type={modalConfig?.requireNote ? 'error' : 'review'}
                title={modalConfig?.title}
                description={modalConfig?.message}
                confirmText={modalConfig?.confirmLabel}
                cancelText="Batal"
                onConfirm={handleConfirmModal}
                onCancel={closeModal}
                loading={Boolean(actionLoading)}
            >
                {modalConfig && (
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                        <div>
                            <label style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                {modalConfig.requireNote ? 'Alasan / Catatan Penolakan CRS ' : 'Catatan Tambahan '}
                                {modalConfig.requireNote && <span style={{ color: '#ef4444' }}>*</span>}
                            </label>
                            <textarea
                                value={actionNote}
                                onChange={e => { setActionNote(e.target.value); setModalError(''); }}
                                placeholder={modalConfig.notePlaceholder}
                                rows={4}
                                style={{
                                    width: '100%',
                                    padding: '10px 12px',
                                    border: `1px solid ${modalError ? '#ef4444' : 'var(--border-color)'}`,
                                    borderRadius: '8px',
                                    fontSize: '12px',
                                    outline: 'none',
                                    resize: 'vertical',
                                    boxSizing: 'border-box',
                                    backgroundColor: '#fff',
                                }}
                            />
                            {modalError && (
                                <p style={{ fontSize: '11px', color: '#ef4444', margin: '4px 0 0 0' }}>
                                    {modalError}
                                </p>
                            )}
                        </div>

                        {modalConfig.allowFiles && (
                            <div>
                                <label style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                    Lampiran Pengembalian (opsional)
                                </label>
                                <input
                                    type="file"
                                    multiple
                                    accept=".pdf,.png,.jpg,.jpeg,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                                    onChange={e => setActionFiles(Array.from(e.target.files || []))}
                                    style={{ fontSize: '11px', color: 'var(--text-secondary)', width: '100%' }}
                                />
                                {actionFiles.length > 0 && (
                                    <p style={{ fontSize: '11px', color: 'var(--text-muted)', margin: '6px 0 0 0' }}>
                                        {actionFiles.length} file dipilih: {actionFiles.map(f => f.name).join(', ')}
                                    </p>
                                )}
                            </div>
                        )}
                    </div>
                )}
            </ConfirmationModal>
        </>
    );
}
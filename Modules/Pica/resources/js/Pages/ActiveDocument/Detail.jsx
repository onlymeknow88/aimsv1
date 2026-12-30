import React, { useCallback, useEffect, useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import { AlertCircle, AlertTriangle, ArrowLeft, Edit, X } from 'lucide-react';
import axios from 'axios';
import BlobPreviewModal from '@/Components/BlobPreviewModal';
import ConfirmationModal from '@/Components/ConfirmationModal';
import FileDropzone from '@/Components/FileDropzone';
import StatusBadge from './Partials/StatusBadge';
import DetailSidebar from './Partials/Detail/DetailSidebar';
import DetailInfo from './Partials/Detail/DetailInfo';
import DetailRightSidebar from './Partials/Detail/DetailRightSidebar';

export default function DetailPica() {
    const { id, isDirectReview = false, hideHeader = false } = usePage().props;
    const [doc, setDoc]                     = useState(null);
    const [loading, setLoading]             = useState(true);
    const [actionLoading, setActionLoading] = useState(null);
    const [previewFile, setPreviewFile]     = useState(null);
    const [isMobile, setIsMobile]           = useState(false);
    const [modalConfig, setModalConfig]     = useState(null);
    const [actionNote, setActionNote]       = useState('');
    const [rootCause, setRootCause]         = useState('');
    const [correctiveAction, setCorrectiveAction] = useState('');
    const [actionFiles, setActionFiles]     = useState([]);
    const [modalError, setModalError]       = useState('');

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

    const handleConfirmModal = async () => {
        if (!modalConfig) return;
        const trimmed = actionNote.trim();
        if (modalConfig.requireNote && !trimmed) {
            setModalError('Alasan penolakan (catatan) wajib diisi.');
            return;
        }
        if (modalConfig.requireFiles && actionFiles.length === 0) {
            setModalError('Wajib mengunggah minimal 1 lampiran bukti tindakan perbaikan.');
            return;
        }
        setActionLoading(modalConfig.action);
        setModalError('');
        try {
            const formData = new FormData();
            formData.append('action', modalConfig.action);
            if (trimmed) formData.append('note', trimmed);
            if (modalConfig.showRootCauseAndAction) {
                if (rootCause.trim()) formData.append('non_compliance_root_cause', rootCause.trim());
                if (correctiveAction.trim()) formData.append('corrective_action', correctiveAction.trim());
            }
            actionFiles.forEach(file => formData.append('files[]', file));

            await axios.post(`/api/pica/documents/${id}/approval`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            setModalConfig(null);
            setActionNote('');
            setActionFiles([]);
            fetchDoc();
        } catch (err) {
            setModalError(err.response?.data?.meta?.message || err.response?.data?.message || 'Gagal memproses aksi.');
        } finally {
            setActionLoading(null);
        }
    };

    const closeModal = () => {
        setModalConfig(null);
        setActionNote('');
        setRootCause('');
        setCorrectiveAction('');
        setActionFiles([]);
        setModalError('');
    };

    const handlePreviewFile = (file, type = 'pica') => {
        setPreviewFile({
            id: file.id,
            file_name: file.file ? file.file.split('/').pop() : 'Dokumen',
            type: type === 'activity' ? 'pica_activity' : 'pica_file',
            path: file.file,
            file_type: file.type_file || (file.file ? file.file.split('.').pop() : ''),
        });
    };

    if (loading) return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
            <Head title="Detail PICA" />
            <span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>Memuat detail PICA...</span>
        </div>
    );

    if (!doc) return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', gap: '12px' }}>
            <Head title="Detail PICA" />
            <AlertCircle size={32} style={{ color: 'var(--danger)' }} />
            <p style={{ fontSize: '14px', color: 'var(--text-secondary)' }}>Dokumen PICA tidak ditemukan.</p>
            <a href="/pica/active-document" style={{ color: 'var(--primary)', fontSize: '13px' }}>← Kembali ke daftar</a>
        </div>
    );

    const lastRejection = (doc?.activities ?? [])
        .slice()
        .reverse()
        .find(a => (a.description || '').toLowerCase().includes('rejected by'));

    const canEdit = Boolean(doc.can_edit);

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px' }}>
            <Head title={`Detail PICA: ${doc.identity_id ?? ''}`} />

            {/* Top Bar Header — gaya FieldLeadership Detail (tetap ada untuk akses normal di AIMS) */}
            {(!hideHeader && !isDirectReview) && (
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    marginBottom: '24px',
                    borderBottom: '1px solid var(--border-color)',
                    paddingBottom: '12px',
                    flexWrap: 'wrap',
                    gap: '10px',
                }}>
                    <a href="/pica/active-document" style={{
                        display: 'inline-flex', alignItems: 'center', gap: '8px',
                        color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px',
                    }}>
                        <ArrowLeft size={16} /> Kembali ke PICA
                    </a>

                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px', flexWrap: 'wrap' }}>
                        <span style={{ fontSize: '13px', fontWeight: 800, color: 'var(--text-primary)' }}>
                            {doc.identity_id}
                        </span>
                        <StatusBadge status={doc.status} requested={doc.requested} />

                        {canEdit && (
                            <a
                                href={`/pica/edit/${id}`}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    backgroundColor: 'var(--primary)',
                                    color: '#fff',
                                    borderRadius: '6px',
                                    padding: '6px 14px',
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    textDecoration: 'none',
                                }}
                            >
                                <Edit size={12} /> Edit
                            </a>
                        )}
                    </div>
                </div>
            )}

            {/* Return Document Alert Banner */}
            {doc.requested === 'Return Document' && (
                <div style={{
                    display: 'flex',
                    alignItems: 'flex-start',
                    gap: '12px',
                    padding: '14px 18px',
                    backgroundColor: '#fef2f2',
                    border: '1px solid #fecaca',
                    borderRadius: '10px',
                    marginBottom: '20px',
                }}>
                    <AlertTriangle size={18} style={{ color: '#dc2626', flexShrink: 0, marginTop: '2px' }} />
                    <div style={{ flex: 1 }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px', flexWrap: 'wrap', marginBottom: '2px' }}>
                            <h4 style={{ margin: 0, fontSize: '12.5px', fontWeight: 800, color: '#991b1b' }}>
                                Dokumen Dikembalikan ({doc.rejected_by_stage === 'crs' ? 'Review CRS' : 'Review PJA'})
                            </h4>
                        </div>
                        <p style={{ margin: '0 0 8px 0', fontSize: '11.5px', color: '#7f1d1d', lineHeight: '1.45' }}>
                            {lastRejection ? lastRejection.description : 'Dokumen dikembalikan untuk diperbaiki oleh pembuat. Silakan periksa catatan dan perbarui dokumen.'}
                        </p>
                        {canEdit && (
                            <a
                                href={`/pica/edit/${id}`}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    padding: '5px 12px',
                                    backgroundColor: '#dc2626',
                                    color: '#fff',
                                    borderRadius: '6px',
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    textDecoration: 'none',
                                }}
                            >
                                Perbaiki Dokumen Sekarang
                            </a>
                        )}
                    </div>
                </div>
            )}

            {/* 3-Column Grid Layout — Mirip Field Leadership */}
            <div style={{
                display: 'grid',
                gridTemplateColumns: isMobile ? '1fr' : '260px 1fr 300px',
                gap: isMobile ? '16px' : '24px',
                alignItems: 'start',
            }}>
                {/* LEFT SIDEBAR: Informasi Pembuat, Perusahaan, Lokasi, PJA */}
                <aside style={{ order: isMobile ? 2 : 1 }}>
                    <DetailSidebar doc={doc} />
                </aside>

                {/* CENTER: Informasi Temuan, Root Cause, Tindakan Perbaikan, Lampiran */}
                <main style={{ order: isMobile ? 1 : 2 }}>
                    <DetailInfo doc={doc} onPreviewFile={handlePreviewFile} />
                </main>

                {/* RIGHT SIDEBAR: Alur Persetujuan & Riwayat Aktivitas */}
                <aside style={{ order: isMobile ? 3 : 3 }}>
                    <DetailRightSidebar
                        doc={doc}
                        onOpenModal={(cfg) => {
                            setModalConfig(cfg);
                            setActionNote('');
                            setRootCause(doc?.non_compliance_root_cause || '');
                            setCorrectiveAction(doc?.corrective_action || '');
                            setActionFiles([]);
                            setModalError('');
                        }}
                        actionLoading={actionLoading}
                        onPreviewFile={handlePreviewFile}
                    />
                </aside>
            </div>

            {/* File Preview Modal */}
            {previewFile && (
                <BlobPreviewModal
                    attachment={previewFile}
                    onClose={() => setPreviewFile(null)}
                />
            )}

            {/* Action Approval / Reject / Close Modal — komponen konfirmasi seragam dengan Field Leadership */}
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
                maxWidth={modalConfig?.showRootCauseAndAction || modalConfig?.allowFiles ? '640px' : '480px'}
            >
                {modalConfig && (
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                        {modalConfig.showRootCauseAndAction && (
                            <>
                                <div>
                                    <label style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                        Akar Masalah (Root Cause)
                                    </label>
                                    <textarea
                                        value={rootCause}
                                        onChange={e => setRootCause(e.target.value)}
                                        placeholder="Tuliskan analisis akar masalah terjadinya ketidaksesuaian/bahaya..."
                                        rows={3}
                                        style={{
                                            width: '100%',
                                            padding: '10px 12px',
                                            border: '1px solid var(--border-color)',
                                            borderRadius: '8px',
                                            fontSize: '12px',
                                            outline: 'none',
                                            resize: 'vertical',
                                            boxSizing: 'border-box',
                                            backgroundColor: '#fff',
                                        }}
                                    />
                                </div>
                                <div>
                                    <label style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                        Rencana Tindakan Perbaikan (Corrective Action)
                                    </label>
                                    <textarea
                                        value={correctiveAction}
                                        onChange={e => setCorrectiveAction(e.target.value)}
                                        placeholder="Tuliskan rencana tindakan korektif/perbaikan yang akan dilakukan..."
                                        rows={3}
                                        style={{
                                            width: '100%',
                                            padding: '10px 12px',
                                            border: '1px solid var(--border-color)',
                                            borderRadius: '8px',
                                            fontSize: '12px',
                                            outline: 'none',
                                            resize: 'vertical',
                                            boxSizing: 'border-box',
                                            backgroundColor: '#fff',
                                        }}
                                    />
                                </div>
                            </>
                        )}
                        <div>
                            <label style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                {modalConfig.requireNote ? 'Alasan / Catatan Penolakan ' : 'Catatan Tambahan '}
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
                                <label style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '8px' }}>
                                    {modalConfig.fileLabel || 'Lampiran Pengembalian (opsional)'}
                                    {modalConfig.requireFiles && <span style={{ color: '#ef4444' }}> *</span>}
                                </label>
                                <FileDropzone
                                    onFileDrop={(droppedFiles) => {
                                        setActionFiles(prev => [...prev, ...droppedFiles]);
                                        setModalError('');
                                    }}
                                    accept=".pdf,.png,.jpg,.jpeg,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                                    hasError={Boolean(modalError && modalConfig.requireFiles && actionFiles.length === 0)}
                                />
                                {actionFiles.length > 0 && (
                                    <div style={{ marginTop: '10px', display: 'flex', flexDirection: 'column', gap: '6px' }}>
                                        <span style={{ fontSize: '11px', fontWeight: 600, color: 'var(--text-secondary)' }}>
                                            {actionFiles.length} berkas dipilih:
                                        </span>
                                        <div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px' }}>
                                            {actionFiles.map((file, idx) => (
                                                <div
                                                    key={idx}
                                                    style={{
                                                        display: 'inline-flex',
                                                        alignItems: 'center',
                                                        gap: '6px',
                                                        padding: '4px 8px',
                                                        backgroundColor: '#f1f5f9',
                                                        border: '1px solid #cbd5e1',
                                                        borderRadius: '6px',
                                                        fontSize: '11px',
                                                        color: 'var(--text-primary)',
                                                    }}
                                                >
                                                    <span style={{ maxWidth: '200px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                                                        {file.name}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        onClick={() => setActionFiles(prev => prev.filter((_, i) => i !== idx))}
                                                        style={{
                                                            border: 'none',
                                                            background: 'transparent',
                                                            cursor: 'pointer',
                                                            color: '#ef4444',
                                                            padding: '0 2px',
                                                            display: 'inline-flex',
                                                            alignItems: 'center',
                                                        }}
                                                    >
                                                        <X size={12} />
                                                    </button>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                )}
            </ConfirmationModal>
        </div>
    );
}

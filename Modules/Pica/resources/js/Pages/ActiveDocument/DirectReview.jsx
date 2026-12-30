import React, { useEffect, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { AlertCircle, AlertTriangle } from 'lucide-react';
import axios from 'axios';
import BlobPreviewModal from '@/Components/BlobPreviewModal';
import ConfirmationModal from '@/Components/ConfirmationModal';
import FileDropzone from '@/Components/FileDropzone';
import DetailSidebar from './Partials/Detail/DetailSidebar';
import DetailInfo from './Partials/Detail/DetailInfo';
import DetailRightSidebar from './Partials/Detail/DetailRightSidebar';

export default function DirectReviewPica() {
    const { id, initialDoc = null, approvalActionUrl = '' } = usePage().props;
    const [doc, setDoc]                           = useState(initialDoc);
    const [actionLoading, setActionLoading]       = useState(null);
    const [previewFile, setPreviewFile]           = useState(null);
    const [isMobile, setIsMobile]                 = useState(false);
    const [modalConfig, setModalConfig]           = useState(null);
    const [actionNote, setActionNote]             = useState('');
    const [rootCause, setRootCause]               = useState('');
    const [correctiveAction, setCorrectiveAction] = useState('');
    const [actionFiles, setActionFiles]           = useState([]);
    const [modalError, setModalError]             = useState('');

    useEffect(() => {
        setDoc(initialDoc);
    }, [initialDoc]);

    useEffect(() => {
        const check = () => setIsMobile(window.innerWidth <= 768);
        check();
        window.addEventListener('resize', check);
        return () => window.removeEventListener('resize', check);
    }, []);

    const reloadDirect = () => router.reload({ only: ['initialDoc'] });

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

            await axios.post(approvalActionUrl || `/pica/review-direct/${id}/approval`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            setModalConfig(null);
            setActionNote('');
            setActionFiles([]);
            reloadDirect();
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

    if (!doc) {
        return (
            <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', gap: '12px' }}>
                <Head title="Direct Review PICA" />
                <AlertCircle size={32} style={{ color: 'var(--danger)' }} />
                <p style={{ fontSize: '14px', color: 'var(--text-secondary)' }}>Dokumen PICA tidak ditemukan.</p>
            </div>
        );
    }

    const lastRejection = (doc?.activities ?? [])
        .slice()
        .reverse()
        .find(a => (a.description || '').toLowerCase().includes('rejected by'));

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px' }}>
            <Head title={`Direct Review PICA: ${doc.identity_id ?? ''}`} />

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
                        <h4 style={{ margin: '0 0 2px 0', fontSize: '12.5px', fontWeight: 800, color: '#991b1b' }}>
                            Dokumen Dikembalikan ({doc.rejected_by_stage === 'crs' ? 'Review CRS' : 'Review PJA'})
                        </h4>
                        <p style={{ margin: 0, fontSize: '11.5px', color: '#7f1d1d', lineHeight: '1.45' }}>
                            {lastRejection ? lastRejection.description : 'Dokumen dikembalikan untuk diperbaiki oleh pembuat.'}
                        </p>
                    </div>
                </div>
            )}

            <div style={{
                display: 'grid',
                gridTemplateColumns: isMobile ? '1fr' : '260px 1fr 300px',
                gap: isMobile ? '16px' : '24px',
                alignItems: 'start',
            }}>
                <aside style={{ order: isMobile ? 2 : 1 }}>
                    <DetailSidebar doc={doc} />
                </aside>

                <main style={{ order: isMobile ? 1 : 2 }}>
                    <DetailInfo doc={doc} onPreviewFile={handlePreviewFile} />
                </main>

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

            {previewFile && (
                <BlobPreviewModal
                    attachment={previewFile}
                    onClose={() => setPreviewFile(null)}
                />
            )}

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
                                        style={{ width: '100%', padding: '10px 12px', border: '1px solid var(--border-color)', borderRadius: '8px', fontSize: '12px', outline: 'none', resize: 'vertical', boxSizing: 'border-box', backgroundColor: '#fff' }}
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
                                        style={{ width: '100%', padding: '10px 12px', border: '1px solid var(--border-color)', borderRadius: '8px', fontSize: '12px', outline: 'none', resize: 'vertical', boxSizing: 'border-box', backgroundColor: '#fff' }}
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
                                style={{ width: '100%', padding: '10px 12px', border: `1px solid ${modalError ? '#ef4444' : 'var(--border-color)'}`, borderRadius: '8px', fontSize: '12px', outline: 'none', resize: 'vertical', boxSizing: 'border-box', backgroundColor: '#fff' }}
                            />
                            {modalError && (
                                <p style={{ fontSize: '11px', color: '#ef4444', margin: '4px 0 0 0' }}>{modalError}</p>
                            )}
                        </div>
                        {modalConfig.allowFiles && (
                            <div>
                                <label style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                    Lampiran Bukti Tindakan Perbaikan {modalConfig.requireFiles && <span style={{ color: '#ef4444' }}>*</span>}
                                </label>
                                <FileDropzone files={actionFiles} onChange={setActionFiles} maxFiles={5} />
                            </div>
                        )}
                    </div>
                )}
            </ConfirmationModal>
        </div>
    );
}

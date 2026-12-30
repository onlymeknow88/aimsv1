import React, { useState } from 'react';
import { Head } from '@inertiajs/react';
import { CheckCircle2, Eye, Edit2, MessageSquare, RefreshCw, Search, SearchCheck, SlidersHorizontal, X } from 'lucide-react';
import PicaLayout from '../../Layouts/PicaLayout';
import TablePagination from '@/Components/TablePagination';
import ConfirmationModal from '@/Components/ConfirmationModal';
import ActiveDocumentTable, { PICA_COLUMNS, DEFAULT_VISIBLE_COLUMNS } from '../ActiveDocument/Partials/ActiveDocumentTable';
import useReviewCrs from './Hooks/useReviewCrs';
import {
    DropdownMenu,
    DropdownMenuTrigger,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuCheckboxItem,
} from '@/Components/ui/dropdown-menu';

const SOURCES = [
    'Audit',
    'Field Leadership',
    'Inspeksi',
    'Meeting',
    'Monitoring',
    'NCR Report',
    'OSPEK',
    'Investigasi Kecelakaan',
    'Tujuan, Sasaran & Program',
];

export default function ReviewCrsIndex() {
    const {
        documents, pagination, loading,
        search, setSearch,
        source, setSource,
        limit, setLimit,
        page, setPage,
        refresh, submitApproval, batchApproval,
    } = useReviewCrs();

    const [selectedIds, setSelectedIds] = useState([]);
    const [visibleColumns, setVisibleColumns] = useState(DEFAULT_VISIBLE_COLUMNS);
    const [actionLoading, setActionLoading] = useState(null);
    const [modalConfig, setModalConfig]     = useState(null);
    const [actionNote, setActionNote]       = useState('');
    const [actionFiles, setActionFiles]     = useState([]);
    const [modalError, setModalError]       = useState('');
    const [batchLoading, setBatchLoading]   = useState(false);

    const toggleColumn = (col) => {
        setVisibleColumns(prev => ({
            ...prev,
            [col]: !prev[col]
        }));
    };

    const handleOpenModal = (doc, action) => {
        if (action === 'approve_crs') {
            setModalConfig({
                id: doc.id,
                action: 'approve_crs',
                title: 'Persetujuan Dokumen CRS',
                message: `Apakah Anda yakin ingin menyetujui dokumen ${doc.identity_id ?? ''}? Status dokumen akan berubah menjadi Open (aktif).`,
                requireNote: false,
                notePlaceholder: 'Tuliskan catatan persetujuan CRS (opsional)...',
                confirmLabel: 'Ya, Setujui CRS',
                confirmBg: '#15803d',
            });
        } else if (action === 'reject_crs') {
            setModalConfig({
                id: doc.id,
                action: 'reject_crs',
                title: 'Penolakan Dokumen CRS (Return Document)',
                message: `Dokumen ${doc.identity_id ?? ''} akan dikembalikan ke Maker untuk diperbaiki. Alasan penolakan CRS wajib diisi.`,
                requireNote: true,
                allowFiles: true,
                notePlaceholder: 'Tuliskan alasan penolakan CRS dan perbaikan yang diperlukan (wajib)...',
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

    const handleBatchApprove = async () => {
        if (!selectedIds.length) return;
        if (!confirm(`Setujui ${selectedIds.length} dokumen PICA terpilih secara serentak?`)) return;
        setBatchLoading(true);
        try {
            const res = await batchApproval(selectedIds, 'approve_crs');
            const result = res?.result ?? {};
            const approved = result.approved_count ?? 0;
            const errors = result.errors ?? [];
            alert(
                errors.length
                    ? `Berhasil menyetujui ${approved} dari ${selectedIds.length} dokumen.\n\nGagal:\n${errors.join('\n')}`
                    : `Berhasil menyetujui ${approved} dari ${selectedIds.length} dokumen.`
            );
            setSelectedIds([]);
        } catch (err) {
            alert(err.response?.data?.meta?.message || 'Gagal menyetujui dokumen terpilih.');
        } finally {
            setBatchLoading(false);
        }
    };

    const handleConfirmModal = async () => {
        if (!modalConfig) return;
        const trimmed = actionNote.trim();
        if (modalConfig.requireNote && !trimmed) {
            setModalError('Alasan penolakan (catatan) wajib diisi.');
            return;
        }
        setActionLoading(modalConfig.id + modalConfig.action);
        setModalError('');
        try {
            await submitApproval(modalConfig.id, modalConfig.action, trimmed, actionFiles);
            setModalConfig(null);
            setActionNote('');
            setActionFiles([]);
        } catch (err) {
            setModalError(err.response?.data?.meta?.message || err.response?.data?.message || 'Gagal memproses aksi review CRS.');
        } finally {
            setActionLoading(null);
        }
    };

    const btnStyle = {
        display: 'inline-flex',
        alignItems: 'center',
        gap: '6px',
        backgroundColor: 'var(--card-bg, #fff)',
        border: '1px solid var(--border-color)',
        borderRadius: '6px',
        padding: '8px 12px',
        minHeight: '44px',
        fontSize: '11px',
        fontWeight: 600,
        color: 'var(--text-primary)',
        cursor: 'pointer',
    };

    return (
        <PicaLayout>
            <Head title="Review CRS PICA" />

            <div style={{ marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                    <SearchCheck size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>Review CRS</h1>
                </div>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', margin: 0 }}>Dokumen PICA yang memerlukan review dari CRS</p>
            </div>

            {/* Row Selection Toolbar */}
            {selectedIds.length > 0 ? (
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    backgroundColor: 'rgba(21, 59, 115, 0.05)',
                    border: '1px solid rgba(21, 59, 115, 0.15)',
                    borderRadius: '8px',
                    padding: '10px 16px',
                    marginBottom: '20px',
                    gap: '16px',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--primary)' }}>
                            {selectedIds.length} Row Selected
                        </span>
                        <button
                            type="button"
                            onClick={() => setSelectedIds([])}
                            style={{
                                background: 'none',
                                border: '1.5px solid var(--border-color)',
                                cursor: 'pointer',
                                display: 'inline-flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: 'var(--text-secondary)',
                                minWidth: '36px',
                                minHeight: '36px',
                                borderRadius: '6px',
                                padding: '6px',
                            }}
                            title="Clear Selection"
                        >
                            <X size={14} />
                        </button>
                    </div>
                    <button
                        type="button"
                        onClick={handleBatchApprove}
                        disabled={batchLoading}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            padding: '8px 14px',
                            border: 'none',
                            borderRadius: '6px',
                            backgroundColor: '#15803d',
                            color: '#fff',
                            fontSize: '11px',
                            fontWeight: 700,
                            cursor: batchLoading ? 'not-allowed' : 'pointer',
                            opacity: batchLoading ? 0.7 : 1,
                        }}
                    >
                        <CheckCircle2 size={13} />
                        {batchLoading ? 'Memproses...' : `Setujui ${selectedIds.length} Dokumen`}
                    </button>
                </div>
            ) : (
                /* Standard Toolbar */
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px', gap: '12px', flexWrap: 'wrap' }}>
                    <div style={{ position: 'relative', flex: 1, maxWidth: '420px' }}>
                        <Search size={14} style={{ position: 'absolute', left: '12px', top: '50%', transform: 'translateY(-50%)', color: '#94a3b8' }} />
                        <input
                            value={search}
                            onChange={e => { setSearch(e.target.value); setPage(1); }}
                            placeholder="Cari seluruh isian tabel (ID, temuan, perusahaan, auditor)..."
                            style={{ width: '100%', padding: '8px 12px 8px 34px', minHeight: '44px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', boxSizing: 'border-box' }}
                        />
                    </div>
                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap' }}>
                        <select
                            value={source}
                            onChange={e => { setSource(e.target.value); setPage(1); }}
                            style={{ padding: '8px 12px', minHeight: '44px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer', backgroundColor: '#fff' }}
                        >
                            <option value="">Semua Source</option>
                            {SOURCES.map(s => <option key={s} value={s}>{s}</option>)}
                        </select>
                        {(search || source) && (
                            <button
                                type="button"
                                onClick={() => { setSearch(''); setSource(''); setPage(1); }}
                                style={{ padding: '8px 12px', minHeight: '44px', borderRadius: '6px', border: '1px solid #fecaca', backgroundColor: '#fee2e2', color: '#991b1b', fontSize: '11px', fontWeight: 600, cursor: 'pointer' }}
                            >
                                Reset
                            </button>
                        )}

                        <DropdownMenu>
                            <DropdownMenuTrigger style={btnStyle}>
                                <SlidersHorizontal size={14} /> Columns
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-56 bg-white border border-gray-200 shadow-lg rounded-md p-1 max-h-96 overflow-y-auto">
                                <DropdownMenuGroup>
                                    <DropdownMenuLabel style={{ padding: '8px 12px' }}>Toggle Columns</DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                    {PICA_COLUMNS.map(col => (
                                        <DropdownMenuCheckboxItem
                                            key={col}
                                            checked={visibleColumns[col] !== false}
                                            onCheckedChange={() => toggleColumn(col)}
                                            style={{ padding: '6px 12px', cursor: 'pointer', fontSize: '12px' }}
                                        >
                                            {col}
                                        </DropdownMenuCheckboxItem>
                                    ))}
                                </DropdownMenuGroup>
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <button
                            type="button"
                            onClick={refresh}
                            disabled={loading}
                            style={btnStyle}
                            title="Refresh Data"
                        >
                            <RefreshCw size={14} className={loading ? 'animate-spin' : ''} /> Refresh
                        </button>
                    </div>
                </div>
            )}

            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                <div role="region" aria-label="Daftar review CRS PICA" tabIndex={0} className="table-region" style={{ width: '100%', overflowX: 'auto', WebkitOverflowScrolling: 'touch' }}>
                    <ActiveDocumentTable
                        documents={documents}
                        loading={loading}
                        selectedIds={selectedIds}
                        onSelectionChange={setSelectedIds}
                        visibleColumns={visibleColumns}
                        pageType="crs"
                        renderActions={(doc) => (
                            <div style={{ display: 'flex', gap: '6px', justifyContent: 'center', alignItems: 'center' }}>
                                <a
                                    href={`/pica/review-crs/${doc.id}`}
                                    style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: '28px', height: '28px', borderRadius: '6px', backgroundColor: 'rgba(59,130,246,0.08)', color: '#3b82f6', textDecoration: 'none' }}
                                    title="Detail"
                                >
                                    <Eye size={13} />
                                </a>
                                <a
                                    href={`/pica/review-crs/${doc.id}?tab=activity`}
                                    style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: '28px', height: '28px', borderRadius: '6px', backgroundColor: 'rgba(139,92,246,0.08)', color: '#8b5cf6', textDecoration: 'none' }}
                                    title="Timeline Aktivitas & Catatan"
                                >
                                    <MessageSquare size={13} />
                                </a>
                                {Boolean(doc.can_edit) && (
                                    <a
                                        href={`/pica/edit/${doc.id}`}
                                        style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: '28px', height: '28px', borderRadius: '6px', backgroundColor: 'rgba(16,185,129,0.08)', color: '#10b981', textDecoration: 'none' }}
                                        title="Edit Dokumen"
                                    >
                                        <Edit2 size={13} />
                                    </a>
                                )}
                                {Boolean(doc.can_review_crs) && (
                                    <>
                                        <button
                                            type="button"
                                            onClick={() => handleOpenModal(doc, 'approve_crs')}
                                            disabled={Boolean(actionLoading)}
                                            style={{ padding: '6px 12px', borderRadius: '6px', border: 'none', backgroundColor: 'rgba(47,191,113,0.1)', color: '#2FBF71', fontSize: '11px', fontWeight: 700, cursor: 'pointer' }}
                                        >
                                            Approve
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => handleOpenModal(doc, 'reject_crs')}
                                            disabled={Boolean(actionLoading)}
                                            style={{ padding: '6px 12px', borderRadius: '6px', border: 'none', backgroundColor: 'rgba(239,68,68,0.08)', color: '#ef4444', fontSize: '11px', fontWeight: 700, cursor: 'pointer' }}
                                        >
                                            Reject
                                        </button>
                                    </>
                                )}
                            </div>
                        )}
                    />
                </div>
                <TablePagination
                    pagination={pagination}
                    onPageChange={setPage}
                    limit={limit}
                    onLimitChange={v => { setLimit(v); setPage(1); }}
                />
            </div>

            {/* Approval / Reject CRS Modal — komponen konfirmasi seragam dengan Field Leadership */}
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
        </PicaLayout>
    );
}

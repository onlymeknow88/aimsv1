import React, { useState, useEffect, useCallback } from 'react';
import { Head } from '@inertiajs/react';
import DocumentSystemLayout from '@DS/Layouts/DocumentSystemLayout';
import useApproval from './Hooks/useApproval';
import ApprovalDetailDrawer from './Partials/ApprovalDetailDrawer';
import ApproveModal from './Partials/ApproveModal';
import RejectModal from './Partials/RejectModal';
import ConfirmationModal from '@/Components/ConfirmationModal';
import { CheckSquare, Search, Edit, Trash2, X, RefreshCw } from 'lucide-react';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/components/ui/table';
import { Checkbox } from '@/components/ui/checkbox';

export default function Index() {
    const {
        search,
        setSearch,
        docs,
        loading,
        actionLoading,
        selectedIds,
        setSelectedIds,
        drawerOpen, 
        approveModalOpen, 
        rejectModalOpen, 
        selectedDoc,
        openDrawer, 
        closeDrawer, 
        openApprove, 
        closeApprove, 
        openReject, 
        closeReject,
        approveDocument, 
        rejectDocument,
        handleEdit,
        handleDelete,
        fetchDocuments
    } = useApproval();

    const [isMobile, setIsMobile] = useState(false);
    const [errorModal, setErrorModal] = useState({
        isOpen: false,
        title: '',
        message: '',
    });

    const isDocExpired = useCallback((d) => {
        if (!d || !d.doc_created) return false;
        try {
            const dt = new Date(d.doc_created);
            if (isNaN(dt.getTime())) return false;
            const exp = new Date(dt);
            exp.setFullYear(exp.getFullYear() + 4);
            exp.setHours(23, 59, 59, 999);
            return exp < new Date();
        } catch {
            return false;
        }
    }, []);

    const getDocExpiryFormatted = useCallback((d) => {
        if (!d || !d.doc_created) return '-';
        try {
            const dt = new Date(d.doc_created);
            if (isNaN(dt.getTime())) return '-';
            const exp = new Date(dt);
            exp.setFullYear(exp.getFullYear() + 4);
            return exp.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
        } catch {
            return '-';
        }
    }, []);

    const handleOpenApprove = useCallback((doc) => {
        if (isDocExpired(doc)) {
            setErrorModal({
                isOpen: true,
                title: 'Masa Berlaku Kedaluwarsa (Obsolete)',
                message: `Tanggal dokumen masa berlaku tidak dapat lebih rendah dari tanggal penguploadan/hari ini karena sudah masuk kategori obsolete (masa berlaku 4 tahun telah berakhir pada ${getDocExpiryFormatted(doc)}). Dokumen ini tidak dapat dilakukan Approve to Publish. Silakan buat revisi baru atau perbarui tanggal dokumen.`,
            });
            return;
        }
        openApprove(doc);
    }, [isDocExpired, getDocExpiryFormatted, openApprove]);

    const handleApproveSubmit = useCallback(async (id, level, notes) => {
        try {
            await approveDocument(id, level, notes);
        } catch (err) {
            const msg = err?.response?.data?.message || 'Gagal menyetujui dokumen.';
            setErrorModal({
                isOpen: true,
                title: 'Gagal Approve to Publish',
                message: msg,
            });
        }
    }, [approveDocument]);

    useEffect(() => {
        const handleResize = () => setIsMobile(window.innerWidth <= 768);
        handleResize();
        window.addEventListener('resize', handleResize);
        return () => window.removeEventListener('resize', handleResize);
    }, []);

    const filtered = docs.filter(d =>
        d.title?.toLowerCase().includes(search.toLowerCase()) ||
        d.document_number?.toLowerCase().includes(search.toLowerCase())
    );

    const isAllSelected = filtered.length > 0 && selectedIds.length === filtered.length;

    const handleSelectAll = (checked) => {
        if (checked) {
            setSelectedIds(filtered.map(d => d.id));
        } else {
            setSelectedIds([]);
        }
    };

    const handleSelectRow = (id, checked) => {
        if (checked) {
            setSelectedIds(prev => [...prev, id]);
        } else {
            setSelectedIds(prev => prev.filter(x => x !== id));
        }
    };

    return (
        <DocumentSystemLayout>
            <Head title="Document Approval" />

            <div style={{ marginBottom: '20px' }}>
                <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>Document Approval</h1>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', marginTop: '4px' }}>Daftar dokumen keselamatan kerja dan operasional yang memerlukan persetujuan Anda.</p>
            </div>

            {selectedIds.length > 0 ? (
                <div style={{
                    display: 'flex',
                    flexDirection: isMobile ? 'column' : 'row',
                    alignItems: isMobile ? 'flex-start' : 'center',
                    justifyContent: 'space-between',
                    backgroundColor: 'rgba(21, 59, 115, 0.05)',
                    border: '1px solid rgba(21, 59, 115, 0.15)',
                    borderRadius: '8px',
                    padding: '10px 16px',
                    marginBottom: '20px',
                    gap: isMobile ? '12px' : '16px',
                    animation: 'fadeIn 0.2s ease'
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--primary)' }}>
                            {selectedIds.length} Row Selected
                        </span>
                        <button 
                            onClick={() => setSelectedIds([])}
                            style={{ background: 'none', border: 'none', cursor: 'pointer', display: 'flex', alignItems: 'center', color: 'var(--text-muted)' }}
                            title="Clear Selection"
                        >
                            <X size={14} />
                        </button>
                    </div>

                    <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', width: isMobile ? '100%' : 'auto' }}>
                        {selectedIds.length === 1 && (
                            <button 
                                onClick={handleEdit}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    backgroundColor: '#fff',
                                    border: '1px solid var(--border-color)',
                                    borderRadius: '6px',
                                    padding: '6px 12px',
                                    fontSize: '11px',
                                    fontWeight: 600,
                                    color: 'var(--text-primary)',
                                    cursor: 'pointer',
                                    flex: isMobile ? 1 : 'initial',
                                    justifyContent: 'center'
                                }}
                            >
                                <Edit size={12} /> Edit
                            </button>
                        )}
                        <button 
                            onClick={handleDelete}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                backgroundColor: 'var(--danger)',
                                border: 'none',
                                borderRadius: '6px',
                                padding: '6px 12px',
                                fontSize: '11px',
                                fontWeight: 600,
                                color: '#fff',
                                cursor: 'pointer',
                                flex: isMobile ? '100%' : 'initial',
                                justifyContent: 'center'
                            }}
                        >
                            <Trash2 size={12} /> Delete
                        </button>
                    </div>
                </div>
            ) : (
                <div style={{
                    display: 'flex',
                    flexDirection: isMobile ? 'column' : 'row',
                    alignItems: isMobile ? 'stretch' : 'center',
                    justifyContent: 'space-between',
                    marginBottom: '20px',
                    gap: '16px'
                }}>
                    <div style={{ position: 'relative', flex: 1, maxWidth: isMobile ? '100%' : '320px' }}>
                        <Search size={16} style={{ position: 'absolute', left: '12px', top: '10px', color: 'var(--text-muted)' }} />
                        <input
                            value={search}
                            onChange={e => setSearch(e.target.value)}
                            placeholder="Cari judul atau nomor dokumen..."
                            style={{ width: '100%', padding: '8px 12px 8px 36px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '11px', outline: 'none', boxSizing: 'border-box' }}
                        />
                    </div>
                    <div>
                        <button 
                            onClick={() => fetchDocuments()}
                            disabled={loading}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                backgroundColor: '#fff',
                                border: '1px solid var(--border-color)',
                                borderRadius: '6px',
                                padding: '8px 12px',
                                fontSize: '11px',
                                fontWeight: 600,
                                color: 'var(--text-primary)',
                                cursor: 'pointer',
                                width: isMobile ? '100%' : 'auto',
                                justifyContent: 'center'
                            }}
                            title="Refresh Data"
                        >
                            <RefreshCw size={14} className={loading ? 'animate-spin' : ''} /> Refresh
                        </button>
                    </div>
                </div>
            )}

            {loading ? (
                <div style={{ padding: '40px', textAlign: 'center', color: 'var(--text-secondary)', fontSize: '11px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px' }}>
                    Memuat data antrean persetujuan...
                </div>
            ) : filtered.length === 0 ? (
                <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '40px 24px', textAlign: 'center' }}>
                    <CheckSquare size={48} style={{ margin: '0 auto 16px', color: 'var(--success)', opacity: 0.5, display: 'block' }} />
                    <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--text-primary)', marginBottom: '8px' }}>Tidak Ada Antrean Approval</h3>
                    <p style={{ fontSize: '11px', color: 'var(--text-muted)' }}>Semua permohonan pengesahan telah diselesaikan.</p>
                </div>
            ) : (
                <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                    <div style={{ width: '100%', overflowX: 'auto', WebkitOverflowScrolling: 'touch' }}>
                        <Table style={{ fontSize: '12px', minWidth: '900px' }}>
                            <TableHeader>
                                <TableRow>
                                    <TableHead style={{ width: '40px' }}>
                                        <Checkbox
                                            checked={isAllSelected}
                                            onCheckedChange={handleSelectAll}
                                        />
                                    </TableHead>
                                    {['No. Dokumen', 'Judul', 'Aksi'].map(h => (
                                        <TableHead key={h} style={{ fontWeight: 700, color: 'var(--text-secondary)' }}>{h}</TableHead>
                                    ))}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filtered.map(doc => (
                                    <TableRow key={doc.id}>
                                        <TableCell style={{ width: '40px' }}>
                                            <Checkbox
                                                checked={selectedIds.includes(doc.id)}
                                                onCheckedChange={(checked) => handleSelectRow(doc.id, checked)}
                                            />
                                        </TableCell>
                                        <TableCell style={{ fontWeight: 700, color: 'var(--primary)', whiteSpace: 'nowrap' }}>{doc.document_number}</TableCell>
                                        <TableCell style={{ fontWeight: 600, whiteSpace: 'nowrap' }}>{doc.title}</TableCell>
                                        <TableCell style={{ whiteSpace: 'nowrap' }}>
                                            <div style={{ display: 'flex', gap: '8px' }}>
                                                <button onClick={() => openDrawer(doc)} style={{ border: '1px solid var(--border-color)', background: '#fff', borderRadius: '4px', padding: '4px 10px', cursor: 'pointer', fontSize: '10px' }}>Detail</button>
                                                <button onClick={() => handleOpenApprove(doc)} style={{ border: 'none', background: 'var(--success)', color: '#fff', borderRadius: '4px', padding: '4px 12px', cursor: 'pointer', fontSize: '10px', fontWeight: 700 }}>Setuju</button>
                                                <button onClick={() => openReject(doc)} style={{ border: 'none', background: 'var(--danger)', color: '#fff', borderRadius: '4px', padding: '4px 12px', cursor: 'pointer', fontSize: '10px', fontWeight: 700 }}>Tolak</button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                </div>
            )}

            <ApprovalDetailDrawer doc={selectedDoc} open={drawerOpen} onClose={closeDrawer} onApprove={handleOpenApprove} onReject={openReject} />
            <ApproveModal doc={selectedDoc} open={approveModalOpen} onClose={closeApprove} onSubmit={handleApproveSubmit} loading={actionLoading} />
            <RejectModal doc={selectedDoc} open={rejectModalOpen} onClose={closeReject} onSubmit={rejectDocument} loading={actionLoading} />

            <ConfirmationModal
                isOpen={errorModal.isOpen}
                type="error"
                title={errorModal.title}
                description={errorModal.message}
                cancelText="Tutup"
                onCancel={() => setErrorModal({ isOpen: false, title: '', message: '' })}
            />
        </DocumentSystemLayout>
    );
}



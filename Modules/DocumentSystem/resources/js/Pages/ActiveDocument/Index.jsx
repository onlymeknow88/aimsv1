import { CheckCircle2, Edit, FileText, Plus, RefreshCw, Search, SlidersHorizontal, Trash2, X } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Head, usePage } from '@inertiajs/react';
import React, { useEffect, useState } from 'react';

import { DebouncedInput } from '@/lib/utils';
import DocumentPreviewModal from './Partials/DocumentPreviewModal';
import DocumentSystemLayout from '@DS/Layouts/DocumentSystemLayout';
import DocumentTable from './Partials/DocumentTable';
import useActiveDocument from './Hooks/useActiveDocument';

export default function Index() {
    const { dsRoles = [] } = usePage().props;
    const isPrivileged = dsRoles.includes('system_admin')
        || dsRoles.includes('super_admin')
        || dsRoles.includes('approval_dc_ims');
    const {
        search,
        setSearch,
        docs,
        loading,
        fetchDocuments,
        selectedIds,
        setSelectedIds,
        previewDoc,
        openPreview,
        closePreview,
        downloadFile,
        downloadToast,
        setDownloadToast,
        handleEdit,
        handleDelete,
        exportDocuments,
        exportTemplate,
        importUpdate,
        importing,
        importFileRef,
        fetchError,
        pagination,
        page,
        setPage,
        limit,
        setLimit,
        columnFilters,
        setColumnFilters,
    } = useActiveDocument();

    const [visibleColumns, setVisibleColumns] = useState({
        'No. Dokumen': true,
        'Company': true,
        'Bisnis Proses': true,
        'Department': true,
        'Penanggung Jawab': true,
        'Created By': true,
        'Modul': true,
        'Category': true,
        'Level': true,
        'Mapping': true,
        'Judul Dokumen': true,
        'Rev': true,
        'Status': true,
        'Masa Berlaku': true,
        'Attachment': true
    });

    const [isMobile, setIsMobile] = useState(false);

    useEffect(() => {
        const handleResize = () => setIsMobile(window.innerWidth <= 768);
        handleResize();
        window.addEventListener('resize', handleResize);
        return () => window.removeEventListener('resize', handleResize);
    }, []);

    const toggleColumn = (col) => {
        setVisibleColumns(prev => ({
            ...prev,
            [col]: !prev[col]
        }));
    };

    const filtered = docs;

    return (
        <DocumentSystemLayout>
            <Head title="Active Document" />

            <div style={{ marginBottom: '20px' }}>
                <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>Active Document</h1>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', marginTop: '4px' }}>Dokumen Keselamatan Pertambangan.</p>
                {fetchError && <p style={{ fontSize: '12px', color: '#ef4444', backgroundColor: '#fef2f2', border: '1px solid #fecaca', borderRadius: '6px', padding: '8px 12px', marginTop: '12px' }}>{fetchError}</p>}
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
                            type="button"
                            aria-label="Hapus pilihan"
                            onClick={() => setSelectedIds([])}
                            style={{ background: 'none', border: '1.5px solid var(--border-color)', cursor: 'pointer', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', color: 'var(--text-secondary)', minWidth: '44px', minHeight: '44px', borderRadius: '6px', padding: '6px' }}
                            title="Clear Selection"
                        >
                            <X size={14} aria-hidden="true" />
                        </button>
                    </div>

                    <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', width: isMobile ? '100%' : 'auto' }}>
                        {selectedIds.length === 1 && (isPrivileged || dsRoles.includes('document_control')) && (
                            <button
                                onClick={handleEdit}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    backgroundColor: 'var(--card-bg)',
                                    border: '1px solid var(--border-color)',
                                    borderRadius: '6px',
                                    padding: '10px 14px',
                                    minHeight: '44px',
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
                            onClick={() => exportDocuments(selectedIds)}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                backgroundColor: 'var(--card-bg)',
                                border: '1px solid var(--border-color)',
                                borderRadius: '6px',
                                padding: '10px 14px',
                                    minHeight: '44px',
                                fontSize: '11px',
                                fontWeight: 600,
                                color: 'var(--text-primary)',
                                cursor: 'pointer',
                                flex: isMobile ? 1 : 'initial',
                                justifyContent: 'center'
                            }}
                        >
                            <FileText size={12} /> Export Excel
                        </button>
                        {isPrivileged && (
                        <button
                            onClick={handleDelete}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                backgroundColor: 'var(--danger)',
                                border: 'none',
                                borderRadius: '6px',
                                padding: '10px 14px',
                                    minHeight: '44px',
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
                        )}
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
                        <Search size={16} aria-hidden="true" style={{ position: 'absolute', left: '12px', top: '10px', color: 'var(--text-secondary)' }} />
                        <DebouncedInput
                            aria-label="Cari judul atau nomor dokumen"
                            value={search}
                            onChange={setSearch}
                            placeholder="Cari judul atau nomor dokumen..."
                            style={{ width: '100%', padding: '10px 12px 10px 36px', minHeight: '44px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '13px', boxSizing: 'border-box' }}
                        />
                    </div>

                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap', width: isMobile ? '100%' : 'auto' }}>
                        <DropdownMenu>
                            <DropdownMenuTrigger style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    backgroundColor: 'var(--card-bg)',
                                    border: '1px solid var(--border-color)',
                                    borderRadius: '6px',
                                    padding: '8px 12px',
                                    fontSize: '11px',
                                    fontWeight: 600,
                                    color: 'var(--text-primary)',
                                    cursor: 'pointer',
                                    flex: isMobile ? 1 : 'initial',
                                    justifyContent: 'center'
                                }}>
                                    <SlidersHorizontal size={14} /> Columns
                                </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-48 bg-white border border-gray-200 shadow-lg rounded-md p-1">
                                <DropdownMenuGroup>
                                    <DropdownMenuLabel className="text-xs font-bold text-gray-500" style={{ padding: '8px 12px' }}>Toggle Columns</DropdownMenuLabel>
                                </DropdownMenuGroup>
                                <DropdownMenuSeparator className="my-1 border-t border-gray-100" />
                                {Object.keys(visibleColumns).map(col => (
                                    <DropdownMenuCheckboxItem
                                        key={col}
                                        checked={visibleColumns[col]}
                                        onCheckedChange={() => toggleColumn(col)}
                                        className="text-xs text-gray-700 hover:bg-gray-50 rounded flex items-center gap-2"
                                        style={{ padding: '8px 12px', cursor: 'pointer' }}
                                    >
                                        {col}
                                    </DropdownMenuCheckboxItem>
                                ))}
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <button
                            onClick={() => fetchDocuments()}
                            disabled={loading}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                backgroundColor: 'var(--card-bg)',
                                border: '1px solid var(--border-color)',
                                borderRadius: '6px',
                                padding: '8px 12px',
                                fontSize: '11px',
                                fontWeight: 600,
                                color: 'var(--text-primary)',
                                cursor: 'pointer',
                                flex: isMobile ? 1 : 'initial',
                                justifyContent: 'center'
                            }}
                            title="Refresh Data"
                        >
                            <RefreshCw size={14} className={loading ? 'animate-spin' : ''} /> Refresh
                        </button>

                        <button
                            onClick={() => exportDocuments([])}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '8px',
                                backgroundColor: 'var(--card-bg)',
                                border: '1px solid var(--border-color)',
                                borderRadius: '6px',
                                padding: '8px 16px',
                                fontSize: '11px',
                                fontWeight: 600,
                                color: 'var(--text-primary)',
                                cursor: 'pointer',
                                flex: isMobile ? 1 : 'initial',
                                justifyContent: 'center'
                            }}
                        >
                            <FileText size={14} /> Export All
                        </button>

                        {/* UAT P4-16: Tombol Template & Import dihapus sesuai konfirmasi PO */}

                        <a
                            href="/document-system/active/create"
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '8px',
                                backgroundColor: 'var(--primary)',
                                color: '#fff',
                                border: 'none',
                                borderRadius: '6px',
                                padding: '8px 16px',
                                fontSize: '11px',
                                fontWeight: 600,
                                cursor: 'pointer',
                                textDecoration: 'none'
                            }}
                        >
                            <Plus size={14} /> Create Document
                        </a>
                    </div>
                </div>
            )}

            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                <DocumentTable
                    documents={filtered}
                    selectedIds={selectedIds}
                    onSelectionChange={setSelectedIds}
                    visibleColumns={visibleColumns}
                    loading={loading}
                    pagination={pagination}
                    limit={limit}
                    onLimitChange={setLimit}
                    onPageChange={setPage}
                    columnFilters={columnFilters}
                    onColumnFilterChange={(colId, val) => setColumnFilters(prev => ({ ...prev, [colId]: val }))}

                />
            </div>

            <DocumentPreviewModal
                doc={previewDoc}
                onClose={closePreview}
                onDownload={(doc) => downloadFile(doc.attachments?.[0]?.id, doc.title)}
            />

            {/* Download Notification Toast */}
            {downloadToast && (
                <div style={{
                    position: 'fixed',
                    bottom: '24px',
                    right: '24px',
                    backgroundColor: '#0f172a',
                    color: '#fff',
                    borderRadius: '12px',
                    padding: '14px 18px',
                    boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.25)',
                    zIndex: 99999,
                    display: 'flex',
                    alignItems: 'center',
                    gap: '12px',
                    maxWidth: '420px',
                    animation: 'fadeIn 0.2s ease-out'
                }}>
                    <div style={{ width: '32px', height: '32px', borderRadius: '50%', backgroundColor: 'rgba(34, 197, 94, 0.2)', color: '#22c55e', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
                        <CheckCircle2 size={18} />
                    </div>
                    <div style={{ flex: 1, fontSize: '11px', lineHeight: 1.4 }}>
                        <div style={{ fontWeight: 700, color: '#fff', marginBottom: '2px' }}>Berkas Sedang Diunduh</div>
                        <div style={{ color: '#94a3b8', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', maxWidth: '300px' }}>{downloadToast.fileName}</div>
                        <div style={{ color: '#4ade80', fontSize: '10.5px', marginTop: '3px', fontWeight: 600 }}>
                            Diunduh: {downloadToast.date}, pukul {downloadToast.time}
                        </div>
                    </div>
                    <button onClick={() => setDownloadToast(null)} style={{ background: 'none', border: 'none', color: '#64748b', cursor: 'pointer', padding: '4px' }}>
                        <X size={14} />
                    </button>
                </div>
            )}
        </DocumentSystemLayout>
    );
}



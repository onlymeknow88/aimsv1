import { Clock, FileText, RefreshCw, Search, SlidersHorizontal, Trash2, X } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import React, { useEffect, useState } from 'react';

import { DebouncedInput } from '@/lib/utils';
import DocumentSystemLayout from '@DS/Layouts/DocumentSystemLayout';
import { Head, usePage } from '@inertiajs/react';
import OnGoingTable from './Partials/OnGoingTable';
import ReviewDetailDrawer from './Partials/ReviewDetailDrawer';
import useOnGoing from './Hooks/useOnGoing';

export default function Index() {
    const { auth, dsPermissions } = usePage().props;
    const userRole = auth?.user?.role;
    const isSuperAdmin = ['super_admin', 'system_admin'].includes(userRole);
    const canDelete = isSuperAdmin || Boolean(
        dsPermissions?.['doc.ongoing']?.can_delete ||
        dsPermissions?.['doc']?.can_delete ||
        dsPermissions?.['doc.maker']?.can_delete
    );

    const {
        search,
        setSearch,
        docs,
        loading,
        selectedIds,
        setSelectedIds,
        handleDelete,
        handleDeleteSingle,
        drawerOpen,
        selectedDoc,
        openDrawer,
        closeDrawer,
        pagination,
        page,
        setPage,
        limit,
        setLimit,
        columnFilters,
        setColumnFilters,
        fetchDocuments,
    } = useOnGoing();

    const [visibleColumns, setVisibleColumns] = useState({
        'No. Dokumen': true,
        'Company': true,
        'Bisnis Proses': true,
        'Department': true,
        'Penanggung Jawab': true,
        'Modul': true,
        'Category': true,
        'Level': true,
        'Mapping': true,
        'Judul Dokumen': true,
        'Rev': true,
        'Status': true,
        'Aksi': true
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
            <Head title="Ongoing Workflows" />

            <div style={{ marginBottom: '20px' }}>
                <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>On Review Document</h1>
                <p style={{ color: 'var(--text-secondary)', fontSize: '13px', marginTop: '4px' }}>Daftar dokumen dalam proses review.</p>
            </div>

            {selectedIds.length > 0 ? (
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    padding: '12px 16px',
                    backgroundColor: 'var(--card-bg)',
                    border: '1px solid var(--border-color)',
                    borderRadius: '8px',
                    marginBottom: '20px',
                    gap: '12px',
                    flexWrap: 'wrap'
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <span style={{ fontSize: '13px', fontWeight: 600, color: 'var(--text-primary)' }}>
                            {selectedIds.length} baris terpilih
                        </span>
                        <button
                            onClick={() => setSelectedIds([])}
                            style={{
                                background: 'none',
                                border: 'none',
                                color: 'var(--text-muted)',
                                cursor: 'pointer',
                                display: 'flex',
                                alignItems: 'center'
                            }}
                            title="Batalkan pilihan"
                        >
                            <X size={14} />
                        </button>
                    </div>

                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
                        {canDelete && (
                            <button
                                onClick={handleDelete}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    backgroundColor: 'var(--danger)',
                                    border: 'none',
                                    borderRadius: '6px',
                                    padding: '8px 14px',
                                    fontSize: '13px',
                                    fontWeight: 600,
                                    color: '#fff',
                                    cursor: 'pointer',
                                }}
                            >
                                <Trash2 size={13} /> Delete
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
                        <Search size={16} style={{ position: 'absolute', left: '12px', top: '10px', color: 'var(--text-muted)' }} />
                        <DebouncedInput
                            value={search}
                            onChange={setSearch}
                            placeholder="Cari judul atau nomor dokumen..."
                            style={{ width: '100%', padding: '10px 12px 10px 36px', minHeight: '44px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '13px', boxSizing: 'border-box' }}
                        />
                    </div>

                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap', width: isMobile ? '100%' : 'auto' }}>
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
                                fontSize: '13px',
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

                        <DropdownMenu>
                            <DropdownMenuTrigger style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                backgroundColor: '#fff',
                                border: '1px solid var(--border-color)',
                                borderRadius: '6px',
                                padding: '8px 12px',
                                fontSize: '13px',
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
                    </div>
                </div>
            )}

            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                <OnGoingTable
                    documents={filtered}
                    onViewDetail={openDrawer}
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
                    canDelete={canDelete}
                    onDeleteSingle={handleDeleteSingle}
                />
            </div>

            <ReviewDetailDrawer doc={selectedDoc} open={drawerOpen} onClose={closeDrawer} />
        </DocumentSystemLayout>
    );
}



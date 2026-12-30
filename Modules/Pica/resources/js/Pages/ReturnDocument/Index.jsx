import React, { useState } from 'react';
import { Head } from '@inertiajs/react';
import { RefreshCw, RotateCcw, Search, SlidersHorizontal, X } from 'lucide-react';
import PicaLayout from '../../Layouts/PicaLayout';
import TablePagination from '@/Components/TablePagination';
import ActiveDocumentTable, { PICA_COLUMNS, DEFAULT_VISIBLE_COLUMNS } from '../ActiveDocument/Partials/ActiveDocumentTable';
import useReturnDocument from './Hooks/useReturnDocument';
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

export default function ReturnDocumentIndex() {
    const {
        documents, pagination, loading,
        search, setSearch,
        source, setSource,
        limit, setLimit,
        page, setPage,
        refresh,
    } = useReturnDocument();

    const [selectedIds, setSelectedIds] = useState([]);
    const [visibleColumns, setVisibleColumns] = useState(DEFAULT_VISIBLE_COLUMNS);

    const toggleColumn = (col) => {
        setVisibleColumns(prev => ({
            ...prev,
            [col]: !prev[col]
        }));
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
            <Head title="Return Document PICA" />

            <div style={{ marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                    <RotateCcw size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>Return Document</h1>
                </div>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', margin: 0 }}>Dokumen PICA yang dikembalikan oleh reviewer</p>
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
                </div>
            ) : (
                /* Standard Toolbar */
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px', gap: '12px', flexWrap: 'wrap' }}>
                    <div style={{ position: 'relative', flex: 1, maxWidth: '300px' }}>
                        <Search size={14} style={{ position: 'absolute', left: '12px', top: '50%', transform: 'translateY(-50%)', color: '#94a3b8' }} />
                        <input
                            value={search}
                            onChange={e => { setSearch(e.target.value); setPage(1); }}
                            placeholder="Cari identity ID, perusahaan..."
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

            {/* Table */}
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                <div role="region" aria-label="Daftar return document PICA" tabIndex={0} className="table-region" style={{ width: '100%', overflowX: 'auto', WebkitOverflowScrolling: 'touch' }}>
                    <ActiveDocumentTable
                        documents={documents}
                        loading={loading}
                        selectedIds={selectedIds}
                        onSelectionChange={setSelectedIds}
                        visibleColumns={visibleColumns}
                        pageType="return"
                    />
                </div>
                <TablePagination
                    pagination={pagination}
                    onPageChange={setPage}
                    limit={limit}
                    onLimitChange={v => { setLimit(v); setPage(1); }}
                />
            </div>
        </PicaLayout>
    );
}

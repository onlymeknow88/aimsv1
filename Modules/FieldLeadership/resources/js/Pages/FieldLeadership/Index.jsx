import { Calendar, ClipboardList, Download, Plus, RefreshCw, Search, SlidersHorizontal, Trash2, UploadCloud, X } from 'lucide-react';
import axios from 'axios';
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

import DeleteConfirmModal from '@/Components/DeleteConfirmModal';
import FieldLeadershipLayout from '@FLS/Layouts/FieldLeadershipLayout';
import FieldLeadershipTable from './Partials/FieldLeadershipTable';
import FieldLeadershipImportModal from './Partials/FieldLeadershipImportModal';
import { Head } from '@inertiajs/react';
import useFieldLeadership from './Hooks/useFieldLeadership';

const TYPE_LABELS = {
    'Planned Task Observation': 'PTO',
    'Take Time Talk': 'TTT',
    'Hazard Report': 'HR',
};

const STATUS_OPTIONS = [
    'Draft',
    'Open',
    'On Review PJA',
    'On Review CRS',
    'Closed',
    'Overdue',
];

export default function Index({ defaultType = '' }) {
    const initialType = defaultType || (typeof window !== 'undefined' ? (new URLSearchParams(window.location.search).get('type') || '') : '');
    const {
        docs, loading, fetchError,
        search, setSearch,
        page, setPage,
        limit, setLimit,
        pagination,
        selectedIds, setSelectedIds,
        columnFilters, setColumnFilters, setColumnFilter,
        fetchDocs,
        requestDelete, confirmDelete, cancelDelete,
        deleteConfirmOpen, deleting, deleteError,
        openDrawer,
        masterOptions,
    } = useFieldLeadership(initialType);

    const [isMobile, setIsMobile] = useState(false);
    useEffect(() => {
        const fn = () => setIsMobile(window.innerWidth <= 768);
        fn(); window.addEventListener('resize', fn);
        return () => window.removeEventListener('resize', fn);
    }, []);

    const [visibleColumns, setVisibleColumns] = useState({
        'Nomor FL': true,
        'Date': true,
        'CCOW': false,
        'Company': true,
        'Detail Company': false,
        'Department': true,
        'Section': true,
        'Location': true,
        'Detail Location': true,
        'Type': true,
        'Members': true,
        'Positive Condition': true,
        'Risk Condition': true,
        'Description Non Compliance': true,
        'Repair Action': true,
        'Status': true,
        'Aksi': true,
    });
    const toggleColumn = col => setVisibleColumns(prev => ({ ...prev, [col]: !prev[col] }));

    const handleBatchApprove = async (ids) => {
        if (!confirm(`Setujui ${ids.length} dokumen observasi terpilih secara serentak?`)) return;
        try {
            const res = await axios.post('/api/field-leadership/batch-approve', { ids });
            alert(res.data?.meta?.message || res.data?.message || 'Dokumen berhasil disetujui.');
            setSelectedIds([]);
            window.location.reload();
        } catch (err) {
            alert(err.response?.data?.meta?.message || err.response?.data?.message || 'Gagal menyetujui dokumen.');
        }
    };

    const [importModalOpen, setImportModalOpen] = useState(false);
    const [exporting, setExporting] = useState(false);

    const handleExport = () => {
        setExporting(true);
        const params = new URLSearchParams();
        if (search) params.append('search', search);
        if (columnFilters.type) params.append('type', columnFilters.type);
        if (columnFilters.status) params.append('status', columnFilters.status);
        if (columnFilters.date_from) params.append('date_from', columnFilters.date_from);
        if (columnFilters.date_to) params.append('date_to', columnFilters.date_to);
        if (columnFilters.fl_number) params.append('col_fl_number', columnFilters.fl_number);
        if (columnFilters.date) params.append('col_date', columnFilters.date);
        if (columnFilters.company) params.append('col_company', columnFilters.company);
        if (columnFilters.ccow) params.append('col_ccow', columnFilters.ccow);
        if (columnFilters.detail_company) params.append('col_detail_company', columnFilters.detail_company);
        if (columnFilters.department) params.append('col_department', columnFilters.department);
        if (columnFilters.section) params.append('col_section', columnFilters.section);
        if (columnFilters.location) params.append('col_location', columnFilters.location);
        if (columnFilters.detail_location) params.append('col_detail_location', columnFilters.detail_location);
        if (columnFilters.repair_action) params.append('col_repair_action', columnFilters.repair_action);

        window.location.href = `/api/field-leadership/export?${params.toString()}`;
        setTimeout(() => setExporting(false), 2000);
    };

    const btnStyle = {
        display: 'inline-flex', alignItems: 'center', gap: '6px',
        backgroundColor: '#fff', border: '1px solid var(--border-color)',
        borderRadius: '6px', padding: '8px 12px',
        fontSize: '11px', fontWeight: 600, color: 'var(--text-primary)', cursor: 'pointer',
    };

    const pageTitle = defaultType ? `Field Leadership — ${TYPE_LABELS[defaultType] ?? defaultType}` : 'Field Leadership';

    return (
        <FieldLeadershipLayout>
            <Head title={pageTitle} />

            <div style={{ marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                    <ClipboardList size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>{pageTitle}</h1>
                </div>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', margin: 0 }}>
                    Daftar Field Leadership — PTO, TTT, dan Hazard Report.
                </p>
                {fetchError && <p style={{ fontSize: '12px', color: '#ef4444', backgroundColor: '#fef2f2', border: '1px solid #fecaca', borderRadius: '6px', padding: '8px 12px', marginTop: '12px' }}>{fetchError}</p>}
            </div>

            {/* Filter bar — type & status */}
            <div style={{ display: 'flex', gap: '8px', marginBottom: '16px', flexWrap: 'wrap' }}>
                <select
                    value={columnFilters.type}
                    onChange={e => setColumnFilters(prev => ({ ...prev, type: e.target.value }))}
                    style={{ padding: '7px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer' }}
                >
                    <option value="">Semua Tipe</option>
                    <option value="Planned Task Observation">PTO</option>
                    <option value="Take Time Talk">TTT</option>
                    <option value="Hazard Report">Hazard Report</option>
                </select>

                <select
                    value={columnFilters.status}
                    onChange={e => setColumnFilters(prev => ({ ...prev, status: e.target.value }))}
                    style={{ padding: '7px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer' }}
                >
                    <option value="">Semua Status</option>
                    {STATUS_OPTIONS.map(s => <option key={s} value={s}>{s}</option>)}
                </select>

                {/* Single Date Range block filter */}
                <div style={{
                    display: 'inline-flex', alignItems: 'center', backgroundColor: '#fff',
                    border: '1px solid var(--border-color)', borderRadius: '6px',
                    padding: '2px 8px', gap: '6px', fontSize: '12px',
                }}>
                    <Calendar size={14} style={{ color: 'var(--text-muted)' }} />
                    <input
                        type="date"
                        value={columnFilters.date_from || ''}
                        onChange={e => setColumnFilters(prev => ({ ...prev, date_from: e.target.value }))}
                        style={{ border: 'none', outline: 'none', fontSize: '12px', padding: '4px 0', color: 'var(--text-primary)' }}
                        title="Tanggal Mulai"
                    />
                    <span style={{ color: 'var(--text-muted)', fontSize: '11px', fontWeight: 600 }}>s/d</span>
                    <input
                        type="date"
                        value={columnFilters.date_to || ''}
                        onChange={e => setColumnFilters(prev => ({ ...prev, date_to: e.target.value }))}
                        style={{ border: 'none', outline: 'none', fontSize: '12px', padding: '4px 0', color: 'var(--text-primary)' }}
                        title="Tanggal Selesai"
                    />
                    {(columnFilters.date_from || columnFilters.date_to) && (
                        <button
                            type="button"
                            onClick={() => setColumnFilters(prev => ({ ...prev, date_from: '', date_to: '' }))}
                            style={{ background: 'none', border: 'none', cursor: 'pointer', color: 'var(--text-muted)', padding: '2px' }}
                            title="Reset Rentang Tanggal"
                        >
                            <X size={12} />
                        </button>
                    )}
                </div>
            </div>

            {/* Toolbar */}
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
                    animation: 'fadeIn 0.2s ease',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--primary)' }}>
                            {selectedIds.length} Row Selected
                        </span>
                        <button
                            type="button"
                            aria-label="Hapus pilihan"
                            onClick={() => setSelectedIds([])}
                            style={{
                                background: 'none',
                                border: '1.5px solid var(--border-color)',
                                cursor: 'pointer',
                                display: 'inline-flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: 'var(--text-secondary)',
                                minWidth: '44px',
                                minHeight: '44px',
                                borderRadius: '6px',
                                padding: '6px',
                            }}
                            title="Clear Selection"
                        >
                            <X size={14} aria-hidden="true" />
                        </button>
                    </div>
                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap', width: isMobile ? '100%' : 'auto' }}>
                        <button
                            type="button"
                            onClick={() => handleBatchApprove(selectedIds)}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                backgroundColor: 'var(--success)',
                                color: '#fff',
                                border: 'none',
                                borderRadius: '6px',
                                padding: '10px 14px',
                                minHeight: '44px',
                                fontSize: '11px',
                                fontWeight: 600,
                                cursor: 'pointer',
                                flex: isMobile ? 1 : 'initial',
                                justifyContent: 'center',
                            }}
                        >
                            Setujui Terpilih ({selectedIds.length})
                        </button>
                        <button
                            type="button"
                            onClick={requestDelete}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                backgroundColor: 'var(--danger)',
                                color: '#fff',
                                border: 'none',
                                borderRadius: '6px',
                                padding: '10px 14px',
                                minHeight: '44px',
                                fontSize: '11px',
                                fontWeight: 600,
                                cursor: 'pointer',
                                flex: isMobile ? 1 : 'initial',
                                justifyContent: 'center',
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
                    gap: '16px',
                }}>
                    <div style={{ position: 'relative', flex: 1, maxWidth: isMobile ? '100%' : '320px' }}>
                        <Search size={16} aria-hidden="true" style={{ position: 'absolute', left: '12px', top: '14px', color: 'var(--text-secondary)' }} />
                        <input
                            aria-label="Cari pekerjaan, lokasi, pembuat"
                            value={search}
                            onChange={e => setSearch(e.target.value)}
                            placeholder="Cari pekerjaan, lokasi, pembuat..."
                            style={{
                                width: '100%',
                                padding: '10px 12px 10px 36px',
                                minHeight: '44px',
                                border: '1px solid var(--border-color)',
                                borderRadius: '6px',
                                fontSize: '13px',
                                outline: 'none',
                                boxSizing: 'border-box',
                            }}
                        />
                    </div>
                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap', width: isMobile ? '100%' : 'auto' }}>
                        <DropdownMenu>
                            <DropdownMenuTrigger style={{
                                ...btnStyle,
                                minHeight: '44px',
                                padding: '8px 12px',
                                flex: isMobile ? 1 : 'initial',
                                justifyContent: 'center',
                            }}>
                                <SlidersHorizontal size={14} /> Columns
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-48 bg-white border border-gray-200 shadow-lg rounded-md p-1">
                                <DropdownMenuGroup>
                                    <DropdownMenuLabel style={{ padding: '8px 12px' }}>Toggle Columns</DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                    {Object.keys(visibleColumns).map(col => (
                                        <DropdownMenuCheckboxItem
                                            key={col}
                                            checked={visibleColumns[col]}
                                            onCheckedChange={() => toggleColumn(col)}
                                            style={{ padding: '8px 12px', cursor: 'pointer' }}
                                        >
                                            {col}
                                        </DropdownMenuCheckboxItem>
                                    ))}
                                </DropdownMenuGroup>
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <button
                            type="button"
                            onClick={handleExport}
                            disabled={exporting}
                            style={{
                                ...btnStyle,
                                minHeight: '44px',
                                padding: '8px 12px',
                                flex: isMobile ? 1 : 'initial',
                                justifyContent: 'center',
                                opacity: exporting ? 0.7 : 1,
                                cursor: exporting ? 'not-allowed' : 'pointer',
                            }}
                            title="Export Data ke Excel"
                        >
                            <Download size={14} /> {exporting ? 'Mengekspor...' : 'Export Excel'}
                        </button>

                        <button
                            type="button"
                            onClick={() => setImportModalOpen(true)}
                            style={{
                                ...btnStyle,
                                minHeight: '44px',
                                padding: '8px 12px',
                                flex: isMobile ? 1 : 'initial',
                                justifyContent: 'center',
                            }}
                            title="Import Data dari Excel"
                        >
                            <UploadCloud size={14} /> Import Excel
                        </button>

                        <button
                            type="button"
                            onClick={() => fetchDocs()}
                            disabled={loading}
                            style={{
                                ...btnStyle,
                                minHeight: '44px',
                                padding: '8px 12px',
                                flex: isMobile ? 1 : 'initial',
                                justifyContent: 'center',
                            }}
                            title="Refresh Data"
                        >
                            <RefreshCw size={14} className={loading ? 'animate-spin' : ''} /> Refresh
                        </button>

                        <a
                            href="/field-leadership/create"
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '8px',
                                backgroundColor: 'var(--primary)',
                                color: '#fff',
                                border: 'none',
                                borderRadius: '6px',
                                padding: '8px 16px',
                                minHeight: '44px',
                                fontSize: '11px',
                                fontWeight: 600,
                                cursor: 'pointer',
                                textDecoration: 'none',
                                flex: isMobile ? 1 : 'initial',
                                justifyContent: 'center',
                            }}
                        >
                            <Plus size={14} /> Buat Field Leadership
                        </a>
                    </div>
                </div>
            )}

            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                <FieldLeadershipTable
                    documents={docs}
                    selectedIds={selectedIds}
                    onSelectionChange={setSelectedIds}
                    visibleColumns={visibleColumns}
                    loading={loading}
                    pagination={pagination}
                    onPageChange={setPage}
                    limit={limit}
                    onLimitChange={setLimit}
                    columnFilters={columnFilters}
                    onColumnFilterChange={setColumnFilter}
                    masterOptions={masterOptions}
                    onBatchApprove={handleBatchApprove}
                    onView={(item) => window.location.href = `/field-leadership/${item.id}`}
                />
            </div>
            <DeleteConfirmModal
                isOpen={deleteConfirmOpen}
                onClose={cancelDelete}
                onConfirm={confirmDelete}
                deleting={deleting}
                errorMessage={deleteError}
                title="Hapus Field Leadership"
                description={`Hapus ${selectedIds.length} Field Leadership terpilih? Tindakan ini tidak dapat dibatalkan.`}
            />
            <FieldLeadershipImportModal
                isOpen={importModalOpen}
                onClose={() => setImportModalOpen(false)}
                onSuccess={() => {
                    fetchDocs();
                }}
            />
        </FieldLeadershipLayout>
    );
}

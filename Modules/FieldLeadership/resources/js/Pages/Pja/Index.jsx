import React, { useEffect, useState } from 'react';
import { Calendar, RefreshCw, Search, SlidersHorizontal, Trash2, UserCheck, X } from 'lucide-react';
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

import DeleteConfirmModal from '@/Components/DeleteConfirmModal';
import FieldLeadershipLayout from '@FLS/Layouts/FieldLeadershipLayout';
import { Head } from '@inertiajs/react';
import PjaTable from './Partials/PjaTable';
import usePja from './Hooks/usePja';

const DEFAULT_STATUS_OPTIONS = [
    'On Review PJA',
    'Closed',
    'Open',
    'Overdue',
];

export default function Index({
    defaultStatus = 'On Review PJA',
    title = 'Penanggung Jawab Area',
    statusOptions = DEFAULT_STATUS_OPTIONS,
}) {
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
    } = usePja(defaultStatus);

    const [isMobile, setIsMobile] = useState(false);
    useEffect(() => {
        const fn = () => setIsMobile(window.innerWidth <= 768);
        fn(); window.addEventListener('resize', fn);
        return () => window.removeEventListener('resize', fn);
    }, []);

    const [visibleColumns, setVisibleColumns] = useState({
        'Nomor FL': true,
        'Tanggal': true,
        'Tipe': true,
        'Company': true,
        'CCOW': false,
        'Detail Company': false,
        'Departemen': true,
        'Section': true,
        'Location': true,
        'Detail Location': true,
        'Members': true,
        'Positive Condition': true,
        'Risk Condition': true,
        'Repair Action': true,
        'Status': true,
        'Aksi': true,
    });
    const toggleColumn = col => setVisibleColumns(prev => ({ ...prev, [col]: !prev[col] }));

    const handleBatchApprove = async (ids) => {
        if (!confirm(`Setujui ${ids.length} dokumen terpilih secara serentak?`)) return;
        try {
            const res = await axios.post('/api/field-leadership/batch-approve', { ids });
            alert(res.data?.meta?.message || res.data?.message || 'Dokumen berhasil disetujui.');
            setSelectedIds([]);
            window.location.reload();
        } catch (err) {
            alert(err.response?.data?.meta?.message || err.response?.data?.message || 'Gagal menyetujui dokumen.');
        }
    };

    const btnStyle = {
        display: 'inline-flex', alignItems: 'center', gap: '6px',
        backgroundColor: '#fff', border: '1px solid var(--border-color)',
        borderRadius: '6px', padding: '8px 12px',
        fontSize: '11px', fontWeight: 600, color: 'var(--text-primary)', cursor: 'pointer',
    };

    return (
        <FieldLeadershipLayout>
            <Head title={title} />

            <div style={{ marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                    <UserCheck size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>{title}</h1>
                </div>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', margin: 0 }}>
                    Daftar request review dan verifikasi dokumen oleh Penanggung Jawab Area (PJA).
                </p>
                {fetchError && <p style={{ fontSize: '12px', color: '#ef4444', backgroundColor: '#fef2f2', border: '1px solid #fecaca', borderRadius: '6px', padding: '8px 12px', marginTop: '12px' }}>{fetchError}</p>}
            </div>

            {/* Filter bar */}
            <div style={{ display: 'flex', gap: '8px', marginBottom: '16px', flexWrap: 'wrap' }}>
                <select
                    value={columnFilters.type}
                    onChange={e => setColumnFilter('type', e.target.value)}
                    style={{ padding: '7px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer' }}
                >
                    <option value="">Semua Tipe</option>
                    <option value="Planned Task Observation">PTO</option>
                    <option value="Take Time Talk">TTT</option>
                    <option value="Hazard Report">Hazard Report</option>
                </select>

                <select
                    value={columnFilters.status}
                    onChange={e => setColumnFilter('status', e.target.value)}
                    style={{ padding: '7px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer' }}
                >
                    <option value="">Semua Status</option>
                    {statusOptions.map(s => <option key={s} value={s}>{s}</option>)}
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
                        onChange={e => setColumnFilter('date_from', e.target.value)}
                        style={{ border: 'none', outline: 'none', fontSize: '12px', padding: '4px 0', color: 'var(--text-primary)' }}
                        title="Tanggal Mulai"
                    />
                    <span style={{ color: 'var(--text-muted)', fontSize: '11px', fontWeight: 600 }}>s/d</span>
                    <input
                        type="date"
                        value={columnFilters.date_to || ''}
                        onChange={e => setColumnFilter('date_to', e.target.value)}
                        style={{ border: 'none', outline: 'none', fontSize: '12px', padding: '4px 0', color: 'var(--text-primary)' }}
                        title="Tanggal Selesai"
                    />
                    {(columnFilters.date_from || columnFilters.date_to) && (
                        <button
                            type="button"
                            onClick={() => { setColumnFilter('date_from', ''); setColumnFilter('date_to', ''); }}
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
                    </div>
                </div>
            )}

            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                <PjaTable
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
                title="Hapus Dokumen PJA"
                description={`Hapus ${selectedIds.length} dokumen terpilih? Tindakan ini tidak dapat dibatalkan.`}
            />
        </FieldLeadershipLayout>
    );
}

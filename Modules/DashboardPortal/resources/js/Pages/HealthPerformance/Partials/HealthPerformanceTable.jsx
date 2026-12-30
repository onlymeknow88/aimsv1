import React, { useMemo } from 'react';
import { Edit2, Trash2, Eye, EyeOff } from 'lucide-react';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';
import TablePagination from '@/Components/TablePagination';

const fmt = (val) => val != null ? Number(val).toFixed(4) : '—';

const renderMetricCell = (monthly, ytd) => (
    <div style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
            <span style={{ fontSize: '10px', fontWeight: 700, color: '#64748b', textTransform: 'uppercase', minWidth: '26px' }}>M:</span>
            <span style={{ fontWeight: 700, fontSize: '13px', color: '#0f172a' }}>{fmt(monthly)}</span>
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
            <span style={{ fontSize: '10px', fontWeight: 700, color: '#0284c7', textTransform: 'uppercase', minWidth: '26px' }}>YTD:</span>
            <span style={{ fontWeight: 600, fontSize: '12.5px', color: ytd != null ? '#0369a1' : '#94a3b8' }}>
                {ytd != null ? fmt(ytd) : '—'}
            </span>
        </div>
    </div>
);

function VisibleBadge({ visible }) {
    const isVisible = visible === 'true';
    return (
        <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '3px 10px', borderRadius: '999px', fontSize: '11px', fontWeight: 700, backgroundColor: isVisible ? '#dcfce7' : '#f1f5f9', color: isVisible ? '#16a34a' : '#64748b' }}>
            {isVisible ? <Eye size={11} /> : <EyeOff size={11} />}
            {isVisible ? 'Visible' : 'Hidden'}
        </span>
    );
}

export default function HealthPerformanceTable({ records, loading, error, selectedIds, toggleSelectAll, toggleSelectOne, onEdit, onDelete, onToggleVisible, pagination, page, setPage, limit, setLimit }) {
    const allSelected = records.length > 0 && selectedIds.length === records.length;

    const columns = useMemo(() => [
        { key: 'check', header: <input type="checkbox" checked={allSelected} onChange={toggleSelectAll} style={{ cursor: 'pointer' }} />, style: { width: '40px' }, cell: (row) => <input type="checkbox" checked={selectedIds.includes(row.id)} onChange={() => toggleSelectOne(row.id)} style={{ cursor: 'pointer' }} /> },
        { key: 'no',    header: 'No',  style: { width: '48px' }, cell: (_, idx) => (page - 1) * limit + idx + 1 },
        { key: 'month', header: 'Bulan', cell: (row) => row.month?.substring(0, 7) ?? '—' },
        {
            key: 'ccow',
            header: 'CCOW',
            style: { maxWidth: '180px', whiteSpace: 'normal', wordBreak: 'break-word' },
            cell: (row) => (
                <span style={{ fontWeight: 600, color: row.ccow?.company_name ? '#1e293b' : '#94a3b8' }}>
                    {row.ccow?.company_name ?? 'Holding PT AMI'}
                </span>
            ),
        },
        {
            key: 'rkk',
            header: (
                <div title="Rasio Kelayakan Kerja" style={{ cursor: 'default' }}>
                    <div>RKK</div>
                    <div style={{ fontSize: '9px', fontWeight: 500, color: '#94a3b8', textTransform: 'none', letterSpacing: 'normal' }}>Rasio Kelayakan Kerja</div>
                </div>
            ),
            cell: (row) => renderMetricCell(row.rkk, row.rkk_ytd),
        },
        {
            key: 'cmr',
            header: (
                <div title="Crude Morbidity Rate" style={{ cursor: 'default' }}>
                    <div>CMR</div>
                    <div style={{ fontSize: '9px', fontWeight: 500, color: '#94a3b8', textTransform: 'none', letterSpacing: 'normal' }}>Crude Morbidity Rate</div>
                </div>
            ),
            cell: (row) => renderMetricCell(row.cmr, row.cmr_ytd),
        },
        {
            key: 'mmr',
            header: (
                <div title="Morbidity Frequency Rate" style={{ cursor: 'default' }}>
                    <div>MFR</div>
                    <div style={{ fontSize: '9px', fontWeight: 500, color: '#94a3b8', textTransform: 'none', letterSpacing: 'normal' }}>Morbidity Frequency Rate</div>
                </div>
            ),
            cell: (row) => renderMetricCell(row.mmr, row.mmr_ytd),
        },
        {
            key: 'ssr',
            header: (
                <div title="Spell Severity Rate" style={{ cursor: 'default' }}>
                    <div>SSR</div>
                    <div style={{ fontSize: '9px', fontWeight: 500, color: '#94a3b8', textTransform: 'none', letterSpacing: 'normal' }}>Spell Severity Rate</div>
                </div>
            ),
            cell: (row) => renderMetricCell(row.ssr, row.ssr_ytd),
        },
        {
            key: 'asr',
            header: (
                <div title="Absence Severity Rate" style={{ cursor: 'default' }}>
                    <div>ASR</div>
                    <div style={{ fontSize: '9px', fontWeight: 500, color: '#94a3b8', textTransform: 'none', letterSpacing: 'normal' }}>Absence Severity Rate</div>
                </div>
            ),
            cell: (row) => renderMetricCell(row.asr, row.asr_ytd),
        },
        { key: 'visible', header: 'Status', cell: (row) => <VisibleBadge visible={row.visible} /> },
        {
            key: 'actions',
            header: 'Aksi',
            headerStyle: { width: '116px', textAlign: 'center', position: 'sticky', right: 0, backgroundColor: '#f8fafc', boxShadow: '-4px 0 8px -4px rgba(15, 23, 42, 0.08)', zIndex: 2 },
            style: { width: '116px', textAlign: 'center', position: 'sticky', right: 0, backgroundColor: '#fff', boxShadow: '-4px 0 8px -4px rgba(15, 23, 42, 0.08)', zIndex: 1 },
            cell: (row) => {
                const isVisible = row.visible === 'true';
                return (
                    <div style={{ display: 'inline-flex', gap: '6px', alignItems: 'center', justifyContent: 'center' }}>
                        <button
                            type="button"
                            onClick={() => onToggleVisible(row)}
                            title={isVisible ? 'Sembunyikan' : 'Tampilkan'}
                            aria-label={isVisible ? 'Sembunyikan data' : 'Tampilkan data'}
                            style={{
                                backgroundColor: isVisible ? '#f0fdf4' : '#f8fafc',
                                border: `1px solid ${isVisible ? '#bbf7d0' : '#e2e8f0'}`,
                                cursor: 'pointer',
                                padding: '6px',
                                borderRadius: '6px',
                                color: isVisible ? '#16a34a' : '#64748b',
                                display: 'inline-flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                            }}
                        >
                            {isVisible ? <Eye size={14} /> : <EyeOff size={14} />}
                        </button>
                        <button
                            type="button"
                            onClick={() => onEdit(row)}
                            title="Edit"
                            aria-label="Edit data"
                            style={{
                                backgroundColor: '#eff6ff',
                                border: '1px solid #bfdbfe',
                                cursor: 'pointer',
                                padding: '6px',
                                borderRadius: '6px',
                                color: '#2563eb',
                                display: 'inline-flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                            }}
                        >
                            <Edit2 size={14} />
                        </button>
                        <button
                            type="button"
                            onClick={() => onDelete(row)}
                            title="Hapus"
                            aria-label="Hapus data"
                            style={{
                                backgroundColor: '#fef2f2',
                                border: '1px solid #fecaca',
                                cursor: 'pointer',
                                padding: '6px',
                                borderRadius: '6px',
                                color: '#dc2626',
                                display: 'inline-flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                            }}
                        >
                            <Trash2 size={14} />
                        </button>
                    </div>
                );
            },
        },
    ], [allSelected, selectedIds, page, limit, toggleSelectAll, toggleSelectOne, onEdit, onDelete, onToggleVisible]);

    return (
        <div style={{ backgroundColor: '#fff', borderRadius: '12px', border: '1px solid #e2e8f0', overflow: 'hidden' }}>
            <div style={{ overflowX: 'auto' }}>
                <Table>
                    <TableHeader>
                        <TableRow style={{ backgroundColor: '#f8fafc' }}>
                            {columns.map(col => <TableHead key={col.key} style={{ padding: '12px 16px', fontSize: '12px', fontWeight: 700, color: '#64748b', textTransform: 'uppercase', letterSpacing: '0.4px', whiteSpace: 'nowrap', ...(col.headerStyle ?? col.style ?? {}) }}>{col.header}</TableHead>)}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {loading ? <TableRow><TableCell colSpan={columns.length} style={{ textAlign: 'center', padding: '40px', color: '#94a3b8' }}>Memuat data…</TableCell></TableRow>
                        : error   ? <TableRow><TableCell colSpan={columns.length} style={{ textAlign: 'center', padding: '40px', color: '#ef4444' }}>{error}</TableCell></TableRow>
                        : records.length === 0 ? <TableRow><TableCell colSpan={columns.length} style={{ textAlign: 'center', padding: '40px', color: '#94a3b8' }}>Tidak ada data.</TableCell></TableRow>
                        : records.map((row, idx) => (
                            <TableRow key={row.id} style={{ borderBottom: '1px solid #f1f5f9' }}>
                                {columns.map(col => <TableCell key={col.key} style={{ padding: '12px 16px', fontSize: '13px', ...(col.style ?? {}) }}>{col.cell(row, idx)}</TableCell>)}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
            {pagination && <TablePagination pagination={pagination} onPageChange={setPage} limit={limit} onLimitChange={(val) => { setLimit(Number(val)); setPage(1); }} />}
        </div>
    );
}

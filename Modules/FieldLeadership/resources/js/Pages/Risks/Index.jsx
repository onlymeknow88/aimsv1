import React, { useState, useEffect, useMemo } from 'react';
import { Head } from '@inertiajs/react';
import { Calendar, RefreshCw, Search, ShieldAlert, SlidersHorizontal, X } from 'lucide-react';
import axios from 'axios';
import FieldLeadershipLayout from '@FLS/Layouts/FieldLeadershipLayout';
import useRisks from './Hooks/useRisks';
import { useReactTable, getCoreRowModel, getFilteredRowModel, flexRender } from '@tanstack/react-table';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/components/ui/table';
import TablePagination from '@/Components/TablePagination';
import {
    DropdownMenu, DropdownMenuTrigger, DropdownMenuContent,
    DropdownMenuCheckboxItem, DropdownMenuGroup, DropdownMenuLabel, DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';

const RISK_STATUS_CONFIG = {
    'Open':   { text: 'OPEN',   color: 'var(--accent)',  bg: 'rgba(255,140,36,0.08)' },
    'Closed': { text: 'CLOSED', color: 'var(--success)', bg: 'rgba(34,197,94,0.08)'  },
    'Overdue':{ text: 'OVERDUE',color: 'var(--danger)',  bg: 'rgba(239,68,68,0.08)'  },
};

function RisksTable({ documents, visibleColumns, loading, pagination, onPageChange, limit, onLimitChange, onEditRisk }) {
    const columns = useMemo(() => [
        {
            id: 'fl_date',
            header: 'Tgl FL',
            cell: ({ row }) => <span style={{ fontSize: '12px' }}>{row.original.fl_date ? new Date(row.original.fl_date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'}</span>,
        },
        {
            id: 'fl_number',
            header: 'Nomor FL',
            cell: ({ row }) => (
                <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--primary)' }}>
                    {row.original.fl_number || '—'}
                </span>
            ),
        },
        {
            id: 'company',
            header: 'Company',
            cell: ({ row }) => <span style={{ fontSize: '12px' }}>{row.original.company_name || '—'}</span>,
        },
        {
            id: 'risk_condition',
            header: 'Kondisi Risiko',
            cell: ({ row }) => (
                <span style={{ fontSize: '12px', fontWeight: 600, whiteSpace: 'pre-wrap', wordBreak: 'break-word' }}>
                    {row.original.risk_condition}
                </span>
            ),
        },
        {
            id: 'category',
            header: 'Kategori',
            cell: ({ row }) => <span style={{ fontSize: '12px' }}>{row.original.category_name}</span>,
        },
        {
            id: 'kta',
            header: 'KTA/TTA',
            cell: ({ row }) => {
                const ktaType = row.original.kta_type;
                const isTta = ktaType && (ktaType === 'TTA' || ktaType === 'Tindakan Tidak Aman');
                const isKta = ktaType && (ktaType === 'KTA' || ktaType === 'Kondisi Tidak Aman');
                return (
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '3px' }}>
                        {(isTta || isKta) && (
                            <span style={{
                                display: 'inline-block',
                                width: 'fit-content',
                                fontSize: '9px',
                                fontWeight: 700,
                                padding: '1px 6px',
                                borderRadius: '4px',
                                backgroundColor: isTta ? '#fee2e2' : '#ffedd5',
                                color: isTta ? '#b91c1c' : '#c2410c',
                            }}>
                                {isTta ? 'TTA' : 'KTA'}
                            </span>
                        )}
                        <span style={{ fontSize: '12px' }}>{row.original.kta_name}</span>
                    </div>
                );
            },
        },
        {
            id: 'repair_action',
            header: 'Tindakan Perbaikan',
            cell: ({ row }) => (
                <span style={{ fontSize: '12px', whiteSpace: 'pre-wrap', wordBreak: 'break-word', lineHeight: 1.4 }}>
                    {row.original.repair_action || '—'}
                </span>
            ),
        },
        {
            id: 'due_date',
            header: 'Due Date',
            cell: ({ row }) => {
                if (!row.original.due_date) return <span style={{ color: 'var(--text-muted)' }}>—</span>;
                const due  = new Date(row.original.due_date);
                const past = due < new Date() && row.original.status !== 'Closed';
                return <span style={{ fontSize: '12px', fontWeight: 600, color: past ? 'var(--danger)' : 'var(--text-primary)' }}>{due.toLocaleDateString('id-ID')}</span>;
            },
        },
        {
            id: 'supervisor',
            header: 'Supervisor',
            cell: ({ row }) => <span style={{ fontSize: '12px' }}>{row.original.supervisor || '—'}</span>,
        },
        {
            id: 'status',
            header: 'Status',
            cell: ({ row }) => {
                const isOverdue = row.original.due_date && new Date(row.original.due_date) < new Date() && row.original.status !== 'Closed';
                const statusText = isOverdue ? 'Overdue' : (row.original.status || '—');
                const cfg = isOverdue
                    ? { text: 'OVERDUE', color: '#fff', bg: '#DC2626' }
                    : (RISK_STATUS_CONFIG[statusText] ?? { text: statusText, color: '#64748b', bg: '#f1f5f9' });
                return <span style={{ fontSize: '10px', fontWeight: 700, color: cfg.color, backgroundColor: cfg.bg, padding: '3px 8px', borderRadius: '10px' }}>{cfg.text}</span>;
            },
        },
        {
            id: 'actions',
            header: 'Aksi',
            cell: ({ row }) => (
                <button
                    type="button"
                    onClick={() => onEditRisk && onEditRisk(row.original)}
                    style={{
                        padding: '4px 10px',
                        fontSize: '11px',
                        fontWeight: 600,
                        backgroundColor: 'var(--primary)',
                        color: '#fff',
                        border: 'none',
                        borderRadius: '4px',
                        cursor: 'pointer',
                    }}
                >
                    Edit
                </button>
            ),
        },
    ], [onEditRisk]);

    const columnVisibility = useMemo(() => {
        if (!visibleColumns) return {};
        return {
            fl_date:       visibleColumns['Tgl FL']             ?? true,
            fl_number:     visibleColumns['Nomor FL']           ?? true,
            company:       visibleColumns['Company']            ?? true,
            risk_condition:visibleColumns['Kondisi Risiko']     ?? true,
            category:      visibleColumns['Kategori']           ?? true,
            kta:           visibleColumns['KTA/TTA']            ?? true,
            repair_action: visibleColumns['Tindakan Perbaikan'] ?? true,
            due_date:      visibleColumns['Due Date']           ?? true,
            supervisor:    visibleColumns['Supervisor']         ?? true,
            status:        visibleColumns['Status']             ?? true,
            actions:       visibleColumns['Aksi']               ?? true,
        };
    }, [visibleColumns]);

    const table = useReactTable({
        data: documents,
        columns,
        state: { columnVisibility },
        getCoreRowModel: getCoreRowModel(),
        getFilteredRowModel: getFilteredRowModel(),
    });

    const visibleColsCount = table.getVisibleFlatColumns().length;

    return (
        <>
            <div
                role="region"
                aria-label="Daftar temuan risiko"
                tabIndex={0}
                className="table-region"
                style={{ width: '100%', overflowX: 'auto', WebkitOverflowScrolling: 'touch' }}
            >
                <Table style={{ fontSize: '12px', minWidth: '1100px' }}>
                    <TableHeader style={{ backgroundColor: 'var(--header-bg, #f8fafc)' }}>
                        {table.getHeaderGroups().map(hg => (
                            <TableRow key={hg.id}>
                                {hg.headers.map(h => (
                                    <TableHead key={h.id} style={{ fontWeight: 700, color: 'var(--text-secondary)', padding: '10px 12px' }}>
                                        {flexRender(h.column.columnDef.header, h.getContext())}
                                    </TableHead>
                                ))}
                            </TableRow>
                        ))}
                    </TableHeader>
                    <TableBody>
                        {loading ? (
                            <TableRow><TableCell colSpan={visibleColsCount} style={{ textAlign: 'center', padding: '40px', color: 'var(--text-secondary)' }}>Memuat data risk finding...</TableCell></TableRow>
                        ) : table.getRowModel().rows.length > 0 ? (
                            table.getRowModel().rows.map(row => {
                                const isOverdue = row.original.due_date && new Date(row.original.due_date) < new Date() && row.original.status !== 'Closed';
                                return (
                                    <TableRow
                                        key={row.id}
                                        style={{
                                            backgroundColor: isOverdue ? 'rgba(254,242,242,0.6)' : undefined,
                                            borderLeft: isOverdue ? '4px solid #ef4444' : undefined,
                                        }}
                                    >
                                        {row.getVisibleCells().map(cell => (
                                            <TableCell key={cell.id} style={{ padding: '10px 12px', whiteSpace: 'nowrap' }}>{flexRender(cell.column.columnDef.cell, cell.getContext())}</TableCell>
                                        ))}
                                    </TableRow>
                                );
                            })
                        ) : (
                            <TableRow><TableCell colSpan={visibleColsCount} style={{ padding: '32px', textAlign: 'center', color: 'var(--text-muted)' }}>Belum ada data risk finding.</TableCell></TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>
            <TablePagination
                pagination={pagination}
                onPageChange={onPageChange}
                limit={limit}
                onLimitChange={onLimitChange}
            />
        </>
    );
}

export default function Index({ defaultType = '' }) {
    const initialType = defaultType || (typeof window !== 'undefined' ? (new URLSearchParams(window.location.search).get('type') || '') : '');
    const { docs, loading, search, setSearch, page, setPage, limit, setLimit, pagination, columnFilters, setColumnFilters, fetchDocs } = useRisks(initialType);

    const [isMobile, setIsMobile] = useState(false);
    useEffect(() => {
        const fn = () => setIsMobile(window.innerWidth <= 768);
        fn(); window.addEventListener('resize', fn);
        return () => window.removeEventListener('resize', fn);
    }, []);

    const [editingRisk, setEditingRisk] = useState(null);
    const [editForm, setEditForm] = useState({
        status: '',
        supervisor: '',
        repair_action: '',
        due_date: '',
        type_action: '',
    });
    const [saving, setSaving] = useState(false);
    const [editError, setEditError] = useState('');

    const handleOpenEdit = (risk) => {
        setEditingRisk(risk);
        setEditForm({
            status: risk.status || 'Open',
            supervisor: risk.supervisor || '',
            repair_action: risk.repair_action || '',
            due_date: risk.due_date ? String(risk.due_date).split('T')[0] : '',
            type_action: risk.type_action || '',
        });
        setEditError('');
    };

    const handleSaveRisk = async (e) => {
        e.preventDefault();
        if (!editingRisk) return;
        setSaving(true);
        setEditError('');

        try {
            await axios.put(`/api/field-leadership/risks/${editingRisk.id}`, editForm);
            setEditingRisk(null);
            fetchDocs();
        } catch (err) {
            console.error('Update risk failed', err);
            const msg = err.response?.data?.meta?.message || err.response?.data?.message || 'Gagal menyimpan perubahan temuan risiko.';
            setEditError(msg);
        } finally {
            setSaving(false);
        }
    };

    const [visibleColumns, setVisibleColumns] = useState({
        'Tgl FL': true, 'Nomor FL': true, 'Company': true, 'Kondisi Risiko': true, 'Kategori': true,
        'KTA/TTA': true, 'Tindakan Perbaikan': true, 'Due Date': true,
        'Supervisor': true, 'Status': true, 'Aksi': true,
    });
    const toggleColumn = col => setVisibleColumns(prev => ({ ...prev, [col]: !prev[col] }));

    const btnStyle = { display: 'inline-flex', alignItems: 'center', gap: '6px', backgroundColor: '#fff', border: '1px solid var(--border-color)', borderRadius: '6px', padding: '8px 12px', fontSize: '11px', fontWeight: 600, color: 'var(--text-primary)', cursor: 'pointer' };

    return (
        <FieldLeadershipLayout>
            <Head title="Risk Finding" />

            <div style={{ marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                    <ShieldAlert size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>Risk Finding</h1>
                </div>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', margin: 0 }}>Daftar temuan risiko dari seluruh observasi Field Leadership.</p>
            </div>

            {/* Filter bar */}
            <div style={{ display: 'flex', gap: '8px', marginBottom: '16px', flexWrap: 'wrap', alignItems: 'center' }}>
                <select
                    value={columnFilters.type || ''}
                    onChange={e => setColumnFilters(prev => ({ ...prev, type: e.target.value }))}
                    style={{ padding: '7px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer' }}
                >
                    <option value="">Semua Tipe (KTA / TTA)</option>
                    <option value="KTA">KTA (Kondisi Tidak Aman)</option>
                    <option value="TTA">TTA (Tindakan Tidak Aman)</option>
                </select>

                <select value={columnFilters.status} onChange={e => setColumnFilters(prev => ({ ...prev, status: e.target.value }))}
                    style={{ padding: '7px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer' }}>
                    <option value="">Semua Status</option>
                    <option value="Open">Open</option>
                    <option value="Closed">Closed</option>
                    <option value="Overdue">Overdue</option>
                </select>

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
                        aria-label="Cari kondisi risiko, tindakan"
                        value={search}
                        onChange={e => setSearch(e.target.value)}
                        placeholder="Cari kondisi risiko, tindakan..."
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

            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                <RisksTable documents={docs} visibleColumns={visibleColumns} loading={loading} pagination={pagination}
                    onPageChange={setPage} limit={limit} onLimitChange={setLimit} onEditRisk={handleOpenEdit} />
            </div>

            {/* Modal Edit Risk */}
            {editingRisk && (
                <div style={{
                    position: 'fixed', inset: 0, zIndex: 1000,
                    backgroundColor: 'rgba(0,0,0,0.5)',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    padding: '16px',
                }}>
                    <div style={{
                        backgroundColor: '#fff', borderRadius: '12px',
                        width: '100%', maxWidth: '520px',
                        boxShadow: '0 20px 25px -5px rgba(0,0,0,0.1)',
                        overflow: 'hidden',
                    }}>
                        <div style={{
                            padding: '16px 20px', borderBottom: '1px solid var(--border-color)',
                            display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                        }}>
                            <div>
                                <h3 style={{ margin: 0, fontSize: '15px', fontWeight: 700, color: 'var(--text-primary)' }}>
                                    Update Temuan Risiko
                                </h3>
                                <p style={{ margin: '2px 0 0 0', fontSize: '11px', color: 'var(--text-secondary)' }}>
                                    {editingRisk.risk_condition}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setEditingRisk(null)}
                                style={{ background: 'none', border: 'none', cursor: 'pointer', color: 'var(--text-muted)' }}
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <form onSubmit={handleSaveRisk} style={{ padding: '20px' }}>
                            {editError && (
                                <div style={{
                                    backgroundColor: '#fee2e2', color: '#991b1b',
                                    padding: '10px 14px', borderRadius: '6px', fontSize: '12px',
                                    marginBottom: '16px',
                                }}>
                                    {editError}
                                </div>
                            )}

                            <div style={{ marginBottom: '14px' }}>
                                <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: 'var(--text-secondary)', marginBottom: '4px' }}>
                                    Status Temuan
                                </label>
                                <select
                                    value={editForm.status}
                                    onChange={e => setEditForm(p => ({ ...p, status: e.target.value }))}
                                    style={{
                                        width: '100%', padding: '8px 12px', borderRadius: '6px',
                                        border: '1px solid var(--border-color)', fontSize: '12px',
                                    }}
                                >
                                    <option value="Open">Open</option>
                                    <option value="Closed">Closed</option>
                                    <option value="Overdue">Overdue</option>
                                </select>
                            </div>

                            <div style={{ marginBottom: '14px' }}>
                                <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: 'var(--text-secondary)', marginBottom: '4px' }}>
                                    Supervisor PIC
                                </label>
                                <input
                                    type="text"
                                    value={editForm.supervisor}
                                    onChange={e => setEditForm(p => ({ ...p, supervisor: e.target.value }))}
                                    placeholder="Nama supervisor penanggung jawab..."
                                    style={{
                                        width: '100%', padding: '8px 12px', borderRadius: '6px',
                                        border: '1px solid var(--border-color)', fontSize: '12px',
                                        boxSizing: 'border-box',
                                    }}
                                />
                            </div>

                            <div style={{ marginBottom: '14px' }}>
                                <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: 'var(--text-secondary)', marginBottom: '4px' }}>
                                    Tindakan Perbaikan (Corrective Action)
                                </label>
                                <textarea
                                    value={editForm.repair_action}
                                    onChange={e => setEditForm(p => ({ ...p, repair_action: e.target.value }))}
                                    rows={3}
                                    placeholder="Rincian tindakan perbaikan..."
                                    style={{
                                        width: '100%', padding: '8px 12px', borderRadius: '6px',
                                        border: '1px solid var(--border-color)', fontSize: '12px',
                                        boxSizing: 'border-box',
                                    }}
                                />
                            </div>

                            <div style={{ marginBottom: '20px' }}>
                                <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: 'var(--text-secondary)', marginBottom: '4px' }}>
                                    Due Date (Jatuh Tempo Perbaikan)
                                </label>
                                <input
                                    type="date"
                                    value={editForm.due_date}
                                    onChange={e => setEditForm(p => ({ ...p, due_date: e.target.value }))}
                                    style={{
                                        width: '100%', padding: '8px 12px', borderRadius: '6px',
                                        border: '1px solid var(--border-color)', fontSize: '12px',
                                        boxSizing: 'border-box',
                                    }}
                                />
                            </div>

                            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px' }}>
                                <button
                                    type="button"
                                    onClick={() => setEditingRisk(null)}
                                    style={{
                                        padding: '8px 16px', borderRadius: '6px',
                                        border: '1px solid var(--border-color)', backgroundColor: '#fff',
                                        fontSize: '12px', fontWeight: 600, cursor: 'pointer',
                                    }}
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={saving}
                                    style={{
                                        padding: '8px 18px', borderRadius: '6px',
                                        border: 'none', backgroundColor: 'var(--primary)',
                                        color: '#fff', fontSize: '12px', fontWeight: 600,
                                        cursor: saving ? 'not-allowed' : 'pointer',
                                    }}
                                >
                                    {saving ? 'Menyimpan...' : 'Simpan Perubahan'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </FieldLeadershipLayout>
    );
}

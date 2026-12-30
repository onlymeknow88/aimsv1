import React, { useMemo } from 'react';
import {
    useReactTable,
    getCoreRowModel,
    getExpandedRowModel,
    flexRender,
} from '@tanstack/react-table';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import TablePagination from '@/Components/TablePagination';
import {
    Loader2,
    ChevronRight,
    ChevronDown,
    Building2,
    Briefcase,
    Hash,
    Layers,
    AlertCircle,
} from 'lucide-react';
import RealisasiExpandedRow from './RealisasiExpandedRow';

const getAchBadge = (pct) => {
    if (pct === null || pct === undefined) {
        return {
            bg: '#f8fafc',
            color: '#94a3b8',
            border: '#e2e8f0',
            label: '-',
        };
    }
    if (pct >= 100) {
        return {
            bg: '#ecfdf5',
            color: '#059669',
            border: '#a7f3d0',
            label: `${pct}%`,
        };
    }
    if (pct >= 75) {
        return {
            bg: '#fffbeb',
            color: '#d97706',
            border: '#fde68a',
            label: `${pct}%`,
        };
    }
    return {
        bg: '#fef2f2',
        color: '#dc2626',
        border: '#fecaca',
        label: `${pct}%`,
    };
};

const getGradeBadge = (code) => {
    switch (code) {
        case 'dept_head':
            return { label: 'Dept Head', bg: '#f8fafc', color: '#334155', border: '#cbd5e1' };
        case 'section_head':
            return { label: 'Section Head', bg: '#f5f3ff', color: '#6d28d9', border: '#ddd6fe' };
        case 'foreman_supervisor':
            return { label: 'Foreman & SPV', bg: '#eff6ff', color: '#1e40af', border: '#bfdbfe' };
        default:
            return { label: 'Non Staff', bg: '#ecfdf5', color: '#065f46', border: '#a7f3d0' };
    }
};

export default function RealisasiTable({
    data = [],
    loading = false,
    visibleWeeks = [],
    page = 1,
    limit = 25,
    pagination,
    onPageChange,
    onLimitChange,
    expandedRows = {},
    toggleRowExpanded,
    isCellLocked,
    getCellValue,
    handleCellChange,
    handleCellBlur,
    savingCell,
    savedCell,
    currentIsoWeek,
    currentYear,
    year,
}) {
    // Definisi Kolom TanStack Table Baris Utama Personil
    const columns = useMemo(() => {
        return [
            {
                id: 'expander',
                header: '',
                cell: ({ row }) => {
                    const empId = row.original.employee_id;
                    const isExpanded = expandedRows[empId] ?? false;
                    const progCount = row.original.programs?.length || 0;

                    return (
                        <button
                            type="button"
                            onClick={(e) => {
                                e.stopPropagation();
                                toggleRowExpanded && toggleRowExpanded(empId);
                            }}
                            title={isExpanded ? 'Tutup rincian program K3' : `Buka rincian (${progCount} program K3)`}
                            style={{
                                border: 'none',
                                background: isExpanded ? 'rgba(21, 59, 115, 0.1)' : 'transparent',
                                cursor: 'pointer',
                                padding: '4px',
                                borderRadius: '4px',
                                display: 'inline-flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: isExpanded ? 'var(--primary, #153B73)' : '#64748b',
                                transition: 'all 0.15s ease',
                            }}
                        >
                            {isExpanded ? <ChevronDown size={15} /> : <ChevronRight size={15} />}
                        </button>
                    );
                },
            },
            {
                id: 'no',
                header: () => <span style={{ textAlign: 'center', display: 'block', width: '28px' }}>No</span>,
                cell: ({ row }) => (
                    <span style={{ fontSize: '11px', color: '#64748b', fontWeight: 600, textAlign: 'center', display: 'block' }}>
                        {(page - 1) * limit + row.index + 1}
                    </span>
                ),
            },
            {
                id: 'employee_info',
                header: 'Personil & NIK',
                cell: ({ row }) => {
                    const emp = row.original;
                    const empId = emp.employee_id;
                    const isExpanded = expandedRows[empId] ?? false;

                    return (
                        <div
                            onClick={() => toggleRowExpanded && toggleRowExpanded(empId)}
                            style={{ display: 'flex', flexDirection: 'column', gap: '2px', cursor: 'pointer', minWidth: '180px' }}
                            title="Klik untuk membuka / menutup rincian program K3"
                        >
                            <span style={{
                                fontWeight: 700,
                                fontSize: '12px',
                                color: isExpanded ? 'var(--primary, #153B73)' : '#1e293b',
                            }}>
                                {emp.name || '-'}
                            </span>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '10.5px', color: '#64748b' }}>
                                <Hash size={10} style={{ color: '#94a3b8' }} />
                                <span>{emp.employee_number || '-'}</span>
                            </div>
                        </div>
                    );
                },
            },
            {
                id: 'department',
                header: 'Departemen',
                cell: ({ row }) => {
                    const dept = row.original.department_name || '-';
                    return (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '5px', minWidth: '130px' }}>
                            <Building2 size={11} style={{ color: '#94a3b8', flexShrink: 0 }} />
                            <span style={{ fontSize: '11px', color: '#475569', fontWeight: 500 }}>
                                {dept}
                            </span>
                        </div>
                    );
                },
            },
            {
                id: 'position',
                header: 'Jabatan & Grade',
                cell: ({ row }) => {
                    const emp = row.original;
                    const gBadge = getGradeBadge(emp.grade_code);

                    return (
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '3px', minWidth: '140px' }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                                <Briefcase size={10} style={{ color: '#94a3b8', flexShrink: 0 }} />
                                <span style={{ fontSize: '11px', color: '#334155', fontWeight: 600 }}>
                                    {emp.position || '-'}
                                </span>
                            </div>
                            <span style={{
                                display: 'inline-block',
                                alignSelf: 'flex-start',
                                padding: '1px 6px',
                                borderRadius: '4px',
                                fontSize: '9.5px',
                                fontWeight: 700,
                                backgroundColor: gBadge.bg,
                                color: gBadge.color,
                                border: `1px solid ${gBadge.border}`,
                            }}>
                                {gBadge.label}
                            </span>
                        </div>
                    );
                },
            },
            {
                id: 'target_monthly_total',
                header: () => (
                    <div style={{ textAlign: 'center', lineHeight: '1.2' }} title="Target total ekuivalen bulanan teragregasi dari seluruh program K3">
                        <span style={{ display: 'block', fontSize: '11px' }}>Target Total</span>
                        <span style={{ display: 'block', fontSize: '9.5px', color: '#64748b', fontWeight: 500 }}>Eq. Bulanan</span>
                    </div>
                ),
                cell: ({ row }) => {
                    const tgt = row.original.target_monthly_total;
                    return (
                        <div style={{ textAlign: 'center' }}>
                            <span style={{
                                display: 'inline-block',
                                padding: '2px 8px',
                                borderRadius: '4px',
                                fontSize: '11.5px',
                                fontWeight: 800,
                                backgroundColor: tgt > 0 ? '#eff6ff' : '#f8fafc',
                                color: tgt > 0 ? '#1d4ed8' : '#94a3b8',
                                border: tgt > 0 ? '1px solid #bfdbfe' : '1px solid #e2e8f0',
                            }}>
                                {tgt || 0}
                            </span>
                        </div>
                    );
                },
            },
            {
                id: 'programs_count',
                header: () => (
                    <div style={{ textAlign: 'center', lineHeight: '1.2' }}>
                        <span style={{ display: 'block', fontSize: '11px' }}>Program K3</span>
                        <span style={{ display: 'block', fontSize: '9.5px', color: '#64748b', fontWeight: 500 }}>Diwajibkan</span>
                    </div>
                ),
                cell: ({ row }) => {
                    const count = row.original.programs?.length || 0;
                    return (
                        <div style={{ textAlign: 'center' }}>
                            <span style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '4px',
                                padding: '2px 8px',
                                borderRadius: '12px',
                                fontSize: '11px',
                                fontWeight: 700,
                                backgroundColor: '#f1f5f9',
                                color: '#475569',
                            }}>
                                <Layers size={11} />
                                {count} Prog
                            </span>
                        </div>
                    );
                },
            },
            {
                id: 'ytd_total',
                header: () => (
                    <div style={{ textAlign: 'center', lineHeight: '1.2' }}>
                        <span style={{ display: 'block', fontSize: '11px', fontWeight: 700, color: '#1e293b' }}>Total YTD</span>
                        <span style={{ display: 'block', fontSize: '9.5px', color: '#64748b' }}>Realisasi</span>
                    </div>
                ),
                cell: ({ row }) => {
                    const total = row.original.ytd_total || 0;
                    return (
                        <div style={{ textAlign: 'center' }}>
                            <span style={{
                                display: 'inline-block',
                                padding: '2px 8px',
                                borderRadius: '4px',
                                fontSize: '11.5px',
                                fontWeight: 800,
                                backgroundColor: '#f8fafc',
                                color: '#0f172a',
                                border: '1px solid #cbd5e1',
                            }}>
                                {total}
                            </span>
                        </div>
                    );
                },
            },
            {
                id: 'achievement',
                header: () => (
                    <div style={{ textAlign: 'center', lineHeight: '1.2' }}>
                        <span style={{ display: 'block', fontSize: '11px', fontWeight: 700, color: '#1e293b' }}>% Capaian</span>
                        <span style={{ display: 'block', fontSize: '9.5px', color: '#64748b' }}>YTD Target</span>
                    </div>
                ),
                cell: ({ row }) => {
                    const ach = row.original.achievement;
                    const badge = getAchBadge(ach);
                    return (
                        <div style={{ textAlign: 'center' }}>
                            <span
                                style={{
                                    display: 'inline-block',
                                    padding: '2px 8px',
                                    borderRadius: '12px',
                                    fontSize: '10.5px',
                                    fontWeight: 700,
                                    backgroundColor: badge.bg,
                                    color: badge.color,
                                    border: `1px solid ${badge.border}`,
                                    whiteSpace: 'nowrap',
                                }}
                                title={ach !== null ? `${ach}% terhadap akumulasi target YTD` : 'Target bulanan belum disetel'}
                            >
                                {badge.label}
                            </span>
                        </div>
                    );
                },
            },
        ];
    }, [page, limit, expandedRows, toggleRowExpanded]);

    // Instansiasi TanStack Table
    const table = useReactTable({
        data,
        columns,
        getCoreRowModel: getCoreRowModel(),
    });

    return (
        <div style={{
            backgroundColor: 'var(--card-bg, #fff)',
            border: '1px solid var(--border-color, #E7ECF3)',
            borderRadius: '8px',
            boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
            overflow: 'hidden',
        }}>
            {/* Header Info Tabel */}
            <div style={{
                padding: '12px 18px',
                borderBottom: '1px solid var(--border-color, #E7ECF3)',
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                backgroundColor: 'rgba(248, 250, 252, 0.6)',
                flexWrap: 'wrap',
                gap: '8px',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <span style={{ fontSize: '13px', fontWeight: 700, color: '#1e293b' }}>
                        Matriks Realisasi Program K3 per Personil
                    </span>
                    <span style={{
                        fontSize: '11px',
                        padding: '1px 8px',
                        borderRadius: '12px',
                        backgroundColor: '#eff6ff',
                        color: '#1d4ed8',
                        fontWeight: 600,
                    }}>
                        Tahun {year}
                    </span>
                </div>

                <div style={{ fontSize: '11px', color: '#64748b' }}>
                    Klik tanda panah atau nama personil untuk membuka rincian program K3 dan pengisian nilai per minggu.
                </div>
            </div>

            {/* Scrollable Container Tabel */}
            <div style={{ width: '100%', overflowX: 'auto', WebkitOverflowScrolling: 'touch', maxHeight: '720px' }}>
                <Table>
                    <TableHeader style={{ position: 'sticky', top: 0, zIndex: 10, backgroundColor: '#f8fafc' }}>
                        {table.getHeaderGroups().map((headerGroup) => (
                            <TableRow key={headerGroup.id}>
                                {headerGroup.headers.map((header) => (
                                    <TableHead
                                        key={header.id}
                                        style={{
                                            fontSize: '11px',
                                            fontWeight: 700,
                                            color: '#334155',
                                            padding: header.id === 'expander' ? '9px 2px' : '9px 10px',
                                            whiteSpace: 'nowrap',
                                            borderRight: '1px solid #e2e8f0',
                                            textAlign: header.id === 'expander' ? 'center' : undefined,
                                            width: header.id === 'expander' ? '32px' : undefined,
                                        }}
                                    >
                                        {header.isPlaceholder
                                            ? null
                                            : flexRender(header.column.columnDef.header, header.getContext())}
                                    </TableHead>
                                ))}
                            </TableRow>
                        ))}
                    </TableHeader>

                    <TableBody>
                        {loading ? (
                            <TableRow>
                                <TableCell
                                    colSpan={columns.length}
                                    style={{ textAlign: 'center', padding: '60px 0', color: '#64748b' }}
                                >
                                    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '8px' }}>
                                        <Loader2 size={24} className="animate-spin" style={{ color: 'var(--primary, #153B73)' }} />
                                        <span style={{ fontSize: '12px', fontWeight: 600 }}>Memuat matriks realisasi SAP...</span>
                                    </div>
                                </TableCell>
                            </TableRow>
                        ) : data.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={columns.length}
                                    style={{ textAlign: 'center', padding: '60px 0', color: '#94a3b8' }}
                                >
                                    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '6px' }}>
                                        <AlertCircle size={28} style={{ color: '#cbd5e1' }} />
                                        <span style={{ fontSize: '13px', fontWeight: 600, color: '#64748b' }}>
                                            Tidak ada personil bertarget SAP yang sesuai filter.
                                        </span>
                                        <span style={{ fontSize: '11px', color: '#94a3b8' }}>
                                            Karyawan tanpa target SAP disembunyikan otomatis. Sesuaikan filter departemen atau pencarian.
                                        </span>
                                    </div>
                                </TableCell>
                            </TableRow>
                        ) : (
                            table.getRowModel().rows.map((row) => {
                                const emp = row.original;
                                const isExpanded = expandedRows[emp.employee_id] ?? false;

                                return (
                                    <React.Fragment key={row.id}>
                                        <TableRow
                                            style={{
                                                borderBottom: isExpanded ? 'none' : '1px solid #f1f5f9',
                                                backgroundColor: isExpanded ? 'rgba(21, 59, 115, 0.02)' : '#ffffff',
                                                cursor: 'pointer',
                                                transition: 'background-color 0.1s ease',
                                            }}
                                            onClick={() => toggleRowExpanded && toggleRowExpanded(emp.employee_id)}
                                            className="hover:bg-slate-50/80"
                                        >
                                            {row.getVisibleCells().map((cell) => (
                                                <TableCell
                                                    key={cell.id}
                                                    style={{
                                                        padding: cell.column.id === 'expander' ? '8px 2px' : '8px 10px',
                                                        fontSize: '11px',
                                                        borderRight: '1px solid #f1f5f9',
                                                        textAlign: cell.column.id === 'expander' ? 'center' : undefined,
                                                    }}
                                                >
                                                    {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                                </TableCell>
                                            ))}
                                        </TableRow>

                                        {/* Baris Collapse / Sub-Rows Program K3 */}
                                        {isExpanded && (
                                            <TableRow style={{ borderBottom: '2px solid #cbd5e1' }}>
                                                <TableCell
                                                    colSpan={columns.length}
                                                    style={{ padding: 0, maxWidth: 0, backgroundColor: '#f8fafc' }}
                                                >
                                                    <RealisasiExpandedRow
                                                        employee={emp}
                                                        visibleWeeks={visibleWeeks}
                                                        isCellLocked={isCellLocked}
                                                        getCellValue={getCellValue}
                                                        handleCellChange={handleCellChange}
                                                        handleCellBlur={handleCellBlur}
                                                        savingCell={savingCell}
                                                        savedCell={savedCell}
                                                        currentIsoWeek={currentIsoWeek}
                                                        currentYear={currentYear}
                                                        year={year}
                                                    />
                                                </TableCell>
                                            </TableRow>
                                        )}
                                    </React.Fragment>
                                );
                            })
                        )}
                    </TableBody>
                </Table>
            </div>

            {/* Pagination Controls */}
            {pagination && pagination.total > 0 && (
                <div style={{
                    padding: '12px 18px',
                    borderTop: '1px solid var(--border-color, #E7ECF3)',
                    backgroundColor: '#ffffff',
                }}>
                    <TablePagination
                        currentPage={pagination.current_page || page}
                        totalPages={pagination.last_page || 1}
                        totalItems={pagination.total || 0}
                        itemsPerPage={pagination.per_page || limit}
                        onPageChange={onPageChange}
                        onLimitChange={onLimitChange}
                    />
                </div>
            )}
        </div>
    );
}

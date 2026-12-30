import React, { useMemo, useState } from 'react';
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
import { ChevronDown, ChevronRight } from 'lucide-react';
import SapExpandedProgramsRow from './SapExpandedProgramsRow';

const MONTH_NAMES = [
    { key: 'january', short: 'Jan' },
    { key: 'february', short: 'Feb' },
    { key: 'march', short: 'Mar' },
    { key: 'april', short: 'Apr' },
    { key: 'may', short: 'Mei' },
    { key: 'june', short: 'Jun' },
    { key: 'july', short: 'Jul' },
    { key: 'august', short: 'Agu' },
    { key: 'september', short: 'Sep' },
    { key: 'october', short: 'Okt' },
    { key: 'november', short: 'Nov' },
    { key: 'december', short: 'Des' },
];

const getAchBadge = (pct) => {
    // null/undefined = belum ada target, bukan "gagal". Tanpa cabang ini,
    // null akan lolos ke cabang terakhir dan dilabeli "Below" (merah).
    if (pct === null || pct === undefined) {
        return {
            bg: '#f8fafc',
            color: '#94a3b8',
            border: '#e2e8f0',
            label: 'Belum diukur',
        };
    }
    if (pct >= 100) {
        return {
            bg: '#ecfdf5',
            color: '#059669',
            border: '#a7f3d0',
            label: 'Achieved',
        };
    }
    if (pct >= 75) {
        return {
            bg: '#fffbeb',
            color: '#d97706',
            border: '#fde68a',
            label: 'On Track',
        };
    }
    return {
        bg: '#fef2f2',
        color: '#dc2626',
        border: '#fecaca',
        label: 'Below',
    };
};

export default function SapMatrixTable({
    data = [],
    loading = false,
    activeMonthKeys = [],
    page = 1,
    limit = 15,
    pagination,
    onPageChange,
    onLimitChange,
    isMatrixView = true,
    onEditTarget,
    year = new Date().getFullYear(),
    startWeek = 1,
    endWeek = 52,
}) {
    const isYtd = activeMonthKeys.length > 0 && activeMonthKeys.length < 12;
    const [expanded, setExpanded] = useState({});

    const columns = useMemo(() => {
        const cols = [
            {
                id: 'expander',
                header: '',
                cell: ({ row }) => {
                    const isExpanded = row.getIsExpanded();
                    const programsCount = row.original.programs?.length || 0;
                    return (
                        <button
                            type="button"
                            onClick={(e) => {
                                e.stopPropagation();
                                row.toggleExpanded();
                            }}
                            title={isExpanded ? 'Tutup rincian' : `Buka rincian (${programsCount} program K3 & weeks continue)`}
                            style={{
                                border: 'none',
                                background: isExpanded ? 'rgba(21, 59, 115, 0.1)' : 'transparent',
                                cursor: 'pointer',
                                padding: '3px 4px',
                                borderRadius: '4px',
                                display: 'inline-flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: isExpanded ? 'var(--primary, #153B73)' : '#64748b',
                                transition: 'all 0.15s ease',
                            }}
                        >
                            {isExpanded ? <ChevronDown size={14} /> : <ChevronRight size={14} />}
                        </button>
                    );
                },
            },
            {
                id: 'no',
                header: 'No',
                cell: ({ row }) => (
                    <span style={{ color: 'var(--text-secondary, #64748b)', fontSize: '12px' }}>
                        {(page - 1) * limit + row.index + 1}
                    </span>
                ),
            },
            {
                accessorKey: 'name',
                header: 'Personil',
                cell: ({ row }) => (
                    <div
                        onClick={() => row.toggleExpanded()}
                        style={{ padding: '2px 0', cursor: 'pointer' }}
                        title="Klik untuk membuka/menutup rincian program K3 & weeks continue"
                    >
                        <div style={{
                            fontWeight: 600,
                            color: row.getIsExpanded() ? 'var(--primary, #153B73)' : 'var(--text-primary, #0f172a)',
                            fontSize: '12px',
                            lineHeight: 1.3,
                        }}>
                            {row.original.name}
                        </div>
                        <div style={{ fontSize: '11px', color: 'var(--text-muted, #94a3b8)', marginTop: '2px' }}>
                            NIK: {row.original.employee_number || '—'}
                        </div>
                    </div>
                ),
            },
            {
                accessorKey: 'department_name',
                header: 'Departemen',
                cell: ({ row }) => (
                    <span style={{ color: '#334155', fontSize: '12px' }}>
                        {row.original.department_name}
                    </span>
                ),
            },
            {
                accessorKey: 'position',
                header: 'Jabatan',
                cell: ({ row }) => (
                    <div style={{ padding: '2px 0' }}>
                        <div style={{ color: '#334155', fontSize: '12px', fontWeight: 500 }}>
                            {row.original.position}
                        </div>
                        {row.original.grade && (
                            <span style={{
                                fontSize: '10px',
                                backgroundColor: '#f1f5f9',
                                color: '#475569',
                                padding: '1px 5px',
                                borderRadius: '4px',
                                fontWeight: 600,
                                display: 'inline-block',
                                marginTop: '2px',
                                border: '1px solid #e2e8f0',
                            }}>
                                {row.original.grade}
                            </span>
                        )}
                    </div>
                ),
            },
        ];

        // Monthly Matrix Columns
        if (isMatrixView) {
            MONTH_NAMES.forEach((m) => {
                const isActive = !isYtd || activeMonthKeys.includes(m.key);
                cols.push({
                    id: m.key,
                    header: m.short,
                    cell: ({ row }) => {
                        const val = row.original.actual?.[m.key] || 0;
                        if (!isActive) {
                            return (
                                <div
                                    title={`${m.short} di luar rentang minggu (cut-off)`}
                                    style={{
                                        textAlign: 'center',
                                        fontSize: '11px',
                                        padding: '2px 0',
                                        color: '#cbd5e1',
                                        backgroundColor: 'rgba(241, 245, 249, 0.45)',
                                        borderRadius: '4px',
                                    }}
                                >
                                    —
                                </div>
                            );
                        }
                        return (
                            <div
                                style={{
                                    textAlign: 'center',
                                    fontSize: '12px',
                                    padding: '2px 0',
                                    fontWeight: val > 0 ? 700 : 400,
                                    color: val > 0 ? '#059669' : '#cbd5e1',
                                    backgroundColor: val > 0 ? 'rgba(16, 185, 129, 0.06)' : 'transparent',
                                    borderRadius: '4px',
                                }}
                            >
                                {val > 0 ? val : '·'}
                            </div>
                        );
                    },
                });
            });
        }

        cols.push(
            {
                id: 'actual_total',
                header: isYtd ? 'Aktual YTD' : 'Aktual',
                cell: ({ row }) => (
                    <div style={{ textAlign: 'center' }}>
                        <span
                            style={{
                                fontWeight: 800,
                                fontSize: '12px',
                                color: row.original.actual?.total > 0 ? '#059669' : '#64748b',
                            }}
                        >
                            {row.original.actual?.total || 0}
                        </span>
                    </div>
                ),
            },
            {
                id: 'achievement',
                header: '% Capaian',
                cell: ({ row }) => {
                    const pct = row.original.achievement;

                    if (pct === null || pct === undefined) {
                        return (
                            <div style={{ textAlign: 'center' }}>
                                <span
                                    title="Belum ada target, jadi capaian tidak dihitung"
                                    style={{ fontSize: '11px', fontWeight: 700, color: '#cbd5e1' }}
                                >
                                    —
                                </span>
                            </div>
                        );
                    }

                    const badge = getAchBadge(pct);
                    return (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px', minWidth: '100px' }}>
                            <div style={{ flex: 1, backgroundColor: '#f1f5f9', height: '5px', borderRadius: '3px', overflow: 'hidden' }}>
                                <div
                                    style={{
                                        width: `${Math.min(pct, 100)}%`,
                                        height: '100%',
                                        backgroundColor: badge.color,
                                        borderRadius: '3px',
                                    }}
                                />
                            </div>
                            <span style={{ fontSize: '11px', fontWeight: 700, color: badge.color, minWidth: '34px', textAlign: 'right' }}>
                                {pct}%
                            </span>
                        </div>
                    );
                },
            },
            {
                id: 'status',
                header: 'Status',
                cell: ({ row }) => {
                    const pct = row.original.achievement;

                    if (pct === null || pct === undefined) {
                        return (
                            <div style={{ textAlign: 'center' }}>
                                <span
                                    title="Belum ada target"
                                    style={{
                                        display: 'inline-block',
                                        padding: '2px 8px',
                                        borderRadius: '4px',
                                        fontSize: '10px',
                                        fontWeight: 700,
                                        backgroundColor: '#f8fafc',
                                        color: '#cbd5e1',
                                        border: '1px solid #e2e8f0',
                                    }}
                                >
                                    Belum diukur
                                </span>
                            </div>
                        );
                    }

                    const badge = getAchBadge(pct);
                    return (
                        <div style={{ textAlign: 'center' }}>
                            <span
                                style={{
                                    display: 'inline-block',
                                    padding: '2px 8px',
                                    borderRadius: '4px',
                                    fontSize: '10px',
                                    fontWeight: 700,
                                    backgroundColor: badge.bg,
                                    color: badge.color,
                                    border: `1px solid ${badge.border}`,
                                }}
                            >
                                {badge.label}
                            </span>
                        </div>
                    );
                }
            }
        );

        return cols;
    }, [isMatrixView, page, limit, onEditTarget, isYtd, activeMonthKeys]);

    const table = useReactTable({
        data,
        columns,
        state: {
            expanded,
        },
        onExpandedChange: setExpanded,
        getCoreRowModel: getCoreRowModel(),
        getExpandedRowModel: getExpandedRowModel(),
    });

    return (
        <div style={{
            backgroundColor: 'var(--card-bg, #fff)',
            border: '1px solid var(--border-color, #E7ECF3)',
            borderRadius: '8px',
            boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
            overflow: 'hidden',
        }}>
            {/* Header Legend Bar */}
            <div style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                flexWrap: 'wrap',
                gap: '12px',
                padding: '10px 16px',
                backgroundColor: 'var(--header-bg, #f8fafc)',
                borderBottom: '1px solid var(--border-color, #E7ECF3)',
                fontSize: '11px',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
                    <span style={{ fontWeight: 700, color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.04em' }}>
                        Matriks Bulanan SAP:
                    </span>
                    <span style={{ color: 'var(--text-muted, #64748b)' }}>
                        Menampilkan realisasi bulanan per personil (Jan–Des).
                    </span>
                </div>
                <span style={{ color: 'var(--primary, #153B73)', fontWeight: 600 }}>
                    * Klik baris personil untuk melihat rincian program K3 (PTO, HR, TTT, JSA, OSPEK) & Weeks Continue
                </span>
            </div>

            {/* Table Area */}
            <div style={{ width: '100%', overflowX: 'auto', WebkitOverflowScrolling: 'touch' }}>
                <Table style={{ fontSize: '12px', minWidth: isMatrixView ? '980px' : '720px', borderCollapse: 'collapse' }}>
                    <TableHeader style={{ backgroundColor: 'var(--header-bg, #f8fafc)' }}>
                        {table.getHeaderGroups().map((headerGroup) => (
                            <TableRow key={headerGroup.id} style={{ borderBottom: '1px solid var(--border-color, #E7ECF3)' }}>
                                {headerGroup.headers.map((header) => {
                                    const id = header.id;
                                    let thStyle = {
                                        padding: '10px 10px',
                                        fontWeight: 700,
                                        fontSize: '11px',
                                        color: 'var(--text-secondary, #64748b)',
                                        textTransform: 'uppercase',
                                        letterSpacing: '0.03em',
                                        whiteSpace: 'nowrap',
                                    };

                                    if (id === 'expander') thStyle = { ...thStyle, textAlign: 'center', width: '28px', padding: '10px 2px' };
                                    else if (id === 'no') thStyle = { ...thStyle, textAlign: 'center', width: '46px' };
                                    else if (MONTH_NAMES.some((m) => m.key === id)) {
                                        thStyle = { ...thStyle, textAlign: 'center', width: '42px', padding: '10px 2px' };
                                    } else if (id === 'actual_total') {
                                        thStyle = { ...thStyle, textAlign: 'center', width: '70px' };
                                    } else if (id === 'achievement') {
                                        thStyle = { ...thStyle, textAlign: 'center', minWidth: '120px' };
                                    } else if (id === 'status') {
                                        thStyle = { ...thStyle, textAlign: 'center', width: '88px' };
                                    }

                                    return (
                                        <TableHead key={header.id} style={thStyle}>
                                            {flexRender(
                                                header.column.columnDef.header,
                                                header.getContext()
                                            )}
                                        </TableHead>
                                    );
                                })}
                            </TableRow>
                        ))}
                    </TableHeader>
                    <TableBody>
                        {loading ? (
                            <TableRow>
                                <TableCell
                                    colSpan={columns.length}
                                    style={{ padding: '48px', textAlign: 'center', color: 'var(--text-secondary, #64748b)' }}
                                >
                                    Memuat data matriks SAP...
                                </TableCell>
                            </TableRow>
                        ) : data.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={columns.length}
                                    style={{ padding: '48px', textAlign: 'center', color: 'var(--text-secondary, #64748b)' }}
                                >
                                    Tidak ada data personil yang sesuai dengan kriteria filter.
                                </TableCell>
                            </TableRow>
                        ) : (
                            table.getRowModel().rows.map((row) => (
                                <React.Fragment key={row.id}>
                                    <TableRow
                                        style={{
                                            borderBottom: row.getIsExpanded() ? 'none' : '1px solid var(--border-color, #f1f5f9)',
                                            backgroundColor: row.getIsExpanded() ? 'rgba(21, 59, 115, 0.04)' : undefined,
                                        }}
                                        className="hover:bg-slate-50 transition-colors"
                                    >
                                        {row.getVisibleCells().map((cell) => {
                                            const id = cell.column.id;
                                            let tdStyle = { padding: '8px 10px', verticalAlign: 'middle' };

                                            if (id === 'expander') tdStyle = { ...tdStyle, textAlign: 'center', padding: '8px 2px' };
                                            else if (id === 'no') tdStyle = { ...tdStyle, textAlign: 'center' };
                                            else if (MONTH_NAMES.some((m) => m.key === id)) {
                                                tdStyle = { ...tdStyle, padding: '8px 2px', textAlign: 'center' };
                                            }

                                            return (
                                                <TableCell key={cell.id} style={tdStyle}>
                                                    {flexRender(
                                                        cell.column.columnDef.cell,
                                                        cell.getContext()
                                                    )}
                                                </TableCell>
                                            );
                                        })}
                                    </TableRow>
                                    {row.getIsExpanded() && (
                                        <TableRow key={`${row.id}-expanded`} style={{ borderBottom: '2px solid #cbd5e1' }}>
                                            <TableCell colSpan={columns.length} style={{ padding: 0, maxWidth: 0 }}>
                                                <SapExpandedProgramsRow
                                                    employee={row.original}
                                                    year={year}
                                                    activeMonthKeys={activeMonthKeys}
                                                    startWeek={startWeek}
                                                    endWeek={endWeek}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    )}
                                </React.Fragment>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>

            {/* Standard Pagination */}
            <TablePagination
                pagination={pagination}
                onPageChange={onPageChange}
                limit={limit}
                onLimitChange={onLimitChange}
            />
        </div>
    );
}

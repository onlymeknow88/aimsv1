import React, { useMemo } from 'react';
import { Eye } from 'lucide-react';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { flexRender, getCoreRowModel, useReactTable } from '@tanstack/react-table';

// FIX-018: target sentuh minimal 36px agar mudah diklik di semua ukuran layar.
const iconBtn = (r, g, b, bg, fg) => ({
    width: 36, height: 36, minWidth: 36,
    alignItems: 'center', justifyContent: 'center',
    borderRadius: '8px', display: 'inline-flex',
    backgroundColor: bg, color: fg, border: 'none', cursor: 'pointer', textDecoration: 'none',
});

const PICA_STATUS_COLORS = {
    'Open':    { color: '#FF8C24', bg: 'rgba(255,140,36,0.08)' },
    'Closed':  { color: '#2FBF71', bg: 'rgba(47,191,113,0.08)' },
    'Overdue': { color: '#ef4444', bg: 'rgba(239,68,68,0.08)' },
};

function PicaStatusBadge({ status }) {
    const s = PICA_STATUS_COLORS[status] ?? { color: '#64748b', bg: 'rgba(100,116,139,0.1)' };
    return (
        <span style={{ color: s.color, backgroundColor: s.bg, padding: '3px 10px', borderRadius: '20px', fontSize: '11px', fontWeight: 600 }}>
            {status ?? '-'}
        </span>
    );
}

export default function PicaTable({ picas, loading, onUpdate }) {
    const columns = useMemo(() => [
        {
            id: 'no',
            header: 'No',
            cell: ({ row }) => <span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>{row.index + 1}</span>,
        },
        {
            id: 'temuan',
            header: 'Temuan',
            // FIX-024: temuan menjadi link ke halaman Detail PICA.
            cell: ({ row }) => (
                <a
                    href={`/csms/pica/detail/${row.original.id}`}
                    title="Lihat detail PICA"
                    style={{ fontSize: '12px', fontWeight: 600, color: 'var(--primary)', textDecoration: 'none', whiteSpace: 'normal', maxWidth: '300px', display: 'block' }}
                >
                    {row.original.description ?? '-'}
                </a>
            ),
        },
        {
            id: 'perusahaan',
            header: 'Perusahaan',
            cell: ({ row }) => <span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>{row.original.company_name ?? '-'}</span>,
        },
        {
            id: 'ccow',
            header: 'CCOW',
            cell: ({ row }) => <span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>{row.original.bidding?.ccow_name ?? '-'}</span>,
        },
        {
            id: 'checklist',
            header: 'Item Checklist',
            cell: ({ row }) => (
                <span style={{ fontSize: '12px', color: 'var(--text-secondary)', whiteSpace: 'normal', maxWidth: '200px', display: 'block' }}>
                    {row.original.checklist?.crtiteria ?? '-'}
                </span>
            ),
        },
        {
            id: 'due_date',
            header: 'Due Date',
            cell: ({ row }) => {
                const p = row.original;
                const isOverdue = p.status === 'Overdue';
                return (
                    <span style={{ fontSize: '12px', color: isOverdue ? '#ef4444' : 'var(--text-secondary)', fontWeight: isOverdue ? 600 : 400 }}>
                        {p.due_date ? new Date(p.due_date).toLocaleDateString('id-ID') : '-'}
                    </span>
                );
            },
        },
        {
            id: 'status',
            header: 'Status',
            cell: ({ row }) => <PicaStatusBadge status={row.original.status} />,
        },
        {
            id: 'pic',
            header: 'PIC',
            cell: ({ row }) => <span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>{row.original.pic ?? '-'}</span>,
        },
        {
            id: 'aksi',
            header: 'Aksi',
            cell: ({ row }) => {
                const p = row.original;
                if (p.status === 'Closed') return null;
                return (
                    <div style={{ display: 'flex', gap: '6px', justifyContent: 'center' }}>
                        <a
                            href={`/csms/pica/detail/${p.id}`}
                            title="Lihat detail"
                            style={iconBtn(21, 59, 115, 'rgba(21,59,115,0.08)', 'var(--primary)')}
                        >
                            <Eye size={16} />
                        </a>
                        {/* FIX-018: target sentuh minimal 36px */}
                        <button
                            onClick={() => onUpdate && onUpdate(p)}
                            title="Tandai selesai"
                            style={{ ...iconBtn(47, 191, 113, 'rgba(47,191,113,0.08)', '#2FBF71'), border: '1px solid rgba(47,191,113,0.3)', fontSize: '11px', fontWeight: 700 }}
                        >
                            ✓
                        </button>
                    </div>
                );
            },
        },
    ], [onUpdate]);

    const table = useReactTable({
        data: picas,
        columns,
        getCoreRowModel: getCoreRowModel(),
    });

    const visibleColsCount = table.getVisibleFlatColumns().length;

    return (
        <div style={{ width: '100%', overflowX: 'auto', WebkitOverflowScrolling: 'touch' }}>
            <Table style={{ fontSize: '12px', minWidth: '900px' }}>
                <TableHeader>
                    {table.getHeaderGroups().map(hg => (
                        <TableRow key={hg.id} style={{ backgroundColor: '#f8fafc' }}>
                            {hg.headers.map(h => (
                                <TableHead key={h.id} style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-primary)', padding: '10px 12px', textTransform: 'uppercase', letterSpacing: '0.03em' }}>
                                    {flexRender(h.column.columnDef.header, h.getContext())}
                                </TableHead>
                            ))}
                        </TableRow>
                    ))}
                </TableHeader>
                <TableBody>
                    {loading ? (
                        <TableRow>
                            <TableCell colSpan={visibleColsCount} style={{ padding: '40px', textAlign: 'center', color: 'var(--text-secondary)', fontSize: '13px' }}>
                                Memuat data...
                            </TableCell>
                        </TableRow>
                    ) : table.getRowModel().rows.length > 0 ? (
                        table.getRowModel().rows.map(row => (
                            <TableRow key={row.id} style={{ borderBottom: '1px solid var(--border-color)' }}>
                                {row.getVisibleCells().map(cell => (
                                    <TableCell key={cell.id} style={{ padding: '10px 12px' }}>
                                        {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))
                    ) : (
                        <TableRow>
                            <TableCell colSpan={visibleColsCount} style={{ padding: '40px', textAlign: 'center', color: 'var(--text-secondary)', fontSize: '13px' }}>
                                Belum ada data PICA.
                            </TableCell>
                        </TableRow>
                    )}
                </TableBody>
            </Table>
        </div>
    );
}

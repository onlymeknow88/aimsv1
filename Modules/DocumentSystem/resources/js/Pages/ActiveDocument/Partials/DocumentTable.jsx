import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from "@/components/ui/pagination";
import React, { useEffect, useMemo, useState } from 'react';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { flexRender, getCoreRowModel, getFilteredRowModel, useReactTable } from '@tanstack/react-table';

import BlobPreviewModal from '@/Components/BlobPreviewModal';
import { Checkbox } from '@/components/ui/checkbox';
import { DebouncedInput } from '@/lib/utils';
import SearchableSelect from '@/Components/SearchableSelect';
import axios from 'axios';

// Hapus awalan kode usang pada nama (mis. "1.1.1 Kebijakan..." -> "Kebijakan...")
// agar label filter tidak ganda seperti "1.1.13 1.1.1 Kebijakan..."
const cleanCodeLabel = (index, name) => {
    const cleanName = String(name || '').replace(/^\d+(\.\d+)*\s+/, '');
    return `${index || ''} ${cleanName}`.trim();
};

const getFileParts = (att) => {
    const rawName = att.file_name || (att.path ? att.path.split('/').pop() : '') || 'Document';
    const lastDot = rawName.lastIndexOf('.');
    let baseName = rawName;
    let ext = att.file_type || '';

    if (lastDot > 0 && lastDot < rawName.length - 1) {
        baseName = rawName.substring(0, lastDot);
        ext = rawName.substring(lastDot + 1);
    } else if (!ext && att.path) {
        const pathLastDot = att.path.lastIndexOf('.');
        if (pathLastDot > 0) {
            ext = att.path.substring(pathLastDot + 1);
        }
    }

    return {
        fullName: rawName,
        baseName,
        ext: ext ? ext.toLowerCase() : '',
    };
};

const getExtBadgeStyle = (ext) => {
    switch (ext) {
        case 'pdf':
            return { bg: '#fee2e2', color: '#dc2626', border: '#fecaca' };
        case 'doc':
        case 'docx':
            return { bg: '#dbeafe', color: '#2563eb', border: '#bfdbfe' };
        case 'xls':
        case 'xlsx':
            return { bg: '#dcfce7', color: '#16a34a', border: '#bbf7d0' };
        case 'ppt':
        case 'pptx':
            return { bg: '#ffedd5', color: '#ea580c', border: '#fed7aa' };
        case 'zip':
        case 'rar':
            return { bg: '#fef3c7', color: '#d97706', border: '#fde68a' };
        default:
            return { bg: '#f1f5f9', color: '#475569', border: '#e2e8f0' };
    }
};

export default function DocumentTable({
    documents = [],
    selectedIds = [],
    onSelectionChange,
    visibleColumns,
    loading = false,
    pagination,
    onPageChange,
    limit = 10,
    onLimitChange,
    columnFilters,
    onColumnFilterChange,
}) {
    const [previewAttachment, setPreviewAttachment] = useState(null);
    const [companiesOpt, setCompaniesOpt] = useState([]);
    const [businessProcessesOpt, setBusinessProcessesOpt] = useState([]);
    const [departmentsOpt, setDepartmentsOpt] = useState([]);
    const [modulesOpt, setModulesOpt] = useState([]);
    const [categoriesOpt, setCategoriesOpt] = useState([]);
    const [mappingsOpt, setMappingsOpt] = useState([]);

    useEffect(() => {
        const controller = new AbortController();
        const { signal } = controller;
        const fetchOpts = { signal };

        Promise.all([
            axios.get('/api/document-system/companies', fetchOpts).then(res => {
                const list = (res.data?.result || []).map(item => ({
                    id: item.id,
                    name: item.company_name || item.document_code || String(item.id),
                }));
                setCompaniesOpt(list);
            }).catch(e => { if (!axios.isCancel(e)) console.error(e); }),
            axios.get('/api/document-system/business-processes', fetchOpts).then(res => {
                const list = (res.data?.result || []).map(item => ({
                    id: item.id,
                    name: item.name || item.document_code || String(item.id),
                }));
                setBusinessProcessesOpt(list);
            }).catch(e => { if (!axios.isCancel(e)) console.error(e); }),
            axios.get('/api/document-system/departments', fetchOpts).then(res => {
                const list = (res.data?.result || []).map(item => ({
                    id: item.id,
                    name: item.document_code ? `${item.name} (${item.document_code})` : item.name,
                }));
                setDepartmentsOpt(list);
            }).catch(e => { if (!axios.isCancel(e)) console.error(e); }),
            axios.get('/api/document-system/modules', fetchOpts).then(res => {
                const list = (res.data?.result || []).map(item => ({
                    id: item.id,
                    name: cleanCodeLabel(item.index, item.name),
                }));
                setModulesOpt(list);
            }).catch(e => { if (!axios.isCancel(e)) console.error(e); }),
            axios.get('/api/document-system/categories', fetchOpts).then(res => {
                const list = (res.data?.result || []).map(item => ({
                    id: item.id,
                    name: cleanCodeLabel(item.index, item.name),
                    moduleId: item.module_id,
                }));
                setCategoriesOpt(list);
            }).catch(e => { if (!axios.isCancel(e)) console.error(e); }),
            axios.get('/api/document-system/mappings', fetchOpts).then(res => {
                const list = (res.data?.result || []).map(item => ({
                    id: item.id,
                    name: cleanCodeLabel(item.index, item.name),
                    categoryId: item.category_id,
                }));
                setMappingsOpt(list);
            }).catch(e => { if (!axios.isCancel(e)) console.error(e); }),
        ]).catch(() => { console.warn('Gagal memuat opsi filter dokumen'); });

        return () => controller.abort();
    }, []);

    const handleColumnFilterChange = (columnId, val) => {
        if (columnId === 'company') {
            onColumnFilterChange('company', val);
            onColumnFilterChange('department', '');
        } else if (columnId === 'module') {
            onColumnFilterChange('module', val);
            onColumnFilterChange('category', '');
            onColumnFilterChange('mapping', '');
        } else if (columnId === 'category') {
            onColumnFilterChange('category', val);
            onColumnFilterChange('mapping', '');
        } else {
            onColumnFilterChange(columnId, val);
        }
    };
    const getCompanyCode = (doc) => {
        return doc.company?.company_name || doc.company?.document_code || '-';
    };


    const isAllSelected = documents.length > 0 && selectedIds.length === documents.length;

    const handleSelectAll = (checked) => {
        if (checked) {
            onSelectionChange(documents.map(d => d.id));
        } else {
            onSelectionChange([]);
        }
    };

    const handleSelectRow = (id, checked) => {
        if (checked) {
            onSelectionChange([...selectedIds, id]);
        } else {
            onSelectionChange(selectedIds.filter(x => x !== id));
        }
    };

    const columns = useMemo(() => [
        {
            id: 'select',
            header: () => (
                <Checkbox
                    checked={isAllSelected}
                    onCheckedChange={handleSelectAll}
                />
            ),
            cell: ({ row }) => (
                <Checkbox
                    checked={selectedIds.includes(row.original.id)}
                    onCheckedChange={(checked) => handleSelectRow(row.original.id, checked)}
                />
            )
        },
        {
            id: 'company',
            header: 'CCOW',
            cell: ({ row }) => <span style={{ fontSize: '12px', fontWeight: 700 }}>   <a href={`/document-system/active/detail/${row.original.id}`} style={{ color: 'var(--primary)', textDecoration: 'none' }}>{getCompanyCode(row.original)}</a></span>
        },
        {
            id: 'business_process',
            header: 'Bisnis Proses',
            cell: ({ row }) => <span style={{ fontSize: '12px' }}>{row.original.business_process?.name || '-'}</span>
        },
        {
            id: 'department',
            header: 'Department',
            cell: ({ row }) => <span style={{ fontSize: '12px' }}>{row.original.department?.name || '-'}</span>
        },
        {
            id: 'head_id',
            header: 'Penanggung Jawab',
            cell: ({ row }) => <span style={{ fontSize: '12px' }}>{row.original.area_manager?.user?.name || row.original.area_manager?.name || row.original.business_process?.head?.name || row.original.department?.head?.name || row.original.owner?.name || '-'}</span>
        },
        {
            id: 'created_by',
            header: 'Created By',
            cell: ({ row }) => <span style={{ fontSize: '12px' }}>{row.original.creator?.name || row.original.owner?.name || '-'}</span>
        },
        {
            id: 'module',
            header: 'Modul',
            cell: ({ row }) => {
                const mod = row.original.module || row.original.mapping?.category?.module;
                return (
                    <span style={{ fontSize: '12px' }}>
                        {mod?.index ? `${mod.index}. ` : ''}
                        {mod?.name || '-'}
                    </span>
                );
            }
        },
        {
            id: 'category',
            header: 'Category',
            cell: ({ row }) => {
                const cat = row.original.category || row.original.mapping?.category;
                return (
                    <span style={{ fontSize: '12px' }}>
                        {cat?.index ? `${cat.index}. ` : ''}
                        {cat?.name || '-'}
                    </span>
                );
            }
        },
        {
            id: 'mapping',
            header: 'Mapping',
            cell: ({ row }) => (
                <span style={{ fontSize: '12px' }}>
                    {row.original.mapping?.index ? `${row.original.mapping.index}. ` : ''}
                    {row.original.mapping?.name || '-'}
                </span>
            )
        },
        {
            accessorKey: 'document_number',
            id: 'document_number',
            header: 'No. Dokumen',
            cell: ({ row }) => (
                <span >
                    {row.original.document_number}
                </span>
            )
        },
        {
            accessorKey: 'title',
            id: 'title',
            header: 'Judul Dokumen',
            cell: info => <span style={{ fontWeight: 600, color: 'var(--text-primary)' }}>{info.getValue()}</span>
        },
        {
            accessorKey: 'revision',
            id: 'revision',
            header: 'Revisi',
            cell: info => <span style={{ color: 'var(--text-secondary)' }}>{(() => { const v = info.getValue(); const n = parseFloat(String(v ?? '0')); return (isNaN(n) ? 0 : n).toFixed(1); })()}</span>
        },
        {
            id: 'masa_berlaku',
            header: 'Masa Berlaku',
            cell: ({ row }) => {
                const raw = row.original.doc_created || row.original.created_at;
                if (!raw) return <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>—</span>;
                try {
                    const d = new Date(raw);
                    if (isNaN(d.getTime())) return <span style={{ fontSize: '11px' }}>-</span>;
                    const exp = new Date(d);
                    exp.setFullYear(exp.getFullYear() + 4);
                    const fmt = (x) => x.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                    return <span style={{ fontSize: '11px' }} title={`Dibuat: ${fmt(d)}`}>{fmt(exp)}</span>;
                } catch {
                    return <span style={{ fontSize: '11px' }}>-</span>;
                }
            }
        },
        {
            accessorKey: 'status',
            id: 'status',
            header: 'Status',
            cell: info => {
                const s = info.getValue() ? String(info.getValue()) : '5';
                const statusNames = {
                    '1': { text: 'WAITING REVIEW', color: 'var(--accent)', bg: 'rgba(255, 140, 36, 0.1)' },
                    '2': { text: 'DRAFT', color: 'var(--info)', bg: 'rgba(45, 127, 249, 0.08)' },
                    '3': { text: 'ROOTING APPROVAL', color: '#4f46e5', bg: 'rgba(79, 70, 229, 0.1)' },
                    '4': { text: 'REVISION', color: 'var(--danger)', bg: 'rgba(239, 68, 68, 0.08)' },
                    '5': { text: 'ACTIVE', color: 'var(--success)', bg: 'rgba(34, 197, 94, 0.08)' },
                    '6': { text: 'PREPARE APPROVAL', color: '#9333ea', bg: 'rgba(147, 51, 234, 0.1)' },
                    '7': { text: 'EXPIRED', color: 'var(--danger)', bg: 'rgba(239, 68, 68, 0.08)' },
                    '8': { text: 'OBSOLETE', color: 'var(--danger)', bg: 'rgba(239, 68, 68, 0.08)' }
                };
                const config = statusNames[s] || { text: 'ACTIVE', color: 'var(--success)', bg: 'rgba(34, 197, 94, 0.08)' };
                return (
                    <span style={{
                        fontSize: '10px',
                        fontWeight: 700,
                        color: config.color,
                        backgroundColor: config.bg,
                        padding: '2px 8px',
                        borderRadius: '10px'
                    }}>
                        {config.text}
                    </span>
                );
            }
        },
        {
            id: 'attachment',
            header: 'Attachment',
            cell: ({ row }) => {
                const doc = row.original;
                const items = [];

                if (doc.uncontrolled_file_path) {
                    const ext = (doc.uncontrolled_file_path.split('.').pop() || 'pdf').toLowerCase();
                    const baseName = doc.uncontrolled_file_path.split('/').pop() || `FINAL_${doc.document_number}`;
                    items.push({
                        id: 'uncontrolled',
                        file_name: baseName,
                        file_type: ext,
                        path: doc.uncontrolled_file_path,
                        blob_url: doc.uncontrolled_blob_url ?? null,
                        type: 'uncontrolled'
                    });
                } else {
                    const allAttachments = doc.attachments || [];
                    const finalAttachments = allAttachments.filter(
                        att => att.file_name && att.file_name.startsWith('FINAL_')
                    );
                    items.push(...(finalAttachments.length > 0 ? finalAttachments : allAttachments));
                }

                if (items.length === 0) {
                    return <span style={{ color: 'var(--text-muted)', fontSize: '11px' }}>—</span>;
                }

                return (
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '5px' }}>
                        {items.map(att => {
                            const { fullName, baseName, ext } = getFileParts(att);
                            const badge = getExtBadgeStyle(ext);

                            return (
                                <span
                                    key={att.id}
                                    onClick={() => setPreviewAttachment(att)}
                                    style={{
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        gap: '5px',
                                        maxWidth: '250px',
                                        cursor: 'pointer',
                                        padding: '2px 4px',
                                        borderRadius: '4px',
                                    }}
                                    title={`Klik untuk preview: ${fullName}`}
                                >
                                    {/* Badge Ekstensi */}
                                    <span
                                        style={{
                                            fontSize: '9px',
                                            fontWeight: 700,
                                            padding: '1px 5px',
                                            borderRadius: '3px',
                                            backgroundColor: badge.bg,
                                            color: badge.color,
                                            border: `1px solid ${badge.border}`,
                                            textTransform: 'uppercase',
                                            flexShrink: 0,
                                            lineHeight: '13px',
                                            letterSpacing: '0.3px',
                                        }}
                                    >
                                        {ext ? ext.toUpperCase() : 'FILE'}
                                    </span>

                                    {/* Bagian Nama File (Bisa truncate jika terlalu panjang) */}
                                    <span
                                        style={{
                                            fontSize: '11px',
                                            fontWeight: 600,
                                            color: 'var(--primary)',
                                            textDecoration: 'underline',
                                            textDecorationStyle: 'dotted',
                                            overflow: 'hidden',
                                            textOverflow: 'ellipsis',
                                            whiteSpace: 'nowrap',
                                            flex: '1 1 auto',
                                            minWidth: 0,
                                        }}
                                    >
                                        {baseName}
                                    </span>

                                    {/* Ekstensi di ujung nama (tidak akan pernah terpotong) */}
                                    {ext && (
                                        <span
                                            style={{
                                                fontSize: '11px',
                                                fontWeight: 600,
                                                color: 'var(--primary)',
                                                textDecoration: 'underline',
                                                textDecorationStyle: 'dotted',
                                                flexShrink: 0,
                                            }}
                                        >
                                            .{ext}
                                        </span>
                                    )}
                                </span>
                            );
                        })}
                    </div>
                );
            }
        }
    ], [selectedIds, isAllSelected, previewAttachment]);

    const columnVisibility = useMemo(() => {
        if (!visibleColumns) return {};
        return {
            'company': visibleColumns['CCOW'] ?? visibleColumns['Company'] ?? true,
            'business_process': visibleColumns['Bisnis Proses'] ?? true,
            'department': visibleColumns['Department'] ?? true,
            'head_id': visibleColumns['Penanggung Jawab'] ?? visibleColumns['PIC Bisnis Proses'] ?? visibleColumns['Department Head'] ?? true,
            'created_by': visibleColumns['Created By'] ?? true,
            'module': visibleColumns['Modul'] ?? true,
            'category': visibleColumns['Category'] ?? true,
            'mapping': visibleColumns['Mapping'] ?? true,
            'document_number': visibleColumns['No. Dokumen'] ?? true,
            'title': visibleColumns['Judul Dokumen'] ?? true,
            'revision': visibleColumns['Rev'] ?? true,
            'status': visibleColumns['Status'] ?? true,
            'masa_berlaku': visibleColumns['Masa Berlaku'] ?? true,
            'attachment': visibleColumns['Attachment'] ?? true,
        };
    }, [visibleColumns]);

    const table = useReactTable({
        data: documents,
        columns,
        state: {
            columnVisibility,
        },
        getCoreRowModel: getCoreRowModel(),
        getFilteredRowModel: getFilteredRowModel(),
    });

    const visibleColsCount = table.getVisibleFlatColumns().length;

    const getPageNumbers = () => {
        if (!pagination) return [];
        const pages = [];
        const { current_page, last_page } = pagination;
        let startPage = Math.max(1, current_page - 2);
        let endPage = Math.min(last_page, current_page + 2);

        if (startPage > 1) {
            pages.push(1);
            if (startPage > 2) pages.push("ellipsis");
        }
        for (let i = startPage; i <= endPage; i++) {
            pages.push(i);
        }
        if (endPage < last_page) {
            if (endPage < last_page - 1) pages.push("ellipsis");
            pages.push(last_page);
        }
        return pages;
    };

    return (<>
        <div role="region" aria-label="Daftar dokumen aktif" tabIndex={0} className="table-region" style={{ width: '100%', overflowX: 'auto', WebkitOverflowScrolling: 'touch', border: '1px solid var(--border-color)', borderRadius: '8px', marginBottom: '16px' }}>
            <Table style={{ fontSize: '12px', minWidth: '1100px' }}>
                <TableHeader>
                    {table.getHeaderGroups().map(hg => (
                        <TableRow key={hg.id}>
                            {hg.headers.map(h => {
                                const isSearchable = ['company', 'business_process', 'department', 'head_id', 'module', 'category', 'document_level', 'mapping', 'document_number', 'title', 'status'].includes(h.id);
                                return (
                                    <TableHead key={h.id} scope="col" style={{ fontWeight: 700, color: 'var(--text-secondary)', padding: '10px 12px', verticalAlign: 'top' }}>
                                        <div style={{ display: 'flex', flexDirection: 'column', gap: '6px', minWidth: isSearchable ? '120px' : 'auto' }}>
                                            <span>{flexRender(h.column.columnDef.header, h.getContext())}</span>
                                            {isSearchable && onColumnFilterChange && (
                                                ['company', 'business_process', 'department', 'module', 'category', 'mapping', 'status'].includes(h.id) ? (
                                                    <div onClick={(e) => e.stopPropagation()} style={{ minWidth: '130px' }}>
                                                        <SearchableSelect
                                                            options={
                                                                h.id === 'status' ? [
                                                                    { id: '', name: 'Semua Status' },
                                                                    { id: '5', name: 'ACTIVE' },
                                                                    { id: '7', name: 'EXPIRED' },
                                                                ] :
                                                                h.id === 'company' ? [{ id: '', name: 'Semua CCOW' }, ...companiesOpt] :
                                                                h.id === 'business_process' ? [{ id: '', name: 'Semua Bisnis Proses' }, ...businessProcessesOpt] :
                                                                h.id === 'department' ? [{ id: '', name: 'Semua Department' }, ...departmentsOpt] :
                                                                h.id === 'module' ? [{ id: '', name: 'Semua Modul' }, ...modulesOpt] :
                                                                    h.id === 'category' ? [
                                                                        { id: '', name: 'Semua Kategori' },
                                                                        ...(columnFilters.module ? categoriesOpt.filter(c => c.moduleId === columnFilters.module) : categoriesOpt)
                                                                    ] :
                                                                        [
                                                                            { id: '', name: 'Semua Mapping' },
                                                                            ...(columnFilters.category ? mappingsOpt.filter(m => m.categoryId === columnFilters.category) : mappingsOpt)
                                                                        ]
                                                            }
                                                            value={columnFilters[h.id] || ''}
                                                            onChange={(val) => handleColumnFilterChange(h.id, val || '')}
                                                            placeholder="Cari..."
                                                            portal={true}
                                                        />
                                                    </div>
                                                ) : (
                                                    <DebouncedInput
                                                        type="text"
                                                        placeholder={`Cari...`}
                                                        value={columnFilters[h.id] || ''}
                                                        onChange={(val) => onColumnFilterChange(h.id, val)}
                                                        onClick={(e) => e.stopPropagation()}
                                                        style={{
                                                            width: '100%',
                                                            padding: '6px 8px',
                                                            minHeight: '44px',
                                                            fontSize: '12px',
                                                            fontWeight: 'normal',
                                                            border: '1px solid var(--border-color)',
                                                            borderRadius: '6px',
                                                            boxSizing: 'border-box',
                                                            color: 'var(--text-primary)',
                                                            backgroundColor: 'var(--card-bg)'
                                                        }}
                                                    />
                                                )
                                            )}
                                        </div>
                                    </TableHead>
                                );
                            })}
                        </TableRow>
                    ))}
                </TableHeader>
                <TableBody>
                    {loading ? (
                        <TableRow>
                            <TableCell colSpan={visibleColsCount} style={{ textAlign: 'center', padding: '40px 24px', color: 'var(--text-secondary)' }} aria-live="polite">
                                Memuat data dokumen keselamatan...
                            </TableCell>
                        </TableRow>
                    ) : table.getRowModel().rows.length > 0 ? (
                        table.getRowModel().rows.map(row => (
                            <TableRow key={row.id}>
                                {row.getVisibleCells().map(cell => (
                                    <TableCell key={cell.id} style={{ padding: '10px 12px', whiteSpace: 'nowrap' }}>
                                        {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))
                    ) : (
                        <TableRow>
                            <TableCell colSpan={visibleColsCount} style={{ padding: '32px', textAlign: 'center', color: 'var(--text-secondary)' }} role="status">
                                Belum ada dokumen aktif.
                            </TableCell>
                        </TableRow>
                    )}
                </TableBody>
            </Table>
        </div>

        {/* Pagination Controls */}
        {pagination && (
            <div
                style={{
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "space-between",
                    padding: "14px 24px",
                    borderTop: "1px solid #f1f5f9",
                    backgroundColor: "#fafafa",
                    fontSize: "13px",
                    color: "#64748b",
                    flexWrap: "wrap",
                    gap: "12px",
                }}
            >
                <div
                    style={{
                        display: "flex",
                        alignItems: "center",
                        gap: "16px",
                        flexWrap: "wrap",
                    }}
                >
                    <div>
                        Menampilkan Halaman{" "}
                        <strong>{pagination.current_page}</strong> dari{" "}
                        <strong>{pagination.last_page}</strong> (Total{" "}
                        <strong>{pagination.total}</strong> data)
                    </div>
                    {onLimitChange && (
                        <div
                            style={{
                                display: "flex",
                                alignItems: "center",
                                gap: "6px",
                            }}
                        >
                            <span
                                style={{
                                    fontSize: "12px",
                                    color: "#64748b",
                                }}
                            >
                                Baris per halaman:
                            </span>
                            <select
                                value={limit}
                                onChange={(e) =>
                                    onLimitChange(Number(e.target.value))
                                }
                                style={{
                                    padding: "4px 24px 4px 8px",
                                    border: "1.5px solid #e2e8f0",
                                    borderRadius: "6px",
                                    backgroundColor: "#fff",
                                    fontSize: "12px",
                                    color: "#475569",
                                    cursor: "pointer",
                                }}
                            >
                                <option value={10}>10</option>
                                <option value={25}>25</option>
                                <option value={50}>50</option>
                                <option value={100}>100</option>
                            </select>
                        </div>
                    )}
                </div>
                <Pagination className="mx-0 w-auto">
                    <PaginationContent>
                        <PaginationItem>
                            <PaginationPrevious
                                onClick={() =>
                                    onPageChange(
                                        pagination.current_page - 1,
                                    )
                                }
                                disabled={pagination.current_page === 1}
                                style={{
                                    opacity:
                                        pagination.current_page === 1
                                            ? 0.5
                                            : 1,
                                    cursor:
                                        pagination.current_page === 1
                                            ? "not-allowed"
                                            : "pointer",
                                }}
                            />
                        </PaginationItem>

                        {getPageNumbers().map((p, idx) => {
                            if (p === "ellipsis") {
                                return (
                                    <PaginationItem key={`ellipsis-${idx}`}>
                                        <PaginationEllipsis />
                                    </PaginationItem>
                                );
                            }
                            return (
                                <PaginationItem key={p}>
                                    <PaginationLink
                                        isActive={
                                            p === pagination.current_page
                                        }
                                        onClick={() => onPageChange(p)}
                                        aria-label={`Halaman ${p}`}
                                        aria-current={p === pagination.current_page ? 'page' : undefined}
                                    >
                                        {p}
                                    </PaginationLink>
                                </PaginationItem>
                            );
                        })}

                        <PaginationItem>
                            <PaginationNext
                                onClick={() =>
                                    onPageChange(
                                        pagination.current_page + 1,
                                    )
                                }
                                disabled={
                                    pagination.current_page ===
                                    pagination.last_page
                                }
                                style={{
                                    opacity:
                                        pagination.current_page ===
                                            pagination.last_page
                                            ? 0.5
                                            : 1,
                                    cursor:
                                        pagination.current_page ===
                                            pagination.last_page
                                            ? "not-allowed"
                                            : "pointer",
                                }}
                            />
                        </PaginationItem>
                    </PaginationContent>
                </Pagination>
            </div>
        )}

        {previewAttachment && (
            <BlobPreviewModal
                attachment={previewAttachment}
                onClose={() => setPreviewAttachment(null)}
            />
        )}
    </>);
}

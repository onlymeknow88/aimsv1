import React from 'react';
import { Eye, Edit2, MessageSquare, Trash2, AlertTriangle } from 'lucide-react';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Checkbox } from '@/Components/ui/checkbox';
import StatusBadge from './StatusBadge';

export const PICA_COLUMNS = [
    'Identity ID',
    'Source NCAR',
    'Date',
    'Initiator/Auditor',
    'Company',
    'Penanggung Jawab',
    'KTT/PJO',
    'Location',
    'Work Activities',
    'Description Non Compliance',
    'Corrective Action',
    'Target Settlement',
    'Settlement Date',
    'Status',
    'Published',
];

export const DEFAULT_VISIBLE_COLUMNS = PICA_COLUMNS.reduce((acc, col) => {
    acc[col] = true;
    return acc;
}, {});

const thStyle = {
    fontSize: '11px',
    fontWeight: 700,
    color: 'var(--text-secondary)',
    padding: '12px 14px',
    textTransform: 'uppercase',
    letterSpacing: '0.04em',
    whiteSpace: 'nowrap',
    backgroundColor: 'var(--header-bg, #f8fafc)',
};

const tdStyle = {
    fontSize: '12px',
    padding: '12px 14px',
    color: '#000000',
    verticalAlign: 'middle',
};

export default function ActiveDocumentTable({
    documents = [],
    loading = false,
    selectedIds = [],
    onSelectionChange,
    visibleColumns = DEFAULT_VISIBLE_COLUMNS,
    onDelete,
    renderActions,
    pageType = 'active',
}) {
    const hasSelection = typeof onSelectionChange === 'function';
    const isAllSelected = documents.length > 0 && selectedIds.length === documents.length;

    const handleSelectAll = (checked) => {
        if (!hasSelection) return;
        onSelectionChange(checked ? documents.map((d) => d.id) : []);
    };

    const handleSelectRow = (id, checked) => {
        if (!hasSelection) return;
        onSelectionChange(
            checked ? [...selectedIds, id] : selectedIds.filter((x) => x !== id)
        );
    };

    const isVisible = (col) => visibleColumns[col] !== false;
    const activeColsCount = PICA_COLUMNS.filter(isVisible).length;
    const totalColsCount = (hasSelection ? 1 : 0) + activeColsCount + 1; // +1 Aksi

    return (
        <Table style={{ fontSize: '12px', minWidth: '1900px' }}>
            <TableHeader style={{ backgroundColor: 'var(--header-bg, #f8fafc)' }}>
                <TableRow style={{ borderBottom: '1px solid var(--border-color)' }}>
                    {hasSelection && (
                        <TableHead style={{ ...thStyle, width: '44px', textAlign: 'center' }}>
                            <Checkbox
                                checked={isAllSelected}
                                onCheckedChange={handleSelectAll}
                                aria-label="Pilih semua data"
                            />
                        </TableHead>
                    )}
                    {isVisible('Identity ID') && <TableHead style={thStyle}>Identity ID</TableHead>}
                    {isVisible('Source NCAR') && <TableHead style={thStyle}>Source NCAR</TableHead>}
                    {isVisible('Date') && <TableHead style={thStyle}>Date</TableHead>}
                    {isVisible('Initiator/Auditor') && <TableHead style={thStyle}>Initiator/Auditor</TableHead>}
                    {isVisible('Company') && <TableHead style={thStyle}>Company</TableHead>}
                    {isVisible('Penanggung Jawab') && <TableHead style={thStyle}>Penanggung Jawab</TableHead>}
                    {isVisible('KTT/PJO') && <TableHead style={thStyle}>KTT/PJO</TableHead>}
                    {isVisible('Location') && <TableHead style={thStyle}>Location</TableHead>}
                    {isVisible('Work Activities') && <TableHead style={thStyle}>Work Activities</TableHead>}
                    {isVisible('Description Non Compliance') && <TableHead style={{ ...thStyle, minWidth: '220px' }}>Description Non Compliance</TableHead>}
                    {isVisible('Corrective Action') && <TableHead style={{ ...thStyle, minWidth: '220px' }}>Corrective Action</TableHead>}
                    {isVisible('Target Settlement') && <TableHead style={thStyle}>Target Settlement</TableHead>}
                    {isVisible('Settlement Date') && <TableHead style={thStyle}>Settlement Date</TableHead>}
                    {isVisible('Status') && <TableHead style={{ ...thStyle, minWidth: '130px', textAlign: 'center' }}>Status</TableHead>}
                    {isVisible('Published') && <TableHead style={{ ...thStyle, textAlign: 'center' }}>Published</TableHead>}
                    <TableHead style={{ ...thStyle, textAlign: 'center', minWidth: '110px' }}>Aksi</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {loading ? (
                    <TableRow>
                        <TableCell colSpan={totalColsCount} style={{ padding: '40px', textAlign: 'center', color: 'var(--text-secondary)', fontSize: '13px' }}>
                            Memuat data...
                        </TableCell>
                    </TableRow>
                ) : !documents.length ? (
                    <TableRow>
                        <TableCell colSpan={totalColsCount} style={{ padding: '40px', textAlign: 'center', color: 'var(--text-secondary)', fontSize: '13px' }}>
                            Belum ada data PICA.
                        </TableCell>
                    </TableRow>
                ) : (
                    documents.map((doc) => {
                        const isSelected = selectedIds.includes(doc.id);
                        const detailUrl = pageType === 'crs' ? `/pica/review-crs/${doc.id}` : `/pica/detail/${doc.id}`;
                        const isOverdue = Boolean(doc.is_overdue || doc.status === 'Overdue');

                        return (
                            <TableRow
                                key={doc.id}
                                className={isOverdue ? 'bg-red-50/40 hover:bg-red-50/70' : 'hover:bg-slate-50'}
                                style={{
                                    borderBottom: '1px solid var(--border-color)',
                                    backgroundColor: isSelected
                                        ? 'rgba(21, 59, 115, 0.05)'
                                        : (isOverdue ? 'rgba(254, 242, 242, 0.65)' : undefined),
                                }}
                            >
                                {hasSelection && (
                                    <TableCell style={{
                                        ...tdStyle,
                                        textAlign: 'center',
                                        borderLeft: isOverdue ? '3px solid #ef4444' : undefined,
                                    }}>
                                        <Checkbox
                                            checked={isSelected}
                                            onCheckedChange={(checked) => handleSelectRow(doc.id, checked)}
                                            aria-label={`Pilih ${doc.identity_id ?? 'dokumen'}`}
                                        />
                                    </TableCell>
                                )}

                                {isVisible('Identity ID') && (
                                    <TableCell style={{
                                        ...tdStyle,
                                        fontWeight: 700,
                                        borderLeft: (!hasSelection && isOverdue) ? '3px solid #ef4444' : undefined,
                                    }}>
                                        <div style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
                                            {isOverdue && (
                                                <span
                                                    title="Overdue (Melewati batas target settlement)"
                                                    style={{
                                                        width: '7px',
                                                        height: '7px',
                                                        borderRadius: '50%',
                                                        backgroundColor: '#ef4444',
                                                        flexShrink: 0,
                                                        display: 'inline-block',
                                                    }}
                                                />
                                            )}
                                            <a href={detailUrl} style={{ color: isOverdue ? '#b91c1c' : 'var(--primary, #153B73)', textDecoration: 'underline' }}>
                                                {doc.identity_id ?? '-'}
                                            </a>
                                        </div>
                                    </TableCell>
                                )}

                                {isVisible('Source NCAR') && (
                                    <TableCell style={tdStyle}>{doc.source ?? '-'}</TableCell>
                                )}

                                {isVisible('Date') && (
                                    <TableCell style={{ ...tdStyle, whiteSpace: 'nowrap' }}>
                                        {doc.date ? new Date(doc.date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'}
                                    </TableCell>
                                )}

                                {isVisible('Initiator/Auditor') && (
                                    <TableCell style={{ ...tdStyle, whiteSpace: 'nowrap' }}>
                                        {doc.auditor_name || doc.auditor || '-'}
                                    </TableCell>
                                )}

                                {isVisible('Company') && (
                                    <TableCell style={{ ...tdStyle, minWidth: '160px', maxWidth: '200px' }}>
                                        {doc.company?.company_name ?? doc.ccow?.company_name ?? doc.company_detail ?? '-'}
                                    </TableCell>
                                )}

                                {isVisible('Penanggung Jawab') && (
                                    <TableCell style={{ ...tdStyle, whiteSpace: 'nowrap' }}>
                                        {doc.pja?.user?.name ?? doc.pja?.user?.employee?.name ?? '-'}
                                    </TableCell>
                                )}

                                {isVisible('KTT/PJO') && (
                                    <TableCell style={{ ...tdStyle, whiteSpace: 'nowrap' }}>
                                        {doc.pjo?.name ?? doc.pjo?.employee?.name ?? '-'}
                                    </TableCell>
                                )}

                                {isVisible('Location') && (
                                    <TableCell style={tdStyle}>
                                        {doc.area_location?.name ?? doc.areaLocation?.name ?? doc.location_detail ?? '-'}
                                    </TableCell>
                                )}

                                {isVisible('Work Activities') && (
                                    <TableCell style={tdStyle}>{doc.type ?? '-'}</TableCell>
                                )}

                                {isVisible('Description Non Compliance') && (
                                    <TableCell style={{ ...tdStyle, minWidth: '220px', maxWidth: '300px' }}>
                                        <div
                                            style={{
                                                display: '-webkit-box',
                                                WebkitLineClamp: 2,
                                                WebkitBoxOrient: 'vertical',
                                                overflow: 'hidden',
                                                lineHeight: '1.4',
                                            }}
                                            title={doc.non_compliance}
                                        >
                                            {doc.non_compliance ?? '-'}
                                        </div>
                                    </TableCell>
                                )}

                                {isVisible('Corrective Action') && (
                                    <TableCell style={{ ...tdStyle, minWidth: '220px', maxWidth: '300px' }}>
                                        <div
                                            style={{
                                                display: '-webkit-box',
                                                WebkitLineClamp: 2,
                                                WebkitBoxOrient: 'vertical',
                                                overflow: 'hidden',
                                                lineHeight: '1.4',
                                            }}
                                            title={doc.corrective_action}
                                        >
                                            {doc.corrective_action ?? '-'}
                                        </div>
                                    </TableCell>
                                )}

                                {isVisible('Target Settlement') && (
                                    <TableCell style={{ ...tdStyle, whiteSpace: 'nowrap' }}>
                                        {doc.target_settlement_date ? (
                                            isOverdue ? (
                                                <span style={{
                                                    display: 'inline-flex',
                                                    alignItems: 'center',
                                                    gap: '4px',
                                                    padding: '2px 8px',
                                                    borderRadius: '6px',
                                                    backgroundColor: '#fee2e2',
                                                    color: '#dc2626',
                                                    fontWeight: 700,
                                                    fontSize: '11px',
                                                }}>
                                                    <AlertTriangle size={12} color="#dc2626" />
                                                    {new Date(doc.target_settlement_date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}
                                                </span>
                                            ) : (
                                                <span style={{ color: '#0f172a' }}>
                                                    {new Date(doc.target_settlement_date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}
                                                </span>
                                            )
                                        ) : '-'}
                                    </TableCell>
                                )}

                                {isVisible('Settlement Date') && (
                                    <TableCell style={{ ...tdStyle, whiteSpace: 'nowrap' }}>
                                        {doc.settlement_date ? new Date(doc.settlement_date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'}
                                    </TableCell>
                                )}

                                {isVisible('Status') && (
                                    <TableCell style={{ padding: '10px 12px', textAlign: 'center' }}>
                                        <div style={{ display: 'inline-flex', flexDirection: 'column', gap: '4px', alignItems: 'center' }}>
                                            <StatusBadge status={doc.status} requested={doc.requested} />
                                            {isOverdue && doc.status !== 'Overdue' && (
                                                <span style={{
                                                    fontSize: '10px',
                                                    fontWeight: 700,
                                                    padding: '2px 6px',
                                                    borderRadius: '4px',
                                                    backgroundColor: '#fee2e2',
                                                    color: '#dc2626',
                                                    display: 'inline-flex',
                                                    alignItems: 'center',
                                                    gap: '3px',
                                                }}>
                                                    Overdue
                                                </span>
                                            )}
                                            {doc.rejected_by_stage && (
                                                <span style={{
                                                    fontSize: '10px',
                                                    fontWeight: 700,
                                                    padding: '2px 6px',
                                                    borderRadius: '4px',
                                                    backgroundColor: '#fee2e2',
                                                    color: '#b91c1c',
                                                }}>
                                                    {doc.rejected_by_stage === 'crs' ? 'Return CRS' : 'Return PJA'}
                                                </span>
                                            )}
                                        </div>
                                    </TableCell>
                                )}

                                {isVisible('Published') && (
                                    <TableCell style={{ padding: '10px 12px', textAlign: 'center' }}>
                                        {doc.published === 'Publish' || doc.published === 'published' ? (
                                            <span style={{
                                                fontSize: '11px',
                                                fontWeight: 700,
                                                padding: '4px 10px',
                                                borderRadius: '12px',
                                                backgroundColor: 'rgba(22, 163, 74, 0.1)',
                                                color: '#16a34a',
                                                display: 'inline-flex',
                                                alignItems: 'center',
                                                justifyContent: 'center',
                                                whiteSpace: 'nowrap',
                                            }}>
                                                Published
                                            </span>
                                        ) : (
                                            <span style={{
                                                fontSize: '11px',
                                                fontWeight: 700,
                                                padding: '4px 10px',
                                                borderRadius: '12px',
                                                backgroundColor: 'rgba(100, 116, 139, 0.1)',
                                                color: '#64748b',
                                                display: 'inline-flex',
                                                alignItems: 'center',
                                                justifyContent: 'center',
                                                whiteSpace: 'nowrap',
                                            }}>
                                                Draft
                                            </span>
                                        )}
                                    </TableCell>
                                )}

                                <TableCell style={{ padding: '10px 12px', textAlign: 'center' }}>
                                    {renderActions ? (
                                        renderActions(doc)
                                    ) : (
                                        <div style={{ display: 'flex', gap: '6px', justifyContent: 'center' }}>
                                            <a
                                                href={detailUrl}
                                                style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: '28px', height: '28px', borderRadius: '6px', backgroundColor: 'rgba(59,130,246,0.08)', color: '#3b82f6', border: 'none', cursor: 'pointer', textDecoration: 'none' }}
                                                title="Lihat Detail"
                                            >
                                                <Eye size={13} />
                                            </a>
                                            <a
                                                href={`${detailUrl}${detailUrl.includes('?') ? '&' : '?'}tab=activity`}
                                                style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: '28px', height: '28px', borderRadius: '6px', backgroundColor: 'rgba(139,92,246,0.08)', color: '#8b5cf6', border: 'none', cursor: 'pointer', textDecoration: 'none' }}
                                                title="Timeline Aktivitas & Catatan"
                                            >
                                                <MessageSquare size={13} />
                                            </a>
                                            {Boolean(doc.can_edit) && (
                                                <a
                                                    href={`/pica/edit/${doc.id}`}
                                                    style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: '28px', height: '28px', borderRadius: '6px', backgroundColor: 'rgba(16,185,129,0.08)', color: '#10b981', border: 'none', cursor: 'pointer', textDecoration: 'none' }}
                                                    title="Edit Dokumen"
                                                >
                                                    <Edit2 size={13} />
                                                </a>
                                            )}
                                            {onDelete && (doc.status === 'Draft') && (Boolean(doc.can_edit) || Boolean(doc.is_creator)) && (
                                                <button
                                                    type="button"
                                                    onClick={() => onDelete(doc)}
                                                    style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: '28px', height: '28px', borderRadius: '6px', backgroundColor: 'rgba(239,68,68,0.08)', color: '#ef4444', border: 'none', cursor: 'pointer' }}
                                                    title="Hapus"
                                                >
                                                    <Trash2 size={13} />
                                                </button>
                                            )}
                                        </div>
                                    )}
                                </TableCell>
                            </TableRow>
                        );
                    })
                )}
            </TableBody>
        </Table>
    );
}

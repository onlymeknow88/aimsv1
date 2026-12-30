import React from 'react';

export default function BundleTable({
    items, loading, selectedIds, onSelectAll, onSelectRow,
    base, findingHeaders,
}) {
    const headers = findingHeaders ?? ['Kritikal', 'Mayor', 'Minor'];

    if (loading) {
        return <div style={{ padding: '24px', fontSize: '12px', color: 'var(--text-secondary)' }}>Memuat data...</div>;
    }

    return (
        <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
                <thead>
                    <tr style={{ backgroundColor: '#f8fafc', textAlign: 'left' }}>
                        <th style={{ padding: '10px 12px', width: '36px' }}>
                            <input
                                type="checkbox"
                                checked={items.length > 0 && selectedIds.length === items.length}
                                onChange={onSelectAll}
                            />
                        </th>
                        <th style={{ padding: '10px 12px' }}>Nomor Audit</th>
                        <th style={{ padding: '10px 12px' }}>Nama Perusahaan</th>
                        <th style={{ padding: '10px 12px' }}>Tim Auditor</th>
                        <th style={{ padding: '10px 12px' }}>Tanggal Audit</th>
                        <th style={{ padding: '10px 12px' }}>Jenis Audit</th>
                        <th style={{ padding: '10px 12px', textAlign: 'center' }} colSpan={3}>Kategori Temuan Audit</th>
                        <th style={{ padding: '10px 12px' }}>Persentase</th>
                        <th style={{ padding: '10px 12px' }}>Status</th>
                    </tr>
                    <tr style={{ backgroundColor: '#f8fafc', textAlign: 'center' }}>
                        <th colSpan={6} />
                        {headers.map((h) => (
                            <th key={h} style={{ padding: '6px 12px', fontSize: '11px', color: 'var(--text-secondary)' }}>{h}</th>
                        ))}
                        <th colSpan={2} />
                    </tr>
                </thead>
                <tbody>
                    {items.length === 0 && (
                        <tr>
                            <td colSpan={11} style={{ padding: '24px', textAlign: 'center', color: 'var(--text-secondary)' }}>
                                Data tidak ditemukan
                            </td>
                        </tr>
                    )}
                    {items.map((item) => (
                        <tr key={item.id} style={{ borderTop: '1px solid var(--border-color)', cursor: 'pointer' }} onClick={() => onSelectRow(item.id)}>
                            <td style={{ padding: '10px 12px' }}>
                                <input
                                    type="checkbox"
                                    checked={selectedIds.includes(item.id)}
                                    onChange={() => onSelectRow(item.id)}
                                />
                            </td>
                            <td style={{ padding: '10px 12px' }}>
                                <a href={`${base}/detail/${item.id}`} style={{ color: 'var(--primary)', fontWeight: 700 }}>
                                    {item.audit_number}
                                </a>
                            </td>
                            <td style={{ padding: '10px 12px' }}>{item.company?.company_name ?? '-'}</td>
                            <td style={{ padding: '10px 12px' }}>
                                <ul style={{ margin: 0, paddingLeft: '16px' }}>
                                    {(item.auditors ?? []).map((a) => (
                                        <li key={a.id}>{a.name} ({a.role?.name})</li>
                                    ))}
                                </ul>
                            </td>
                            <td style={{ padding: '10px 12px' }}>{item.start_at ? new Date(item.start_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'}</td>
                            <td style={{ padding: '10px 12px' }}>{item.smk3_level_text ?? item.audit_type}</td>
                            <td style={{ padding: '10px 12px', textAlign: 'center' }}>{item.critical ?? '-'}</td>
                            <td style={{ padding: '10px 12px', textAlign: 'center' }}>{item.mayor ?? '-'}</td>
                            <td style={{ padding: '10px 12px', textAlign: 'center' }}>{item.minor ?? '-'}</td>
                            <td style={{ padding: '10px 12px' }}>{item.percent ?? '-'}</td>
                            <td style={{ padding: '10px 12px' }}>{item.status}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

import React from 'react';

export default function OverdueTableCard({ items = [] }) {
    const list = Array.isArray(items) ? items : [];

    const thStyle = {
        fontSize: '10px',
        fontWeight: 700,
        color: '#64748b',
        padding: '8px 10px',
        textAlign: 'left',
        borderBottom: '1px solid #e2e8f0',
        whiteSpace: 'nowrap',
    };

    const tdStyle = {
        fontSize: '11px',
        color: '#000000',
        padding: '8px 10px',
        borderBottom: '1px solid #f1f5f9',
        whiteSpace: 'nowrap',
        verticalAlign: 'middle',
    };

    return (
        <div style={{
            backgroundColor: '#ffffff',
            borderRadius: '14px',
            border: '1px solid #e2e8f0',
            padding: '20px 22px',
            boxShadow: 'var(--shadow-sm)',
            display: 'flex',
            flexDirection: 'column',
        }}>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '14px' }}>
                <h3 style={{ fontSize: '13px', fontWeight: 800, color: '#0f172a', margin: 0 }}>
                    Daftar Temuan Overdue (Top 5)
                </h3>
                <a
                    href="/pica/active-document?status=Overdue"
                    style={{ fontSize: '11px', color: '#2563eb', fontWeight: 600, textDecoration: 'none' }}
                >
                    Lihat Semua →
                </a>
            </div>

            <div style={{ overflowX: 'auto', width: '100%' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                    <thead>
                        <tr>
                            <th style={{ ...thStyle, width: '28px' }}>No.</th>
                            <th style={thStyle}>No. PICA</th>
                            <th style={thStyle}>Subject</th>
                            <th style={thStyle}>Lokasi</th>
                            <th style={thStyle}>Departemen</th>
                            <th style={thStyle}>Due Date</th>
                            <th style={{ ...thStyle, textAlign: 'center' }}>Days</th>
                            <th style={{ ...thStyle, textAlign: 'center' }}>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        {list.length === 0 ? (
                            <tr>
                                <td colSpan={8} style={{ ...tdStyle, textAlign: 'center', color: '#94a3b8', padding: '24px 10px' }}>
                                    Tidak ada data temuan overdue
                                </td>
                            </tr>
                        ) : (
                            list.slice(0, 5).map((row, idx) => (
                                <tr key={row.id || idx} style={{ transition: 'background-color 0.15s ease' }}>
                                    <td style={{ ...tdStyle, color: '#64748b' }}>{row.no ?? (idx + 1)}</td>
                                    <td style={{ ...tdStyle, fontWeight: 700 }}>
                                        <a
                                            href={row.id ? `/pica/detail/${row.id}` : '#'}
                                            style={{ color: 'var(--primary, #153B73)', textDecoration: 'underline' }}
                                        >
                                            {row.identity_id}
                                        </a>
                                    </td>
                                    <td style={tdStyle}>{row.subject}</td>
                                    <td style={tdStyle}>{row.location}</td>
                                    <td style={tdStyle}>{row.department}</td>
                                    <td style={tdStyle}>{row.due_date}</td>
                                    <td style={{ ...tdStyle, textAlign: 'center', color: '#dc2626', fontWeight: 700 }}>
                                        {row.days}
                                    </td>
                                    <td style={{ ...tdStyle, textAlign: 'center' }}>
                                        <span style={{
                                            fontSize: '10px',
                                            fontWeight: 700,
                                            color: '#dc2626',
                                            backgroundColor: '#fee2e2',
                                            padding: '2px 8px',
                                            borderRadius: '10px',
                                            display: 'inline-flex',
                                            alignItems: 'center',
                                            justifyContent: 'center',
                                        }}>
                                            Overdue
                                        </span>
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

import React from 'react';

export default function Top10HorizontalStackedCard({ title, items = [] }) {
    const list = Array.isArray(items) ? items : [];
    const maxVal = Math.max(...list.map(it => it.total || 0), 1);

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
            {/* Header */}
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '8px', flexWrap: 'wrap', gap: '6px' }}>
                <h3 style={{ fontSize: '13px', fontWeight: 800, color: '#0f172a', margin: 0 }}>
                    {title}
                </h3>
                <a
                    href="/pica/active-document"
                    style={{ fontSize: '11px', color: '#2563eb', fontWeight: 600, textDecoration: 'none' }}
                >
                    Lihat Detail →
                </a>
            </div>

            {/* Legend */}
            <div style={{ display: 'flex', alignItems: 'center', gap: '12px', marginBottom: '12px', fontSize: '10px', color: '#64748b' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                    <span style={{ width: '8px', height: '8px', borderRadius: '2px', backgroundColor: '#38BDF8' }} />
                    <span>Open</span>
                </div>
                <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                    <span style={{ width: '8px', height: '8px', borderRadius: '2px', backgroundColor: '#F87171' }} />
                    <span>Overdue</span>
                </div>
                <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                    <span style={{ width: '8px', height: '8px', borderRadius: '2px', backgroundColor: '#4ADE80' }} />
                    <span>Closed</span>
                </div>
            </div>

            {/* Rows */}
            {list.length === 0 ? (
                <div style={{ padding: '36px 0', textAlign: 'center', color: '#94a3b8', fontSize: '12px' }}>
                    Tidak ada data
                </div>
            ) : (
                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                    {list.slice(0, 10).map((row, idx) => {
                        const rank = row.rank ?? (idx + 1);
                        const total = row.total ?? (row.open + row.overdue + row.closed);
                        const openPct = total > 0 ? (row.open / total) * 100 : 0;
                        const overduePct = total > 0 ? (row.overdue / total) * 100 : 0;
                        const closedPct = total > 0 ? (row.closed / total) * 100 : 0;

                        // Width of whole bar relative to max total in list
                        const barWidthPct = Math.min(100, Math.round((total / maxVal) * 100));

                        return (
                            <div key={row.name || idx} style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '11px' }}>
                                <span style={{ width: '12px', color: '#64748b', fontWeight: 600, textAlign: 'right' }}>
                                    {rank}
                                </span>
                                <span style={{
                                    width: '115px',
                                    color: '#334155',
                                    fontWeight: 500,
                                    whiteSpace: 'nowrap',
                                    overflow: 'hidden',
                                    textOverflow: 'ellipsis',
                                }} title={row.name}>
                                    {row.name}
                                </span>

                                <div style={{ flex: 1, backgroundColor: '#f1f5f9', height: '14px', borderRadius: '4px', overflow: 'hidden' }}>
                                    <div style={{
                                        display: 'flex',
                                        width: `${barWidthPct}%`,
                                        height: '100%',
                                        borderRadius: '4px',
                                        overflow: 'hidden',
                                        transition: 'width 0.4s ease',
                                    }}>
                                        <div style={{ width: `${openPct}%`, backgroundColor: '#38BDF8', height: '100%' }} title={`Open: ${row.open}`} />
                                        <div style={{ width: `${overduePct}%`, backgroundColor: '#F87171', height: '100%' }} title={`Overdue: ${row.overdue}`} />
                                        <div style={{ width: `${closedPct}%`, backgroundColor: '#4ADE80', height: '100%' }} title={`Closed: ${row.closed}`} />
                                    </div>
                                </div>

                                <span style={{ width: '28px', fontWeight: 700, color: '#0f172a', textAlign: 'right' }}>
                                    {total}
                                </span>
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
}

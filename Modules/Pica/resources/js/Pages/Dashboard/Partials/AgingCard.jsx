import React from 'react';

function extractBucket(val) {
    if (val && typeof val === 'object') {
        const open = Number(val.open) || 0;
        const overdue = Number(val.overdue) || 0;
        const total = typeof val.total !== 'undefined' ? Number(val.total) : (open + overdue);
        return { open, overdue, total };
    }
    const num = Number(val) || 0;
    return { open: 0, overdue: 0, total: num };
}

export default function AgingCard({ aging }) {
    const b0_7   = extractBucket(aging?.['0_7']);
    const b8_14  = extractBucket(aging?.['8_14']);
    const b15_30 = extractBucket(aging?.['15_30']);
    const b31_60 = extractBucket(aging?.['31_60']);
    const bgt_60 = extractBucket(aging?.['gt_60']);

    const list = [
        { label: '0 - 7 hari',   ...b0_7 },
        { label: '8 - 14 hari',  ...b8_14 },
        { label: '15 - 30 hari', ...b15_30 },
        { label: '31 - 60 hari', ...b31_60 },
        { label: '> 60 hari',    ...bgt_60 },
    ];

    const maxCount = Math.max(...list.map(a => a.total), 1);

    return (
        <div style={{
            backgroundColor: '#ffffff',
            borderRadius: '14px',
            border: '1px solid #e2e8f0',
            padding: '20px 22px',
            boxShadow: 'var(--shadow-sm)',
            display: 'flex',
            flexDirection: 'column',
            justifyContent: 'space-between',
        }}>
            {/* Header & Legend */}
            <div>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '6px' }}>
                    <h3 style={{ fontSize: '13px', fontWeight: 800, color: '#0f172a', margin: 0 }}>
                        Hari Pemenuhan Temuan (Open & Overdue)
                    </h3>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: '12px', marginBottom: '14px', fontSize: '10px', color: '#64748b' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                        <span style={{ width: '8px', height: '8px', borderRadius: '2px', backgroundColor: '#38BDF8' }} />
                        <span>Open</span>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                        <span style={{ width: '8px', height: '8px', borderRadius: '2px', backgroundColor: '#F87171' }} />
                        <span>Overdue</span>
                    </div>
                </div>
            </div>

            {/* Bars container */}
            <div style={{
                display: 'flex',
                alignItems: 'flex-end',
                justifyContent: 'space-between',
                height: '160px',
                paddingTop: '10px',
                gap: '10px',
            }}>
                {list.map((item) => {
                    const hasData = item.total > 0;
                    const heightPct = hasData ? Math.max(18, Math.round((item.total / maxCount) * 100)) : 0;
                    const openPct = hasData ? (item.open / item.total) * 100 : 0;
                    const overduePct = hasData ? (item.overdue / item.total) * 100 : 0;

                    return (
                        <div
                            key={item.label}
                            title={`${item.label} • Total: ${item.total} (Open: ${item.open}, Overdue: ${item.overdue})`}
                            style={{
                                display: 'flex',
                                flexDirection: 'column',
                                alignItems: 'center',
                                flex: 1,
                                height: '100%',
                                justifyContent: 'flex-end',
                                cursor: 'default',
                            }}
                        >
                            <span style={{
                                fontSize: '11px',
                                fontWeight: 800,
                                color: hasData ? '#0f172a' : '#94a3b8',
                                marginBottom: '6px',
                            }}>
                                {item.total}
                            </span>

                            <div style={{
                                width: '100%',
                                maxWidth: '38px',
                                height: hasData ? `${heightPct}%` : '4px',
                                backgroundColor: hasData ? 'transparent' : '#f1f5f9',
                                borderRadius: hasData ? '6px 6px 0 0' : '2px',
                                overflow: 'hidden',
                                display: 'flex',
                                flexDirection: 'column',
                                transition: 'height 0.4s ease',
                            }}>
                                {hasData && (
                                    <>
                                        {/* Overdue (top) */}
                                        {overduePct > 0 && (
                                            <div
                                                style={{
                                                    height: `${overduePct}%`,
                                                    backgroundColor: '#F87171',
                                                    width: '100%',
                                                }}
                                            />
                                        )}
                                        {/* Open (bottom) */}
                                        {openPct > 0 && (
                                            <div
                                                style={{
                                                    height: `${openPct}%`,
                                                    backgroundColor: '#38BDF8',
                                                    width: '100%',
                                                }}
                                            />
                                        )}
                                    </>
                                )}
                            </div>

                            <span style={{
                                fontSize: '10px',
                                color: '#64748b',
                                fontWeight: 500,
                                marginTop: '8px',
                                textAlign: 'center',
                                whiteSpace: 'nowrap',
                            }}>
                                {item.label}
                            </span>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

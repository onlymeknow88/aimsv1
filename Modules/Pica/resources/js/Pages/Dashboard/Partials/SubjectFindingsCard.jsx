import React from 'react';

const DEFAULT_COLORS = [
    '#38BDF8',
    '#60A5FA',
    '#818CF8',
    '#A78BFA',
    '#818CF8',
    '#8B5CF6',
    '#6366F1',
    '#FB923C',
    '#F97316',
    '#38BDF8',
];

export default function SubjectFindingsCard({ subjects = [] }) {
    const list = Array.isArray(subjects) ? subjects : [];
    const maxVal = Math.max(...list.map(s => s.count || 0), 1);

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
                    Temuan Berdasarkan Subject
                </h3>
                <span style={{ fontSize: '11px', color: '#64748b', fontWeight: 600 }}>Top 10</span>
            </div>

            {list.length === 0 ? (
                <div style={{ padding: '36px 0', textAlign: 'center', color: '#94a3b8', fontSize: '12px' }}>
                    Tidak ada data temuan
                </div>
            ) : (
                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', overflowY: 'auto' }}>
                    {list.slice(0, 10).map((item, idx) => {
                        const pct = Math.min(100, Math.round((item.count / maxVal) * 100));
                        const barColor = item.color || DEFAULT_COLORS[idx % DEFAULT_COLORS.length];

                        return (
                            <div key={item.label || idx} style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '11px' }}>
                                <span style={{
                                    width: '135px',
                                    whiteSpace: 'nowrap',
                                    overflow: 'hidden',
                                    textOverflow: 'ellipsis',
                                    color: '#475569',
                                    textAlign: 'right',
                                    fontWeight: 500,
                                }} title={item.label}>
                                    {item.label}
                                </span>

                                <div style={{ flex: 1, backgroundColor: '#f1f5f9', height: '14px', borderRadius: '4px', overflow: 'hidden' }}>
                                    <div style={{
                                        width: `${pct}%`,
                                        height: '100%',
                                        backgroundColor: barColor,
                                        borderRadius: '4px',
                                        transition: 'width 0.4s ease',
                                    }} />
                                </div>

                                <span style={{ width: '28px', fontWeight: 700, color: '#0f172a', textAlign: 'right' }}>
                                    {item.count}
                                </span>
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
}

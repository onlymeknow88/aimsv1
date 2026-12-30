import React from 'react';
import { Doughnut } from 'react-chartjs-2';
import { Chart as ChartJS, ArcElement, Tooltip } from 'chart.js';

ChartJS.register(ArcElement, Tooltip);

const DEFAULT_SEVERITY = [
    { label: 'Critical', count: 0, pct: '0%', color: '#EF4444' },
    { label: 'High', count: 0, pct: '0%', color: '#FB923C' },
    { label: 'Medium', count: 0, pct: '0%', color: '#FACC15' },
    { label: 'Low', count: 0, pct: '0%', color: '#4ADE80' },
];

export default function SeverityCard({ severity, totalCount }) {
    const items = (severity && severity.length > 0) ? severity : DEFAULT_SEVERITY;
    const total = totalCount ?? items.reduce((acc, it) => acc + (it.count || 0), 0);

    const chartData = {
        labels: total > 0 ? items.map(i => i.label) : ['No Data'],
        datasets: [{
            data: total > 0 ? items.map(i => i.count) : [1],
            backgroundColor: total > 0 ? items.map(i => i.color) : ['#f1f5f9'],
            borderWidth: total > 0 ? 2 : 0,
            borderColor: '#ffffff',
            hoverOffset: total > 0 ? 4 : 0,
        }],
    };

    const options = {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (ctx) => ` ${ctx.label}: ${ctx.raw} (${((ctx.raw / total) * 100).toFixed(1)}%)`,
                },
            },
        },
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
            justifyContent: 'space-between',
        }}>
            <h3 style={{ fontSize: '13px', fontWeight: 800, color: '#0f172a', margin: '0 0 16px 0' }}>
                Severity Temuan
            </h3>

            <div style={{ display: 'flex', alignItems: 'center', gap: '20px', flexWrap: 'wrap', justifyContent: 'center' }}>
                {/* Donut with center total */}
                <div style={{ position: 'relative', width: '165px', height: '165px', flexShrink: 0 }}>
                    <Doughnut data={chartData} options={options} />
                    <div style={{
                        position: 'absolute',
                        inset: 0,
                        display: 'flex',
                        flexDirection: 'column',
                        alignItems: 'center',
                        justifyContent: 'center',
                        pointerEvents: 'none',
                    }}>
                        <span style={{ fontSize: '18px', fontWeight: 800, color: '#0f172a', lineHeight: 1.1 }}>
                            {Number(total).toLocaleString('id-ID')}
                        </span>
                        <span style={{ fontSize: '10px', fontWeight: 600, color: '#64748b', marginTop: '2px' }}>
                            Temuan
                        </span>
                    </div>
                </div>

                {/* Legend */}
                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', flex: 1, minWidth: '130px' }}>
                    {items.map((it) => (
                        <div key={it.label} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', fontSize: '11px' }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                <span style={{ width: '8px', height: '8px', borderRadius: '50%', backgroundColor: it.color }} />
                                <span style={{ color: '#64748b', fontWeight: 600 }}>{it.label}</span>
                            </div>
                            <div style={{ display: 'flex', gap: '10px', alignItems: 'center' }}>
                                <span style={{ fontWeight: 800, color: '#0f172a' }}>{it.count}</span>
                                <span style={{ color: '#94a3b8', fontSize: '10px', width: '36px', textAlign: 'right' }}>{it.pct}</span>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}

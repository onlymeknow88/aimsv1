import React from 'react';
import { Doughnut } from 'react-chartjs-2';
import { Chart as ChartJS, ArcElement, Tooltip } from 'chart.js';

ChartJS.register(ArcElement, Tooltip);

export default function StatusDistributionCard({ data, totalCount, companyList = [], selectedCompany, onCompanyChange }) {
    const open = data?.open?.count ?? 0;
    const overdue = data?.overdue?.count ?? 0;
    const closed = data?.closed?.count ?? 0;
    const total = totalCount ?? (open + overdue + closed);

    const openPct = total > 0 ? ((open / total) * 100).toFixed(1).replace('.', ',') + '%' : '0%';
    const overduePct = total > 0 ? ((overdue / total) * 100).toFixed(1).replace('.', ',') + '%' : '0%';
    const closedPct = total > 0 ? ((closed / total) * 100).toFixed(1).replace('.', ',') + '%' : '0%';

    const chartData = {
        labels: total > 0 ? ['Open', 'Overdue', 'Closed'] : ['No Data'],
        datasets: [{
            data: total > 0 ? [open, overdue, closed] : [1],
            backgroundColor: total > 0 ? ['#38BDF8', '#F87171', '#4ADE80'] : ['#f1f5f9'],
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

    const items = [
        { label: 'Open', count: open, pct: openPct, color: '#38BDF8' },
        { label: 'Overdue', count: overdue, pct: overduePct, color: '#F87171' },
        { label: 'Closed', count: closed, pct: closedPct, color: '#4ADE80' },
    ];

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
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '16px' }}>
                <h3 style={{ fontSize: '13px', fontWeight: 800, color: '#0f172a', margin: 0 }}>
                    Distribusi Status Temuan
                </h3>
                <select
                    value={selectedCompany || ''}
                    onChange={(e) => onCompanyChange?.(e.target.value)}
                    style={{
                        padding: '4px 10px',
                        borderRadius: '6px',
                        border: '1px solid #cbd5e1',
                        fontSize: '11px',
                        color: '#334155',
                        backgroundColor: '#fff',
                        cursor: 'pointer',
                        outline: 'none',
                    }}
                >
                    <option value="">Semua Perusahaan</option>
                    {companyList.map((c) => (
                        <option key={c.id || c.name} value={c.id || c.name}>
                            {c.name || c.company_name}
                        </option>
                    ))}
                </select>
            </div>

            <div style={{ display: 'flex', alignItems: 'center', gap: '24px', flexWrap: 'wrap', justifyContent: 'center' }}>
                {/* Donut with center text */}
                <div style={{ position: 'relative', width: '180px', height: '180px', flexShrink: 0 }}>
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
                        <span style={{ fontSize: '20px', fontWeight: 800, color: '#0f172a', lineHeight: 1.1 }}>
                            {Number(total).toLocaleString('id-ID')}
                        </span>
                        <span style={{ fontSize: '10px', fontWeight: 600, color: '#64748b', marginTop: '2px' }}>
                            Temuan
                        </span>
                    </div>
                </div>

                {/* Legend Table */}
                <div style={{ display: 'flex', flexDirection: 'column', gap: '10px', flex: 1, minWidth: '130px' }}>
                    {items.map((it) => (
                        <div key={it.label} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', fontSize: '12px' }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                <span style={{ width: '8px', height: '8px', borderRadius: '50%', backgroundColor: it.color }} />
                                <span style={{ color: '#64748b', fontWeight: 600 }}>{it.label}</span>
                            </div>
                            <div style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
                                <span style={{ fontWeight: 800, color: '#0f172a' }}>{it.count}</span>
                                <span style={{ color: '#94a3b8', fontSize: '11px', width: '38px', textAlign: 'right' }}>{it.pct}</span>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}

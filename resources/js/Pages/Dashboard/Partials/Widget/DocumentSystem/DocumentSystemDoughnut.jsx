import React from 'react';
import {
    Chart as ChartJS,
    ArcElement,
    Tooltip,
    Legend
} from 'chart.js';
import { Doughnut } from 'react-chartjs-2';
import { PieChart } from 'lucide-react';

ChartJS.register(ArcElement, Tooltip, Legend);

export default function DocumentSystemDoughnut({ stats, loading = false }) {
    const breakdown = stats?.status_breakdown || {
        active: 0,
        ongoing: 0,
        draft: 0,
        obsolete: 0,
        total: 0
    };

    const active   = breakdown.active   ?? 0;
    const ongoing  = breakdown.ongoing  ?? 0;
    const draft    = breakdown.draft    ?? 0;
    const obsolete = breakdown.obsolete ?? 0;
    const total    = breakdown.total || (active + ongoing + draft + obsolete);

    const formatPct = (val) => {
        if (!total || val === 0) return '0%';
        const p = (val / total) * 100;
        if (p < 0.1) return '<0.1%';
        if (p < 1) return `${p.toFixed(1)}%`;
        if (p > 99 && p < 100) return `${p.toFixed(1)}%`;
        return `${Math.round(p)}%`;
    };

    const items = [
        { label: 'Active Document', count: active,   pct: formatPct(active),   color: '#2FBF71', bg: 'rgba(47, 191, 113, 0.1)' },
        { label: 'On Review',        count: ongoing,  pct: formatPct(ongoing),  color: '#FF8C24', bg: 'rgba(255, 140, 36, 0.1)' },
        { label: 'Draft',            count: draft,    pct: formatPct(draft),    color: '#153B73', bg: 'rgba(21, 59, 115, 0.1)' },
        { label: 'Obsolete',         count: obsolete, pct: formatPct(obsolete), color: '#F44336', bg: 'rgba(244, 67, 54, 0.1)' },
    ];

    // Bobot visual minimum (~2.5% dari total) agar irisan kecil (<1px) tetap terlihat di diagram
    const minVisual = total * 0.025;
    const chartValues = [active, ongoing, draft, obsolete].map(v => (v > 0 ? Math.max(v, minVisual) : 0));

    const chartData = {
        labels: items.map(i => i.label),
        datasets: [{
            data: chartValues,
            backgroundColor: items.map(i => i.color),
            borderWidth: 1.5,
            borderColor: '#ffffff',
            hoverOffset: 4,
        }],
    };

    const chartOptions = {
        cutout: '72%',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            datalabels: { display: false },
            tooltip: {
                backgroundColor: '#0f172a',
                titleFont: { size: 11, weight: '700' },
                bodyFont: { size: 10 },
                padding: 10,
                cornerRadius: 8,
                callbacks: {
                    label: (ctx) => {
                        const item = items[ctx.dataIndex];
                        return ` ${item.label}: ${item.count.toLocaleString('id-ID')} berkas (${item.pct})`;
                    }
                }
            },
        },
        animation: { duration: 800, easing: 'easeInOutQuart' },
    };

    if (loading) {
        return (
            <div style={{
                backgroundColor: 'var(--card-bg)',
                border: '1px solid var(--border-color)',
                borderRadius: '12px',
                padding: '20px',
                height: '100%',
                minHeight: '340px',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                animation: 'dashboard-pulse 1.8s infinite ease-in-out'
            }}>
                <span style={{ fontSize: '11px', color: 'var(--text-secondary)' }}>Memuat diagram status...</span>
            </div>
        );
    }

    return (
        <div style={{
            backgroundColor: 'var(--card-bg)',
            border: '1px solid var(--border-color)',
            borderRadius: '12px',
            padding: '20px',
            boxShadow: 'var(--shadow-sm)',
            display: 'flex',
            flexDirection: 'column',
            height: '100%',
            minHeight: '340px'
        }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                    <PieChart size={16} style={{ color: 'var(--primary)' }} />
                    <h4 style={{ fontSize: '15px', fontWeight: 700, color: 'var(--text-primary)', margin: 0 }}>
                        Status Alur Dokumen
                    </h4>
                </div>
                <span style={{ fontSize: '12px', color: 'var(--text-secondary)', fontWeight: 600 }}>
                    {total.toLocaleString('id-ID')} Total
                </span>
            </div>

            {/* Konten Bersebelahan: Doughnut di Kiri & Status List di Kanan */}
            <div style={{
                display: 'flex',
                flexDirection: 'row',
                alignItems: 'center',
                gap: '20px',
                flex: 1,
                justifyContent: 'center',
                flexWrap: 'wrap'
            }}>
                {/* Doughnut Chart */}
                <div style={{
                    position: 'relative',
                    width: '205px',
                    height: '205px',
                    flexShrink: 0,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                }}>
                    <div style={{ width: '205px', height: '205px' }}>
                        <Doughnut data={chartData} options={chartOptions} />
                    </div>
                    {/* Center Counter */}
                    <div style={{
                        position: 'absolute',
                        inset: 0,
                        display: 'flex',
                        flexDirection: 'column',
                        alignItems: 'center',
                        justifyContent: 'center',
                        pointerEvents: 'none',
                    }}>
                        <span style={{ fontSize: '28px', fontWeight: 800, color: 'var(--text-primary)', lineHeight: 1 }}>
                            {total.toLocaleString('id-ID')}
                        </span>
                        <span style={{ fontSize: '12px', fontWeight: 600, color: 'var(--text-secondary)', marginTop: '3px' }}>
                            Dokumen
                        </span>
                    </div>
                </div>

                {/* Legend List (Kanan) */}
                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', flex: 1, minWidth: '180px' }}>
                    {items.map(item => (
                        <div key={item.label} style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            padding: '7px 12px',
                            borderRadius: '8px',
                            backgroundColor: 'var(--bg-color, #f8fafc)',
                            border: '1px solid var(--border-color, #e2e8f0)',
                            gap: '6px'
                        }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', minWidth: 0, overflow: 'hidden' }}>
                                <span style={{ width: '10px', height: '10px', borderRadius: '50%', backgroundColor: item.color, flexShrink: 0 }} />
                                <span style={{ fontSize: '12.5px', fontWeight: 600, color: 'var(--text-primary)', whiteSpace: 'nowrap', textOverflow: 'ellipsis', overflow: 'hidden' }}>
                                    {item.label}
                                </span>
                            </div>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '6px', flexShrink: 0 }}>
                                <span style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary)' }}>
                                    {item.count.toLocaleString('id-ID')}
                                </span>
                                <span style={{
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    color: item.color,
                                    backgroundColor: item.bg,
                                    padding: '2px 6px',
                                    borderRadius: '4px'
                                }}>
                                    {item.pct}
                                </span>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}

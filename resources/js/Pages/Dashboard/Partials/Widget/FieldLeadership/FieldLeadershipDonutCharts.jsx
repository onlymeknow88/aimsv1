import { ArcElement, Chart as ChartJS, Legend, Tooltip } from 'chart.js';
import { CheckCircle2, PieChart } from 'lucide-react';
import React, { useMemo } from 'react';

import { Doughnut } from 'react-chartjs-2';

ChartJS.register(ArcElement, Tooltip, Legend);

// ── Sembunyikan tooltip portal saat scroll ────────────────────────────────────
if (typeof window !== 'undefined') {
    window.addEventListener('scroll', () => {
        const tip = document.getElementById('fls-donut-portal-tooltip');
        if (tip) tip.style.opacity = '0';
    }, { passive: true });
}

// ── Portal Tooltip ke document.body agar tidak tertindih / terpotong card ───────
const getOrCreatePortalTooltip = () => {
    if (typeof document === 'undefined') return null;
    let tooltipEl = document.getElementById('fls-donut-portal-tooltip');
    if (!tooltipEl) {
        tooltipEl = document.createElement('div');
        tooltipEl.id = 'fls-donut-portal-tooltip';
        tooltipEl.style.position = 'fixed';
        tooltipEl.style.pointerEvents = 'none';
        tooltipEl.style.backgroundColor = '#0f172a';
        tooltipEl.style.color = '#ffffff';
        tooltipEl.style.borderRadius = '6px';
        tooltipEl.style.padding = '5px 9px';
        tooltipEl.style.fontSize = '11px';
        tooltipEl.style.fontWeight = '600';
        tooltipEl.style.whiteSpace = 'nowrap';
        tooltipEl.style.zIndex = '999999';
        tooltipEl.style.boxShadow = '0 6px 20px rgba(0, 0, 0, 0.35)';
        tooltipEl.style.border = '1px solid rgba(255, 255, 255, 0.15)';
        tooltipEl.style.transition = 'opacity 0.1s ease';
        tooltipEl.style.opacity = '0';
        document.body.appendChild(tooltipEl);
    }
    return tooltipEl;
};

// ── Custom HTML Tooltip: Tampil ke arah luar donat ─────────────────────────────
const externalTooltipHandler = (context) => {
    const { chart, tooltip } = context;
    if (!chart || !chart.canvas) return;

    const tooltipEl = getOrCreatePortalTooltip();
    if (!tooltipEl) return;

    // Sembunyikan jika tidak ada interaksi atau opacity 0
    if (tooltip.opacity === 0 || !tooltip.dataPoints || tooltip.dataPoints.length === 0) {
        tooltipEl.style.opacity = '0';
        return;
    }

    const dataPoint = tooltip.dataPoints[0];
    const dataset = chart.data?.datasets?.[dataPoint.datasetIndex];
    if (!dataset || dataset.isPlaceholder) {
        tooltipEl.style.opacity = '0';
        return;
    }

    const label = chart.data?.labels?.[dataPoint.dataIndex] || dataPoint.label || '';
    const val = Number(dataPoint.raw ?? dataPoint.parsed ?? 0);
    const total = dataset.data.reduce((a, b) => a + (Number(b) || 0), 0);
    const pct = total > 0 ? ((val / total) * 100).toFixed(1) : '0';
    const color = Array.isArray(dataset.backgroundColor)
        ? dataset.backgroundColor[dataPoint.dataIndex]
        : dataset.backgroundColor;

    tooltipEl.innerHTML = `
        <div style="display: flex; align-items: center; gap: 6px;">
            <span style="width: 7px; height: 7px; border-radius: 50%; background-color: ${color || '#153B73'}; flex-shrink: 0;"></span>
            <span>${label}: <strong>${val.toLocaleString('id-ID')}</strong> (${pct}%)</span>
        </div>
    `;

    // Posisi mengarah keluar dari ring doughnut menggunakan viewport bounding rect
    const rect = chart.canvas.getBoundingClientRect();
    const arc = dataPoint.element || chart.getDatasetMeta(dataPoint.datasetIndex)?.data?.[dataPoint.dataIndex];

    if (arc && typeof arc.startAngle === 'number' && typeof arc.endAngle === 'number') {
        const midAngle = (arc.startAngle + arc.endAngle) / 2;
        const outerR = arc.outerRadius || (Math.min(rect.width, rect.height) / 2);
        const cx = typeof arc.x === 'number' ? arc.x : (rect.width / 2);
        const cy = typeof arc.y === 'number' ? arc.y : (rect.height / 2);

        const cos = Math.cos(midAngle);
        const sin = Math.sin(midAngle);
        const anchorDist = outerR + 10;

        const anchorX = rect.left + cx + cos * anchorDist;
        const anchorY = rect.top + cy + sin * anchorDist;

        tooltipEl.style.left = `${anchorX}px`;
        tooltipEl.style.top = `${anchorY}px`;

        // Translasi keluar radial: cos=1 -> 0%, cos=-1 -> -100%, sin=1 -> 0%, sin=-1 -> -100%
        const tx = -50 + cos * 50;
        const ty = -50 + sin * 50;
        tooltipEl.style.transform = `translate(${tx}%, ${ty}%)`;
    } else {
        tooltipEl.style.left = `${rect.left + tooltip.caretX}px`;
        tooltipEl.style.top = `${rect.top + tooltip.caretY}px`;
        tooltipEl.style.transform = 'translate(-50%, -100%)';
    }

    tooltipEl.style.opacity = '1';
};

// ── Skeleton ──────────────────────────────────────────────────────────────────
function SkeletonDonut() {
    return (
        <div style={{
            display: 'flex',
            flexDirection: 'column',
            alignItems: 'center',
            gap: '14px',
            padding: '16px 18px',
            backgroundColor: 'var(--card-bg, #ffffff)',
            border: '1px solid var(--border-color, #e2e8f0)',
            borderRadius: '12px',
            animation: 'dashboard-pulse 1.8s infinite ease-in-out',
            flex: 1,
            boxSizing: 'border-box',
        }}>
            <div style={{ width: '60%', height: '14px', borderRadius: '4px', backgroundColor: '#e2e8f0', alignSelf: 'flex-start' }} />
            <div style={{ width: 150, height: 150, borderRadius: '50%', backgroundColor: '#e2e8f0', margin: '10px 0' }} />
            <div style={{ width: '100%', height: '12px', borderRadius: '4px', backgroundColor: '#e2e8f0' }} />
            <div style={{ width: '100%', height: '12px', borderRadius: '4px', backgroundColor: '#e2e8f0' }} />
            <div style={{ width: '100%', height: '12px', borderRadius: '4px', backgroundColor: '#e2e8f0' }} />
        </div>
    );
}

export default function FieldLeadershipDonutCharts({ stats, loading }) {
    const findingsStatus = stats?.findings_status;
    const distribution = stats?.activity_distribution;

    // ── 1. Data Donut: Status Tindak Lanjut ──────────────────────────────────
    const findingsChartData = useMemo(() => {
        const items = findingsStatus?.items || [
            { label: 'Closed', count: 0, color: '#2FBF71' },
            { label: 'Open', count: 0, color: '#153B73' },
            { label: 'Overdue', count: 0, color: '#F44336' },
        ];
        const counts = items.map(i => i.count || 0);
        const hasData = counts.some(c => c > 0);

        return {
            labels: items.map(i => i.label),
            datasets: [
                {
                    data: hasData ? counts : [1],
                    backgroundColor: hasData ? items.map(i => i.color) : ['#e2e8f0'],
                    borderWidth: 0,
                    hoverOffset: hasData ? 4 : 0,
                    isPlaceholder: !hasData,
                },
            ],
        };
    }, [findingsStatus]);

    // ── 2. Data Donut: Distribusi Program ───────────────────────────────────
    const distributionChartData = useMemo(() => {
        const items = distribution?.items || [
            { code: 'PTO', count: 0, color: '#153B73' },
            { code: 'TTT', count: 0, color: '#FF8C24' },
            { code: 'HR',  count: 0, color: '#2FBF71' },
        ];
        const counts = items.map(i => i.count || 0);
        const hasData = counts.some(c => c > 0);

        return {
            labels: items.map(i => i.code || i.name),
            datasets: [
                {
                    data: hasData ? counts : [1],
                    backgroundColor: hasData ? items.map(i => i.color) : ['#e2e8f0'],
                    borderWidth: 0,
                    hoverOffset: hasData ? 4 : 0,
                    isPlaceholder: !hasData,
                },
            ],
        };
    }, [distribution]);

    const commonDonutOptions = useMemo(() => ({
        cutout: '72%',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            datalabels: { display: false },
            legend: { display: false },
            tooltip: {
                enabled: false,
                external: externalTooltipHandler,
            },
        },
        animation: { duration: 600, easing: 'easeInOutQuart' },
    }), []);

    if (loading) {
        return (
            <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))',
                gap: '16px',
                width: '100%',
            }}>
                <SkeletonDonut />
                <SkeletonDonut />
            </div>
        );
    }

    const totalFindings = findingsStatus?.total ?? 0;
    const completionRate = findingsStatus?.completion_rate ?? 0;
    const totalActivities = distribution?.total ?? (stats?.kpi?.total_activities ?? 0);

    return (
        <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))',
            gap: '16px',
            width: '100%',
        }}>
            {/* ── CARD 1: Tindak Lanjut Temuan ──────────────────────────────── */}
            <div style={{
                backgroundColor: 'var(--card-bg, #ffffff)',
                border: '1px solid var(--border-color, #e2e8f0)',
                borderRadius: '12px',
                padding: '16px 18px',
                boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.02))',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
                    <div style={{
                        width: '26px',
                        height: '26px',
                        borderRadius: '6px',
                        backgroundColor: '#ecfdf5',
                        color: '#059669',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        flexShrink: 0,
                    }}>
                        <CheckCircle2 size={14} />
                    </div>
                    <div>
                        <h4 style={{
                            fontSize: '14px',
                            fontWeight: 700,
                            color: 'var(--text-primary, #0f172a)',
                            margin: 0,
                            textTransform: 'uppercase',
                            letterSpacing: '0.4px',
                        }}>
                            Tindak Lanjut Temuan
                        </h4>
                        <span style={{ fontSize: '12px', color: 'var(--text-secondary, #64748b)' }}>
                            Status penyelesaian temuan risiko
                        </span>
                    </div>
                </div>

                {/* Donut Chart di atas */}
                <div
                    style={{
                        position: 'relative',
                        width: '155px',
                        height: '155px',
                        margin: '8px auto 14px auto',
                        flexShrink: 0,
                    }}
                    onMouseLeave={() => {
                        const tip = document.getElementById('fls-donut-portal-tooltip');
                        if (tip) tip.style.opacity = '0';
                    }}
                >
                    <Doughnut data={findingsChartData} options={commonDonutOptions} />
                    <div style={{
                        position: 'absolute',
                        inset: 0,
                        display: 'flex',
                        flexDirection: 'column',
                        alignItems: 'center',
                        justifyContent: 'center',
                        pointerEvents: 'none',
                    }}>
                        <span style={{ fontSize: '26px', fontWeight: 800, color: '#047857', lineHeight: 1 }}>
                            {completionRate}%
                        </span>
                        <span style={{ fontSize: '11px', color: '#64748b', fontWeight: 700, marginTop: '3px', textTransform: 'uppercase', letterSpacing: '0.4px' }}>
                            SELESAI
                        </span>
                    </div>
                </div>

                {/* Legend & breakdown di bawah */}
                <div style={{
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '7px',
                    width: '100%',
                    borderTop: '1px solid #f1f5f9',
                    paddingTop: '12px',
                }}>
                    {(findingsStatus?.items || []).map((item, idx) => (
                        <div key={idx} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', fontSize: '12.5px' }}>
                            <span style={{ display: 'flex', alignItems: 'center', gap: '8px', color: 'var(--text-secondary, #64748b)' }}>
                                <span style={{ width: 8, height: 8, borderRadius: '50%', backgroundColor: item.color, flexShrink: 0 }} />
                                {item.label}
                            </span>
                            <span style={{ fontWeight: 700, color: 'var(--text-primary, #0f172a)' }}>
                                {item.count.toLocaleString('id-ID')} <span style={{ fontWeight: 500, color: '#64748b', fontSize: '12px' }}>({item.pct}%)</span>
                            </span>
                        </div>
                    ))}
                    <div style={{
                        borderTop: '1px dashed #e2e8f0',
                        paddingTop: '7px',
                        marginTop: '2px',
                        display: 'flex',
                        justifyContent: 'space-between',
                        fontSize: '12.5px',
                        fontWeight: 700,
                    }}>
                        <span style={{ color: '#64748b' }}>Total Temuan</span>
                        <span style={{ color: '#0f172a' }}>{totalFindings.toLocaleString('id-ID')}</span>
                    </div>
                </div>
            </div>

            {/* ── CARD 2: Distribusi Program ────────────────────────────────── */}
            <div style={{
                backgroundColor: 'var(--card-bg, #ffffff)',
                border: '1px solid var(--border-color, #e2e8f0)',
                borderRadius: '12px',
                padding: '16px 18px',
                boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.02))',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
                    <div style={{
                        width: '26px',
                        height: '26px',
                        borderRadius: '6px',
                        backgroundColor: 'rgba(21, 59, 115, 0.08)',
                        color: 'var(--primary)',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        flexShrink: 0,
                    }}>
                        <PieChart size={14} />
                    </div>
                    <div>
                        <h4 style={{
                            fontSize: '14px',
                            fontWeight: 700,
                            color: 'var(--text-primary, #0f172a)',
                            margin: 0,
                            textTransform: 'uppercase',
                            letterSpacing: '0.4px',
                        }}>
                            Distribusi Program
                        </h4>
                        <span style={{ fontSize: '12px', color: 'var(--text-secondary, #64748b)' }}>
                            Porsi PTO, TTT, HR
                        </span>
                    </div>
                </div>

                {/* Donut Chart di atas */}
                <div
                    style={{
                        position: 'relative',
                        width: '155px',
                        height: '155px',
                        margin: '8px auto 14px auto',
                        flexShrink: 0,
                    }}
                    onMouseLeave={() => {
                        const tip = document.getElementById('fls-donut-portal-tooltip');
                        if (tip) tip.style.opacity = '0';
                    }}
                >
                    <Doughnut data={distributionChartData} options={commonDonutOptions} />
                    <div style={{
                        position: 'absolute',
                        inset: 0,
                        display: 'flex',
                        flexDirection: 'column',
                        alignItems: 'center',
                        justifyContent: 'center',
                        pointerEvents: 'none',
                    }}>
                        <span style={{ fontSize: '26px', fontWeight: 800, color: 'var(--primary, #153B73)', lineHeight: 1 }}>
                            {totalActivities.toLocaleString('id-ID')}
                        </span>
                        <span style={{ fontSize: '11px', color: '#64748b', fontWeight: 700, marginTop: '3px', textTransform: 'uppercase', letterSpacing: '0.4px' }}>
                            TOTAL
                        </span>
                    </div>
                </div>

                {/* Legend & breakdown di bawah */}
                <div style={{
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '7px',
                    width: '100%',
                    borderTop: '1px solid #f1f5f9',
                    paddingTop: '12px',
                }}>
                    {(distribution?.items || []).map((item, idx) => (
                        <div key={idx} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', fontSize: '12.5px' }}>
                            <span style={{ display: 'flex', alignItems: 'center', gap: '8px', color: 'var(--text-secondary, #64748b)' }}>
                                <span style={{ width: 8, height: 8, borderRadius: '50%', backgroundColor: item.color, flexShrink: 0 }} />
                                {item.code || item.name}
                            </span>
                            <span style={{ fontWeight: 700, color: 'var(--text-primary, #0f172a)' }}>
                                {item.count.toLocaleString('id-ID')} <span style={{ fontWeight: 500, color: '#64748b', fontSize: '12px' }}>({item.pct}%)</span>
                            </span>
                        </div>
                    ))}
                    <div style={{
                        borderTop: '1px dashed #e2e8f0',
                        paddingTop: '7px',
                        marginTop: '2px',
                        display: 'flex',
                        justifyContent: 'space-between',
                        fontSize: '12.5px',
                        fontWeight: 700,
                    }}>
                        <span style={{ color: '#64748b' }}>Total Observasi</span>
                        <span style={{ color: '#0f172a' }}>{totalActivities.toLocaleString('id-ID')}</span>
                    </div>
                </div>
            </div>
        </div>
    );
}

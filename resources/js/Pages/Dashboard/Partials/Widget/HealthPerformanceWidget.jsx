import {
    BarController,
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import React, { useMemo } from 'react';
import { Heart, RefreshCw } from 'lucide-react';

import { Chart } from 'react-chartjs-2';
import ChartDataLabels from 'chartjs-plugin-datalabels';
import useWidgetStats from '../../Hooks/useWidgetStats';

ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
    BarController,
    PointElement,
    LineElement,
    LineController,
    Legend,
    Tooltip
);

const METRIC_CONFIG = [
    {
        key: 'rkk',
        label: 'RKK',
        fullName: 'Rasio Kelayakan Kerja',
        color: '#153B73',
        bg: 'rgba(21, 59, 115, 0.08)',
        border: 'rgba(21, 59, 115, 0.2)',
        threshold: 85,
        thresholdOp: '>=',
        thresholdLabel: 'Target',
        thresholdColor: '#16a34a',
        unit: '%',
    },
    {
        key: 'cmr',
        label: 'CMR',
        fullName: 'Crude Morbidity Rate',
        color: '#2D7FF9',
        bg: 'rgba(45, 127, 249, 0.08)',
        border: 'rgba(45, 127, 249, 0.2)',
        threshold: 9.5,
        thresholdOp: '<=',
        thresholdLabel: 'Threshold',
        thresholdColor: '#ef4444',
        unit: '%',
    },
    {
        key: 'mmr',
        label: 'MFR',
        fullName: 'Morbidity Frequency Rate',
        color: '#FF8C24',
        bg: 'rgba(255, 140, 36, 0.08)',
        border: 'rgba(255, 140, 36, 0.2)',
        threshold: 482.71,
        thresholdOp: '<=',
        thresholdLabel: 'Threshold',
        thresholdColor: '#ef4444',
        unit: '',
    },
    {
        key: 'ssr',
        label: 'SSR',
        fullName: 'Spell Severity Rate',
        color: '#0D9488',
        bg: 'rgba(13, 148, 136, 0.08)',
        border: 'rgba(13, 148, 136, 0.2)',
        threshold: 2.00,
        thresholdOp: '<=',
        thresholdLabel: 'Threshold',
        thresholdColor: '#ef4444',
        unit: '',
    },
    {
        key: 'asr',
        label: 'ASR',
        fullName: 'Absence Severity Rate',
        color: '#F44336',
        bg: 'rgba(244, 67, 54, 0.08)',
        border: 'rgba(244, 67, 54, 0.2)',
        threshold: 452.19,
        thresholdOp: '<=',
        thresholdLabel: 'Threshold',
        thresholdColor: '#ef4444',
        unit: '',
    },
];

function MetricComboChart({
    label,
    color,
    data = [],
    ytdData = [],
    monthLabels = [],
    threshold = null,
    thresholdLabel = 'Threshold',
    thresholdColor = '#ef4444',
    unit = '',
}) {
    const hasYtd = useMemo(() => ytdData.some((v) => v !== null && v !== undefined), [ytdData]);

    const chartData = useMemo(() => {
        const datasets = [
            {
                type: 'bar',
                label: `${label} Bulanan`,
                data,
                backgroundColor: color,
                borderRadius: 6,
                borderWidth: 0,
                barPercentage: 0.75,
                categoryPercentage: 0.85,
                maxBarThickness: 34,
                order: 2,
                datalabels: {
                    display: (ctx) => {
                        const v = ctx.dataset.data[ctx.dataIndex];
                        return v !== undefined && v !== null && Number(v) > 0;
                    },
                    anchor: 'end',
                    align: 'top',
                    offset: 3,
                    color: '#ffffff',
                    backgroundColor: color,
                    borderRadius: 4,
                    padding: { top: 2, bottom: 2, left: 4, right: 4 },
                    formatter: (v) => (v !== undefined && v !== null ? Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }) : ''),
                    font: { size: 11.5, family: 'Inter, sans-serif', weight: '700' },
                    clip: false,
                },
            },
        ];

        if (hasYtd) {
            datasets.push({
                type: 'line',
                label: `${label} YTD`,
                data: ytdData,
                borderColor: '#0f172a',
                backgroundColor: 'rgba(15, 23, 42, 0.05)',
                borderWidth: 2.2,
                pointRadius: (ctx) => (ctx.dataset.data[ctx.dataIndex] !== null && ctx.dataset.data[ctx.dataIndex] !== undefined ? 4 : 0),
                pointHoverRadius: (ctx) => (ctx.dataset.data[ctx.dataIndex] !== null && ctx.dataset.data[ctx.dataIndex] !== undefined ? 6 : 0),
                pointHitRadius: (ctx) => (ctx.dataset.data[ctx.dataIndex] !== null && ctx.dataset.data[ctx.dataIndex] !== undefined ? 8 : 0),
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#0f172a',
                pointBorderWidth: 2,
                tension: 0.3,
                spanGaps: true,
                fill: false,
                order: 1,
                datalabels: {
                    display: (ctx) => {
                        const v = ctx.dataset.data[ctx.dataIndex];
                        return v !== undefined && v !== null;
                    },
                    anchor: 'center',
                    align: 'top',
                    offset: 6,
                    color: '#ffffff',
                    backgroundColor: '#0f172a',
                    borderRadius: 4,
                    padding: { top: 2, bottom: 2, left: 4, right: 4 },
                    formatter: (v) => (v !== undefined && v !== null ? Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }) : ''),
                    font: { size: 10.5, family: 'Inter, sans-serif', weight: '700' },
                    clip: false,
                },
            });
        }

        if (threshold !== null && threshold !== undefined && monthLabels.length > 0) {
            datasets.push({
                type: 'line',
                label: `${thresholdLabel} (${threshold}${unit})`,
                data: monthLabels.map(() => threshold),
                borderColor: thresholdColor,
                borderWidth: 2,
                borderDash: [6, 4],
                pointRadius: 0,
                pointHoverRadius: 0,
                pointHitRadius: 0,
                fill: false,
                order: 0,
                datalabels: {
                    display: false,
                },
            });
        }

        return {
            labels: monthLabels,
            datasets,
        };
    }, [label, color, data, ytdData, monthLabels, hasYtd, threshold, thresholdLabel, thresholdColor, unit]);

    const options = useMemo(() => ({
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { top: 28, left: 6, right: 12, bottom: 4 } },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    title: (ctx) => `Bulan: ${ctx[0].label}`,
                    label: (ctx) => {
                        const val = ctx.parsed.y;
                        if (val === null || val === undefined) return null;
                        return ` ${ctx.dataset.label}: ${Number(val).toFixed(2)}${unit}`;
                    },
                },
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { font: { size: 12, weight: '700' }, color: '#334155' },
            },
            y: {
                beginAtZero: true,
                suggestedMax: threshold && unit === '%' && threshold > 50 ? 105 : undefined,
                grace: '20%',
                grid: { color: '#f1f5f9' },
                ticks: {
                    font: { size: 11, weight: '600' },
                    color: '#64748b',
                    callback: (v) => Number(v).toFixed(2),
                },
            },
        },
    }), [label, color, threshold, unit]);

    return (
        <div style={{ position: 'relative', height: '240px', width: '100%' }}>
            <Chart type="bar" data={chartData} options={options} plugins={[ChartDataLabels]} />
        </div>
    );
}

function SkeletonMetricCard() {
    return (
        <div style={{ border: '1px solid #e2e8f0', borderRadius: '12px', padding: '16px', backgroundColor: '#fafbfc' }}>
            <div style={{ width: '80px', height: '14px', borderRadius: '4px', backgroundColor: '#e2e8f0', marginBottom: '8px' }} />
            <div style={{ width: '140px', height: '10px', borderRadius: '4px', backgroundColor: '#e2e8f0', marginBottom: '16px' }} />
            <div style={{ height: '200px', backgroundColor: '#f1f5f9', borderRadius: '8px' }} />
        </div>
    );
}

export default function HealthPerformanceWidget({ filters = {} }) {
    const { stats, loading, error, refetch } = useWidgetStats('/api/dashboard/health-performance/stats', filters);
    const monthLabels = stats?.monthLabels ?? [];
    const trendDatasets = stats?.trendDatasets ?? [];
    const summaryList = stats?.summary ?? [];
    const isEmpty = !loading && !error && monthLabels.length === 0;

    return (
        <section aria-label="Health Performance" style={{
            backgroundColor: 'var(--card-bg, #fff)',
            border: '1px solid var(--border-color, #e2e8f0)',
            borderRadius: '16px', padding: '24px',
            boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.06))',
            width: '100%', boxSizing: 'border-box',
        }}>
            {/* Header */}
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <Heart size={18} aria-hidden="true" style={{ color: 'var(--primary)' }} />
                    <h2 style={{ fontSize: '15px', fontWeight: 800, color: 'var(--text-primary, #1e293b)', margin: 0, textTransform: 'uppercase', letterSpacing: '0.4px' }}>
                        Health Performance
                    </h2>
                </div>
                {loading && <RefreshCw size={14} aria-hidden="true" style={{ color: 'var(--text-secondary)', animation: 'dashboard-spin 1s linear infinite' }} aria-label="Memuat" />}
            </div>

            <span style={{ fontSize: '13px', fontWeight: 700, color: '#475569', textTransform: 'uppercase', letterSpacing: '.4px', display: 'block', marginBottom: '16px' }}>
                Health Performance PT AMI
            </span>

            {error ? (
                <div role="alert" style={{ textAlign: 'center', padding: '32px', color: 'var(--text-secondary)', fontSize: '13px' }}>
                    Gagal memuat data Health Performance.{' '}
                    <button type="button" onClick={refetch} style={{ color: 'var(--primary)', background: 'none', border: 'none', cursor: 'pointer', fontWeight: 600, minHeight: '44px', padding: '6px 12px' }}>Coba lagi</button>
                </div>
            ) : isEmpty ? (
                <div style={{ textAlign: 'center', padding: '32px', color: 'var(--text-secondary)', fontSize: '13px' }}>Belum ada data Health Performance.</div>
            ) : (
                /* Grid 5 chart terpisah (RKK, CMR, MFR, SSR, ASR) */
                <div
                    className="health-metrics-grid"
                    style={{
                        display: 'grid',
                        gridTemplateColumns: '1fr 1fr',
                        gap: '20px',
                    }}
                >
                    {METRIC_CONFIG.map((metric) => {
                        const ds = trendDatasets.find((d) => d.key === metric.key || d.label === metric.label);
                        const sum = summaryList.find((s) => s.key === metric.key || s.label === metric.label);
                        const latestVal = sum?.value !== undefined ? Number(sum.value).toFixed(2) : null;
                        const hasYtd = Boolean(ds?.ytdData && ds.ytdData.some((v) => v !== null && v !== undefined));

                        return (
                            <div
                                key={metric.key}
                                style={{
                                    backgroundColor: '#fff',
                                    border: '1px solid #e2e8f0',
                                    borderRadius: '12px',
                                    padding: '16px',
                                    display: 'flex',
                                    flexDirection: 'column',
                                    boxShadow: '0 1px 3px rgba(0,0,0,0.03)',
                                }}
                            >
                                {/* Card Header */}
                                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '8px' }}>
                                    <div>
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                                            <span style={{
                                                display: 'inline-block',
                                                width: '8px',
                                                height: '8px',
                                                borderRadius: '50%',
                                                backgroundColor: metric.color,
                                            }} />
                                            <h3 style={{ fontSize: '15px', fontWeight: 800, color: '#0f172a', margin: 0 }}>
                                                {metric.label}
                                            </h3>
                                        </div>
                                        <span style={{ fontSize: '12px', color: '#64748b', marginTop: '2px', display: 'block' }}>
                                            {metric.fullName}
                                        </span>
                                    </div>
                                    {metric.threshold !== undefined && metric.threshold !== null && (
                                        <div style={{
                                            backgroundColor: metric.thresholdColor === '#16a34a' ? '#f0fdf4' : '#fef2f2',
                                            border: `1px solid ${metric.thresholdColor === '#16a34a' ? '#bbf7d0' : '#fecaca'}`,
                                            borderRadius: '6px',
                                            padding: '3px 8px',
                                            fontSize: '11.5px',
                                            fontWeight: 700,
                                            color: metric.thresholdColor || '#dc2626',
                                        }}>
                                            {metric.thresholdLabel || 'Threshold'}: {metric.thresholdOp || '≥'}{metric.threshold}{metric.unit ?? ''}
                                        </div>
                                    )}
                                </div>

                                {/* Mini Legend */}
                                <div style={{ display: 'flex', alignItems: 'center', gap: '14px', marginBottom: '8px', flexWrap: 'wrap' }}>
                                    <div style={{ display: 'flex', alignItems: 'center', gap: '5px', fontSize: '11.5px', fontWeight: 600, color: '#64748b' }}>
                                        <span style={{ width: '10px', height: '10px', borderRadius: '2px', backgroundColor: metric.color }} />
                                        <span>Bulanan</span>
                                    </div>
                                    {hasYtd && (
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '5px', fontSize: '11.5px', fontWeight: 600, color: '#0f172a' }}>
                                            <span style={{ width: '14px', height: '2px', backgroundColor: '#0f172a', position: 'relative', display: 'inline-flex', alignItems: 'center', justifyContent: 'center' }}>
                                                <span style={{ width: '5px', height: '5px', borderRadius: '50%', backgroundColor: '#0f172a' }} />
                                            </span>
                                            <span>YTD</span>
                                        </div>
                                    )}
                                    {metric.threshold && (
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '5px', fontSize: '11.5px', fontWeight: 600, color: metric.thresholdColor || '#ef4444' }}>
                                            <span style={{
                                                width: '14px',
                                                height: '0',
                                                borderTop: `2px dashed ${metric.thresholdColor || '#ef4444'}`,
                                                display: 'inline-block',
                                            }} />
                                            <span>{metric.thresholdLabel || 'Threshold'} ({metric.threshold}{metric.unit ?? ''})</span>
                                        </div>
                                    )}
                                </div>

                                {/* Chart */}
                                {loading ? (
                                    <SkeletonMetricCard />
                                ) : (
                                    <MetricComboChart
                                        label={metric.label}
                                        color={metric.color}
                                        data={ds?.data ?? []}
                                        ytdData={ds?.ytdData ?? []}
                                        monthLabels={monthLabels}
                                        threshold={metric.threshold}
                                        thresholdLabel={metric.thresholdLabel || 'Threshold'}
                                        thresholdColor={metric.thresholdColor || '#ef4444'}
                                        unit={metric.unit ?? ''}
                                    />
                                )}
                            </div>
                        );
                    })}
                </div>
            )}
        </section>
    );
}

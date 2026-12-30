import React, { useMemo, useState } from 'react';
import {
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Tooltip,
} from 'chart.js';
import { Bar } from 'react-chartjs-2';
import { AlertOctagon, ShieldAlert, AlertTriangle } from 'lucide-react';

ChartJS.register(CategoryScale, LinearScale, BarElement, Tooltip, Legend);

const THEME = {
    orange: '#FF8C24',
    info: '#2D7FF9',
    blue: '#153B73',
    green: '#2FBF71',
    red: '#F44336',
};

// ── Skeleton Loader ───────────────────────────────────────────────────────────
function RankingSkeleton() {
    return (
        <div style={{
            height: '240px',
            display: 'flex',
            flexDirection: 'column',
            gap: '12px',
            padding: '16px',
            animation: 'dashboard-pulse 1.8s infinite ease-in-out',
        }}>
            {[70, 50, 90, 60, 40].map((w, i) => (
                <div key={i} style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <div style={{ width: '60px', height: '10px', backgroundColor: '#e2e8f0', borderRadius: '4px' }} />
                    <div style={{ width: `${w}%`, height: '14px', backgroundColor: '#e2e8f0', borderRadius: '4px' }} />
                </div>
            ))}
        </div>
    );
}

export default function FieldLeadershipTopRankings({ stats, loading }) {
    const [riskTab, setRiskTab] = useState('semua');

    const topKta = stats?.top_kta || [];
    const topTta = stats?.top_tta || [];
    const riskLevels = stats?.risk_levels || [];

    // ── 1. Top KTA Data ───────────────────────────────────────────────────────
    const topKtaData = useMemo(() => {
        return {
            labels: topKta.map(i => (i.code ? `${i.code} - ${i.name}` : i.name)),
            datasets: [
                {
                    label: 'Temuan KTA',
                    data: topKta.map(i => i.total || 0),
                    backgroundColor: THEME.orange,
                    borderRadius: 4,
                    barPercentage: 0.7,
                },
            ],
        };
    }, [topKta]);

    // ── 2. Top TTA Data ───────────────────────────────────────────────────────
    const topTtaData = useMemo(() => {
        return {
            labels: topTta.map(i => (i.code ? `${i.code} - ${i.name}` : i.name)),
            datasets: [
                {
                    label: 'Temuan TTA',
                    data: topTta.map(i => i.total || 0),
                    backgroundColor: THEME.info,
                    borderRadius: 4,
                    barPercentage: 0.7,
                },
            ],
        };
    }, [topTta]);

    // ── 3. Tingkat Risiko Temuan Data ─────────────────────────────────────────
    const riskLevelsData = useMemo(() => {
        const defaultLevels = [
            { code: 'L', name: 'Risiko Rendah',   total: 0, pto: 0, ttt: 0, hr: 0, color: '#2FBF71' },
            { code: 'M', name: 'Risiko Menengah', total: 0, pto: 0, ttt: 0, hr: 0, color: '#F5A623' },
            { code: 'H', name: 'Risiko Tinggi',   total: 0, pto: 0, ttt: 0, hr: 0, color: '#FF8C24' },
            { code: 'C', name: 'Risiko Kritis',   total: 0, pto: 0, ttt: 0, hr: 0, color: '#F44336' },
        ];
        const raw = riskLevels.length > 0 ? riskLevels : defaultLevels;
        const filtered = raw.filter(i => i.code !== 'N/A' && i.name !== 'Not Applicable');
        const isAll = riskTab === 'semua';

        return {
            labels: filtered.map(i => i.name),
            datasets: [
                {
                    label: 'Jumlah Temuan',
                    data: filtered.map(i => (isAll ? (i.total || 0) : (i[riskTab] || 0))),
                    backgroundColor: filtered.map(i => i.color || THEME.blue),
                    borderRadius: 4,
                    barPercentage: 0.65,
                },
            ],
        };
    }, [riskLevels, riskTab]);

    const horizontalBarOptions = {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
            datalabels: { display: false },
            legend: { display: false },
            tooltip: {
                backgroundColor: '#10233F',
                titleFont: { size: 12, family: 'Inter, sans-serif', weight: 'bold' },
                bodyFont: { size: 11, family: 'Inter, sans-serif' },
                padding: 8,
                cornerRadius: 6,
                callbacks: {
                    label: ctx => ` ${ctx.parsed.x} temuan`,
                },
            },
        },
        scales: {
            x: {
                beginAtZero: true,
                grid: { color: '#f1f5f9' },
                ticks: { precision: 0, color: '#64748b', font: { size: 11 } },
            },
            y: {
                grid: { display: false },
                ticks: {
                    color: '#475569',
                    font: { size: 11.5 },
                    callback: function (val) {
                        const label = this.getLabelForValue(val);
                        return typeof label === 'string' && label.length > 25
                            ? label.slice(0, 25) + '…'
                            : label;
                    },
                },
            },
        },
    };

    const riskBarOptions = {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
            datalabels: { display: false },
            legend: { display: false },
            tooltip: {
                backgroundColor: '#10233F',
                titleFont: { size: 12, family: 'Inter, sans-serif', weight: 'bold' },
                bodyFont: { size: 11, family: 'Inter, sans-serif' },
                padding: 8,
                cornerRadius: 6,
                callbacks: {
                    label: ctx => ` ${ctx.parsed.x} temuan`,
                },
            },
        },
        scales: {
            x: {
                beginAtZero: true,
                grid: { color: '#f1f5f9' },
                ticks: { precision: 0, color: '#64748b', font: { size: 11 } },
            },
            y: {
                grid: { display: false },
                ticks: {
                    color: '#334155',
                    font: { size: 12, weight: '600' },
                },
            },
        },
    };

    if (loading) {
        return (
            <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))',
                gap: '16px',
            }}>
                <RankingSkeleton />
                <RankingSkeleton />
                <RankingSkeleton />
            </div>
        );
    }

    return (
        <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))',
            gap: '16px',
            width: '100%',
        }}>
            {/* ── CARD 1: Top 10 Jenis KTA ──────────────────────────────────── */}
            <div style={{
                backgroundColor: 'var(--card-bg, #ffffff)',
                border: '1px solid var(--border-color, #e2e8f0)',
                borderRadius: '12px',
                padding: '16px 18px',
                boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.02))',
                display: 'flex',
                flexDirection: 'column',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '12px' }}>
                    <div style={{
                        width: '26px',
                        height: '26px',
                        borderRadius: '6px',
                        backgroundColor: '#fffbeb',
                        color: THEME.orange,
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        flexShrink: 0
                    }}>
                        <AlertTriangle size={14} />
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
                            Top 10 Jenis KTA
                        </h4>
                        <span style={{ fontSize: '12px', color: 'var(--text-secondary, #64748b)' }}>
                            Kondisi Tidak Aman paling sering dilaporkan
                        </span>
                    </div>
                </div>

                <div style={{ flex: 1, minHeight: '210px', position: 'relative' }}>
                    {topKta.length === 0 ? (
                        <div style={{
                            height: '100%',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            color: 'var(--text-muted, #94a3b8)',
                            fontSize: '13px',
                        }}>
                            Tidak ada data temuan KTA
                        </div>
                    ) : (
                        <Bar data={topKtaData} options={horizontalBarOptions} />
                    )}
                </div>
            </div>

            {/* ── CARD 2: Top 10 Jenis TTA ──────────────────────────────────── */}
            <div style={{
                backgroundColor: 'var(--card-bg, #ffffff)',
                border: '1px solid var(--border-color, #e2e8f0)',
                borderRadius: '12px',
                padding: '16px 18px',
                boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.02))',
                display: 'flex',
                flexDirection: 'column',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '12px' }}>
                    <div style={{
                        width: '26px',
                        height: '26px',
                        borderRadius: '6px',
                        backgroundColor: '#f5f3ff',
                        color: THEME.purple,
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        flexShrink: 0
                    }}>
                        <ShieldAlert size={14} />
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
                            Top 10 Jenis TTA
                        </h4>
                        <span style={{ fontSize: '12px', color: 'var(--text-secondary, #64748b)' }}>
                            Tindakan Tidak Aman paling sering diamati
                        </span>
                    </div>
                </div>

                <div style={{ flex: 1, minHeight: '210px', position: 'relative' }}>
                    {topTta.length === 0 ? (
                        <div style={{
                            height: '100%',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            color: 'var(--text-muted, #94a3b8)',
                            fontSize: '13px',
                        }}>
                            Tidak ada data temuan TTA
                        </div>
                    ) : (
                        <Bar data={topTtaData} options={horizontalBarOptions} />
                    )}
                </div>
            </div>

            {/* ── CARD 3: Tingkat Risiko Temuan ─────────────────────────────── */}
            <div style={{
                backgroundColor: 'var(--card-bg, #ffffff)',
                border: '1px solid var(--border-color, #e2e8f0)',
                borderRadius: '12px',
                padding: '16px 18px',
                boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.02))',
                display: 'flex',
                flexDirection: 'column',
            }}>
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    marginBottom: '12px',
                    flexWrap: 'wrap',
                    gap: '8px',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <div style={{
                            width: '26px',
                            height: '26px',
                            borderRadius: '6px',
                            backgroundColor: '#fef2f2',
                            color: THEME.red,
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            flexShrink: 0
                        }}>
                            <AlertOctagon size={14} />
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
                                Tingkat Risiko Temuan
                            </h4>
                            <span style={{ fontSize: '12px', color: 'var(--text-secondary, #64748b)' }}>
                                Rendah, Menengah, Tinggi, Kritis
                            </span>
                        </div>
                    </div>

                    {/* Filter Tabs: Semua, PTO, TTT, HR */}
                    <div style={{
                        display: 'flex',
                        backgroundColor: '#f1f5f9',
                        borderRadius: '6px',
                        padding: '2px',
                        gap: '2px',
                    }}>
                        {[
                            { key: 'semua', label: 'Semua' },
                            { key: 'pto',   label: 'PTO' },
                            { key: 'ttt',   label: 'TTT' },
                            { key: 'hr',    label: 'HR' },
                        ].map(tab => (
                            <button
                                key={tab.key}
                                type="button"
                                onClick={() => setRiskTab(tab.key)}
                                style={{
                                    border: 'none',
                                    borderRadius: '4px',
                                    padding: '4px 9px',
                                    fontSize: '11px',
                                    fontWeight: riskTab === tab.key ? 700 : 500,
                                    backgroundColor: riskTab === tab.key ? '#ffffff' : 'transparent',
                                    color: riskTab === tab.key ? 'var(--primary, #153B73)' : '#64748b',
                                    boxShadow: riskTab === tab.key ? '0 1px 2px rgba(0,0,0,0.05)' : 'none',
                                    cursor: 'pointer',
                                }}
                            >
                                {tab.label}
                            </button>
                        ))}
                    </div>
                </div>

                <div style={{ flex: 1, minHeight: '210px', position: 'relative' }}>
                    <Bar data={riskLevelsData} options={riskBarOptions} />
                </div>
            </div>
        </div>
    );
}

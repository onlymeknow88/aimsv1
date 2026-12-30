import React from 'react';
import { Chart, Doughnut } from 'react-chartjs-2';
import DashboardCard from './DashboardCard';
import { THEME } from '../Hooks/useDashboardOverview';

export default function DashboardChartsGrid({
    isMobile,
    overview = {},
    kpi = {},
    formatNumber,
    activityDistData,
    findingsStatusData,
    trendChartData,
    doughnutOptions,
    comboOptions,
    getCaptureHandler,
}) {
    return (
        <>
            {/* ── ROW 2: 3 VISUAL CHARTS ────────────────────────────────── */}
            <div
                style={{
                    display: 'grid',
                    gridTemplateColumns: isMobile ? '1fr' : '1fr 1.8fr 1fr',
                    gap: '16px',
                    marginBottom: '24px',
                }}
            >
                {/* Visual 1: Distribusi Aktivitas */}
                <DashboardCard
                    id="card-activity-dist"
                    title="Distribusi Aktivitas"
                    subtitle="Proporsi observasi menurut jenis program"
                    onCapture={getCaptureHandler('card-activity-dist', 'Distribusi Aktivitas')}
                >
                    <div
                        style={{
                            position: 'relative',
                            height: '180px',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                        }}
                    >
                        <Doughnut data={activityDistData} options={doughnutOptions} />
                        <div style={{ position: 'absolute', textAlign: 'center', pointerEvents: 'none' }}>
                            <div
                                style={{
                                    fontSize: '20px',
                                    fontWeight: 800,
                                    color: 'var(--text-primary, #0f172a)',
                                    lineHeight: 1,
                                }}
                            >
                                {formatNumber(overview.activity_distribution?.total || kpi.total_activities)}
                            </div>
                            <div
                                style={{
                                    fontSize: '9px',
                                    fontWeight: 600,
                                    color: 'var(--text-secondary, #64748b)',
                                    textTransform: 'uppercase',
                                    marginTop: '3px',
                                }}
                            >
                                Total Aktivitas
                            </div>
                        </div>
                    </div>

                    {/* Legend items */}
                    <div
                        style={{
                            display: 'grid',
                            gridTemplateColumns: 'repeat(3, 1fr)',
                            gap: '8px',
                            marginTop: '16px',
                        }}
                    >
                        {(overview.activity_distribution?.items || []).map((item, idx) => (
                            <div
                                key={idx}
                                style={{
                                    backgroundColor: '#f8fafc',
                                    border: '1px solid var(--border-color, #e2e8f0)',
                                    borderRadius: '6px',
                                    padding: '8px',
                                    textAlign: 'center',
                                }}
                            >
                                <div
                                    style={{
                                        display: 'flex',
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        gap: '4px',
                                        marginBottom: '2px',
                                    }}
                                >
                                    <span style={{ width: '7px', height: '7px', borderRadius: '50%', backgroundColor: item.color }} />
                                    <span style={{ fontSize: '10px', fontWeight: 700, color: 'var(--text-secondary, #64748b)' }}>
                                        {item.label}
                                    </span>
                                </div>
                                <div style={{ fontSize: '12px', fontWeight: 800, color: 'var(--text-primary, #0f172a)' }}>
                                    {formatNumber(item.count)}
                                </div>
                                <span style={{ fontSize: '9px', color: '#94a3b8' }}>{item.pct}%</span>
                            </div>
                        ))}
                    </div>
                </DashboardCard>

                {/* Visual 2: Tren Aktivitas & Temuan (Combo Chart) */}
                <DashboardCard
                    id="card-monthly-trend"
                    title="Tren Aktivitas & Temuan"
                    subtitle="Aktivitas bulanan vs jumlah temuan KTA & TTA"
                    onCapture={getCaptureHandler('card-monthly-trend', 'Tren Aktivitas & Temuan')}
                    rightElement={
                        <div
                            style={{
                                display: 'flex',
                                alignItems: 'center',
                                gap: '14px',
                                fontSize: '11px',
                                color: 'var(--text-secondary, #64748b)',
                            }}
                        >
                            <div style={{ display: 'flex', alignItems: 'center', gap: '5px' }}>
                                <span style={{ width: '10px', height: '3px', backgroundColor: '#0284C7', borderRadius: '2px' }} />
                                <span>Total Aktivitas</span>
                            </div>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '5px' }}>
                                <span style={{ width: '8px', height: '8px', backgroundColor: THEME.orange, borderRadius: '2px' }} />
                                <span>KTA</span>
                            </div>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '5px' }}>
                                <span style={{ width: '8px', height: '8px', backgroundColor: THEME.purple, borderRadius: '2px' }} />
                                <span>TTA</span>
                            </div>
                        </div>
                    }
                >
                    <div style={{ height: '230px', position: 'relative' }}>
                        <Chart type="bar" data={trendChartData} options={comboOptions} />
                    </div>
                </DashboardCard>

                {/* Visual 3: Status Tindak Lanjut */}
                <DashboardCard
                    id="card-findings-status"
                    title="Status Tindak Lanjut"
                    subtitle="Penyelesaian temuan risiko lapangan"
                    onCapture={getCaptureHandler('card-findings-status', 'Status Tindak Lanjut')}
                >
                    <div
                        style={{
                            position: 'relative',
                            height: '180px',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                        }}
                    >
                        <Doughnut data={findingsStatusData} options={doughnutOptions} />
                        <div style={{ position: 'absolute', textAlign: 'center', pointerEvents: 'none' }}>
                            <div
                                style={{
                                    fontSize: '20px',
                                    fontWeight: 800,
                                    color: 'var(--text-primary, #0f172a)',
                                    lineHeight: 1,
                                }}
                            >
                                {formatNumber(overview.findings_status?.total || 0)}
                            </div>
                            <div
                                style={{
                                    fontSize: '9px',
                                    fontWeight: 600,
                                    color: 'var(--text-secondary, #64748b)',
                                    textTransform: 'uppercase',
                                    marginTop: '3px',
                                }}
                            >
                                Total Temuan
                            </div>
                        </div>
                    </div>

                    {/* Legend items */}
                    <div
                        style={{
                            display: 'grid',
                            gridTemplateColumns: 'repeat(3, 1fr)',
                            gap: '8px',
                            marginTop: '16px',
                        }}
                    >
                        {(overview.findings_status?.items || []).map((item, idx) => (
                            <div
                                key={idx}
                                style={{
                                    backgroundColor: '#f8fafc',
                                    border: '1px solid var(--border-color, #e2e8f0)',
                                    borderRadius: '6px',
                                    padding: '8px',
                                    textAlign: 'center',
                                }}
                            >
                                <div
                                    style={{
                                        display: 'flex',
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        gap: '4px',
                                        marginBottom: '2px',
                                    }}
                                >
                                    <span style={{ width: '7px', height: '7px', borderRadius: '50%', backgroundColor: item.color }} />
                                    <span style={{ fontSize: '10px', fontWeight: 700, color: 'var(--text-secondary, #64748b)' }}>
                                        {item.label}
                                    </span>
                                </div>
                                <div style={{ fontSize: '12px', fontWeight: 800, color: 'var(--text-primary, #0f172a)' }}>
                                    {formatNumber(item.count)}
                                </div>
                                <span style={{ fontSize: '9px', color: '#94a3b8' }}>{item.pct}%</span>
                            </div>
                        ))}
                    </div>
                </DashboardCard>
            </div>
        </>
    );
}

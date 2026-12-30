import React from 'react';
import { Newspaper, Folder, AlertTriangle, CheckCircle, Award, TrendingUp, TrendingDown } from 'lucide-react';

export default function SummaryCards({ summary, closureRate }) {
    const total = summary?.total ?? 0;
    const open = summary?.open ?? 0;
    const overdue = summary?.overdue ?? 0;
    const closed = summary?.closed ?? 0;
    const rate = closureRate ?? 0;
    const numRate = Number(rate) || 0;
    const isTargetMet = numRate > 90;
    const rateColor = isTargetMet ? '#10b981' : '#ef4444';

    const openPct = total > 0 ? ((open / total) * 100).toFixed(1).replace('.', ',') : '0';
    const overduePct = total > 0 ? ((overdue / total) * 100).toFixed(1).replace('.', ',') : '0';
    const closedPct = total > 0 ? ((closed / total) * 100).toFixed(1).replace('.', ',') : '0';

    return (
        <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))',
            gap: '16px',
            marginBottom: '20px',
        }}>
            {/* 1. Total Temuan (Solid Brand Primary Gradient) */}
            <div style={{
                background: 'linear-gradient(135deg, #102a54 0%, #153B73 60%, #1e40af 100%)',
                borderRadius: '14px',
                padding: '20px 22px',
                color: '#fff',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
                boxShadow: '0 4px 14px rgba(21, 59, 115, 0.2)',
            }}>
                <div>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '14px' }}>
                        <div style={{
                            width: '38px',
                            height: '38px',
                            borderRadius: '10px',
                            backgroundColor: 'rgba(255, 255, 255, 0.15)',
                            border: '1px solid rgba(255, 255, 255, 0.25)',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                        }}>
                            <Newspaper size={18} color="#ffffff" />
                        </div>
                        <span style={{
                            fontSize: '11px',
                            fontWeight: 700,
                            padding: '2px 8px',
                            borderRadius: '12px',
                            backgroundColor: 'rgba(255, 255, 255, 0.18)',
                            color: '#ffffff',
                        }}>
                            Semua Temuan
                        </span>
                    </div>

                    <div style={{ fontSize: '12px', fontWeight: 600, color: 'rgba(255, 255, 255, 0.85)', marginBottom: '4px' }}>
                        Total Temuan
                    </div>
                    <div style={{ fontSize: '28px', fontWeight: 800, color: '#ffffff', letterSpacing: '-0.02em', lineHeight: '1.2' }}>
                        {Number(total).toLocaleString('id-ID')}
                    </div>
                </div>

                <div style={{ marginTop: '16px', paddingTop: '12px', borderTop: '1px solid rgba(255, 255, 255, 0.15)', fontSize: '11px' }}>
                    {summary?.trends?.total ? (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <span style={{ color: '#4ade80', fontWeight: 700, display: 'inline-flex', alignItems: 'center', gap: '2px' }}>
                                <TrendingUp size={12} /> {summary.trends.total}
                            </span>
                            <span style={{ color: 'rgba(255, 255, 255, 0.75)' }}>vs periode sebelumnya</span>
                        </div>
                    ) : (
                        <span style={{ color: 'rgba(255, 255, 255, 0.8)' }}>
                            Akumulasi seluruh status PICA
                        </span>
                    )}
                </div>
            </div>

            {/* 2. Open */}
            <div style={{
                backgroundColor: '#ffffff',
                border: '1px solid #e2e8f0',
                borderRadius: '14px',
                padding: '20px 22px',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
            }}>
                <div>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '14px' }}>
                        <div style={{
                            width: '38px',
                            height: '38px',
                            borderRadius: '10px',
                            backgroundColor: '#e0f2fe',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                        }}>
                            <Folder size={18} color="#0284c7" />
                        </div>
                        <span style={{
                            fontSize: '11px',
                            fontWeight: 700,
                            padding: '2px 8px',
                            borderRadius: '12px',
                            backgroundColor: '#f0f9ff',
                            color: '#0284c7',
                            border: '1px solid #bae6fd',
                        }}>
                            {openPct}% Total
                        </span>
                    </div>

                    <div style={{ fontSize: '12px', fontWeight: 600, color: '#64748b', marginBottom: '4px' }}>
                        Open (Sedang Berjalan)
                    </div>
                    <div style={{ fontSize: '28px', fontWeight: 800, color: '#0f172a', letterSpacing: '-0.02em', lineHeight: '1.2' }}>
                        {Number(open).toLocaleString('id-ID')}
                    </div>
                </div>

                <div style={{ marginTop: '16px', paddingTop: '12px', borderTop: '1px solid #f1f5f9', fontSize: '11px' }}>
                    {summary?.trends?.open ? (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <span style={{ color: '#0284c7', fontWeight: 700, display: 'inline-flex', alignItems: 'center', gap: '2px' }}>
                                <TrendingUp size={12} /> {summary.trends.open}
                            </span>
                            <span style={{ color: '#94a3b8' }}>vs periode sebelumnya</span>
                        </div>
                    ) : (
                        <span style={{ color: '#64748b' }}>
                            Tindakan perbaikan aktif
                        </span>
                    )}
                </div>
            </div>

            {/* 3. Overdue */}
            <div style={{
                backgroundColor: '#ffffff',
                border: '1px solid #fee2e2',
                borderRadius: '14px',
                padding: '20px 22px',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
            }}>
                <div>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '14px' }}>
                        <div style={{
                            width: '38px',
                            height: '38px',
                            borderRadius: '10px',
                            backgroundColor: '#fee2e2',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                        }}>
                            <AlertTriangle size={18} color="#dc2626" />
                        </div>
                        <span style={{
                            fontSize: '11px',
                            fontWeight: 700,
                            padding: '2px 8px',
                            borderRadius: '12px',
                            backgroundColor: '#fef2f2',
                            color: '#dc2626',
                            border: '1px solid #fecaca',
                        }}>
                            {overduePct}% Total
                        </span>
                    </div>

                    <div style={{ fontSize: '12px', fontWeight: 600, color: '#64748b', marginBottom: '4px' }}>
                        Overdue (Melewati Batas)
                    </div>
                    <div style={{ fontSize: '28px', fontWeight: 800, color: '#dc2626', letterSpacing: '-0.02em', lineHeight: '1.2' }}>
                        {Number(overdue).toLocaleString('id-ID')}
                    </div>
                </div>

                <div style={{ marginTop: '16px', paddingTop: '12px', borderTop: '1px solid #f1f5f9', fontSize: '11px' }}>
                    {summary?.trends?.overdue ? (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <span style={{ color: '#dc2626', fontWeight: 700, display: 'inline-flex', alignItems: 'center', gap: '2px' }}>
                                <TrendingDown size={12} /> {summary.trends.overdue}
                            </span>
                            <span style={{ color: '#94a3b8' }}>vs periode sebelumnya</span>
                        </div>
                    ) : (
                        <span style={{ color: '#ef4444', fontWeight: 600 }}>
                            Membutuhkan atensi mitigasi segera
                        </span>
                    )}
                </div>
            </div>

            {/* 4. Closed */}
            <div style={{
                backgroundColor: '#ffffff',
                border: '1px solid #dcfce7',
                borderRadius: '14px',
                padding: '20px 22px',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
            }}>
                <div>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '14px' }}>
                        <div style={{
                            width: '38px',
                            height: '38px',
                            borderRadius: '10px',
                            backgroundColor: '#dcfce7',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                        }}>
                            <CheckCircle size={18} color="#16a34a" />
                        </div>
                        <span style={{
                            fontSize: '11px',
                            fontWeight: 700,
                            padding: '2px 8px',
                            borderRadius: '12px',
                            backgroundColor: '#f0fdf4',
                            color: '#16a34a',
                            border: '1px solid #bbf7d0',
                        }}>
                            {closedPct}% Total
                        </span>
                    </div>

                    <div style={{ fontSize: '12px', fontWeight: 600, color: '#64748b', marginBottom: '4px' }}>
                        Closed (Selesai Diverifikasi)
                    </div>
                    <div style={{ fontSize: '28px', fontWeight: 800, color: '#0f172a', letterSpacing: '-0.02em', lineHeight: '1.2' }}>
                        {Number(closed).toLocaleString('id-ID')}
                    </div>
                </div>

                <div style={{ marginTop: '16px', paddingTop: '12px', borderTop: '1px solid #f1f5f9', fontSize: '11px' }}>
                    {summary?.trends?.closed ? (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <span style={{ color: '#16a34a', fontWeight: 700, display: 'inline-flex', alignItems: 'center', gap: '2px' }}>
                                <TrendingUp size={12} /> {summary.trends.closed}
                            </span>
                            <span style={{ color: '#94a3b8' }}>vs periode sebelumnya</span>
                        </div>
                    ) : (
                        <span style={{ color: '#16a34a', fontWeight: 600 }}>
                            Tindakan tuntas diverifikasi
                        </span>
                    )}
                </div>
            </div>

            {/* 5. Closure Rate (Gauge Circle) */}
            <div style={{
                backgroundColor: '#ffffff',
                border: `1px solid ${isTargetMet ? '#dcfce7' : '#fee2e2'}`,
                borderRadius: '14px',
                padding: '20px 22px',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                        <div style={{
                            width: '32px',
                            height: '32px',
                            borderRadius: '8px',
                            backgroundColor: isTargetMet ? '#dcfce7' : '#fee2e2',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                        }}>
                            <Award size={16} color={isTargetMet ? '#16a34a' : '#dc2626'} />
                        </div>
                        <span style={{ fontSize: '12px', fontWeight: 700, color: '#0f172a' }}>
                            Closure Rate
                        </span>
                    </div>
                    <div style={{ textAlign: 'right' }}>
                        <div style={{ fontSize: '10px', color: '#94a3b8', fontWeight: 600 }}>Target KPI</div>
                        <div style={{ fontSize: '12px', fontWeight: 800, color: '#0f172a' }}>&gt; 90%</div>
                    </div>
                </div>

                {/* Circular Gauge */}
                <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', margin: '8px 0' }}>
                    <div style={{ position: 'relative', width: '92px', height: '92px' }}>
                        <svg width="92" height="92" viewBox="0 0 36 36">
                            <path
                                d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                                fill="none"
                                stroke="#f1f5f9"
                                strokeWidth="4.2"
                            />
                            <path
                                d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                                fill="none"
                                stroke={rateColor}
                                strokeWidth="4.2"
                                strokeDasharray={`${numRate}, 100`}
                                strokeLinecap="round"
                            />
                        </svg>
                        <div style={{
                            position: 'absolute',
                            inset: 0,
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            fontSize: '20px',
                            fontWeight: 800,
                            color: rateColor,
                        }}>
                            {numRate}%
                        </div>
                    </div>
                </div>

                <div style={{
                    textAlign: 'center',
                    fontSize: '11px',
                    fontWeight: 700,
                    color: rateColor,
                    padding: '4px 8px',
                    borderRadius: '8px',
                    backgroundColor: isTargetMet ? '#f0fdf4' : '#fef2f2',
                }}>
                    {isTargetMet ? 'Target Tercapai (> 90%)' : 'Di Bawah Target (< 90%)'}
                </div>
            </div>
        </div>
    );
}

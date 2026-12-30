import React from 'react';
import { Users, Target, CheckCircle2, TrendingUp } from 'lucide-react';

export default function SapKpiCards({ kpiSummary, year }) {
    const summary = kpiSummary || {
        employee_count: 0,
        targeted_count: 0,
        untargeted_count: 0,
        total_target: 0,
        total_actual: 0,
        achievement_percentage: 0,
    };

    const targeted = summary.targeted_count ?? 0;
    const untargeted = summary.untargeted_count ?? 0;

    return (
        <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))',
            gap: '16px',
            marginBottom: '20px'
        }}>
            {/* Card 1: Personil Terdaftar */}
            <div style={{
                backgroundColor: 'var(--card-bg, #fff)',
                border: '1px solid var(--border-color, #E7ECF3)',
                borderRadius: '8px',
                padding: '16px 20px',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
                display: 'flex',
                alignItems: 'center',
                gap: '16px'
            }}>
                <div style={{
                    width: '44px',
                    height: '44px',
                    borderRadius: '8px',
                    backgroundColor: 'rgba(21, 59, 115, 0.08)',
                    color: 'var(--primary, #153B73)',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    flexShrink: 0
                }}>
                    <Users size={20} />
                </div>
                <div>
                    <span style={{ fontSize: '11px', color: 'var(--text-secondary, #64748b)', fontWeight: 500 }}>
                        Personil Diukur
                    </span>
                    <div style={{ fontSize: '20px', fontWeight: 800, color: 'var(--text-primary, #1E293B)' }}>
                        {Number(summary.employee_count).toLocaleString('id-ID')}
                    </div>
                    <span
                        title={`${targeted} punya target, ${untargeted} belum punya target`}
                        style={{ fontSize: '10px', color: 'var(--text-secondary, #94a3b8)' }}
                    >
                        {targeted} bertarget · {untargeted} belum
                    </span>
                </div>
            </div>

            {/* Card 2: Total Target */}
            <div style={{
                backgroundColor: 'var(--card-bg, #fff)',
                border: '1px solid var(--border-color, #E7ECF3)',
                borderRadius: '8px',
                padding: '16px 20px',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
                display: 'flex',
                alignItems: 'center',
                gap: '16px'
            }}>
                <div style={{
                    width: '44px',
                    height: '44px',
                    borderRadius: '8px',
                    backgroundColor: 'rgba(2, 132, 199, 0.08)',
                    color: '#0284c7',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    flexShrink: 0
                }}>
                    <Target size={20} />
                </div>
                <div>
                    <span style={{ fontSize: '11px', color: 'var(--text-secondary, #64748b)', fontWeight: 500 }}>
                        Target Tahunan {year}
                    </span>
                    <div style={{ fontSize: '20px', fontWeight: 800, color: 'var(--text-primary, #1E293B)' }}>
                        {Number(summary.total_target).toLocaleString('id-ID')}
                    </div>
                </div>
            </div>

            {/* Card 3: Realisasi Aktual */}
            <div style={{
                backgroundColor: 'var(--card-bg, #fff)',
                border: '1px solid var(--border-color, #E7ECF3)',
                borderRadius: '8px',
                padding: '16px 20px',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
                display: 'flex',
                alignItems: 'center',
                gap: '16px'
            }}>
                <div style={{
                    width: '44px',
                    height: '44px',
                    borderRadius: '8px',
                    backgroundColor: 'rgba(16, 185, 129, 0.08)',
                    color: '#059669',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    flexShrink: 0
                }}>
                    <CheckCircle2 size={20} />
                </div>
                <div>
                    <span style={{ fontSize: '11px', color: 'var(--text-secondary, #64748b)', fontWeight: 500 }}>
                        Realisasi Observasi
                    </span>
                    <div style={{ fontSize: '20px', fontWeight: 800, color: '#059669' }}>
                        {Number(summary.total_actual).toLocaleString('id-ID')}
                    </div>
                </div>
            </div>

            {/* Card 4: % Capaian */}
            <div style={{
                backgroundColor: 'var(--card-bg, #fff)',
                border: '1px solid var(--border-color, #E7ECF3)',
                borderRadius: '8px',
                padding: '16px 20px',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
                display: 'flex',
                alignItems: 'center',
                gap: '16px'
            }}>
                <div style={{
                    width: '44px',
                    height: '44px',
                    borderRadius: '8px',
                    backgroundColor: 'rgba(245, 158, 11, 0.08)',
                    color: '#d97706',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    flexShrink: 0
                }}>
                    <TrendingUp size={20} />
                </div>
                <div style={{ flex: 1 }}>
                    <span style={{ fontSize: '11px', color: 'var(--text-secondary, #64748b)', fontWeight: 500 }}>
                        Capaian Keseluruhan
                    </span>
                    <div style={{ fontSize: '20px', fontWeight: 800, color: 'var(--text-primary, #1E293B)' }}>
                        {summary.achievement_percentage}%
                    </div>
                </div>
            </div>
        </div>
    );
}

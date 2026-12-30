import React from 'react';
import { ClipboardCheck, ClipboardList, MessageSquare, ShieldAlert, TrendingUp } from 'lucide-react';

function RadialGauge({ pct, color = '#153B73', size = 50, stroke = 5 }) {
    const safePct = Math.min(100, Math.max(0, Math.round(pct || 0)));
    const radius = (size - stroke) / 2;
    const circ = 2 * Math.PI * radius;
    const strokeDashoffset = circ - (safePct / 100) * circ;

    return (
        <div style={{ position: 'relative', width: size, height: size, display: 'inline-flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
            <svg width={size} height={size} style={{ transform: 'rotate(-90deg)' }}>
                <circle cx={size / 2} cy={size / 2} r={radius} stroke="#f1f5f9" strokeWidth={stroke} fill="none" />
                <circle
                    cx={size / 2}
                    cy={size / 2}
                    r={radius}
                    stroke={color}
                    strokeWidth={stroke}
                    fill="none"
                    strokeDasharray={circ}
                    strokeDashoffset={strokeDashoffset}
                    strokeLinecap="round"
                    style={{ transition: 'stroke-dashoffset 0.6s ease' }}
                />
            </svg>
            <span style={{ position: 'absolute', fontSize: '11px', fontWeight: 800, color: 'var(--text-primary, #0f172a)' }}>
                {safePct}%
            </span>
        </div>
    );
}

export default function DashboardKpiCards({ kpi = {}, formatNumber, isMobile }) {
    const statCards = [
        {
            title: 'Total Aktivitas',
            count: kpi.total_activities,
            trend: kpi.total_trend ?? 0,
            subtitle: 'vs thn lalu',
            icon: ClipboardList,
            accentColor: 'var(--primary, #153B73)',
            iconBg: 'rgba(21, 59, 115, 0.08)',
            href: '/field-leadership',
            isGauge: false,
        },
        {
            title: 'PTO',
            count: kpi.pto,
            trend: kpi.pto_trend ?? 0,
            subtitle: 'vs thn lalu',
            icon: ClipboardCheck,
            accentColor: '#2563EB',
            iconBg: 'rgba(37, 99, 235, 0.08)',
            href: '/field-leadership?type=Planned+Task+Observation',
            isGauge: false,
        },
        {
            title: 'TTT',
            count: kpi.ttt,
            trend: kpi.ttt_trend ?? 0,
            subtitle: 'vs thn lalu',
            icon: MessageSquare,
            accentColor: '#D97706',
            iconBg: 'rgba(217, 119, 6, 0.08)',
            href: '/field-leadership?type=Take+Time+Talk',
            isGauge: false,
        },
        {
            title: 'Hazard Report',
            count: kpi.hr,
            trend: kpi.hr_trend ?? 0,
            subtitle: 'vs thn lalu',
            icon: ShieldAlert,
            accentColor: '#7C3AED',
            iconBg: 'rgba(124, 58, 237, 0.08)',
            href: '/field-leadership?type=Hazard+Report',
            isGauge: false,
        },
        {
            title: 'KTA',
            count: kpi.kta,
            pct: kpi.kta_pct ?? 0,
            subtitle: 'Kondisi Tidak Aman',
            accentColor: '#EA580C',
            href: '/field-leadership/risks?type=KTA',
            isGauge: true,
            gaugeColor: '#EA580C',
        },
        {
            title: 'TTA',
            count: kpi.tta,
            pct: kpi.tta_pct ?? 0,
            subtitle: 'Tindakan Tidak Aman',
            accentColor: '#DC2626',
            href: '/field-leadership/risks?type=TTA',
            isGauge: true,
            gaugeColor: '#DC2626',
        },
    ];

    return (
        <div
            id="card-kpi-summary"
            style={{
                display: 'grid',
                gridTemplateColumns: isMobile ? '1fr 1fr' : 'repeat(6, 1fr)',
                gap: '12px',
                marginBottom: '24px',
            }}
        >
            {statCards.map((card, idx) => {
                const IconComp = card.icon;

                if (card.isGauge) {
                    return (
                        <a
                            key={idx}
                            href={card.href}
                            style={{
                                textDecoration: 'none',
                                backgroundColor: 'var(--card-bg, #ffffff)',
                                border: '1px solid var(--border-color, #e2e8f0)',
                                borderRadius: '10px',
                                padding: '14px 16px',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'space-between',
                                gap: '8px',
                                boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0, 0, 0, 0.03))',
                                transition: 'border-color 0.15s ease, background-color 0.15s ease',
                            }}
                            onMouseEnter={(e) => {
                                e.currentTarget.style.borderColor = card.accentColor;
                                e.currentTarget.style.backgroundColor = '#fafafa';
                            }}
                            onMouseLeave={(e) => {
                                e.currentTarget.style.borderColor = 'var(--border-color, #e2e8f0)';
                                e.currentTarget.style.backgroundColor = 'var(--card-bg, #ffffff)';
                            }}
                        >
                            <div>
                                <span
                                    style={{
                                        fontSize: '11px',
                                        color: 'var(--text-secondary, #64748b)',
                                        fontWeight: 700,
                                        textTransform: 'uppercase',
                                        letterSpacing: '0.4px',
                                        display: 'block',
                                    }}
                                >
                                    {card.title}
                                </span>
                                <h3
                                    style={{
                                        fontSize: '22px',
                                        fontWeight: 800,
                                        color: 'var(--text-primary, #0f172a)',
                                        margin: '4px 0 0 0',
                                        lineHeight: 1,
                                    }}
                                >
                                    {formatNumber(card.count)}
                                </h3>
                                <span
                                    style={{
                                        fontSize: '10px',
                                        color: 'var(--text-secondary, #64748b)',
                                        marginTop: '4px',
                                        display: 'block',
                                        fontWeight: 500,
                                    }}
                                >
                                    {card.subtitle}
                                </span>
                            </div>
                            <RadialGauge pct={card.pct} color={card.gaugeColor} />
                        </a>
                    );
                }

                return (
                    <a
                        key={idx}
                        href={card.href}
                        style={{
                            textDecoration: 'none',
                            backgroundColor: 'var(--card-bg, #ffffff)',
                            border: '1px solid var(--border-color, #e2e8f0)',
                            borderRadius: '10px',
                            padding: '14px 16px',
                            display: 'flex',
                            flexDirection: 'column',
                            justifyContent: 'space-between',
                            gap: '8px',
                            boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0, 0, 0, 0.03))',
                            transition: 'border-color 0.15s ease, background-color 0.15s ease',
                        }}
                        onMouseEnter={(e) => {
                            e.currentTarget.style.borderColor = card.accentColor;
                            e.currentTarget.style.backgroundColor = '#fafafa';
                        }}
                        onMouseLeave={(e) => {
                            e.currentTarget.style.borderColor = 'var(--border-color, #e2e8f0)';
                            e.currentTarget.style.backgroundColor = 'var(--card-bg, #ffffff)';
                        }}
                    >
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                            <span
                                style={{
                                    fontSize: '11px',
                                    color: 'var(--text-secondary, #64748b)',
                                    fontWeight: 700,
                                    textTransform: 'uppercase',
                                    letterSpacing: '0.4px',
                                }}
                            >
                                {card.title}
                            </span>
                            <div
                                style={{
                                    width: '26px',
                                    height: '26px',
                                    borderRadius: '6px',
                                    backgroundColor: card.iconBg,
                                    color: card.accentColor,
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                }}
                            >
                                <IconComp size={14} />
                            </div>
                        </div>

                        <div>
                            <h3
                                style={{
                                    fontSize: '22px',
                                    fontWeight: 800,
                                    color: 'var(--text-primary, #0f172a)',
                                    margin: 0,
                                    lineHeight: 1,
                                }}
                            >
                                {formatNumber(card.count)}
                            </h3>
                        </div>

                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <span
                                style={{
                                    fontSize: '10px',
                                    fontWeight: 700,
                                    color: card.accentColor,
                                    backgroundColor: card.iconBg,
                                    padding: '1px 6px',
                                    borderRadius: '4px',
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '2px',
                                }}
                            >
                                <TrendingUp size={10} /> +{card.trend}%
                            </span>
                            <span
                                style={{
                                    fontSize: '10px',
                                    color: 'var(--text-secondary, #64748b)',
                                    fontWeight: 500,
                                }}
                            >
                                {card.subtitle}
                            </span>
                        </div>
                    </a>
                );
            })}
        </div>
    );
}

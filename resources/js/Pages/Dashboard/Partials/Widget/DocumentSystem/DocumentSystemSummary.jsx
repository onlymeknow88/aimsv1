import React from 'react';
import { CheckCircle2, Clock, FileEdit, Archive, Shield } from 'lucide-react';

export default function DocumentSystemSummary({ stats, loading = false }) {
    const breakdown = stats?.status_breakdown || {
        active: 0,
        ongoing: 0,
        draft: 0,
        obsolete: 0,
        jsa_active: 0,
        ptw_active: 0,
        total: 0
    };

    const active    = breakdown.active     ?? 0;
    const ongoing   = breakdown.ongoing    ?? 0;
    const draft     = breakdown.draft      ?? 0;
    const obsolete  = breakdown.obsolete   ?? 0;
    const jsaActive = breakdown.jsa_active ?? 0;
    const ptwActive = breakdown.ptw_active ?? 0;
    const total     = breakdown.total || (active + ongoing + draft + obsolete);

    const formatPct = (val) => {
        if (!total || val === 0) return '0%';
        const p = (val / total) * 100;
        if (p < 0.05) return '<0.1%';
        if (p < 1) return `${p.toFixed(1)}%`;
        if (p > 99 && p < 100) return '99.5%';
        return `${Math.round(p)}%`;
    };

    const cards = [
        {
            label: 'Active Documents',
            count: active,
            badge: formatPct(active),
            desc: 'Dokumen disetujui & aktif',
            icon: CheckCircle2,
            href: '/document-system/active',
            iconBg: 'rgba(22, 163, 74, 0.1)',
            iconColor: '#16a34a',
            badgeBg: 'rgba(22, 163, 74, 0.1)',
            badgeColor: '#15803d',
            badgeBorder: 'rgba(22, 163, 74, 0.25)',
        },
        {
            label: 'On Review',
            count: ongoing,
            badge: formatPct(ongoing),
            desc: 'Dalam proses review',
            icon: Clock,
            href: '/document-system/ongoing',
            iconBg: 'rgba(217, 119, 6, 0.1)',
            iconColor: '#d97706',
            badgeBg: 'rgba(217, 119, 6, 0.1)',
            badgeColor: '#b45309',
            badgeBorder: 'rgba(217, 119, 6, 0.25)',
        },
        {
            label: 'Draft Documents',
            count: draft,
            badge: formatPct(draft),
            desc: 'Draf isian sedang dikerjakan',
            icon: FileEdit,
            href: '/document-system/draft',
            iconBg: 'rgba(37, 99, 235, 0.1)',
            iconColor: '#2563eb',
            badgeBg: 'rgba(37, 99, 235, 0.1)',
            badgeColor: '#1d4ed8',
            badgeBorder: 'rgba(37, 99, 235, 0.25)',
        },
        {
            label: 'Obsolete Archive',
            count: obsolete,
            badge: formatPct(obsolete),
            desc: 'Arsip berkas kedaluwarsa',
            icon: Archive,
            href: '/document-system/obsolete',
            iconBg: 'rgba(225, 29, 72, 0.1)',
            iconColor: '#e11d48',
            badgeBg: 'rgba(225, 29, 72, 0.1)',
            badgeColor: '#be123c',
            badgeBorder: 'rgba(225, 29, 72, 0.25)',
        },
        {
            label: 'Active JSA',
            count: jsaActive,
            badge: 'JSA',
            desc: 'Analisis bahaya kerja aktif',
            icon: Shield,
            href: '/document-system/jsa',
            iconBg: 'rgba(79, 70, 229, 0.1)',
            iconColor: '#4f46e5',
            badgeBg: 'rgba(79, 70, 229, 0.1)',
            badgeColor: '#4338ca',
            badgeBorder: 'rgba(79, 70, 229, 0.25)',
        },
    ];

    if (loading) {
        return (
            <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(170px, 1fr))',
                gap: '14px',
                marginBottom: '20px'
            }}>
                {[1, 2, 3, 4, 5].map(i => (
                    <div key={i} className="skeleton-dashboard" style={{
                        height: '110px',
                        backgroundColor: 'var(--card-bg, #fff)',
                        border: '1px solid var(--border-color, #e2e8f0)',
                        borderRadius: '12px',
                    }} />
                ))}
            </div>
        );
    }

    return (
        <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(170px, 1fr))',
            gap: '14px',
            marginBottom: '20px'
        }}>
            {cards.map(card => {
                const Icon = card.icon;
                return (
                    <a
                        key={card.label}
                        href={card.href}
                        style={{
                            backgroundColor: 'var(--card-bg, #ffffff)',
                            border: '1px solid var(--border-color, #e2e8f0)',
                            borderRadius: '12px',
                            padding: '16px 18px',
                            boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.04))',
                            display: 'flex',
                            flexDirection: 'column',
                            justifyContent: 'space-between',
                            minHeight: '110px',
                            gap: '8px',
                            textDecoration: 'none',
                            cursor: 'pointer',
                            transition: 'transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease',
                        }}
                        onMouseEnter={(e) => {
                            e.currentTarget.style.transform = 'translateY(-2px)';
                            e.currentTarget.style.boxShadow = 'var(--shadow-md, 0 4px 6px -1px rgba(0,0,0,0.07))';
                            e.currentTarget.style.borderColor = '#cbd5e1';
                        }}
                        onMouseLeave={(e) => {
                            e.currentTarget.style.transform = 'translateY(0)';
                            e.currentTarget.style.boxShadow = 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.04))';
                            e.currentTarget.style.borderColor = 'var(--border-color, #e2e8f0)';
                        }}
                    >
                        {/* Header: Label Left, Icon Right */}
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px' }}>
                            <span style={{
                                fontSize: '11px',
                                fontWeight: 700,
                                color: 'var(--text-secondary, #64748b)',
                                textTransform: 'uppercase',
                                letterSpacing: '0.5px',
                                whiteSpace: 'nowrap',
                                overflow: 'hidden',
                                textOverflow: 'ellipsis',
                            }}>
                                {card.label}
                            </span>
                            <div style={{
                                width: '30px',
                                height: '30px',
                                borderRadius: '8px',
                                backgroundColor: card.iconBg,
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: card.iconColor,
                                flexShrink: 0,
                            }}>
                                <Icon size={16} strokeWidth={2} />
                            </div>
                        </div>

                        {/* Metric & Badge */}
                        <div style={{ display: 'flex', alignItems: 'baseline', justifyContent: 'space-between', gap: '8px' }}>
                            <span style={{
                                fontSize: '24px',
                                fontWeight: 800,
                                color: 'var(--text-primary, #0f172a)',
                                lineHeight: 1.1,
                                letterSpacing: '-0.3px',
                            }}>
                                {card.count.toLocaleString('id-ID')}
                            </span>
                            <span style={{
                                fontSize: '10.5px',
                                fontWeight: 700,
                                color: card.badgeColor,
                                backgroundColor: card.badgeBg,
                                border: `1px solid ${card.badgeBorder}`,
                                padding: '2px 7px',
                                borderRadius: '999px',
                                lineHeight: 1.2,
                                whiteSpace: 'nowrap',
                            }}>
                                {card.badge}
                            </span>
                        </div>

                        {/* Description */}
                        <span style={{
                            fontSize: '11.5px',
                            fontWeight: 500,
                            color: 'var(--text-secondary, #64748b)',
                            lineHeight: 1.3,
                            whiteSpace: 'nowrap',
                            overflow: 'hidden',
                            textOverflow: 'ellipsis',
                        }}>
                            {card.desc}
                        </span>
                    </a>
                );
            })}
        </div>
    );
}

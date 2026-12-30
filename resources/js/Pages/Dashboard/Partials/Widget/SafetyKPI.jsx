import React from 'react';
import { Calendar, Clock, HardHat, TrendingDown, TrendingUp, Users } from 'lucide-react';

const KPI_CONFIG = [
    {
        key: 'project_to_date',
        markKey: 'project_to_date_mark',
        title: 'PROJECT TO DATE',
        unit: 'Hari',
        icon: Calendar,
        hasDual: false,
    },
    {
        key: 'manhours',
        markKey: 'manhours_mark',
        title: 'MANHOURS',
        unit: 'Jam',
        icon: Clock,
        hasDual: true,
    },
    {
        key: 'day_after_last_lti',
        markKey: 'day_after_last_lti_mark',
        title: 'DAY AFTER LAST LTI',
        unit: 'Hari',
        icon: HardHat,
        hasDual: true,
    },
    {
        key: 'manpower',
        markKey: 'manpower_mark',
        title: 'MANPOWER',
        unit: 'Orang',
        icon: Users,
        hasDual: true,
    },
];

function TrendBadge({ mark, compact = false, label }) {
    if (!mark) return null;
    const isUp = mark === 'UP';
    const Icon = isUp ? TrendingUp : TrendingDown;
    const text = label || (isUp ? 'Naik' : 'Turun');

    if (compact) {
        return (
            <span
                style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '2px',
                    fontSize: '10px',
                    fontWeight: 600,
                    padding: '1.5px 5px',
                    borderRadius: '4px',
                    lineHeight: 1.2,
                    backgroundColor: isUp ? 'rgba(34, 197, 94, 0.1)' : 'rgba(239, 68, 68, 0.1)',
                    color: isUp ? '#15803d' : '#b91c1c',
                }}
                title={isUp ? 'Naik dari periode lalu' : 'Turun dari periode lalu'}
            >
                <Icon size={10} strokeWidth={2.5} aria-hidden="true" />
                <span>{text}</span>
            </span>
        );
    }

    return (
        <span
            style={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: '4px',
                fontSize: '11px',
                fontWeight: 600,
                padding: '2px 8px',
                borderRadius: '6px',
                lineHeight: 1.3,
                backgroundColor: isUp ? 'rgba(34, 197, 94, 0.1)' : 'rgba(239, 68, 68, 0.1)',
                color: isUp ? '#15803d' : '#b91c1c',
            }}
        >
            <Icon size={12} strokeWidth={2.5} aria-hidden="true" />
            <span>{isUp ? 'Naik dari periode lalu' : 'Turun dari periode lalu'}</span>
        </span>
    );
}

function SkeletonCard() {
    return (
        <div
            className="skeleton-dashboard"
            aria-busy="true"
            style={{
                backgroundColor: 'var(--card-bg)',
                border: '1px solid var(--border-color)',
                borderRadius: '12px',
                padding: '18px 20px',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
                minHeight: '136px',
                gap: '16px',
                boxShadow: 'var(--shadow-sm)',
            }}
        >
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                <div style={{ height: '12px', backgroundColor: '#e2e8f0', borderRadius: '4px', width: '45%' }} />
                <div style={{ width: '32px', height: '32px', borderRadius: '8px', backgroundColor: '#f1f5f9' }} />
            </div>
            <div style={{ display: 'flex', alignItems: 'center', gap: '16px' }}>
                <div style={{ flex: 1, display: 'flex', flexDirection: 'column', gap: '6px' }}>
                    <div style={{ height: '10px', backgroundColor: '#f1f5f9', borderRadius: '4px', width: '30%' }} />
                    <div style={{ height: '20px', backgroundColor: '#e2e8f0', borderRadius: '4px', width: '80%' }} />
                </div>
                <div style={{ flex: 1, display: 'flex', flexDirection: 'column', gap: '6px', borderLeft: '1px solid var(--border-color)', paddingLeft: '12px' }}>
                    <div style={{ height: '10px', backgroundColor: '#f1f5f9', borderRadius: '4px', width: '30%' }} />
                    <div style={{ height: '20px', backgroundColor: '#e2e8f0', borderRadius: '4px', width: '80%' }} />
                </div>
            </div>
        </div>
    );
}

export default function SafetyKPI({ generalStats, loading }) {
    return (
        <section
            aria-label="Indikator Keselamatan Utama"
            style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(260px, 1fr))',
                gap: '16px',
                marginBottom: '28px',
            }}
        >
            {loading
                ? KPI_CONFIG.map((_, i) => <SkeletonCard key={i} />)
                : KPI_CONFIG.map((kpi) => {
                    const Icon = kpi.icon;
                    const value = generalStats?.[kpi.key];
                    const mark = generalStats?.[kpi.markKey];
                    const hasData = value !== null && value !== undefined;

                    const ytdVal = generalStats?.[`${kpi.key}_ytd`] ?? value;
                    const ytdMark = generalStats?.[`${kpi.key}_ytd_mark`] || mark;
                    const mtdVal = generalStats?.[`${kpi.key}_mtd`];
                    const mtdMark = generalStats?.[`${kpi.key}_mtd_mark`];
                    const hasDual = Boolean(kpi.hasDual || generalStats?.[`${kpi.key}_ytd`] != null || mtdVal != null);

                    return (
                        <div
                            key={kpi.key}
                            style={{
                                backgroundColor: 'var(--card-bg)',
                                border: '1px solid var(--border-color)',
                                borderRadius: '12px',
                                padding: '18px 20px',
                                display: 'flex',
                                flexDirection: 'column',
                                justifyContent: 'space-between',
                                minHeight: '136px',
                                gap: '14px',
                                boxShadow: 'var(--shadow-sm)',
                                position: 'relative',
                            }}
                        >
                            {/* Card Header: Title Left, Subtle Icon Badge Right */}
                            <div style={{
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'space-between',
                                gap: '12px',
                            }}>
                                <span style={{
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    color: 'var(--text-secondary)',
                                    textTransform: 'uppercase',
                                    letterSpacing: '0.6px',
                                    whiteSpace: 'nowrap',
                                    overflow: 'hidden',
                                    textOverflow: 'ellipsis',
                                }}>
                                    {kpi.title}
                                </span>

                                <div
                                    aria-hidden="true"
                                    style={{
                                        width: '32px',
                                        height: '32px',
                                        borderRadius: '8px',
                                        backgroundColor: 'rgba(21, 59, 115, 0.07)',
                                        color: 'var(--primary, #153B73)',
                                        display: 'flex',
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        flexShrink: 0,
                                    }}
                                >
                                    <Icon size={16} strokeWidth={2} />
                                </div>
                            </div>

                            {/* Card Body: Metrics */}
                            {hasDual ? (
                                <div style={{
                                    display: 'grid',
                                    gridTemplateColumns: '1fr 1fr',
                                    gap: '12px',
                                    paddingTop: '6px',
                                    borderTop: '1px solid var(--border-color)',
                                    alignItems: 'flex-end',
                                }}>
                                    {/* MTD Column */}
                                    <div style={{ minWidth: 0 }}>
                                        <div style={{
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'space-between',
                                            marginBottom: '3px',
                                            gap: '4px',
                                        }}>
                                            <span style={{
                                                fontSize: '10px',
                                                fontWeight: 700,
                                                color: 'var(--text-muted, #94a3b8)',
                                                letterSpacing: '0.4px',
                                                textTransform: 'uppercase',
                                            }}>
                                                MTD
                                            </span>
                                            {mtdVal != null && mtdMark && (
                                                <TrendBadge mark={mtdMark} compact />
                                            )}
                                        </div>
                                        <div style={{
                                            display: 'flex',
                                            alignItems: 'baseline',
                                            gap: '3px',
                                            whiteSpace: 'nowrap',
                                            overflow: 'hidden',
                                        }}>
                                            <span style={{
                                                fontSize: '16px',
                                                fontWeight: 800,
                                                color: 'var(--text-primary)',
                                                letterSpacing: '-0.3px',
                                                lineHeight: 1.1,
                                            }}>
                                                {mtdVal != null ? Number(mtdVal).toLocaleString('id-ID') : '-'}
                                            </span>
                                            {mtdVal != null && (
                                                <span style={{
                                                    fontSize: '11px',
                                                    fontWeight: 500,
                                                    color: 'var(--text-secondary)',
                                                }}>
                                                    {kpi.unit}
                                                </span>
                                            )}
                                        </div>
                                    </div>

                                    {/* YTD Column */}
                                    <div style={{
                                        minWidth: 0,
                                        borderLeft: '1px solid var(--border-color)',
                                        paddingLeft: '12px',
                                    }}>
                                        <div style={{
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'space-between',
                                            marginBottom: '3px',
                                            gap: '4px',
                                        }}>
                                            <span style={{
                                                fontSize: '10px',
                                                fontWeight: 700,
                                                color: 'var(--text-muted, #94a3b8)',
                                                letterSpacing: '0.4px',
                                                textTransform: 'uppercase',
                                            }}>
                                                YTD
                                            </span>
                                            {ytdVal != null && ytdMark && (
                                                <TrendBadge mark={ytdMark} compact />
                                            )}
                                        </div>
                                        <div style={{
                                            display: 'flex',
                                            alignItems: 'baseline',
                                            gap: '3px',
                                            whiteSpace: 'nowrap',
                                            overflow: 'hidden',
                                        }}>
                                            <span style={{
                                                fontSize: '16px',
                                                fontWeight: 800,
                                                color: 'var(--text-primary)',
                                                letterSpacing: '-0.3px',
                                                lineHeight: 1.1,
                                            }}>
                                                {ytdVal != null ? Number(ytdVal).toLocaleString('id-ID') : '-'}
                                            </span>
                                            {ytdVal != null && (
                                                <span style={{
                                                    fontSize: '11px',
                                                    fontWeight: 500,
                                                    color: 'var(--text-secondary)',
                                                }}>
                                                    {kpi.unit}
                                                </span>
                                            )}
                                        </div>
                                    </div>
                                </div>
                            ) : (
                                <div style={{ minWidth: 0, paddingTop: '2px' }}>
                                    <div style={{
                                        display: 'flex',
                                        alignItems: 'baseline',
                                        gap: '4px',
                                        marginBottom: '6px',
                                    }}>
                                        <span
                                            style={{
                                                fontSize: '22px',
                                                fontWeight: 800,
                                                color: 'var(--text-primary)',
                                                letterSpacing: '-0.4px',
                                                lineHeight: 1.1,
                                            }}
                                            aria-label={`${kpi.title} ${hasData ? Number(value).toLocaleString('id-ID') + ' ' + kpi.unit : 'belum ada data'}`}
                                        >
                                            {hasData ? Number(value).toLocaleString('id-ID') : '-'}
                                        </span>
                                        {hasData && (
                                            <span style={{
                                                fontSize: '12px',
                                                fontWeight: 500,
                                                color: 'var(--text-secondary)',
                                            }}>
                                                {kpi.unit}
                                            </span>
                                        )}
                                    </div>

                                    {/* Trend indicator */}
                                    {hasData && mark ? (
                                        <TrendBadge mark={mark} />
                                    ) : (
                                        <span style={{ fontSize: '11.5px', color: 'var(--text-muted)' }}>
                                            Total kumulatif berjalan
                                        </span>
                                    )}
                                </div>
                            )}
                        </div>
                    );
                })}
        </section>
    );
}

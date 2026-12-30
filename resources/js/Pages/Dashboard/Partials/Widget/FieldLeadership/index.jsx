import React from 'react';
import { HardHat, RefreshCw, ExternalLink, Calendar } from 'lucide-react';
import FieldLeadershipSummary from './FieldLeadershipSummary';
import useFieldLeadership from './useFieldLeadership';
import { formatFilterPeriodLabel } from './periodFilterLabel';

// ── Error state ───────────────────────────────────────────────────────────────
function ErrorState({ onRetry }) {
    return (
        <div style={{
            display: 'flex', flexDirection: 'column',
            alignItems: 'center', justifyContent: 'center',
            gap: '12px', padding: '48px 20px', color: 'var(--text-secondary)',
        }}>
            <HardHat size={32} style={{ color: '#e2e8f0' }} />
            <span style={{ fontSize: '13px' }}>Gagal memuat data Field Leadership</span>
            <button
                onClick={onRetry}
                style={{
                    display: 'inline-flex', alignItems: 'center', gap: '6px',
                    padding: '6px 14px', borderRadius: '8px',
                    border: '1px solid #e2e8f0', backgroundColor: 'var(--card-bg)',
                    color: '#475569', fontSize: '12px', fontWeight: 600, cursor: 'pointer',
                }}
            >
                <RefreshCw size={12} /> Coba Lagi
            </button>
        </div>
    );
}

// ── Empty state ───────────────────────────────────────────────────────────────
function EmptyState() {
    return (
        <div style={{
            display: 'flex', flexDirection: 'column',
            alignItems: 'center', justifyContent: 'center',
            gap: '8px', padding: '48px 20px', color: 'var(--text-secondary)',
        }}>
            <HardHat size={28} style={{ color: '#e2e8f0' }} />
            <span style={{ fontSize: '13px' }}>
                Belum ada data Field Leadership untuk periode ini.
            </span>
        </div>
    );
}

// ── Main widget ───────────────────────────────────────────────────────────────
/**
 * FieldLeadership Widget
 *
 * Props:
 *   filters — { years, months, companies } dari global dashboard filter.
 *             Masing-masing bisa comma-separated string atau array.
 */
export default function FieldLeadership({ filters = {}, onFilterOpen }) {
    const { stats, loading, error, refetch } = useFieldLeadership(filters);
    const periodLabel = formatFilterPeriodLabel(filters);

    const isEmpty =
        !loading &&
        !error &&
        (stats?.kpi?.total_activities ?? 0) === 0 &&
        (stats?.findings_status?.total ?? 0) === 0 &&
        (stats?.summary_all ?? 0) === 0;

    return (
        <div style={{
            backgroundColor: 'var(--card-bg)',
            border: '1px solid var(--border-color, #e2e8f0)',
            borderRadius: '16px',
            padding: '24px',
            boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.06))',
            marginBottom: '32px',
            width: '100%',
            boxSizing: 'border-box',
            overflowX: 'hidden',
        }}>
            <style>{`
                @keyframes flswidget-spin {
                    from { transform: rotate(0deg); }
                    to   { transform: rotate(360deg); }
                }
            `}</style>

            {/* ── Widget header ──────────────────────────────────────────── */}
            <div style={{
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                marginBottom: '20px',
                gap: '8px',
                flexWrap: 'wrap',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', minWidth: 0 }}>
                    <div style={{
                        width: '28px',
                        height: '28px',
                        borderRadius: '8px',
                        backgroundColor: 'rgba(21, 59, 115, 0.08)',
                        color: 'var(--primary, #153B73)',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        flexShrink: 0
                    }}>
                        <HardHat size={16} />
                    </div>
                    <h2 style={{
                        fontSize: '15px',
                        fontWeight: 800,
                        color: 'var(--text-primary, #1e293b)',
                        margin: 0,
                        textTransform: 'uppercase',
                        letterSpacing: '0.4px',
                        overflow: 'hidden',
                        textOverflow: 'ellipsis',
                        whiteSpace: 'nowrap',
                    }}>
                        Field Leadership
                    </h2>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: '10px', flexWrap: 'wrap' }}>
                    {loading && (
                        <RefreshCw
                            size={14}
                            style={{
                                color: 'var(--text-secondary, #64748b)',
                                animation: 'flswidget-spin 1s linear infinite',
                                flexShrink: 0,
                            }}
                        />
                    )}
                    {periodLabel && (
                        <button
                            type="button"
                            onClick={onFilterOpen}
                            title="Ubah filter bulan & tahun"
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                fontSize: '12px',
                                fontWeight: 600,
                                color: 'var(--primary, #153B73)',
                                backgroundColor: 'rgba(21, 59, 115, 0.06)',
                                border: '1px solid rgba(21, 59, 115, 0.16)',
                                padding: '5px 10px',
                                borderRadius: '6px',
                                cursor: onFilterOpen ? 'pointer' : 'default',
                                transition: 'all 0.15s ease',
                            }}
                            onMouseEnter={(e) => {
                                if (onFilterOpen) e.currentTarget.style.backgroundColor = 'rgba(21, 59, 115, 0.12)';
                            }}
                            onMouseLeave={(e) => {
                                e.currentTarget.style.backgroundColor = 'rgba(21, 59, 115, 0.06)';
                            }}
                        >
                            <Calendar size={12} />
                            <span>{periodLabel}</span>
                        </button>
                    )}
                    <a
                        href="/field-leadership"
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '4px',
                            fontSize: '12.5px',
                            fontWeight: 600,
                            color: 'var(--primary, #153B73)',
                            textDecoration: 'none',
                            padding: '5px 10px',
                            borderRadius: '6px',
                            backgroundColor: '#f1f5f9',
                            transition: 'all 0.15s ease',
                        }}
                        onMouseEnter={(e) => {
                            e.currentTarget.style.backgroundColor = '#e2e8f0';
                        }}
                        onMouseLeave={(e) => {
                            e.currentTarget.style.backgroundColor = '#f1f5f9';
                        }}
                    >
                        Buka Modul FL <ExternalLink size={11} />
                    </a>
                </div>
            </div>

            {error ? (
                <ErrorState onRetry={refetch} />
            ) : isEmpty ? (
                <EmptyState />
            ) : (
                <FieldLeadershipSummary stats={stats} loading={loading} />
            )}
        </div>
    );
}

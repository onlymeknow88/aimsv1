import React from 'react';
import { FileText, RefreshCw, ExternalLink } from 'lucide-react';
import DocumentSystemSummary from './DocumentSystemSummary';
import DocumentSystemDoughnut from './DocumentSystemDoughnut';
import DocumentSystemCcowChart from './DocumentSystemCcowChart';
import useDocumentSystemWidget from './useDocumentSystemWidget';

function LoadingSkeleton() {
    return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '16px' }}>
                {[1, 2, 3, 4].map(i => (
                    <div key={i} style={{ height: '90px', backgroundColor: '#f8fafc', borderRadius: '12px', border: '1px solid #e2e8f0', animation: 'dashboard-pulse 1.8s infinite ease-in-out' }} />
                ))}
            </div>
            <div style={{ display: 'grid', gridTemplateColumns: 'minmax(280px, 1fr) minmax(360px, 2fr)', gap: '20px' }}>
                <div style={{ height: '340px', backgroundColor: '#f8fafc', borderRadius: '12px', border: '1px solid #e2e8f0', animation: 'dashboard-pulse 1.8s infinite ease-in-out' }} />
                <div style={{ height: '340px', backgroundColor: '#f8fafc', borderRadius: '12px', border: '1px solid #e2e8f0', animation: 'dashboard-pulse 1.8s infinite ease-in-out' }} />
            </div>
        </div>
    );
}

function ErrorState({ onRetry }) {
    return (
        <div style={{
            display: 'flex',
            flexDirection: 'column',
            alignItems: 'center',
            justifyContent: 'center',
            gap: '12px',
            padding: '40px 20px',
            color: 'var(--text-secondary)',
        }}>
            <FileText size={32} style={{ color: '#cbd5e1' }} />
            <span style={{ fontSize: '13px' }}>Gagal memuat metrik document system</span>
            <button
                onClick={onRetry}
                style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '6px',
                    padding: '6px 14px',
                    borderRadius: '8px',
                    border: '1px solid #e2e8f0',
                    backgroundColor: 'var(--card-bg)',
                    color: '#475569',
                    fontSize: '12px',
                    fontWeight: 600,
                    cursor: 'pointer',
                }}
            >
                <RefreshCw size={12} /> Coba Lagi
            </button>
        </div>
    );
}

export default function DocumentSystemWidget({ filters = {} }) {
    const { stats, loading, error, refetch } = useDocumentSystemWidget(filters);

    return (
        <div style={{
            backgroundColor: 'var(--card-bg)',
            border: '1px solid var(--border-color, #e2e8f0)',
            borderRadius: '16px',
            padding: '24px',
            boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.06))',
            marginBottom: '32px',
        }}>
            <style>{`
                .docsys-main-grid {
                    display: grid;
                    grid-template-columns: minmax(440px, 1.25fr) minmax(0, 1.75fr);
                    gap: 20px;
                    align-items: stretch;
                }
                @media (max-width: 900px) {
                    .docsys-main-grid {
                        grid-template-columns: 1fr;
                    }
                }
            `}</style>

            {/* ── Widget header ─────────────────────────────────────────────── */}
            <div style={{
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                flexWrap: 'wrap',
                gap: '12px',
                marginBottom: '20px',
                paddingBottom: '14px',
                borderBottom: '1px solid var(--border-color, #e2e8f0)',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                    <div style={{
                        width: '32px',
                        height: '32px',
                        borderRadius: '8px',
                        backgroundColor: 'rgba(21, 59, 115, 0.08)',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        color: 'var(--primary)'
                    }}>
                        <FileText size={18} />
                    </div>
                    <div>
                        <h2 style={{
                            fontSize: '15px',
                            fontWeight: 800,
                            color: 'var(--text-primary, #0f172a)',
                            margin: 0,
                            letterSpacing: '0.3px'
                        }}>
                            DOCUMENT SYSTEM
                        </h2>
                    </div>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                    <a
                        href="/document-system"
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '4px',
                            fontSize: '12.5px',
                            fontWeight: 700,
                            color: 'var(--primary)',
                            textDecoration: 'none',
                            padding: '5px 10px',
                            borderRadius: '6px',
                            backgroundColor: 'rgba(21, 59, 115, 0.05)'
                        }}
                    >
                        Buka Document System <ExternalLink size={13} />
                    </a>

                    {loading && (
                        <RefreshCw
                            size={14}
                            style={{
                                color: 'var(--text-secondary)',
                                animation: 'dashboard-spin 1s linear infinite',
                            }}
                        />
                    )}
                </div>
            </div>

            {/* ── Content ──────────────────────────────────────────────────── */}
            {error ? (
                <ErrorState onRetry={refetch} />
            ) : loading ? (
                <LoadingSkeleton />
            ) : (
                <div style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>
                    {/* Top Row: Quick status KPI cards */}
                    <DocumentSystemSummary stats={stats} loading={false} />

                    {/* Bottom Row: Doughnut Chart (Status Dokumen) + Bar Chart (CCOW) */}
                    <div className="docsys-main-grid">
                        <DocumentSystemDoughnut stats={stats} loading={false} />
                        <DocumentSystemCcowChart ccowChart={stats?.ccow_chart || []} loading={false} />
                    </div>
                </div>
            )}
        </div>
    );
}

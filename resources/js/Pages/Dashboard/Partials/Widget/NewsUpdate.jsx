import React from 'react';
import { ArrowRight, Calendar, FileText, Newspaper } from 'lucide-react';

// Skeleton loader untuk row ringkas di sidebar hero
function SkeletonRow() {
    return (
        <div
            className="skeleton-dashboard"
            aria-hidden="true"
            style={{
                display: 'flex',
                gap: '12px',
                alignItems: 'center',
                padding: '8px',
                borderRadius: '8px',
            }}
        >
            <div style={{ width: '80px', height: '64px', borderRadius: '8px', backgroundColor: '#f1f5f9', flexShrink: 0 }} />
            <div style={{ flex: 1, display: 'flex', flexDirection: 'column', gap: '8px' }}>
                <div style={{ height: '14px', backgroundColor: '#e2e8f0', borderRadius: '4px', width: '90%' }} />
                <div style={{ height: '10px', backgroundColor: '#f1f5f9', borderRadius: '4px', width: '45%' }} />
            </div>
        </div>
    );
}

// Thumbnail fallback jika tidak ada gambar
function ThumbnailPlaceholder() {
    return (
        <div
            style={{
                width: '80px',
                height: '64px',
                borderRadius: '8px',
                backgroundColor: '#f1f5f9',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                color: '#cbd5e1',
                flexShrink: 0,
            }}
        >
            <Newspaper size={24} />
        </div>
    );
}

// ponytail: layout sidebar 500px 4 berita teratas. Upgrade ke tab filter kategori jika berita > 20 item.
export default function NewsUpdate({ newsItems = [], loading }) {
    const renderThumbnail = (item) => {
        const fileName = item.attc || item.blob_url || '';
        const isImage = /\.(jpg|jpeg|png|gif|webp)$/i.test(fileName);
        const isPdf = /\.pdf$/i.test(fileName);

        if (item.blob_url && isImage) {
            return (
                <div style={{ width: '80px', height: '64px', borderRadius: '8px', overflow: 'hidden', flexShrink: 0 }}>
                    <img
                        src={item.blob_url}
                        alt={item.title}
                        loading="lazy"
                        onError={(e) => {
                            e.target.style.display = 'none';
                            e.target.parentNode.style.backgroundColor = '#f1f5f9';
                        }}
                        style={{ width: '100%', height: '100%', objectFit: 'cover', display: 'block' }}
                    />
                </div>
            );
        }

        if (item.blob_url && isPdf) {
            return (
                <div
                    style={{
                        width: '80px',
                        height: '64px',
                        borderRadius: '8px',
                        backgroundColor: '#fef3f2',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        flexDirection: 'column',
                        gap: '4px',
                        flexShrink: 0,
                    }}
                >
                    <FileText size={20} style={{ color: '#ef4444' }} />
                    <span style={{ fontSize: '9px', color: '#ef4444', fontWeight: 700, letterSpacing: '0.5px' }}>PDF</span>
                </div>
            );
        }

        if (item.blob_url) {
            return (
                <div
                    style={{
                        width: '80px',
                        height: '64px',
                        borderRadius: '8px',
                        backgroundColor: 'rgba(21, 59, 115, 0.08)',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        flexDirection: 'column',
                        gap: '4px',
                        flexShrink: 0,
                    }}
                >
                    <FileText size={20} style={{ color: 'var(--primary)' }} />
                    <span style={{ fontSize: '9px', color: 'var(--primary)', fontWeight: 700, letterSpacing: '0.5px' }}>
                        {fileName.split('.').pop()?.toUpperCase() || 'FILE'}
                    </span>
                </div>
            );
        }

        return <ThumbnailPlaceholder />;
    };

    return (
        <section
            aria-label="Berita dan pembaruan"
            className="news-hero-card"
            style={{
                backgroundColor: 'var(--card-bg)',
                border: '1px solid var(--border-color)',
                borderRadius: '16px',
                padding: '24px',
                boxShadow: 'var(--shadow-sm)',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
                boxSizing: 'border-box',
                height: '100%',
                minHeight: '320px',
                transition: 'height 0.35s ease-in-out',
            }}
        >
            <style>{`
                .news-hero-item {
                    transition: background-color 0.15s ease, transform 0.15s ease;
                }
                .news-hero-item:hover {
                    background-color: #f8fafc;
                    transform: translateX(2px);
                }
                @media (max-width: 768px) {
                    .news-hero-card {
                        height: auto !important;
                    }
                }
            `}</style>

            {/* Header */}
            <div>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <Newspaper size={18} aria-hidden="true" style={{ color: 'var(--primary)' }} />
                        <h2 style={{ fontSize: '15.5px', fontWeight: 800, color: 'var(--text-primary)', margin: 0 }}>
                            NEWS &amp; UPDATE
                        </h2>
                    </div>
                    <span style={{ fontSize: '12.5px', color: 'var(--text-secondary)', fontWeight: 600 }}>
                        Terbaru
                    </span>
                </div>

                {/* List Berita Vertikal */}
                <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
                    {loading ? (
                        Array.from({ length: 4 }).map((_, i) => <SkeletonRow key={i} />)
                    ) : newsItems.length > 0 ? (
                        newsItems.slice(0, 4).map((item, idx) => (
                            <a
                                key={item.id ?? idx}
                                href={`/news/${item.id}`}
                                className="news-hero-item"
                                style={{
                                    display: 'flex',
                                    gap: '12px',
                                    alignItems: 'center',
                                    padding: '6px 8px',
                                    borderRadius: '8px',
                                    textDecoration: 'none',
                                    borderBottom: idx !== Math.min(newsItems.length, 4) - 1 ? '1px solid var(--border-color)' : 'none',
                                }}
                            >
                                {renderThumbnail(item)}
                                <div style={{ flex: 1, minWidth: 0 }}>
                                    <h3
                                        style={{
                                            fontSize: '13.5px',
                                            fontWeight: 700,
                                            color: 'var(--text-primary)',
                                            margin: '0 0 4px 0',
                                            lineHeight: 1.35,
                                            display: '-webkit-box',
                                            WebkitLineClamp: 2,
                                            WebkitBoxOrient: 'vertical',
                                            overflow: 'hidden',
                                        }}
                                    >
                                        {item.title}
                                    </h3>
                                    {item.post_at && (
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '4px', color: 'var(--text-secondary)' }}>
                                            <Calendar size={12} aria-hidden="true" />
                                            <span style={{ fontSize: '12px' }}>{item.post_at}</span>
                                        </div>
                                    )}
                                </div>
                            </a>
                        ))
                    ) : (
                        <div style={{ textAlign: 'center', padding: '32px 0', color: 'var(--text-secondary)', fontSize: '13px' }}>
                            Belum ada berita atau pengumuman.
                        </div>
                    )}
                </div>
            </div>

            {/* Footer */}
            <div style={{ borderTop: '1px solid var(--border-color)', paddingTop: '12px', marginTop: '12px', textAlign: 'center' }}>
                <a
                    href="/news"
                    aria-label="Lihat semua berita"
                    style={{
                        fontSize: '13px',
                        color: 'var(--primary)',
                        fontWeight: 700,
                        textDecoration: 'none',
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '4px',
                        minHeight: '36px',
                        justifyContent: 'center',
                        padding: '6px 12px',
                    }}
                >
                    Lihat Semua Berita <ArrowRight size={13} aria-hidden="true" />
                </a>
            </div>
        </section>
    );
}

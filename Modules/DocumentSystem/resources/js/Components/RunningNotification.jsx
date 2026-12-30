import React from 'react';
import { Megaphone, Mail } from 'lucide-react';

// ponytail: loop statis dari props. Upgrade ke dynamic broadcast API jika butuh pesan admin real-time.
export default function RunningNotification({
    badgeText = 'Kontak & Bantuan',
    text = 'Untuk informasi & kendala hubungi: Section CRS - Dept. OHS',
    email = 'demo.user14@example.com',
    speed = 30,
}) {
    const renderItem = (idx) => (
        <span
            key={idx}
            style={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: '6px',
                paddingRight: '36px',
                fontSize: '12.5px',
                color: 'var(--text-primary, #1E293B)',
                whiteSpace: 'nowrap',
            }}
        >
            <span>{text}</span>
            <a
                href={`mailto:${email}`}
                title={`Kirim email ke ${email}`}
                style={{
                    color: 'var(--primary, #153B73)',
                    fontWeight: 700,
                    textDecoration: 'underline',
                    textUnderlineOffset: '2px',
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '4px',
                    cursor: 'pointer',
                }}
            >
                <Mail size={13} aria-hidden="true" />
                <span>({email})</span>
            </a>
            <span style={{ marginLeft: '36px', color: '#94A3B8', fontSize: '8px' }}>●</span>
        </span>
    );

    return (
        <div
            className="ds-running-container"
            role="region"
            aria-label="Pengumuman Kontak & Bantuan"
            style={{
                display: 'flex',
                alignItems: 'center',
                backgroundColor: 'var(--card-bg, #FFFFFF)',
                border: '1px solid var(--border-color, #E7ECF3)',
                borderRadius: '8px',
                padding: '6px 12px',
                marginBottom: '20px',
                overflow: 'hidden',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0, 0, 0, 0.04))',
                gap: '12px',
            }}
        >
            <style>{`
                @keyframes ds-running-scroll {
                    0% { transform: translateX(0); }
                    100% { transform: translateX(-50%); }
                }
                .ds-running-container:hover .ds-running-track,
                .ds-running-container:focus-within .ds-running-track {
                    animation-play-state: paused !important;
                }
                .ds-running-track {
                    display: inline-flex;
                    align-items: center;
                    width: max-content;
                    animation: ds-running-scroll ${speed}s linear infinite;
                    will-change: transform;
                }
                @media (prefers-reduced-motion: reduce) {
                    .ds-running-track {
                        animation: none !important;
                    }
                }
            `}</style>

            {/* Badge Pinned di Kiri */}
            <div
                style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '6px',
                    flexShrink: 0,
                    backgroundColor: 'var(--primary, #153B73)',
                    color: '#FFFFFF',
                    padding: '4px 10px',
                    borderRadius: '6px',
                    fontSize: '11px',
                    fontWeight: 700,
                    letterSpacing: '0.3px',
                    zIndex: 2,
                }}
            >
                <Megaphone size={13} style={{ color: '#FF8C24' }} aria-hidden="true" />
                <span>{badgeText}</span>
            </div>

            {/* Running Text Area */}
            <div
                style={{
                    flex: 1,
                    overflow: 'hidden',
                    position: 'relative',
                    whiteSpace: 'nowrap',
                    maskImage: 'linear-gradient(to right, transparent 0, black 12px, black calc(100% - 12px), transparent 100%)',
                    WebkitMaskImage: 'linear-gradient(to right, transparent 0, black 12px, black calc(100% - 12px), transparent 100%)',
                }}
            >
                <div className="ds-running-track">
                    {/* 2 Set identik agar loop 0% -> -50% mulus tanpa jeda */}
                    <div style={{ display: 'inline-flex', alignItems: 'center' }}>
                        {[0, 1, 2].map((i) => renderItem(`a-${i}`))}
                    </div>
                    <div style={{ display: 'inline-flex', alignItems: 'center' }}>
                        {[0, 1, 2].map((i) => renderItem(`b-${i}`))}
                    </div>
                </div>
            </div>
        </div>
    );
}

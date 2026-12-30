import React from 'react';
import { Camera } from 'lucide-react';

export default function DashboardCard({
    id,
    title,
    subtitle,
    rightElement,
    children,
    style = {},
    noPadding = false,
    onCapture,
}) {
    return (
        <div
            id={id}
            style={{
                backgroundColor: 'var(--card-bg, #ffffff)',
                border: '1px solid var(--border-color, #e2e8f0)',
                borderRadius: '10px',
                display: 'flex',
                flexDirection: 'column',
                overflow: 'hidden',
                boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0, 0, 0, 0.03))',
                ...style,
            }}
        >
            {(title || rightElement || onCapture) && (
                <div
                    style={{
                        padding: '14px 18px',
                        borderBottom: '1px solid var(--border-color, #e2e8f0)',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        gap: '12px',
                    }}
                >
                    <div>
                        {title && (
                            <h3
                                style={{
                                    fontSize: '13.5px',
                                    fontWeight: 700,
                                    color: 'var(--text-primary, #0f172a)',
                                    margin: 0,
                                    letterSpacing: '0.1px',
                                }}
                            >
                                {title}
                            </h3>
                        )}
                        {subtitle && (
                            <p
                                style={{
                                    fontSize: '11px',
                                    color: 'var(--text-secondary, #64748b)',
                                    margin: '2px 0 0 0',
                                }}
                            >
                                {subtitle}
                            </p>
                        )}
                    </div>

                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        {rightElement}
                        {onCapture && (
                            <button
                                type="button"
                                data-html2canvas-ignore="true"
                                className="fls-capture-btn-hide"
                                onClick={onCapture}
                                title={`Capture ${title || 'Grafik'} ke JPG`}
                                style={{
                                    border: '1px solid #e2e8f0',
                                    background: '#ffffff',
                                    borderRadius: '5px',
                                    padding: '4px 6px',
                                    color: '#64748b',
                                    cursor: 'pointer',
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                    transition: 'all 0.15s ease',
                                }}
                                onMouseEnter={(e) => {
                                    e.currentTarget.style.color = 'var(--primary, #153B73)';
                                    e.currentTarget.style.borderColor = 'var(--primary, #153B73)';
                                    e.currentTarget.style.backgroundColor = 'rgba(21, 59, 115, 0.04)';
                                }}
                                onMouseLeave={(e) => {
                                    e.currentTarget.style.color = '#64748b';
                                    e.currentTarget.style.borderColor = '#e2e8f0';
                                    e.currentTarget.style.backgroundColor = '#ffffff';
                                }}
                            >
                                <Camera size={13} />
                            </button>
                        )}
                    </div>
                </div>
            )}

            <div style={{ padding: noPadding ? 0 : '16px 18px', flex: 1, display: 'flex', flexDirection: 'column' }}>
                {children}
            </div>
        </div>
    );
}

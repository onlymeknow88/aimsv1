import React from 'react';

export const STATUS_LABELS = {
    'On Review CRS': 'Evaluator OHS',
};

const STATUS_STYLES = {
    'Draft':         { color: '#64748b', bg: 'rgba(100,116,139,0.1)' },
    'Open':          { color: '#d97706', bg: 'rgba(217,119,6,0.1)' },
    'On Review PJA': { color: '#2563eb', bg: 'rgba(37,99,235,0.12)' },
    'On Review CRS': { color: '#7c3aed', bg: 'rgba(124,58,237,0.12)' },
    'Overdue':       { color: '#dc2626', bg: 'rgba(220,38,38,0.1)' },
    'Closed':        { color: '#16a34a', bg: 'rgba(22,163,74,0.1)' },
};

const badgeBaseStyle = {
    display: 'inline-flex',
    alignItems: 'center',
    justifyContent: 'center',
    padding: '3px 10px',
    borderRadius: '12px',
    fontSize: '11px',
    fontWeight: 700,
    whiteSpace: 'nowrap',
    width: 'fit-content',
    lineHeight: '1.4',
};

export default function StatusBadge({ status, requested }) {
    if (requested === 'Return Document' && status === 'Open') {
        return (
            <span style={{
                ...badgeBaseStyle,
                color: '#b91c1c',
                backgroundColor: '#fee2e2',
            }}>
                Return Document
            </span>
        );
    }
    const s = STATUS_STYLES[status] ?? { color: '#64748b', bg: 'rgba(100,116,139,0.1)' };
    return (
        <span style={{
            ...badgeBaseStyle,
            color: s.color,
            backgroundColor: s.bg,
        }}>
            {STATUS_LABELS[status] ?? status ?? '-'}
        </span>
    );
}

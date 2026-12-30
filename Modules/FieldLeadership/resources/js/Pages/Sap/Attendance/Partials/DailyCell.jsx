import React from 'react';

export const STATUS_TYPES = ['-', '1', 'FB', 'S', 'DL', 'OFF'];

export const STATUS_CONFIG = {
    '-': {
        label: '-',
        title: 'Kosong / Belum Diisi',
        bg: '#ffffff',
        color: '#94a3b8',
        border: '1px dashed #cbd5e1',
    },
    '1': {
        label: '1',
        title: 'Hadir Site (1 Hari)',
        bg: '#ecfdf5',
        color: '#065f46',
        border: '1px solid #a7f3d0',
    },
    'FB': {
        label: 'FB',
        title: 'Field Break (Cuti Roster)',
        bg: '#fef3c7',
        color: '#92400e',
        border: '1px solid #fde68a',
    },
    'S': {
        label: 'S',
        title: 'Sakit',
        bg: '#ffe4e6',
        color: '#9f1239',
        border: '1px solid #fecdd3',
    },
    'DL': {
        label: 'DL',
        title: 'Dinas Luar',
        bg: '#e0f2fe',
        color: '#075985',
        border: '1px solid #bae6fd',
    },
    'OFF': {
        label: 'OFF',
        title: 'Libur Roster',
        bg: '#f1f5f9',
        color: '#475569',
        border: '1px solid #cbd5e1',
    },
};

export default function DailyCell({
    status = '-',
    onClick,
    title,
    size = 'md', // 'sm' | 'md'
    canEdit = true,
}) {
    const config = STATUS_CONFIG[status] || STATUS_CONFIG['-'];

    const dimensions = size === 'sm'
        ? { width: '26px', height: '26px', fontSize: '10px' }
        : { width: '30px', height: '30px', fontSize: '11px' };

    return (
        <button
            type="button"
            onClick={canEdit ? onClick : undefined}
            disabled={!canEdit}
            title={canEdit ? (title || config.title) : `${config.title} (Hanya Baca)`}
            style={{
                ...dimensions,
                display: 'inline-flex',
                alignItems: 'center',
                justifyContent: 'center',
                borderRadius: '6px',
                fontWeight: 800,
                backgroundColor: config.bg,
                color: config.color,
                border: config.border,
                cursor: canEdit ? 'pointer' : 'default',
                opacity: canEdit ? 1 : 0.9,
                userSelect: 'none',
                boxSizing: 'border-box',
                padding: 0,
                transition: 'transform 0.1s ease',
            }}
            onMouseDown={canEdit ? ((e) => { e.currentTarget.style.transform = 'scale(0.92)'; }) : undefined}
            onMouseUp={canEdit ? ((e) => { e.currentTarget.style.transform = 'scale(1)'; }) : undefined}
            onMouseLeave={canEdit ? ((e) => { e.currentTarget.style.transform = 'scale(1)'; }) : undefined}
        >
            {config.label}
        </button>
    );
}

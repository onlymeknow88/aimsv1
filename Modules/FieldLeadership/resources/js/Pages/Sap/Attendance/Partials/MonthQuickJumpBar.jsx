import React from 'react';

const MONTH_NAMES = [
    { num: 1, short: 'Jan', full: 'Januari' },
    { num: 2, short: 'Feb', full: 'Februari' },
    { num: 3, short: 'Mar', full: 'Maret' },
    { num: 4, short: 'Apr', full: 'April' },
    { num: 5, short: 'Mei', full: 'Mei' },
    { num: 6, short: 'Jun', full: 'Juni' },
    { num: 7, short: 'Jul', full: 'Juli' },
    { num: 8, short: 'Agu', full: 'Agustus' },
    { num: 9, short: 'Sep', full: 'September' },
    { num: 10, short: 'Okt', full: 'Oktober' },
    { num: 11, short: 'Nov', full: 'November' },
    { num: 12, short: 'Des', full: 'Desember' },
];

export default function MonthQuickJumpBar({ activeMonth, onJumpToMonth }) {
    return (
        <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: '6px',
            overflowX: 'auto',
            padding: '2px 0',
        }}>
            <span style={{
                fontSize: '10px',
                fontWeight: 700,
                color: '#64748b',
                textTransform: 'uppercase',
                letterSpacing: '0.04em',
                marginRight: '4px',
                whiteSpace: 'nowrap',
            }}>
                Pilih Bulan:
            </span>
            {MONTH_NAMES.map((m) => {
                const isActive = activeMonth === m.num;
                return (
                    <button
                        type="button"
                        key={m.num}
                        onClick={() => onJumpToMonth(m.num)}
                        title={`Bulan ${m.full}`}
                        style={{
                            padding: '4px 10px',
                            fontSize: '11px',
                            fontWeight: 700,
                            borderRadius: '6px',
                            border: isActive ? '1px solid var(--primary, #1d4ed8)' : '1px solid #e2e8f0',
                            backgroundColor: isActive ? 'var(--primary, #1d4ed8)' : '#fff',
                            color: isActive ? '#fff' : '#475569',
                            cursor: 'pointer',
                            whiteSpace: 'nowrap',
                            boxShadow: isActive ? '0 1px 3px rgba(29, 78, 216, 0.25)' : 'none',
                            transition: 'all 0.15s ease',
                        }}
                    >
                        {m.short}
                    </button>
                );
            })}
        </div>
    );
}

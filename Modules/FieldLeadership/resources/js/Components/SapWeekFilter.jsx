import React, { useMemo, useState } from 'react';
import { getIsoWeeksOfYear, getWeeksForMonth } from '@FLS/Utils/weekHelper';
import { Calendar, Clock } from 'lucide-react';

const MONTH_OPTIONS = [
    { value: 0, label: 'Setahun Penuh (12 Bulan)' },
    { value: 1, label: 'Januari' },
    { value: 2, label: 'Februari' },
    { value: 3, label: 'Maret' },
    { value: 4, label: 'April' },
    { value: 5, label: 'Mei' },
    { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' },
    { value: 8, label: 'Agustus' },
    { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' },
    { value: 11, label: 'November' },
    { value: 12, label: 'Desember' },
];

export default function SapWeekFilter({
    year,
    onYearChange,
    startWeek,
    onStartWeekChange,
    endWeek,
    onEndWeekChange,
    periodMode: propMode,
    onPeriodModeChange,
    selectedMonth: propMonth,
    onMonthChange,
}) {
    const [internalMode, setInternalMode] = useState('week'); // 'week' | 'month'
    const [internalMonth, setInternalMonth] = useState(0);

    const mode = propMode !== undefined ? propMode : internalMode;
    const setMode = onPeriodModeChange || setInternalMode;

    const currentMonth = propMonth !== undefined ? propMonth : internalMonth;
    const setMonth = onMonthChange || setInternalMonth;

    const weeks = useMemo(() => getIsoWeeksOfYear(year), [year]);

    // Opsi tahun: 3 tahun terakhir
    const currentYear = new Date().getFullYear();
    const yearOptions = [currentYear, currentYear - 1, currentYear - 2];

    const selectStyle = {
        height: '36px',
        padding: '0 28px 0 12px',
        borderRadius: '6px',
        border: '1px solid var(--border-color, #cbd5e1)',
        backgroundColor: '#fff',
        fontSize: '12px',
        fontWeight: 600,
        color: 'var(--text-primary, #1E293B)',
        outline: 'none',
        cursor: 'pointer',
    };

    const handleModeSwitch = (newMode) => {
        setMode(newMode);
        if (newMode === 'month') {
            const m = currentMonth || 0;
            const range = getWeeksForMonth(year, m);
            onStartWeekChange(range.startWeek);
            onEndWeekChange(range.endWeek);
        }
    };

    const handleMonthSelect = (mVal) => {
        setMonth(mVal);
        const range = getWeeksForMonth(year, mVal);
        onStartWeekChange(range.startWeek);
        onEndWeekChange(range.endWeek);
    };

    return (
        <div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
            {/* 1. Tahun */}
            <select
                value={year}
                onChange={(e) => {
                    const newYear = Number(e.target.value);
                    onYearChange(newYear);
                    if (mode === 'month') {
                        const range = getWeeksForMonth(newYear, currentMonth);
                        onStartWeekChange(range.startWeek);
                        onEndWeekChange(range.endWeek);
                    }
                }}
                style={{ ...selectStyle, minWidth: '92px' }}
                title="Pilih Tahun"
            >
                {yearOptions.map((y) => (
                    <option key={y} value={y}>
                        {y}
                    </option>
                ))}
            </select>

            {/* 2. Mode Toggle: Week vs Bulan */}
            <div style={{
                display: 'inline-flex',
                alignItems: 'center',
                backgroundColor: '#f1f5f9',
                borderRadius: '6px',
                padding: '2px',
                border: '1px solid #cbd5e1',
                height: '36px',
                boxSizing: 'border-box',
            }}>
                <button
                    type="button"
                    onClick={() => handleModeSwitch('week')}
                    style={{
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '4px',
                        padding: '0 8px',
                        height: '30px',
                        borderRadius: '4px',
                        border: 'none',
                        cursor: 'pointer',
                        fontSize: '11px',
                        fontWeight: 700,
                        backgroundColor: mode === 'week' ? '#fff' : 'transparent',
                        color: mode === 'week' ? 'var(--primary, #153B73)' : '#64748b',
                        boxShadow: mode === 'week' ? '0 1px 2px rgba(0,0,0,0.08)' : 'none',
                        transition: 'all 0.15s ease',
                    }}
                    title="Filter Berdasarkan Rentang Minggu (Week)"
                >
                    <Clock size={12} />
                    Minggu
                </button>
                <button
                    type="button"
                    onClick={() => handleModeSwitch('month')}
                    style={{
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '4px',
                        padding: '0 8px',
                        height: '30px',
                        borderRadius: '4px',
                        border: 'none',
                        cursor: 'pointer',
                        fontSize: '11px',
                        fontWeight: 700,
                        backgroundColor: mode === 'month' ? '#fff' : 'transparent',
                        color: mode === 'month' ? 'var(--primary, #153B73)' : '#64748b',
                        boxShadow: mode === 'month' ? '0 1px 2px rgba(0,0,0,0.08)' : 'none',
                        transition: 'all 0.15s ease',
                    }}
                    title="Filter Berdasarkan Pilihan Bulan"
                >
                    <Calendar size={12} />
                    Bulan
                </button>
            </div>

            {/* 3. Dropdown Berdasarkan Mode */}
            {mode === 'month' ? (
                /* Dropdown Bulan */
                <select
                    value={currentMonth}
                    onChange={(e) => handleMonthSelect(Number(e.target.value))}
                    style={{ ...selectStyle, minWidth: '190px' }}
                    title="Pilih Bulan Kalender"
                >
                    {MONTH_OPTIONS.map((m) => (
                        <option key={m.value} value={m.value}>
                            {m.label}
                        </option>
                    ))}
                </select>
            ) : (
                /* Dropdown Start Week & End Week */
                <>
                    <select
                        value={startWeek}
                        onChange={(e) => {
                            const newStart = Number(e.target.value);
                            onStartWeekChange(newStart);
                            if (newStart > endWeek) {
                                onEndWeekChange(newStart);
                            }
                        }}
                        style={{ ...selectStyle, minWidth: '195px' }}
                        title="Pilih Minggu Awal Periode"
                    >
                        {weeks.map((w) => (
                            <option key={`start-${w.week}`} value={w.week}>
                                {w.startLabel}
                            </option>
                        ))}
                    </select>

                    <select
                        value={endWeek}
                        onChange={(e) => {
                            const newEnd = Number(e.target.value);
                            onEndWeekChange(newEnd);
                            if (newEnd < startWeek) {
                                onStartWeekChange(newEnd);
                            }
                        }}
                        style={{ ...selectStyle, minWidth: '195px' }}
                        title="Pilih Minggu Akhir Periode"
                    >
                        {weeks.map((w) => (
                            <option key={`end-${w.week}`} value={w.week}>
                                {w.endLabel}
                            </option>
                        ))}
                    </select>
                </>
            )}
        </div>
    );
}

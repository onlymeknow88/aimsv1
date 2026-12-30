import React, { useMemo } from 'react';
import { DateRangePicker } from 'rsuite';
import { subDays, startOfDay, endOfDay } from 'date-fns';
import 'rsuite/dist/rsuite-no-reset.min.css';

export const formatDateYmd = (date) => {
    if (!date) return '';
    const d = new Date(date);
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

export const parseYmd = (str) => {
    if (!str) return null;
    const parts = String(str).split('-');
    if (parts.length !== 3) return null;
    return new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
};

export const getPresetRange = (preset) => {
    const now = new Date();
    const todayStr = formatDateYmd(now);

    if (preset === 'today') {
        return { startDate: todayStr, endDate: todayStr };
    }
    if (preset === '1month') {
        const past = subDays(now, 30);
        return { startDate: formatDateYmd(past), endDate: todayStr };
    }
    return { startDate: '', endDate: '' };
};

const predefinedRanges = [
    {
        label: 'Hari Ini (Today)',
        value: [startOfDay(new Date()), endOfDay(new Date())],
        placement: 'left',
    },
    {
        label: '1 Bulan (1 Month)',
        value: [startOfDay(subDays(new Date(), 30)), endOfDay(new Date())],
        placement: 'left',
    },
];

export default function DateRangeFilter({
    preset = '1month',
    startDate = '',
    endDate = '',
    onChange,
    style = {},
    placeholder = 'Pilih rentang tanggal...',
    placement = 'bottomEnd',
    showOneCalendar = false,
    ...restProps
}) {
    const value = useMemo(() => {
        if (!startDate || !endDate) return null;
        const d1 = parseYmd(startDate);
        const d2 = parseYmd(endDate);
        if (!d1 || !d2) return null;
        return [d1, d2];
    }, [startDate, endDate]);

    const handleChange = (range) => {
        if (!range || range.length < 2 || !range[0] || !range[1]) {
            onChange?.({
                preset: 'all',
                startDate: '',
                endDate: '',
            });
            return;
        }

        const sStr = formatDateYmd(range[0]);
        const eStr = formatDateYmd(range[1]);

        const todayStr = formatDateYmd(new Date());
        const monthAgoStr = formatDateYmd(subDays(new Date(), 30));

        let detected = 'custom';
        if (sStr === todayStr && eStr === todayStr) {
            detected = 'today';
        } else if (sStr === monthAgoStr && eStr === todayStr) {
            detected = '1month';
        }

        onChange?.({
            preset: detected,
            startDate: sStr,
            endDate: eStr,
        });
    };

    return (
        <div style={{ display: 'inline-flex', alignItems: 'center', ...style }}>
            <DateRangePicker
                value={value}
                onChange={handleChange}
                ranges={predefinedRanges}
                format="dd MMM yyyy"
                character=" – "
                placeholder={placeholder}
                cleanable
                placement={placement}
                preventOverflow
                showOneCalendar={showOneCalendar}
                style={{ width: 260 }}
                {...restProps}
            />
        </div>
    );
}

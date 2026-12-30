import React, { useMemo } from 'react';
import { Loader2, Wrench, Calendar } from 'lucide-react';
import DailyCell from './DailyCell';

const DAY_NAMES_INDO = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

export default function MonthlyFocusTable({
    year,
    month,
    daysCount,
    calendarDays = [],
    rows = [],
    loading = false,
    canEdit = true,
    onCellClick,
    onPatternChange,
    onOpenCorrective,
}) {
    // Fallback jika API belum mengembalikan calendar_days
    const effectiveDays = useMemo(() => {
        if (calendarDays && calendarDays.length > 0) {
            return calendarDays;
        }
        return Array.from({ length: daysCount }, (_, i) => {
            const d = i + 1;
            const dateObj = new Date(year, month - 1, d);
            const dayOfWeek = dateObj.getDay(); // 0 = Min, 1 = Sen ... 6 = Sab
            const dayName = DAY_NAMES_INDO[dayOfWeek];
            const isWeekend = dayOfWeek === 0 || dayOfWeek === 6;
            const padM = String(month).padStart(2, '0');
            const padD = String(d).padStart(2, '0');
            return {
                date: `${year}-${padM}-${padD}`,
                year,
                month,
                day: d,
                day_name: dayName,
                day_of_week: dayOfWeek === 0 ? 7 : dayOfWeek,
                iso_week: Math.ceil(d / 7),
                is_weekend: isWeekend,
                is_current_month: true,
                is_prev: false,
                is_next: false,
                month_label: `${month} ${year}`,
            };
        });
    }, [calendarDays, year, month, daysCount]);

    // Kelompokkan hari ke dalam minggu-minggu ISO (Setiap minggu 7 hari: Sen s.d. Min)
    const weeks = useMemo(() => {
        const wks = [];
        for (let i = 0; i < effectiveDays.length; i += 7) {
            const chunk = effectiveDays.slice(i, i + 7);
            if (chunk.length === 0) continue;
            const firstDay = chunk[0];
            const lastDay = chunk[chunk.length - 1];

            const weekNum = firstDay.iso_week || Math.floor(i / 7) + 1;
            const firstMonthShort = firstDay.month_label?.split(' ')[0] || '';
            const lastMonthShort = lastDay.month_label?.split(' ')[0] || '';

            const rangeLabel = firstMonthShort === lastMonthShort
                ? `${firstDay.day}–${lastDay.day} ${firstMonthShort}`
                : `${firstDay.day} ${firstMonthShort} – ${lastDay.day} ${lastMonthShort}`;

            const isCrossYear = firstDay.year !== lastDay.year;

            wks.push({
                weekNum,
                weekLabel: `Week ${weekNum}`,
                rangeLabel,
                isCrossYear,
                days: chunk,
                startIndex: i,
                endIndex: i + chunk.length - 1,
            });
        }
        return wks;
    }, [effectiveDays]);

    const weekEndIndices = useMemo(() => {
        return new Set(weeks.map((w) => w.endIndex));
    }, [weeks]);

    const totalCols = effectiveDays.length + 4;

    return (
        <div style={{
            backgroundColor: 'var(--card-bg, #fff)',
            border: '1px solid var(--border-color, #E7ECF3)',
            borderRadius: '8px',
            boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
            overflow: 'hidden',
            marginBottom: '16px',
        }}>
            <div style={{
                width: '100%',
                maxHeight: '72vh',
                overflowX: 'auto',
                overflowY: 'auto',
                WebkitOverflowScrolling: 'touch',
            }}>
                <table style={{
                    width: '100%',
                    borderCollapse: 'collapse',
                    fontSize: '12px',
                    textAlign: 'left',
                }}>
                    <thead style={{
                        position: 'sticky',
                        top: 0,
                        zIndex: 30,
                        backgroundColor: 'var(--header-bg, #f8fafc)',
                        boxShadow: '0 2px 4px rgba(0,0,0,0.04)',
                    }}>
                        {/* Header Row 1: Grouping Berdasarkan WEEKS (Week 1, Week 2 ... Week 52) */}
                        <tr style={{
                            backgroundColor: 'var(--header-bg, #f8fafc)',
                            borderBottom: '1px solid var(--border-color, #E7ECF3)',
                            fontSize: '11px',
                            fontWeight: 700,
                            color: 'var(--text-secondary, #64748b)',
                            textTransform: 'uppercase',
                            letterSpacing: '0.03em',
                        }}>
                            {/* Sticky Left: Personil & Pola Roster */}
                            <th
                                rowSpan={2}
                                style={{
                                    position: 'sticky',
                                    left: 0,
                                    top: 0,
                                    zIndex: 40,
                                    backgroundColor: 'var(--header-bg, #f8fafc)',
                                    padding: '10px 14px',
                                    width: '270px',
                                    minWidth: '270px',
                                    maxWidth: '270px',
                                    boxShadow: '2px 0 4px rgba(0,0,0,0.06)',
                                    borderRight: '2px solid #cbd5e1',
                                    verticalAlign: 'middle',
                                }}
                            >
                                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                                    <span>Personil</span>
                                    <span style={{ fontSize: '10px', color: 'var(--text-muted, #94a3b8)', fontWeight: 600 }}>Pola Roster</span>
                                </div>
                            </th>

                            {/* Blok Header Minggu ISO (Week 1 s.d. Week 52) */}
                            {weeks.map((w, wIdx) => {
                                return (
                                    <th
                                        key={`th-week-${wIdx}`}
                                        colSpan={w.days.length}
                                        style={{
                                            padding: '6px 4px',
                                            textAlign: 'center',
                                            backgroundColor: w.isCrossYear ? '#eff6ff' : '#f8fafc',
                                            color: '#1e293b',
                                            borderRight: '2px solid #cbd5e1',
                                            borderBottom: '1px solid var(--border-color, #E7ECF3)',
                                            fontSize: '11px',
                                            fontWeight: 800,
                                            letterSpacing: '0.02em',
                                        }}
                                        title={`${w.weekLabel}: ${w.rangeLabel}`}
                                    >
                                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '5px' }}>
                                            <span style={{
                                                backgroundColor: w.isCrossYear ? '#2563eb' : 'var(--primary, #153B73)',
                                                color: '#fff',
                                                fontSize: '9px',
                                                fontWeight: 800,
                                                padding: '1px 5px',
                                                borderRadius: '4px',
                                                letterSpacing: '0.04em',
                                            }}>
                                                W{w.weekNum}
                                            </span>
                                            <span style={{ fontSize: '10px', color: '#475569', fontWeight: 700, textTransform: 'none' }}>
                                                {w.rangeLabel}
                                            </span>
                                        </div>
                                    </th>
                                );
                            })}

                            {/* HE Total */}
                            <th
                                rowSpan={2}
                                style={{
                                    padding: '10px 10px',
                                    textAlign: 'center',
                                    fontWeight: 800,
                                    color: '#065f46',
                                    backgroundColor: '#ecfdf5',
                                    minWidth: '70px',
                                    borderRight: '1px solid var(--border-color, #E7ECF3)',
                                    verticalAlign: 'middle',
                                }}
                                title="Hari Hadir Efektif Bulan Berjalan (Jumlah status '1')"
                            >
                                Total HE
                            </th>

                            {/* FB Total */}
                            <th
                                rowSpan={2}
                                style={{
                                    padding: '10px 10px',
                                    textAlign: 'center',
                                    fontWeight: 800,
                                    color: '#92400e',
                                    backgroundColor: '#fef3c7',
                                    minWidth: '70px',
                                    borderRight: '1px solid var(--border-color, #E7ECF3)',
                                    verticalAlign: 'middle',
                                }}
                                title="Field Break Bulan Berjalan (Jumlah status 'FB')"
                            >
                                Total FB
                            </th>

                            {/* Action */}
                            <th
                                rowSpan={2}
                                style={{
                                    padding: '10px 8px',
                                    textAlign: 'center',
                                    minWidth: '50px',
                                    backgroundColor: 'var(--header-bg, #f8fafc)',
                                    verticalAlign: 'middle',
                                }}
                            >
                                Aksi
                            </th>
                        </tr>

                        {/* Header Row 2: Hari (Sen..Min) & Nomor Tanggal (1..31) */}
                        <tr style={{
                            backgroundColor: 'var(--header-bg, #f8fafc)',
                            borderBottom: '1px solid var(--border-color, #E7ECF3)',
                            fontSize: '11px',
                            fontWeight: 700,
                        }}>
                            {effectiveDays.map((cd, idx) => {
                                const isEndWeek = weekEndIndices.has(idx);
                                const isCurrent = cd.is_current_month;
                                const isWeekend = cd.is_weekend;

                                return (
                                    <th
                                        key={cd.date || idx}
                                        style={{
                                            padding: '4px 2px',
                                            textAlign: 'center',
                                            width: '36px',
                                            minWidth: '36px',
                                            backgroundColor: isWeekend
                                                ? (isCurrent ? '#fef2f2' : '#fee2e2')
                                                : (isCurrent ? 'var(--header-bg, #f8fafc)' : '#f8fafc'),
                                            borderRight: isEndWeek ? '2px solid #cbd5e1' : '1px solid var(--border-color, #f1f5f9)',
                                        }}
                                        title={`${cd.day_name}, ${cd.day} ${cd.month_label} (Week ${cd.iso_week || '-'})`}
                                    >
                                        {/* Nama Hari: Sen, Sel, Rab, Kam, Jum, Sab, Min */}
                                        <div style={{
                                            fontSize: '9px',
                                            fontWeight: 800,
                                            letterSpacing: '0.02em',
                                            color: isWeekend ? '#dc2626' : (isCurrent ? '#64748b' : '#94a3b8'),
                                        }}>
                                            {cd.day_name}
                                        </div>

                                        {/* Nomor Tanggal: 1..31 */}
                                        <div style={{
                                            fontSize: '11px',
                                            fontWeight: 800,
                                            color: isWeekend ? '#dc2626' : (isCurrent ? '#0f172a' : '#94a3b8'),
                                            marginTop: '1px',
                                        }}>
                                            {cd.day}
                                        </div>

                                        {/* Label Singkat Bulan untuk Tanggal Transisi / Lintas Bulan */}
                                        {!isCurrent && (
                                            <div style={{
                                                fontSize: '8px',
                                                fontWeight: 700,
                                                color: '#64748b',
                                                lineHeight: 1,
                                                marginTop: '1px',
                                            }}>
                                                {cd.month_label?.split(' ')[0]?.slice(0, 3)}
                                            </div>
                                        )}
                                    </th>
                                );
                            })}
                        </tr>
                    </thead>

                    <tbody>
                        {loading && rows.length === 0 && (
                            <tr>
                                <td colSpan={totalCols} style={{ padding: '60px', textAlign: 'center', color: '#64748b' }}>
                                    <Loader2 size={24} className="animate-spin" style={{ display: 'inline-block', marginBottom: '8px', color: '#153B73' }} />
                                    <div style={{ fontSize: '13px', fontWeight: 600 }}>Memuat jadwal roster per minggu kalender...</div>
                                </td>
                            </tr>
                        )}

                        {!loading && rows.length === 0 && (
                            <tr>
                                <td colSpan={totalCols} style={{ padding: '48px', textAlign: 'center', color: '#94a3b8' }}>
                                    Tidak ada data personil pada filter ini.
                                </td>
                            </tr>
                        )}

                        {rows.map((row) => (
                            <tr
                                key={row.employee_id}
                                style={{ borderBottom: '1px solid var(--border-color, #f1f5f9)' }}
                                className="hover:bg-slate-50"
                            >
                                {/* Sticky Left: Personil & Pola Roster */}
                                <td style={{
                                    position: 'sticky',
                                    left: 0,
                                    zIndex: 10,
                                    backgroundColor: '#fff',
                                    padding: '8px 12px',
                                    width: '270px',
                                    minWidth: '270px',
                                    maxWidth: '270px',
                                    boxShadow: '2px 0 4px rgba(0,0,0,0.06)',
                                    borderRight: '2px solid #cbd5e1',
                                }}>
                                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px' }}>
                                        <div style={{ overflow: 'hidden', textOverflow: 'ellipsis', minWidth: 0, flex: 1 }}>
                                            <div style={{ fontWeight: 700, color: 'var(--text-primary, #0f172a)', fontSize: '12px', lineHeight: 1.2 }}>
                                                {row.name}
                                            </div>
                                            <div
                                                style={{ fontSize: '11px', color: 'var(--text-muted, #94a3b8)', marginTop: '2px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}
                                                title={`${row.employee_number || '-'} • ${row.position || '-'}`}
                                            >
                                                {row.employee_number || '-'} &bull; {row.position || '-'}
                                            </div>
                                        </div>

                                        <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-end', flexShrink: 0 }}>
                                            <select
                                                value={row.roster_pattern || '5:2'}
                                                onChange={(e) => onPatternChange(row.employee_id, e.target.value)}
                                                disabled={!canEdit}
                                                style={{
                                                    fontSize: '11px',
                                                    fontWeight: 800,
                                                    padding: '3px 6px',
                                                    borderRadius: '6px',
                                                    border: '1px solid #cbd5e1',
                                                    backgroundColor: row.roster_pattern === '8:2'
                                                        ? '#eff6ff'
                                                        : row.roster_pattern === 'custom'
                                                            ? '#fef3c7'
                                                            : '#ecfdf5',
                                                    color: row.roster_pattern === '8:2'
                                                        ? '#1e40af'
                                                        : row.roster_pattern === 'custom'
                                                            ? '#92400e'
                                                            : '#065f46',
                                                    cursor: canEdit ? 'pointer' : 'default',
                                                    opacity: canEdit ? 1 : 0.85,
                                                    outline: 'none',
                                                }}
                                                title={`Pola aktif: ${row.roster_pattern || '5:2'}${row.empdb_roster ? ` (Asal EMPDB: ${row.empdb_roster})` : ''}`}
                                            >
                                                <option value="5:2">5:2 Site</option>
                                                <option value="8:2">8:2 Site</option>
                                                {row.roster_pattern === 'custom' && (
                                                    <option value="custom">Custom</option>
                                                )}
                                            </select>
                                            {row.empdb_roster && (
                                                <div
                                                    title={`Roster bawaan EMPDB: ${row.empdb_roster}${row.work_schedule ? ` (${row.work_schedule})` : ''}`}
                                                    style={{
                                                        fontSize: '9px',
                                                        color: '#64748b',
                                                        marginTop: '2px',
                                                        fontWeight: 600,
                                                        letterSpacing: '0.02em',
                                                    }}
                                                >
                                                    EMPDB: {row.empdb_roster}
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                </td>

                                {/* Grid Sel Kalender per Hari */}
                                {effectiveDays.map((cd, idx) => {
                                    const isEndWeek = weekEndIndices.has(idx);
                                    const isCurrent = cd.is_current_month;
                                    const isWeekend = cd.is_weekend;

                                    const status = row.calendar_statuses?.[cd.date]
                                        ?? (isCurrent ? (row.days?.[cd.day] || '-') : '-');

                                    return (
                                        <td
                                            key={cd.date || idx}
                                            style={{
                                                padding: '6px 2px',
                                                textAlign: 'center',
                                                backgroundColor: isWeekend
                                                    ? (isCurrent ? 'rgba(254, 242, 242, 0.45)' : 'rgba(254, 226, 226, 0.5)')
                                                    : (isCurrent ? 'transparent' : 'rgba(241, 245, 249, 0.7)'),
                                                borderRight: isEndWeek ? '2px solid #cbd5e1' : '1px solid var(--border-color, #f1f5f9)',
                                                opacity: isCurrent ? 1 : 0.85,
                                            }}
                                        >
                                            <DailyCell
                                                status={status}
                                                size="md"
                                                canEdit={canEdit}
                                                onClick={() => onCellClick(row.employee_id, cd.month, cd.day, status, cd.year, cd.date)}
                                                title={canEdit ? `${row.name} (${cd.day_name}, ${cd.day} ${cd.month_label} - Week ${cd.iso_week || '-'}): Klik untuk ubah status` : `${row.name} (${cd.day_name}, ${cd.day} ${cd.month_label} - Week ${cd.iso_week || '-'})`}
                                            />
                                        </td>
                                    );
                                })}

                                {/* Total HE */}
                                <td style={{
                                    padding: '10px 10px',
                                    textAlign: 'center',
                                    fontWeight: 800,
                                    fontSize: '13px',
                                    color: '#065f46',
                                    backgroundColor: 'rgba(236, 253, 245, 0.5)',
                                    borderRight: '1px solid var(--border-color, #E7ECF3)',
                                }}>
                                    {row.he_count}
                                </td>

                                {/* Total FB */}
                                <td style={{
                                    padding: '10px 10px',
                                    textAlign: 'center',
                                    fontWeight: 800,
                                    fontSize: '13px',
                                    color: '#92400e',
                                    backgroundColor: 'rgba(254, 243, 199, 0.5)',
                                    borderRight: '1px solid var(--border-color, #E7ECF3)',
                                }}>
                                    {row.fb_count}
                                </td>

                                {/* Action */}
                                <td style={{ padding: '10px 8px', textAlign: 'center' }}>
                                    <button
                                        type="button"
                                        onClick={() => onOpenCorrective(row)}
                                        title="Koreksi Jadwal Roster (Rentang Tanggal)"
                                        style={{
                                            border: 'none',
                                            background: 'transparent',
                                            cursor: 'pointer',
                                            color: '#64748b',
                                            padding: '4px',
                                            borderRadius: '4px',
                                        }}
                                        className="hover:bg-slate-100 hover:text-blue-600"
                                    >
                                        <Wrench size={14} />
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

import React from 'react';
import { Loader2, Wrench } from 'lucide-react';
import DailyCell from './DailyCell';

const MONTH_NAMES = [
    { num: 1, name: 'Januari' },
    { num: 2, name: 'Februari' },
    { num: 3, name: 'Maret' },
    { num: 4, name: 'April' },
    { num: 5, name: 'Mei' },
    { num: 6, name: 'Juni' },
    { num: 7, name: 'Juli' },
    { num: 8, name: 'Agustus' },
    { num: 9, name: 'September' },
    { num: 10, name: 'Oktober' },
    { num: 11, name: 'November' },
    { num: 12, name: 'Desember' },
];

const DAY_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

export default function FullYearTable({
    year,
    rows = [],
    transitionPrev = null,
    transitionNext = null,
    loading = false,
    canEdit = true,
    onCellClick,
    onPatternChange,
    onOpenCorrective,
}) {
    // Menghitung nomor minggu berbasis konvensi Minggu–Sabtu secara akurat
    const getIsoWeek = (d, m, targetYear = year) => {
        const target = new Date(Date.UTC(targetYear, m - 1, d));
        const jan1 = new Date(Date.UTC(targetYear, 0, 1));
        const jan1Day = jan1.getUTCDay(); // 0 (Sun) .. 6 (Sat)
        const firstSat = new Date(Date.UTC(targetYear, 0, 1 + (6 - jan1Day)));

        if (target <= firstSat) {
            return 1;
        }

        const firstSun = new Date(Date.UTC(targetYear, 0, firstSat.getUTCDate() + 1));
        const diffDays = Math.floor((target - firstSun) / 86400000);
        return 2 + Math.floor(diffDays / 7);
    };

    const getDayInfo = (monthNum, day, targetYear = year) => {
        const d = new Date(targetYear, monthNum - 1, day);
        const dayOfWeek = d.getDay();
        return {
            dayName: DAY_SHORT[dayOfWeek],
            isSunday: dayOfWeek === 0,
            isWeekend: dayOfWeek === 0 || dayOfWeek === 6,
            isoWeek: getIsoWeek(day, monthNum, targetYear),
        };
    };

    // Membagi hari-hari dalam 1 bulan menjadi irisan per minggu ISO
    const getMonthWeekSlices = (mNum, daysCount, targetYear = year) => {
        const slices = [];
        let curSlice = null;
        for (let d = 1; d <= daysCount; d++) {
            const wNum = getIsoWeek(d, mNum, targetYear);
            if (!curSlice || curSlice.weekNum !== wNum) {
                curSlice = { weekNum: wNum, count: 1, startDay: d, endDay: d };
                slices.push(curSlice);
            } else {
                curSlice.count += 1;
                curSlice.endDay = d;
            }
        }
        return slices;
    };

    const hasPrev = Boolean(transitionPrev && transitionPrev.days?.length);
    const hasNext = Boolean(transitionNext && transitionNext.days?.length);
    const prevCount = hasPrev ? transitionPrev.days.length : 0;
    const nextCount = hasNext ? transitionNext.days.length : 0;
    const totalCols = 1 + prevCount + 365 + 12 + nextCount + 1;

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
                maxHeight: '68vh',
                overflowX: 'auto',
                overflowY: 'auto',
                WebkitOverflowScrolling: 'touch',
            }}>
                <table style={{
                    borderCollapse: 'collapse',
                    fontSize: '11px',
                    textAlign: 'left',
                    tableLayout: 'fixed',
                }}>
                    <thead style={{ position: 'sticky', top: 0, zIndex: 30, backgroundColor: '#f8fafc' }}>
                        {/* Header Level 1: Month Names & Transisi */}
                        <tr style={{ borderBottom: '1px solid #E7ECF3', fontSize: '11px', textTransform: 'uppercase' }}>
                            {/* Sticky Left: Personil */}
                            <th
                                rowSpan={3}
                                style={{
                                    position: 'sticky',
                                    left: 0,
                                    zIndex: 40,
                                    backgroundColor: '#f8fafc',
                                    padding: '8px 12px',
                                    width: '230px',
                                    minWidth: '230px',
                                    maxWidth: '230px',
                                    fontWeight: 700,
                                    color: 'var(--text-secondary, #64748b)',
                                    boxShadow: '2px 0 4px rgba(0,0,0,0.06)',
                                    borderRight: '2px solid #cbd5e1',
                                    verticalAlign: 'middle',
                                }}
                            >
                                Personil
                            </th>

                            {/* Transisi: Akhir Desember Tahun Lalu */}
                            {hasPrev && (
                                <th
                                    colSpan={transitionPrev.days.length}
                                    style={{
                                        textAlign: 'center',
                                        padding: '6px 4px',
                                        fontWeight: 800,
                                        backgroundColor: '#f1f5f9',
                                        color: '#334155',
                                        borderRight: '2px solid #cbd5e1',
                                        fontSize: '11px',
                                    }}
                                    title={`Transisi ${transitionPrev.label}`}
                                >
                                    🔄 {transitionPrev.label} ({transitionPrev.days.length} hr)
                                </th>
                            )}

                            {/* 12 Bulan Tahun Berjalan */}
                            {MONTH_NAMES.map((m) => {
                                const daysCount = new Date(year, m.num, 0).getDate();
                                return (
                                    <th
                                        key={m.num}
                                        id={`month-col-${m.num}`}
                                        colSpan={daysCount + 1}
                                        style={{
                                            textAlign: 'center',
                                            padding: '6px 4px',
                                            fontWeight: 800,
                                            backgroundColor: '#f1f5f9',
                                            color: '#1e293b',
                                            borderRight: '2px solid #cbd5e1',
                                            fontSize: '11px',
                                        }}
                                    >
                                        {m.name} ({daysCount} hr)
                                    </th>
                                );
                            })}

                            {/* Transisi: Awal Januari Tahun Baru */}
                            {hasNext && (
                                <th
                                    colSpan={transitionNext.days.length}
                                    style={{
                                        textAlign: 'center',
                                        padding: '6px 4px',
                                        fontWeight: 800,
                                        backgroundColor: '#f1f5f9',
                                        color: '#334155',
                                        borderRight: '2px solid #cbd5e1',
                                        fontSize: '11px',
                                    }}
                                    title={`Transisi ${transitionNext.label}`}
                                >
                                    🔄 {transitionNext.label} ({transitionNext.days.length} hr)
                                </th>
                            )}

                            {/* Sticky Right: Total YTD */}
                            <th
                                rowSpan={3}
                                style={{
                                    position: 'sticky',
                                    right: 0,
                                    zIndex: 40,
                                    backgroundColor: '#ecfdf5',
                                    color: '#065f46',
                                    padding: '8px 10px',
                                    width: '74px',
                                    minWidth: '74px',
                                    textAlign: 'center',
                                    fontWeight: 800,
                                    boxShadow: '-2px 0 4px rgba(0,0,0,0.06)',
                                    borderLeft: '2px solid #a7f3d0',
                                    verticalAlign: 'middle',
                                }}
                            >
                                Total HE
                            </th>
                        </tr>

                        {/* Header Level 2: Baris MINGGU ISO (W1, W2, W3 ... W52/W53) */}
                        <tr style={{ borderBottom: '1px solid #cbd5e1', fontSize: '9px', fontWeight: 800 }}>
                            {/* Week: Transisi Desember */}
                            {hasPrev && (
                                <th
                                    colSpan={transitionPrev.days.length}
                                    style={{
                                        textAlign: 'center',
                                        padding: '3px 0',
                                        backgroundColor: '#e2e8f0',
                                        color: '#1e293b',
                                        borderRight: '2px solid #cbd5e1',
                                        letterSpacing: '0.04em',
                                    }}
                                    title={`Week ${getIsoWeek(transitionPrev.days[0], 12, transitionPrev.year)}`}
                                >
                                    W{getIsoWeek(transitionPrev.days[0], 12, transitionPrev.year)}
                                </th>
                            )}

                            {/* Week: 12 Bulan (W1 s.d. W52) */}
                            {MONTH_NAMES.map((m) => {
                                const daysCount = new Date(year, m.num, 0).getDate();
                                const slices = getMonthWeekSlices(m.num, daysCount, year);

                                return (
                                    <React.Fragment key={`weeks-m-${m.num}`}>
                                        {slices.map((sl, sIdx) => {
                                            const isLastSlice = sIdx === slices.length - 1;
                                            return (
                                                <th
                                                    key={`sl-${m.num}-${sl.weekNum}-${sIdx}`}
                                                    colSpan={sl.count}
                                                    style={{
                                                        textAlign: 'center',
                                                        padding: '3px 0',
                                                        backgroundColor: sl.weekNum % 2 === 0 ? '#e2e8f0' : '#edf2f7',
                                                        color: '#1e293b',
                                                        borderRight: '1px solid #cbd5e1',
                                                        letterSpacing: '0.02em',
                                                    }}
                                                    title={`Week ${sl.weekNum} (${sl.startDay}–${sl.endDay} ${m.name})`}
                                                >
                                                    W{sl.weekNum}
                                                </th>
                                            );
                                        })}
                                        {/* Subtotal HE Month Header (RowSpan=2 ke baris hari/tanggal) */}
                                        <th
                                            rowSpan={2}
                                            style={{
                                                width: '32px',
                                                minWidth: '32px',
                                                padding: '4px 0',
                                                textAlign: 'center',
                                                fontWeight: 800,
                                                backgroundColor: '#ecfdf5',
                                                color: '#065f46',
                                                borderRight: '2px solid #cbd5e1',
                                                verticalAlign: 'middle',
                                                fontSize: '10px',
                                            }}
                                        >
                                            HE
                                        </th>
                                    </React.Fragment>
                                );
                            })}

                            {/* Week: Transisi Januari */}
                            {hasNext && (
                                <th
                                    colSpan={transitionNext.days.length}
                                    style={{
                                        textAlign: 'center',
                                        padding: '3px 0',
                                        backgroundColor: '#e2e8f0',
                                        color: '#1e293b',
                                        borderRight: '2px solid #cbd5e1',
                                        letterSpacing: '0.04em',
                                    }}
                                    title={`Week ${getIsoWeek(transitionNext.days[0], 1, transitionNext.year)}`}
                                >
                                    W{getIsoWeek(transitionNext.days[0], 1, transitionNext.year)}
                                </th>
                            )}
                        </tr>

                        {/* Header Level 3: Hari (Sen..Min) & Nomor Tanggal (1..31) */}
                        <tr style={{ borderBottom: '2px solid #cbd5e1', fontSize: '10px' }}>
                            {/* Hari & Tanggal: Transisi Desember Tahun Lalu */}
                            {hasPrev && transitionPrev.days.map((d, idx) => {
                                const info = getDayInfo(12, d, transitionPrev.year);
                                const isLast = idx === transitionPrev.days.length - 1;

                                return (
                                    <th
                                        key={`prev-${d}`}
                                        style={{
                                            width: '28px',
                                            minWidth: '28px',
                                            maxWidth: '28px',
                                            padding: '3px 0',
                                            textAlign: 'center',
                                            backgroundColor: info.isWeekend ? '#fee2e2' : '#f8fafc',
                                            color: info.isWeekend ? '#dc2626' : '#64748b',
                                            borderRight: isLast ? '2px solid #cbd5e1' : (info.isSunday ? '2px solid #cbd5e1' : '1px solid #f1f5f9'),
                                        }}
                                        title={`Week ${info.isoWeek} — ${info.dayName}, ${d} ${transitionPrev.label}`}
                                    >
                                        <div style={{ fontSize: '8px', color: info.isWeekend ? '#dc2626' : '#94a3b8', lineHeight: 1 }}>{info.dayName}</div>
                                        <div style={{ fontSize: '10px', fontWeight: 800 }}>{d}</div>
                                    </th>
                                );
                            })}

                            {/* Hari & Tanggal: 12 Bulan Tahun Berjalan */}
                            {MONTH_NAMES.map((m) => {
                                const daysCount = new Date(year, m.num, 0).getDate();
                                const daysArr = Array.from({ length: daysCount }, (_, i) => i + 1);

                                return (
                                    <React.Fragment key={`days-m-${m.num}`}>
                                        {daysArr.map((d) => {
                                            const info = getDayInfo(m.num, d, year);
                                            return (
                                                <th
                                                    key={d}
                                                    style={{
                                                        width: '28px',
                                                        minWidth: '28px',
                                                        maxWidth: '28px',
                                                        padding: '3px 0',
                                                        textAlign: 'center',
                                                        backgroundColor: info.isWeekend ? '#fee2e2' : '#f8fafc',
                                                        color: info.isWeekend ? '#dc2626' : '#64748b',
                                                        borderRight: info.isSunday ? '2px solid #cbd5e1' : '1px solid #f1f5f9',
                                                    }}
                                                    title={`Week ${info.isoWeek} — ${info.dayName}, ${d} ${m.name}`}
                                                >
                                                    <div style={{ fontSize: '8px', color: info.isWeekend ? '#dc2626' : '#94a3b8', lineHeight: 1 }}>{info.dayName}</div>
                                                    <div style={{ fontSize: '10px', fontWeight: 800 }}>{d}</div>
                                                </th>
                                            );
                                        })}
                                    </React.Fragment>
                                );
                            })}

                            {/* Hari & Tanggal: Transisi Januari Tahun Depan */}
                            {hasNext && transitionNext.days.map((d, idx) => {
                                const info = getDayInfo(1, d, transitionNext.year);
                                const isLast = idx === transitionNext.days.length - 1;

                                return (
                                    <th
                                        key={`next-${d}`}
                                        style={{
                                            width: '28px',
                                            minWidth: '28px',
                                            maxWidth: '28px',
                                            padding: '3px 0',
                                            textAlign: 'center',
                                            backgroundColor: info.isWeekend ? '#fee2e2' : '#f8fafc',
                                            color: info.isWeekend ? '#dc2626' : '#64748b',
                                            borderRight: isLast ? '2px solid #cbd5e1' : (info.isSunday ? '2px solid #cbd5e1' : '1px solid #f1f5f9'),
                                        }}
                                        title={`Week ${info.isoWeek} — ${info.dayName}, ${d} ${transitionNext.label}`}
                                    >
                                        <div style={{ fontSize: '8px', color: info.isWeekend ? '#dc2626' : '#94a3b8', lineHeight: 1 }}>{info.dayName}</div>
                                        <div style={{ fontSize: '10px', fontWeight: 800 }}>{d}</div>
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
                                    <div style={{ fontSize: '13px', fontWeight: 600 }}>Memuat timeline 365 hari & minggu...</div>
                                </td>
                            </tr>
                        )}

                        {!loading && rows.length === 0 && (
                            <tr>
                                <td colSpan={totalCols} style={{ padding: '48px', textAlign: 'center', color: '#94a3b8' }}>
                                    Tidak ada data personil.
                                </td>
                            </tr>
                        )}

                        {rows.map((row) => (
                            <tr
                                key={row.employee_id}
                                style={{ borderBottom: '1px solid #f1f5f9' }}
                                className="hover:bg-slate-50"
                            >
                                {/* Sticky Left: Personil */}
                                <td style={{
                                    position: 'sticky',
                                    left: 0,
                                    zIndex: 10,
                                    backgroundColor: '#fff',
                                    padding: '6px 12px',
                                    width: '230px',
                                    minWidth: '230px',
                                    maxWidth: '230px',
                                    boxShadow: '2px 0 4px rgba(0,0,0,0.06)',
                                    borderRight: '2px solid #cbd5e1',
                                }}>
                                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                                        <div style={{ overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                                            <div style={{ fontWeight: 700, color: 'var(--text-primary, #0f172a)', fontSize: '11px', lineHeight: 1.2 }}>
                                                {row.name}
                                            </div>
                                            <div style={{ fontSize: '10px', color: 'var(--text-muted, #94a3b8)' }}>
                                                {row.employee_number || '-'}{row.position ? ` • ${row.position}` : ''}
                                            </div>
                                        </div>
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                                            <select
                                                value={row.roster_pattern || '5:2'}
                                                onChange={(e) => onPatternChange(row.employee_id, e.target.value)}
                                                style={{
                                                    fontSize: '10px',
                                                    fontWeight: 800,
                                                    padding: '2px 4px',
                                                    borderRadius: '4px',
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
                                                <option value="5:2">5:2</option>
                                                <option value="8:2">8:2</option>
                                                {row.roster_pattern === 'custom' && (
                                                    <option value="custom">Custom</option>
                                                )}
                                            </select>
                                            {canEdit && (
                                                <button
                                                    type="button"
                                                    onClick={() => onOpenCorrective(row)}
                                                    title="Koreksi Jadwal Roster"
                                                    style={{
                                                        border: 'none',
                                                        background: 'transparent',
                                                        cursor: 'pointer',
                                                        color: '#94a3b8',
                                                        padding: '2px',
                                                    }}
                                                    className="hover:text-blue-600"
                                                >
                                                    <Wrench size={12} />
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                </td>

                                {/* Transisi Sel: Akhir Desember Tahun Lalu */}
                                {hasPrev && transitionPrev.days.map((d, idx) => {
                                    const status = row.transition_prev_days?.[d] || '-';
                                    const info = getDayInfo(12, d, transitionPrev.year);
                                    const isLast = idx === transitionPrev.days.length - 1;

                                    return (
                                        <td
                                            key={`cell-prev-${d}`}
                                            style={{
                                                width: '28px',
                                                minWidth: '28px',
                                                maxWidth: '28px',
                                                padding: '2px 1px',
                                                textAlign: 'center',
                                                backgroundColor: info.isWeekend ? 'rgba(254, 226, 226, 0.4)' : 'rgba(241, 245, 249, 0.7)',
                                                borderRight: isLast ? '2px solid #cbd5e1' : (info.isSunday ? '2px solid #cbd5e1' : '1px solid #f1f5f9'),
                                            }}
                                        >
                                            <DailyCell
                                                status={status}
                                                size="sm"
                                                canEdit={canEdit}
                                                onClick={() => onCellClick(row.employee_id, 12, d, status, transitionPrev.year)}
                                                title={canEdit ? `${row.name} (${info.dayName}, ${d} ${transitionPrev.label} - Week ${info.isoWeek}): ${status}` : `${row.name} (${info.dayName}, ${d} ${transitionPrev.label} - Week ${info.isoWeek})`}
                                            />
                                        </td>
                                    );
                                })}

                                {/* 12 Bulan Tahun Berjalan */}
                                {MONTH_NAMES.map((m) => {
                                    const mData = row.months?.[m.num] || {};
                                    const daysCount = mData.days_count || new Date(year, m.num, 0).getDate();
                                    const daysObj = mData.days || {};
                                    const heMonth = mData.he_count ?? 0;

                                    return (
                                        <React.Fragment key={`cells-m-${m.num}`}>
                                            {Array.from({ length: daysCount }, (_, i) => i + 1).map((d) => {
                                                const status = daysObj[d] || '-';
                                                const info = getDayInfo(m.num, d, year);

                                                return (
                                                    <td
                                                        key={d}
                                                        style={{
                                                            width: '28px',
                                                            minWidth: '28px',
                                                            maxWidth: '28px',
                                                            padding: '2px 1px',
                                                            textAlign: 'center',
                                                            backgroundColor: info.isWeekend ? 'rgba(254, 226, 226, 0.25)' : 'transparent',
                                                            borderRight: info.isSunday ? '2px solid #cbd5e1' : '1px solid #f1f5f9',
                                                        }}
                                                    >
                                                        <DailyCell
                                                            status={status}
                                                            size="sm"
                                                            canEdit={canEdit}
                                                            onClick={() => onCellClick(row.employee_id, m.num, d, status, year)}
                                                            title={canEdit ? `${row.name} (${info.dayName}, ${d} ${m.name} - Week ${info.isoWeek}): ${status}` : `${row.name} (${info.dayName}, ${d} ${m.name} - Week ${info.isoWeek})`}
                                                        />
                                                    </td>
                                                );
                                            })}

                                            {/* HE Subtotal Bulan */}
                                            <td style={{
                                                width: '32px',
                                                minWidth: '32px',
                                                padding: '2px 0',
                                                textAlign: 'center',
                                                fontWeight: 800,
                                                fontSize: '11px',
                                                color: '#065f46',
                                                backgroundColor: 'rgba(236, 253, 245, 0.4)',
                                                borderRight: '2px solid #cbd5e1',
                                            }}>
                                                {heMonth}
                                            </td>
                                        </React.Fragment>
                                    );
                                })}

                                {/* Transisi Sel: Awal Januari Tahun Depan */}
                                {hasNext && transitionNext.days.map((d, idx) => {
                                    const status = row.transition_next_days?.[d] || '-';
                                    const info = getDayInfo(1, d, transitionNext.year);
                                    const isLast = idx === transitionNext.days.length - 1;

                                    return (
                                        <td
                                            key={`cell-next-${d}`}
                                            style={{
                                                width: '28px',
                                                minWidth: '28px',
                                                maxWidth: '28px',
                                                padding: '2px 1px',
                                                textAlign: 'center',
                                                backgroundColor: info.isWeekend ? 'rgba(254, 226, 226, 0.4)' : 'rgba(241, 245, 249, 0.7)',
                                                borderRight: isLast ? '2px solid #cbd5e1' : (info.isSunday ? '2px solid #cbd5e1' : '1px solid #f1f5f9'),
                                            }}
                                        >
                                            <DailyCell
                                                status={status}
                                                size="sm"
                                                canEdit={canEdit}
                                                onClick={() => onCellClick(row.employee_id, 1, d, status, transitionNext.year)}
                                                title={canEdit ? `${row.name} (${info.dayName}, ${d} ${transitionNext.label} - Week ${info.isoWeek}): ${status}` : `${row.name} (${info.dayName}, ${d} ${transitionNext.label} - Week ${info.isoWeek})`}
                                            />
                                        </td>
                                    );
                                })}

                                {/* Sticky Right: Total HE YTD */}
                                <td style={{
                                    position: 'sticky',
                                    right: 0,
                                    zIndex: 10,
                                    backgroundColor: '#ecfdf5',
                                    padding: '6px 8px',
                                    width: '74px',
                                    minWidth: '74px',
                                    textAlign: 'center',
                                    fontWeight: 800,
                                    fontSize: '12px',
                                    color: '#065f46',
                                    boxShadow: '-2px 0 4px rgba(0,0,0,0.06)',
                                    borderLeft: '2px solid #a7f3d0',
                                }}>
                                    {row.total_ytd_he ?? 0}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

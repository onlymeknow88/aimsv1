import { ArrowRight, Calendar, ChevronLeft, ChevronRight, X } from 'lucide-react';
import React, { useMemo, useState } from 'react';

const MONTH_NAMES = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
const DAY_NAMES = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const PRIMARY = '#335c4d';

const cleanDateStr = (dateVal) => {
    if (!dateVal) return '';
    return String(dateVal).split('T')[0].split(' ')[0].trim();
};

const normalizeCoeColor = (color) => {
    if (!color) return PRIMARY;
    const c = String(color).trim().toLowerCase();
    if (c === '#335c4d') return '#335c4d';
    let clean = c.replace('#', '');
    if (clean.length === 3) {
        clean = clean[0] + clean[0] + clean[1] + clean[1] + clean[2] + clean[2];
    }
    if (clean.length === 6) {
        const r = parseInt(clean.substring(0, 2), 16);
        const g = parseInt(clean.substring(2, 4), 16);
        const b = parseInt(clean.substring(4, 6), 16);
        if (g > r && g > b) return '#335c4d';
    }
    return color;
};

function MiniCalendar({
    coeEvents = [],
    selectedDate,
    onSelectDate,
    viewYear,
    viewMonth,
    onPrevMonth,
    onNextMonth,
}) {
    const today = new Date();

    const eventDates = useMemo(() => {
        const map = new Map();
        coeEvents.forEach((evt) => {
            const startStr = cleanDateStr(evt.start_date);
            if (!startStr) return;
            const endStr = cleanDateStr(evt.end_date) || startStr;
            const color = normalizeCoeColor(evt.category_color);

            const startParts = startStr.split('-').map(Number);
            const endParts = endStr.split('-').map(Number);
            if (startParts.length < 3 || endParts.length < 3) return;

            const cur = new Date(startParts[0], startParts[1] - 1, startParts[2]);
            const end = new Date(endParts[0], endParts[1] - 1, endParts[2]);

            while (cur <= end) {
                const y = cur.getFullYear();
                const m = String(cur.getMonth() + 1).padStart(2, '0');
                const d = String(cur.getDate()).padStart(2, '0');
                const key = `${y}-${m}-${d}`;
                if (!map.has(key)) map.set(key, color);
                cur.setDate(cur.getDate() + 1);
            }
        });
        return map;
    }, [coeEvents]);

    const firstDay = new Date(viewYear, viewMonth, 1).getDay();
    const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
    const cells = [];
    for (let i = 0; i < firstDay; i++) cells.push(null);
    for (let d = 1; d <= daysInMonth; d++) cells.push(d);

    const isToday = (d) =>
        d &&
        today.getFullYear() === viewYear &&
        today.getMonth() === viewMonth &&
        today.getDate() === d;

    const getEventColor = (d) => {
        if (!d) return null;
        const key = `${viewYear}-${String(viewMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        return eventDates.get(key) ?? null;
    };

    const handleSelectDay = (d) => {
        if (!d) return;
        const key = `${viewYear}-${String(viewMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        onSelectDate(selectedDate === key ? null : key);
    };

    return (
        <div role="application" aria-label={`Kalender ${MONTH_NAMES[viewMonth]} ${viewYear}`}>
            {/* Header Kalender */}
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' }}>
                <button
                    type="button"
                    onClick={onPrevMonth}
                    aria-label="Bulan sebelumnya"
                    style={{
                        background: 'none',
                        border: '1px solid var(--border-color, #e2e8f0)',
                        cursor: 'pointer',
                        padding: '6px',
                        color: '#335c4d',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        borderRadius: '8px',
                        minWidth: '36px',
                        minHeight: '36px',
                    }}
                >
                    <ChevronLeft size={16} aria-hidden="true" />
                </button>
                <span aria-live="polite" style={{ fontSize: '14.5px', fontWeight: 700, color: '#335c4d' }}>
                    {MONTH_NAMES[viewMonth]} {viewYear}
                </span>
                <button
                    type="button"
                    onClick={onNextMonth}
                    aria-label="Bulan berikutnya"
                    style={{
                        background: 'none',
                        border: '1px solid var(--border-color, #e2e8f0)',
                        cursor: 'pointer',
                        padding: '6px',
                        color: '#335c4d',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        borderRadius: '8px',
                        minWidth: '36px',
                        minHeight: '36px',
                    }}
                >
                    <ChevronRight size={16} aria-hidden="true" />
                </button>
            </div>

            {/* Nama Hari */}
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(7, 1fr)', gap: '2px', marginBottom: '4px' }}>
                {DAY_NAMES.map((d) => (
                    <div
                        key={d}
                        style={{
                            textAlign: 'center',
                            fontSize: '12px',
                            fontWeight: 700,
                            color: 'var(--text-secondary)',
                            padding: '4px 0',
                        }}
                    >
                        {d}
                    </div>
                ))}
            </div>

            {/* Daftar Tanggal */}
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(7, 1fr)', gap: '4px' }}>
                {cells.map((d, i) => {
                    const eventColor = getEventColor(d);
                    const cellKey = d ? `${viewYear}-${String(viewMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}` : null;
                    const isSelected = selectedDate && cellKey === selectedDate;
                    const todayCell = isToday(d);

                    let bg = 'transparent';
                    let textColor = d ? '#0f172a' : 'transparent';
                    let cellBorder = 'none';
                    if (isSelected) {
                        bg = PRIMARY;
                        textColor = '#ffffff';
                        cellBorder = `1px solid ${PRIMARY}`;
                    } else if (todayCell) {
                        bg = 'rgba(51, 92, 77, 0.12)';
                        textColor = PRIMARY;
                        cellBorder = `1px solid ${PRIMARY}`;
                    } else if (eventColor) {
                        bg = `${eventColor}18`;
                    }

                    return (
                        <button
                            type="button"
                            key={i}
                            disabled={!d}
                            onClick={() => handleSelectDay(d)}
                            aria-label={d ? `${d} ${MONTH_NAMES[viewMonth]} ${viewYear}` : undefined}
                            style={{
                                position: 'relative',
                                textAlign: 'center',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                aspectRatio: '1',
                                borderRadius: '8px',
                                fontSize: '13.5px',
                                fontWeight: isSelected || todayCell ? 800 : 500,
                                color: textColor,
                                backgroundColor: bg,
                                border: cellBorder,
                                cursor: d ? 'pointer' : 'default',
                                padding: 0,
                                outline: 'none',
                            }}
                        >
                            {d ?? ''}
                            {eventColor && !isSelected && (
                                <div
                                    style={{
                                        position: 'absolute',
                                        bottom: '3px',
                                        left: '50%',
                                        transform: 'translateX(-50%)',
                                        width: '4px',
                                        height: '4px',
                                        borderRadius: '50%',
                                        backgroundColor: eventColor,
                                    }}
                                />
                            )}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}

// ponytail: daftar agenda ringkas 5 event + navigasi kalender mandiri (tanpa filter dashboard). Upgrade ke paginasi/virtual list jika agenda > 50 item.
export default function CalendarOfEventStats({ loading, coeEvents = [] }) {
    const today = new Date();
    const [selectedDate, setSelectedDate] = useState(null);
    const [viewYear, setViewYear] = useState(today.getFullYear());
    const [viewMonth, setViewMonth] = useState(today.getMonth());

    const handlePrevMonth = () => {
        if (viewMonth === 0) {
            setViewMonth(11);
            setViewYear((y) => y - 1);
        } else {
            setViewMonth((m) => m - 1);
        }
        setSelectedDate(null);
    };

    const handleNextMonth = () => {
        if (viewMonth === 11) {
            setViewMonth(0);
            setViewYear((y) => y + 1);
        } else {
            setViewMonth((m) => m + 1);
        }
        setSelectedDate(null);
    };

    // Filter agenda berdasarkan tanggal spesifik atau bulan yang sedang aktif
    const { displayEvents, isMonthFiltered, isUpcomingFallback } = useMemo(() => {
        if (selectedDate) {
            const selClean = cleanDateStr(selectedDate);
            const filtered = coeEvents.filter((evt) => {
                const startClean = cleanDateStr(evt.start_date);
                if (!startClean) return false;
                const endClean = cleanDateStr(evt.end_date) || startClean;
                return selClean >= startClean && selClean <= endClean;
            });
            return { displayEvents: filtered, isMonthFiltered: false, isUpcomingFallback: false };
        }

        // Cek event pada bulan yang sedang dilihat di mini calendar
        const monthEvents = coeEvents.filter((evt) => {
            const startClean = cleanDateStr(evt.start_date);
            if (!startClean) return false;
            const parts = startClean.split('-').map(Number);
            return parts[0] === viewYear && parts[1] - 1 === viewMonth;
        });

        if (monthEvents.length > 0) {
            return { displayEvents: monthEvents, isMonthFiltered: true, isUpcomingFallback: false };
        }

        // Jika bulan ini tidak ada event, fallback ke semua upcoming event agar widget tetap menampilkan agenda
        return { displayEvents: coeEvents, isMonthFiltered: false, isUpcomingFallback: true };
    }, [coeEvents, selectedDate, viewYear, viewMonth]);

    const formatSelectedDate = (dateStr) => {
        if (!dateStr) return '';
        const parts = cleanDateStr(dateStr).split('-').map(Number);
        if (parts.length < 3) return dateStr;
        const d = parts[2];
        const m = MONTH_NAMES[parts[1] - 1] || '';
        const y = parts[0];
        return `${d} ${m} ${y}`;
    };

    const formatEventDay = (evt) => {
        if (evt.day) return evt.day;
        const d = cleanDateStr(evt.start_date);
        return d ? d.split('-')[2] : '?';
    };

    const formatEventMonth = (evt) => {
        if (evt.month) return evt.month;
        const d = cleanDateStr(evt.start_date);
        if (!d) return '';
        const mo = Number(d.split('-')[1]) - 1;
        return MONTH_NAMES[mo]?.substring(0, 3)?.toUpperCase() || '';
    };

    const getStatusStyle = (status) => {
        const s = String(status || '').toUpperCase();
        if (s === 'DONE' || s === 'COMPLETED') {
            return { color: '#335c4d', bg: 'rgba(51, 92, 77, 0.10)', border: '1px solid #335c4d' };
        }
        if (s === 'ONGOING') {
            return { color: '#1d4ed8', bg: '#dbeafe', border: '1px solid #93c5fd' };
        }
        if (s === 'CANCELLED') {
            return { color: '#b91c1c', bg: '#fee2e2', border: '1px solid #fca5a5' };
        }
        return { color: '#92400e', bg: '#fef3c7', border: '1px solid #fcd34d' };
    };

    if (loading) {
        return (
            <div
                aria-busy="true"
                aria-label="Memuat calendar of event"
                style={{
                    backgroundColor: 'var(--card-bg, #fff)',
                    border: '1px solid var(--border-color, #e2e8f0)',
                    borderRadius: '16px',
                    padding: '24px',
                    boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.06))',
                    marginBottom: '32px',
                }}
            >
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '20px' }}>
                    <Calendar size={16} aria-hidden="true" style={{ color: '#335c4d' }} />
                    <h2 style={{ fontSize: '14.5px', fontWeight: 700, color: '#335c4d', margin: 0 }}>
                        CALENDAR OF EVENT
                    </h2>
                </div>

                <div className="coe-skel-unified" style={{ display: 'grid', gridTemplateColumns: '360px 1fr', gap: '24px' }}>
                    <div className="skeleton-dashboard" style={{ height: '300px', borderRadius: '12px', backgroundColor: '#f1f5f9' }} />
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
                        {[1, 2, 3, 4].map((i) => (
                            <div key={i} className="skeleton-dashboard" style={{ height: '54px', borderRadius: '8px', backgroundColor: '#f1f5f9' }} />
                        ))}
                    </div>
                </div>
            </div>
        );
    }

    return (
        <section
            aria-label="Calendar of Event"
            style={{
                backgroundColor: 'var(--card-bg, #fff)',
                border: '1px solid var(--border-color, #e2e8f0)',
                borderRadius: '16px',
                padding: '24px',
                boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.06))',
                marginBottom: '32px',
            }}
        >
            <style>{`
                .coe-unified-grid {
                    display: grid;
                    grid-template-columns: 360px 1fr;
                    gap: 24px;
                    align-items: stretch;
                }
                @media (max-width: 900px) {
                    .coe-unified-grid {
                        grid-template-columns: 1fr;
                    }
                }
            `}</style>

            {/* Header Widget */}
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <Calendar size={18} aria-hidden="true" style={{ color: '#335c4d' }} />
                    <h2 style={{ fontSize: '15.5px', fontWeight: 800, color: 'var(--text-primary)', margin: 0, textTransform: 'uppercase', letterSpacing: '0.4px' }}>
                        CALENDAR OF EVENT
                    </h2>
                </div>
                <span style={{ fontSize: '12.5px', color: 'var(--text-secondary)', fontWeight: 600 }}>
                    {MONTH_NAMES[viewMonth]} {viewYear}
                </span>
            </div>

            {/* Konten 2 Kolom: Kalender (Kiri) + Agenda List (Kanan) */}
            <div className="coe-unified-grid">
                {/* Kolom Kiri: Mini Calendar */}
                <div
                    style={{
                        padding: '16px',
                        border: '1px solid var(--border-color, #e2e8f0)',
                        borderRadius: '12px',
                        boxSizing: 'border-box',
                        backgroundColor: '#ffffff',
                    }}
                >
                    <MiniCalendar
                        coeEvents={coeEvents}
                        selectedDate={selectedDate}
                        onSelectDate={setSelectedDate}
                        viewYear={viewYear}
                        viewMonth={viewMonth}
                        onPrevMonth={handlePrevMonth}
                        onNextMonth={handleNextMonth}
                    />
                </div>

                {/* Kolom Kanan: Agenda Kegiatan */}
                <div
                    style={{
                        display: 'flex',
                        flexDirection: 'column',
                        justifyContent: 'space-between',
                        minWidth: 0,
                    }}
                >
                    <div>
                        <div
                            style={{
                                display: 'flex',
                                justifyContent: 'space-between',
                                alignItems: 'center',
                                marginBottom: '14px',
                                flexWrap: 'wrap',
                                gap: '8px',
                            }}
                        >
                            <span style={{ fontSize: '14px', fontWeight: 700, color: 'var(--text-primary)' }}>
                                {selectedDate
                                    ? `Agenda: ${formatSelectedDate(selectedDate)}`
                                    : isUpcomingFallback
                                        ? 'Daftar Agenda Kegiatan (Mendatang)'
                                        : `Daftar Agenda Kegiatan — ${MONTH_NAMES[viewMonth]} ${viewYear}`}
                            </span>
                            {selectedDate && (
                                <button
                                    type="button"
                                    onClick={() => setSelectedDate(null)}
                                    style={{
                                        background: 'none',
                                        border: 'none',
                                        color: '#335c4d',
                                        fontSize: '12px',
                                        fontWeight: 600,
                                        cursor: 'pointer',
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        gap: '2px',
                                        padding: '2px 6px',
                                    }}
                                >
                                    <X size={12} /> Tampilkan Semua
                                </button>
                            )}
                        </div>

                        {isUpcomingFallback && !selectedDate && (
                            <div style={{ fontSize: '12px', color: 'var(--text-secondary)', marginBottom: '10px' }}>
                                Tidak ada agenda pada bulan {MONTH_NAMES[viewMonth]} {viewYear}. Menampilkan agenda terdekat:
                            </div>
                        )}

                        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                            {displayEvents.length > 0 ? (
                                displayEvents.slice(0, 5).map((evt, idx) => {
                                    const evtColor = normalizeCoeColor(evt.category_color);
                                    const { color: statusColor, bg: statusBg, border: statusBorder } = getStatusStyle(evt.status);
                                    const hasMultiDay = evt.end_date && cleanDateStr(evt.end_date) !== cleanDateStr(evt.start_date);

                                    return (
                                        <div
                                            key={evt.id ?? idx}
                                            style={{
                                                display: 'flex',
                                                gap: '14px',
                                                borderBottom:
                                                    idx !== Math.min(displayEvents.length, 5) - 1
                                                        ? '1px solid var(--border-color)'
                                                        : 'none',
                                                paddingBottom: '10px',
                                                alignItems: 'center',
                                            }}
                                        >
                                            <div
                                                style={{
                                                    backgroundColor: `${evtColor}18`,
                                                    borderRadius: '8px',
                                                    width: '48px',
                                                    minWidth: '48px',
                                                    height: '46px',
                                                    display: 'flex',
                                                    flexDirection: 'column',
                                                    alignItems: 'center',
                                                    justifyContent: 'center',
                                                    border: `1px solid ${evtColor}40`,
                                                }}
                                            >
                                                <span style={{ fontSize: '18px', fontWeight: 800, color: evtColor, lineHeight: 1 }}>
                                                    {formatEventDay(evt)}
                                                </span>
                                                <span
                                                    style={{
                                                        fontSize: '10px',
                                                        color: evtColor,
                                                        fontWeight: 700,
                                                        textTransform: 'uppercase',
                                                        opacity: 0.9,
                                                        marginTop: '2px',
                                                    }}
                                                >
                                                    {formatEventMonth(evt)}
                                                </span>
                                            </div>
                                            <div style={{ flex: 1, minWidth: 0 }}>
                                                <div
                                                    style={{
                                                        fontSize: '14px',
                                                        fontWeight: 600,
                                                        color: 'var(--text-primary)',
                                                        overflow: 'hidden',
                                                        textOverflow: 'ellipsis',
                                                        whiteSpace: 'nowrap',
                                                    }}
                                                    title={evt.title}
                                                >
                                                    {evt.title}
                                                </div>
                                                <div style={{ display: 'flex', gap: '8px', alignItems: 'center', marginTop: '2px', flexWrap: 'wrap' }}>
                                                    {evt.category && (
                                                        <span style={{ fontSize: '12px', color: evtColor, fontWeight: 600 }}>
                                                             {evt.category}
                                                        </span>
                                                    )}
                                                    {evt.dept && evt.dept !== '-' && (
                                                        <span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>
                                                            • {evt.dept}
                                                        </span>
                                                    )}
                                                    {hasMultiDay && (
                                                        <span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>
                                                            • s/d {formatSelectedDate(evt.end_date)}
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                            <span
                                                style={{
                                                    fontSize: '11px',
                                                    fontWeight: 700,
                                                    padding: '3px 8px',
                                                    borderRadius: '999px',
                                                    backgroundColor: statusBg,
                                                    color: statusColor,
                                                    border: statusBorder,
                                                    whiteSpace: 'nowrap',
                                                    flexShrink: 0,
                                                }}
                                            >
                                                {evt.status?.toUpperCase() || 'SCHEDULED'}
                                            </span>
                                        </div>
                                    );
                                })
                            ) : (
                                <div style={{ textAlign: 'center', padding: '28px 0', color: 'var(--text-secondary)', fontSize: '13px' }}>
                                    {selectedDate ? 'Tidak ada agenda kegiatan pada tanggal ini.' : 'Tidak ada agenda kegiatan saat ini.'}
                                </div>
                            )}
                        </div>
                    </div>

                    <div style={{ borderTop: '1px solid var(--border-color)', paddingTop: '12px', marginTop: '12px', textAlign: 'center' }}>
                        <a
                            href="/coe/calendar"
                            aria-label="Lihat kalender lengkap"
                            style={{
                                fontSize: '13px',
                                color: '#335c4d',
                                fontWeight: 700,
                                textDecoration: 'none',
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '4px',
                                minHeight: '44px',
                                justifyContent: 'center',
                                padding: '6px 12px',
                            }}
                        >
                            Lihat Kalender Lengkap <ArrowRight size={13} aria-hidden="true" />
                        </a>
                    </div>
                </div>
            </div>
        </section>
    );
}

import React, { Suspense, lazy } from 'react';
import { ChevronLeft, ChevronRight, Search, RefreshCw, Calendar as CalendarIcon } from 'lucide-react';
import useCalendar from '../Hooks/useCalendar';
import CalendarModal from './CalendarModal';
import CoeLayout from '../../../Layouts/CoeLayout';
import { Head } from '@inertiajs/react';
const FullCalendar = lazy(() => import('@fullcalendar/react'));
import dayGridPlugin from '@fullcalendar/daygrid';
import idLocale from '@fullcalendar/core/locales/id';

const cardStyle = {
    backgroundColor: '#fff',
    border: '1px solid #e2e8f0',
    borderRadius: '12px',
    padding: '24px',
    boxShadow: '0 1px 3px 0 rgba(0, 0, 0, 0.05)',
};

const inputStyle = {
    width: "100%",
    padding: "9px 12px",
    border: "1.5px solid #e2e8f0",
    borderRadius: "8px",
    fontSize: "13px",
    color: "#0f172a",
    outline: "none",
    boxSizing: "border-box",
    backgroundColor: "#fff",
};

const MONTH_NAMES = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember"
];

const DAY_NAMES = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];

export default function CalendarView() {
    const {
        currentDate,
        year,
        month,
        categories,
        events,
        loading,
        filterCategory,
        setFilterCategory,
        searchQuery,
        setSearchQuery,
        selectedEvent,
        setSelectedEvent,
        calendarCells,
        getEventsForDate,
        handlePrevMonth,
        handleNextMonth,
        handleToday,
        goToMonth,
        fetchEvents,
    } = useCalendar();

    const calendarRef = React.useRef(null);

    // Sync external currentDate state to FullCalendar view
    React.useEffect(() => {
        if (calendarRef.current) {
            const calendarApi = calendarRef.current.getApi();
            calendarApi.gotoDate(currentDate);
        }
    }, [currentDate]);

    // Hitung warna teks kontras (gelap/terang) berdasarkan kecerahan warna background
    const getContrastTextColor = (hex) => {
        if (!hex) return '#ffffff';
        let c = hex.replace('#', '');
        if (c.length === 3) c = c.split('').map(x => x + x).join('');
        if (c.length !== 6) return '#ffffff';
        const r = parseInt(c.substr(0, 2), 16);
        const g = parseInt(c.substr(2, 2), 16);
        const b = parseInt(c.substr(4, 2), 16);
        const yiq = ((r * 299) + (g * 587) + (b * 114)) / 1000;
        return yiq >= 165 ? '#0f172a' : '#ffffff';
    };

    // Format events for FullCalendar
    const formattedEvents = React.useMemo(() => {
        return events.map(ev => {
            const cleanDate = (dateVal) => {
                if (!dateVal) return null;
                return String(dateVal).split('T')[0].split(' ')[0];
            };

            const startDate = cleanDate(ev.start_date);
            let endDate = null;
            if (ev.end_date) {
                const endClean = cleanDate(ev.end_date);
                if (endClean) {
                    const d = new Date(endClean + 'T00:00:00');
                    d.setDate(d.getDate() + 1);
                    endDate = d.toISOString().split('T')[0];
                }
            }

            const color = ev.category?.color || '#3b82f6';
            const textColor = getContrastTextColor(color);

            return {
                id: ev.id,
                title: ev.title,
                start: startDate,
                end: endDate,
                allDay: true,
                backgroundColor: color,
                borderColor: color,
                textColor: textColor,
                display: 'block',
                extendedProps: {
                    originalEvent: ev
                }
            };
        });
    }, [events]);

    return (
        <CoeLayout>
            <Head title="Calendar of Event" />

            <div style={{ marginBottom: '20px' }}>
                <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>Calendar of Event</h1>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', marginTop: '4px' }}>Tinjauan agenda, rapat koordinasi, dan agenda penting Center of Excellence.</p>
            </div>

            {/* Filters Bar */}
            <div style={{ ...cardStyle, marginBottom: '20px', padding: '16px 20px' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '16px' }}>
                    <div style={{ display: 'flex', gap: '12px', alignItems: 'center', flexWrap: 'wrap' }}>
                        {/* Search Input */}
                        <div style={{ position: 'relative' }}>
                            <Search size={14} style={{ position: 'absolute', left: '12px', top: '50%', transform: 'translateY(-50%)', color: '#64748b' }} />
                            <input
                                value={searchQuery}
                                onChange={e => setSearchQuery(e.target.value)}
                                placeholder="Cari nama agenda..."
                                style={{ ...inputStyle, paddingLeft: '34px', width: 'min(220px, 100%)' }}
                            />
                        </div>

                        {/* Category Dropdown */}
                        <select
                            value={filterCategory}
                            onChange={e => setFilterCategory(e.target.value)}
                            style={{ ...inputStyle, width: '180px' }}
                        >
                            <option value="">Semua Kategori</option>
                            {categories.map(cat => (
                                <option key={cat.id} value={cat.id}>{cat.name}</option>
                            ))}
                        </select>

                        <button
                            onClick={fetchEvents}
                            style={{
                                display: "flex",
                                alignItems: "center",
                                gap: "6px",
                                padding: "9px 14px",
                                border: "1px solid #e2e8f0",
                                borderRadius: "8px",
                                backgroundColor: "#fff",
                                color: "#475569",
                                fontSize: "13px",
                                fontWeight: 600,
                                cursor: "pointer",
                            }}
                        >
                            <RefreshCw size={14} /> Refresh
                        </button>
                    </div>

                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap' }}>
                        <select
                            aria-label="Pilih bulan"
                            value={month}
                            onChange={e => goToMonth(year, Number(e.target.value))}
                            style={{ ...inputStyle, width: '130px' }}
                        >
                            {MONTH_NAMES.map((name, idx) => (
                                <option key={name} value={idx}>{name}</option>
                            ))}
                        </select>
                        <select
                            aria-label="Pilih tahun"
                            value={year}
                            onChange={e => goToMonth(Number(e.target.value), month)}
                            style={{ ...inputStyle, width: '95px' }}
                        >
                            {Array.from({ length: 11 }, (_, i) => new Date().getFullYear() - 5 + i).map(y => (
                                <option key={y} value={y}>{y}</option>
                            ))}
                        </select>
                        <button
                            onClick={handleToday}
                            style={{
                                padding: '9px 16px',
                                border: '1px solid #cbd5e1',
                                borderRadius: '8px',
                                fontSize: '13px',
                                fontWeight: 600,
                                backgroundColor: '#fff',
                                color: '#334155',
                                cursor: 'pointer'
                            }}
                        >
                            Hari Ini
                        </button>
                        <div style={{ display: 'flex', border: '1px solid #cbd5e1', borderRadius: '8px', overflow: 'hidden' }}>
                            <button
                                onClick={handlePrevMonth}
                                aria-label="Bulan sebelumnya"
                                style={{ padding: '8px 12px', backgroundColor: '#fff', border: 'none', borderRight: '1px solid #cbd5e1', cursor: 'pointer', display: 'flex', alignItems: 'center' }}
                            >
                                <ChevronLeft size={16} />
                            </button>
                            <button
                                onClick={handleNextMonth}
                                aria-label="Bulan berikutnya"
                                style={{ padding: '8px 12px', backgroundColor: '#fff', border: 'none', cursor: 'pointer', display: 'flex', alignItems: 'center' }}
                            >
                                <ChevronRight size={16} />
                            </button>
                        </div>
                    </div>
                </div>

                {/* Category Legends */}
                {categories.length > 0 && (
                    <div style={{ display: 'flex', gap: '16px', flexWrap: 'wrap', marginTop: '16px', paddingTop: '16px', borderTop: '1px solid #f1f5f9' }}>
                        <span style={{ fontSize: '12px', fontWeight: 700, color: '#64748b' }}>Legenda Kategori:</span>
                        {categories.map(cat => (
                            <div key={cat.id} style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                                <div style={{ width: '12px', height: '12px', borderRadius: '3px', backgroundColor: cat.color || '#e2e8f0' }} />
                                <span style={{ fontSize: '11px', fontWeight: 600, color: '#475569' }}>{cat.name}</span>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {/* Monthly Calendar View */}
            <div style={{ ...cardStyle, padding: '24px' }}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '16px', flexWrap: 'wrap', gap: '8px' }}>
                    <h2 style={{ fontSize: '18px', fontWeight: 800, color: '#0f172a', margin: 0, display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <CalendarIcon size={18} style={{ color: 'var(--primary)' }} aria-hidden="true" />
                        {MONTH_NAMES[month]} {year}
                    </h2>
                    <span style={{ fontSize: '12px', color: '#64748b', fontWeight: 600 }}>
                        Hari ini: {new Date().toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' })}
                    </span>
                </div>
                <Suspense fallback={<div style={{ height: '400px', display: 'flex', alignItems: 'center', justifyContent: 'center', color: 'var(--text-secondary)' }} role="status" aria-live="polite">Memuat kalender...</div>}>
                    <FullCalendar
                        key={`${year}-${month}`}
                        ref={calendarRef}
                        plugins={[dayGridPlugin]}
                        initialView="dayGridMonth"
                        initialDate={new Date(year, month, 1)}
                        locale={idLocale}
                        firstDay={0}
                        dayHeaderFormat={{ weekday: 'short' }}
                        dayHeaderContent={(arg) => DAY_NAMES[arg.date.getDay()]}
                        fixedWeekCount={false}
                        dayMaxEvents={3}
                        moreLinkContent={(arg) => `+${arg.num} lainnya`}
                        headerToolbar={false}
                        events={formattedEvents}
                        eventDisplay="block"
                        displayEventTime={false}
                        height="auto"
                        eventClick={(info) => {
                            setSelectedEvent(info.event.extendedProps.originalEvent);
                        }}
                    />
                </Suspense>
                
                <style>{`
                    .fc {
                        font-family: inherit;
                    }
                    .fc-scrollgrid {
                        border: 1px solid #e2e8f0 !important;
                        border-radius: 12px !important;
                        overflow: hidden !important;
                    }
                    .fc-col-header-cell {
                        background-color: #f8fafc !important;
                        padding: 12px 0 !important;
                        border: 1px solid #e2e8f0 !important;
                    }
                    .fc-col-header-cell-cushion {
                        font-size: 11px !important;
                        font-weight: 700 !important;
                        text-transform: uppercase !important;
                        color: #475569 !important;
                        text-decoration: none !important;
                        letter-spacing: 0.5px;
                    }
                    .fc-day {
                        border: 1px solid #e2e8f0 !important;
                    }
                    .fc-day-other {
                        background-color: #f8fafc !important;
                        opacity: 0.6;
                    }
                    .fc-daygrid-day-number {
                        font-size: 12px !important;
                        font-weight: 700 !important;
                        color: #475569 !important;
                        text-decoration: none !important;
                        padding: 8px 10px !important;
                    }
                    .fc-daygrid-day.fc-day-today {
                        background-color: #f1f5f9 !important;
                    }
                    .fc-daygrid-day.fc-day-today .fc-daygrid-day-number {
                        color: var(--primary) !important;
                        font-weight: 800 !important;
                    }
                    .fc-event {
                        cursor: pointer !important;
                        border-radius: 6px !important;
                        padding: 4px 8px !important;
                        font-size: 11.5px !important;
                        font-weight: 700 !important;
                        border: none !important;
                        box-shadow: 0 1px 3px rgba(0,0,0,0.06) !important;
                        margin: 2px 4px !important;
                        transition: transform 0.15s ease, box-shadow 0.15s ease !important;
                        color: inherit !important;
                    }
                    .fc-event:hover {
                        transform: translateY(-0.5px) !important;
                        box-shadow: 0 2px 4px rgba(0,0,0,0.08) !important;
                        filter: brightness(0.95) !important;
                    }
                    .fc-event-title {
                        font-weight: 700 !important;
                        color: inherit !important;
                    }
                    .fc-event-time {
                        display: none !important;
                    }
                    .fc .fc-daygrid-day-frame {
                        min-height: 104px;
                    }
                    .fc .fc-daygrid-day-top {
                        flex-direction: row;
                    }
                    .fc .fc-daygrid-day.fc-day-today .fc-daygrid-day-number {
                        background-color: var(--primary, #153B73);
                        color: #fff !important;
                        border-radius: 999px;
                        min-width: 26px;
                        height: 26px;
                        padding: 0 8px !important;
                        margin: 6px;
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                    }
                    .fc .fc-day-sat, .fc .fc-day-sun {
                        background-color: #fcfcfd;
                    }
                    .fc .fc-daygrid-more-link {
                        font-size: 11px;
                        font-weight: 700;
                        color: var(--primary, #153B73);
                        margin-left: 6px;
                    }
                    .fc-daygrid-dot-event {
                        background-color: #f1f5f9 !important;
                        border: 1px solid #e2e8f0 !important;
                        color: #0f172a !important;
                    }
                    .fc-daygrid-dot-event .fc-event-title {
                        color: #0f172a !important;
                    }
                    .fc-daygrid-block-event .fc-event-title {
                        color: inherit !important;
                    }
                `}</style>
            </div>

            <CalendarModal
                selectedEvent={selectedEvent}
                onClose={() => setSelectedEvent(null)}
            />
        </CoeLayout>
    );
}

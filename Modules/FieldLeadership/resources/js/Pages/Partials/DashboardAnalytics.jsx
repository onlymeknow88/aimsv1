import React, { useState, useEffect, useCallback } from 'react';
import axios from 'axios';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    ArcElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';
import { Bar, Doughnut, Pie } from 'react-chartjs-2';
import { Search, Calendar, BarChart3, Filter, RefreshCw } from 'lucide-react';

ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
    ArcElement,
    Title,
    Tooltip,
    Legend
);

const FLS_PRIMARY   = 'var(--primary, #153B73)';
const FLS_SECONDARY = '#FF8C24';
const CHART_COLORS = [
    '#1D4ED8', '#0284C7', '#0D9488', '#16A34A',
    '#D97706', '#EA580C', '#DC2626', '#7C3AED',
    '#DB2777', '#475569'
];

function ChartCard({ title, subtitle, children, height = 240 }) {
    return (
        <div style={{
            backgroundColor: 'var(--card-bg, #fff)',
            border: '1px solid var(--border-color, #e2e8f0)',
            borderRadius: '12px',
            padding: '16px 20px',
            boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
            display: 'flex',
            flexDirection: 'column',
        }}>
            <div style={{ marginBottom: '12px' }}>
                <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary, #0f172a)', margin: 0 }}>
                    {title}
                </h4>
                {subtitle && (
                    <span style={{ fontSize: '11px', color: 'var(--text-secondary, #64748b)' }}>
                        {subtitle}
                    </span>
                )}
            </div>
            <div style={{ height: `${height}px`, position: 'relative', width: '100%' }}>
                {children}
            </div>
        </div>
    );
}

export default function DashboardAnalytics() {
    const [activeTab, setActiveTab] = useState('hazard_report'); // 'hazard_report' | 'pto_ttt'
    const [search, setSearch]       = useState('');
    const [month, setMonth]         = useState('');
    const [year, setYear]           = useState(new Date().getFullYear().toString());
    const [loading, setLoading]     = useState(true);
    const [data, setData]           = useState(null);

    const fetchData = useCallback(async () => {
        setLoading(true);
        try {
            const res = await axios.get('/api/field-leadership/analytics', {
                params: {
                    view: activeTab,
                    search: search || undefined,
                    month: month || undefined,
                    year: year || undefined,
                }
            });
            if (res.data?.result) {
                setData(res.data.result);
            }
        } catch (err) {
            console.error('Fetch analytics failed', err);
        } finally {
            setLoading(false);
        }
    }, [activeTab, search, month, year]);

    useEffect(() => {
        fetchData();
    }, [fetchData]);

    const formatBarData = (items = [], label = 'Jumlah', color = '#1D4ED8') => {
        const labels = items.map(i => i.name || '—');
        const values = items.map(i => i.count || 0);
        return {
            labels,
            datasets: [
                {
                    label,
                    data: values,
                    backgroundColor: color,
                    borderRadius: 4,
                }
            ]
        };
    };

    const formatPieData = (items = [], label = 'Jumlah') => {
        const labels = items.map(i => i.name || '—');
        const values = items.map(i => i.count || 0);
        return {
            labels,
            datasets: [
                {
                    label,
                    data: values,
                    backgroundColor: CHART_COLORS.slice(0, labels.length),
                    borderWidth: 1,
                    borderColor: '#ffffff',
                }
            ]
        };
    };

    const barOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { cornerRadius: 4 }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { precision: 0, font: { size: 10 } },
                grid: { color: '#f1f5f9' }
            },
            x: {
                ticks: {
                    font: { size: 10 },
                    maxRotation: 25,
                    minRotation: 0,
                    callback: function(val) {
                        const lbl = this.getLabelForValue(val);
                        return lbl.length > 14 ? lbl.slice(0, 14) + '...' : lbl;
                    }
                },
                grid: { display: false }
            }
        }
    };

    const pieOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: { boxWidth: 10, font: { size: 10 }, padding: 8 }
            },
            tooltip: { cornerRadius: 4 }
        }
    };

    const currentYear = new Date().getFullYear();
    const yearOptions = [currentYear - 2, currentYear - 1, currentYear, currentYear + 1];

    const months = [
        { val: '', label: 'Semua Bulan' },
        { val: '1', label: 'Januari' },
        { val: '2', label: 'Februari' },
        { val: '3', label: 'Maret' },
        { val: '4', label: 'April' },
        { val: '5', label: 'Mei' },
        { val: '6', label: 'Juni' },
        { val: '7', label: 'Juli' },
        { val: '8', label: 'Agustus' },
        { val: '9', label: 'September' },
        { val: '10', label: 'Oktober' },
        { val: '11', label: 'November' },
        { val: '12', label: 'Desember' },
    ];

    return (
        <div style={{
            backgroundColor: 'var(--card-bg, #fff)',
            border: '1px solid var(--border-color, #e2e8f0)',
            borderRadius: '14px',
            padding: '24px',
            marginBottom: '28px',
            boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
        }}>
            {/* Header & Tabs */}
            <div style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                flexWrap: 'wrap',
                gap: '16px',
                borderBottom: '2px solid var(--border-color, #e2e8f0)',
                paddingBottom: '16px',
                marginBottom: '20px',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <BarChart3 size={18} style={{ color: FLS_PRIMARY }} />
                    <h2 style={{ fontSize: '15px', fontWeight: 800, color: 'var(--text-primary, #0f172a)', margin: 0 }}>
                        Analitik Visualisasi Observasi
                    </h2>
                </div>

                {/* Tabs */}
                <div style={{
                    display: 'flex',
                    backgroundColor: '#f1f5f9',
                    borderRadius: '8px',
                    padding: '3px',
                    gap: '2px',
                }}>
                    <button
                        type="button"
                        onClick={() => setActiveTab('hazard_report')}
                        style={{
                            padding: '8px 16px',
                            border: 'none',
                            borderRadius: '6px',
                            fontSize: '12px',
                            fontWeight: activeTab === 'hazard_report' ? 700 : 500,
                            backgroundColor: activeTab === 'hazard_report' ? '#fff' : 'transparent',
                            color: activeTab === 'hazard_report' ? FLS_PRIMARY : 'var(--text-secondary, #64748b)',
                            cursor: 'pointer',
                            boxShadow: activeTab === 'hazard_report' ? '0 1px 3px rgba(0,0,0,0.1)' : 'none',
                            transition: 'all 0.2s',
                        }}
                    >
                        Hazard Report (HR)
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('pto_ttt')}
                        style={{
                            padding: '8px 16px',
                            border: 'none',
                            borderRadius: '6px',
                            fontSize: '12px',
                            fontWeight: activeTab === 'pto_ttt' ? 700 : 500,
                            backgroundColor: activeTab === 'pto_ttt' ? '#fff' : 'transparent',
                            color: activeTab === 'pto_ttt' ? FLS_PRIMARY : 'var(--text-secondary, #64748b)',
                            cursor: 'pointer',
                            boxShadow: activeTab === 'pto_ttt' ? '0 1px 3px rgba(0,0,0,0.1)' : 'none',
                            transition: 'all 0.2s',
                        }}
                    >
                        Plan Task Observation (PTO) &amp; Takes Time Talk (TTT)
                    </button>
                </div>
            </div>

            {/* Filter / Search Panel */}
            <div style={{
                display: 'flex',
                alignItems: 'center',
                flexWrap: 'wrap',
                gap: '12px',
                marginBottom: '24px',
                backgroundColor: '#f8fafc',
                padding: '12px 16px',
                borderRadius: '8px',
                border: '1px solid #f1f5f9',
            }}>
                {/* Search */}
                <div style={{ position: 'relative', flex: '1 1 220px', minWidth: '180px' }}>
                    <Search size={14} style={{ position: 'absolute', left: '10px', top: '10px', color: 'var(--text-muted, #94a3b8)' }} />
                    <input
                        type="text"
                        value={search}
                        onChange={e => setSearch(e.target.value)}
                        placeholder="Cari nama tim yang buat..."
                        style={{
                            width: '100%',
                            padding: '7px 10px 7px 32px',
                            borderRadius: '6px',
                            border: '1px solid var(--border-color, #cbd5e1)',
                            fontSize: '12px',
                            outline: 'none',
                            boxSizing: 'border-box',
                            backgroundColor: '#fff',
                        }}
                    />
                </div>

                {/* Bulan */}
                <div style={{ flex: '0 0 auto' }}>
                    <select
                        value={month}
                        onChange={e => setMonth(e.target.value)}
                        style={{
                            padding: '7px 12px',
                            borderRadius: '6px',
                            border: '1px solid var(--border-color, #cbd5e1)',
                            fontSize: '12px',
                            outline: 'none',
                            backgroundColor: '#fff',
                            cursor: 'pointer',
                        }}
                    >
                        {months.map(m => (
                            <option key={m.val} value={m.val}>{m.label}</option>
                        ))}
                    </select>
                </div>

                {/* Tahun */}
                <div style={{ flex: '0 0 auto' }}>
                    <select
                        value={year}
                        onChange={e => setYear(e.target.value)}
                        style={{
                            padding: '7px 12px',
                            borderRadius: '6px',
                            border: '1px solid var(--border-color, #cbd5e1)',
                            fontSize: '12px',
                            outline: 'none',
                            backgroundColor: '#fff',
                            cursor: 'pointer',
                        }}
                    >
                        {yearOptions.map(y => (
                            <option key={y} value={y}>{y}</option>
                        ))}
                    </select>
                </div>

                <button
                    type="button"
                    onClick={fetchData}
                    disabled={loading}
                    style={{
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '6px',
                        padding: '7px 14px',
                        backgroundColor: '#fff',
                        border: '1px solid var(--border-color, #cbd5e1)',
                        borderRadius: '6px',
                        fontSize: '12px',
                        fontWeight: 600,
                        cursor: loading ? 'not-allowed' : 'pointer',
                        color: 'var(--text-primary)',
                    }}
                >
                    <RefreshCw size={12} className={loading ? 'animate-spin' : ''} />
                    Refresh
                </button>
            </div>

            {/* Charts Grid */}
            {loading ? (
                <div style={{ textAlign: 'center', padding: '60px 20px', color: 'var(--text-secondary)' }}>
                    <div style={{ display: 'inline-block', marginBottom: '8px' }}>
                        <RefreshCw size={24} className="animate-spin" style={{ color: FLS_PRIMARY }} />
                    </div>
                    <p style={{ margin: 0, fontSize: '12px' }}>Memuat analitik grafik...</p>
                </div>
            ) : (
                <>
                    {activeTab === 'hazard_report' ? (
                        /* 6 GRAFIK UNTUK HAZARD REPORT */
                        <div style={{
                            display: 'grid',
                            gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))',
                            gap: '20px',
                        }}>
                            {/* 1. Perusahaan (Bar) */}
                            <ChartCard title="1. Distribusi per Perusahaan" subtitle="Grafik Batang (B)">
                                {data?.by_company?.length > 0 ? (
                                    <Bar data={formatBarData(data.by_company, 'Dokumen HR', '#1D4ED8')} options={barOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 2. Departemen (Bar) */}
                            <ChartCard title="2. Distribusi per Departemen" subtitle="Grafik Batang (B)">
                                {data?.by_department?.length > 0 ? (
                                    <Bar data={formatBarData(data.by_department, 'Dokumen HR', '#0284C7')} options={barOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 3. Bahaya (Pie) */}
                            <ChartCard title="3. Potensi Bahaya / Konsekuensi" subtitle="Grafik Pie (P)">
                                {data?.by_danger?.length > 0 ? (
                                    <Pie data={formatPieData(data.by_danger, 'Temuan')} options={pieOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 4. KTA (Pie) */}
                            <ChartCard title="4. Kondisi Tidak Aman (KTA)" subtitle="Grafik Pie (P)">
                                {data?.by_kta?.length > 0 ? (
                                    <Doughnut data={formatPieData(data.by_kta, 'Temuan KTA')} options={pieOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 5. Kategori Bahaya (Bar) */}
                            <ChartCard title="5. Kategori Bahaya" subtitle="Grafik Batang (B)">
                                {data?.by_category?.length > 0 ? (
                                    <Bar data={formatBarData(data.by_category, 'Kategori', '#EA580C')} options={barOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 6. Open & Closed Status (Pie) */}
                            <ChartCard title="6. Status Temuan (Open &amp; Closed)" subtitle="Grafik Pie (P)">
                                {data?.by_status?.length > 0 ? (
                                    <Pie data={formatPieData(data.by_status, 'Dokumen')} options={pieOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>
                        </div>
                    ) : (
                        /* 8 GRAFIK UNTUK PTO & TTT */
                        <div style={{
                            display: 'grid',
                            gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))',
                            gap: '20px',
                        }}>
                            {/* 1. Perusahaan (Bar) */}
                            <ChartCard title="1. Distribusi per Perusahaan" subtitle="Grafik Batang (B)">
                                {data?.by_company?.length > 0 ? (
                                    <Bar data={formatBarData(data.by_company, 'Dokumen PTO/TTT', '#1D4ED8')} options={barOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 2. Departemen (Bar) */}
                            <ChartCard title="2. Distribusi per Departemen" subtitle="Grafik Batang (B)">
                                {data?.by_department?.length > 0 ? (
                                    <Bar data={formatBarData(data.by_department, 'Dokumen PTO/TTT', '#0284C7')} options={barOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 3. Bahaya (Pie) */}
                            <ChartCard title="3. Potensi Bahaya / Konsekuensi" subtitle="Grafik Pie (P)">
                                {data?.by_danger?.length > 0 ? (
                                    <Pie data={formatPieData(data.by_danger, 'Temuan')} options={pieOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 4. KTA (Pie) */}
                            <ChartCard title="4. Kondisi Tidak Aman (KTA)" subtitle="Grafik Pie (P)">
                                {data?.by_kta?.length > 0 ? (
                                    <Doughnut data={formatPieData(data.by_kta, 'Temuan KTA')} options={pieOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 5. Kategori Bahaya (Bar) */}
                            <ChartCard title="5. Kategori Bahaya" subtitle="Grafik Batang (B)">
                                {data?.by_category?.length > 0 ? (
                                    <Bar data={formatBarData(data.by_category, 'Kategori', '#EA580C')} options={barOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 6. Open & Closed Status (Pie) */}
                            <ChartCard title="6. Status Temuan (Open &amp; Closed)" subtitle="Grafik Pie (P)">
                                {data?.by_status?.length > 0 ? (
                                    <Pie data={formatPieData(data.by_status, 'Dokumen')} options={pieOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 7. TTA (Pie) - Khusus PTO & TTT */}
                            <ChartCard title="7. Tindakan Tidak Aman (TTA)" subtitle="Grafik Pie (P)">
                                {data?.by_tta?.length > 0 ? (
                                    <Doughnut data={formatPieData(data.by_tta, 'Temuan TTA')} options={pieOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>

                            {/* 8. 6 Pertanyaan Klasifikasi Risiko (Bar) - Khusus PTO */}
                            <ChartCard title="8. Klasifikasi Risiko (6 Pertanyaan PTO)" subtitle="Grafik Batang (B)">
                                {data?.by_questions?.length > 0 ? (
                                    <Bar data={formatBarData(data.by_questions, 'Jawaban Ya', '#7C3AED')} options={barOptions} />
                                ) : (
                                    <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>Tidak ada data</div>
                                )}
                            </ChartCard>
                        </div>
                    )}
                </>
            )}
        </div>
    );
}

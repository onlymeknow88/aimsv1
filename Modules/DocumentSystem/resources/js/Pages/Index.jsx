import React, { useState, useEffect } from 'react';
import { Head, Link } from '@inertiajs/react';
import DocumentSystemLayout from '@DS/Layouts/DocumentSystemLayout';
import RunningNotification from '@DS/Components/RunningNotification';
import { FileText, Clock, AlertCircle, Trash2, ShieldAlert, BarChart3, Building2, Layers, PieChart } from 'lucide-react';
import { Bar, Doughnut } from 'react-chartjs-2';
import axios from 'axios';
import ChartDataLabels from 'chartjs-plugin-datalabels';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    ArcElement,
    Title as ChartTitle,
    Tooltip,
    Legend
} from 'chart.js';

// Register Chart.js components
ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
    ArcElement,
    ChartTitle,
    Tooltip,
    Legend,
    ChartDataLabels
);

// Palet warna unik untuk setiap kode CCOW
const CCOW_COLOR_MAP = {
    'AMI': '#10B981',
    'MAC': '#153B73',
    'LAC': '#2563EB',
    'JAC': '#F59E0B',
    'JUC': '#F59E0B',
    'KAC': '#8B5CF6',
    'SBC': '#EC4899',
    'RAC': '#14B8A6',
};

const FALLBACK_CCOW_COLORS = [
    '#10B981', '#153B73', '#2563EB', '#F59E0B',
    '#8B5CF6', '#EC4899', '#14B8A6'
];

const CCOW_ORDER = ['AMI', 'MAC', 'LAC', 'JUC', 'KAC', 'SBC', 'RAC'];

export default function Index() {
    const [data, setData] = useState({ stats: {}, departments: [], doc_levels: [], dept_module_chart: [], ccow_chart: [] });
    const [loading, setLoading] = useState(true);
    const [isMobile, setIsMobile] = useState(false);
    const [mainDiagramTab, setMainDiagramTab] = useState('all'); // 'all' | 'ccow' | 'dept'
    const [selectedDeptCcow, setSelectedDeptCcow] = useState('all');

    useEffect(() => {
        const handleResize = () => setIsMobile(window.innerWidth <= 768);
        handleResize();
        window.addEventListener('resize', handleResize);
        return () => window.removeEventListener('resize', handleResize);
    }, []);

    useEffect(() => {
        axios.get('/api/document-system/dashboard/stats')
            .then(res => {
                if (res.data?.result) {
                    setData(res.data.result);
                }
            })
            .catch(err => {
                console.error("Gagal memuat statistik dashboard:", err);
            })
            .finally(() => {
                setLoading(false);
            });
    }, []);

    const stats = data.stats || {};
    // UAT P2-12: filter MEMO, urutan SOP, TS, WIN, FORM
    const preferredOrder = ['SOP', 'TS', 'WIN', 'FORM'];
    const docLevels = (data.doc_levels || [])
        .filter((l) => l !== 'MEMO')
        .sort((a, b) => {
            const ia = preferredOrder.indexOf(a);
            const ib = preferredOrder.indexOf(b);
            return (ia === -1 ? 99 : ia) - (ib === -1 ? 99 : ib);
        });
    const isExcludedCcow = (item) => {
        const name = String(item?.ccow_name || item?.company_name || '').toLowerCase();
        const code = String(item?.ccow_code || item?.company_code || '').toUpperCase();
        return name.includes('pari') || ['PC', 'PAC', 'AMC'].includes(code);
    };

    const deptModuleChart = (data.dept_module_chart || []).filter(d => !isExcludedCcow(d));
    const ccowChart = (data.ccow_chart || [])
        .filter(c => !isExcludedCcow(c))
        .map(c => {
            const rawCode = (c.ccow_code || c.ccow_name || '').trim().toUpperCase();
            return {
                ...c,
                ccow_code: rawCode === 'JAC' ? 'JUC' : rawCode,
            };
        })
        .sort((a, b) => {
            const ia = CCOW_ORDER.indexOf(a.ccow_code);
            const ib = CCOW_ORDER.indexOf(b.ccow_code);
            return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
        });

    // Bar chart per CCOW comparison: X = CCOW Code ONLY (MAC, LAC, AMI, ...)
    const buildCcowComparisonData = (list) => ({
        labels: list.map(c => (c.ccow_code || c.ccow_name).trim().toUpperCase()),
        datasets: [
            {
                label: 'Total',
                data: list.map(c => c.total ?? 0),
                backgroundColor: '#153B73',
                borderRadius: 4,
                barThickness: isMobile ? 8 : 16,
                datalabels: {
                    display: true,
                    anchor: 'end',
                    align: 'end',
                    formatter: (v) => v > 0 ? v : '',
                    color: '#153B73',
                    font: { size: 8, family: 'Inter', weight: 'bold' },
                },
            },
            {
                label: 'Update',
                data: list.map(c => c.update ?? 0),
                backgroundColor: '#F59E0B',
                borderRadius: 4,
                barThickness: isMobile ? 8 : 16,
                datalabels: {
                    display: true,
                    anchor: 'end',
                    align: 'end',
                    formatter: (v) => v > 0 ? v : '',
                    color: '#F59E0B',
                    font: { size: 8, family: 'Inter', weight: 'bold' },
                },
            },
            {
                label: 'Tidak Update',
                data: list.map(c => c.tidak_update ?? 0),
                backgroundColor: '#2FBF71',
                borderRadius: 4,
                barThickness: isMobile ? 8 : 16,
                datalabels: {
                    display: true,
                    anchor: 'end',
                    align: 'end',
                    formatter: (v) => v > 0 ? v : '',
                    color: '#2FBF71',
                    font: { size: 8, family: 'Inter', weight: 'bold' },
                },
            },
        ],
    });

    // Bar chart per CCOW tingkat dokumen: X = document_level (SOP, TS, WIN, FORM)
    const buildCcowLevelChartData = (ccow) => ({
        labels: docLevels,
        datasets: [
            {
                label: 'Total',
                data: docLevels.map(l => ccow.levels?.[l]?.total ?? 0),
                backgroundColor: '#153B73',
                borderRadius: 3,
                barThickness: isMobile ? 8 : 14,
                datalabels: {
                    display: true,
                    anchor: 'end',
                    align: 'end',
                    formatter: (v) => v > 0 ? v : '',
                    color: '#153B73',
                    font: { size: 8, family: 'Inter', weight: 'bold' },
                },
            },
            {
                label: 'Update',
                data: docLevels.map(l => ccow.levels?.[l]?.update ?? 0),
                backgroundColor: '#F59E0B',
                borderRadius: 3,
                barThickness: isMobile ? 8 : 14,
                datalabels: {
                    display: true,
                    anchor: 'end',
                    align: 'end',
                    formatter: (v) => v > 0 ? v : '',
                    color: '#F59E0B',
                    font: { size: 8, family: 'Inter', weight: 'bold' },
                },
            },
            {
                label: 'Tidak Update',
                data: docLevels.map(l => ccow.levels?.[l]?.tidak_update ?? 0),
                backgroundColor: '#2FBF71',
                borderRadius: 3,
                barThickness: isMobile ? 8 : 14,
                datalabels: {
                    display: true,
                    anchor: 'end',
                    align: 'end',
                    formatter: (v) => v > 0 ? v : '',
                    color: '#2FBF71',
                    font: { size: 8, family: 'Inter', weight: 'bold' },
                },
            },
        ],
    });

    // Helper untuk mengambil level data bisnis proses berdasarkan filter CCOW
    const getDeptLevels = (dept) => {
        if (!selectedDeptCcow || selectedDeptCcow === 'all') {
            return dept.levels || {};
        }
        return dept.ccow_levels?.[selectedDeptCcow] || {};
    };

    // Bar chart per departemen: X = document_level (SOP, TS, WIN, FORM)
    const buildDeptChartData = (dept) => {
        const levels = getDeptLevels(dept);
        return {
            labels: docLevels,
            datasets: [
                {
                    label: 'Total',
                    data: docLevels.map(l => levels[l]?.total ?? 0),
                    backgroundColor: '#153B73',
                    borderRadius: 3,
                    barThickness: isMobile ? 8 : 14,
                    datalabels: {
                        display: true,
                        anchor: 'end',
                        align: 'end',
                        formatter: (v) => v > 0 ? v : '',
                        color: '#153B73',
                        font: { size: 8, family: 'Inter', weight: 'bold' },
                    },
                },
                {
                    label: 'Update',
                    data: docLevels.map(l => levels[l]?.update ?? 0),
                    backgroundColor: '#F59E0B',
                    borderRadius: 3,
                    barThickness: isMobile ? 8 : 14,
                    datalabels: {
                        display: true,
                        anchor: 'end',
                        align: 'end',
                        formatter: (v) => v > 0 ? v : '',
                        color: '#F59E0B',
                        font: { size: 8, family: 'Inter', weight: 'bold' },
                    },
                },
                {
                    label: 'Tidak Update',
                    data: docLevels.map(l => levels[l]?.tidak_update ?? 0),
                    backgroundColor: '#2FBF71',
                    borderRadius: 3,
                    barThickness: isMobile ? 8 : 14,
                    datalabels: {
                        display: true,
                        anchor: 'end',
                        align: 'end',
                        formatter: (v) => v > 0 ? v : '',
                        color: '#2FBF71',
                        font: { size: 8, family: 'Inter', weight: 'bold' },
                    },
                },
            ],
        };
    };

    const comparisonChartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        layout: { padding: { top: 20 } },
        plugins: {
            datalabels: {
                display: false,
            },
            legend: {
                display: true,
                position: 'bottom',
                labels: {
                    boxWidth: 10,
                    font: { size: 10, family: 'Inter' },
                    color: '#6B7280',
                }
            },
            tooltip: {
                backgroundColor: '#10233F',
                titleFont: { size: 11, family: 'Inter' },
                bodyFont: { size: 10, family: 'Inter' },
                padding: 10,
                cornerRadius: 6,
                callbacks: {
                    title: (items) => {
                        const idx = items[0]?.dataIndex;
                        const c = ccowChart[idx];
                        return c ? `${c.ccow_name} (${c.ccow_code || '-'})` : (items[0]?.label || '');
                    }
                }
            }
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: {
                    font: { size: isMobile ? 8 : 10, family: 'Inter' },
                    color: '#4B5563',
                    maxRotation: isMobile ? 45 : 25,
                    minRotation: 0,
                }
            },
            y: {
                beginAtZero: true,
                border: { dash: [4, 4] },
                grid: { color: '#E7ECF3' },
                ticks: {
                    stepSize: 50,
                    font: { size: 9, family: 'Inter' },
                    color: '#6B7280',
                }
            },
        }
    };

    const deptChartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        layout: { padding: { top: 16 } },
        plugins: {
            datalabels: {
                display: false, // default off, tiap dataset override sendiri
            },
            legend: {
                display: true,
                position: 'bottom',
                labels: {
                    boxWidth: 8,
                    font: { size: 9, family: 'Inter' },
                    color: '#6B7280',
                }
            },
            tooltip: {
                backgroundColor: '#10233F',
                titleFont: { size: 10, family: 'Inter' },
                bodyFont: { size: 10, family: 'Inter' },
                padding: 8,
                cornerRadius: 6,
            }
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: {
                    font: { size: 9, family: 'Inter' },
                    color: '#6B7280',
                    maxRotation: 30,
                    minRotation: 0,
                }
            },
            y: {
                beginAtZero: true,
                border: { dash: [4, 4] },
                grid: { color: '#E7ECF3' },
                ticks: {
                    stepSize: 1,
                    font: { size: 9, family: 'Inter' },
                    color: '#6B7280',
                }
            },
        }
    };

    const activeDocs   = stats.active_docs ?? 0;
    const ongoingDocs  = stats.ongoing_docs ?? 0;
    const draftDocs    = stats.draft_docs ?? 0;
    const obsoleteDocs = stats.obsolete_docs ?? 0;
    const totalDocs    = activeDocs + ongoingDocs + draftDocs + obsoleteDocs;

    const formatDocPct = (val) => {
        if (!totalDocs || val === 0) return '0%';
        const p = (val / totalDocs) * 100;
        if (p < 0.05) return '<0.1%';
        if (p < 1) return `${p.toFixed(1)}%`;
        if (p > 99 && p < 100) return '99.5%';
        return `${Math.round(p)}%`;
    };

    const statCards = [
        { 
            title: 'Active Documents', 
            count: stats.active_docs ?? 0, 
            badge: formatDocPct(stats.active_docs ?? 0),
            icon: FileText, 
            bg: 'linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%)', 
            border: '#a7f3d0', 
            titleColor: '#065f46',
            countColor: '#047857',
            iconBg: '#10b981', 
            badgeBg: '#ffffff',
            badgeColor: '#047857',
            badgeBorder: '#6ee7b7',
            href: '/document-system/active' 
        },
        { 
            title: 'On Review', 
            count: stats.ongoing_docs ?? 0, 
            badge: formatDocPct(stats.ongoing_docs ?? 0),
            icon: Clock, 
            bg: 'linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%)', 
            border: '#fde68a', 
            titleColor: '#92400e',
            countColor: '#b45309',
            iconBg: '#f59e0b', 
            badgeBg: '#ffffff',
            badgeColor: '#b45309',
            badgeBorder: '#fcd34d',
            href: '/document-system/ongoing' 
        },
        { 
            title: 'Draft Documents', 
            count: stats.draft_docs ?? 0, 
            badge: formatDocPct(stats.draft_docs ?? 0),
            icon: AlertCircle, 
            bg: 'linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%)', 
            border: '#c7d2fe', 
            titleColor: '#3730a3',
            countColor: '#4338ca',
            iconBg: '#6366f1', 
            badgeBg: '#ffffff',
            badgeColor: '#4338ca',
            badgeBorder: '#a5b4fc',
            href: '/document-system/draft' 
        },
        { 
            title: 'Obsolete Archive', 
            count: stats.obsolete_docs ?? 0, 
            badge: formatDocPct(stats.obsolete_docs ?? 0),
            icon: Trash2, 
            bg: 'linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%)', 
            border: '#fecaca', 
            titleColor: '#991b1b',
            countColor: '#b91c1c',
            iconBg: '#ef4444', 
            badgeBg: '#ffffff',
            badgeColor: '#b91c1c',
            badgeBorder: '#fca5a5',
            href: '/document-system/obsolete' 
        },
        { 
            title: 'Active JSA', 
            count: stats.jsa_active ?? 0, 
            badge: 'JSA',
            icon: ShieldAlert, 
            bg: 'linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%)', 
            border: '#bae6fd', 
            titleColor: '#075985',
            countColor: '#0369a1',
            iconBg: '#0284c7', 
            badgeBg: '#ffffff',
            badgeColor: '#0369a1',
            badgeBorder: '#7dd3fc',
            href: '/document-system/jsa' 
        },
    ];

    const doughnutItems = [
        { label: 'Active Document', count: activeDocs,   pct: formatDocPct(activeDocs),   color: '#10B981', bg: 'rgba(16, 185, 129, 0.1)' },
        { label: 'On Review',        count: ongoingDocs,  pct: formatDocPct(ongoingDocs),  color: '#F59E0B', bg: 'rgba(245, 158, 11, 0.1)' },
        { label: 'Draft',            count: draftDocs,    pct: formatDocPct(draftDocs),    color: '#6366F1', bg: 'rgba(99, 102, 241, 0.1)' },
        { label: 'Obsolete',         count: obsoleteDocs, pct: formatDocPct(obsoleteDocs), color: '#EF4444', bg: 'rgba(239, 68, 68, 0.1)' },
    ];

    const minVisual = totalDocs > 0 ? Math.max(1, Math.round(totalDocs * 0.035)) : 1;
    const visualDoughnutData = [activeDocs, ongoingDocs, draftDocs, obsoleteDocs].map(v => v > 0 ? Math.max(v, minVisual) : 0);

    const doughnutChartData = {
        labels: doughnutItems.map(i => i.label),
        datasets: [{
            data: visualDoughnutData,
            backgroundColor: doughnutItems.map(i => i.color),
            borderWidth: 2,
            borderColor: '#ffffff',
            hoverOffset: 6,
            datalabels: { display: false }
        }]
    };

    const doughnutChartOptions = {
        cutout: '72%',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            datalabels: { display: false },
            tooltip: {
                backgroundColor: '#10233F',
                titleFont: { size: 11, family: 'Inter', weight: 'bold' },
                bodyFont: { size: 10, family: 'Inter' },
                padding: 10,
                cornerRadius: 6,
                callbacks: {
                    label: (ctx) => {
                        const idx = ctx.dataIndex;
                        const realVal = [activeDocs, ongoingDocs, draftDocs, obsoleteDocs][idx] ?? 0;
                        const pct = formatDocPct(realVal);
                        return ` ${ctx.label}: ${realVal.toLocaleString('id-ID')} berkas (${pct})`;
                    }
                }
            }
        },
        animation: { duration: 800, easing: 'easeInOutQuart' }
    };

    return (
        <DocumentSystemLayout>
            <Head title="Document System Dashboard" />
            
            <RunningNotification />

            <div style={{ marginBottom: '24px' }}>
                <h1 style={{ fontSize: '24px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>Document System</h1>
                <p style={{ color: 'var(--text-secondary)', fontSize: '12px', marginTop: '4px' }}>Manajemen dokumen legal perusahaan, keselamatan operasional, SOP, JSA, dan PTW.</p>
            </div>

            {loading ? (
                <div role="status" aria-live="polite" aria-label="Memuat dashboard" style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', minHeight: '300px', color: 'var(--text-secondary)' }}>
                    Memuat data dashboard...
                </div>
            ) : (
                <>
                    {/* Stat Cards Grid */}
                    <div style={{
                        display: 'grid',
                        gridTemplateColumns: isMobile ? '1fr' : 'repeat(auto-fit, minmax(170px, 1fr))',
                        gap: '16px',
                        marginBottom: '32px'
                    }}>
                        {statCards.map((card, idx) => {
                            const IconComponent = card.icon;
                            return (
                                <a 
                                    key={idx} 
                                    href={card.href}
                                    aria-label={`${card.title}: ${card.count} dokumen`}
                                    style={{
                                        textDecoration: 'none',
                                        background: card.bg,
                                        border: `1.5px solid ${card.border}`,
                                        borderRadius: '12px',
                                        padding: '16px 18px',
                                        display: 'flex',
                                        flexDirection: 'column',
                                        gap: '8px',
                                        boxShadow: '0 2px 4px rgba(0,0,0,0.02)',
                                        transition: 'transform 0.15s ease, box-shadow 0.15s ease',
                                    }}
                                    className="hover-lift"
                                >
                                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                                        <span style={{ fontSize: '10.5px', color: card.titleColor, fontWeight: 800, textTransform: 'uppercase', letterSpacing: '0.4px' }}>
                                            {card.title}
                                        </span>
                                        <div style={{ padding: '6px', borderRadius: '7px', backgroundColor: card.iconBg, color: '#fff', display: 'flex', alignItems: 'center', justifyContent: 'center', boxShadow: '0 2px 4px rgba(0,0,0,0.1)' }}>
                                            <IconComponent size={14} />
                                        </div>
                                    </div>
                                    <div style={{ display: 'flex', alignItems: 'baseline', gap: '8px' }}>
                                        <h3 style={{ fontSize: '26px', fontWeight: 900, color: card.countColor, margin: 0, lineHeight: 1 }}>
                                            {card.count.toLocaleString('id-ID')}
                                        </h3>
                                        <span style={{ fontSize: '10px', fontWeight: 800, color: card.badgeColor, backgroundColor: card.badgeBg, border: `1px solid ${card.badgeBorder}`, padding: '1px 6px', borderRadius: '999px' }}>
                                            {card.badge}
                                        </span>
                                    </div>
                                </a>
                            );
                        })}
                    </div>

                    {/* Filter Kategori Diagram: Semua | CCOW | Departemen */}
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '12px', marginBottom: '20px' }}>
                        <div style={{ display: 'inline-flex', padding: '4px', backgroundColor: 'var(--border-color, #E2E8F0)', borderRadius: '10px', gap: '4px' }}>
                            <button
                                type="button"
                                onClick={() => setMainDiagramTab('all')}
                                style={{
                                    padding: '6px 14px',
                                    borderRadius: '7px',
                                    border: 'none',
                                    fontSize: '12px',
                                    fontWeight: mainDiagramTab === 'all' ? 700 : 500,
                                    backgroundColor: mainDiagramTab === 'all' ? '#fff' : 'transparent',
                                    color: mainDiagramTab === 'all' ? 'var(--primary)' : 'var(--text-secondary)',
                                    boxShadow: mainDiagramTab === 'all' ? '0 1px 3px rgba(0,0,0,0.08)' : 'none',
                                    cursor: 'pointer',
                                    transition: 'all 0.15s ease'
                                }}
                            >
                                Semua Diagram
                            </button>
                            <button
                                type="button"
                                onClick={() => setMainDiagramTab('ccow')}
                                style={{
                                    padding: '6px 14px',
                                    borderRadius: '7px',
                                    border: 'none',
                                    fontSize: '12px',
                                    fontWeight: mainDiagramTab === 'ccow' ? 700 : 500,
                                    backgroundColor: mainDiagramTab === 'ccow' ? '#fff' : 'transparent',
                                    color: mainDiagramTab === 'ccow' ? 'var(--primary)' : 'var(--text-secondary)',
                                    boxShadow: mainDiagramTab === 'ccow' ? '0 1px 3px rgba(0,0,0,0.08)' : 'none',
                                    cursor: 'pointer',
                                    transition: 'all 0.15s ease',
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px'
                                }}
                            >
                                <Building2 size={13} />
                                Diagram per CCOW ({ccowChart.length})
                            </button>
                            <button
                                type="button"
                                onClick={() => setMainDiagramTab('dept')}
                                style={{
                                    padding: '6px 14px',
                                    borderRadius: '7px',
                                    border: 'none',
                                    fontSize: '12px',
                                    fontWeight: mainDiagramTab === 'dept' ? 700 : 500,
                                    backgroundColor: mainDiagramTab === 'dept' ? '#fff' : 'transparent',
                                    color: mainDiagramTab === 'dept' ? 'var(--primary)' : 'var(--text-secondary)',
                                    boxShadow: mainDiagramTab === 'dept' ? '0 1px 3px rgba(0,0,0,0.08)' : 'none',
                                    cursor: 'pointer',
                                    transition: 'all 0.15s ease',
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px'
                                }}
                            >
                                <BarChart3 size={13} />
                                Diagram per Bisnis Proses ({deptModuleChart.length})
                            </button>
                        </div>
                    </div>

                    {/* ── SEKSI 1: Diagram Distribusi Dokumen per CCOW ── */}
                    {(mainDiagramTab === 'all' || mainDiagramTab === 'ccow') && (
                        <div style={{ marginBottom: '36px' }}>
                            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '12px', marginBottom: '16px' }}>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                    <Building2 size={18} style={{ color: 'var(--primary)' }} />
                                    <div>
                                        <h2 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--text-primary)', margin: 0 }}>Distribusi Dokumen per CCOW</h2>
                                        <p style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: '2px 0 0 0' }}>Perbandingan status dokumen per entitas CCOW (PKP2B).</p>
                                    </div>
                                </div>
                            </div>

                            {ccowChart.length > 0 ? (
                                <>
                                    {/* 2 Kolom: Kiri Doughnut Status Alur Dokumen, Kanan Diagram Perbandingan CCOW */}
                                    <div style={{
                                        display: 'grid',
                                        gridTemplateColumns: isMobile ? '1fr' : 'minmax(440px, 1.25fr) minmax(0, 1.75fr)',
                                        gap: '20px',
                                        marginBottom: '20px',
                                        alignItems: 'stretch'
                                    }}>
                                        {/* Kiri: Doughnut Chart Status Alur Dokumen */}
                                        <div style={{
                                            backgroundColor: 'var(--card-bg)',
                                            border: '1px solid var(--border-color)',
                                            borderRadius: '12px',
                                            padding: '20px',
                                            boxShadow: 'var(--shadow-sm)',
                                            display: 'flex',
                                            flexDirection: 'column',
                                            height: '100%',
                                            minHeight: '340px'
                                        }}>
                                            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                                                <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                                                    <PieChart size={15} style={{ color: 'var(--primary)' }} />
                                                    <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary)', margin: 0 }}>
                                                        Status Alur Dokumen
                                                    </h4>
                                                </div>
                                                <span style={{ fontSize: '10.5px', color: 'var(--text-secondary)', fontWeight: 600 }}>
                                                    {totalDocs.toLocaleString('id-ID')} Total
                                                </span>
                                            </div>

                                            {/* Konten Bersebelahan: Doughnut di Kiri & Status List di Kanan */}
                                            <div style={{
                                                display: 'flex',
                                                flexDirection: isMobile ? 'column' : 'row',
                                                alignItems: 'center',
                                                gap: '20px',
                                                flex: 1,
                                                justifyContent: 'center'
                                            }}>
                                                {/* Doughnut Chart */}
                                                <div style={{
                                                    position: 'relative',
                                                    width: '205px',
                                                    height: '205px',
                                                    flexShrink: 0,
                                                    display: 'flex',
                                                    alignItems: 'center',
                                                    justifyContent: 'center',
                                                    margin: isMobile ? '0 auto 12px auto' : '0'
                                                }}>
                                                    <div style={{ width: '205px', height: '205px' }}>
                                                        <Doughnut data={doughnutChartData} options={doughnutChartOptions} />
                                                    </div>
                                                    <div style={{
                                                        position: 'absolute',
                                                        inset: 0,
                                                        display: 'flex',
                                                        flexDirection: 'column',
                                                        alignItems: 'center',
                                                        justifyContent: 'center',
                                                        pointerEvents: 'none',
                                                    }}>
                                                        <span style={{ fontSize: '24px', fontWeight: 800, color: 'var(--text-primary)', lineHeight: 1 }}>
                                                            {totalDocs.toLocaleString('id-ID')}
                                                        </span>
                                                        <span style={{ fontSize: '11px', fontWeight: 600, color: 'var(--text-secondary)', marginTop: '3px' }}>
                                                            Dokumen
                                                        </span>
                                                    </div>
                                                </div>

                                                {/* Legend List (Kanan) */}
                                                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', flex: 1, width: '100%', minWidth: 0 }}>
                                                    {doughnutItems.map(item => (
                                                        <div key={item.label} style={{
                                                            display: 'flex',
                                                            alignItems: 'center',
                                                            justifyContent: 'space-between',
                                                            padding: '6px 10px',
                                                            borderRadius: '8px',
                                                            backgroundColor: 'var(--bg-color, #f8fafc)',
                                                            border: '1px solid var(--border-color, #e2e8f0)',
                                                            gap: '6px'
                                                        }}>
                                                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', minWidth: 0, overflow: 'hidden' }}>
                                                                <span style={{ width: '9px', height: '9px', borderRadius: '50%', backgroundColor: item.color, flexShrink: 0 }} />
                                                                <span style={{ fontSize: '11px', fontWeight: 600, color: 'var(--text-primary)', whiteSpace: 'nowrap', textOverflow: 'ellipsis', overflow: 'hidden' }}>
                                                                    {item.label}
                                                                </span>
                                                            </div>
                                                            <div style={{ display: 'flex', alignItems: 'center', gap: '6px', flexShrink: 0 }}>
                                                                <span style={{ fontSize: '11.5px', fontWeight: 700, color: 'var(--text-primary)' }}>
                                                                    {item.count.toLocaleString('id-ID')}
                                                                </span>
                                                                <span style={{
                                                                    fontSize: '9.5px',
                                                                    fontWeight: 700,
                                                                    color: item.color,
                                                                    backgroundColor: item.bg,
                                                                    padding: '2px 5px',
                                                                    borderRadius: '4px'
                                                                }}>
                                                                    {item.pct}
                                                                </span>
                                                            </div>
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        </div>

                                        {/* Kanan: Diagram Perbandingan Ringkasan Seluruh CCOW */}
                                        <div style={{
                                            backgroundColor: 'var(--card-bg)',
                                            border: '1px solid var(--border-color)',
                                            borderRadius: '12px',
                                            padding: '20px',
                                            boxShadow: 'var(--shadow-sm)',
                                            display: 'flex',
                                            flexDirection: 'column',
                                            height: '100%',
                                            minHeight: '340px'
                                        }}>
                                            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                                                <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary)', margin: 0 }}>
                                                    Perbandingan Total &amp; Status Dokumen Seluruh CCOW
                                                </h4>
                                                <span style={{ fontSize: '11px', color: 'var(--text-secondary)', fontWeight: 600 }}>
                                                    {ccowChart.reduce((acc, c) => acc + (c.total || 0), 0)} Dokumen
                                                </span>
                                            </div>
                                            <div style={{ flex: 1, position: 'relative' }}>
                                                <Bar data={buildCcowComparisonData(ccowChart)} options={comparisonChartOptions} plugins={[ChartDataLabels]} />
                                            </div>
                                        </div>
                                    </div>

                                    {/* Grid Diagram per CCOW (SOP, TS, WIN, FORM) */}
                                    <div style={{
                                        display: 'grid',
                                        gridTemplateColumns: isMobile ? '1fr' : 'repeat(auto-fit, minmax(320px, 1fr))',
                                        gap: '20px'
                                    }}>
                                            {ccowChart.map((ccow, idx) => (
                                                <div key={idx} style={{
                                                    backgroundColor: 'var(--card-bg)',
                                                    border: '1px solid var(--border-color)',
                                                    borderRadius: '12px',
                                                    padding: '16px',
                                                    boxShadow: 'var(--shadow-sm)',
                                                    display: 'flex',
                                                    flexDirection: 'column',
                                                    height: '280px'
                                                }}>
                                                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', borderBottom: '1px solid var(--border-color)', paddingBottom: '6px' }}>
                                                        <h4 style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text-primary)', margin: 0, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }} title={ccow.ccow_name}>
                                                            {ccow.ccow_name}{ccow.ccow_code ? ` (${ccow.ccow_code})` : ''}
                                                        </h4>
                                                        <span style={{ fontSize: '10px', fontWeight: 700, color: 'var(--primary)', backgroundColor: 'rgba(21, 59, 115, 0.08)', padding: '2px 8px', borderRadius: '12px', whiteSpace: 'nowrap' }}>
                                                            {ccow.total} Dokumen
                                                        </span>
                                                    </div>
                                                    <div style={{ flex: 1, position: 'relative' }}>
                                                        <Bar data={buildCcowLevelChartData(ccow)} options={deptChartOptions} plugins={[ChartDataLabels]} />
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                </>
                            ) : (
                                <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '24px', textAlign: 'center', color: 'var(--text-secondary)', fontSize: '13px' }}>
                                    Belum ada entitas CCOW aktif yang memiliki dokumen.
                                </div>
                            )}
                        </div>
                    )}

                    {/* ── SEKSI 2: Diagram Distribusi Dokumen per Bisnis Proses × Modul ── */}
                    {(mainDiagramTab === 'all' || mainDiagramTab === 'dept') && (
                        <div style={{ marginBottom: '32px' }}>
                            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '12px', marginBottom: '16px' }}>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                    <BarChart3 size={18} style={{ color: 'var(--primary)' }} />
                                    <div>
                                        <h2 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--text-primary)', margin: 0 }}>Distribusi Dokumen per Bisnis Proses &amp; Modul</h2>
                                        <p style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: '2px 0 0 0' }}>Rincian tingkat dokumen operasional (SOP, TS, WIN, FORM) per bisnis proses.</p>
                                    </div>
                                </div>

                                {/* Filter Dropdown CCOW */}
                                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                    <label htmlFor="dept-ccow-filter" style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text-primary)' }}>
                                        CCOW:
                                    </label>
                                    <select
                                        id="dept-ccow-filter"
                                        value={selectedDeptCcow}
                                        onChange={(e) => setSelectedDeptCcow(e.target.value)}
                                        style={{
                                            padding: '6px 12px',
                                            borderRadius: '8px',
                                            border: '1.5px solid var(--border-color)',
                                            backgroundColor: 'var(--card-bg)',
                                            color: 'var(--text-primary)',
                                            fontSize: '12px',
                                            fontWeight: 600,
                                            cursor: 'pointer',
                                            outline: 'none',
                                            minWidth: '170px'
                                        }}
                                    >
                                        <option value="all">Semua CCOW</option>
                                        {ccowChart.map(c => (
                                            <option key={c.ccow_code} value={c.ccow_code}>
                                                {c.ccow_code} - {c.ccow_name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            {(() => {
                                const displayedDepts = deptModuleChart.filter(dept => {
                                    if (!selectedDeptCcow || selectedDeptCcow === 'all') {
                                        return true;
                                    }
                                    return (dept.ccow_totals?.[selectedDeptCcow] ?? 0) > 0;
                                });

                                if (displayedDepts.length > 0 && docLevels.length > 0) {
                                    return (
                                        <div style={{
                                            display: 'grid',
                                            gridTemplateColumns: isMobile ? '1fr' : 'repeat(auto-fit, minmax(320px, 1fr))',
                                            gap: '20px'
                                        }}>
                                            {displayedDepts.map((dept, idx) => {
                                                const deptTotal = selectedDeptCcow === 'all'
                                                    ? (dept.total ?? 0)
                                                    : (dept.ccow_totals?.[selectedDeptCcow] ?? 0);
                                                return (
                                                    <div key={idx} style={{
                                                        backgroundColor: 'var(--card-bg)',
                                                        border: '1px solid var(--border-color)',
                                                        borderRadius: '12px',
                                                        padding: '16px',
                                                        boxShadow: 'var(--shadow-sm)',
                                                        display: 'flex',
                                                        flexDirection: 'column',
                                                        height: '280px'
                                                    }}>
                                                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', borderBottom: '1px solid var(--border-color)', paddingBottom: '6px' }}>
                                                            <h4 style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text-primary)', margin: 0, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }} title={dept.department}>
                                                                {dept.department}
                                                            </h4>
                                                            <span style={{ fontSize: '10px', fontWeight: 700, color: 'var(--primary)', backgroundColor: 'rgba(21, 59, 115, 0.08)', padding: '2px 8px', borderRadius: '12px', whiteSpace: 'nowrap' }}>
                                                                {deptTotal} Dokumen
                                                            </span>
                                                        </div>
                                                        <div style={{ flex: 1, position: 'relative' }}>
                                                            <Bar data={buildDeptChartData(dept)} options={deptChartOptions} plugins={[ChartDataLabels]} />
                                                        </div>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    );
                                }

                                return (
                                    <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '24px', textAlign: 'center', color: 'var(--text-secondary)', fontSize: '13px' }}>
                                        {selectedDeptCcow === 'all' 
                                            ? 'Belum ada bisnis proses aktif yang memiliki dokumen.' 
                                            : `Tidak ada dokumen bisnis proses untuk CCOW ${selectedDeptCcow}.`}
                                    </div>
                                );
                            })()}
                        </div>
                    )}
                </>
            )}
        </DocumentSystemLayout>
    );
}

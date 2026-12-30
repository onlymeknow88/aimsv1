import React from 'react';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend
} from 'chart.js';
import { Bar } from 'react-chartjs-2';
import ChartDataLabels from 'chartjs-plugin-datalabels';
import { Building2 } from 'lucide-react';

ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend
);

// Urutan resmi CCOW (AMC di-hide)
const CCOW_ORDER = ['AMI', 'MAC', 'LAC', 'JUC', 'KAC', 'SBC', 'RAC'];

export default function DocumentSystemCcowChart({ ccowChart = [], loading = false }) {
    if (loading) {
        return (
            <div style={{
                backgroundColor: '#f8fafc',
                border: '1px solid var(--border-color)',
                borderRadius: '12px',
                padding: '20px',
                height: '100%',
                minHeight: '340px',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                animation: 'dashboard-pulse 1.8s infinite ease-in-out'
            }}>
                <span style={{ fontSize: '11px', color: 'var(--text-secondary)' }}>Memuat diagram CCOW...</span>
            </div>
        );
    }

    // Filter out AMC & Pari Coal, map JAC -> JUC, urutkan sesuai CCOW_ORDER
    const processedChart = (ccowChart || [])
        .filter(c => {
            const code = (c.ccow_code || c.ccow_name || '').trim().toUpperCase();
            const name = String(c.ccow_name || '').toLowerCase();
            return !['AMC', 'PC', 'PAC'].includes(code) && !name.includes('pari');
        })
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

    if (processedChart.length === 0) {
        return (
            <div style={{
                backgroundColor: 'var(--card-bg)',
                border: '1px solid var(--border-color)',
                borderRadius: '12px',
                padding: '24px',
                height: '100%',
                minHeight: '340px',
                display: 'flex',
                flexDirection: 'column',
                alignItems: 'center',
                justifyContent: 'center',
                textAlign: 'center',
                color: 'var(--text-secondary)'
            }}>
                <Building2 size={24} style={{ color: 'var(--text-muted)', marginBottom: '8px' }} />
                <span style={{ fontSize: '12px', fontWeight: 600 }}>Belum ada data distribusi CCOW</span>
            </div>
        );
    }

    // Sumbu X: Kode CCOW (AMI, MAC, LAC, JUC, KAC, SBC, RAC)
    const labels = processedChart.map(c => (c.ccow_code || c.ccow_name).trim().toUpperCase());

    // 3 Batang: Total (#153B73), Update (#FF8C24), Tidak Update (#2FBF71)
    const datasets = [
        {
            label: 'Total',
            data: processedChart.map(c => c.total ?? 0),
            backgroundColor: '#153B73',
            borderRadius: 4,
            barPercentage: 0.78,
            categoryPercentage: 0.85,
        },
        {
            label: 'Update',
            data: processedChart.map(c => c.update ?? 0),
            backgroundColor: '#FF8C24',
            borderRadius: 4,
            barPercentage: 0.78,
            categoryPercentage: 0.85,
        },
        {
            label: 'Tidak Update',
            data: processedChart.map(c => c.tidak_update ?? 0),
            backgroundColor: '#2FBF71',
            borderRadius: 4,
            barPercentage: 0.78,
            categoryPercentage: 0.85,
        },
    ];

    const data = {
        labels,
        datasets,
    };

    const options = {
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { top: 38 } },
        interaction: {
            mode: 'index',
            intersect: false,
        },
        plugins: {
            datalabels: {
                display: (ctx) => ctx.dataset.data[ctx.dataIndex] > 0,
                anchor: 'end',
                align: 'end',
                offset: 4,
                rotation: -45,
                color: '#ffffff',
                backgroundColor: (ctx) => ctx.dataset.backgroundColor,
                borderRadius: 4,
                padding: { top: 2, bottom: 2, left: 4, right: 4 },
                formatter: (v) => (v > 0 ? v.toLocaleString('id-ID') : ''),
                font: { size: 10, family: 'Inter, sans-serif', weight: '700' },
                clip: false,
            },
            legend: {
                display: true,
                position: 'bottom',
                labels: {
                    boxWidth: 10,
                    boxHeight: 10,
                    borderRadius: 2,
                    useBorderRadius: true,
                    font: { size: 12, family: 'Inter, sans-serif', weight: '600' },
                    color: '#64748b',
                    padding: 12,
                },
            },
            tooltip: {
                backgroundColor: '#0f172a',
                titleFont: { size: 12, weight: '700' },
                bodyFont: { size: 11 },
                padding: 10,
                cornerRadius: 8,
                callbacks: {
                    title: (items) => {
                        const idx = items[0]?.dataIndex;
                        const c = processedChart[idx];
                        return c ? `${c.ccow_name} (${c.ccow_code || '-'})` : (items[0]?.label || '');
                    },
                    label: (ctx) => {
                        const val = ctx.parsed?.y ?? 0;
                        return ` ${ctx.dataset.label}: ${val.toLocaleString('id-ID')} berkas`;
                    }
                }
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: {
                    font: { size: 12, family: 'Inter, sans-serif', weight: '700' },
                    color: '#334155',
                },
            },
            y: {
                beginAtZero: true,
                grace: '15%',
                border: { dash: [4, 4] },
                grid: { color: '#f1f5f9' },
                ticks: {
                    font: { size: 11, family: 'Inter, sans-serif' },
                    color: '#94a3b8',
                    precision: 0,
                },
            },
        },
        animation: { duration: 800, easing: 'easeInOutQuart' },
    };

    const grandTotal = processedChart.reduce((acc, c) => acc + (c.total || 0), 0);

    return (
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
                    <Building2 size={16} style={{ color: 'var(--primary)' }} />
                    <h4 style={{ fontSize: '15px', fontWeight: 700, color: 'var(--text-primary)', margin: 0 }}>
                        Distribusi Dokumen per CCOW
                    </h4>
                </div>
                <span style={{ fontSize: '12px', color: 'var(--text-secondary)', fontWeight: 600 }}>
                    {grandTotal.toLocaleString('id-ID')} Dokumen
                </span>
            </div>

            <div style={{ flex: 1, position: 'relative', minHeight: '260px' }}>
                <Bar data={data} options={options} plugins={[ChartDataLabels]} />
            </div>
        </div>
    );
}

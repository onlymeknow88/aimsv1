import { Bar } from 'react-chartjs-2';
import React from 'react';

const P    = '#153B73';
const MUTED = 'var(--text-secondary)';

function Skel({ h = '12px' }) {
    return (
        <div style={{
            width: '100%', height: h, borderRadius: '4px',
            backgroundColor: '#e2e8f0',
            animation: 'prod-pulse 1.8s infinite ease-in-out',
        }} />
    );
}

export default function ProductionMonthlyChart({ monthly = [], loading }) {
    const labels = monthly.map(y => y.month);
    const values = monthly.map(y => y.total);

    const chartData = {
        labels,
        datasets: [{
            label: 'Total Production',
            data: values,
            backgroundColor: 'rgba(21, 59, 115, 0.15)',
            borderColor: P,
            borderWidth: 2,
            borderRadius: 6,
        }],
    };

    const options = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            datalabels: { display: false },
            legend: { display: false },
            tooltip: {
                backgroundColor: '#0f172a',
                titleFont: { size: 12, weight: '700', family: 'Inter, sans-serif' },
                bodyFont: { size: 11, family: 'Inter, sans-serif' },
                padding: 10,
                cornerRadius: 8,
                callbacks: {
                    label: ctx => ` Produksi: ${Number(ctx.parsed.y).toLocaleString('id-ID')}`,
                },
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { font: { size: 12 }, color: MUTED },
            },
            y: {
                grid: { color: '#f1f5f9' },
                ticks: {
                    font: { size: 11.5 }, color: MUTED,
                    callback: v => Number(v).toLocaleString('id-ID'),
                },
                beginAtZero: true,
            },
        },
    };

    return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
            <span style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary, #1e293b)', textTransform: 'uppercase', letterSpacing: '.4px' }}>
                Trend Volume Produksi Bulanan
            </span>

            {loading ? (
                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                    {Array.from({ length: 5 }).map((_, i) => <Skel key={i} h="14px" />)}
                </div>
            ) : monthly.length === 0 ? (
                <div style={{ textAlign: 'center', padding: '24px 0', color: MUTED, fontSize: '12px' }}>Belum ada data</div>
            ) : (
                <div style={{ height: '200px' }}>
                    <Bar data={chartData} options={options} />
                </div>
            )}
        </div>
    );
}

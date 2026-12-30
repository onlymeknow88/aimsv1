import React from 'react';
import { Chart as ChartJS, CategoryScale, LinearScale, BarElement, PointElement, LineElement, Title, Tooltip, Legend } from 'chart.js';
import { Chart } from 'react-chartjs-2';

ChartJS.register(CategoryScale, LinearScale, BarElement, PointElement, LineElement, Title, Tooltip, Legend);

export default function MonthlyTrendCard({ data = [] }) {
    const list = Array.isArray(data) && data.length > 0 ? data : [];

    const labels = list.map((d) => d.month);
    const openData = list.map((d) => d.open);
    const overdueData = list.map((d) => d.overdue);
    const closedData = list.map((d) => d.closed);
    const totalData = list.map((d) => d.total ?? (d.open + d.overdue + d.closed));

    const chartData = {
        labels,
        datasets: [
            {
                type: 'line',
                label: 'Total',
                data: totalData,
                borderColor: '#0f172a',
                borderWidth: 2,
                pointBackgroundColor: '#0f172a',
                pointBorderColor: '#fff',
                pointBorderWidth: 1.5,
                pointRadius: 3.5,
                fill: false,
                tension: 0.2,
                order: 1,
            },
            {
                type: 'bar',
                label: 'Open',
                data: openData,
                backgroundColor: '#38BDF8',
                stack: 'statusStack',
                borderRadius: 2,
                order: 2,
            },
            {
                type: 'bar',
                label: 'Overdue',
                data: overdueData,
                backgroundColor: '#F87171',
                stack: 'statusStack',
                borderRadius: 2,
                order: 2,
            },
            {
                type: 'bar',
                label: 'Closed',
                data: closedData,
                backgroundColor: '#4ADE80',
                stack: 'statusStack',
                borderRadius: { topLeft: 4, topRight: 4 },
                order: 2,
            },
        ],
    };

    const options = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                mode: 'index',
                intersect: false,
            },
        },
        scales: {
            x: {
                stacked: true,
                grid: { display: false },
                ticks: { font: { size: 10 }, color: '#64748b' },
            },
            y: {
                stacked: true,
                grid: { color: '#f1f5f9' },
                ticks: { font: { size: 10 }, color: '#94a3b8', stepSize: 50 },
                beginAtZero: true,
            },
        },
    };

    return (
        <div style={{
            backgroundColor: '#ffffff',
            borderRadius: '14px',
            border: '1px solid #e2e8f0',
            padding: '20px 22px',
            boxShadow: 'var(--shadow-sm)',
            display: 'flex',
            flexDirection: 'column',
        }}>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '14px', flexWrap: 'wrap', gap: '8px' }}>
                <h3 style={{ fontSize: '13px', fontWeight: 800, color: '#0f172a', margin: 0 }}>
                    Tren Temuan Bulanan
                </h3>

                {/* Legend badges */}
                <div style={{ display: 'flex', alignItems: 'center', gap: '12px', fontSize: '11px', color: '#64748b' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                        <span style={{ width: '8px', height: '8px', borderRadius: '2px', backgroundColor: '#38BDF8' }} />
                        <span>Open</span>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                        <span style={{ width: '8px', height: '8px', borderRadius: '2px', backgroundColor: '#F87171' }} />
                        <span>Overdue</span>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                        <span style={{ width: '8px', height: '8px', borderRadius: '2px', backgroundColor: '#4ADE80' }} />
                        <span>Closed</span>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                        <span style={{ width: '8px', height: '2px', backgroundColor: '#0f172a' }} />
                        <span style={{ width: '5px', height: '5px', borderRadius: '50%', backgroundColor: '#0f172a', marginLeft: '-6px' }} />
                        <span style={{ marginLeft: '4px' }}>Total</span>
                    </div>
                </div>
            </div>

            <div style={{ height: '200px', width: '100%' }}>
                <Chart type="bar" data={chartData} options={options} />
            </div>
        </div>
    );
}

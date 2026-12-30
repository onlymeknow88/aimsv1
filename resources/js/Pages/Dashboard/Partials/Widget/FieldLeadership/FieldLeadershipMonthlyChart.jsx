import {
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Filler,
    Legend,
    LineElement,
    LinearScale,
    PointElement,
    Title,
    Tooltip,
} from 'chart.js';
import { Chart } from 'react-chartjs-2';
import React, { useMemo } from 'react';
import { TrendingUp } from 'lucide-react';

ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
    LineElement,
    PointElement,
    Title,
    Tooltip,
    Legend,
    Filler
);

const THEME = {
    blue: '#153B73',
    blueBg: 'rgba(21, 59, 115, 0.12)',
    orange: '#FF8C24',
    info: '#2D7FF9',
};

// ── Skeleton ──────────────────────────────────────────────────────────────────
function ChartSkeleton() {
    return (
        <div style={{
            height: '240px', display: 'flex', alignItems: 'flex-end',
            gap: '8px', padding: '16px 8px',
            animation: 'dashboard-pulse 1.8s infinite ease-in-out',
        }}>
            {[40, 65, 50, 85, 70, 90, 60, 75, 95, 55, 80, 45].map((h, i) => (
                <div key={i} style={{
                    flex: 1, height: `${h}%`,
                    backgroundColor: '#e2e8f0', borderRadius: '4px 4px 0 0',
                }} />
            ))}
        </div>
    );
}

// ── Main component ────────────────────────────────────────────────────────────
export default function FieldLeadershipMonthlyChart({ stats, loading }) {
    const monthlyTrend = stats?.monthly_trend;
    const barChartByMonth = stats?.barChartByMonth ?? {};

    const chartData = useMemo(() => {
        if (monthlyTrend?.labels?.length) {
            return {
                labels: monthlyTrend.labels,
                datasets: [
                    {
                        type: 'line',
                        label: 'Total Aktivitas',
                        data: monthlyTrend.activities || [],
                        borderColor: THEME.blue,
                        backgroundColor: THEME.blueBg,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: THEME.blue,
                        order: 1,
                    },
                    {
                        type: 'bar',
                        label: 'Temuan KTA',
                        data: monthlyTrend.kta || [],
                        backgroundColor: THEME.orange,
                        borderRadius: 3,
                        barPercentage: 0.65,
                        categoryPercentage: 0.8,
                        order: 2,
                    },
                    {
                        type: 'bar',
                        label: 'Temuan TTA',
                        data: monthlyTrend.tta || [],
                        backgroundColor: THEME.info,
                        borderRadius: 3,
                        barPercentage: 0.65,
                        categoryPercentage: 0.8,
                        order: 3,
                    },
                ],
            };
        }

        // Fallback: simple bar chart
        const monthOrder = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const actualData = monthOrder.map(m => barChartByMonth[m]?.actual ?? 0);
        return {
            labels: monthOrder,
            datasets: [
                {
                    type: 'bar',
                    label: 'Aktual Observasi',
                    data: actualData,
                    backgroundColor: THEME.blue,
                    borderRadius: 4,
                },
            ],
        };
    }, [monthlyTrend, barChartByMonth]);

    const options = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false,
        },
        plugins: {
            datalabels: { display: false },
            legend: {
                display: true,
                position: 'top',
                align: 'end',
                labels: {
                    font: { size: 12, family: 'Inter, sans-serif' },
                    boxWidth: 10,
                    boxHeight: 10,
                    usePointStyle: true,
                    pointStyle: 'circle',
                    padding: 12,
                    color: '#64748b',
                },
            },
            tooltip: {
                backgroundColor: '#10233F',
                titleFont: { size: 12, family: 'Inter, sans-serif', weight: 'bold' },
                bodyFont: { size: 11, family: 'Inter, sans-serif' },
                padding: 10,
                cornerRadius: 6,
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { font: { size: 12 }, color: 'var(--text-secondary, #64748b)' },
            },
            y: {
                beginAtZero: true,
                grid: { color: '#f1f5f9' },
                ticks: { font: { size: 11 }, color: 'var(--text-secondary, #64748b)', precision: 0 },
            },
        },
        animation: { duration: 600, easing: 'easeInOutQuart' },
    };

    if (loading) {
        return <ChartSkeleton />;
    }

    return (
        <div style={{
            backgroundColor: 'var(--card-bg, #ffffff)',
            border: '1px solid var(--border-color, #e2e8f0)',
            borderRadius: '12px',
            padding: '18px 20px',
            boxShadow: 'var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.02))',
            display: 'flex',
            flexDirection: 'column',
            height: '100%',
            boxSizing: 'border-box'
        }}>
            <div style={{
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                marginBottom: '14px',
                flexWrap: 'wrap',
                gap: '8px'
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <div style={{
                        width: '28px',
                        height: '28px',
                        borderRadius: '6px',
                        backgroundColor: '#eff6ff',
                        color: THEME.blue,
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center'
                    }}>
                        <TrendingUp size={15} />
                    </div>
                    <div>
                        <h4 style={{
                            fontSize: '14px',
                            fontWeight: 700,
                            color: 'var(--text-primary, #0f172a)',
                            margin: 0,
                            textTransform: 'uppercase',
                            letterSpacing: '0.4px'
                        }}>
                            Trending Aktivitas & Temuan
                        </h4>
                        <span style={{ fontSize: '12px', color: 'var(--text-secondary, #64748b)' }}>
                            Tren bulanan observasi dan temuan KTA & TTA (Jan - Des)
                        </span>
                    </div>
                </div>
            </div>

            <div style={{ flex: 1, minHeight: '230px', position: 'relative' }}>
                <Chart type="bar" data={chartData} options={options} />
            </div>
        </div>
    );
}

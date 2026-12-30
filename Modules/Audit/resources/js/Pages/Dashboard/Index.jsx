import { Head } from '@inertiajs/react';
import { LayoutDashboard } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import { BarElement, CategoryScale, Chart as ChartJS, Legend, LinearScale, Title, Tooltip } from 'chart.js';
import { Bar } from 'react-chartjs-2';
import PageLoader from '@/Components/PageLoader';
import AuditLayout from '@Audit/Layouts/AuditLayout';

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);

const YEARS = (() => {
    const y = new Date().getFullYear();
    return [y, y - 1, y - 2, y - 3, y - 4];
})();

function MetricCard({ label, value, color, bg }) {
    return (
        <div style={{ backgroundColor: bg ?? 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '16px 20px' }}>
            <h5 style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: '0 0 8px', textTransform: 'uppercase', letterSpacing: '0.04em' }}>{label}</h5>
            <h2 style={{ fontSize: '26px', fontWeight: 800, margin: 0, color: color ?? 'var(--text-primary)' }}>{value}</h2>
        </div>
    );
}

export default function DashboardIndex({ category, base }) {
    const [stats, setStats] = useState({ counts: [], total: 0 });
    const [year, setYear] = useState(new Date().getFullYear());
    const [loading, setLoading] = useState(true);
    const [smkp, setSmkp] = useState(null);
    const [smkpLoading, setSmkpLoading] = useState(false);
    const [companyId, setCompanyId] = useState('');
    const [companies, setCompanies] = useState([]);

    useEffect(() => {
        setLoading(true);
        axios.get('/api/audit/dashboard-stats', { params: { years: year } })
            .then((res) => setStats(res.data?.result ?? { counts: [], total: 0 }))
            .finally(() => setLoading(false));
    }, [year]);

    const showSmkp = category === 'ALL' || category === 'SMKP';
    useEffect(() => {
        if (!showSmkp) return;
        setSmkpLoading(true);
        Promise.all([
            axios.get('/api/audit/dashboard-smkp', { params: { years: year, company_id: companyId || undefined } }),
            axios.get('/api/audit/master-data'),
        ]).then(([smkpRes, masterRes]) => {
            setSmkp(smkpRes.data?.result ?? null);
            setCompanies(masterRes.data?.result?.companies ?? []);
        }).finally(() => setSmkpLoading(false));
    }, [year, companyId, showSmkp]);

    if (loading) {
        return (<><Head title={`Dashboard ${category}`} /><PageLoader title="Memuat dashboard..." /></>);
    }

    const shown = category === 'ALL' ? stats.counts : stats.counts.filter((c) => c.category === category);
    const s = smkp?.summary ?? {};
    const compRows = smkp?.companies ?? [];
    const nilaiChart = {
        labels: compRows.map((c) => c.company_name),
        datasets: [{
            label: 'Rata-rata Nilai Audit (%)',
            data: compRows.map((c) => c.avg_percent),
            backgroundColor: 'rgba(29,78,216,0.75)',
        }],
    };
    const temuanChart = {
        labels: compRows.map((c) => c.company_name),
        datasets: [
            { label: 'Kritikal', data: compRows.map((c) => c.kritikal), backgroundColor: '#ef4444' },
            { label: 'Mayor', data: compRows.map((c) => c.mayor), backgroundColor: '#f59e0b' },
            { label: 'Minor', data: compRows.map((c) => c.minor), backgroundColor: '#eab308' },
        ],
    };
    const chartOpts = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } };

    return (
        <AuditLayout category={category} base={base}>
            <Head title={`Dashboard ${category}`} />
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px', flexWrap: 'wrap', gap: '12px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <LayoutDashboard size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>
                        Dashboard {category === 'ALL' ? 'Audit' : category}
                    </h1>
                </div>
                <select value={year} onChange={(e) => setYear(Number(e.target.value))} style={{ padding: '7px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', cursor: 'pointer' }}>
                    {YEARS.map((y) => (<option key={y} value={y}>{y}</option>))}
                </select>
            </div>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(200px, 1fr))', gap: '16px', marginBottom: '24px' }}>
                {shown.map((c) => (
                    <div key={c.category} style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '20px' }}>
                        <h5 style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: '0 0 8px' }}>{c.category}</h5>
                        <h2 style={{ fontSize: '28px', fontWeight: 800, margin: 0 }}>{c.total}</h2>
                    </div>
                ))}
                <div style={{ backgroundColor: 'var(--primary)', borderRadius: '12px', padding: '20px', color: '#fff' }}>
                    <h5 style={{ fontSize: '12px', margin: '0 0 8px', opacity: 0.85 }}>Total Audit</h5>
                    <h2 style={{ fontSize: '28px', fontWeight: 800, margin: 0 }}>{stats.total}</h2>
                </div>
            </div>

            {showSmkp && (
                <>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '16px', flexWrap: 'wrap', gap: '12px' }}>
                        <h2 style={{ fontSize: '15px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>Dashboard SMKP per Perusahaan</h2>
                        <select value={companyId} onChange={(e) => setCompanyId(e.target.value)} style={{ padding: '7px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', cursor: 'pointer', maxWidth: '280px' }}>
                            <option value="">Semua Perusahaan</option>
                            {companies.map((c) => (<option key={c.id} value={c.id}>{c.name}</option>))}
                        </select>
                    </div>
                    {smkpLoading ? (
                        <p style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>Memuat data SMKP...</p>
                    ) : (
                        <>
                            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(160px, 1fr))', gap: '12px', marginBottom: '16px' }}>
                                <MetricCard label="Audit" value={s.audits ?? 0} />
                                <MetricCard label="Rata-rata Nilai" value={`${s.avg_percent ?? 0} %`} />
                                <MetricCard label="Kritikal" value={s.kritikal ?? 0} color="#ef4444" />
                                <MetricCard label="Mayor" value={s.mayor ?? 0} color="#f59e0b" />
                                <MetricCard label="Minor" value={s.minor ?? 0} color="#a16207" />
                                <MetricCard label="Ketidaksesuaian" value={s.ketidaksesuaian ?? 0} />
                                <MetricCard label="Kesesuaian" value={s.kesesuaian ?? 0} color="#16a34a" />
                                <MetricCard label="OFI" value={s.ofi ?? 0} />
                                <MetricCard label="PICA Terbuka" value={s.pica_open ?? 0} color="#f59e0b" />
                                <MetricCard label="PICA Tertutup" value={s.pica_closed ?? 0} color="#16a34a" />
                            </div>
                            {compRows.length > 0 ? (
                                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))', gap: '16px' }}>
                                    <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '20px' }}>
                                        <h3 style={{ fontSize: '13px', fontWeight: 700, margin: '0 0 12px' }}>Nilai Audit per Perusahaan (%)</h3>
                                        <div style={{ height: '260px' }}><Bar data={nilaiChart} options={{ ...chartOpts, scales: { y: { min: 0, max: 100 } } }} /></div>
                                    </div>
                                    <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '20px' }}>
                                        <h3 style={{ fontSize: '13px', fontWeight: 700, margin: '0 0 12px' }}>Temuan per Perusahaan</h3>
                                        <div style={{ height: '260px' }}><Bar data={temuanChart} options={{ ...chartOpts, scales: { x: { stacked: true }, y: { stacked: true } } }} /></div>
                                    </div>
                                </div>
                            ) : (
                                <p style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>Belum ada audit SMKP pada filter ini.</p>
                            )}
                        </>
                    )}
                </>
            )}
        </AuditLayout>
    );
}

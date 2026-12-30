import { useCallback, useEffect, useMemo, useState } from 'react';
import axios from 'axios';
import { getPresetRange } from '@/Components/DateRangeFilter';

export const THEME = {
    primary: 'var(--primary, #153B73)',
    secondary: 'var(--secondary, #FF8C24)',
    cardBg: 'var(--card-bg, #ffffff)',
    borderColor: 'var(--border-color, #e2e8f0)',
    textPrimary: 'var(--text-primary, #0f172a)',
    textSecondary: 'var(--text-secondary, #64748b)',
    textMuted: '#94a3b8',
    blue: '#2563EB',
    amber: '#F59E0B',
    purple: '#8B5CF6',
    orange: '#EA580C',
    green: '#10B981',
    red: '#EF4444',
    cyan: '#0284C7',
};

export const formatNumber = (val) => {
    if (val === null || val === undefined || isNaN(val)) return '0';
    return Number(val).toLocaleString('id-ID');
};

const lightTooltip = {
    backgroundColor: '#0f172a',
    titleFont: { size: 11, family: 'Inter', weight: 'bold' },
    bodyFont: { size: 10, family: 'Inter' },
    padding: 8,
    cornerRadius: 6,
};

export default function useDashboardOverview(serverStats = {}) {
    const defaultRange = getPresetRange('1month');
    const [isMobile, setIsMobile] = useState(false);
    const [loading, setLoading] = useState(false);

    const [filterPreset, setFilterPreset] = useState('1month');
    const [filterStartDate, setFilterStartDate] = useState(defaultRange.startDate);
    const [filterEndDate, setFilterEndDate] = useState(defaultRange.endDate);
    const [selectedDepartment, setSelectedDepartment] = useState('');
    const [selectedCompany, setSelectedCompany] = useState('');

    const [personnelTab, setPersonnelTab] = useState('semua');
    const [locationTab, setLocationTab] = useState('semua');
    const [departmentTab, setDepartmentTab] = useState('semua');
    const [companyTab, setCompanyTab] = useState('semua');
    const [riskTab, setRiskTab] = useState('semua');

    const [overview, setOverview] = useState({
        kpi: {
            total_activities: serverStats.total ?? 0,
            total_trend: 0,
            pto: serverStats.pto ?? 0,
            pto_trend: 0,
            ttt: serverStats.ttt ?? 0,
            ttt_trend: 0,
            hr: serverStats.hr ?? 0,
            hr_trend: 0,
            kta: 0,
            kta_pct: 0,
            tta: 0,
            tta_pct: 0,
        },
        activity_distribution: {
            total: 0,
            items: [
                { label: 'PTO', count: 0, pct: 0, color: THEME.blue },
                { label: 'TTT', count: 0, pct: 0, color: THEME.amber },
                { label: 'HR',  count: 0, pct: 0, color: THEME.purple },
            ],
        },
        monthly_trend: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mai', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Des'],
            activities: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
            kta: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
            tta: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
        },
        findings_status: {
            total: 0,
            items: [
                { label: 'Closed',  count: 0, pct: 0, color: THEME.green },
                { label: 'Open',    count: 0, pct: 0, color: THEME.blue },
                { label: 'Overdue', count: 0, pct: 0, color: THEME.red },
            ],
        },
        top_personnel: [],
        top_locations: [],
        top_departments: [],
        top_companies: [],
        risk_categories: [],
        risk_levels: [],
        top_kta: [],
        top_tta: [],
        departments: [],
        companies: [],
    });

    useEffect(() => {
        const handleResize = () => setIsMobile(window.innerWidth <= 1024);
        handleResize();
        window.addEventListener('resize', handleResize);
        return () => window.removeEventListener('resize', handleResize);
    }, []);

    const fetchOverview = useCallback(async () => {
        setLoading(true);
        try {
            const params = {};
            if (filterPreset) params.preset = filterPreset;
            if (filterStartDate) params.start_date = filterStartDate;
            if (filterEndDate) params.end_date = filterEndDate;
            if (selectedDepartment) params.department_id = selectedDepartment;
            if (selectedCompany) params.company_id = selectedCompany;

            const res = await axios.get('/api/field-leadership/dashboard-overview', { params });
            if (res.data?.result) {
                setOverview(res.data.result);
            }
        } catch (err) {
            console.error('Error fetching dashboard overview:', err);
        } finally {
            setLoading(false);
        }
    }, [filterPreset, filterStartDate, filterEndDate, selectedDepartment, selectedCompany]);

    useEffect(() => {
        fetchOverview();
    }, [fetchOverview]);

    const resetFilter = useCallback(() => {
        const r = getPresetRange('1month');
        setFilterPreset('1month');
        setFilterStartDate(r.startDate);
        setFilterEndDate(r.endDate);
        setSelectedDepartment('');
        setSelectedCompany('');
    }, []);

    const filteredPersonnel = useMemo(() => {
        const list = [...(overview.top_personnel || [])];
        if (personnelTab === 'pto') return list.sort((a, b) => (b.pto || 0) - (a.pto || 0));
        if (personnelTab === 'ttt') return list.sort((a, b) => (b.ttt || 0) - (a.ttt || 0));
        if (personnelTab === 'hr')  return list.sort((a, b) => (b.hr || 0) - (a.hr || 0));
        return list.sort((a, b) => (b.total || 0) - (a.total || 0));
    }, [overview.top_personnel, personnelTab]);

    const filteredLocations = useMemo(() => {
        const list = [...(overview.top_locations || [])];
        if (locationTab === 'pto') return list.sort((a, b) => (b.pto || 0) - (a.pto || 0));
        if (locationTab === 'ttt') return list.sort((a, b) => (b.ttt || 0) - (a.ttt || 0));
        if (locationTab === 'hr')  return list.sort((a, b) => (b.hr || 0) - (a.hr || 0));
        return list.sort((a, b) => (b.total || 0) - (a.total || 0));
    }, [overview.top_locations, locationTab]);

    const filteredDepartments = useMemo(() => {
        const list = [...(overview.top_departments || [])];
        if (departmentTab === 'pto') return list.sort((a, b) => (b.pto || 0) - (a.pto || 0));
        if (departmentTab === 'ttt') return list.sort((a, b) => (b.ttt || 0) - (a.ttt || 0));
        if (departmentTab === 'hr')  return list.sort((a, b) => (b.hr || 0) - (a.hr || 0));
        return list.sort((a, b) => (b.total || 0) - (a.total || 0));
    }, [overview.top_departments, departmentTab]);

    const filteredCompanies = useMemo(() => {
        const list = [...(overview.top_companies || [])];
        if (companyTab === 'pto') return list.sort((a, b) => (b.pto || 0) - (a.pto || 0));
        if (companyTab === 'ttt') return list.sort((a, b) => (b.ttt || 0) - (a.ttt || 0));
        if (companyTab === 'hr')  return list.sort((a, b) => (b.hr || 0) - (a.hr || 0));
        return list.sort((a, b) => (b.total || 0) - (a.total || 0));
    }, [overview.top_companies, companyTab]);

    const activityDistData = useMemo(() => {
        const items = overview.activity_distribution?.items || [];
        const hasData = items.some(i => (i.count || 0) > 0);
        return {
            labels: items.map(i => i.label),
            datasets: [
                {
                    data: hasData ? items.map(i => i.count) : [1],
                    backgroundColor: hasData ? items.map(i => i.color || THEME.blue) : ['#e2e8f0'],
                    borderColor: '#ffffff',
                    borderWidth: 2,
                    hoverOffset: hasData ? 6 : 0,
                    isPlaceholder: !hasData,
                },
            ],
        };
    }, [overview.activity_distribution]);

    const findingsStatusData = useMemo(() => {
        const items = overview.findings_status?.items || [];
        const hasData = items.some(i => (i.count || 0) > 0);
        return {
            labels: items.map(i => i.label),
            datasets: [
                {
                    data: hasData ? items.map(i => i.count) : [1],
                    backgroundColor: hasData ? items.map(i => i.color || THEME.green) : ['#e2e8f0'],
                    borderColor: '#ffffff',
                    borderWidth: 2,
                    hoverOffset: hasData ? 6 : 0,
                    isPlaceholder: !hasData,
                },
            ],
        };
    }, [overview.findings_status]);

    const trendChartData = useMemo(() => {
        const trend = overview.monthly_trend || { labels: [], activities: [], kta: [], tta: [] };
        return {
            labels: trend.labels,
            datasets: [
                {
                    type: 'line',
                    label: 'Total Aktivitas',
                    data: trend.activities,
                    borderColor: '#0284C7',
                    backgroundColor: 'rgba(2, 132, 199, 0.12)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#0284C7',
                    order: 1,
                },
                {
                    type: 'bar',
                    label: 'KTA',
                    data: trend.kta,
                    backgroundColor: THEME.orange,
                    borderRadius: 3,
                    barPercentage: 0.65,
                    categoryPercentage: 0.8,
                    maxBarThickness: 18,
                    order: 2,
                },
                {
                    type: 'bar',
                    label: 'TTA',
                    data: trend.tta,
                    backgroundColor: THEME.purple,
                    borderRadius: 3,
                    barPercentage: 0.65,
                    categoryPercentage: 0.8,
                    maxBarThickness: 18,
                    order: 3,
                },
            ],
        };
    }, [overview.monthly_trend]);

    const topKtaData = useMemo(() => {
        const items = overview.top_kta || [];
        return {
            labels: items.map(i => (i.code ? `${i.code} — ${i.name}` : i.name)),
            datasets: [
                {
                    label: 'Temuan KTA',
                    data: items.map(i => i.series1 || i.total || 0),
                    backgroundColor: THEME.orange,
                    borderRadius: 4,
                    barPercentage: 0.65,
                    categoryPercentage: 0.8,
                    maxBarThickness: 18,
                },
            ],
        };
    }, [overview.top_kta]);

    const topTtaData = useMemo(() => {
        const items = overview.top_tta || [];
        return {
            labels: items.map(i => (i.code ? `${i.code} — ${i.name}` : i.name)),
            datasets: [
                {
                    label: 'Temuan TTA',
                    data: items.map(i => i.series1 || i.total || 0),
                    backgroundColor: THEME.purple,
                    borderRadius: 4,
                    barPercentage: 0.65,
                    categoryPercentage: 0.8,
                    maxBarThickness: 18,
                },
            ],
        };
    }, [overview.top_tta]);

    const riskLevelsData = useMemo(() => {
        const defaultLevels = [
            { code: 'L', name: 'Risiko Rendah',   total: 0, pto: 0, ttt: 0, hr: 0, color: '#10b981' },
            { code: 'M', name: 'Risiko Menengah', total: 0, pto: 0, ttt: 0, hr: 0, color: '#f59e0b' },
            { code: 'H', name: 'Risiko Tinggi',   total: 0, pto: 0, ttt: 0, hr: 0, color: '#f97316' },
            { code: 'C', name: 'Risiko Kritis',   total: 0, pto: 0, ttt: 0, hr: 0, color: '#ef4444' },
        ];
        const raw = overview.risk_levels && overview.risk_levels.length > 0 ? overview.risk_levels : defaultLevels;
        const items = raw.filter(i => i.code !== 'N/A' && i.name !== 'Not Applicable');
        const isAll = riskTab === 'semua';
        return {
            labels: items.map(i => i.name),
            datasets: [
                {
                    label: 'Jumlah Temuan',
                    data: items.map(i => (isAll ? (i.total || 0) : (i[riskTab] || 0))),
                    backgroundColor: items.map(i => i.color || '#3b82f6'),
                    borderRadius: 4,
                    barPercentage: 0.65,
                    categoryPercentage: 0.8,
                    maxBarThickness: 18,
                },
            ],
        };
    }, [overview.risk_levels, riskTab]);

    const doughnutOptions = {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '72%',
        layout: { padding: 6 },
        plugins: {
            legend: { display: false },
            tooltip: lightTooltip,
        },
        animation: { duration: 600, easing: 'easeInOutQuart' },
    };

    const comboOptions = {
        responsive: true,
        maintainAspectRatio: false,
        layout: {
            padding: { top: 16, right: 16, bottom: 6, left: 6 },
        },
        plugins: {
            legend: { display: false },
            tooltip: lightTooltip,
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { color: '#64748b', font: { size: 10 }, padding: 6 },
            },
            y: {
                beginAtZero: true,
                grace: '15%',
                grid: { color: '#f1f5f9' },
                ticks: { precision: 0, color: '#64748b', font: { size: 10 }, padding: 6 },
            },
        },
    };

    const horizontalBarOptions = {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        layout: {
            padding: { top: 8, right: 24, bottom: 8, left: 4 },
        },
        maxBarThickness: 18,
        barPercentage: 0.65,
        categoryPercentage: 0.8,
        plugins: {
            legend: { display: false },
            tooltip: lightTooltip,
        },
        scales: {
            x: {
                beginAtZero: true,
                grace: '10%',
                grid: { color: '#f1f5f9' },
                ticks: { precision: 0, color: '#64748b', font: { size: 10 }, padding: 6 },
            },
            y: {
                grid: { display: false },
                ticks: {
                    color: '#64748b',
                    font: { size: 10 },
                    padding: 8,
                    callback: function (val) {
                        const label = this.getLabelForValue(val);
                        return typeof label === 'string' && label.length > 35 ? label.slice(0, 35) + '…' : label;
                    },
                },
            },
        },
    };

    const riskBarOptions = {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        layout: {
            padding: { top: 8, right: 24, bottom: 8, left: 4 },
        },
        maxBarThickness: 18,
        barPercentage: 0.65,
        categoryPercentage: 0.8,
        plugins: {
            legend: { display: false },
            tooltip: lightTooltip,
        },
        scales: {
            x: {
                beginAtZero: true,
                grace: '10%',
                grid: { color: '#f1f5f9' },
                ticks: { precision: 0, color: '#64748b', font: { size: 10 }, padding: 6 },
            },
            y: {
                grid: { display: false },
                ticks: {
                    color: '#334155',
                    font: { size: 11, weight: '600' },
                    padding: 8,
                },
            },
        },
    };

    return {
        isMobile,
        loading,
        overview,
        filterPreset,
        setFilterPreset,
        filterStartDate,
        setFilterStartDate,
        filterEndDate,
        setFilterEndDate,
        selectedDepartment,
        setSelectedDepartment,
        selectedCompany,
        setSelectedCompany,
        personnelTab,
        setPersonnelTab,
        locationTab,
        setLocationTab,
        departmentTab,
        setDepartmentTab,
        companyTab,
        setCompanyTab,
        riskTab,
        setRiskTab,
        fetchOverview,
        resetFilter,
        filteredPersonnel,
        filteredLocations,
        filteredDepartments,
        filteredCompanies,
        activityDistData,
        findingsStatusData,
        trendChartData,
        topKtaData,
        topTtaData,
        riskLevelsData,
        doughnutOptions,
        comboOptions,
        horizontalBarOptions,
        riskBarOptions,
    };
}

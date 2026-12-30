import { useCallback, useEffect, useState } from 'react';
import axios from 'axios';
import { getPresetRange } from '@/Components/DateRangeFilter';

export default function useDashboard() {
    const defaultRange = getPresetRange('1month');
    const [rawResult, setRawResult] = useState(null);
    const [loading, setLoading]     = useState(true);
    const [isMobile, setIsMobile]   = useState(false);
    const [preset, setPreset]       = useState('1month');
    const [startDate, setStartDate] = useState(defaultRange.startDate);
    const [endDate, setEndDate]     = useState(defaultRange.endDate);
    const [selectedDepartment, setSelectedDepartment] = useState('');
    const [selectedCompany, setSelectedCompany]       = useState('');

    useEffect(() => {
        const handleResize = () => {
            setIsMobile(window.innerWidth <= 768);
        };
        handleResize();
        window.addEventListener('resize', handleResize);
        return () => window.removeEventListener('resize', handleResize);
    }, []);

    const doFetch = useCallback(() => {
        setLoading(true);
        const params = {};
        if (preset) params.preset = preset;
        if (startDate) params.start_date = startDate;
        if (endDate) params.end_date = endDate;
        if (selectedDepartment) params.department_id = selectedDepartment;
        if (selectedCompany) params.company_id = selectedCompany;

        axios.get('/api/pica/dashboard-stats', { params })
            .then(res => {
                setRawResult(res.data?.result ?? {});
            })
            .catch(() => {})
            .finally(() => setLoading(false));
    }, [preset, startDate, endDate, selectedDepartment, selectedCompany]);

    useEffect(() => { doFetch(); }, [doFetch]);

    const handleDateRangeChange = ({ preset: nextPreset, startDate: nextStart, endDate: nextEnd }) => {
        setPreset(nextPreset);
        setStartDate(nextStart);
        setEndDate(nextEnd);
    };

    const resetFilter = () => {
        const range = getPresetRange('1month');
        setPreset('1month');
        setStartDate(range.startDate);
        setEndDate(range.endDate);
        setSelectedDepartment('');
        setSelectedCompany('');
    };

    const isFiltered = preset !== '1month' || Boolean(selectedDepartment) || Boolean(selectedCompany);

    return {
        data: rawResult,
        summary: rawResult?.summary ?? null,
        charts: rawResult?.charts ?? {},
        closureRate: rawResult?.closure_rate ?? 0,
        statusDistribution: rawResult?.status_distribution ?? null,
        monthlyTrend: rawResult?.monthly_trend ?? [],
        subjects: rawResult?.subjects ?? [],
        topCompanies: rawResult?.top_companies ?? [],
        topDepartments: rawResult?.top_departments ?? [],
        topLocations: rawResult?.top_locations ?? [],
        aging: rawResult?.aging ?? null,
        topOverdue: rawResult?.top_overdue ?? [],
        severity: rawResult?.severity ?? [],
        departments: rawResult?.departments ?? [],
        companies: rawResult?.companies ?? [],
        loading,
        isMobile,
        preset,
        startDate,
        endDate,
        selectedDepartment,
        setSelectedDepartment,
        selectedCompany,
        setSelectedCompany,
        isFiltered,
        handleDateRangeChange,
        resetFilter,
        refresh: doFetch,
    };
}

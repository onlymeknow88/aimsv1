import { useState, useEffect, useCallback, useMemo } from 'react';
import axios from 'axios';
import { getIsoWeeksOfYear, getCurrentIsoWeek, getActiveMonthKeys } from '@FLS/Utils/weekHelper';

export default function useSap(defaultYear = new Date().getFullYear(), initialDepartmentIds = []) {
    const initialYear = defaultYear || new Date().getFullYear();
    const [year, setYear] = useState(initialYear);
    const [startWeek, setStartWeek] = useState(1);
    const [endWeek, setEndWeek] = useState(() => getCurrentIsoWeek(initialYear));
    const [departmentIds, setDepartmentIds] = useState(initialDepartmentIds || []);
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [limit, setLimit] = useState(15);
    const [isMatrixView, setIsMatrixView] = useState(true);

    const [periodMode, setPeriodMode] = useState('week'); // 'week' | 'month'
    const [selectedMonth, setSelectedMonth] = useState(0);

    const weeks = useMemo(() => getIsoWeeksOfYear(year), [year]);
    const activeMonthKeys = useMemo(() => {
        if (periodMode === 'month' && selectedMonth > 0) {
            return [MONTH_KEYS[selectedMonth - 1]];
        }
        return getActiveMonthKeys(weeks, startWeek, endWeek);
    }, [weeks, startWeek, endWeek, periodMode, selectedMonth]);

    const handleYearChange = (newYear) => {
        setYear(newYear);
        setStartWeek(1);
        setEndWeek(getCurrentIsoWeek(newYear));
        setSelectedMonth(0);
        setPage(1);
    };
    // Cakupan: default hanya karyawan yang benar-benar diukur (punya pemetaan
    // grade atau target manual). Toggle ini membuka seluruh karyawan aktif.
    const [includeUnmapped, setIncludeUnmapped] = useState(false);

    const [loading, setLoading] = useState(false);
    const [data, setData] = useState([]);
    const [kpiSummary, setKpiSummary] = useState({
        employee_count: 0,
        total_target: 0,
        total_actual: 0,
        achievement_percentage: 0,
    });
    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
    });

    // Modal Edit Target
    const [selectedEmp, setSelectedEmp] = useState(null);
    const [annualTargetInput, setAnnualTargetInput] = useState(100);
    const [submittingTarget, setSubmittingTarget] = useState(false);
    const [syncing, setSyncing] = useState(false);

    // Modal Import Target
    const [openImportModal, setOpenImportModal] = useState(false);
    const [importFile, setImportFile] = useState(null);
    const [importing, setImporting] = useState(false);
    const [importResult, setImportResult] = useState(null);

    const fetchData = useCallback(async () => {
        setLoading(true);
        try {
            const deptParam = departmentIds.length > 0 ? departmentIds.join(',') : undefined;
            const startWObj = weeks.find((w) => w.week === startWeek);
            const endWObj = weeks.find((w) => w.week === endWeek);

            const activeMonthsParam = (periodMode === 'month' && selectedMonth > 0)
                ? MONTH_KEYS[selectedMonth - 1]
                : (activeMonthKeys.length < 12 ? activeMonthKeys.join(',') : undefined);

            const res = await axios.get('/api/field-leadership/sap/matrix', {
                params: {
                    year,
                    start_week: startWeek,
                    end_week: endWeek,
                    month: periodMode === 'month' && selectedMonth > 0 ? selectedMonth : undefined,
                    start_date: startWObj?.startDate,
                    end_date: endWObj?.endDate,
                    active_months: activeMonthsParam,
                    department_id: deptParam,
                    search: search.trim() || undefined,
                    page,
                    per_page: limit,
                    include_unmapped: includeUnmapped ? 1 : undefined,
                },
            });
            const result = res.data?.result || {};
            setData(result.data || []);
            setKpiSummary(result.kpi_summary || {
                employee_count: 0,
                targeted_count: 0,
                untargeted_count: 0,
                total_target: 0,
                total_actual: 0,
                achievement_percentage: 0,
            });
            setPagination(result.pagination || {
                current_page: 1,
                last_page: 1,
                total: 0,
            });
        } catch (err) {
            console.error('Failed to load SAP Matrix:', err);
        } finally {
            setLoading(false);
        }
    }, [year, startWeek, endWeek, weeks, activeMonthKeys, departmentIds, search, page, limit, includeUnmapped]);

    useEffect(() => {
        fetchData();
    }, [fetchData]);

    const handleSearchSubmit = (e) => {
        if (e && e.preventDefault) e.preventDefault();
        setPage(1);
        fetchData();
    };

    const handleReset = () => {
        handleYearChange(defaultYear);
        setDepartmentIds([]);
        setSearch('');
        setPage(1);
    };

    const handleExport = () => {
        const deptParam = departmentIds.length > 0 ? departmentIds.join(',') : undefined;
        const startWObj = weeks.find((w) => w.week === startWeek);
        const endWObj = weeks.find((w) => w.week === endWeek);

        const params = new URLSearchParams({
            year: String(year),
            start_week: String(startWeek),
            end_week: String(endWeek),
            ...(startWObj ? { start_date: startWObj.startDate } : {}),
            ...(endWObj ? { end_date: endWObj.endDate } : {}),
            ...(activeMonthKeys.length < 12 ? { active_months: activeMonthKeys.join(',') } : {}),
            ...(deptParam ? { department_id: deptParam } : {}),
            ...(search ? { search: search.trim() } : {}),
        });
        window.location.href = `/api/field-leadership/sap/export?${params.toString()}`;
    };

    const handleDownloadTemplate = () => {
        const deptParam = departmentIds.length > 0 ? departmentIds.join(',') : undefined;
        const params = new URLSearchParams({
            year: String(year),
            ...(deptParam ? { department_id: deptParam } : {}),
        });
        window.location.href = `/api/field-leadership/sap/template?${params.toString()}`;
    };

    const handleImportSubmit = async (e) => {
        if (e && e.preventDefault) e.preventDefault();
        if (!importFile) return;
        setImporting(true);
        setImportResult(null);

        const formData = new FormData();
        formData.append('file', importFile);
        formData.append('year', String(year));

        try {
            const res = await axios.post('/api/field-leadership/sap/import', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            setImportResult(res.data?.result || null);
            fetchData();
        } catch (err) {
            alert('Gagal mengimpor file: ' + (err.response?.data?.message || err.message));
        } finally {
            setImporting(false);
        }
    };

    const handleSync = async () => {
        if (!confirm('Hitung ulang & sinkronkan seluruh observasi Field Leadership ke SAP?')) return;
        setSyncing(true);
        try {
            const res = await axios.post('/api/field-leadership/sap/recalculate');
            alert(res.data?.message || 'Sinkronisasi berhasil.');
            fetchData();
        } catch (err) {
            alert('Gagal sinkron: ' + (err.response?.data?.message || err.message));
        } finally {
            setSyncing(false);
        }
    };

    const openEditTargetModal = (emp) => {
        setSelectedEmp(emp);
        // Bila belum punya target, mulai dari kosong (bukan 100) supaya admin
        // tidak tanpa sengaja menyimpan angka default sebagai target manual.
        setAnnualTargetInput(emp.target?.total ?? '');
    };

    const handleSaveTarget = async (e) => {
        if (e && e.preventDefault) e.preventDefault();
        if (!selectedEmp) return;
        setSubmittingTarget(true);
        try {
            await axios.put('/api/field-leadership/sap/target', {
                employee_id: selectedEmp.employee_id,
                year,
                annual_target: Number(annualTargetInput),
            });
            setSelectedEmp(null);
            fetchData();
        } catch (err) {
            alert('Gagal memperbarui target: ' + (err.response?.data?.message || err.message));
        } finally {
            setSubmittingTarget(false);
        }
    };

    return {
        year,
        setYear,
        handleYearChange,
        startWeek,
        setStartWeek,
        endWeek,
        setEndWeek,
        periodMode,
        setPeriodMode,
        selectedMonth,
        setSelectedMonth,
        weeks,
        activeMonthKeys,
        departmentIds,
        setDepartmentIds,
        search,
        setSearch,
        page,
        setPage,
        limit,
        setLimit,
        isMatrixView,
        setIsMatrixView,
        includeUnmapped,
        setIncludeUnmapped,
        loading,
        data,
        kpiSummary,
        pagination,
        fetchData,
        handleSearchSubmit,
        handleReset,
        handleExport,
        handleDownloadTemplate,
        handleImportSubmit,
        handleSync,
        syncing,
        selectedEmp,
        setSelectedEmp,
        annualTargetInput,
        setAnnualTargetInput,
        submittingTarget,
        openEditTargetModal,
        handleSaveTarget,
        openImportModal,
        setOpenImportModal,
        importFile,
        setImportFile,
        importing,
        importResult,
        setImportResult,
    };
}

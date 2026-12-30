import { useState, useCallback, useEffect } from 'react';
import axios from 'axios';
import { STATUS_TYPES } from '../Partials/DailyCell';

export function useSapAttendance(initialYear = new Date().getFullYear(), propDepartments = [], initialDepartmentIds = [], canEdit = true) {
    const [viewMode, setViewMode] = useState('monthlyFocus'); // default: 'monthlyFocus' | 'fullYear' | 'annualSummary'
    const [year, setYear] = useState(initialYear);
    const [month, setMonth] = useState(() => new Date().getMonth() + 1);
    const [departments, setDepartments] = useState(propDepartments || []);
    const [departmentIds, setDepartmentIds] = useState(initialDepartmentIds || []);
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(25);
    const [standardHk, setStandardHk] = useState(22);

    const [rows, setRows] = useState([]);
    const [summary, setSummary] = useState(null);
    const [daysCount, setDaysCount] = useState(30);
    const [calendarDays, setCalendarDays] = useState([]);
    const [transitionPrev, setTransitionPrev] = useState(null);
    const [transitionNext, setTransitionNext] = useState(null);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, per_page: 25, total: 0 });
    const [loading, setLoading] = useState(false);
    const [actionLoading, setActionLoading] = useState(false);
    const [error, setError] = useState(null);
    const [successMessage, setSuccessMessage] = useState(null);

    // Ambil daftar departemen master
    useEffect(() => {
        if (propDepartments && propDepartments.length > 0) {
            setDepartments(propDepartments);
            return;
        }
        axios.get('/api/field-leadership/masters/departments')
            .then((res) => {
                const list = res.data?.result || res.data || [];
                setDepartments(Array.isArray(list) ? list : []);
            })
            .catch(() => {});
    }, [propDepartments]);

    // Modals
    const [patternModalOpen, setPatternModalOpen] = useState(false);
    const [correctiveModalOpen, setCorrectiveModalOpen] = useState(false);
    const [selectedEmployeeForCorrective, setSelectedEmployeeForCorrective] = useState(null);

    const showSuccess = (msg) => {
        setSuccessMessage(msg);
        setTimeout(() => setSuccessMessage(null), 3500);
    };

    // Fetch data based on active view mode
    const fetchData = useCallback(async () => {
        setLoading(true);
        setError(null);

        const deptParam = departmentIds.length > 0 ? departmentIds.join(',') : undefined;

        try {
            if (viewMode === 'fullYear') {
                const res = await axios.get('/api/field-leadership/sap/attendance/full-year', {
                    params: { year, search, page, per_page: perPage, department_ids: deptParam },
                });
                const result = res.data?.result || {};
                setRows(result.data || []);
                setPagination(result.pagination || { current_page: 1, last_page: 1, per_page: perPage, total: 0 });
                setSummary(null);
                setCalendarDays([]);
                setTransitionPrev(result.transition_prev || null);
                setTransitionNext(result.transition_next || null);
            } else if (viewMode === 'monthlyFocus') {
                const res = await axios.get('/api/field-leadership/sap/attendance/monthly', {
                    params: { year, month, search, page, per_page: perPage, standard_hk: standardHk, department_ids: deptParam },
                });
                const result = res.data?.result || {};
                setRows(result.data || []);
                setDaysCount(result.days_count || 30);
                setCalendarDays(result.calendar_days || []);
                setSummary(result.summary || null);
                setTransitionPrev(null);
                setTransitionNext(null);
                setPagination(result.pagination || { current_page: 1, last_page: 1, per_page: perPage, total: 0 });
            } else if (viewMode === 'annualSummary') {
                const res = await axios.get('/api/field-leadership/sap/attendance', {
                    params: { year, search, page, per_page: perPage, department_ids: deptParam },
                });
                const result = res.data?.result || {};
                setRows(result.data || []);
                setPagination(result.pagination || { current_page: 1, last_page: 1, per_page: perPage, total: 0 });
                setSummary(null);
                setCalendarDays([]);
                setTransitionPrev(null);
                setTransitionNext(null);
            }
        } catch (err) {
            setError(err.response?.data?.meta?.message || 'Gagal memuat data kehadiran SAP.');
        } finally {
            setLoading(false);
        }
    }, [viewMode, year, month, search, page, perPage, standardHk, departmentIds]);

    useEffect(() => {
        fetchData();
    }, [fetchData]);

    // Handle single cell click (cycles: - -> 1 -> FB -> S -> DL -> OFF -> -)
    const handleCellClick = async (employeeId, monthNum, day, currentStatus = '-', cellYear = year, dateStr = null) => {
        if (!canEdit) return;
        const cur = currentStatus || '-';
        const curIdx = STATUS_TYPES.indexOf(cur);
        const nextIdx = curIdx >= 0 ? (curIdx + 1) % STATUS_TYPES.length : 0;
        const nextStatus = STATUS_TYPES[nextIdx];

        // Optimistic UI Update
        if (viewMode === 'fullYear') {
            setRows((prev) =>
                prev.map((row) => {
                    if (row.employee_id !== employeeId) return row;

                    // Sel transisi akhir Desember tahun lalu
                    if (cellYear === year - 1 && monthNum === 12) {
                        const oldPrev = row.transition_prev_days || {};
                        return {
                            ...row,
                            transition_prev_days: { ...oldPrev, [day]: nextStatus },
                        };
                    }

                    // Sel transisi awal Januari tahun baru
                    if (cellYear === year + 1 && monthNum === 1) {
                        const oldNext = row.transition_next_days || {};
                        return {
                            ...row,
                            transition_next_days: { ...oldNext, [day]: nextStatus },
                        };
                    }

                    const mData = row.months?.[monthNum] || {};
                    const oldStatus = mData.days?.[day] || '-';
                    const newDays = { ...mData.days, [day]: nextStatus };

                    // Hitung delta HE
                    let deltaHe = 0;
                    if (oldStatus !== '1' && nextStatus === '1') deltaHe = 1;
                    else if (oldStatus === '1' && nextStatus !== '1') deltaHe = -1;

                    const newHe = (mData.he_count || 0) + deltaHe;

                    return {
                        ...row,
                        total_ytd_he: (row.total_ytd_he || 0) + deltaHe,
                        months: {
                            ...row.months,
                            [monthNum]: {
                                ...mData,
                                days: newDays,
                                he_count: newHe,
                            },
                        },
                    };
                })
            );
        } else if (viewMode === 'monthlyFocus') {
            setRows((prev) =>
                prev.map((row) => {
                    if (row.employee_id !== employeeId) return row;
                    const oldStatus = dateStr && row.calendar_statuses?.[dateStr]
                        ? row.calendar_statuses[dateStr]
                        : (row.days?.[day] || '-');

                    const newCalStatuses = dateStr
                        ? { ...row.calendar_statuses, [dateStr]: nextStatus }
                        : (row.calendar_statuses || {});

                    let newDays = row.days;
                    let deltaHe = 0;

                    // Hanya mempengaruhi HE & pengali jika tanggal yang diklik adalah bulan aktif
                    const isCurrentMonth = cellYear === year && monthNum === month;
                    if (isCurrentMonth) {
                        newDays = { ...row.days, [day]: nextStatus };
                        if (oldStatus !== '1' && nextStatus === '1') deltaHe = 1;
                        else if (oldStatus === '1' && nextStatus !== '1') deltaHe = -1;
                    }

                    const newHe = (row.he_count || 0) + deltaHe;
                    const mult = row.standard_hk > 0 ? Number((newHe / row.standard_hk).toFixed(2)) : 1;
                    const adjTarget = Math.round((row.baseline_target || 4) * mult);
                    const achPct = adjTarget > 0 ? Math.round(((row.actual_k3 || 0) / adjTarget) * 100) : 0;

                    return {
                        ...row,
                        days: newDays,
                        calendar_statuses: newCalStatuses,
                        he_count: newHe,
                        multiplier: mult,
                        adjusted_target: adjTarget,
                        achievement_pct: achPct,
                    };
                })
            );
        }

        // Call backend in background
        try {
            await axios.put('/api/field-leadership/sap/attendance/cell', {
                employee_id: employeeId,
                year: cellYear,
                month: monthNum,
                day,
                status: nextStatus,
            });
        } catch (err) {
            setError(err.response?.data?.meta?.message || 'Gagal menyimpan perubahan tanggal.');
            fetchData();
        }
    };

    // Apply Site Pattern (Single Row / Per Karyawan)
    const handleRowPatternChange = async (employeeId, newPattern) => {
        if (!canEdit) return;
        if (!['5:2', '8:2'].includes(newPattern)) return;
        setActionLoading(true);
        setError(null);
        try {
            await axios.post('/api/field-leadership/sap/attendance/site-pattern', {
                pattern: newPattern,
                start_date: `${year}-01-01`,
                year,
                scope: 'year',
                employee_ids: [employeeId],
            });
            showSuccess(`Pola ${newPattern} diterapkan untuk karyawan terpilih.`);
            await fetchData();
        } catch (err) {
            setError(err.response?.data?.meta?.message || 'Gagal mengubah pola roster.');
        } finally {
            setActionLoading(false);
        }
    };

    // Apply Site Pattern (Bulk)
    const handleApplySitePattern = async (params) => {
        if (!canEdit) return;
        setActionLoading(true);
        setError(null);
        try {
            const employeeIds = rows.map((r) => r.employee_id);
            await axios.post('/api/field-leadership/sap/attendance/site-pattern', {
                pattern: params.pattern,
                start_date: params.start_date,
                year,
                scope: params.scope,
                month: params.month,
                employee_ids: employeeIds,
            });
            showSuccess(`Pola Roster ${params.pattern} berhasil diterapkan!`);
            setPatternModalOpen(false);
            await fetchData();
        } catch (err) {
            setError(err.response?.data?.meta?.message || 'Gagal menerapkan pola roster site.');
        } finally {
            setActionLoading(false);
        }
    };

    // Save Corrective Range
    const handleSaveCorrective = async (payload) => {
        if (!canEdit) return;
        setActionLoading(true);
        setError(null);
        try {
            await axios.put('/api/field-leadership/sap/attendance/correct-range', payload);
            showSuccess('Koreksi jadwal roster berhasil disimpan!');
            setCorrectiveModalOpen(false);
            setSelectedEmployeeForCorrective(null);
            await fetchData();
        } catch (err) {
            setError(err.response?.data?.meta?.message || 'Gagal menyimpan koreksi jadwal.');
        } finally {
            setActionLoading(false);
        }
    };

    // Quick Jump to Month
    const jumpToMonth = (monthNumber) => {
        if (viewMode === 'fullYear') {
            const el = document.getElementById(`month-col-${monthNumber}`);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', inline: 'start', block: 'nearest' });
            }
        } else if (viewMode === 'monthlyFocus') {
            setMonth(monthNumber);
            setPage(1);
        } else {
            // Annual summary -> switch to focus
            setMonth(monthNumber);
            setViewMode('monthlyFocus');
            setPage(1);
        }
    };

    // Export CSV
    const handleExportCsv = () => {
        const deptParam = departmentIds.length > 0 ? `&department_ids=${departmentIds.join(',')}` : '';
        const url = viewMode === 'monthlyFocus'
            ? `/api/field-leadership/sap/attendance/export?year=${year}&month=${month}${deptParam}`
            : `/api/field-leadership/sap/attendance/export?year=${year}${deptParam}`;
        window.open(url, '_blank');
    };

    return {
        viewMode,
        setViewMode,
        year,
        setYear,
        month,
        setMonth,
        departments,
        setDepartments,
        departmentIds,
        setDepartmentIds,
        search,
        setSearch,
        page,
        setPage,
        perPage,
        setPerPage,
        standardHk,
        setStandardHk,
        rows,
        summary,
        daysCount,
        calendarDays,
        transitionPrev,
        transitionNext,
        pagination,
        loading,
        actionLoading,
        error,
        setError,
        successMessage,
        patternModalOpen,
        setPatternModalOpen,
        correctiveModalOpen,
        setCorrectiveModalOpen,
        selectedEmployeeForCorrective,
        setSelectedEmployeeForCorrective,
        handleCellClick,
        handleRowPatternChange,
        handleApplySitePattern,
        handleSaveCorrective,
        jumpToMonth,
        handleExportCsv,
        fetchData,
    };
}

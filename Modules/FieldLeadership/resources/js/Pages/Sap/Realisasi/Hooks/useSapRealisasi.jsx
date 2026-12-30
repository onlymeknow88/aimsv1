import { useState, useCallback, useEffect, useMemo } from 'react';
import axios from 'axios';
import { getIsoWeeksOfYear, getCurrentIsoWeek, getWeeksForMonth } from '@FLS/Utils/weekHelper';

export default function useSapRealisasi({ defaultYear, propDepartments = [], initialDepartmentIds = [] }) {
    const initialYear = defaultYear || new Date().getFullYear();
    const [year, setYear] = useState(initialYear);

    // Filter Periode: 'week' | 'month'
    const [periodMode, setPeriodMode] = useState('week');
    const [selectedMonth, setSelectedMonth] = useState(0);

    const [startWeek, setStartWeek] = useState(1);
    const [endWeek, setEndWeek] = useState(() => getCurrentIsoWeek(initialYear));

    const [departments, setDepartments] = useState(propDepartments || []);
    const [departmentIds, setDepartmentIds] = useState(initialDepartmentIds || []);

    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [limit, setLimit] = useState(25);

    const [rows, setRows] = useState([]);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, per_page: 25, total: 0 });
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    // State baris expander: { [employeeId]: boolean }
    const [expandedRows, setExpandedRows] = useState({});

    // Program SAP yang tersedia untuk pengisian manual (non PTO/TTT/HR/JSA)
    const [availablePrograms, setAvailablePrograms] = useState([]);
    const [selectedProgram, setSelectedProgram] = useState('ospek');

    // Kunci minggu lampau dari server
    const [currentYear, setCurrentYear] = useState(new Date().getFullYear());
    const [currentIsoWeek, setCurrentIsoWeek] = useState(() => getCurrentIsoWeek(new Date().getFullYear()));

    // Local changes: { "employeeId:programSlug:weekNum": value }
    const [dirty, setDirty] = useState({});
    const [savingCell, setSavingCell] = useState(null);
    const [savedCell, setSavedCell] = useState(null);

    // Modal Import & Template Download
    const [isImportOpen, setIsImportOpen] = useState(false);
    const [isDownloadModalOpen, setIsDownloadModalOpen] = useState(false);
    const [downloadingTemplate, setDownloadingTemplate] = useState(false);
    const [exporting, setExporting] = useState(false);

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

    // Ambil daftar program SAP manual dari Target SAP (eksklusi modul sistem PTO, TTT, HR, JSA)
    useEffect(() => {
        axios.get('/api/field-leadership/sap/realisasi/programs', { params: { year } })
            .then((res) => {
                const list = res.data?.result || [];
                if (Array.isArray(list) && list.length > 0) {
                    setAvailablePrograms(list);
                    setSelectedProgram((prev) => {
                        if (list.some((p) => p.key === prev)) return prev;
                        return list[0].key;
                    });
                }
            })
            .catch(() => {});
    }, [year]);

    // Daftar seluruh minggu ISO 8601 di tahun aktif
    const allWeeks = useMemo(() => getIsoWeeksOfYear(year), [year]);

    // Minggu-minggu yang ditampilkan dalam tabel sesuai filter rentang YTD
    const visibleWeeks = useMemo(() => {
        return allWeeks.filter((w) => w.week >= startWeek && w.week <= endWeek);
    }, [allWeeks, startWeek, endWeek]);

    const handleYearChange = (newYear) => {
        setYear(newYear);
        if (periodMode === 'month') {
            const range = getWeeksForMonth(newYear, selectedMonth);
            setStartWeek(range.startWeek);
            setEndWeek(range.endWeek);
        } else {
            setStartWeek(1);
            setEndWeek(getCurrentIsoWeek(newYear));
        }
        setPage(1);
    };

    const handleReset = () => {
        const curYear = new Date().getFullYear();
        setYear(curYear);
        setPeriodMode('week');
        setSelectedMonth(0);
        setStartWeek(1);
        setEndWeek(getCurrentIsoWeek(curYear));
        setDepartmentIds([]);
        setSearch('');
        setPage(1);
    };

    const fetchMatrix = useCallback(async () => {
        setLoading(true);
        setError(null);
        try {
            const res = await axios.get('/api/field-leadership/sap/realisasi/matrix', {
                params: {
                    year,
                    start_week: startWeek,
                    end_week: endWeek,
                    department_ids: departmentIds.length > 0 ? departmentIds.join(',') : undefined,
                    search: search.trim() || undefined,
                    page,
                    per_page: limit,
                },
            });
            const result = res.data?.result ?? {};
            const fetchedRows = result.data ?? [];
            setRows(fetchedRows);
            setPagination(result.pagination ?? { current_page: 1, last_page: 1, per_page: limit, total: 0 });
            if (result.current_year) setCurrentYear(result.current_year);
            if (result.current_iso_week) setCurrentIsoWeek(result.current_iso_week);
            if (result.available_programs && Array.isArray(result.available_programs) && result.available_programs.length > 0) {
                setAvailablePrograms(result.available_programs);
                setSelectedProgram((prev) => {
                    if (result.available_programs.some((p) => p.key === prev)) return prev;
                    return result.available_programs[0].key;
                });
            }

            // Default: baris rincian program K3 tertutup (collapsed). Pengguna dapat mengklik baris personil untuk membukanya.
            setExpandedRows({});
        } catch (err) {
            setError(err.response?.data?.meta?.message || 'Gagal memuat matriks realisasi SAP.');
        } finally {
            setLoading(false);
        }
    }, [year, startWeek, endWeek, departmentIds, search, page, limit]);

    useEffect(() => {
        fetchMatrix();
    }, [fetchMatrix]);

    const toggleRowExpanded = (employeeId) => {
        setExpandedRows((prev) => ({
            ...prev,
            [employeeId]: !prev[employeeId],
        }));
    };

    const cellKey = (employeeId, programSlug, weekNum) => `${employeeId}:${programSlug}:${weekNum}`;

    const isCellLocked = useCallback((weekNum) => {
        if (year < currentYear) return true;
        if (year === currentYear && weekNum < currentIsoWeek) return true;
        return false;
    }, [year, currentYear, currentIsoWeek]);

    const getCellValue = (employeeId, programSlug, weekNum, initialVal) => {
        const key = cellKey(employeeId, programSlug, weekNum);
        if (Object.prototype.hasOwnProperty.call(dirty, key)) {
            return dirty[key];
        }
        return initialVal !== undefined && initialVal !== null ? initialVal : '';
    };

    const handleCellChange = (employeeId, programSlug, weekNum, rawValue) => {
        if (isCellLocked(weekNum)) return;
        const val = rawValue === '' ? '' : Math.max(0, parseInt(rawValue, 10) || 0);
        const key = cellKey(employeeId, programSlug, weekNum);
        setDirty((prev) => ({ ...prev, [key]: val }));
    };

    const handleCellBlur = async (employeeId, programSlug, weekNum, initialVal) => {
        const key = cellKey(employeeId, programSlug, weekNum);
        if (!Object.prototype.hasOwnProperty.call(dirty, key)) {
            return;
        }

        if (isCellLocked(weekNum)) {
            setDirty((prev) => {
                const next = { ...prev };
                delete next[key];
                return next;
            });
            return;
        }

        const rawVal = dirty[key];
        const numVal = rawVal === '' ? 0 : Number(rawVal);

        if (numVal === (initialVal || 0)) {
            setDirty((prev) => {
                const next = { ...prev };
                delete next[key];
                return next;
            });
            return;
        }

        setSavingCell(key);
        try {
            await axios.put('/api/field-leadership/sap/realisasi/cell', {
                program: programSlug,
                employee_id: employeeId,
                year,
                week_number: weekNum,
                value: numVal,
            });

            // Update state rows secara lokal agar UI reaktif instan
            setRows((prev) =>
                prev.map((r) => {
                    if (r.employee_id !== employeeId) return r;
                    const prevProgs = r.programs || [];
                    let diffTotal = 0;

                    const updatedProgs = prevProgs.map((p) => {
                        if (p.slug !== programSlug) return p;
                        const prevWeeks = p.weeks || {};
                        const oldVal = prevWeeks[weekNum] || 0;
                        const diff = numVal - oldVal;
                        if (weekNum >= startWeek && weekNum <= endWeek) {
                            diffTotal += diff;
                        }

                        const newWeeks = { ...prevWeeks, [weekNum]: numVal };
                        const newProgYtd = (p.ytd_total || 0) + diff;
                        const newProgAnnual = (p.actual_total || 0) + diff;

                        const totalWeeksRange = Math.max(1, (endWeek - startWeek + 1));
                        const progYtdTarget = Math.round(((p.target_monthly || 0) / 4.33) * totalWeeksRange);
                        const progNewAch = progYtdTarget > 0 ? Math.round((Math.max(0, newProgYtd) / progYtdTarget) * 1000) / 10 : null;

                        return {
                            ...p,
                            weeks: newWeeks,
                            ytd_total: Math.max(0, newProgYtd),
                            actual_total: Math.max(0, newProgAnnual),
                            achievement: progNewAch,
                        };
                    });

                    const newPersonilYtd = Math.max(0, (r.ytd_total || 0) + diffTotal);
                    const newPersonilAnnual = Math.max(0, (r.annual_total || 0) + diffTotal);

                    const totalWeeksRange = Math.max(1, (endWeek - startWeek + 1));
                    const personilYtdTarget = Math.round(((r.target_monthly_total || 0) / 4.33) * totalWeeksRange);
                    const personilNewAch = personilYtdTarget > 0 ? Math.round((newPersonilYtd / personilYtdTarget) * 1000) / 10 : null;

                    return {
                        ...r,
                        programs: updatedProgs,
                        ytd_total: newPersonilYtd,
                        annual_total: newPersonilAnnual,
                        achievement: personilNewAch,
                    };
                })
            );

            setDirty((prev) => {
                const next = { ...prev };
                delete next[key];
                return next;
            });

            setSavedCell(key);
            setTimeout(() => setSavedCell((curr) => (curr === key ? null : curr)), 1500);
        } catch (err) {
            setError(err.response?.data?.meta?.message || `Gagal menyimpan nilai Week ${weekNum}.`);
        } finally {
            setSavingCell(null);
        }
    };

    const handleDownloadTemplate = async (targetProgramKey) => {
        const progToDownload = targetProgramKey || selectedProgram || 'ospek';
        try {
            setDownloadingTemplate(true);
            setError(null);
            const params = {
                year,
                start_week: startWeek,
                end_week: endWeek,
                program: progToDownload,
            };
            if (departmentIds.length > 0) params.department_ids = departmentIds.join(',');

            const response = await axios.get('/api/field-leadership/sap/realisasi/template', {
                params,
                responseType: 'blob',
            });

            const progObj = availablePrograms.find((p) => p.key === progToDownload);
            const cleanProgName = progObj ? progObj.name.replace(/[^a-zA-Z0-9_-]/g, '_') : progToDownload;
            const filename = `Template_Realisasi_${cleanProgName}_${year}_W${startWeek}-W${endWeek}.xlsx`;
            const url = window.URL.createObjectURL(new Blob([response.data]));
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', filename);
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            console.error('Download template error:', err);
            setError('Gagal mengunduh template Excel realisasi.');
        } finally {
            setDownloadingTemplate(false);
        }
    };

    const handleExport = async () => {
        try {
            setExporting(true);
            setError(null);
            const params = {
                year,
                start_week: startWeek,
                end_week: endWeek,
            };
            if (departmentIds.length > 0) params.department_ids = departmentIds.join(',');
            if (search.trim()) params.search = search.trim();

            const response = await axios.get('/api/field-leadership/sap/realisasi/export', {
                params,
                responseType: 'blob',
            });

            const filename = `Rekap_Realisasi_SAP_${year}_W${startWeek}-W${endWeek}.xlsx`;
            const url = window.URL.createObjectURL(new Blob([response.data]));
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', filename);
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            console.error('Export error:', err);
            setError('Gagal mengekspor data realisasi ke Excel.');
        } finally {
            setExporting(false);
        }
    };

    return {
        year,
        setYear,
        handleYearChange,
        periodMode,
        setPeriodMode,
        selectedMonth,
        setSelectedMonth,
        startWeek,
        setStartWeek,
        endWeek,
        setEndWeek,
        departments,
        departmentIds,
        setDepartmentIds,
        departmentId: departmentIds[0] || '',
        setDepartmentId: (d) => setDepartmentIds(d ? (Array.isArray(d) ? d : [d]) : []),
        search,
        setSearch,
        page,
        setPage,
        limit,
        setLimit,
        rows,
        pagination,
        loading,
        error,
        setError,
        expandedRows,
        toggleRowExpanded,
        currentYear,
        currentIsoWeek,
        isCellLocked,
        getCellValue,
        handleCellChange,
        handleCellBlur,
        savingCell,
        savedCell,
        availablePrograms,
        selectedProgram,
        setSelectedProgram,
        isImportOpen,
        setIsImportOpen,
        isDownloadModalOpen,
        setIsDownloadModalOpen,
        downloadingTemplate,
        handleDownloadTemplate,
        exporting,
        handleExport,
        handleReset,
        fetchMatrix,
        visibleWeeks,
    };
}

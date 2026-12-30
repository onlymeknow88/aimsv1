import React from 'react';
import { Head, usePage } from '@inertiajs/react';
import {
    Calendar,
    Search,
    RefreshCw,
    Download,
    UploadCloud,
    FileSpreadsheet,
    AlertCircle,
    CheckCircle2,
    Users,
    Loader2,
    Building2,
    X,
} from 'lucide-react';
import axios from 'axios';
import FieldLeadershipLayout from '@FLS/Layouts/FieldLeadershipLayout';
import TablePagination from '@/Components/TablePagination';
import SearchableSelect from '@/Components/SearchableSelect';

import { useSapAttendance } from './Hooks/useSapAttendance';
import ViewModeSwitcher from './Partials/ViewModeSwitcher';
import MonthQuickJumpBar from './Partials/MonthQuickJumpBar';
import FullYearTable from './Partials/FullYearTable';
import MonthlyFocusTable from './Partials/MonthlyFocusTable';
import AnnualSummaryTable from './Partials/AnnualSummaryTable';
import CorrectiveModal from './Partials/CorrectiveModal';
import AttendanceImportModal from './Partials/AttendanceImportModal';

const MONTHS_LIST = [
    { num: 1, name: 'Januari' },
    { num: 2, name: 'Februari' },
    { num: 3, name: 'Maret' },
    { num: 4, name: 'April' },
    { num: 5, name: 'Mei' },
    { num: 6, name: 'Juni' },
    { num: 7, name: 'Juli' },
    { num: 8, name: 'Agustus' },
    { num: 9, name: 'September' },
    { num: 10, name: 'Oktober' },
    { num: 11, name: 'November' },
    { num: 12, name: 'Desember' },
];

export default function AttendanceIndex({
    departments: propDepartments = [],
    isSystemAdmin = true,
    canEdit: propCanEdit = false,
    userDepartmentId = null,
    defaultYear = new Date().getFullYear(),
}) {
    const pageProps = usePage()?.props || {};
    const flsPerm = pageProps.flsPermissions?.['fls.sap.kehadiran'];
    const canEdit = Boolean(propCanEdit || isSystemAdmin || pageProps.canEdit || flsPerm?.can_edit || flsPerm?.can_create);

    const [importModalOpen, setImportModalOpen] = React.useState(false);
    const [downloadingTemplate, setDownloadingTemplate] = React.useState(false);

    const initialDepartmentIds = (!isSystemAdmin && userDepartmentId) ? [userDepartmentId] : [];

    const {
        viewMode,
        setViewMode,
        year,
        setYear,
        month,
        setMonth,
        departments,
        departmentIds,
        setDepartmentIds,
        search,
        setSearch,
        page,
        setPage,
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
    } = useSapAttendance(defaultYear, propDepartments, initialDepartmentIds, canEdit);

    const openCorrectiveModal = (employee) => {
        setSelectedEmployeeForCorrective(employee);
        setCorrectiveModalOpen(true);
    };

    const handleDirectDownloadTemplate = async () => {
        try {
            setDownloadingTemplate(true);
            const targetMonth = viewMode === 'monthlyFocus' ? month : 0;
            const params = { year, month: targetMonth };
            if (departmentIds.length > 0) {
                params.department_ids = departmentIds.join(',');
            }
            const res = await axios.get('/api/field-leadership/sap/attendance/template', {
                params,
                responseType: 'blob',
            });

            const monthSuffix = targetMonth > 0 ? `_Bulan_${targetMonth}` : '_FullYear';
            const filename = `Template_Roster_Kehadiran_SAP_${year}${monthSuffix}.xlsx`;

            const url = window.URL.createObjectURL(new Blob([res.data]));
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', filename);
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            console.error('Download error:', err);
            setError('Gagal mengunduh template Excel.');
        } finally {
            setDownloadingTemplate(false);
        }
    };

    return (
        <FieldLeadershipLayout>
            <Head title="Kehadiran & Roster SAP — Field Leadership" />

            {/* Standard Module Header */}
            <div style={{ marginBottom: '18px' }}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '12px' }}>
                    <div>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                            <Calendar size={18} style={{ color: 'var(--primary, #153B73)' }} />
                            <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary, #153B73)', margin: 0 }}>
                                Kehadiran & Roster SAP
                            </h1>
                        </div>
                        <p style={{ color: 'var(--text-secondary, #64748b)', fontSize: '11px', margin: 0 }}>
                            Matriks roster kerja site (Pola 5:2 & 8:2), pencatatan kehadiran (1), field break (FB), dan kalkulasi pengali bobot target K3.
                        </p>
                    </div>

                    {/* Notasi Legend */}
                    <div style={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: '6px',
                        backgroundColor: '#fff',
                        border: '1px solid #E7ECF3',
                        borderRadius: '8px',
                        padding: '6px 10px',
                        fontSize: '11px',
                        boxShadow: '0 1px 2px rgba(0,0,0,0.03)',
                    }}>
                        <span style={{ fontSize: '10px', fontWeight: 700, color: '#94a3b8', textTransform: 'uppercase', marginRight: '2px' }}>
                            Keterangan:
                        </span>
                        <span style={{
                            width: '20px',
                            height: '20px',
                            borderRadius: '4px',
                            backgroundColor: '#ffffff',
                            color: '#94a3b8',
                            border: '1px dashed #cbd5e1',
                            display: 'inline-flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            fontWeight: 800,
                            fontSize: '11px',
                        }}>
                            -
                        </span>
                        <span style={{ fontWeight: 600, color: '#334155', marginRight: '6px' }}>Kosong</span>

                        <span style={{
                            width: '20px',
                            height: '20px',
                            borderRadius: '4px',
                            backgroundColor: '#ecfdf5',
                            color: '#065f46',
                            border: '1px solid #a7f3d0',
                            display: 'inline-flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            fontWeight: 800,
                            fontSize: '10px',
                        }}>
                            1
                        </span>
                        <span style={{ fontWeight: 600, color: '#334155', marginRight: '6px' }}>Hadir</span>

                        <span style={{
                            padding: '0 4px',
                            height: '20px',
                            borderRadius: '4px',
                            backgroundColor: '#fef3c7',
                            color: '#92400e',
                            border: '1px solid #fde68a',
                            display: 'inline-flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            fontWeight: 800,
                            fontSize: '10px',
                        }}>
                            FB
                        </span>
                        <span style={{ fontWeight: 600, color: '#334155', marginRight: '6px' }}>Field Break</span>

                        <span style={{
                            width: '20px',
                            height: '20px',
                            borderRadius: '4px',
                            backgroundColor: '#ffe4e6',
                            color: '#9f1239',
                            border: '1px solid #fecdd3',
                            display: 'inline-flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            fontWeight: 800,
                            fontSize: '10px',
                        }}>
                            S
                        </span>
                        <span style={{ fontWeight: 600, color: '#334155', marginRight: '6px' }}>Sakit</span>

                        <span style={{
                            padding: '0 4px',
                            height: '20px',
                            borderRadius: '4px',
                            backgroundColor: '#e0f2fe',
                            color: '#075985',
                            border: '1px solid #bae6fd',
                            display: 'inline-flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            fontWeight: 800,
                            fontSize: '10px',
                        }}>
                            DL
                        </span>
                        <span style={{ fontWeight: 600, color: '#334155', marginRight: '6px' }}>Dinas</span>

                        <span style={{
                            padding: '0 4px',
                            height: '20px',
                            borderRadius: '4px',
                            backgroundColor: '#f1f5f9',
                            color: '#475569',
                            border: '1px solid #cbd5e1',
                            display: 'inline-flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            fontWeight: 700,
                            fontSize: '10px',
                        }}>
                            OFF
                        </span>
                        <span style={{ fontWeight: 600, color: '#334155' }}>Libur</span>
                    </div>
                </div>

                {/* Notifications */}
                {error && (
                    <div style={{
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        backgroundColor: '#fef2f2',
                        border: '1px solid #fecaca',
                        borderRadius: '6px',
                        padding: '8px 12px',
                        marginTop: '12px',
                        fontSize: '12px',
                        color: '#ef4444',
                    }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <AlertCircle size={14} />
                            <span>{error}</span>
                        </div>
                        <button
                            onClick={() => setError(null)}
                            style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#ef4444' }}
                        >
                            ✕
                        </button>
                    </div>
                )}

                {successMessage && (
                    <div style={{
                        display: 'flex',
                        alignItems: 'center',
                        backgroundColor: '#ecfdf5',
                        border: '1px solid #a7f3d0',
                        borderRadius: '6px',
                        padding: '8px 12px',
                        marginTop: '12px',
                        fontSize: '12px',
                        color: '#065f46',
                        gap: '6px',
                    }}>
                        <CheckCircle2 size={14} style={{ color: '#059669' }} />
                        <span>{successMessage}</span>
                    </div>
                )}
            </div>

            {/* Toolbar */}
            <div style={{
                backgroundColor: 'var(--card-bg, #fff)',
                border: '1px solid var(--border-color, #E7ECF3)',
                borderRadius: '8px',
                padding: '14px 18px',
                marginBottom: '16px',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
                display: 'flex',
                flexDirection: 'column',
                gap: '12px',
            }}>
                {/* Baris 1: Mode Switcher & Tombol Aksi Excel */}
                <div style={{
                    display: 'flex',
                    flexWrap: 'wrap',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    gap: '12px',
                }}>
                    {/* View Switcher */}
                    <ViewModeSwitcher viewMode={viewMode} onChangeViewMode={setViewMode} />

                    {/* Action Buttons */}
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        {/* Export Data Kehadiran SAP */}
                        <button
                            type="button"
                            onClick={handleDirectDownloadTemplate}
                            disabled={downloadingTemplate}
                            title="Export Rekap Roster & Kehadiran SAP ke Excel"
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                height: '34px',
                                padding: '0 12px',
                                borderRadius: '6px',
                                border: '1px solid #10b981',
                                backgroundColor: '#f0fdf4',
                                color: '#059669',
                                fontSize: '11px',
                                fontWeight: 700,
                                cursor: downloadingTemplate ? 'not-allowed' : 'pointer',
                            }}
                        >
                            {downloadingTemplate ? (
                                <Loader2 size={13} className="animate-spin" />
                            ) : (
                                <Download size={13} />
                            )}
                            <span>{downloadingTemplate ? 'Mengekspor...' : 'Export Excel'}</span>
                        </button>

                        {/* Import Excel (Hanya untuk yang memiliki hak edit/create) */}
                        {canEdit && (
                            <button
                                type="button"
                                onClick={() => setImportModalOpen(true)}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    height: '34px',
                                    padding: '0 12px',
                                    borderRadius: '6px',
                                    border: 'none',
                                    backgroundColor: '#153B73',
                                    color: '#ffffff',
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    cursor: 'pointer',
                                }}
                            >
                                <UploadCloud size={13} />
                                <span>Import Excel</span>
                            </button>
                        )}
                    </div>
                </div>

                {/* Baris 2: Filter Controls (Tahun, Bulan, Departemen, Cari Nama/NIK, Refresh) */}
                <div style={{
                    display: 'flex',
                    flexWrap: 'wrap',
                    alignItems: 'center',
                    gap: '10px',
                    paddingTop: '10px',
                    borderTop: '1px solid #f1f5f9',
                }}>
                    {/* Year Select */}
                    <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                        <span style={{ fontSize: '11px', fontWeight: 600, color: 'var(--text-secondary, #64748b)' }}>Tahun:</span>
                        <select
                            value={year}
                            onChange={(e) => {
                                setYear(Number(e.target.value));
                                setPage(1);
                            }}
                            style={{
                                height: '34px',
                                minWidth: '92px',
                                padding: '0 28px 0 12px',
                                fontSize: '12px',
                                fontWeight: 700,
                                borderRadius: '6px',
                                border: '1px solid var(--border-color, #cbd5e1)',
                                backgroundColor: '#fff',
                                color: 'var(--text-primary, #1E293B)',
                                outline: 'none',
                                cursor: 'pointer',
                            }}
                        >
                            {[2024, 2025, 2026, 2027].map((y) => (
                                <option key={y} value={y}>{y}</option>
                            ))}
                        </select>
                    </div>

                    {/* Month Select (if in Monthly Focus mode) */}
                    {viewMode === 'monthlyFocus' && (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <span style={{ fontSize: '11px', fontWeight: 600, color: 'var(--text-secondary, #64748b)' }}>Bulan:</span>
                            <select
                                value={month}
                                onChange={(e) => {
                                    setMonth(Number(e.target.value));
                                    setPage(1);
                                }}
                                style={{
                                    height: '34px',
                                    minWidth: '124px',
                                    padding: '0 28px 0 12px',
                                    fontSize: '12px',
                                    fontWeight: 700,
                                    borderRadius: '6px',
                                    border: '1px solid #93c5fd',
                                    backgroundColor: '#eff6ff',
                                    color: '#1e40af',
                                    outline: 'none',
                                    cursor: 'pointer',
                                }}
                            >
                                {MONTHS_LIST.map((m) => (
                                    <option key={m.num} value={m.num}>
                                        {m.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}

                    {/* Department Filter (Searchable & Multiple) */}
                    <div style={{ display: 'flex', alignItems: 'center', gap: '6px', minWidth: '200px', maxWidth: '280px', flex: '1 1 200px' }}>
                        <Building2 size={14} style={{ color: departmentIds.length > 0 ? 'var(--primary, #153B73)' : '#94a3b8', flexShrink: 0 }} />
                        <div style={{ flex: 1, minWidth: 0, position: 'relative' }}>
                            <SearchableSelect
                                options={departments}
                                value={departmentIds}
                                onChange={(ids) => {
                                    const nextIds = Array.isArray(ids) ? ids : (ids ? [ids] : []);
                                    setDepartmentIds(nextIds);
                                    setPage(1);
                                }}
                                placeholder="Semua Departemen"
                                isMulti={true}
                                portal={true}
                                selectedUnit="Departemen"
                                showBadges={false}
                                triggerStyle={{
                                    height: '34px',
                                    minHeight: '34px',
                                    borderRadius: '6px',
                                    border: departmentIds.length > 0 ? '1px solid var(--primary, #153B73)' : '1px solid var(--border-color, #cbd5e1)',
                                    fontSize: '12px',
                                    padding: departmentIds.length > 0 ? '0 26px 0 10px' : '0 10px',
                                    backgroundColor: departmentIds.length > 0 ? 'rgba(21, 59, 115, 0.03)' : '#fff',
                                    fontWeight: departmentIds.length > 0 ? 600 : 400,
                                }}
                            />
                            {departmentIds.length > 0 && (
                                <button
                                    type="button"
                                    onClick={(e) => {
                                        e.stopPropagation();
                                        setDepartmentIds([]);
                                        setPage(1);
                                    }}
                                    title="Reset filter departemen (Semua Departemen)"
                                    style={{
                                        position: 'absolute',
                                        right: '24px',
                                        top: '9px',
                                        border: 'none',
                                        background: 'transparent',
                                        cursor: 'pointer',
                                        color: '#94a3b8',
                                        padding: '2px',
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        zIndex: 5,
                                    }}
                                >
                                    <X size={12} />
                                </button>
                            )}
                        </div>
                    </div>

                    {/* Search Input */}
                    <div style={{ position: 'relative', flex: '1 1 200px', minWidth: '180px' }}>
                        <Search size={14} style={{ position: 'absolute', left: '10px', top: '10px', color: '#94a3b8' }} />
                        <input
                            value={search}
                            onChange={(e) => {
                                setSearch(e.target.value);
                                setPage(1);
                            }}
                            placeholder="Cari nama / NIK..."
                            style={{
                                width: '100%',
                                height: '34px',
                                borderRadius: '6px',
                                border: '1px solid var(--border-color, #cbd5e1)',
                                padding: '0 10px 0 30px',
                                fontSize: '12px',
                                color: 'var(--text-primary, #1E293B)',
                                backgroundColor: '#fff',
                                outline: 'none',
                                boxSizing: 'border-box',
                            }}
                        />
                    </div>

                    {/* Reload */}
                    <button
                        type="button"
                        onClick={fetchData}
                        disabled={loading}
                        title="Muat Ulang"
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            height: '34px',
                            padding: '0 12px',
                            borderRadius: '6px',
                            border: '1px solid var(--border-color, #cbd5e1)',
                            backgroundColor: '#fff',
                            color: 'var(--text-secondary, #64748b)',
                            fontSize: '11px',
                            fontWeight: 700,
                            cursor: loading ? 'not-allowed' : 'pointer',
                        }}
                    >
                        <RefreshCw size={13} className={loading ? 'animate-spin' : ''} />
                        <span>Refresh</span>
                    </button>
                </div>

                {/* Active Department Filter Badges */}
                {departmentIds.length > 0 && (
                    <div style={{
                        display: 'flex',
                        alignItems: 'center',
                        flexWrap: 'wrap',
                        gap: '6px',
                        paddingTop: '6px',
                        borderTop: '1px dashed #e2e8f0',
                        fontSize: '11px',
                    }}>
                        <span style={{ color: 'var(--text-secondary, #64748b)', fontWeight: 600 }}>
                            Filter Departemen ({departmentIds.length}):
                        </span>
                        {departments
                            .filter((d) => departmentIds.includes(d.id))
                            .map((d) => (
                                <span
                                    key={d.id}
                                    style={{
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        gap: '4px',
                                        backgroundColor: 'rgba(21, 59, 115, 0.08)',
                                        color: 'var(--primary, #153B73)',
                                        border: '1px solid rgba(21, 59, 115, 0.2)',
                                        borderRadius: '4px',
                                        padding: '2px 8px',
                                        fontWeight: 600,
                                        fontSize: '11px',
                                    }}
                                >
                                    {d.name}
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setDepartmentIds(departmentIds.filter((id) => id !== d.id));
                                            setPage(1);
                                        }}
                                        style={{
                                            border: 'none',
                                            background: 'transparent',
                                            cursor: 'pointer',
                                            color: 'var(--primary, #153B73)',
                                            padding: 0,
                                            display: 'inline-flex',
                                            alignItems: 'center',
                                        }}
                                    >
                                        <X size={11} />
                                    </button>
                                </span>
                            ))}
                        <button
                            type="button"
                            onClick={() => {
                                setDepartmentIds([]);
                                setPage(1);
                            }}
                            style={{
                                border: 'none',
                                background: 'transparent',
                                color: '#ef4444',
                                fontSize: '11px',
                                fontWeight: 700,
                                cursor: 'pointer',
                                textDecoration: 'underline',
                                padding: '2px 4px',
                            }}
                        >
                            Hapus Semua
                        </button>
                    </div>
                )}

                {/* Quick Jump Bar */}
                <div style={{ paddingTop: '8px', borderTop: '1px solid #f1f5f9' }}>
                    <MonthQuickJumpBar
                        activeMonth={month}
                        onJumpToMonth={jumpToMonth}
                    />
                </div>
            </div>

            {/* Tables depending on view mode */}
            {viewMode === 'monthlyFocus' && (
                <MonthlyFocusTable
                    year={year}
                    month={month}
                    daysCount={daysCount}
                    calendarDays={calendarDays}
                    rows={rows}
                    loading={loading}
                    canEdit={canEdit}
                    onCellClick={handleCellClick}
                    onPatternChange={handleRowPatternChange}
                    onOpenCorrective={openCorrectiveModal}
                />
            )}

            {viewMode === 'fullYear' && (
                <FullYearTable
                    year={year}
                    rows={rows}
                    transitionPrev={transitionPrev}
                    transitionNext={transitionNext}
                    loading={loading}
                    canEdit={canEdit}
                    onCellClick={handleCellClick}
                    onPatternChange={handleRowPatternChange}
                    onOpenCorrective={openCorrectiveModal}
                />
            )}

            {viewMode === 'annualSummary' && (
                <AnnualSummaryTable
                    rows={rows}
                    loading={loading}
                    onSelectMonth={(mNum) => {
                        setMonth(mNum);
                        setViewMode('monthlyFocus');
                    }}
                />
            )}

            {/* Pagination & Count Footer */}
            <div style={{
                display: 'flex',
                flexWrap: 'wrap',
                alignItems: 'center',
                justifyContent: 'space-between',
                gap: '12px',
                marginTop: '12px',
            }}>
                <div style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '6px',
                    fontSize: '11px',
                    color: 'var(--text-secondary, #64748b)',
                    fontWeight: 600,
                }}>
                    <Users size={14} style={{ color: '#94a3b8' }} />
                    <span>Total: <strong>{pagination.total || 0}</strong> personil</span>
                </div>

                <TablePagination
                    pagination={pagination}
                    onPageChange={setPage}
                />
            </div>

            {/* Modals */}
            <CorrectiveModal
                isOpen={correctiveModalOpen}
                onClose={() => {
                    setCorrectiveModalOpen(false);
                    setSelectedEmployeeForCorrective(null);
                }}
                onSave={handleSaveCorrective}
                employee={selectedEmployeeForCorrective}
                defaultDate={`${year}-${String(month).padStart(2, '0')}-01`}
                loading={actionLoading}
            />

            <AttendanceImportModal
                isOpen={importModalOpen}
                onClose={() => setImportModalOpen(false)}
                currentYear={year}
                currentMonth={viewMode === 'monthlyFocus' ? month : 0}
                onSuccess={() => {
                    fetchData();
                }}
            />
        </FieldLeadershipLayout>
    );
}

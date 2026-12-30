import React from 'react';
import { Head } from '@inertiajs/react';
import { Calendar } from 'lucide-react';
import FieldLeadershipLayout from '@FLS/Layouts/FieldLeadershipLayout';
import useSap from './Hooks/useSap';
import SapKpiCards from './Partials/SapKpiCards';
import SapFilterBar from './Partials/SapFilterBar';
import SapMatrixTable from './Partials/SapMatrixTable';
import SapEditTargetModal from './Partials/SapEditTargetModal';
import SapImportModal from './Partials/SapImportModal';

export default function SapIndex({
    departments = [],
    isSystemAdmin = true,
    userDepartmentId = null,
    defaultYear = new Date().getFullYear(),
}) {
    const initialDepartmentIds = (!isSystemAdmin && userDepartmentId) ? [userDepartmentId] : [];
    const {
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
    } = useSap(defaultYear, initialDepartmentIds);

    return (
        <FieldLeadershipLayout>
            <Head title="SAP Achievement — Field Leadership" />

            {/* Header Standard Module FieldLeadership */}
            <div style={{ marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                    <Calendar size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>
                        SAP Achievement
                    </h1>
                </div>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', margin: 0 }}>
                    Monitoring realisasi observasi K3 Field Leadership terhadap target tahunan dan bulanan per personel.
                </p>
            </div>

            {/* KPI Summary Cards */}
            <SapKpiCards kpiSummary={kpiSummary} year={year} />

            {/* Filter and Controls */}
            <SapFilterBar
                year={year}
                setYear={setYear}
                handleYearChange={handleYearChange}
                startWeek={startWeek}
                setStartWeek={setStartWeek}
                endWeek={endWeek}
                setEndWeek={setEndWeek}
                periodMode={periodMode}
                setPeriodMode={setPeriodMode}
                selectedMonth={selectedMonth}
                setSelectedMonth={setSelectedMonth}
                defaultYear={defaultYear}
                departments={departments}
                departmentIds={departmentIds}
                setDepartmentIds={setDepartmentIds}
                search={search}
                setSearch={setSearch}
                setPage={setPage}
                handleSearchSubmit={handleSearchSubmit}
                handleReset={handleReset}
                isMatrixView={isMatrixView}
                setIsMatrixView={setIsMatrixView}
                handleExport={handleExport}
                handleSync={handleSync}
                syncing={syncing}
                includeUnmapped={includeUnmapped}
                setIncludeUnmapped={setIncludeUnmapped}
            />

            {/* Matrix / Summary Table */}
            <SapMatrixTable
                data={data}
                loading={loading}
                activeMonthKeys={activeMonthKeys}
                page={page}
                limit={limit}
                pagination={pagination}
                onPageChange={(p) => setPage(p)}
                onLimitChange={(l) => {
                    setLimit(l);
                    setPage(1);
                }}
                isMatrixView={isMatrixView}
                onEditTarget={openEditTargetModal}
                year={year}
                startWeek={startWeek}
                endWeek={endWeek}
            />

            {/* Edit Target Modal */}
            <SapEditTargetModal
                selectedEmp={selectedEmp}
                onClose={() => setSelectedEmp(null)}
                year={year}
                annualTargetInput={annualTargetInput}
                setAnnualTargetInput={setAnnualTargetInput}
                submittingTarget={submittingTarget}
                handleSaveTarget={handleSaveTarget}
            />
        </FieldLeadershipLayout>
    );
}

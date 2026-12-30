import React from 'react';
import { Head } from '@inertiajs/react';
import {
    AlertCircle,
    ShieldCheck,
} from 'lucide-react';
import FieldLeadershipLayout from '@FLS/Layouts/FieldLeadershipLayout';
import useSapRealisasi from './Hooks/useSapRealisasi';
import RealisasiFilterBar from './Partials/RealisasiFilterBar';
import RealisasiTable from './Partials/RealisasiTable';
import RealisasiImportModal from './Partials/RealisasiImportModal';
import RealisasiDownloadModal from './Partials/RealisasiDownloadModal';

export default function SapRealisasiIndex({
    departments: propDepartments = [],
    isSystemAdmin = true,
    userDepartmentId = null,
    defaultYear,
}) {
    const initialDepartmentIds = (!isSystemAdmin && userDepartmentId) ? [userDepartmentId] : [];
    const {
        year,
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
        departmentId,
        setDepartmentId,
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
    } = useSapRealisasi({
        defaultYear,
        propDepartments,
        initialDepartmentIds,
    });

    return (
        <FieldLeadershipLayout>
            <Head title="Realisasi SAP - Akuntabilitas Keselamatan" />

            {/* Header Judul Halaman */}
            <div style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                marginBottom: '18px',
                flexWrap: 'wrap',
                gap: '12px',
            }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        <div style={{
                            width: '40px',
                            height: '40px',
                            borderRadius: '10px',
                            backgroundColor: 'rgba(21, 59, 115, 0.08)',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            color: 'var(--primary, #153B73)',
                        }}>
                            <ShieldCheck size={22} />
                        </div>
                        <div>
                            <h1 style={{
                                fontSize: '18px',
                                fontWeight: 800,
                                color: '#0f172a',
                                margin: 0,
                                lineHeight: '1.2',
                            }}>
                                Realisasi Program K3 (Safety Accountability Program)
                            </h1>
                            <p style={{
                                fontSize: '12px',
                                color: '#64748b',
                                margin: '3px 0 0 0',
                            }}>
                                Matriks realisasi bertingkat per personil sesuai target SAP. Karyawan tanpa target disembunyikan otomatis.
                            </p>
                        </div>
                    </div>
                </div>

                {/* Alert Error Box */}
                {error && (
                    <div style={{
                        padding: '12px 16px',
                        borderRadius: '8px',
                        backgroundColor: '#fef2f2',
                        border: '1px solid #fecaca',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        marginBottom: '16px',
                        gap: '12px',
                    }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '10px', color: '#b91c1c', fontSize: '13px' }}>
                            <AlertCircle size={18} style={{ flexShrink: 0 }} />
                            <span>{error}</span>
                        </div>
                        <button
                            onClick={() => setError(null)}
                            style={{
                                background: 'none',
                                border: 'none',
                                color: '#ef4444',
                                fontSize: '12px',
                                fontWeight: 600,
                                cursor: 'pointer',
                            }}
                        >
                            Tutup
                        </button>
                    </div>
                )}

                {/* Filter Bar */}
                <RealisasiFilterBar
                    year={year}
                    handleYearChange={handleYearChange}
                    periodMode={periodMode}
                    setPeriodMode={setPeriodMode}
                    selectedMonth={selectedMonth}
                    setSelectedMonth={setSelectedMonth}
                    startWeek={startWeek}
                    setStartWeek={setStartWeek}
                    endWeek={endWeek}
                    setEndWeek={setEndWeek}
                    departments={departments}
                    departmentIds={departmentIds}
                    setDepartmentIds={(ids) => { setDepartmentIds(ids); setPage(1); }}
                    departmentId={departmentId}
                    setDepartmentId={(d) => { setDepartmentId(d); setPage(1); }}
                    search={search}
                    setSearch={setSearch}
                    setPage={setPage}
                    handleReset={handleReset}
                    onOpenDownloadModal={() => setIsDownloadModalOpen(true)}
                    downloadingTemplate={downloadingTemplate}
                    handleExport={handleExport}
                    exporting={exporting}
                    onOpenImport={() => setIsImportOpen(true)}
                />

                {/* Matriks Realisasi Table dengan TanStack Table & Collapse Rows */}
                <RealisasiTable
                    data={rows}
                    loading={loading}
                    visibleWeeks={visibleWeeks}
                    page={page}
                    limit={limit}
                    pagination={pagination}
                    onPageChange={(p) => setPage(p)}
                    onLimitChange={(l) => { setLimit(l); setPage(1); }}
                    expandedRows={expandedRows}
                    toggleRowExpanded={toggleRowExpanded}
                    isCellLocked={isCellLocked}
                    getCellValue={getCellValue}
                    handleCellChange={handleCellChange}
                    handleCellBlur={handleCellBlur}
                    savingCell={savingCell}
                    savedCell={savedCell}
                    currentIsoWeek={currentIsoWeek}
                    currentYear={currentYear}
                    year={year}
                />

                {/* Modal Unduh Template Excel */}
                <RealisasiDownloadModal
                    isOpen={isDownloadModalOpen}
                    onClose={() => setIsDownloadModalOpen(false)}
                    availablePrograms={availablePrograms}
                    selectedProgram={selectedProgram}
                    year={year}
                    startWeek={startWeek}
                    endWeek={endWeek}
                    onDownload={handleDownloadTemplate}
                    downloading={downloadingTemplate}
                />

                {/* Modal Impor Excel */}
                <RealisasiImportModal
                    isOpen={isImportOpen}
                    onClose={() => setIsImportOpen(false)}
                    onSuccess={() => {
                        fetchMatrix();
                    }}
                    availablePrograms={availablePrograms}
                    selectedProgram={selectedProgram}
                    year={year}
                    startWeek={startWeek}
                    endWeek={endWeek}
                />
        </FieldLeadershipLayout>
    );
}

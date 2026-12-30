import React, { useState } from 'react';
import { Head } from '@inertiajs/react';
import PicaLayout from '../../Layouts/PicaLayout';
import useDashboard from './Hooks/useDashboard';

import PicaDashboardStickyFilterBar from './Partials/PicaDashboardStickyFilterBar';
import PicaDashboardCaptureModal from './Partials/PicaDashboardCaptureModal';
import SummaryCards from './Partials/SummaryCards';
import StatusDistributionCard from './Partials/StatusDistributionCard';
import MonthlyTrendCard from './Partials/MonthlyTrendCard';
import SubjectFindingsCard from './Partials/SubjectFindingsCard';
import Top10HorizontalStackedCard from './Partials/Top10HorizontalStackedCard';
import AgingCard from './Partials/AgingCard';
import SeverityCard from './Partials/SeverityCard';
import OverdueTableCard from './Partials/OverdueTableCard';

export default function DashboardIndex() {
    const [captureModalOpen, setCaptureModalOpen] = useState(false);

    const {
        summary,
        closureRate,
        statusDistribution,
        monthlyTrend,
        subjects,
        topCompanies,
        topDepartments,
        topLocations,
        aging,
        topOverdue,
        severity,
        departments,
        companies,
        loading,
        isMobile,
        preset,
        startDate,
        endDate,
        selectedDepartment,
        setSelectedDepartment,
        selectedCompany,
        setSelectedCompany,
        handleDateRangeChange,
        resetFilter,
        refresh,
    } = useDashboard();

    const dbTotal = summary ? (summary.total_open + summary.total_overdue + summary.total_closed) : 0;
    const effectiveSummary = {
        total: dbTotal,
        open: summary?.total_open ?? 0,
        overdue: summary?.total_overdue ?? 0,
        closed: summary?.total_closed ?? 0,
    };

    const effectiveClosureRate = closureRate ?? 0;

    return (
        <PicaLayout>
            <Head title="Dashboard PICA" />

            {/* Sticky Executive Filter Bar */}
            <PicaDashboardStickyFilterBar
                isMobile={isMobile}
                filterPreset={preset}
                setFilterPreset={(p) => handleDateRangeChange({ preset: p, startDate, endDate })}
                filterStartDate={startDate}
                setFilterStartDate={(s) => handleDateRangeChange({ preset, startDate: s, endDate })}
                filterEndDate={endDate}
                setFilterEndDate={(e) => handleDateRangeChange({ preset, startDate, endDate: e })}
                selectedDepartment={selectedDepartment}
                setSelectedDepartment={setSelectedDepartment}
                selectedCompany={selectedCompany}
                setSelectedCompany={setSelectedCompany}
                departments={departments}
                companies={companies}
                loading={loading}
                refresh={refresh}
                resetFilter={resetFilter}
                userCanCapture={true}
                onOpenCaptureModal={() => setCaptureModalOpen(true)}
            />

            {/* Kontainer Utama Dashboard PICA (untuk Capture Full View) */}
            <div id="pica-dashboard-content">
                {/* Row 1: 5 KPI Summary Cards */}
                <div id="card-pica-summary" style={{ marginBottom: '20px' }}>
                    <SummaryCards
                        summary={effectiveSummary}
                        closureRate={effectiveClosureRate}
                    />
                </div>

                {/* Row 2: Status Distribution (Left) | Monthly Trend (Center) | Subjects (Right) */}
                <div style={{
                    display: 'grid',
                    gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))',
                    gap: '16px',
                    marginBottom: '20px',
                }}>
                    <div id="card-pica-status-dist">
                        <StatusDistributionCard
                            data={statusDistribution}
                            totalCount={effectiveSummary.total}
                            companyList={companies}
                            selectedCompany={selectedCompany}
                            onCompanyChange={setSelectedCompany}
                        />
                    </div>
                    <div id="card-pica-monthly-trend">
                        <MonthlyTrendCard
                            data={monthlyTrend}
                        />
                    </div>
                    <div id="card-pica-subjects">
                        <SubjectFindingsCard
                            subjects={subjects}
                        />
                    </div>
                </div>

                {/* Row 3: Top 10 Perusahaan | Top 10 Departemen | Top 10 Lokasi */}
                <div style={{
                    display: 'grid',
                    gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))',
                    gap: '16px',
                    marginBottom: '20px',
                }}>
                    <div id="card-pica-top-companies">
                        <Top10HorizontalStackedCard
                            title="Top 10 Perusahaan (Berdasarkan Jumlah Temuan)"
                            items={topCompanies}
                        />
                    </div>
                    <div id="card-pica-top-departments">
                        <Top10HorizontalStackedCard
                            title="Top 10 Departemen"
                            items={topDepartments}
                        />
                    </div>
                    <div id="card-pica-top-locations">
                        <Top10HorizontalStackedCard
                            title="Top 10 Lokasi"
                            items={topLocations}
                        />
                    </div>
                </div>

                {/* Row 4: Aging | Severity | Top 5 Overdue Table */}
                <div style={{
                    display: 'grid',
                    gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))',
                    gap: '16px',
                    marginBottom: '24px',
                }}>
                    <div id="card-pica-aging">
                        <AgingCard
                            aging={aging}
                        />
                    </div>
                    <div id="card-pica-severity">
                        <SeverityCard
                            severity={severity}
                            totalCount={effectiveSummary.total}
                        />
                    </div>
                    <div id="card-pica-top-overdue">
                        <OverdueTableCard
                            items={topOverdue}
                        />
                    </div>
                </div>
            </div>

            {/* Modal Dialog Capture JPG Dashboard */}
            <PicaDashboardCaptureModal
                isOpen={captureModalOpen}
                onClose={() => setCaptureModalOpen(false)}
            />
        </PicaLayout>
    );
}

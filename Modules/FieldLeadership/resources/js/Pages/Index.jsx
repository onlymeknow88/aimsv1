import React, { useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import FieldLeadershipLayout from '@FLS/Layouts/FieldLeadershipLayout';
import DashboardCaptureModal from './Partials/DashboardCaptureModal';
import { captureElementAsJpg, formatCaptureFileName } from '../Utils/dashboardCaptureHelper';

import useDashboardOverview, { formatNumber } from './Hooks/useDashboardOverview';
import DashboardStickyFilterBar from './Partials/DashboardStickyFilterBar';
import DashboardKpiCards from './Partials/DashboardKpiCards';
import DashboardChartsGrid from './Partials/DashboardChartsGrid';
import DashboardTopRankings from './Partials/DashboardTopRankings';
import DashboardKtaTtaCharts from './Partials/DashboardKtaTtaCharts';

import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    PointElement,
    LineElement,
    ArcElement,
    Title,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';

ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
    PointElement,
    LineElement,
    ArcElement,
    Title,
    Tooltip,
    Legend,
    Filler
);

export default function Index({ stats: serverStats = {}, isSystemAdmin: propIsSystemAdmin, canCapture: propCanCapture }) {
    const { props: pageProps } = usePage();
    const isSystemAdmin = propIsSystemAdmin ?? pageProps?.isSystemAdmin ?? pageProps?.canCapture ?? false;
    const userCanCapture = Boolean(isSystemAdmin || propCanCapture);

    const [captureModalOpen, setCaptureModalOpen] = useState(false);

    const {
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
    } = useDashboardOverview(serverStats);

    const handleQuickCapture = async (elementId, title) => {
        if (!userCanCapture) return;
        try {
            await captureElementAsJpg(elementId, formatCaptureFileName(title));
        } catch (err) {
            console.error('Gagal capture JPG:', err);
            alert('Gagal mengambil gambar: ' + (err?.message || 'Terjadi kesalahan'));
        }
    };

    const getCaptureHandler = (elementId, title) => {
        return userCanCapture ? () => handleQuickCapture(elementId, title) : undefined;
    };

    return (
        <FieldLeadershipLayout>
            <Head title="Field Leadership Dashboard" />

            <div id="fls-dashboard-container">
                {/* ── Sticky Header & Filter Bar ──────────────────────────── */}
                <DashboardStickyFilterBar
                    isMobile={isMobile}
                    filterPreset={filterPreset}
                    setFilterPreset={setFilterPreset}
                    filterStartDate={filterStartDate}
                    setFilterStartDate={setFilterStartDate}
                    filterEndDate={filterEndDate}
                    setFilterEndDate={setFilterEndDate}
                    selectedDepartment={selectedDepartment}
                    setSelectedDepartment={setSelectedDepartment}
                    selectedCompany={selectedCompany}
                    setSelectedCompany={setSelectedCompany}
                    departments={overview.departments || []}
                    companies={overview.companies || []}
                    loading={loading}
                    fetchOverview={fetchOverview}
                    resetFilter={resetFilter}
                    userCanCapture={userCanCapture}
                    onOpenCaptureModal={() => setCaptureModalOpen(true)}
                />

                {/* ── Kontainer Utama Dashboard yang Dapat Di-Capture Utuh ──── */}
                <div id="fls-dashboard-content">
                    {/* ── KPI Metrik Cards ─────────────────────────────────────── */}
                    <DashboardKpiCards
                        kpi={overview.kpi || {}}
                        formatNumber={formatNumber}
                        isMobile={isMobile}
                    />

                    {/* ── Grafik Distribusi & Tren Bulanan ─────────────────────── */}
                    <DashboardChartsGrid
                        isMobile={isMobile}
                        overview={overview}
                        kpi={overview.kpi || {}}
                        formatNumber={formatNumber}
                        activityDistData={activityDistData}
                        findingsStatusData={findingsStatusData}
                        trendChartData={trendChartData}
                        doughnutOptions={doughnutOptions}
                        comboOptions={comboOptions}
                        getCaptureHandler={getCaptureHandler}
                    />

                    {/* ── Peringkat Top 10 Perusahaan, Lokasi & Departemen ──────── */}
                    <DashboardTopRankings
                        isMobile={isMobile}
                        companyTab={companyTab}
                        setCompanyTab={setCompanyTab}
                        filteredCompanies={filteredCompanies}
                        locationTab={locationTab}
                        setLocationTab={setLocationTab}
                        filteredLocations={filteredLocations}
                        departmentTab={departmentTab}
                        setDepartmentTab={setDepartmentTab}
                        filteredDepartments={filteredDepartments}
                        personnelTab={personnelTab}
                        setPersonnelTab={setPersonnelTab}
                        filteredPersonnel={filteredPersonnel}
                        riskTab={riskTab}
                        setRiskTab={setRiskTab}
                        riskLevelsData={riskLevelsData}
                        riskBarOptions={riskBarOptions}
                        formatNumber={formatNumber}
                        getCaptureHandler={getCaptureHandler}
                    />

                    {/* ── Top 10 Jenis KTA & Top 10 Jenis TTA (Paling Bawah) ─────── */}
                    <DashboardKtaTtaCharts
                        isMobile={isMobile}
                        overview={overview}
                        topKtaData={topKtaData}
                        topTtaData={topTtaData}
                        horizontalBarOptions={horizontalBarOptions}
                        getCaptureHandler={getCaptureHandler}
                    />
                </div>
            </div>

            {/* Modal Dialog Capture JPG Dashboard */}
            {userCanCapture && (
                <DashboardCaptureModal
                    isOpen={captureModalOpen}
                    onClose={() => setCaptureModalOpen(false)}
                />
            )}
        </FieldLeadershipLayout>
    );
}

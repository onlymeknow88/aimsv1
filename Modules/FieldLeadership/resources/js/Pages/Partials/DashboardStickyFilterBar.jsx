import React from 'react';
import DateRangeFilter, { getPresetRange } from '@/Components/DateRangeFilter';
import { Camera, RefreshCw } from 'lucide-react';

export default function DashboardStickyFilterBar({
    isMobile,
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
    departments = [],
    companies = [],
    loading,
    fetchOverview,
    resetFilter,
    userCanCapture,
    onOpenCaptureModal,
}) {
    const isFiltered = filterPreset !== '1month' || Boolean(selectedDepartment) || Boolean(selectedCompany);

    return (
        <div
            style={{
                position: 'sticky',
                top: '60px',
                zIndex: 40,
                backgroundColor: 'var(--card-bg, #ffffff)',
                marginTop: isMobile ? '-16px' : '-24px',
                marginLeft: isMobile ? '-16px' : '-24px',
                marginRight: isMobile ? '-16px' : '-24px',
                paddingLeft: isMobile ? '16px' : '24px',
                paddingRight: isMobile ? '16px' : '24px',
                paddingTop: '14px',
                paddingBottom: '14px',
                borderBottom: '1px solid var(--border-color, #e2e8f0)',
                boxShadow: '0 1px 3px rgba(0, 0, 0, 0.03)',
                marginBottom: '24px',
                display: 'flex',
                flexDirection: isMobile ? 'column' : 'row',
                justifyContent: 'space-between',
                alignItems: isMobile ? 'flex-start' : 'center',
                gap: '12px',
            }}
        >
            {/* Header info */}
            <div>
                <h1
                    style={{
                        fontSize: '18px',
                        fontWeight: 800,
                        color: 'var(--primary, #153B73)',
                        margin: 0,
                        letterSpacing: '-0.3px',
                        whiteSpace: 'nowrap',
                    }}
                >
                    Field Leadership
                </h1>
                <p
                    style={{
                        color: 'var(--text-secondary, #64748b)',
                        fontSize: '11px',
                        marginTop: '2px',
                        margin: 0,
                    }}
                >
                    Dashboard eksekutif kinerja observasi lapangan, kepemimpinan keselamatan, dan mitigasi temuan KTA/TTA.
                </p>
            </div>

            {/* Filter controls */}
            <div
                style={{
                    display: 'flex',
                    flexWrap: 'wrap',
                    alignItems: 'center',
                    gap: '8px',
                    flexShrink: 0,
                }}
            >
                <DateRangeFilter
                    preset={filterPreset}
                    startDate={filterStartDate}
                    endDate={filterEndDate}
                    onChange={({ preset, startDate, endDate }) => {
                        setFilterPreset(preset);
                        setFilterStartDate(startDate);
                        setFilterEndDate(endDate);
                    }}
                />

                {/* Filter Department */}
                <select
                    value={selectedDepartment}
                    onChange={(e) => setSelectedDepartment(e.target.value)}
                    style={{
                        height: '36px',
                        padding: '0 8px',
                        borderRadius: '6px',
                        border: '1px solid var(--border-color, #cbd5e1)',
                        backgroundColor: 'var(--card-bg, #ffffff)',
                        color: 'var(--text-primary, #0f172a)',
                        fontSize: '12px',
                        fontWeight: 600,
                        outline: 'none',
                        cursor: 'pointer',
                        maxWidth: '160px',
                    }}
                    title="Filter Berdasarkan Department"
                >
                    <option value="">Semua Department</option>
                    {departments.map((d) => (
                        <option key={d.id} value={d.id}>
                            {d.name}
                        </option>
                    ))}
                </select>

                {/* Filter Perusahaan */}
                <select
                    value={selectedCompany}
                    onChange={(e) => setSelectedCompany(e.target.value)}
                    style={{
                        height: '36px',
                        padding: '0 8px',
                        borderRadius: '6px',
                        border: '1px solid var(--border-color, #cbd5e1)',
                        backgroundColor: 'var(--card-bg, #ffffff)',
                        color: 'var(--text-primary, #0f172a)',
                        fontSize: '12px',
                        fontWeight: 600,
                        outline: 'none',
                        cursor: 'pointer',
                        maxWidth: '160px',
                    }}
                    title="Filter Berdasarkan Perusahaan"
                >
                    <option value="">Semua Perusahaan</option>
                    {companies.map((c) => (
                        <option key={c.id} value={c.id}>
                            {c.company_name}
                        </option>
                    ))}
                </select>

                {/* Reset Button */}
                {isFiltered && (
                    <button
                        type="button"
                        onClick={resetFilter}
                        style={{
                            height: '36px',
                            padding: '0 10px',
                            borderRadius: '6px',
                            border: '1px solid #fecaca',
                            backgroundColor: '#fee2e2',
                            color: '#991b1b',
                            fontSize: '12px',
                            fontWeight: 600,
                            cursor: 'pointer',
                        }}
                    >
                        Reset
                    </button>
                )}

                {/* Refresh Button */}
                <button
                    type="button"
                    onClick={fetchOverview}
                    disabled={loading}
                    style={{
                        height: '36px',
                        backgroundColor: 'var(--card-bg, #ffffff)',
                        color: 'var(--text-secondary, #64748b)',
                        border: '1px solid var(--border-color, #cbd5e1)',
                        borderRadius: '6px',
                        padding: '0 10px',
                        display: 'inline-flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        cursor: 'pointer',
                    }}
                    title="Segarkan Data"
                >
                    <RefreshCw size={14} className={loading ? 'animate-spin' : ''} />
                </button>

                {/* Capture JPG Button - Khusus role System Admin */}
                {userCanCapture && (
                    <button
                        type="button"
                        onClick={onOpenCaptureModal}
                        title="Capture grafik atau seluruh dashboard ke format JPG"
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            backgroundColor: '#ffffff',
                            color: 'var(--primary, #153B73)',
                            border: '1.5px solid var(--primary, #153B73)',
                            borderRadius: '6px',
                            padding: '0 12px',
                            height: '36px',
                            fontSize: '12px',
                            fontWeight: 700,
                            cursor: 'pointer',
                            boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
                            whiteSpace: 'nowrap',
                            flexShrink: 0,
                            transition: 'all 0.15s ease',
                        }}
                    >
                        <Camera size={13} />
                        <span>Capture JPG</span>
                    </button>
                )}
            </div>
        </div>
    );
}

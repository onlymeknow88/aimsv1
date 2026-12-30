import React from 'react';
import { Bar } from 'react-chartjs-2';
import DashboardCard from './DashboardCard';
import { THEME } from '../Hooks/useDashboardOverview';

export default function DashboardTopRankings({
    isMobile,
    companyTab,
    setCompanyTab,
    filteredCompanies = [],
    locationTab,
    setLocationTab,
    filteredLocations = [],
    departmentTab,
    setDepartmentTab,
    filteredDepartments = [],
    personnelTab,
    setPersonnelTab,
    filteredPersonnel = [],
    riskTab,
    setRiskTab,
    riskLevelsData,
    riskBarOptions,
    formatNumber,
    getCaptureHandler,
}) {
    const tabButtons = (currentTab, setTab) => (
        <div
            style={{
                display: 'flex',
                gap: '2px',
                backgroundColor: 'var(--border-color, #E2E8F0)',
                padding: '2px',
                borderRadius: '6px',
            }}
        >
            {['semua', 'pto', 'ttt', 'hr'].map((tab) => (
                <button
                    key={tab}
                    type="button"
                    onClick={() => setTab(tab)}
                    style={{
                        border: 'none',
                        borderRadius: '4px',
                        padding: '3px 8px',
                        fontSize: '10px',
                        fontWeight: 700,
                        textTransform: 'uppercase',
                        cursor: 'pointer',
                        backgroundColor: currentTab === tab ? '#ffffff' : 'transparent',
                        color: currentTab === tab ? 'var(--primary, #153B73)' : 'var(--text-secondary, #64748b)',
                        boxShadow: currentTab === tab ? '0 1px 2px rgba(0,0,0,0.06)' : 'none',
                        transition: 'all 0.15s ease',
                    }}
                >
                    {tab}
                </button>
            ))}
        </div>
    );

    return (
        <>
            {/* ── ROW 3: TOP 10 PERUSAHAAN, LOKASI & DEPARTEMEN ──────────── */}
            <div
                style={{
                    display: 'grid',
                    gridTemplateColumns: isMobile ? '1fr' : '1fr 1fr 1fr',
                    gap: '16px',
                    marginBottom: '24px',
                }}
            >
                {/* Top 10 Perusahaan */}
                <DashboardCard
                    id="card-top-companies"
                    title="Top 10 Perusahaan"
                    subtitle={
                        companyTab === 'semua'
                            ? 'Volume observasi lapangan per perusahaan'
                            : `Peringkat observasi ${companyTab.toUpperCase()} per perusahaan`
                    }
                    onCapture={getCaptureHandler('card-top-companies', 'Top 10 Perusahaan')}
                    rightElement={tabButtons(companyTab, setCompanyTab)}
                >
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '11px', maxHeight: '380px', overflowY: 'auto', paddingRight: '4px' }}>
                        {companyTab === 'semua' && filteredCompanies.length > 0 && (
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '9px', color: 'var(--text-secondary, #64748b)', paddingBottom: '2px' }}>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '3px' }}>
                                    <span style={{ width: '7px', height: '7px', backgroundColor: THEME.blue, borderRadius: '2px' }} />
                                    <span>PTO</span>
                                </div>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '3px' }}>
                                    <span style={{ width: '7px', height: '7px', backgroundColor: THEME.amber, borderRadius: '2px' }} />
                                    <span>TTT</span>
                                </div>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '3px' }}>
                                    <span style={{ width: '7px', height: '7px', backgroundColor: THEME.purple, borderRadius: '2px' }} />
                                    <span>HR</span>
                                </div>
                            </div>
                        )}
                        {filteredCompanies.length === 0 ? (
                            <div style={{ height: '180px', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>
                                Tidak ada data observasi perusahaan
                            </div>
                        ) : (
                            filteredCompanies.slice(0, 10).map((comp, idx) => {
                                const isAll = companyTab === 'semua';
                                const total = comp.total || ((comp.pto || 0) + (comp.ttt || 0) + (comp.hr || 0)) || 1;
                                const tabVal = isAll ? comp.total : comp[companyTab] || 0;
                                const maxTabVal = isAll ? filteredCompanies[0]?.total || 1 : filteredCompanies[0]?.[companyTab] || 1;
                                const singlePct = maxTabVal > 0 ? Math.min(100, Math.round((tabVal / maxTabVal) * 100)) : 0;

                                const ptoWidth = Math.round(((comp.pto || 0) / total) * 100);
                                const tttWidth = Math.round(((comp.ttt || 0) / total) * 100);
                                const hrWidth = Math.max(0, 100 - ptoWidth - tttWidth);
                                const tabColor = companyTab === 'pto' ? THEME.blue : companyTab === 'ttt' ? THEME.amber : THEME.purple;

                                return (
                                    <div key={idx} style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '11px' }}>
                                            <span style={{ color: 'var(--text-primary, #0f172a)', fontWeight: 600, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', maxWidth: '75%' }} title={comp.name}>
                                                {idx + 1}. {comp.name}
                                            </span>
                                            <span style={{ color: isAll ? 'var(--primary, #153B73)' : tabColor, fontWeight: 800 }}>
                                                {formatNumber(tabVal)}
                                                {!isAll && (
                                                    <span style={{ fontSize: '10px', color: '#94a3b8', fontWeight: 500, marginLeft: '3px' }}>
                                                        / {comp.total}
                                                    </span>
                                                )}
                                            </span>
                                        </div>
                                        {isAll ? (
                                            <div style={{ width: '100%', height: '7px', borderRadius: '4px', backgroundColor: '#f1f5f9', display: 'flex', overflow: 'hidden' }}>
                                                <div style={{ width: `${ptoWidth}%`, backgroundColor: THEME.blue }} title={`PTO: ${comp.pto || 0}`} />
                                                <div style={{ width: `${tttWidth}%`, backgroundColor: THEME.amber }} title={`TTT: ${comp.ttt || 0}`} />
                                                <div style={{ width: `${hrWidth}%`, backgroundColor: THEME.purple }} title={`HR: ${comp.hr || 0}`} />
                                            </div>
                                        ) : (
                                            <div style={{ width: '100%', height: '7px', borderRadius: '4px', backgroundColor: '#f1f5f9', overflow: 'hidden' }}>
                                                <div
                                                    style={{
                                                        width: `${singlePct}%`,
                                                        height: '100%',
                                                        backgroundColor: tabColor,
                                                        borderRadius: '4px',
                                                        transition: 'width 0.3s ease',
                                                    }}
                                                    title={`${companyTab.toUpperCase()}: ${tabVal}`}
                                                />
                                            </div>
                                        )}
                                    </div>
                                );
                            })
                        )}
                    </div>
                </DashboardCard>

                {/* Top 10 Lokasi Temuan */}
                <DashboardCard
                    id="card-top-locations"
                    title="Top 10 Lokasi Temuan"
                    subtitle={
                        locationTab === 'semua'
                            ? 'Area dengan akumulasi observasi terbanyak'
                            : `Peringkat observasi ${locationTab.toUpperCase()} per lokasi`
                    }
                    onCapture={getCaptureHandler('card-top-locations', 'Top 10 Lokasi Temuan')}
                    rightElement={tabButtons(locationTab, setLocationTab)}
                >
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '11px', maxHeight: '380px', overflowY: 'auto', paddingRight: '4px' }}>
                        {locationTab === 'semua' && filteredLocations.length > 0 && (
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '9px', color: 'var(--text-secondary, #64748b)', paddingBottom: '2px' }}>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '3px' }}>
                                    <span style={{ width: '7px', height: '7px', backgroundColor: THEME.blue, borderRadius: '2px' }} />
                                    <span>PTO</span>
                                </div>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '3px' }}>
                                    <span style={{ width: '7px', height: '7px', backgroundColor: THEME.amber, borderRadius: '2px' }} />
                                    <span>TTT</span>
                                </div>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '3px' }}>
                                    <span style={{ width: '7px', height: '7px', backgroundColor: THEME.purple, borderRadius: '2px' }} />
                                    <span>HR</span>
                                </div>
                            </div>
                        )}
                        {filteredLocations.length === 0 ? (
                            <div style={{ height: '180px', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>
                                Tidak ada data observasi lokasi
                            </div>
                        ) : (
                            filteredLocations.slice(0, 10).map((loc, idx) => {
                                const isAll = locationTab === 'semua';
                                const total = loc.total || ((loc.pto || 0) + (loc.ttt || 0) + (loc.hr || 0)) || 1;
                                const tabVal = isAll ? loc.total : loc[locationTab] || 0;
                                const maxTabVal = isAll ? filteredLocations[0]?.total || 1 : filteredLocations[0]?.[locationTab] || 1;
                                const singlePct = maxTabVal > 0 ? Math.min(100, Math.round((tabVal / maxTabVal) * 100)) : 0;

                                const ptoWidth = Math.round(((loc.pto || 0) / total) * 100);
                                const tttWidth = Math.round(((loc.ttt || 0) / total) * 100);
                                const hrWidth = Math.max(0, 100 - ptoWidth - tttWidth);
                                const tabColor = locationTab === 'pto' ? THEME.blue : locationTab === 'ttt' ? THEME.amber : THEME.purple;

                                return (
                                    <div key={idx} style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '11px' }}>
                                            <span style={{ color: 'var(--text-primary, #0f172a)', fontWeight: 600, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', maxWidth: '75%' }} title={loc.name}>
                                                {idx + 1}. {loc.name}
                                            </span>
                                            <span style={{ color: isAll ? 'var(--primary, #153B73)' : tabColor, fontWeight: 800 }}>
                                                {formatNumber(tabVal)}
                                                {!isAll && (
                                                    <span style={{ fontSize: '10px', color: '#94a3b8', fontWeight: 500, marginLeft: '3px' }}>
                                                        / {loc.total}
                                                    </span>
                                                )}
                                            </span>
                                        </div>
                                        {isAll ? (
                                            <div style={{ width: '100%', height: '7px', borderRadius: '4px', backgroundColor: '#f1f5f9', display: 'flex', overflow: 'hidden' }}>
                                                <div style={{ width: `${ptoWidth}%`, backgroundColor: THEME.blue }} title={`PTO: ${loc.pto || 0}`} />
                                                <div style={{ width: `${tttWidth}%`, backgroundColor: THEME.amber }} title={`TTT: ${loc.ttt || 0}`} />
                                                <div style={{ width: `${hrWidth}%`, backgroundColor: THEME.purple }} title={`HR: ${loc.hr || 0}`} />
                                            </div>
                                        ) : (
                                            <div style={{ width: '100%', height: '7px', borderRadius: '4px', backgroundColor: '#f1f5f9', overflow: 'hidden' }}>
                                                <div
                                                    style={{
                                                        width: `${singlePct}%`,
                                                        height: '100%',
                                                        backgroundColor: tabColor,
                                                        borderRadius: '4px',
                                                        transition: 'width 0.3s ease',
                                                    }}
                                                    title={`${locationTab.toUpperCase()}: ${tabVal}`}
                                                />
                                            </div>
                                        )}
                                    </div>
                                );
                            })
                        )}
                    </div>
                </DashboardCard>

                {/* Top 10 Departemen */}
                <DashboardCard
                    id="card-top-departments"
                    title="Top 10 Departemen"
                    subtitle={
                        departmentTab === 'semua'
                            ? 'Volume observasi lapangan per departemen'
                            : `Peringkat observasi ${departmentTab.toUpperCase()} per departemen`
                    }
                    onCapture={getCaptureHandler('card-top-departments', 'Top 10 Departemen')}
                    rightElement={tabButtons(departmentTab, setDepartmentTab)}
                >
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '11px', maxHeight: '380px', overflowY: 'auto', paddingRight: '4px' }}>
                        {departmentTab === 'semua' && filteredDepartments.length > 0 && (
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '9px', color: 'var(--text-secondary, #64748b)', paddingBottom: '2px' }}>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '3px' }}>
                                    <span style={{ width: '7px', height: '7px', backgroundColor: THEME.blue, borderRadius: '2px' }} />
                                    <span>PTO</span>
                                </div>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '3px' }}>
                                    <span style={{ width: '7px', height: '7px', backgroundColor: THEME.amber, borderRadius: '2px' }} />
                                    <span>TTT</span>
                                </div>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '3px' }}>
                                    <span style={{ width: '7px', height: '7px', backgroundColor: THEME.purple, borderRadius: '2px' }} />
                                    <span>HR</span>
                                </div>
                            </div>
                        )}
                        {filteredDepartments.length === 0 ? (
                            <div style={{ height: '180px', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: '12px' }}>
                                Tidak ada data observasi departemen
                            </div>
                        ) : (
                            filteredDepartments.slice(0, 10).map((dept, idx) => {
                                const isAll = departmentTab === 'semua';
                                const total = dept.total || ((dept.pto || 0) + (dept.ttt || 0) + (dept.hr || 0)) || 1;
                                const tabVal = isAll ? dept.total : dept[departmentTab] || 0;
                                const maxTabVal = isAll ? filteredDepartments[0]?.total || 1 : filteredDepartments[0]?.[departmentTab] || 1;
                                const singlePct = maxTabVal > 0 ? Math.min(100, Math.round((tabVal / maxTabVal) * 100)) : 0;

                                const ptoWidth = Math.round(((dept.pto || 0) / total) * 100);
                                const tttWidth = Math.round(((dept.ttt || 0) / total) * 100);
                                const hrWidth = Math.max(0, 100 - ptoWidth - tttWidth);
                                const tabColor = departmentTab === 'pto' ? THEME.blue : departmentTab === 'ttt' ? THEME.amber : THEME.purple;

                                return (
                                    <div key={idx} style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '11px' }}>
                                            <span style={{ color: 'var(--text-primary, #0f172a)', fontWeight: 600, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', maxWidth: '75%' }} title={dept.name}>
                                                {idx + 1}. {dept.name}
                                            </span>
                                            <span style={{ color: isAll ? 'var(--primary, #153B73)' : tabColor, fontWeight: 800 }}>
                                                {formatNumber(tabVal)}
                                                {!isAll && (
                                                    <span style={{ fontSize: '10px', color: '#94a3b8', fontWeight: 500, marginLeft: '3px' }}>
                                                        / {dept.total}
                                                    </span>
                                                )}
                                            </span>
                                        </div>
                                        {isAll ? (
                                            <div style={{ width: '100%', height: '7px', borderRadius: '4px', backgroundColor: '#f1f5f9', display: 'flex', overflow: 'hidden' }}>
                                                <div style={{ width: `${ptoWidth}%`, backgroundColor: THEME.blue }} title={`PTO: ${dept.pto || 0}`} />
                                                <div style={{ width: `${tttWidth}%`, backgroundColor: THEME.amber }} title={`TTT: ${dept.ttt || 0}`} />
                                                <div style={{ width: `${hrWidth}%`, backgroundColor: THEME.purple }} title={`HR: ${dept.hr || 0}`} />
                                            </div>
                                        ) : (
                                            <div style={{ width: '100%', height: '7px', borderRadius: '4px', backgroundColor: '#f1f5f9', overflow: 'hidden' }}>
                                                <div
                                                    style={{
                                                        width: `${singlePct}%`,
                                                        height: '100%',
                                                        backgroundColor: tabColor,
                                                        borderRadius: '4px',
                                                        transition: 'width 0.3s ease',
                                                    }}
                                                    title={`${departmentTab.toUpperCase()}: ${tabVal}`}
                                                />
                                            </div>
                                        )}
                                    </div>
                                );
                            })
                        )}
                    </div>
                </DashboardCard>
            </div>

            {/* ── ROW 4: TOP 10 PERSONEL & TINGKAT RISIKO ───────────────── */}
            <div
                style={{
                    display: 'grid',
                    gridTemplateColumns: isMobile ? '1fr' : '1.3fr 1fr',
                    gap: '16px',
                    marginBottom: '24px',
                }}
            >
                {/* Top 10 Personel */}
                <DashboardCard
                    id="card-top-personnel"
                    title="Top 10 Personel"
                    subtitle="Pelapor & observer lapangan paling aktif"
                    onCapture={getCaptureHandler('card-top-personnel', 'Top 10 Personel')}
                    rightElement={tabButtons(personnelTab, setPersonnelTab)}
                    noPadding
                >
                    <div style={{ overflow: 'auto', maxHeight: '220px' }}>
                        <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px', textAlign: 'left' }}>
                            <thead style={{ position: 'sticky', top: 0, zIndex: 1 }}>
                                <tr style={{ borderBottom: '1px solid var(--border-color, #e2e8f0)', backgroundColor: '#f8fafc', color: 'var(--text-secondary, #64748b)', fontSize: '10px', textTransform: 'uppercase' }}>
                                    <th style={{ padding: '8px 12px', width: '32px' }}>#</th>
                                    <th style={{ padding: '8px 12px' }}>Nama Personel</th>
                                    <th style={{ padding: '8px 12px' }}>Departemen</th>
                                    <th style={{ padding: '8px 12px', textAlign: 'right' }}>
                                        {personnelTab === 'semua' ? 'Total' : personnelTab.toUpperCase()}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {filteredPersonnel.length === 0 ? (
                                    <tr>
                                        <td colSpan="4" style={{ textAlign: 'center', padding: '36px', color: '#94a3b8' }}>
                                            Tidak ada data personel
                                        </td>
                                    </tr>
                                ) : (
                                    filteredPersonnel.slice(0, 10).map((p, idx) => (
                                        <tr key={idx} style={{ borderBottom: '1px solid #f1f5f9' }}>
                                            <td style={{ padding: '8px 12px', color: 'var(--text-secondary, #64748b)', fontWeight: 600 }}>
                                                {idx + 1}
                                            </td>
                                            <td style={{ padding: '8px 12px', color: 'var(--text-primary, #0f172a)', fontWeight: 600 }}>
                                                {p.name}
                                            </td>
                                            <td style={{ padding: '8px 12px', color: 'var(--text-secondary, #64748b)' }}>
                                                {p.department || '—'}
                                            </td>
                                            <td style={{ padding: '8px 12px', textAlign: 'right', fontWeight: 800, color: 'var(--primary, #153B73)' }}>
                                                {formatNumber(personnelTab === 'semua' ? p.total : p[personnelTab] || 0)}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </DashboardCard>

                {/* Tingkat Risiko Temuan */}
                <DashboardCard
                    id="card-risk-levels"
                    title="Tingkat Risiko Temuan"
                    subtitle={
                        riskTab === 'semua'
                            ? 'Distribusi temuan bahaya berdasarkan potensi risiko'
                            : `Tingkat risiko temuan observasi ${riskTab.toUpperCase()}`
                    }
                    onCapture={getCaptureHandler('card-risk-levels', 'Tingkat Risiko Temuan')}
                    rightElement={tabButtons(riskTab, setRiskTab)}
                >
                    <div style={{ height: '220px', position: 'relative' }}>
                        <Bar data={riskLevelsData} options={riskBarOptions} />
                    </div>
                </DashboardCard>
            </div>
        </>
    );
}

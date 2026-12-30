import React from 'react';
import {
    Lock,
    Loader2,
    Layers,
    Info,
    Calendar,
    CheckCircle2,
} from 'lucide-react';

const PROGRAM_BADGES = {
    pto: { bg: '#e0f2fe', color: '#0369a1', border: '#bae6fd', label: 'PTO' },
    hr: { bg: '#ecfdf5', color: '#047857', border: '#a7f3d0', label: 'FL - HR' },
    ttt: { bg: '#fef3c7', color: '#b45309', border: '#fde68a', label: 'TTT' },
    jsa: { bg: '#ede9fe', color: '#6d28d9', border: '#ddd6fe', label: 'JSA' },
    ospek: { bg: '#fce7f3', color: '#be185d', border: '#fbcfe8', label: 'OSPEK' },
    smi: { bg: '#fff7ed', color: '#c2410c', border: '#ffedd5', label: 'SMI' },
    'inspeksi-tempat-kerja': { bg: '#f0fdf4', color: '#15803d', border: '#bbf7d0', label: 'INSPEKSI' },
    'evaluasi-pjp': { bg: '#fdf4ff', color: '#a21caf', border: '#f5d0fe', label: 'EVAL PJP' },
    'evaluasi-kontraktor': { bg: '#eff6ff', color: '#1d4ed8', border: '#bfdbfe', label: 'EVAL KTR' },
    'risk-profile': { bg: '#f8fafc', color: '#475569', border: '#cbd5e1', label: 'RISK PROF' },
};

function getBadge(slug, name) {
    if (PROGRAM_BADGES[slug]) return PROGRAM_BADGES[slug];
    return { bg: '#f1f5f9', color: '#475569', border: '#e2e8f0', label: (slug || 'K3').toUpperCase().substring(0, 8) };
}

export default function RealisasiExpandedRow({
    employee,
    visibleWeeks = [],
    isCellLocked,
    getCellValue,
    handleCellChange,
    handleCellBlur,
    savingCell,
    savedCell,
    currentIsoWeek,
    currentYear,
    year,
}) {
    const programs = employee.programs || [];

    if (programs.length === 0) {
        return (
            <div style={{
                padding: '16px 20px',
                backgroundColor: '#f8fafc',
                borderBottom: '1px solid #e2e8f0',
                color: '#64748b',
                fontSize: '12px',
                textAlign: 'center',
            }}>
                Tidak ada program K3 yang terdaftar untuk personil ini pada target SAP tahun {year}.
            </div>
        );
    }

    return (
        <div style={{
            padding: '12px 16px',
            backgroundColor: '#f8fafc',
            borderTop: '1px solid #e2e8f0',
            borderBottom: '2px solid #cbd5e1',
            boxSizing: 'border-box',
        }}>
            {/* Header Keterangan Singkat Sub-Tabel */}
            <div style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                marginBottom: '10px',
                flexWrap: 'wrap',
                gap: '8px',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <Layers size={13} style={{ color: 'var(--primary, #153B73)' }} />
                    <span style={{ fontSize: '11.5px', fontWeight: 700, color: '#1e293b' }}>
                        Rincian Program K3 SAP: <strong>{employee.name}</strong>
                    </span>
                    <span style={{ fontSize: '10.5px', color: '#64748b' }}>
                        ({employee.position || '-'})
                    </span>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: '12px', fontSize: '10.5px', color: '#64748b' }}>
                    <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
                        <span style={{ width: '8px', height: '8px', borderRadius: '2px', backgroundColor: '#3b82f6' }} />
                        Minggu Berjalan (Dapat diedit)
                    </span>
                    <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
                        <Lock size={10} style={{ color: '#94a3b8' }} />
                        Minggu Lampau (Terkunci)
                    </span>
                </div>
            </div>

            {/* Sub-Tabel Rincian Program K3 */}
            <div
                className="realisasi-programs-scroll"
                style={{
                    width: '100%',
                    maxWidth: '100%',
                    overflowX: 'auto',
                    overflowY: 'hidden',
                    WebkitOverflowScrolling: 'touch',
                    backgroundColor: '#fff',
                    borderRadius: '6px',
                    border: '1px solid #cbd5e1',
                    boxShadow: '0 1px 3px rgba(0,0,0,0.04)',
                }}
            >
                <style>{`
                    .realisasi-programs-scroll::-webkit-scrollbar {
                        height: 7px;
                    }
                    .realisasi-programs-scroll::-webkit-scrollbar-track {
                        background: #f1f5f9;
                        border-radius: 4px;
                    }
                    .realisasi-programs-scroll::-webkit-scrollbar-thumb {
                        background: #cbd5e1;
                        border-radius: 4px;
                    }
                    .realisasi-programs-scroll::-webkit-scrollbar-thumb:hover {
                        background: #94a3b8;
                    }
                `}</style>
                <table style={{
                    width: 'max-content',
                    minWidth: '100%',
                    borderCollapse: 'separate',
                    borderSpacing: 0,
                    fontSize: '11px',
                    textAlign: 'left',
                }}>
                    <thead>
                        <tr style={{ backgroundColor: '#f1f5f9' }}>
                            <th style={{
                                position: 'sticky',
                                left: 0,
                                zIndex: 20,
                                backgroundColor: '#f1f5f9',
                                padding: '8px 12px',
                                textAlign: 'left',
                                fontWeight: 700,
                                color: '#334155',
                                minWidth: '220px',
                                width: '220px',
                                maxWidth: '220px',
                                boxSizing: 'border-box',
                                borderRight: '1px solid #cbd5e1',
                                borderBottom: '1px solid #cbd5e1',
                                boxShadow: '2px 0 4px rgba(0,0,0,0.04)',
                            }}>
                                Program K3 SAP
                            </th>
                            <th style={{
                                padding: '6px 8px',
                                textAlign: 'center',
                                fontWeight: 700,
                                color: '#334155',
                                width: '80px',
                                minWidth: '80px',
                                borderRight: '1px solid #e2e8f0',
                                borderBottom: '1px solid #cbd5e1',
                            }}>
                                <div style={{ lineHeight: '1.2' }}>
                                    <span style={{ display: 'block', fontSize: '11px', fontWeight: 700 }}>Target</span>
                                    <span style={{ display: 'block', fontSize: '9px', color: '#64748b', fontWeight: 500 }}>Periode</span>
                                </div>
                            </th>
                            {/* Kolom Minggu Terfilter W1..Wn */}
                            {visibleWeeks.map((w) => {
                                const weekNum = w.week;
                                const isCurrent = year === currentYear && weekNum === currentIsoWeek;
                                const isLocked = isCellLocked ? isCellLocked(weekNum) : false;

                                return (
                                    <th
                                        key={`subth-w-${weekNum}`}
                                        style={{
                                            padding: '6px 2px',
                                            textAlign: 'center',
                                            fontWeight: 700,
                                            color: isCurrent ? '#059669' : isLocked ? '#94a3b8' : '#334155',
                                            width: '46px',
                                            minWidth: '46px',
                                            borderRight: '1px solid #f1f5f9',
                                            borderBottom: '1px solid #cbd5e1',
                                            backgroundColor: isCurrent ? 'rgba(5, 150, 105, 0.05)' : 'transparent',
                                        }}
                                        title={`Week ${weekNum}`}
                                    >
                                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '2px' }}>
                                            {isLocked && <Lock size={8} style={{ color: '#94a3b8' }} />}
                                            <span>W{weekNum}</span>
                                        </div>
                                    </th>
                                );
                            })}
                            <th style={{
                                padding: '8px 6px',
                                textAlign: 'center',
                                fontWeight: 700,
                                color: '#334155',
                                width: '70px',
                                minWidth: '70px',
                                borderRight: '1px solid #e2e8f0',
                                borderBottom: '1px solid #cbd5e1',
                            }}>
                                Total YTD
                            </th>
                            <th style={{
                                padding: '8px 6px',
                                textAlign: 'center',
                                fontWeight: 700,
                                color: '#334155',
                                width: '75px',
                                minWidth: '75px',
                                borderBottom: '1px solid #cbd5e1',
                            }}>
                                % Capaian
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {programs.map((prog, pIdx) => {
                            const badge = getBadge(prog.slug, prog.name);
                            const pSlug = prog.slug;
                            const isManual = prog.is_manual !== false;

                            return (
                                <tr
                                    key={`subrow-${employee.employee_id}-${pSlug}`}
                                    style={{
                                        backgroundColor: pIdx % 2 === 0 ? '#ffffff' : '#fafafa',
                                    }}
                                >
                                    {/* Nama Program (Sticky Left Column) */}
                                    <td style={{
                                        position: 'sticky',
                                        left: 0,
                                        zIndex: 10,
                                        backgroundColor: pIdx % 2 === 0 ? '#ffffff' : '#fafafa',
                                        padding: '7px 12px',
                                        verticalAlign: 'middle',
                                        borderRight: '1px solid #cbd5e1',
                                        borderBottom: '1px solid #f1f5f9',
                                        boxShadow: '2px 0 4px rgba(0,0,0,0.04)',
                                    }}>
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '7px' }}>
                                            <span style={{
                                                display: 'inline-block',
                                                padding: '2px 5px',
                                                borderRadius: '3px',
                                                backgroundColor: badge.bg,
                                                color: badge.color,
                                                border: `1px solid ${badge.border}`,
                                                fontSize: '9.5px',
                                                fontWeight: 800,
                                                whiteSpace: 'nowrap',
                                                flexShrink: 0,
                                            }}>
                                                {badge.label}
                                            </span>
                                            <span style={{
                                                fontSize: '11px',
                                                fontWeight: 600,
                                                color: '#1e293b',
                                                lineHeight: '1.3',
                                            }}>
                                                {prog.name}
                                            </span>
                                        </div>
                                    </td>

                                    {/* Target Program (Dinamis: Bulan atau Week) */}
                                    <td
                                        style={{
                                            padding: '6px 8px',
                                            textAlign: 'center',
                                            verticalAlign: 'middle',
                                            borderRight: '1px solid #e2e8f0',
                                            borderBottom: '1px solid #f1f5f9',
                                        }}
                                        title={`Target: ${prog.target_value ?? prog.target_monthly ?? 0} per ${prog.period === 'week' ? 'Minggu (Week)' : 'Bulan'}`}
                                    >
                                        <div style={{ display: 'inline-flex', alignItems: 'baseline', gap: '2px', justifyContent: 'center' }}>
                                            <span style={{
                                                fontSize: '12px',
                                                fontWeight: 800,
                                                color: (prog.target_value ?? prog.target_monthly) > 0 ? '#1d4ed8' : '#94a3b8',
                                            }}>
                                                {prog.target_value ?? prog.target_monthly ?? 0}
                                            </span>
                                            <span style={{
                                                fontSize: '9.5px',
                                                fontWeight: 600,
                                                color: prog.period === 'week' ? '#059669' : '#64748b',
                                            }}>
                                                /{prog.period === 'week' ? 'mgg' : 'bln'}
                                            </span>
                                        </div>
                                    </td>

                                    {/* Kolom Minggu W1..Wn */}
                                    {visibleWeeks.map((w) => {
                                        const weekNum = w.week;
                                        const isLocked = isCellLocked ? isCellLocked(weekNum) : false;
                                        const isCurrent = year === currentYear && weekNum === currentIsoWeek;
                                        const initialVal = (prog.weeks && prog.weeks[weekNum] !== undefined) ? prog.weeks[weekNum] : 0;
                                        const val = getCellValue ? getCellValue(employee.employee_id, pSlug, weekNum, initialVal) : initialVal;
                                        const cKey = `${employee.employee_id}:${pSlug}:${weekNum}`;
                                        const isSaving = savingCell === cKey;
                                        const isSaved = savedCell === cKey;

                                        // Program PTO, TTT, dan HR: bersumber otomatis dari modul Field Leadership (tidak perlu input manual)
                                        // Program JSA: bersumber otomatis dari modul Document System (tidak perlu input manual)
                                        // Program K3 lainnya (OSPEK, SMI, Evaluasi PJP, Inspeksi Tempat Kerja, dll.): input manual mingguan
                                        const isAutoProgram = ['pto', 'ttt', 'hr', 'jsa'].includes(pSlug);

                                        if (isAutoProgram) {
                                            return (
                                                <td
                                                    key={`subcell-auto-${pSlug}-${weekNum}`}
                                                    style={{
                                                        padding: '4px 2px',
                                                        textAlign: 'center',
                                                        verticalAlign: 'middle',
                                                        borderRight: '1px solid #f1f5f9',
                                                        borderBottom: '1px solid #f1f5f9',
                                                        fontSize: '11px',
                                                        fontWeight: val > 0 ? 800 : 500,
                                                        color: val > 0 ? '#059669' : '#94a3b8',
                                                        backgroundColor: isCurrent ? 'rgba(5, 150, 105, 0.04)' : val > 0 ? 'rgba(16, 185, 129, 0.05)' : 'transparent',
                                                    }}
                                                    title={`Aktivitas ${badge.label} otomatis dari sistem: ${val || 0}`}
                                                >
                                                    {val > 0 ? (
                                                        <span style={{
                                                            display: 'inline-block',
                                                            padding: '2px 5px',
                                                            borderRadius: '4px',
                                                            backgroundColor: '#ecfdf5',
                                                            color: '#059669',
                                                            border: '1px solid #a7f3d0',
                                                            fontWeight: 800,
                                                            fontSize: '11px',
                                                        }}>
                                                            {val}
                                                        </span>
                                                    ) : (
                                                        <span style={{ color: '#cbd5e1' }}>·</span>
                                                    )}
                                                </td>
                                            );
                                        }

                                        // Program Manual K3 (OSPEK, SMI, Evaluasi PJP, dll.)
                                        return (
                                            <td
                                                key={`subcell-edit-${pSlug}-${weekNum}`}
                                                style={{
                                                    padding: '4px 2px',
                                                    textAlign: 'center',
                                                    verticalAlign: 'middle',
                                                    borderRight: '1px solid #f1f5f9',
                                                    borderBottom: '1px solid #f1f5f9',
                                                    position: 'relative',
                                                    backgroundColor: isCurrent ? 'rgba(5, 150, 105, 0.04)' : 'transparent',
                                                }}
                                            >
                                                {isLocked ? (
                                                    <input
                                                        type="text"
                                                        value={val === '' ? '0' : val}
                                                        disabled
                                                        readOnly
                                                        title={`Week ${weekNum} terkunci (minggu lampau).`}
                                                        style={{
                                                            width: '38px',
                                                            height: '26px',
                                                            textAlign: 'center',
                                                            fontSize: '10.5px',
                                                            fontWeight: 600,
                                                            backgroundColor: '#f1f5f9',
                                                            color: '#64748b',
                                                            border: '1px solid #e2e8f0',
                                                            borderRadius: '4px',
                                                            cursor: 'not-allowed',
                                                            outline: 'none',
                                                        }}
                                                    />
                                                ) : (
                                                    <div style={{ position: 'relative', display: 'inline-block' }}>
                                                        <input
                                                            type="text"
                                                            inputMode="numeric"
                                                            pattern="[0-9]*"
                                                            value={val}
                                                            onChange={(e) => {
                                                                const cleanVal = e.target.value.replace(/[^0-9]/g, '');
                                                                handleCellChange && handleCellChange(employee.employee_id, pSlug, weekNum, cleanVal);
                                                            }}
                                                            onBlur={() => handleCellBlur && handleCellBlur(employee.employee_id, pSlug, weekNum, initialVal)}
                                                            disabled={isSaving}
                                                            title={`Input realisasi ${badge.label} W${weekNum} untuk ${employee.name}`}
                                                            style={{
                                                                width: '40px',
                                                                height: '26px',
                                                                textAlign: 'center',
                                                                fontSize: '11px',
                                                                fontWeight: 700,
                                                                backgroundColor: isSaved ? '#dcfce7' : isSaving ? '#fef9c3' : '#ffffff',
                                                                color: isSaved ? '#15803d' : '#0f172a',
                                                                border: isSaved
                                                                    ? '1px solid #22c55e'
                                                                    : isSaving
                                                                    ? '1px solid #eab308'
                                                                    : isCurrent
                                                                    ? '1px solid #3b82f6'
                                                                    : '1px solid #cbd5e1',
                                                                borderRadius: '4px',
                                                                outline: 'none',
                                                                transition: 'all 0.15s ease',
                                                                boxSizing: 'border-box',
                                                            }}
                                                        />
                                                        {isSaving && (
                                                            <span style={{
                                                                position: 'absolute',
                                                                right: '2px',
                                                                top: '50%',
                                                                transform: 'translateY(-50%)',
                                                                pointerEvents: 'none',
                                                            }}>
                                                                <Loader2 size={9} className="animate-spin" style={{ color: '#d97706' }} />
                                                            </span>
                                                        )}
                                                    </div>
                                                )}
                                            </td>
                                        );
                                    })}

                                    {/* Total YTD Program */}
                                    <td style={{
                                        padding: '6px',
                                        textAlign: 'center',
                                        verticalAlign: 'middle',
                                        fontWeight: 800,
                                        color: '#0f172a',
                                        borderRight: '1px solid #e2e8f0',
                                        borderBottom: '1px solid #f1f5f9',
                                    }}>
                                        {prog.ytd_total || 0}
                                    </td>

                                    {/* % Capaian Program */}
                                    <td style={{
                                        padding: '6px',
                                        textAlign: 'center',
                                        verticalAlign: 'middle',
                                        fontWeight: 700,
                                        borderBottom: '1px solid #f1f5f9',
                                        color: prog.achievement !== null
                                            ? prog.achievement >= 100 ? '#15803d' : prog.achievement >= 75 ? '#b45309' : '#b91c1c'
                                            : '#94a3b8',
                                    }}>
                                        {prog.achievement !== null ? `${prog.achievement}%` : '-'}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

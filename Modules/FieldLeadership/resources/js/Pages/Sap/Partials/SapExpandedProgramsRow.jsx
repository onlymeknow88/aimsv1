import React, { useMemo, useState } from 'react';
import { ShieldCheck, Calendar, Info, Layers, CheckCircle2, ChevronRight } from 'lucide-react';
import { MONTH_KEYS, getWeeksGroupedByMonth } from '@FLS/Utils/weekHelper';

const MONTH_NAMES = [
    { key: 'january', short: 'Jan', full: 'Januari' },
    { key: 'february', short: 'Feb', full: 'Februari' },
    { key: 'march', short: 'Mar', full: 'Maret' },
    { key: 'april', short: 'Apr', full: 'April' },
    { key: 'may', short: 'Mei', full: 'Mei' },
    { key: 'june', short: 'Jun', full: 'Juni' },
    { key: 'july', short: 'Jul', full: 'Juli' },
    { key: 'august', short: 'Agu', full: 'Agustus' },
    { key: 'september', short: 'Sep', full: 'September' },
    { key: 'october', short: 'Okt', full: 'Oktober' },
    { key: 'november', short: 'Nov', full: 'November' },
    { key: 'december', short: 'Des', full: 'Desember' },
];

const PROGRAM_BADGE = {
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

function getProgramBadge(slug, name) {
    if (PROGRAM_BADGE[slug]) return PROGRAM_BADGE[slug];
    const cleanName = (name || slug || '').replace(/[^a-zA-Z0-9\s]/g, '').trim();
    const words = cleanName.split(/\s+/).filter(Boolean);
    let label = (slug || 'K3').toUpperCase();
    if (words.length >= 2) {
        label = (words[0][0] + words[1][0] + (words[2] ? words[2][0] : '')).toUpperCase();
    } else if (words.length === 1) {
        label = words[0].substring(0, 4).toUpperCase();
    }
    return { bg: '#f1f5f9', color: '#475569', border: '#e2e8f0', label };
}

export default function SapExpandedProgramsRow({
    employee,
    year,
    activeMonthKeys = [],
    startWeek = 1,
    endWeek = 52,
}) {
    const [viewMode, setViewMode] = useState('weeks'); // 'weeks' (Weeks Continue) | 'monthly'
    const programs = employee.programs || [];

    // Kelompokkan seluruh minggu ISO tahun ini ke dalam 12 bulan (continue W1 s.d. W52/53)
    const monthGroups = useMemo(() => getWeeksGroupedByMonth(year), [year]);

    const isYtd = activeMonthKeys.length > 0 && activeMonthKeys.length < 12;

    const gradeInfo = useMemo(() => {
        const code = employee.grade_code;
        const targetMonthly = employee.monthly_target;
        if (code === 'dept_head') {
            return {
                label: `Dept. Head / Div Head · Target: ${targetMonthly !== null && targetMonthly !== undefined ? `${targetMonthly}x/Bulan` : '1x/Bulan'}`,
                bg: '#f8fafc',
                color: '#334155',
                border: '#cbd5e1',
                isNonStaff: false,
            };
        }
        if (code === 'foreman_supervisor') {
            return {
                label: `Foreman & Supervisor · Target: ${targetMonthly !== null && targetMonthly !== undefined ? `${targetMonthly}x/Bulan` : '10x/Bulan'}`,
                bg: '#eff6ff',
                color: '#1e40af',
                border: '#bfdbfe',
                isNonStaff: false,
            };
        }
        if (code === 'section_head') {
            return {
                label: `Section Head · Target: ${targetMonthly !== null && targetMonthly !== undefined ? `${targetMonthly}x/Bulan` : '8x/Bulan'}`,
                bg: '#f5f3ff',
                color: '#6d28d9',
                border: '#ddd6fe',
                isNonStaff: false,
            };
        }
        if (code === 'non_staff' || code === 'employee') {
            return {
                label: `Non Staff · Target Wajib: ${targetMonthly !== null && targetMonthly !== undefined ? `${targetMonthly}x/Bulan` : 'FL - HR 4x/Bulan'}`,
                bg: '#ecfdf5',
                color: '#065f46',
                border: '#a7f3d0',
                isNonStaff: true,
            };
        }

        const gradeText = (employee.grade || '').toLowerCase();
        if (gradeText.includes('dept') || gradeText.includes('div')) {
            return { label: 'Dept. Head / Div Head · Target: 1x/Bulan', bg: '#f8fafc', color: '#334155', border: '#cbd5e1', isNonStaff: false };
        }
        if (gradeText.includes('section')) {
            return { label: 'Section Head · Target: 8x/Bulan', bg: '#f5f3ff', color: '#6d28d9', border: '#ddd6fe', isNonStaff: false };
        }
        if (gradeText.includes('foreman') || gradeText.includes('spv') || gradeText.includes('supervisor')) {
            return { label: 'Foreman & Supervisor · Target: 10x/Bulan', bg: '#eff6ff', color: '#1e40af', border: '#bfdbfe', isNonStaff: false };
        }
        if (gradeText.includes('non') || gradeText.includes('pelaksana') || (programs.length === 1 && programs[0]?.slug === 'hr')) {
            return { label: 'Non Staff · Target Wajib: FL - HR 4x/Bulan', bg: '#ecfdf5', color: '#065f46', border: '#a7f3d0', isNonStaff: true };
        }

        return {
            label: `Jenjang: ${employee.grade || 'Staff / Pengawas'}${employee.monthly_target ? ` · Target: ${employee.monthly_target}x/Bulan` : ''}`,
            bg: '#eff6ff',
            color: '#1e40af',
            border: '#bfdbfe',
            isNonStaff: false,
        };
    }, [employee.grade_code, employee.grade, employee.monthly_target, programs]);

    const isNonStaff = gradeInfo.isNonStaff;

    return (
        <div style={{
            padding: '14px 18px',
            backgroundColor: '#f8fafc',
            borderTop: '1px solid #e2e8f0',
            borderBottom: '2px solid #cbd5e1',
            width: '100%',
            maxWidth: '100%',
            boxSizing: 'border-box',
            overflow: 'hidden',
        }}>
            {/* Header Rincian Personil & Program */}
            <div style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                flexWrap: 'wrap',
                gap: '12px',
                marginBottom: '12px',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '10px', flexWrap: 'wrap' }}>
                    <div style={{
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '6px',
                        backgroundColor: '#fff',
                        border: '1px solid #cbd5e1',
                        borderRadius: '6px',
                        padding: '4px 10px',
                        fontSize: '11px',
                        fontWeight: 700,
                        color: 'var(--primary, #153B73)',
                    }}>
                        <Layers size={13} />
                        <span>Rincian Program K3: <strong>{employee.name}</strong></span>
                        {employee.position && (
                            <span style={{ color: '#64748b', fontWeight: 500 }}>
                                ({employee.position})
                            </span>
                        )}
                    </div>

                    <span style={{
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '4px',
                        backgroundColor: gradeInfo.bg,
                        color: gradeInfo.color,
                        border: `1px solid ${gradeInfo.border}`,
                        borderRadius: '6px',
                        padding: '3px 8px',
                        fontSize: '10px',
                        fontWeight: 700,
                    }}>
                        {gradeInfo.label}
                    </span>
                </div>

                {/* View Mode Toggle: Weeks Continue vs Bulanan */}
                <div style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    backgroundColor: '#e2e8f0',
                    borderRadius: '6px',
                    padding: '2px',
                    fontSize: '11px',
                    fontWeight: 600,
                }}>
                    <button
                        type="button"
                        onClick={() => setViewMode('weeks')}
                        style={{
                            border: 'none',
                            padding: '4px 10px',
                            borderRadius: '4px',
                            backgroundColor: viewMode === 'weeks' ? '#fff' : 'transparent',
                            color: viewMode === 'weeks' ? 'var(--primary, #153B73)' : '#64748b',
                            boxShadow: viewMode === 'weeks' ? '0 1px 2px rgba(0,0,0,0.06)' : 'none',
                            cursor: 'pointer',
                            fontWeight: viewMode === 'weeks' ? 700 : 500,
                        }}
                    >
                        Weeks Continue (Mingguan)
                    </button>
                    <button
                        type="button"
                        onClick={() => setViewMode('monthly')}
                        style={{
                            border: 'none',
                            padding: '4px 10px',
                            borderRadius: '4px',
                            backgroundColor: viewMode === 'monthly' ? '#fff' : 'transparent',
                            color: viewMode === 'monthly' ? 'var(--primary, #153B73)' : '#64748b',
                            boxShadow: viewMode === 'monthly' ? '0 1px 2px rgba(0,0,0,0.06)' : 'none',
                            cursor: 'pointer',
                            fontWeight: viewMode === 'monthly' ? 700 : 500,
                        }}
                    >
                        Ringkasan Bulanan
                    </button>
                </div>
            </div>

            {/* Keterangan Relevansi Program */}
            <div style={{
                display: 'flex',
                alignItems: 'center',
                gap: '6px',
                fontSize: '11px',
                color: '#64748b',
                marginBottom: '10px',
            }}>
                <Info size={13} style={{ color: '#0284c7', flexShrink: 0 }} />
                <span>
                    {isNonStaff
                        ? 'Karyawan non-staff hanya diwajibkan FL - HR sebulan 4x. Kolom bulan di bawah menyajikan turunan minggu berlanjut (Weeks Continue).'
                        : 'Menampilkan program K3 yang diwajibkan untuk jabatan ini beserta realisasi mingguan berurutan (Weeks Continue W1..W52).'}
                </span>
            </div>

            {programs.length === 0 ? (
                <div style={{
                    padding: '16px',
                    textAlign: 'center',
                    backgroundColor: '#fff',
                    borderRadius: '6px',
                    border: '1px solid #e2e8f0',
                    color: '#94a3b8',
                    fontSize: '12px',
                }}>
                    Tidak ada data target atau riwayat aktivitas program K3 untuk personil ini pada tahun {year}.
                </div>
            ) : (
                /* Tabel Nested Rincian Program */
                <div
                    className="sap-programs-scroll"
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
                        .sap-programs-scroll::-webkit-scrollbar {
                            height: 7px;
                        }
                        .sap-programs-scroll::-webkit-scrollbar-track {
                            background: #f1f5f9;
                            border-radius: 4px;
                        }
                        .sap-programs-scroll::-webkit-scrollbar-thumb {
                            background: #cbd5e1;
                            border-radius: 4px;
                        }
                        .sap-programs-scroll::-webkit-scrollbar-thumb:hover {
                            background: #94a3b8;
                        }
                    `}</style>
                    <table style={{
                        width: 'max-content',
                        minWidth: viewMode === 'weeks' ? '2400px' : '100%',
                        borderCollapse: 'separate',
                        borderSpacing: 0,
                        fontSize: '11px',
                        textAlign: 'left',
                    }}>
                        <thead>
                            {/* Baris Header 1: Kategori Program, Target, dan Bulan-bulan */}
                            <tr style={{ backgroundColor: '#f1f5f9' }}>
                                <th
                                    rowSpan={viewMode === 'weeks' ? 2 : 1}
                                    style={{
                                        position: 'sticky',
                                        left: 0,
                                        zIndex: 20,
                                        backgroundColor: '#f1f5f9',
                                        padding: '8px 12px',
                                        fontWeight: 700,
                                        color: '#334155',
                                        minWidth: '380px',
                                        width: '380px',
                                        maxWidth: '380px',
                                        boxSizing: 'border-box',
                                        borderRight: '1px solid #cbd5e1',
                                        borderBottom: '1px solid #cbd5e1',
                                    }}
                                >
                                    Program K3
                                </th>
                                <th
                                    rowSpan={viewMode === 'weeks' ? 2 : 1}
                                    style={{
                                        position: 'sticky',
                                        left: '380px',
                                        zIndex: 20,
                                        backgroundColor: '#f1f5f9',
                                        padding: '8px 8px',
                                        textAlign: 'center',
                                        fontWeight: 700,
                                        color: '#334155',
                                        width: '90px',
                                        minWidth: '90px',
                                        maxWidth: '90px',
                                        boxSizing: 'border-box',
                                        borderRight: '2px solid #cbd5e1',
                                        borderBottom: '1px solid #cbd5e1',
                                        boxShadow: '2px 0 4px rgba(0,0,0,0.05)',
                                    }}
                                >
                                    Target
                                </th>

                            {MONTH_NAMES.map((m, mIdx) => {
                                const weeksInMonth = monthGroups[mIdx] || [];
                                const isMonthActive = !isYtd || activeMonthKeys.includes(m.key);
                                const colSpan = viewMode === 'weeks' ? weeksInMonth.length + 1 : 1;

                                return (
                                    <th
                                        key={`th-m-${m.key}`}
                                        colSpan={colSpan}
                                        style={{
                                            padding: '6px 4px',
                                            textAlign: 'center',
                                            fontWeight: 700,
                                            fontSize: '11px',
                                            backgroundColor: isMonthActive ? 'rgba(21, 59, 115, 0.05)' : '#f8fafc',
                                            color: isMonthActive ? 'var(--primary, #153B73)' : '#94a3b8',
                                            borderRight: '1px solid #cbd5e1',
                                            borderBottom: '1px solid #cbd5e1',
                                        }}
                                    >
                                        {m.short}
                                    </th>
                                );
                            })}

                                <th
                                    rowSpan={viewMode === 'weeks' ? 2 : 1}
                                    style={{
                                        padding: '8px 10px',
                                        textAlign: 'center',
                                        fontWeight: 700,
                                        color: '#334155',
                                        width: '80px',
                                        minWidth: '80px',
                                        borderRight: '1px solid #cbd5e1',
                                        borderBottom: '1px solid #cbd5e1',
                                    }}
                                >
                                    Total Aktual
                                </th>
                                <th
                                    rowSpan={viewMode === 'weeks' ? 2 : 1}
                                    style={{
                                        padding: '8px 10px',
                                        textAlign: 'center',
                                        fontWeight: 700,
                                        color: '#334155',
                                        width: '90px',
                                        minWidth: '90px',
                                        borderBottom: '1px solid #cbd5e1',
                                    }}
                                >
                                    % Capaian
                                </th>
                            </tr>

                            {/* Baris Header 2 (Khusus Mode Weeks Continue): Kolom Minggu W1..W52 + Tot per bulan */}
                            {viewMode === 'weeks' && (
                                <tr style={{ backgroundColor: '#f8fafc', borderBottom: '1px solid #cbd5e1' }}>
                                    {MONTH_NAMES.map((m, mIdx) => {
                                        const weeksInMonth = monthGroups[mIdx] || [];
                                        return (
                                            <React.Fragment key={`sub-m-${m.key}`}>
                                                {weeksInMonth.map((w) => {
                                                    const isWeekInFilter = !isYtd || (w.week >= startWeek && w.week <= endWeek);
                                                    return (
                                                        <th
                                                            key={`th-w-${w.week}`}
                                                            style={{
                                                                padding: '4px 2px',
                                                                textAlign: 'center',
                                                                fontSize: '10px',
                                                                fontWeight: 600,
                                                                color: isWeekInFilter ? '#475569' : '#cbd5e1',
                                                                width: '32px',
                                                                minWidth: '32px',
                                                                borderRight: '1px solid #f1f5f9',
                                                            }}
                                                            title={`Week ${w.week}: ${w.startDate} s/d ${w.endDate}`}
                                                        >
                                                            W{w.week}
                                                        </th>
                                                    );
                                                })}
                                                {/* Subtotal Bulan */}
                                                <th
                                                    style={{
                                                        padding: '4px 2px',
                                                        textAlign: 'center',
                                                        fontSize: '10px',
                                                        fontWeight: 700,
                                                        color: 'var(--primary, #153B73)',
                                                        backgroundColor: 'rgba(21, 59, 115, 0.04)',
                                                        width: '34px',
                                                        minWidth: '34px',
                                                        borderRight: '1px solid #cbd5e1',
                                                    }}
                                                    title={`Total ${m.short}`}
                                                >
                                                    Tot
                                                </th>
                                            </React.Fragment>
                                        );
                                    })}
                                </tr>
                            )}
                        </thead>

                        <tbody>
                            {programs.map((prog, pIdx) => {
                                const badge = getProgramBadge(prog.slug, prog.name);
                                const targetAnnual = prog.target_annual || (prog.target_monthly * 12);
                                const actualTotal = prog.actual_total || 0;
                                const pct = targetAnnual > 0 ? Math.round((actualTotal / targetAnnual) * 100) : null;

                                return (
                                    <tr
                                        key={`prog-row-${prog.slug}-${pIdx}`}
                                        style={{
                                            backgroundColor: pIdx % 2 === 0 ? '#fff' : '#f8fafc',
                                        }}
                                    >
                                        {/* Nama Program K3 */}
                                        <td style={{
                                            position: 'sticky',
                                            left: 0,
                                            zIndex: 10,
                                            backgroundColor: pIdx % 2 === 0 ? '#fff' : '#f8fafc',
                                            padding: '8px 12px',
                                            verticalAlign: 'middle',
                                            borderRight: '1px solid #cbd5e1',
                                            borderBottom: '1px solid #e2e8f0',
                                            minWidth: '380px',
                                            width: '380px',
                                            maxWidth: '380px',
                                            boxSizing: 'border-box',
                                        }}>
                                            <div style={{ display: 'flex', alignItems: 'flex-start', gap: '8px', width: '100%', minWidth: 0 }}>
                                                <span style={{
                                                    display: 'inline-block',
                                                    padding: '2px 6px',
                                                    borderRadius: '4px',
                                                    backgroundColor: badge.bg,
                                                    color: badge.color,
                                                    border: `1px solid ${badge.border}`,
                                                    fontSize: '10px',
                                                    fontWeight: 700,
                                                    whiteSpace: 'nowrap',
                                                    flexShrink: 0,
                                                    marginTop: '1px',
                                                }}>
                                                    {badge.label}
                                                </span>
                                                <span style={{
                                                    fontWeight: 600,
                                                    color: '#1e293b',
                                                    fontSize: '11px',
                                                    lineHeight: 1.35,
                                                    wordBreak: 'break-word',
                                                    minWidth: 0,
                                                }}>
                                                    {prog.name}
                                                </span>
                                            </div>
                                        </td>

                                        {/* Target Bulanan & Tahunan */}
                                        <td style={{
                                            position: 'sticky',
                                            left: '380px',
                                            zIndex: 10,
                                            backgroundColor: pIdx % 2 === 0 ? '#fff' : '#f8fafc',
                                            padding: '8px',
                                            textAlign: 'center',
                                            verticalAlign: 'middle',
                                            borderRight: '2px solid #cbd5e1',
                                            borderBottom: '1px solid #e2e8f0',
                                            boxShadow: '2px 0 4px rgba(0,0,0,0.05)',
                                            width: '90px',
                                            minWidth: '90px',
                                            maxWidth: '90px',
                                            boxSizing: 'border-box',
                                        }}>
                                            {(prog.period === 'week' ? (prog.target_value ?? prog.target_monthly) : prog.target_monthly) > 0 ? (
                                                <div style={{ display: 'inline-flex', flexDirection: 'column', alignItems: 'center' }}>
                                                    <span style={{ fontWeight: 700, color: prog.period === 'week' ? '#059669' : '#0284c7', fontSize: '11px' }}>
                                                        {prog.period === 'week'
                                                            ? `${prog.target_value ?? prog.target_monthly} / mgg`
                                                            : `${prog.target_monthly} / bln`}
                                                    </span>
                                                    <span style={{ fontSize: '9px', color: '#94a3b8' }}>
                                                        ({targetAnnual} / thn)
                                                    </span>
                                                </div>
                                            ) : (
                                                <span style={{ color: '#cbd5e1', fontSize: '11px' }}>—</span>
                                            )}
                                        </td>

                                        {/* Kolom Tiap Bulan */}
                                        {MONTH_NAMES.map((m, mIdx) => {
                                            const monthVal = prog.monthly?.[m.key] || 0;
                                            const isMonthActive = !isYtd || activeMonthKeys.includes(m.key);
                                            const weeksInMonth = monthGroups[mIdx] || [];

                                            if (viewMode === 'monthly') {
                                                return (
                                                    <td
                                                        key={`cell-m-${m.key}`}
                                                        style={{
                                                            padding: '6px 4px',
                                                            textAlign: 'center',
                                                            verticalAlign: 'middle',
                                                            borderRight: '1px solid #cbd5e1',
                                                            borderBottom: '1px solid #e2e8f0',
                                                            color: !isMonthActive ? '#cbd5e1' : (monthVal > 0 ? '#059669' : '#cbd5e1'),
                                                            fontWeight: monthVal > 0 ? 700 : 400,
                                                            backgroundColor: monthVal > 0 ? 'rgba(16, 185, 129, 0.05)' : 'transparent',
                                                        }}
                                                    >
                                                        {isMonthActive ? (monthVal > 0 ? monthVal : '·') : '—'}
                                                    </td>
                                                );
                                            }

                                            // Mode Weeks Continue: Tampilkan tiap minggu ISO berurutan
                                            return (
                                                <React.Fragment key={`cell-mw-${m.key}`}>
                                                    {weeksInMonth.map((w) => {
                                                        const wVal = prog.weeks?.[w.week] || 0;
                                                        const isWeekInFilter = !isYtd || (w.week >= startWeek && w.week <= endWeek);

                                                        return (
                                                            <td
                                                                key={`cell-w-${w.week}`}
                                                                style={{
                                                                    padding: '4px 2px',
                                                                    textAlign: 'center',
                                                                    verticalAlign: 'middle',
                                                                    borderRight: '1px solid #f1f5f9',
                                                                    borderBottom: '1px solid #e2e8f0',
                                                                    fontSize: '11px',
                                                                    color: !isWeekInFilter ? '#cbd5e1' : (wVal > 0 ? '#059669' : '#94a3b8'),
                                                                    fontWeight: wVal > 0 ? 700 : 400,
                                                                    backgroundColor: wVal > 0 ? 'rgba(16, 185, 129, 0.09)' : 'transparent',
                                                                }}
                                                                title={`Week ${w.week}: ${wVal} aktivitas`}
                                                            >
                                                                {isWeekInFilter ? (wVal > 0 ? wVal : '·') : '—'}
                                                            </td>
                                                        );
                                                    })}

                                                    {/* Subtotal Bulan */}
                                                    <td
                                                        style={{
                                                            padding: '4px 2px',
                                                            textAlign: 'center',
                                                            verticalAlign: 'middle',
                                                            borderRight: '1px solid #cbd5e1',
                                                            borderBottom: '1px solid #e2e8f0',
                                                            fontSize: '11px',
                                                            fontWeight: 700,
                                                            color: monthVal > 0 ? '#059669' : '#64748b',
                                                            backgroundColor: monthVal > 0 ? 'rgba(16, 185, 129, 0.06)' : 'rgba(241, 245, 249, 0.5)',
                                                        }}
                                                        title={`Subtotal ${m.short}: ${monthVal}`}
                                                    >
                                                        {monthVal > 0 ? monthVal : '0'}
                                                    </td>
                                                </React.Fragment>
                                            );
                                        })}

                                        {/* Total Aktual Program */}
                                        <td style={{
                                            padding: '8px',
                                            textAlign: 'center',
                                            verticalAlign: 'middle',
                                            borderRight: '1px solid #cbd5e1',
                                            borderBottom: '1px solid #e2e8f0',
                                        }}>
                                            <span style={{
                                                fontWeight: 800,
                                                fontSize: '12px',
                                                color: actualTotal > 0 ? '#059669' : '#64748b',
                                            }}>
                                                {actualTotal}
                                            </span>
                                        </td>

                                        {/* % Capaian Program */}
                                        <td style={{
                                            padding: '8px 10px',
                                            textAlign: 'center',
                                            verticalAlign: 'middle',
                                            borderBottom: '1px solid #e2e8f0',
                                        }}>
                                            {pct !== null ? (
                                                <span style={{
                                                    display: 'inline-block',
                                                    padding: '2px 8px',
                                                    borderRadius: '4px',
                                                    fontSize: '10px',
                                                    fontWeight: 700,
                                                    backgroundColor: pct >= 100 ? '#ecfdf5' : pct >= 75 ? '#fffbeb' : '#fef2f2',
                                                    color: pct >= 100 ? '#059669' : pct >= 75 ? '#d97706' : '#dc2626',
                                                    border: `1px solid ${pct >= 100 ? '#a7f3d0' : pct >= 75 ? '#fde68a' : '#fecaca'}`,
                                                }}>
                                                    {pct}%
                                                </span>
                                            ) : (
                                                <span style={{ color: '#cbd5e1', fontSize: '11px' }}>—</span>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}

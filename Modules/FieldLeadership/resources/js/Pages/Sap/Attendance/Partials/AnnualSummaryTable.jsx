import React from 'react';
import { Loader2 } from 'lucide-react';

const MONTHS = [
    { key: 'january', short: 'Jan', num: 1 },
    { key: 'february', short: 'Feb', num: 2 },
    { key: 'march', short: 'Mar', num: 3 },
    { key: 'april', short: 'Apr', num: 4 },
    { key: 'may', short: 'Mei', num: 5 },
    { key: 'june', short: 'Jun', num: 6 },
    { key: 'july', short: 'Jul', num: 7 },
    { key: 'august', short: 'Agu', num: 8 },
    { key: 'september', short: 'Sep', num: 9 },
    { key: 'october', short: 'Okt', num: 10 },
    { key: 'november', short: 'Nov', num: 11 },
    { key: 'december', short: 'Des', num: 12 },
];

export default function AnnualSummaryTable({
    rows = [],
    loading = false,
    onSelectMonth,
}) {
    return (
        <div style={{
            backgroundColor: 'var(--card-bg, #fff)',
            border: '1px solid var(--border-color, #E7ECF3)',
            borderRadius: '8px',
            boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
            overflow: 'hidden',
            marginBottom: '16px',
        }}>
            <div style={{
                width: '100%',
                maxHeight: '72vh',
                overflowX: 'auto',
                overflowY: 'auto',
                WebkitOverflowScrolling: 'touch',
            }}>
                <table style={{
                    width: '100%',
                    borderCollapse: 'collapse',
                    fontSize: '12px',
                    textAlign: 'left',
                }}>
                    <thead style={{
                        position: 'sticky',
                        top: 0,
                        zIndex: 30,
                        backgroundColor: 'var(--header-bg, #f8fafc)',
                        boxShadow: '0 2px 4px rgba(0,0,0,0.04)',
                    }}>
                        <tr style={{
                            backgroundColor: 'var(--header-bg, #f8fafc)',
                            borderBottom: '1px solid var(--border-color, #E7ECF3)',
                            fontSize: '11px',
                            fontWeight: 700,
                            color: 'var(--text-secondary, #64748b)',
                            textTransform: 'uppercase',
                            letterSpacing: '0.03em',
                        }}>
                            <th style={{
                                position: 'sticky',
                                left: 0,
                                top: 0,
                                zIndex: 40,
                                backgroundColor: 'var(--header-bg, #f8fafc)',
                                padding: '10px 14px',
                                minWidth: '220px',
                                boxShadow: '2px 0 3px rgba(0,0,0,0.05)',
                                borderRight: '1px solid var(--border-color, #E7ECF3)',
                            }}>
                                Personil
                            </th>

                            {MONTHS.map((m) => (
                                <th
                                    key={m.key}
                                    style={{
                                        padding: '10px 8px',
                                        textAlign: 'center',
                                        minWidth: '55px',
                                        borderRight: '1px solid var(--border-color, #E7ECF3)',
                                    }}
                                >
                                    <button
                                        type="button"
                                        onClick={() => onSelectMonth(m.num)}
                                        title={`Klik untuk buka detail hari ${m.short}`}
                                        style={{
                                            border: 'none',
                                            background: 'transparent',
                                            cursor: 'pointer',
                                            fontWeight: 700,
                                            fontSize: '11px',
                                            color: 'var(--text-secondary, #64748b)',
                                        }}
                                        className="hover:text-blue-600 hover:underline"
                                    >
                                        {m.short}
                                    </button>
                                </th>
                            ))}
                            <th style={{
                                padding: '10px 12px',
                                textAlign: 'center',
                                fontWeight: 800,
                                color: 'var(--primary, #153B73)',
                                backgroundColor: 'rgba(236, 253, 245, 0.4)',
                                minWidth: '80px',
                            }}>
                                Total YTD
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        {loading && rows.length === 0 && (
                            <tr>
                                <td colSpan={15} style={{ padding: '60px', textAlign: 'center', color: '#64748b' }}>
                                    <Loader2 size={24} className="animate-spin" style={{ display: 'inline-block', marginBottom: '8px', color: '#153B73' }} />
                                    <div style={{ fontSize: '13px', fontWeight: 600 }}>Memuat rekapitulasi kehadiran...</div>
                                </td>
                            </tr>
                        )}

                        {!loading && rows.length === 0 && (
                            <tr>
                                <td colSpan={15} style={{ padding: '48px', textAlign: 'center', color: '#94a3b8' }}>
                                    Tidak ada data personil.
                                </td>
                            </tr>
                        )}

                        {rows.map((row) => {
                            const totalHe = MONTHS.reduce((sum, m) => {
                                return sum + (Number(row.monthly?.[m.key]) || 0);
                            }, 0);

                            return (
                                <tr
                                    key={row.employee_id}
                                    style={{ borderBottom: '1px solid var(--border-color, #f1f5f9)' }}
                                    className="hover:bg-slate-50"
                                >
                                    <td style={{
                                        position: 'sticky',
                                        left: 0,
                                        zIndex: 10,
                                        backgroundColor: '#fff',
                                        padding: '10px 14px',
                                        boxShadow: '2px 0 3px rgba(0,0,0,0.05)',
                                        borderRight: '1px solid var(--border-color, #E7ECF3)',
                                    }}>
                                        <div style={{ fontWeight: 700, color: 'var(--text-primary, #0f172a)', fontSize: '12px', lineHeight: 1.3 }}>
                                            {row.name}
                                        </div>
                                        <div style={{ fontSize: '11px', color: 'var(--text-muted, #94a3b8)', marginTop: '2px' }}>
                                            {row.employee_number || '-'} &bull; {row.position || '-'}
                                        </div>
                                    </td>

                                    {MONTHS.map((m) => {
                                        const val = row.monthly?.[m.key] ?? 0;
                                        return (
                                            <td
                                                key={m.key}
                                                style={{
                                                    padding: '10px 8px',
                                                    textAlign: 'center',
                                                    fontSize: '12px',
                                                    fontWeight: 700,
                                                    color: '#334155',
                                                    borderRight: '1px solid var(--border-color, #f1f5f9)',
                                                }}
                                            >
                                                <button
                                                    type="button"
                                                    onClick={() => onSelectMonth(m.num)}
                                                    style={{
                                                        border: 'none',
                                                        background: 'transparent',
                                                        cursor: 'pointer',
                                                        fontWeight: 700,
                                                        color: '#334155',
                                                        padding: '2px 6px',
                                                        borderRadius: '4px',
                                                    }}
                                                    className="hover:bg-emerald-50 hover:text-emerald-800"
                                                >
                                                    {val}
                                                </button>
                                            </td>
                                        );
                                    })}
                                    <td style={{
                                        padding: '10px 12px',
                                        textAlign: 'center',
                                        fontWeight: 800,
                                        fontSize: '13px',
                                        color: '#065f46',
                                        backgroundColor: 'rgba(236, 253, 245, 0.4)',
                                    }}>
                                        {totalHe}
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

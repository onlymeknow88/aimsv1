import React, { useState, useCallback, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import axios from 'axios';
import { Save, Plus, Trash2, AlertCircle, Loader2, Info, SlidersHorizontal, Calendar } from 'lucide-react';
import FieldLeadershipLayout from '@FLS/Layouts/FieldLeadershipLayout';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

const EMPTY_ROW = {
    id: null,
    slug: '',
    safety_accountability_program: '',
    period: 'month',
    dept_head_target: 0,
    foreman_supervisor_target: 0,
    section_head_target: 0,
    non_staff_target: 0,
    employee_target: 0,
    is_active: true,
};

function slugify(text) {
    return String(text)
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 80);
}

export default function SapSetup({ defaultYear }) {
    const [year, setYear] = useState(defaultYear || new Date().getFullYear());
    const [rows, setRows] = useState([]);
    const [loading, setLoading] = useState(false);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState(null);
    const [info, setInfo] = useState(null);

    const fetchSetup = useCallback(async () => {
        setLoading(true);
        setError(null);
        try {
            const res = await axios.get('/api/field-leadership/sap/setup', { params: { year } });
            const data = res.data?.result?.data ?? [];
            setRows(data.length ? data : [{ ...EMPTY_ROW }]);
        } catch (err) {
            setError(err.response?.data?.meta?.message || 'Gagal memuat setup target.');
        } finally {
            setLoading(false);
        }
    }, [year]);

    useEffect(() => {
        fetchSetup();
    }, [fetchSetup]);

    const updateRow = (index, field, value) => {
        setRows((prev) => prev.map((r, i) => (i === index ? { ...r, [field]: value } : r)));
    };

    const addRow = () => setRows((prev) => [...prev, { ...EMPTY_ROW }]);

    const removeRow = (index) => {
        setRows((prev) => (prev.length === 1 ? [{ ...EMPTY_ROW }] : prev.filter((_, i) => i !== index)));
    };

    const handleSave = async () => {
        setSaving(true);
        setError(null);
        setInfo(null);
        try {
            const payload = {
                year,
                rows: rows
                    .filter((r) => r.safety_accountability_program?.trim())
                    .map((r) => ({
                        id: r.id,
                        slug: r.slug || slugify(r.safety_accountability_program),
                        safety_accountability_program: r.safety_accountability_program,
                        period: r.period || 'month',
                        dept_head_target: Number(r.dept_head_target) || 0,
                        foreman_supervisor_target: Number(r.foreman_supervisor_target) || 0,
                        section_head_target: Number(r.section_head_target) || 0,
                        non_staff_target: Number(r.non_staff_target) || Number(r.employee_target) || 0,
                        employee_target: Number(r.non_staff_target) || Number(r.employee_target) || 0,
                        is_active: !!r.is_active,
                    })),
            };

            if (payload.rows.length === 0) {
                setError('Isi minimal satu program sebelum menyimpan.');
                return;
            }

            const res = await axios.post('/api/field-leadership/sap/setup/bulk', payload);
            setInfo(res.data?.meta?.message || 'Setup berhasil disimpan.');
            await fetchSetup();
        } catch (err) {
            const errs = err.response?.data?.errors;
            setError(
                err.response?.data?.meta?.message ||
                    (errs ? Object.values(errs).flat().join(' ') : 'Gagal menyimpan setup.')
            );
        } finally {
            setSaving(false);
        }
    };

    return (
        <FieldLeadershipLayout>
            <Head title="Setup Target SAP — Field Leadership" />

            <style dangerouslySetInnerHTML={{__html: `
                .setup-num-input::-webkit-inner-spin-button,
                .setup-num-input::-webkit-outer-spin-button {
                    -webkit-appearance: none !important;
                    margin: 0 !important;
                }
                .setup-num-input {
                    -moz-appearance: textfield !important;
                }
            `}} />

            {/* Standard FieldLeadership Header */}
            <div style={{ marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                    <SlidersHorizontal size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>
                        Setup Target SAP
                    </h1>
                </div>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', margin: 0 }}>
                    Bobot target per program untuk tiap kategori grade. Nilai ini dikalikan rasio kehadiran.
                </p>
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
                {info && (
                    <div style={{
                        backgroundColor: '#f0fdf4',
                        border: '1px solid #bbf7d0',
                        borderRadius: '6px',
                        padding: '8px 12px',
                        marginTop: '12px',
                        fontSize: '12px',
                        color: '#15803d',
                        fontWeight: 600,
                    }}>
                        {info}
                    </div>
                )}
            </div>

            {/* Toolbar */}
            <div style={{
                backgroundColor: 'var(--card-bg, #fff)',
                border: '1px solid var(--border-color, #E7ECF3)',
                borderRadius: '8px',
                padding: '12px 16px',
                marginBottom: '16px',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
                display: 'flex',
                flexWrap: 'wrap',
                alignItems: 'center',
                justifyContent: 'space-between',
                gap: '10px',
            }}>
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: '6px',
                    backgroundColor: '#fff',
                    border: '1px solid var(--border-color, #cbd5e1)',
                    borderRadius: '6px',
                    padding: '0 10px',
                    height: '36px',
                }}>
                    <Calendar size={14} style={{ color: 'var(--text-muted, #94a3b8)' }} />
                    <select
                        value={year}
                        onChange={(e) => setYear(Number(e.target.value))}
                        style={{
                            border: 'none',
                            background: 'transparent',
                            fontSize: '12px',
                            fontWeight: 600,
                            color: 'var(--text-primary, #1E293B)',
                            outline: 'none',
                            cursor: 'pointer',
                        }}
                    >
                        {[0, 1, 2].map((offset) => {
                            const y = new Date().getFullYear() - offset;
                            return (
                                <option key={y} value={y}>
                                    {y}
                                </option>
                            );
                        })}
                    </select>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <button
                        onClick={addRow}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            height: '36px',
                            padding: '0 12px',
                            borderRadius: '6px',
                            border: '1px solid var(--border-color, #cbd5e1)',
                            backgroundColor: '#fff',
                            color: 'var(--text-secondary, #64748b)',
                            fontSize: '11px',
                            fontWeight: 600,
                            cursor: 'pointer',
                        }}
                    >
                        <Plus size={13} />
                        Tambah Program
                    </button>

                    <button
                        onClick={handleSave}
                        disabled={saving || loading}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            height: '36px',
                            padding: '0 14px',
                            borderRadius: '6px',
                            border: 'none',
                            backgroundColor: 'var(--primary, #153B73)',
                            color: '#fff',
                            fontSize: '11px',
                            fontWeight: 600,
                            cursor: (saving || loading) ? 'not-allowed' : 'pointer',
                            opacity: (saving || loading) ? 0.7 : 1,
                        }}
                    >
                        {saving ? <Loader2 size={13} className="animate-spin" /> : <Save size={13} />}
                        Simpan Semua
                    </button>
                </div>
            </div>

            {/* Table Container */}
            <div style={{
                backgroundColor: 'var(--card-bg, #fff)',
                border: '1px solid var(--border-color, #E7ECF3)',
                borderRadius: '8px',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
                overflow: 'hidden',
                marginBottom: '14px',
            }}>
                <div style={{ width: '100%', overflowX: 'auto', WebkitOverflowScrolling: 'touch' }}>
                    <Table style={{ fontSize: '12px', minWidth: '880px', borderCollapse: 'collapse' }}>
                        <TableHeader style={{ backgroundColor: 'var(--header-bg, #f8fafc)' }}>
                            <TableRow style={{ borderBottom: '1px solid var(--border-color, #E7ECF3)' }}>
                                <TableHead style={{ padding: '10px 14px', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em' }}>
                                    Program
                                </TableHead>
                                <TableHead style={{ padding: '10px 10px', textAlign: 'center', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em', width: '110px' }}>
                                    Periode
                                </TableHead>
                                <TableHead style={{ padding: '10px 10px', textAlign: 'center', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em', width: '120px' }}>
                                    Dept. Head / Div Head
                                </TableHead>
                                <TableHead style={{ padding: '10px 10px', textAlign: 'center', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em', width: '110px' }}>
                                    Section Head
                                </TableHead>
                                <TableHead style={{ padding: '10px 10px', textAlign: 'center', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em', width: '130px' }}>
                                    Foreman & Supervisor
                                </TableHead>
                                <TableHead style={{ padding: '10px 10px', textAlign: 'center', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em', width: '110px' }}>
                                    Non Staff
                                </TableHead>
                                <TableHead style={{ padding: '10px 10px', textAlign: 'center', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em', width: '70px' }}>
                                    Aktif
                                </TableHead>
                                <TableHead style={{ padding: '10px 10px', width: '48px' }} />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {loading && (
                                <TableRow>
                                    <TableCell colSpan={8} style={{ padding: '48px', textAlign: 'center', color: 'var(--text-secondary, #64748b)' }}>
                                        <Loader2 size={18} className="mx-auto animate-spin" style={{ display: 'inline-block', marginBottom: '6px' }} />
                                        <div>Memuat data setup target...</div>
                                    </TableCell>
                                </TableRow>
                            )}

                            {!loading &&
                                rows.map((row, i) => (
                                    <TableRow key={row.id || `new-${i}`} style={{ borderBottom: '1px solid var(--border-color, #f1f5f9)' }} className="hover:bg-slate-50">
                                        <TableCell style={{ padding: '8px 14px' }}>
                                            <input
                                                value={row.safety_accountability_program}
                                                onChange={(e) =>
                                                    updateRow(i, 'safety_accountability_program', e.target.value)
                                                }
                                                placeholder="Nama program K3…"
                                                style={{
                                                    width: '100%',
                                                    height: '32px',
                                                    borderRadius: '4px',
                                                    border: '1px solid #cbd5e1',
                                                    padding: '0 8px',
                                                    fontSize: '12px',
                                                    boxSizing: 'border-box',
                                                }}
                                            />
                                        </TableCell>

                                        <TableCell style={{ padding: '8px 6px', textAlign: 'center', width: '110px' }}>
                                            <select
                                                value={row.period === 'week' ? 'week' : 'month'}
                                                onChange={(e) => updateRow(i, 'period', e.target.value)}
                                                style={{
                                                    width: '100%',
                                                    height: '32px',
                                                    borderRadius: '6px',
                                                    border: '1px solid #cbd5e1',
                                                    padding: '0 8px',
                                                    fontSize: '12px',
                                                    fontWeight: 600,
                                                    backgroundColor: '#fff',
                                                    color: '#1e293b',
                                                    boxSizing: 'border-box',
                                                    cursor: 'pointer',
                                                    outline: 'none',
                                                }}
                                            >
                                                <option value="month">Bulan</option>
                                                <option value="week">Week</option>
                                            </select>
                                        </TableCell>

                                        {['dept_head_target', 'section_head_target', 'foreman_supervisor_target', 'non_staff_target'].map((field) => {
                                            const val = row[field] !== undefined ? row[field] : (field === 'non_staff_target' ? (row.employee_target || 0) : 0);
                                            return (
                                                <TableCell key={field} style={{ padding: '8px 6px', textAlign: 'center' }}>
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        max="999"
                                                        step="0.5"
                                                        value={val}
                                                        onChange={(e) => updateRow(i, field, e.target.value)}
                                                        className="setup-num-input"
                                                        style={{
                                                            width: '74px',
                                                            height: '32px',
                                                            borderRadius: '6px',
                                                            border: '1px solid #cbd5e1',
                                                            textAlign: 'center',
                                                            fontSize: '12px',
                                                            fontWeight: 600,
                                                            boxSizing: 'border-box',
                                                            outline: 'none',
                                                        }}
                                                    />
                                                </TableCell>
                                            );
                                        })}

                                        <TableCell style={{ padding: '8px 6px', textAlign: 'center' }}>
                                            <input
                                                type="checkbox"
                                                checked={!!row.is_active}
                                                onChange={(e) => updateRow(i, 'is_active', e.target.checked)}
                                                style={{ width: '16px', height: '16px', cursor: 'pointer' }}
                                            />
                                        </TableCell>

                                        <TableCell style={{ padding: '8px 6px', textAlign: 'center' }}>
                                            <button
                                                onClick={() => removeRow(i)}
                                                style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#94a3b8' }}
                                                className="hover:text-red-600"
                                                title="Hapus program"
                                            >
                                                <Trash2 size={14} />
                                            </button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                        </TableBody>
                    </Table>
                </div>
            </div>

            <div style={{
                display: 'flex',
                alignItems: 'flex-start',
                gap: '8px',
                borderRadius: '6px',
                backgroundColor: '#eff6ff',
                border: '1px solid #bfdbfe',
                padding: '12px 14px',
                fontSize: '11px',
                color: '#1e40af',
                lineHeight: 1.5,
            }}>
                <Info size={14} style={{ flexShrink: 0, marginTop: '2px', color: '#2563eb' }} />
                <div>
                    <strong>Bobot ≠ target akhir.</strong> Target bulanan = (hari hadir ÷ hari dalam bulan) × bobot. Contoh: bobot Foreman/Spv 8, hadir 22 dari 31 hari → target Januari ≈ 5,7 observasi. Target yang sudah diset manual per karyawan tetap diutamakan dan tidak dihitung ulang.
                </div>
            </div>
        </FieldLeadershipLayout>
    );
}

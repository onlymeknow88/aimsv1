import React, { useState, useCallback, useEffect, useMemo } from 'react';
import { Head } from '@inertiajs/react';
import axios from 'axios';
import {
    Search,
    RefreshCw,
    AlertCircle,
    CheckCircle2,
    Loader2,
    Users,
    Layers,
    Info,
    X,
    Calendar,
} from 'lucide-react';
import FieldLeadershipLayout from '@FLS/Layouts/FieldLeadershipLayout';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import TablePagination from '@/Components/TablePagination';

const GRADE_OPTIONS = [
    { value: 'dept_head', label: 'Dept. Head / Div Head' },
    { value: 'foreman_supervisor', label: 'Foreman & Supervisor' },
    { value: 'section_head', label: 'Section Head' },
    { value: 'non_staff', label: 'Non Staff' },
];

export default function SapGrade({ defaultYear }) {
    const [year, setYear] = useState(defaultYear || new Date().getFullYear());
    const [search, setSearch] = useState('');
    const [mappedFilter, setMappedFilter] = useState('');
    const [gradeFilter, setGradeFilter] = useState('');
    const [page, setPage] = useState(1);

    const [rows, setRows] = useState([]);
    const [summary, setSummary] = useState(null);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, per_page: 25, total: 0 });
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);
    const [syncSuccess, setSyncSuccess] = useState(null);
    const [syncingPica, setSyncingPica] = useState(false);
    const [savedId, setSavedId] = useState(null);

    // Modal isi massal
    const [bulkOpen, setBulkOpen] = useState(false);
    const [bulkGrades, setBulkGrades] = useState([]);
    const [bulkForm, setBulkForm] = useState({ filter_grade: '', grade_code: 'foreman_supervisor', only_unmapped: true });
    const [bulkSaving, setBulkSaving] = useState(false);

    const fetchGrades = useCallback(async () => {
        setLoading(true);
        setError(null);
        try {
            const res = await axios.get('/api/field-leadership/sap/grades', {
                params: { year, search, page, per_page: 25, mapped: mappedFilter, grade_code: gradeFilter },
            });
            const result = res.data?.result ?? {};
            setRows(result.data ?? []);
            setSummary(result.summary ?? null);
            setPagination(result.pagination ?? { current_page: 1, last_page: 1, per_page: 25, total: 0 });
        } catch (err) {
            setError(err.response?.data?.meta?.message || 'Gagal memuat data pemetaan grade.');
        } finally {
            setLoading(false);
        }
    }, [year, search, page, mappedFilter, gradeFilter]);

    useEffect(() => {
        fetchGrades();
    }, [fetchGrades]);

    const handleSyncPicaPengawas = async () => {
        setSyncingPica(true);
        setError(null);
        setSyncSuccess(null);
        try {
            const res = await axios.post('/api/field-leadership/sap/grades/sync-pica-pengawas', { year });
            setSyncSuccess(res.data?.meta?.message || 'Sinkronisasi role PICA Pengawas selesai.');
        } catch (err) {
            setError(err.response?.data?.meta?.message || 'Gagal menyinkronkan role PICA Pengawas.');
        } finally {
            setSyncingPica(false);
        }
    };

    const handleGradeChange = async (employeeId, gradeCode) => {
        const previous = rows.find((r) => r.employee_id === employeeId)?.grade_code ?? null;

        setRows((prev) =>
            prev.map((r) =>
                r.employee_id === employeeId
                    ? { ...r, grade_code: gradeCode || null, is_mapped: !!gradeCode }
                    : r
            )
        );

        try {
            await axios.put('/api/field-leadership/sap/grades', {
                employee_id: employeeId,
                year,
                grade_code: gradeCode || null,
            });
            setSavedId(employeeId);
            setTimeout(() => setSavedId(null), 1000);
        } catch (err) {
            setRows((prev) =>
                prev.map((r) =>
                    r.employee_id === employeeId
                        ? { ...r, grade_code: previous, is_mapped: !!previous }
                        : r
                )
            );
            setError(err.response?.data?.meta?.message || 'Gagal menyimpan grade.');
        }
    };

    const openBulk = async () => {
        setBulkOpen(true);
        setBulkForm({ filter_grade: '', grade_code: 'foreman_supervisor', only_unmapped: true });

        if (bulkGrades.length === 0) {
            try {
                const res = await axios.get('/api/field-leadership/sap/grades/options', { params: { year } });
                setBulkGrades(res.data?.result?.grades ?? []);
            } catch (err) {
                setError(err.response?.data?.meta?.message || 'Gagal memuat daftar jabatan.');
            }
        }
    };

    const submitBulk = async () => {
        if (!bulkForm.filter_grade) {
            setError('Pilih jabatan yang akan dipetakan.');
            return;
        }

        setBulkSaving(true);
        setError(null);
        try {
            const res = await axios.put('/api/field-leadership/sap/grades/bulk', {
                year,
                grade_code: bulkForm.grade_code,
                filter_grade: bulkForm.filter_grade,
                only_unmapped: bulkForm.only_unmapped,
            });
            const affected = res.data?.result?.affected ?? 0;
            setBulkOpen(false);
            await fetchGrades();
            setError(null);
            setSavedId(`bulk-${affected}`);
            setTimeout(() => setSavedId(null), 2500);
        } catch (err) {
            setError(err.response?.data?.meta?.message || 'Gagal mengisi massal.');
        } finally {
            setBulkSaving(false);
        }
    };

    const progress = useMemo(() => {
        if (!summary || !summary.total_employees) return 0;
        return Math.round((summary.mapped / summary.total_employees) * 100);
    }, [summary]);

    return (
        <FieldLeadershipLayout>
            <Head title="Pemetaan Grade SAP — Field Leadership" />

            {/* Standard FieldLeadership Header */}
            <div style={{ marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                    <Users size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>
                        Pemetaan Grade SAP
                    </h1>
                </div>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', margin: 0 }}>
                    Tetapkan kategori jabatan (Dept. Head / Div Head, Foreman & Supervisor, Section Head, Non Staff) tiap karyawan. Kategori ini menentukan bobot target yang dipakai dalam perhitungan.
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
                {syncSuccess && (
                    <div style={{
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        backgroundColor: '#ecfdf5',
                        border: '1px solid #a7f3d0',
                        borderRadius: '6px',
                        padding: '8px 12px',
                        marginTop: '12px',
                        fontSize: '12px',
                        color: '#059669',
                    }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <CheckCircle2 size={14} />
                            <span>{syncSuccess}</span>
                        </div>
                        <button
                            onClick={() => setSyncSuccess(null)}
                            style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#059669' }}
                        >
                            ✕
                        </button>
                    </div>
                )}
            </div>

            {/* Progres Pemetaan Card */}
            {summary && (
                <div style={{
                    backgroundColor: 'var(--card-bg, #fff)',
                    border: '1px solid var(--border-color, #E7ECF3)',
                    borderRadius: '8px',
                    padding: '14px 16px',
                    marginBottom: '16px',
                    boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
                }}>
                    <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: '8px', fontSize: '12px', marginBottom: '8px' }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                            <span style={{ fontWeight: 600, color: 'var(--text-primary, #0f172a)' }}>
                                {summary.mapped} dari {summary.total_employees} karyawan sudah dipetakan
                            </span>
                            {summary.unmapped > 0 ? (
                                <span style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '4px',
                                    backgroundColor: '#fffbeb',
                                    color: '#b45309',
                                    border: '1px solid #fde68a',
                                    padding: '1px 7px',
                                    borderRadius: '9999px',
                                    fontSize: '11px',
                                    fontWeight: 600,
                                }}>
                                    <AlertCircle size={11} /> {summary.unmapped} belum
                                </span>
                            ) : (
                                <span style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '4px',
                                    backgroundColor: '#ecfdf5',
                                    color: '#059669',
                                    border: '1px solid #a7f3d0',
                                    padding: '1px 7px',
                                    borderRadius: '9999px',
                                    fontSize: '11px',
                                    fontWeight: 600,
                                }}>
                                    <CheckCircle2 size={11} /> lengkap
                                </span>
                            )}
                        </div>

                        <div style={{ display: 'flex', alignItems: 'center', gap: '10px', fontSize: '11px', color: 'var(--text-secondary, #64748b)' }}>
                            {summary.by_code?.map((c) => (
                                <span key={c.grade_code} style={{ textTransform: 'uppercase' }}>
                                    {c.grade_code.replace('_', ' ')}: <strong>{c.total}</strong>
                                </span>
                            ))}
                        </div>
                    </div>

                    <div style={{ width: '100%', height: '6px', borderRadius: '9999px', backgroundColor: '#f1f5f9', overflow: 'hidden' }}>
                        <div
                            style={{
                                width: `${progress}%`,
                                height: '100%',
                                borderRadius: '9999px',
                                backgroundColor: progress === 100 ? '#10b981' : 'var(--primary, #153B73)',
                                transition: 'width 0.3s ease',
                            }}
                        />
                    </div>
                </div>
            )}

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
                <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: '8px' }}>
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
                            onChange={(e) => {
                                setYear(Number(e.target.value));
                                setPage(1);
                            }}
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

                    <div style={{ position: 'relative', minWidth: '220px' }}>
                        <Search size={14} style={{ position: 'absolute', left: '10px', top: '11px', color: 'var(--text-muted, #94a3b8)' }} />
                        <input
                            value={search}
                            onChange={(e) => {
                                setSearch(e.target.value);
                                setPage(1);
                            }}
                            placeholder="Cari nama / NIK / jabatan…"
                            style={{
                                width: '100%',
                                height: '36px',
                                borderRadius: '6px',
                                border: '1px solid var(--border-color, #cbd5e1)',
                                padding: '0 12px 0 32px',
                                fontSize: '12px',
                                color: 'var(--text-primary, #1E293B)',
                                backgroundColor: '#fff',
                                outline: 'none',
                                boxSizing: 'border-box',
                            }}
                        />
                    </div>

                    <select
                        value={mappedFilter}
                        onChange={(e) => {
                            setMappedFilter(e.target.value);
                            setPage(1);
                        }}
                        style={{
                            height: '36px',
                            borderRadius: '6px',
                            border: '1px solid var(--border-color, #cbd5e1)',
                            padding: '0 10px',
                            fontSize: '12px',
                            color: 'var(--text-primary, #1E293B)',
                            backgroundColor: '#fff',
                            cursor: 'pointer',
                        }}
                    >
                        <option value="">Semua status</option>
                        <option value="unmapped">Belum dipetakan</option>
                        <option value="mapped">Sudah dipetakan</option>
                    </select>

                    <select
                        value={gradeFilter}
                        onChange={(e) => {
                            setGradeFilter(e.target.value);
                            setPage(1);
                        }}
                        style={{
                            height: '36px',
                            borderRadius: '6px',
                            border: '1px solid var(--border-color, #cbd5e1)',
                            padding: '0 10px',
                            fontSize: '12px',
                            color: 'var(--text-primary, #1E293B)',
                            backgroundColor: '#fff',
                            cursor: 'pointer',
                        }}
                    >
                        <option value="">Semua grade SAP</option>
                        {GRADE_OPTIONS.map((g) => (
                            <option key={g.value} value={g.value}>
                                {g.label}
                            </option>
                        ))}
                    </select>

                    <button
                        onClick={fetchGrades}
                        disabled={loading}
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
                            cursor: loading ? 'not-allowed' : 'pointer',
                            opacity: loading ? 0.6 : 1,
                        }}
                    >
                        <RefreshCw size={12} className={loading ? 'animate-spin' : ''} />
                        Muat Ulang
                    </button>

                    <button
                        onClick={handleSyncPicaPengawas}
                        disabled={syncingPica || year !== new Date().getFullYear()}
                        title={year !== new Date().getFullYear() ? 'Hanya tersedia untuk tahun berjalan' : 'Centang role PICA Pengawas untuk seluruh Foreman & Supervisor'}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            height: '36px',
                            padding: '0 12px',
                            borderRadius: '6px',
                            border: '1px solid #a7f3d0',
                            backgroundColor: '#ecfdf5',
                            color: '#047857',
                            fontSize: '11px',
                            fontWeight: 600,
                            cursor: syncingPica || year !== new Date().getFullYear() ? 'not-allowed' : 'pointer',
                            opacity: syncingPica || year !== new Date().getFullYear() ? 0.55 : 1,
                        }}
                    >
                        {syncingPica ? <Loader2 size={13} className="animate-spin" /> : <CheckCircle2 size={13} />}
                        Sinkronkan PICA Pengawas
                    </button>

                    <button
                        onClick={openBulk}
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
                            cursor: 'pointer',
                        }}
                    >
                        <Layers size={13} />
                        Isi Massal
                    </button>
                </div>

                <div style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '6px',
                    fontSize: '11px',
                    color: 'var(--text-secondary, #64748b)',
                    fontWeight: 600,
                }}>
                    <Users size={14} style={{ color: 'var(--text-muted, #94a3b8)' }} />
                    <span>Total: <strong>{pagination.total ?? 0}</strong> personil</span>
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
                    <Table style={{ fontSize: '12px', minWidth: '850px', borderCollapse: 'collapse' }}>
                        <TableHeader style={{ backgroundColor: 'var(--header-bg, #f8fafc)' }}>
                            <TableRow style={{ borderBottom: '1px solid var(--border-color, #E7ECF3)' }}>
                                <TableHead style={{ padding: '10px 14px', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em', minWidth: '200px' }}>
                                    Nama
                                </TableHead>
                                <TableHead style={{ padding: '10px 12px', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em', minWidth: '180px' }}>
                                    Jabatan
                                </TableHead>
                                <TableHead style={{ padding: '10px 12px', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em', minWidth: '160px' }}>
                                    Departemen
                                </TableHead>
                                <TableHead style={{ padding: '10px 14px', fontWeight: 700, fontSize: '11px', color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.03em', width: '180px' }}>
                                    Grade SAP
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {loading && rows.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={4} style={{ padding: '48px', textAlign: 'center', color: 'var(--text-secondary, #64748b)' }}>
                                        <Loader2 size={18} className="mx-auto animate-spin" style={{ display: 'inline-block', marginBottom: '6px' }} />
                                        <div>Memuat data pemetaan grade...</div>
                                    </TableCell>
                                </TableRow>
                            )}

                            {!loading && rows.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={4} style={{ padding: '48px', textAlign: 'center', color: 'var(--text-secondary, #64748b)' }}>
                                        Tidak ada data personil untuk filter ini.
                                    </TableCell>
                                </TableRow>
                            )}

                            {rows.map((row) => (
                                <TableRow key={row.employee_id} style={{ borderBottom: '1px solid var(--border-color, #f1f5f9)' }} className="hover:bg-slate-50">
                                    <TableCell style={{ padding: '8px 14px' }}>
                                        <div style={{ fontWeight: 600, color: 'var(--text-primary, #0f172a)', fontSize: '12px', lineHeight: 1.3 }}>
                                            {row.name}
                                        </div>
                                        <div style={{ fontSize: '11px', color: 'var(--text-muted, #94a3b8)', marginTop: '2px' }}>
                                            NIK: {row.employee_number || '-'}
                                        </div>
                                    </TableCell>
                                    <TableCell style={{ padding: '8px 12px', color: 'var(--text-primary, #334155)', fontSize: '12px' }}>
                                        {row.position || '-'}
                                    </TableCell>
                                    <TableCell style={{ padding: '8px 12px', color: 'var(--text-secondary, #64748b)', fontSize: '12px' }}>
                                        {row.department_name || '-'}
                                    </TableCell>
                                    <TableCell style={{ padding: '8px 14px' }}>
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                                            <select
                                                value={row.grade_code || ''}
                                                onChange={(e) => handleGradeChange(row.employee_id, e.target.value)}
                                                style={{
                                                    height: '30px',
                                                    borderRadius: '4px',
                                                    border: row.grade_code ? '1px solid #cbd5e1' : '1px solid #fde68a',
                                                    backgroundColor: row.grade_code ? '#fff' : '#fffbeb',
                                                    color: row.grade_code ? 'var(--text-primary, #0f172a)' : '#b45309',
                                                    padding: '0 8px',
                                                    fontSize: '11px',
                                                    fontWeight: 600,
                                                    cursor: 'pointer',
                                                    outline: 'none',
                                                }}
                                            >
                                                <option value="">— Belum Dipetakan —</option>
                                                {GRADE_OPTIONS.map((g) => (
                                                    <option key={g.value} value={g.value}>
                                                        {g.label}
                                                    </option>
                                                ))}
                                            </select>

                                            {savedId === row.employee_id && (
                                                <CheckCircle2 size={14} style={{ color: '#10b981' }} />
                                            )}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                {/* Pagination */}
                <TablePagination
                    pagination={pagination}
                    onPageChange={setPage}
                />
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
                    <strong>Penetapan grade bukan otomatis.</strong> Dua karyawan dengan jabatan supervisor bisa berbeda kategori — Dept Head bila menjabat kepala departemen, Foreman/Supervisor bila bukan.
                </div>
            </div>

            {/* Modal Isi Massal */}
            {bulkOpen && (
                <div style={{
                    position: 'fixed',
                    inset: 0,
                    backgroundColor: 'rgba(15, 23, 42, 0.5)',
                    backdropFilter: 'blur(3px)',
                    zIndex: 100,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    padding: '16px',
                }}>
                    <div style={{
                        backgroundColor: '#fff',
                        borderRadius: '8px',
                        maxWidth: '440px',
                        width: '100%',
                        padding: '24px',
                        boxShadow: 'var(--shadow-lg, 0 10px 15px -3px rgba(0, 0, 0, 0.1))',
                        border: '1px solid var(--border-color, #E7ECF3)',
                    }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px' }}>
                            <div>
                                <h2 style={{ fontSize: '16px', fontWeight: 700, color: 'var(--text-primary, #0f172a)', margin: 0 }}>
                                    Isi Massal Grade SAP
                                </h2>
                                <p style={{ fontSize: '11px', color: 'var(--text-secondary, #64748b)', margin: '2px 0 0 0' }}>
                                    Tetapkan kategori SAP ke banyak karyawan sekaligus.
                                </p>
                            </div>
                            <button
                                onClick={() => setBulkOpen(false)}
                                style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: 'var(--text-muted, #94a3b8)' }}
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <div style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
                            <div>
                                <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: '#334155', marginBottom: '6px' }}>
                                    Jabatan (dari data HR)
                                </label>
                                <select
                                    value={bulkForm.filter_grade}
                                    onChange={(e) =>
                                        setBulkForm((f) => ({ ...f, filter_grade: e.target.value }))
                                    }
                                    style={{
                                        width: '100%',
                                        height: '38px',
                                        borderRadius: '6px',
                                        border: '1px solid #cbd5e1',
                                        padding: '0 10px',
                                        fontSize: '12px',
                                        color: '#0f172a',
                                        backgroundColor: '#fff',
                                    }}
                                >
                                    <option value="">— Pilih Jabatan —</option>
                                    {bulkGrades.map((g) => (
                                        <option key={g.key} value={g.key}>
                                            {g.grade || '(tanpa jabatan)'} — {g.total} orang
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: '#334155', marginBottom: '6px' }}>
                                    Kategori SAP
                                </label>
                                <select
                                    value={bulkForm.grade_code}
                                    onChange={(e) =>
                                        setBulkForm((f) => ({ ...f, grade_code: e.target.value }))
                                    }
                                    style={{
                                        width: '100%',
                                        height: '38px',
                                        borderRadius: '6px',
                                        border: '1px solid #cbd5e1',
                                        padding: '0 10px',
                                        fontSize: '12px',
                                        color: '#0f172a',
                                        backgroundColor: '#fff',
                                    }}
                                >
                                    {GRADE_OPTIONS.map((g) => (
                                        <option key={g.value} value={g.value}>
                                            {g.label}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <label style={{ display: 'flex', alignItems: 'flex-start', gap: '8px', fontSize: '12px', color: '#334155', cursor: 'pointer' }}>
                                <input
                                    type="checkbox"
                                    checked={bulkForm.only_unmapped}
                                    onChange={(e) =>
                                        setBulkForm((f) => ({ ...f, only_unmapped: e.target.checked }))
                                    }
                                    style={{ marginTop: '2px' }}
                                />
                                <span>
                                    Hanya yang belum dipetakan
                                    <span style={{ display: 'block', fontSize: '10px', color: '#94a3b8' }}>
                                        Jangan centang bila ingin menimpa pemetaan yang sudah ada.
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', marginTop: '20px' }}>
                            <button
                                onClick={() => setBulkOpen(false)}
                                style={{
                                    padding: '8px 16px',
                                    borderRadius: '6px',
                                    border: '1px solid #cbd5e1',
                                    backgroundColor: '#fff',
                                    fontSize: '12px',
                                    fontWeight: 600,
                                    color: '#64748b',
                                    cursor: 'pointer',
                                }}
                            >
                                Batal
                            </button>
                            <button
                                onClick={submitBulk}
                                disabled={bulkSaving}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    padding: '8px 16px',
                                    borderRadius: '6px',
                                    border: 'none',
                                    backgroundColor: 'var(--primary, #153B73)',
                                    color: '#fff',
                                    fontSize: '12px',
                                    fontWeight: 600,
                                    cursor: bulkSaving ? 'not-allowed' : 'pointer',
                                    opacity: bulkSaving ? 0.7 : 1,
                                }}
                            >
                                {bulkSaving && <Loader2 size={13} className="animate-spin" />}
                                Terapkan
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </FieldLeadershipLayout>
    );
}

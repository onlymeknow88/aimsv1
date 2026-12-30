import React, { useMemo, useState } from 'react';
import { Head } from '@inertiajs/react';
import axios from 'axios';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    Loader2,
    Plus,
    RefreshCw,
    Search,
    SlidersHorizontal,
    UploadCloud,
    X,
} from 'lucide-react';
import PicaLayout from '../../Layouts/PicaLayout';
import SearchableSelect from '@/Components/SearchableSelect';
import TablePagination from '@/Components/TablePagination';
import ActiveDocumentTable, { PICA_COLUMNS, DEFAULT_VISIBLE_COLUMNS } from './Partials/ActiveDocumentTable';
import PicaImportModal from './Partials/PicaImportModal';
import { STATUS_LABELS } from './Partials/StatusBadge';
import useActiveDocument from './Hooks/useActiveDocument';
import { buildActiveDocumentQueryParams, hasActiveDocumentFilters } from '@PICA/Utils/activeDocumentFilters';
import {
    DropdownMenu,
    DropdownMenuTrigger,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuCheckboxItem,
} from '@/Components/ui/dropdown-menu';

const SOURCES = [
    'Audit',
    'Field Leadership',
    'Inspeksi',
    'Meeting',
    'Monitoring',
    'NCR Report',
    'OSPEK',
    'Investigasi Kecelakaan',
    'Tujuan, Sasaran & Program',
];

const TYPES = [
    'Internal Audit',
    'Eksternal Audit',
    'Plan Task Observation (PTO)',
    'Take Time Talk (TTT)',
    'Hazard Report (HR)',
    'Inspeksi',
    'Meeting',
    'Monitoring - IHOH',
    'Monitoring - ENV',
    'NCR Report',
    'OSPEK',
    'Investigasi Kecelakaan',
    'Tujuan, Sasaran & Program',
];

const DEFAULT_TYPES_BY_SOURCE = {
    'Audit': ['Internal Audit', 'Eksternal Audit'],
    'Field Leadership': ['Plan Task Observation (PTO)', 'Take Time Talk (TTT)', 'Hazard Report (HR)'],
    'Inspeksi': ['Inspeksi'],
    'Meeting': ['Meeting'],
    'Monitoring': ['Monitoring - IHOH', 'Monitoring - ENV'],
    'NCR Report': ['NCR Report'],
    'OSPEK': ['OSPEK'],
    'Investigasi Kecelakaan': ['Investigasi Kecelakaan'],
    'Tujuan, Sasaran & Program': ['Tujuan, Sasaran & Program'],
};

const STATUSES = ['Open', 'On Review PJA', 'On Review CRS', 'Overdue', 'Closed'];

const MONTHS = [
    { value: '1', label: 'Januari' },
    { value: '2', label: 'Februari' },
    { value: '3', label: 'Maret' },
    { value: '4', label: 'April' },
    { value: '5', label: 'Mei' },
    { value: '6', label: 'Juni' },
    { value: '7', label: 'Juli' },
    { value: '8', label: 'Agustus' },
    { value: '9', label: 'September' },
    { value: '10', label: 'Oktober' },
    { value: '11', label: 'November' },
    { value: '12', label: 'Desember' },
];

const currentYear = new Date().getFullYear();
const YEARS = Array.from({ length: 7 }, (_, i) => String(currentYear - 3 + i));

export default function ActiveDocumentIndex() {
    const {
        documents, pagination, loading,
        departments, locations,
        search, setSearch,
        status, setStatus,
        source, setSource,
        type, setType,
        month, setMonth,
        year, setYear,
        dateFrom, setDateFrom,
        dateTo, setDateTo,
        locationId, setLocationId,
        departmentIds, setDepartmentIds,
        limit, setLimit,
        page, setPage,
        resetFilters,
        refresh,
    } = useActiveDocument();

    const locationOptions = useMemo(() => [
        { id: '', name: 'Semua Lokasi' },
        ...locations.map(l => ({ id: l.id, name: l.name })),
    ], [locations]);

    const departmentOptions = useMemo(
        () => departments.map(d => ({ id: d.id, name: d.name })),
        [departments]
    );

    const [selectedIds, setSelectedIds] = useState([]);
    const [visibleColumns, setVisibleColumns] = useState(DEFAULT_VISIBLE_COLUMNS);
    const [batchLoading, setBatchLoading]     = useState(false);
    const [importModalOpen, setImportModalOpen] = useState(false);
    const [exportLoading, setExportLoading]   = useState(false);

    const handleExportExcel = async () => {
        try {
            setExportLoading(true);
            const params = buildActiveDocumentQueryParams({
                search,
                status,
                source,
                type,
                year,
                month,
                dateFrom,
                dateTo,
                locationId,
                departmentIds,
            });

            const res = await axios.get('/api/pica/export-active', {
                params,
                responseType: 'blob',
            });

            const filename = `PICA_Active_Documents_${new Date().toISOString().slice(0, 10)}.xlsx`;
            const url = window.URL.createObjectURL(new Blob([res.data]));
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', filename);
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            console.error('Export error:', err);
            alert('Gagal mengekspor dokumen PICA ke Excel.');
        } finally {
            setExportLoading(false);
        }
    };

    const handleBatchClose = async () => {
        if (!selectedIds.length) return;
        if (!confirm(`Tutup (Close) ${selectedIds.length} dokumen PICA terpilih secara serentak?`)) return;
        setBatchLoading(true);
        try {
            const res = await axios.post('/api/pica/documents/batch-approval', {
                ids: selectedIds,
                action: 'close',
            });
            const result = res.data?.result ?? {};
            const closed = result.approved_count ?? 0;
            const errors = result.errors ?? [];
            alert(
                errors.length
                    ? `Berhasil menutup ${closed} dari ${selectedIds.length} dokumen.\n\nGagal:\n${errors.join('\n')}`
                    : `Berhasil menutup ${closed} dari ${selectedIds.length} dokumen.`
            );
            setSelectedIds([]);
            refresh();
        } catch (err) {
            alert(err.response?.data?.meta?.message || 'Gagal menutup dokumen terpilih.');
        } finally {
            setBatchLoading(false);
        }
    };

    const toggleColumn = (col) => {
        setVisibleColumns(prev => ({
            ...prev,
            [col]: !prev[col]
        }));
    };

    const isFiltered = hasActiveDocumentFilters({
        search,
        status,
        source,
        type,
        month,
        year,
        dateFrom,
        dateTo,
        locationId,
        departmentIds,
    });

    const availableTypes = source && DEFAULT_TYPES_BY_SOURCE[source]
        ? DEFAULT_TYPES_BY_SOURCE[source]
        : TYPES;

    const btnStyle = {
        display: 'inline-flex',
        alignItems: 'center',
        gap: '6px',
        backgroundColor: 'var(--card-bg, #fff)',
        border: '1px solid var(--border-color)',
        borderRadius: '6px',
        padding: '8px 12px',
        minHeight: '44px',
        fontSize: '11px',
        fontWeight: 600,
        color: 'var(--text-primary)',
        cursor: 'pointer',
    };

    return (
        <PicaLayout>
            <Head title="Active Document PICA" />

            {/* Page Header */}
            <div style={{ marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                    <AlertTriangle size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>Active Document</h1>
                </div>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', margin: 0 }}>
                    Dokumen PICA yang telah dipublish dan sedang aktif
                </p>
            </div>

            {/* Row Selection Toolbar */}
            {/* Filter Bar (Gaya Field Leadership: Baris 1 Filter Cepat) */}
            <div style={{
                backgroundColor: 'var(--card-bg, #fff)',
                border: '1px solid var(--border-color, #E7ECF3)',
                borderRadius: '8px',
                padding: '12px 16px',
                marginBottom: '16px',
                boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
                display: 'flex',
                alignItems: 'center',
                flexWrap: 'wrap',
                gap: '8px',
            }}>
                <select
                    value={source}
                    onChange={e => {
                        const val = e.target.value;
                        setSource(val);
                        if (val && DEFAULT_TYPES_BY_SOURCE[val] && !DEFAULT_TYPES_BY_SOURCE[val].includes(type)) {
                            setType('');
                        }
                        setPage(1);
                    }}
                    style={{ padding: '6px 10px', height: '36px', minWidth: '130px', border: '1px solid var(--border-color, #cbd5e1)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer', backgroundColor: '#fff' }}
                >
                    <option value="">Semua Source</option>
                    {SOURCES.map(s => <option key={s} value={s}>{s}</option>)}
                </select>

                <select
                    value={type}
                    onChange={e => { setType(e.target.value); setPage(1); }}
                    style={{ padding: '6px 10px', height: '36px', minWidth: '140px', border: '1px solid var(--border-color, #cbd5e1)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer', backgroundColor: '#fff' }}
                >
                    <option value="">Semua Tipe PICA</option>
                    {availableTypes.map(t => <option key={t} value={t}>{t}</option>)}
                </select>

                <select
                    value={status}
                    onChange={e => { setStatus(e.target.value); setPage(1); }}
                    style={{ padding: '6px 10px', height: '36px', minWidth: '120px', border: '1px solid var(--border-color, #cbd5e1)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer', backgroundColor: '#fff' }}
                >
                    <option value="">Semua Status</option>
                    {STATUSES.map(s => <option key={s} value={s}>{STATUS_LABELS[s] ?? s}</option>)}
                </select>

                <select
                    value={month}
                    onChange={e => { setMonth(e.target.value); setPage(1); }}
                    style={{ padding: '6px 10px', height: '36px', minWidth: '110px', border: '1px solid var(--border-color, #cbd5e1)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer', backgroundColor: '#fff' }}
                >
                    <option value="">Semua Bulan</option>
                    {MONTHS.map(m => <option key={m.value} value={m.value}>{m.label}</option>)}
                </select>

                <select
                    value={year}
                    onChange={e => { setYear(e.target.value); setPage(1); }}
                    style={{ padding: '6px 10px', height: '36px', minWidth: '100px', border: '1px solid var(--border-color, #cbd5e1)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer', backgroundColor: '#fff' }}
                >
                    <option value="">Semua Tahun</option>
                    {YEARS.map(y => <option key={y} value={y}>{y}</option>)}
                </select>

                <div style={{ minWidth: '180px', maxWidth: '240px', flex: '0 1 210px' }}>
                    <SearchableSelect
                        options={locationOptions}
                        value={locationId}
                        onChange={(val) => {
                            setLocationId(val || '');
                            setPage(1);
                        }}
                        placeholder="Semua Lokasi"
                        portal={true}
                        triggerStyle={{
                            height: '36px',
                            minHeight: '36px',
                            borderRadius: '6px',
                            border: locationId ? '1px solid var(--primary, #153B73)' : '1px solid var(--border-color, #cbd5e1)',
                            fontSize: '12px',
                            padding: '0 10px',
                            backgroundColor: locationId ? 'rgba(21, 59, 115, 0.03)' : '#fff',
                            fontWeight: locationId ? 600 : 400,
                        }}
                    />
                </div>

                <div style={{ minWidth: '185px', maxWidth: '240px', flex: '0 1 210px' }}>
                    <SearchableSelect
                        options={departmentOptions}
                        value={departmentIds}
                        onChange={(ids) => {
                            setDepartmentIds(Array.isArray(ids) ? ids : ids ? [ids] : []);
                            setPage(1);
                        }}
                        placeholder="Semua Departemen"
                        isMulti={true}
                        portal={true}
                        selectedUnit="Departemen"
                        showBadges={false}
                        triggerStyle={{
                            height: '36px',
                            minHeight: '36px',
                            borderRadius: '6px',
                            border: departmentIds.length > 0 ? '1px solid var(--primary, #153B73)' : '1px solid var(--border-color, #cbd5e1)',
                            fontSize: '12px',
                            padding: '0 10px',
                            backgroundColor: departmentIds.length > 0 ? 'rgba(21, 59, 115, 0.03)' : '#fff',
                            fontWeight: departmentIds.length > 0 ? 600 : 400,
                        }}
                    />
                </div>

                <div style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    backgroundColor: '#fff',
                    border: '1px solid var(--border-color, #cbd5e1)',
                    borderRadius: '6px',
                    padding: '0 8px',
                    height: '36px',
                    gap: '4px',
                    fontSize: '11px',
                    color: 'var(--text-secondary, #64748b)',
                }}>
                    <input
                        type="date"
                        value={dateFrom}
                        onChange={e => { setDateFrom(e.target.value); setPage(1); }}
                        style={{ border: 'none', outline: 'none', fontSize: '11px', padding: '0', color: 'var(--text-primary)', backgroundColor: 'transparent' }}
                        title="Dari Tanggal"
                    />
                    <span style={{ fontWeight: 600 }}>s/d</span>
                    <input
                        type="date"
                        value={dateTo}
                        onChange={e => { setDateTo(e.target.value); setPage(1); }}
                        style={{ border: 'none', outline: 'none', fontSize: '11px', padding: '0', color: 'var(--text-primary)', backgroundColor: 'transparent' }}
                        title="Sampai Tanggal"
                    />
                </div>

                {isFiltered && (
                    <button
                        type="button"
                        onClick={resetFilters}
                        style={{
                            padding: '0 12px',
                            height: '36px',
                            borderRadius: '6px',
                            border: '1px solid #fecaca',
                            backgroundColor: '#fee2e2',
                            color: '#991b1b',
                            fontSize: '11px',
                            fontWeight: 600,
                            cursor: 'pointer',
                        }}
                    >
                        Reset
                    </button>
                )}
            </div>

            {/* Toolbar Utama (Baris 2: Search Input di Kiri, Aksi & Navigasi di Kanan) */}
            {selectedIds.length > 0 ? (
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    backgroundColor: 'rgba(21, 59, 115, 0.05)',
                    border: '1px solid rgba(21, 59, 115, 0.15)',
                    borderRadius: '8px',
                    padding: '10px 16px',
                    marginBottom: '20px',
                    gap: '16px',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--primary)' }}>
                            {selectedIds.length} Row Selected
                        </span>
                        <button
                            type="button"
                            onClick={() => setSelectedIds([])}
                            style={{
                                background: 'none',
                                border: '1.5px solid var(--border-color)',
                                cursor: 'pointer',
                                display: 'inline-flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: 'var(--text-secondary)',
                                minWidth: '36px',
                                minHeight: '36px',
                                borderRadius: '6px',
                                padding: '6px',
                            }}
                            title="Clear Selection"
                        >
                            <X size={14} />
                        </button>
                    </div>
                    <button
                        type="button"
                        onClick={handleBatchClose}
                        disabled={batchLoading}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            padding: '8px 14px',
                            border: 'none',
                            borderRadius: '6px',
                            backgroundColor: '#15803d',
                            color: '#fff',
                            fontSize: '11px',
                            fontWeight: 700,
                            cursor: batchLoading ? 'not-allowed' : 'pointer',
                            opacity: batchLoading ? 0.7 : 1,
                        }}
                    >
                        <CheckCircle2 size={13} />
                        {batchLoading ? 'Memproses...' : `Tutup ${selectedIds.length} Dokumen`}
                    </button>
                </div>
            ) : (
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    marginBottom: '16px',
                    gap: '12px',
                    flexWrap: 'wrap',
                }}>
                    {/* Search Bar di Kiri */}
                    <div style={{ position: 'relative', flex: 1, minWidth: '220px', maxWidth: '320px' }}>
                        <Search size={14} style={{ position: 'absolute', left: '12px', top: '50%', transform: 'translateY(-50%)', color: '#94a3b8' }} />
                        <input
                            value={search}
                            onChange={e => { setSearch(e.target.value); setPage(1); }}
                            placeholder="Cari identity ID, perusahaan, auditor..."
                            style={{
                                width: '100%',
                                padding: '0 12px 0 34px',
                                height: '36px',
                                border: '1px solid var(--border-color, #cbd5e1)',
                                borderRadius: '6px',
                                fontSize: '12px',
                                outline: 'none',
                                boxSizing: 'border-box',
                            }}
                        />
                    </div>

                    {/* Tombol Aksi di Kanan */}
                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap' }}>
                        <DropdownMenu>
                            <DropdownMenuTrigger style={{
                                ...btnStyle,
                                height: '36px',
                                padding: '0 12px',
                            }}>
                                <SlidersHorizontal size={14} /> Columns
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-56 bg-white border border-gray-200 shadow-lg rounded-md p-1 max-h-96 overflow-y-auto">
                                <DropdownMenuGroup>
                                    <DropdownMenuLabel style={{ padding: '8px 12px' }}>Toggle Columns</DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                    {PICA_COLUMNS.map(col => (
                                        <DropdownMenuCheckboxItem
                                            key={col}
                                            checked={visibleColumns[col] !== false}
                                            onCheckedChange={() => toggleColumn(col)}
                                            style={{ padding: '6px 12px', cursor: 'pointer', fontSize: '12px' }}
                                        >
                                            {col}
                                        </DropdownMenuCheckboxItem>
                                    ))}
                                </DropdownMenuGroup>
                            </DropdownMenuContent>
                        </DropdownMenu>

                        {/* Export Excel */}
                        <button
                            type="button"
                            onClick={handleExportExcel}
                            disabled={exportLoading}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                padding: '0 12px',
                                height: '36px',
                                border: '1px solid #10b981',
                                backgroundColor: '#f0fdf4',
                                color: '#059669',
                                borderRadius: '6px',
                                fontSize: '11px',
                                fontWeight: 700,
                                cursor: exportLoading ? 'not-allowed' : 'pointer',
                            }}
                            title="Export Dokumen PICA Aktif ke Excel"
                        >
                            {exportLoading ? (
                                <Loader2 size={13} className="animate-spin" />
                            ) : (
                                <Download size={13} />
                            )}
                            <span>{exportLoading ? 'Mengekspor...' : 'Export Excel'}</span>
                        </button>

                        {/* Import Excel */}
                        <button
                            type="button"
                            onClick={() => setImportModalOpen(true)}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                padding: '0 12px',
                                height: '36px',
                                border: '1px solid #bfdbfe',
                                backgroundColor: '#eff6ff',
                                color: '#1d4ed8',
                                borderRadius: '6px',
                                fontSize: '11px',
                                fontWeight: 700,
                                cursor: 'pointer',
                            }}
                            title="Import Data PICA dari Excel"
                        >
                            <UploadCloud size={13} />
                            <span>Import Excel</span>
                        </button>

                        <button
                            type="button"
                            onClick={refresh}
                            disabled={loading}
                            style={{
                                ...btnStyle,
                                height: '36px',
                                padding: '0 12px',
                            }}
                            title="Refresh Data"
                        >
                            <RefreshCw size={13} className={loading ? 'animate-spin' : ''} />
                            <span>Refresh</span>
                        </button>

                        <a
                            href="/pica/create"
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                backgroundColor: 'var(--primary, #153B73)',
                                color: '#fff',
                                border: 'none',
                                borderRadius: '6px',
                                padding: '0 16px',
                                height: '36px',
                                fontSize: '11px',
                                fontWeight: 700,
                                cursor: 'pointer',
                                textDecoration: 'none',
                            }}
                        >
                            <Plus size={14} />
                            <span>Tambah PICA</span>
                        </a>
                    </div>
                </div>
            )}

            {/* Table */}
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                <div role="region" aria-label="Daftar dokumen PICA aktif" tabIndex={0} className="table-region" style={{ width: '100%', overflowX: 'auto', WebkitOverflowScrolling: 'touch' }}>
                    <ActiveDocumentTable
                        documents={documents}
                        loading={loading}
                        selectedIds={selectedIds}
                        onSelectionChange={setSelectedIds}
                        visibleColumns={visibleColumns}
                    />
                </div>
                <TablePagination
                    pagination={pagination}
                    onPageChange={setPage}
                    limit={limit}
                    onLimitChange={v => { setLimit(v); setPage(1); }}
                />
            </div>

            {/* Modal Import Excel PICA */}
            <PicaImportModal
                isOpen={importModalOpen}
                onClose={() => setImportModalOpen(false)}
                onSuccess={() => {
                    refresh();
                }}
            />
        </PicaLayout>
    );
}
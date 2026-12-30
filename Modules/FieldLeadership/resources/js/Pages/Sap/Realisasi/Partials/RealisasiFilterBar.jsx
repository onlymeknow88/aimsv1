import React from 'react';
import {
    Search,
    Building2,
    RotateCcw,
    X,
    Download,
    UploadCloud,
    FileSpreadsheet,
    Loader2,
} from 'lucide-react';
import SapWeekFilter from '@FLS/Components/SapWeekFilter';
import SearchableSelect from '@/Components/SearchableSelect';

export default function RealisasiFilterBar({
    year,
    handleYearChange,
    periodMode,
    setPeriodMode,
    selectedMonth,
    setSelectedMonth,
    startWeek,
    setStartWeek,
    endWeek,
    setEndWeek,
    departments = [],
    departmentIds = [],
    setDepartmentIds,
    departmentId,
    setDepartmentId,
    search,
    setSearch,
    setPage,
    handleReset,
    onOpenDownloadModal,
    downloadingTemplate,
    handleExport,
    exporting,
    onOpenImport,
}) {
    // Sinkronisasi ID departemen aktif (mendukung multi array dan fallback single ID)
    const effectiveDeptIds = Array.isArray(departmentIds) && departmentIds.length > 0
        ? departmentIds
        : (departmentId ? [departmentId] : []);

    const handleDepartmentChange = (ids) => {
        const nextIds = Array.isArray(ids) ? ids : (ids ? [ids] : []);
        if (setDepartmentIds) {
            setDepartmentIds(nextIds);
        } else if (setDepartmentId) {
            setDepartmentId(nextIds[0] || '');
        }
        if (setPage) setPage(1);
    };
    return (
        <div style={{
            backgroundColor: 'var(--card-bg, #fff)',
            border: '1px solid var(--border-color, #E7ECF3)',
            borderRadius: '8px',
            padding: '14px 18px',
            marginBottom: '16px',
            boxShadow: 'var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05))',
            display: 'flex',
            flexDirection: 'column',
            gap: '12px',
        }}>
            {/* Baris 1: Kontrol Filter Utama (Tahun, Minggu/Bulan, Departemen, Cari) */}
            <div style={{
                display: 'flex',
                flexWrap: 'wrap',
                alignItems: 'center',
                gap: '8px',
                width: '100%',
            }}>
                {/* 1. Week & Month Period Filter */}
                <SapWeekFilter
                    year={year}
                    onYearChange={handleYearChange}
                    startWeek={startWeek}
                    onStartWeekChange={(w) => { setStartWeek(w); setPage(1); }}
                    endWeek={endWeek}
                    onEndWeekChange={(w) => { setEndWeek(w); setPage(1); }}
                    periodMode={periodMode}
                    onPeriodModeChange={(m) => { setPeriodMode(m); setPage(1); }}
                    selectedMonth={selectedMonth}
                    onSelectedMonthChange={(m) => { setSelectedMonth(m); setPage(1); }}
                />

                {/* 2. Filter Departemen (Searchable & Multiple) */}
                <div style={{ display: 'flex', alignItems: 'center', gap: '6px', minWidth: '200px', maxWidth: '280px', flex: '1 1 200px' }}>
                    <Building2 size={14} style={{ color: effectiveDeptIds.length > 0 ? 'var(--primary, #153B73)' : 'var(--text-secondary, #64748b)', flexShrink: 0 }} />
                    <div style={{ flex: 1, minWidth: 0, position: 'relative' }}>
                        <SearchableSelect
                            options={departments}
                            value={effectiveDeptIds}
                            onChange={handleDepartmentChange}
                            placeholder="Semua Departemen"
                            isMulti={true}
                            portal={true}
                            selectedUnit="Departemen"
                            showBadges={false}
                            triggerStyle={{
                                height: '36px',
                                minHeight: '36px',
                                borderRadius: '6px',
                                border: effectiveDeptIds.length > 0 ? '1px solid var(--primary, #153B73)' : '1px solid var(--border-color, #cbd5e1)',
                                fontSize: '12px',
                                padding: effectiveDeptIds.length > 0 ? '0 26px 0 10px' : '0 10px',
                                backgroundColor: effectiveDeptIds.length > 0 ? 'rgba(21, 59, 115, 0.03)' : '#fff',
                                fontWeight: effectiveDeptIds.length > 0 ? 600 : 400,
                            }}
                        />
                        {effectiveDeptIds.length > 0 && (
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    handleDepartmentChange([]);
                                }}
                                title="Reset filter departemen (Semua Departemen)"
                                style={{
                                    position: 'absolute',
                                    right: '26px',
                                    top: '10px',
                                    border: 'none',
                                    background: 'transparent',
                                    cursor: 'pointer',
                                    color: '#94a3b8',
                                    padding: '2px',
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    zIndex: 5,
                                }}
                            >
                                <X size={12} />
                            </button>
                        )}
                    </div>
                </div>

                {/* 3. Input Pencarian Nama / NIK */}
                <div style={{ position: 'relative', display: 'flex', alignItems: 'center', flex: '1 1 180px', minWidth: '160px' }}>
                    <Search
                        size={14}
                        style={{
                            position: 'absolute',
                            left: '10px',
                            color: 'var(--text-secondary, #94a3b8)',
                            pointerEvents: 'none',
                        }}
                    />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => { setSearch(e.target.value); setPage(1); }}
                        placeholder="Cari personil atau NIK..."
                        style={{
                            width: '100%',
                            height: '36px',
                            padding: '0 28px 0 30px',
                            borderRadius: '6px',
                            border: '1px solid var(--border-color, #cbd5e1)',
                            backgroundColor: '#fff',
                            fontSize: '12px',
                            color: 'var(--text-primary, #0f172a)',
                            outline: 'none',
                        }}
                    />
                    {search && (
                        <button
                            type="button"
                            onClick={() => { setSearch(''); setPage(1); }}
                            style={{
                                position: 'absolute',
                                right: '8px',
                                border: 'none',
                                background: 'transparent',
                                color: 'var(--text-secondary, #94a3b8)',
                                cursor: 'pointer',
                                padding: '2px',
                                display: 'flex',
                                alignItems: 'center',
                            }}
                            title="Hapus pencarian"
                        >
                            <X size={13} />
                        </button>
                    )}
                </div>

                {/* 4. Tombol Reset */}
                <button
                    type="button"
                    onClick={handleReset}
                    style={{
                        height: '36px',
                        padding: '0 12px',
                        borderRadius: '6px',
                        border: '1px solid var(--border-color, #cbd5e1)',
                        backgroundColor: '#fff',
                        fontSize: '12px',
                        color: 'var(--text-secondary, #64748b)',
                        cursor: 'pointer',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '6px',
                    }}
                    title="Kembalikan semua filter ke awal"
                >
                    <RotateCcw size={13} />
                    <span>Reset</span>
                </button>
            </div>

            {/* Baris 2: Tombol Aksi Excel (Unduh Template, Impor, Ekspor) */}
            <div style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                paddingTop: '10px',
                borderTop: '1px solid var(--border-color, #f1f5f9)',
                flexWrap: 'wrap',
                gap: '8px',
            }}>
                <div style={{ fontSize: '11px', color: 'var(--text-secondary, #64748b)' }}>
                    Menampilkan personil yang memiliki Target SAP tahun <strong>{year}</strong>. Karyawan tanpa target disaring otomatis.
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    {/* Unduh Template Excel (Membuka Modal Pilihan Program) */}
                    <button
                        type="button"
                        onClick={onOpenDownloadModal}
                        disabled={downloadingTemplate}
                        style={{
                            height: '34px',
                            padding: '0 12px',
                            borderRadius: '6px',
                            border: '1px solid #cbd5e1',
                            backgroundColor: '#fff',
                            fontSize: '11.5px',
                            fontWeight: 600,
                            color: '#334155',
                            cursor: downloadingTemplate ? 'not-allowed' : 'pointer',
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            boxShadow: '0 1px 2px rgba(0,0,0,0.03)',
                        }}
                        title="Buka pilihan unduh format template Excel realisasi mingguan"
                    >
                        {downloadingTemplate ? (
                            <Loader2 size={13} className="animate-spin" />
                        ) : (
                            <Download size={13} style={{ color: '#0284c7' }} />
                        )}
                        <span>Unduh Template</span>
                    </button>

                    {/* Impor Excel */}
                    <button
                        type="button"
                        onClick={onOpenImport}
                        style={{
                            height: '34px',
                            padding: '0 12px',
                            borderRadius: '6px',
                            border: '1px solid #cbd5e1',
                            backgroundColor: '#fff',
                            fontSize: '11.5px',
                            fontWeight: 600,
                            color: '#334155',
                            cursor: 'pointer',
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            boxShadow: '0 1px 2px rgba(0,0,0,0.03)',
                        }}
                        title="Impor file Excel hasil pengisian realisasi mingguan"
                    >
                        <UploadCloud size={13} style={{ color: '#d97706' }} />
                        <span>Impor Excel</span>
                    </button>

                    {/* Ekspor Excel */}
                    <button
                        type="button"
                        onClick={handleExport}
                        disabled={exporting}
                        style={{
                            height: '34px',
                            padding: '0 14px',
                            borderRadius: '6px',
                            border: '1px solid #15803d',
                            backgroundColor: '#16a34a',
                            fontSize: '11.5px',
                            fontWeight: 700,
                            color: '#fff',
                            cursor: exporting ? 'not-allowed' : 'pointer',
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            boxShadow: '0 1px 2px rgba(22, 163, 74, 0.2)',
                        }}
                        title="Ekspor rekapitulasi data realisasi mingguan ke berkas Excel"
                    >
                        {exporting ? (
                            <Loader2 size={13} className="animate-spin" />
                        ) : (
                            <FileSpreadsheet size={13} />
                        )}
                        <span>{exporting ? 'Mengekspor...' : 'Ekspor Excel'}</span>
                    </button>
                </div>
            </div>

            {/* Active Department Filter Badges */}
            {effectiveDeptIds.length > 0 && (
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    flexWrap: 'wrap',
                    gap: '6px',
                    paddingTop: '8px',
                    borderTop: '1px dashed var(--border-color, #E7ECF3)',
                    fontSize: '11px',
                }}>
                    <span style={{ color: 'var(--text-secondary, #64748b)', fontWeight: 600 }}>
                        Filter Departemen ({effectiveDeptIds.length}):
                    </span>
                    {effectiveDeptIds.map((id) => {
                        const dept = departments.find((d) => String(d.id) === String(id));
                        return (
                            <span
                                key={`dept-badge-${id}`}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '4px',
                                    padding: '2px 8px',
                                    borderRadius: '12px',
                                    backgroundColor: 'rgba(21, 59, 115, 0.08)',
                                    color: 'var(--primary, #153B73)',
                                    fontSize: '11px',
                                    fontWeight: 600,
                                }}
                            >
                                {dept?.name || id}
                                <button
                                    type="button"
                                    onClick={() => {
                                        handleDepartmentChange(effectiveDeptIds.filter((dId) => String(dId) !== String(id)));
                                    }}
                                    style={{
                                        border: 'none',
                                        background: 'transparent',
                                        cursor: 'pointer',
                                        color: 'var(--primary, #153B73)',
                                        padding: 0,
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                    }}
                                >
                                    <X size={11} />
                                </button>
                            </span>
                        );
                    })}
                </div>
            )}
        </div>
    );
}

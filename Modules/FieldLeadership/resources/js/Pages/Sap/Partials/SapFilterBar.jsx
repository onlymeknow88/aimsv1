import React from 'react';
import {
    Search,
    Calendar,
    Building2,
    RotateCcw,
    X,
    LayoutGrid,
    ListFilter,
    Download,
    RefreshCw,
} from 'lucide-react';
import SearchableSelect from '@/Components/SearchableSelect';
import SapWeekFilter from '@FLS/Components/SapWeekFilter';

export default function SapFilterBar({
    year,
    setYear,
    handleYearChange,
    startWeek,
    setStartWeek,
    endWeek,
    setEndWeek,
    periodMode,
    setPeriodMode,
    selectedMonth,
    setSelectedMonth,
    defaultYear,
    departments = [],
    departmentIds = [],
    setDepartmentIds,
    search,
    setSearch,
    setPage,
    handleSearchSubmit,
    handleReset,
    isMatrixView,
    setIsMatrixView,
    handleExport,
    onOpenImport,
    handleSync,
    syncing,
    includeUnmapped,
    setIncludeUnmapped,
}) {
    const yearOptions = [defaultYear - 2, defaultYear - 1, defaultYear, defaultYear + 1];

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
            {/* Baris 1: Kontrol Filter */}
            <form
                onSubmit={handleSearchSubmit}
                style={{
                    display: 'flex',
                    flexWrap: 'wrap',
                    alignItems: 'center',
                    gap: '8px',
                    width: '100%',
                }}
            >
                {/* Week & Year Filter */}
                <SapWeekFilter
                    year={year}
                    onYearChange={handleYearChange || ((y) => { setYear(y); setPage(1); })}
                    startWeek={startWeek}
                    onStartWeekChange={setStartWeek}
                    endWeek={endWeek}
                    onEndWeekChange={setEndWeek}
                    periodMode={periodMode}
                    onPeriodModeChange={setPeriodMode}
                    selectedMonth={selectedMonth}
                    onMonthChange={setSelectedMonth}
                />

                {/* Departemen Select */}
                <div style={{ display: 'flex', alignItems: 'center', gap: '6px', minWidth: '200px', maxWidth: '280px', flex: '1 1 200px' }}>
                    <Building2 size={14} style={{ color: departmentIds.length > 0 ? 'var(--primary, #153B73)' : 'var(--text-muted, #94a3b8)', flexShrink: 0 }} />
                    <div style={{ flex: 1, minWidth: 0, position: 'relative' }}>
                        <SearchableSelect
                            options={departments}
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
                                padding: departmentIds.length > 0 ? '0 26px 0 10px' : '0 10px',
                                backgroundColor: departmentIds.length > 0 ? 'rgba(21, 59, 115, 0.03)' : '#fff',
                                fontWeight: departmentIds.length > 0 ? 600 : 400,
                            }}
                        />
                        {departmentIds.length > 0 && (
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    setDepartmentIds([]);
                                    setPage(1);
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

                {/* Search Input */}
                <div style={{ position: 'relative', minWidth: '200px', maxWidth: '280px', flex: '1 1 200px' }}>
                    <Search
                        size={14}
                        style={{ position: 'absolute', left: '10px', top: '11px', color: 'var(--text-muted, #94a3b8)' }}
                    />
                    <input
                        type="text"
                        placeholder="Cari Nama / NIK personil..."
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        style={{
                            width: '100%',
                            height: '36px',
                            borderRadius: '6px',
                            border: '1px solid var(--border-color, #cbd5e1)',
                            padding: '0 30px 0 32px',
                            fontSize: '12px',
                            color: 'var(--text-primary, #1E293B)',
                            backgroundColor: '#fff',
                            outline: 'none',
                        }}
                    />
                    {search && (
                        <button
                            type="button"
                            onClick={() => {
                                setSearch('');
                                setPage(1);
                            }}
                            style={{
                                position: 'absolute',
                                right: '8px',
                                top: '9px',
                                border: 'none',
                                background: 'transparent',
                                cursor: 'pointer',
                                color: 'var(--text-muted, #94a3b8)',
                            }}
                        >
                            <X size={13} />
                        </button>
                    )}
                </div>

                {/* Reset Button */}
                <button
                    type="button"
                    onClick={handleReset}
                    title="Reset Filter"
                    style={{
                        height: '36px',
                        padding: '0 12px',
                        borderRadius: '6px',
                        border: '1px solid var(--border-color, #cbd5e1)',
                        backgroundColor: '#fff',
                        color: 'var(--text-secondary, #64748b)',
                        fontSize: '11px',
                        fontWeight: 600,
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '5px',
                        cursor: 'pointer',
                        whiteSpace: 'nowrap',
                    }}
                >
                    <RotateCcw size={12} />
                    Reset
                </button>

                {/* Cakupan: hanya yang diukur vs semua karyawan aktif */}
                <label
                    title="Bila aktif, seluruh karyawan aktif ikut tampil meski belum punya pemetaan grade maupun target"
                    style={{
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '6px',
                        height: '36px',
                        padding: '0 10px',
                        borderRadius: '6px',
                        border: '1px solid var(--border-color, #cbd5e1)',
                        backgroundColor: includeUnmapped ? '#eff6ff' : '#fff',
                        color: includeUnmapped ? '#1d4ed8' : 'var(--text-secondary, #64748b)',
                        fontSize: '11px',
                        fontWeight: 600,
                        cursor: 'pointer',
                        userSelect: 'none',
                        whiteSpace: 'nowrap',
                    }}
                >
                    <input
                        type="checkbox"
                        checked={!!includeUnmapped}
                        onChange={(e) => {
                            setIncludeUnmapped(e.target.checked);
                            setPage(1);
                        }}
                        style={{ margin: 0, cursor: 'pointer' }}
                    />
                    Tampilkan yang belum diukur
                </label>
            </form>

            {/* Baris 2: View Toggle (Kiri) & Tombol Aksi (Kanan) */}
            <div style={{
                display: 'flex',
                flexWrap: 'wrap',
                alignItems: 'center',
                justifyContent: 'space-between',
                gap: '10px',
                paddingTop: '12px',
                borderTop: '1px solid var(--border-color, #f1f5f9)',
            }}>
                {/* View Toggle */}
                <div style={{ display: 'inline-flex', alignItems: 'center', backgroundColor: '#f1f5f9', padding: '3px', borderRadius: '6px' }}>
                    <button
                        type="button"
                        onClick={() => setIsMatrixView(true)}
                        style={{
                            border: 'none',
                            padding: '6px 12px',
                            borderRadius: '4px',
                            fontSize: '11px',
                            fontWeight: isMatrixView ? 700 : 500,
                            backgroundColor: isMatrixView ? '#fff' : 'transparent',
                            color: isMatrixView ? 'var(--primary, #153B73)' : 'var(--text-secondary, #64748b)',
                            boxShadow: isMatrixView ? '0 1px 2px rgba(0,0,0,0.06)' : 'none',
                            cursor: 'pointer',
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '5px',
                        }}
                    >
                        <LayoutGrid size={12} />
                        Matriks Bulanan
                    </button>
                    <button
                        type="button"
                        onClick={() => setIsMatrixView(false)}
                        style={{
                            border: 'none',
                            padding: '6px 12px',
                            borderRadius: '4px',
                            fontSize: '11px',
                            fontWeight: !isMatrixView ? 700 : 500,
                            backgroundColor: !isMatrixView ? '#fff' : 'transparent',
                            color: !isMatrixView ? 'var(--primary, #153B73)' : 'var(--text-secondary, #64748b)',
                            boxShadow: !isMatrixView ? '0 1px 2px rgba(0,0,0,0.06)' : 'none',
                            cursor: 'pointer',
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '5px',
                        }}
                    >
                        <ListFilter size={12} />
                        Ringkas
                    </button>
                </div>

                {/* Actions */}
                <div style={{ display: 'flex', alignItems: 'center', flexWrap: 'wrap', gap: '8px' }}>
                    <button
                        type="button"
                        onClick={handleExport}
                        title="Unduh Rekap Matriks SAP Excel"
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '5px',
                            height: '36px',
                            padding: '0 12px',
                            backgroundColor: '#fff',
                            color: '#059669',
                            border: '1px solid #10b981',
                            borderRadius: '6px',
                            fontSize: '11px',
                            fontWeight: 600,
                            cursor: 'pointer',
                        }}
                    >
                        <Download size={13} />
                        Export Excel
                    </button>

                    <button
                        type="button"
                        onClick={handleSync}
                        disabled={syncing}
                        title="Hitung ulang aktual dari data observasi"
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            height: '36px',
                            padding: '0 14px',
                            backgroundColor: 'var(--primary, #153B73)',
                            color: '#fff',
                            border: 'none',
                            borderRadius: '6px',
                            fontSize: '11px',
                            fontWeight: 600,
                            cursor: syncing ? 'not-allowed' : 'pointer',
                            opacity: syncing ? 0.7 : 1,
                        }}
                    >
                        <RefreshCw size={13} className={syncing ? 'animate-spin' : ''} />
                        {syncing ? 'Menyinkronkan...' : 'Sinkronkan'}
                    </button>
                </div>
            </div>

            {/* Department Active Filter Chips */}
            {departmentIds.length > 0 && (
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    flexWrap: 'wrap',
                    gap: '6px',
                    marginTop: '10px',
                    paddingTop: '10px',
                    borderTop: '1px solid var(--border-color, #f1f5f9)'
                }}>
                    <span style={{ fontSize: '11px', fontWeight: 600, color: 'var(--text-secondary, #64748b)' }}>
                        Filter Departemen ({departmentIds.length}):
                    </span>
                    {departmentIds.map((id) => {
                        const dept = departments.find((d) => String(d.id) === String(id));
                        return (
                            <span
                                key={id}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '5px',
                                    backgroundColor: '#eff6ff',
                                    border: '1px solid #bfdbfe',
                                    borderRadius: '9999px',
                                    padding: '2px 8px',
                                    fontSize: '11px',
                                    fontWeight: 600,
                                    color: '#1d4ed8',
                                }}
                            >
                                {dept?.name || id}
                                <X
                                    size={12}
                                    style={{ cursor: 'pointer', color: '#3b82f6' }}
                                    onClick={() => {
                                        setDepartmentIds((prev) =>
                                            prev.filter((x) => String(x) !== String(id))
                                        );
                                        setPage(1);
                                    }}
                                />
                            </span>
                        );
                    })}
                    <button
                        type="button"
                        onClick={() => {
                            setDepartmentIds([]);
                            setPage(1);
                        }}
                        style={{
                            border: 'none',
                            background: 'transparent',
                            color: '#ef4444',
                            fontSize: '11px',
                            fontWeight: 600,
                            cursor: 'pointer',
                            padding: '2px 6px',
                        }}
                    >
                        Reset Departemen
                    </button>
                </div>
            )}
        </div>
    );
}

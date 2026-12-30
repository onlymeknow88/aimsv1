import { Head } from '@inertiajs/react';
import { ClipboardList, Plus, RefreshCw, Search } from 'lucide-react';
import React, { useState } from 'react';
import DeleteConfirmModal from '@/Components/DeleteConfirmModal';
import TablePagination from '@/Components/TablePagination';
import AuditLayout from '@Audit/Layouts/AuditLayout';
import useAuditBundle from '../Hooks/useAuditBundle';
import BundleTable from './Partials/BundleTable';

const btnStyle = {
    display: 'inline-flex', alignItems: 'center', gap: '6px',
    backgroundColor: '#fff', border: '1px solid var(--border-color)',
    borderRadius: '6px', padding: '8px 12px',
    fontSize: '11px', fontWeight: 600, color: 'var(--text-primary)', cursor: 'pointer',
};

const FINDINGS = {
    SMKP: null,
    SMK3: null,
    ISO45001: ['Sesuai', 'Tidak Sesuai', 'Tidak Berhubungan'],
    ISO9001: ['Sesuai', 'Tidak Sesuai', 'Tidak Berhubungan'],
    ISO14001: ['Sesuai', 'Tidak Sesuai', 'Tidak Berhubungan'],
};

export default function BundleIndex({ category, base }) {
    const {
        items, pagination, loading, fetchError, search, setSearch,
        status, setStatus,
        limit, setLimit, page, setPage, refresh, remove, bulkRemove,
    } = useAuditBundle(category);

    const [deleteModal, setDeleteModal] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [deleteError, setDeleteError] = useState('');
    const [selectedIds, setSelectedIds] = useState([]);

    const handleSelectAll = () => {
        setSelectedIds((prev) => (prev.length === items.length ? [] : items.map((b) => b.id)));
    };
    const handleSelectRow = (id) => {
        setSelectedIds((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
    };
    const confirmDelete = () => {
        setDeleting(true);
        bulkRemove(selectedIds).then(() => {
            setDeleteModal(false);
            setSelectedIds([]);
        })
            .catch((e) => setDeleteError(e?.response?.data?.message ?? e?.message ?? 'Gagal menghapus'))
            .finally(() => setDeleting(false));
    };

    return (
        <AuditLayout category={category} base={base}>
            <Head title={`Audit ${category}`} />
            <div style={{ marginBottom: '20px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
                    <ClipboardList size={18} style={{ color: 'var(--primary)' }} />
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>
                        Audit {category}
                    </h1>
                </div>
                <p style={{ color: 'var(--text-secondary)', fontSize: '11px', margin: 0 }}>
                    Daftar bundle audit {category}
                </p>
                {fetchError && <p style={{ fontSize: '12px', color: '#ef4444', backgroundColor: '#fef2f2', border: '1px solid #fecaca', borderRadius: '6px', padding: '8px 12px', marginTop: '12px' }}>{fetchError}</p>}
            </div>

            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px', gap: '16px', flexWrap: 'wrap' }}>
                <div style={{ position: 'relative', flex: 1, maxWidth: '320px' }}>
                    <Search size={16} style={{ position: 'absolute', left: '12px', top: '10px', color: '#94a3b8' }} />
                    <input
                        value={search}
                        onChange={(e) => { setSearch(e.target.value); setPage(1); }}
                        placeholder="Cari nomor, perusahaan..."
                        style={{ width: '100%', padding: '8px 12px 8px 36px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '11px', outline: 'none', boxSizing: 'border-box' }}
                    />
                </div>
                <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
                    <select value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}
                        style={{ padding: '7px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', cursor: 'pointer' }}>
                        <option value="">Semua Status</option>
                        <option value="Draft">Draft</option>
                        <option value="Ongoing">On Going</option>
                        <option value="Approved">Approved</option>
                    </select>
                    <button onClick={refresh} style={btnStyle}><RefreshCw size={14} /></button>
                    <a href={`${base}/create`} style={{ ...btnStyle, backgroundColor: 'var(--primary)', color: '#fff', border: 'none', textDecoration: 'none' }}>
                        <Plus size={14} /> Tambah Audit
                    </a>
                </div>
            </div>

            {selectedIds.length > 0 && (
                <div style={{ marginBottom: '16px', padding: '12px 16px', backgroundColor: '#fef2f2', border: '1px solid #fecaca', borderRadius: '8px', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                    <span style={{ fontSize: '13px', fontWeight: 600, color: '#991b1b' }}>{selectedIds.length} Baris Terpilih</span>
                    <div style={{ display: 'flex', gap: '8px' }}>
                        <button onClick={() => setSelectedIds([])} style={{ fontSize: '12px', padding: '4px 10px', backgroundColor: '#fff', border: '1px solid #fecaca', borderRadius: '6px', cursor: 'pointer', color: '#991b1b', fontWeight: 600 }}>Batal</button>
                        <button onClick={() => { setDeleteModal(true); setDeleteError(''); }} style={{ fontSize: '12px', padding: '4px 10px', backgroundColor: '#ef4444', border: 'none', borderRadius: '6px', cursor: 'pointer', color: '#fff', fontWeight: 600 }}>Hapus Terpilih</button>
                    </div>
                </div>
            )}

            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                <BundleTable
                    items={items}
                    loading={loading}
                    selectedIds={selectedIds}
                    onSelectAll={handleSelectAll}
                    onSelectRow={handleSelectRow}
                    base={base}
                    findingHeaders={FINDINGS[category] ?? undefined}
                />
                <TablePagination
                    pagination={pagination}
                    onPageChange={setPage}
                    limit={limit}
                    onLimitChange={(v) => { setLimit(v); setPage(1); }}
                />
            </div>

            <DeleteConfirmModal
                isOpen={deleteModal}
                itemName={`${selectedIds.length} bundle terpilih`}
                deleting={deleting}
                errorMessage={deleteError}
                onConfirm={confirmDelete}
                onClose={() => setDeleteModal(false)}
            />
        </AuditLayout>
    );
}

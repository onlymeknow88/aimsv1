import React, { useEffect, useState } from 'react';

import DocumentSystemLayout from '@DS/Layouts/DocumentSystemLayout';
import { Head } from '@inertiajs/react';
import JsaTable from './Partials/JsaTable';
import { RefreshCw } from 'lucide-react';
import useJsa from './Hooks/useJsa';

export default function Index({ isObsolete = false, isDraft = false, isOngoing = false, isApproval = false }) {
    const {
        docs,
        fetching,
        openDrawer,
        deleteJsa,
        page,
        setPage,
        limit,
        setLimit,
        pagination,
        columnFilters,
        setColumnFilters,
        fetchDocuments
    } = useJsa(isObsolete, isDraft, isOngoing, isApproval);

    const [isMobile, setIsMobile] = useState(false);

    useEffect(() => {
        const handleResize = () => setIsMobile(window.innerWidth <= 768);
        handleResize();
        window.addEventListener('resize', handleResize);
        return () => window.removeEventListener('resize', handleResize);
    }, []);

    const getPageTitle = () => {
        if (isObsolete) return "Obsolete JSA Archive";
        if (isDraft) return "Draft Job Safety Analysis";
        if (isOngoing) return "Draft & On Review JSA";
        if (isApproval) return "Approval Job Safety Analysis";
        return "Active Job Safety Analysis";
    };

    const getHeadingText = () => {
        if (isObsolete) return "Obsolete JSA Archive";
        if (isDraft) return "Draft Job Safety Analysis (JSA)";
        if (isOngoing) return "Draft & On Review JSA";
        if (isApproval) return "Approval Job Safety Analysis (JSA)";
        return "Active Job Safety Analysis (JSA)";
    };

    const getDescriptionText = () => {
        if (isObsolete) return "Dokumen yang sudah tidak berlaku.";
        if (isDraft) return "Daftar dokumen dalam tahap draft & dalam proses review.";
        if (isOngoing) return "Daftar dokumen dalam tahap draft & dalam proses review.";
        if (isApproval) return "Daftar berkas JSA yang menunggu persetujuan Anda.";
        return "Dokumen Aktif & Berlaku.";
    };

    return (
        <DocumentSystemLayout>
            <Head title={getPageTitle()} />
            <div style={{
                display: 'flex',
                flexDirection: isMobile ? 'column' : 'row',
                alignItems: isMobile ? 'flex-start' : 'center',
                justifyContent: 'space-between',
                marginBottom: '20px',
                gap: isMobile ? '12px' : '16px'
            }}>
                <div>
                    <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>
                        {getHeadingText()}
                    </h1>
                    <p style={{ color: 'var(--text-secondary)', fontSize: '11px', marginTop: '4px' }}>
                        {getDescriptionText()}
                    </p>
                </div>
                <div style={{ display: 'flex', gap: '8px', width: isMobile ? '100%' : 'auto', flexDirection: isMobile ? 'column' : 'row' }}>
                    <button
                        onClick={() => fetchDocuments()}
                        disabled={fetching}
                        style={{ display: 'flex', alignItems: 'center', gap: '6px', backgroundColor: '#fff', border: '1px solid var(--border-color)', borderRadius: '6px', padding: '8px 16px', fontSize: '11px', fontWeight: 700, cursor: 'pointer', color: 'var(--text-primary)', width: isMobile ? '100%' : 'auto', justifyContent: 'center' }}
                        title="Refresh Data"
                    >
                        <RefreshCw size={14} className={fetching ? 'animate-spin' : ''} /> Refresh
                    </button>
                    {!isObsolete && (
                        <button
                            onClick={() => window.location.href = '/document-system/jsa/create'}
                            style={{ display: 'flex', alignItems: 'center', gap: '6px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', padding: '8px 16px', fontSize: '11px', fontWeight: 700, cursor: 'pointer', width: isMobile ? '100%' : 'auto', justifyContent: 'center' }}>
                            + Ajukan JSA
                        </button>
                    )}
                </div>
            </div>

            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', boxShadow: 'var(--shadow-sm)' }}>
                <JsaTable
                    documents={docs}
                    onOpenDrawer={openDrawer}
                    onDelete={deleteJsa}
                    loading={fetching}
                    pagination={pagination}
                    onPageChange={setPage}
                    limit={limit}
                    onLimitChange={setLimit}
                    columnFilters={columnFilters}
                    onColumnFilterChange={(colId, val) => setColumnFilters(prev => ({ ...prev, [colId]: val }))}
                />
            </div>
        </DocumentSystemLayout>
    );
}

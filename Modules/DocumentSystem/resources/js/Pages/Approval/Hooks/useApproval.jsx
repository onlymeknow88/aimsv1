import { useState, useCallback, useEffect } from 'react';
import axios from 'axios';
import { useDatatableReload, broadcastDatatableReload } from '@DS/Utils/datatableReload';

export default function useApproval() {
    const [search, setSearch] = useState('');
    const [docs, setDocs] = useState([]);
    const [loading, setLoading] = useState(true);
    const [actionLoading, setActionLoading] = useState(false);
    const [actionError, setActionError] = useState('');
    const [selectedIds, setSelectedIds] = useState([]);
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [approveModalOpen, setApproveModalOpen] = useState(false);
    const [rejectModalOpen, setRejectModalOpen] = useState(false);
    const [selectedDoc, setSelectedDoc] = useState(null);

    const fetchDocuments = useCallback((silent = false) => {
        if (!silent) setLoading(true);
        return axios.get('/api/document-system/documents', {
            params: {
                status: '1,3,6',
                is_approval: true,
                _t: Date.now()
            }
        })
            .then(res => {
                setDocs(res.data?.result || []);
            })
            .catch(err => console.error("Error fetching approval documents", err))
            .finally(() => {
                if (!silent) setLoading(false);
            });
    }, []);

    useEffect(() => {
        fetchDocuments();
    }, [fetchDocuments]);

    useDatatableReload(fetchDocuments, 'document');

    const openDrawer = useCallback((doc) => { setSelectedDoc(doc); setDrawerOpen(true); }, []);
    const closeDrawer = useCallback(() => { setDrawerOpen(false); setSelectedDoc(null); }, []);

    const openApprove = useCallback((doc) => { setSelectedDoc(doc); setApproveModalOpen(true); }, []);
    const closeApprove = useCallback(() => { setApproveModalOpen(false); setSelectedDoc(null); }, []);

    const openReject = useCallback((doc) => { setSelectedDoc(doc); setRejectModalOpen(true); }, []);
    const closeReject = useCallback(() => { setRejectModalOpen(false); setSelectedDoc(null); }, []);

    const approveDocument = useCallback(async (id, level, notes) => {
        setActionLoading(true);
        setActionError('');
        try {
            await axios.post(`/api/document-system/documents/approve/${id}`, { level, notes });
            broadcastDatatableReload({ type: 'document', action: 'approve', id });
            await fetchDocuments();
            closeApprove();
        } catch (err) {
            console.error('Approve failed', err);
            setActionError(err?.response?.data?.message ?? 'Gagal menyetujui dokumen. Silakan coba lagi.');
            throw err;
        } finally {
            setActionLoading(false);
        }
    }, [closeApprove, fetchDocuments]);

    const rejectDocument = useCallback(async (id, reason) => {
        setActionLoading(true);
        setActionError('');
        try {
            await axios.post(`/api/document-system/documents/reject/${id}`, { reason });
            broadcastDatatableReload({ type: 'document', action: 'reject', id });
            await fetchDocuments();
            closeReject();
        } catch (err) {
            console.error('Reject failed', err);
            setActionError(err?.response?.data?.message ?? 'Gagal menolak dokumen. Silakan coba lagi.');
            throw err;
        } finally {
            setActionLoading(false);
        }
    }, [closeReject, fetchDocuments]);

    return {
        search,
        setSearch,
        docs,
        loading,
        actionLoading,
        actionError,
        selectedIds,
        setSelectedIds,
        drawerOpen,
        approveModalOpen,
        rejectModalOpen,
        selectedDoc,
        openDrawer,
        closeDrawer,
        openApprove,
        closeApprove,
        openReject,
        closeReject,
        approveDocument,
        rejectDocument,
        fetchDocuments,
    };
}

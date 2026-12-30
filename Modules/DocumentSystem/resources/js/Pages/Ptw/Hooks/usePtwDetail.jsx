import { useState, useEffect, useCallback } from 'react';
import axios from 'axios';
import { broadcastDatatableReload, useDatatableReload } from '@DS/Utils/datatableReload';

export default function usePtwDetail(id) {
    const [document, setDocument] = useState(null);
    const [canApprove, setCanApprove] = useState(false);
    const [canRevise, setCanRevise] = useState(false);
    const [loadingData, setLoadingData] = useState(true);
    const [actionLoading, setActionLoading] = useState(false);
    const [actionError, setActionError] = useState(null);

    // silent = true: refresh status tanpa layar loading
    const fetchPtwDetails = useCallback((silent = false) => {
        if (!silent) setLoadingData(true);
        return axios.get(`/api/document-system/ptw/${id}`, {
            params: { _t: Date.now() }
        })
            .then(res => {
                const data = res.data?.result;
                if (data) {
                    setDocument(data.document);
                    setCanApprove(Boolean(data.canApprove));
                    setCanRevise(Boolean(data.canRevise));
                }
            })
            .catch(err => console.error("Error loading PTW details", err))
            .finally(() => {
                if (!silent) setLoadingData(false);
            });
    }, [id]);

    useEffect(() => {
        fetchPtwDetails();
    }, [fetchPtwDetails]);

    // Sinkron status saat user lain submit/approve/return (event lintas tab + polling 5 detik)
    useDatatableReload(() => fetchPtwDetails(true), 'ptw');

    const submitForReview = useCallback(async () => {
        setActionLoading(true);
        setActionError(null);
        try {
            await axios.post(`/api/document-system/ptw/${id}/submit-review`);
            broadcastDatatableReload({ type: 'ptw', action: 'submit-review', id });
            await fetchPtwDetails(true);
            return true;
        } catch (err) {
            const data = err.response?.data;
            let msg = 'Gagal mengirim untuk review.';
            if (data?.errors) {
                msg = Object.values(data.errors).flat().join(' ');
            } else if (data?.message) {
                msg = data.message;
            }
            setActionError(msg);
            return false;
        } finally {
            setActionLoading(false);
        }
    }, [id, fetchPtwDetails]);

    const approveDocument = useCallback(async (notes = '') => {
        setActionLoading(true);
        setActionError(null);
        try {
            await axios.post(`/api/document-system/ptw/${id}/approve`, { notes });
            broadcastDatatableReload({ type: 'ptw', action: 'approve', id });
            await fetchPtwDetails(true);
            return true;
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal menyetujui dokumen.';
            setActionError(msg);
            return false;
        } finally {
            setActionLoading(false);
        }
    }, [id, fetchPtwDetails]);

    const rejectDocument = useCallback(async (notes) => {
        setActionLoading(true);
        setActionError(null);
        try {
            await axios.post(`/api/document-system/ptw/${id}/reject`, {
                description: notes
            });
            broadcastDatatableReload({ type: 'ptw', action: 'reject', id });
            await fetchPtwDetails(true);
            return true;
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal menolak dokumen.';
            setActionError(msg);
            return false;
        } finally {
            setActionLoading(false);
        }
    }, [id, fetchPtwDetails]);

    const deactivateDocument = useCallback(async (notes = '') => {
        setActionLoading(true);
        setActionError(null);
        try {
            await axios.post(`/api/document-system/ptw/${id}/deactivate`, { notes });
            broadcastDatatableReload({ type: 'ptw', action: 'deactivate', id });
            await fetchPtwDetails(true);
            return true;
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal menonaktifkan PTW.';
            setActionError(msg);
            return false;
        } finally {
            setActionLoading(false);
        }
    }, [id, fetchPtwDetails]);

    const reactivateDocument = useCallback(async () => {
        setActionLoading(true);
        setActionError(null);
        try {
            await axios.post(`/api/document-system/ptw/${id}/reactivate`, {});
            broadcastDatatableReload({ type: 'ptw', action: 'reactivate', id });
            await fetchPtwDetails(true);
            return true;
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal mengaktifkan ulang PTW.';
            setActionError(msg);
            return false;
        } finally {
            setActionLoading(false);
        }
    }, [id, fetchPtwDetails]);

    return {
        document,
        canApprove,
        canRevise,
        loadingData,
        actionLoading,
        actionError,
        submitForReview,
        approveDocument,
        rejectDocument,
        deactivateDocument,
        reactivateDocument,
        refresh: fetchPtwDetails,
    };
}

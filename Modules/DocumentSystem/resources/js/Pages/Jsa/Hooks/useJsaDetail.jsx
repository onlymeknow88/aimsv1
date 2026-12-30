import { useState, useEffect, useCallback } from 'react';
import axios from 'axios';
import { broadcastDatatableReload, useDatatableReload } from '@DS/Utils/datatableReload';

export default function useJsaDetail(id) {
    const [document, setDocument] = useState(null);
    const [canApprove, setCanApprove] = useState(false);
    const [canRevise, setCanRevise] = useState(false);
    const [loadingData, setLoadingData] = useState(true);
    const [actionLoading, setActionLoading] = useState(false);
    const [actionError, setActionError] = useState(null);

    // silent = true: refresh status tanpa layar "Memuat detail JSA..."
    const fetchJsaDetails = useCallback((silent = false) => {
        if (!silent) setLoadingData(true);
        return axios.get(`/api/document-system/jsa/${id}`, {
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
            .catch(err => console.error("Error loading JSA details", err))
            .finally(() => {
                if (!silent) setLoadingData(false);
            });
    }, [id]);

    useEffect(() => {
        fetchJsaDetails();
    }, [fetchJsaDetails]);

    // Sinkron status saat user lain submit/approve/return (event lintas tab + polling 5 detik)
    useDatatableReload(() => fetchJsaDetails(true), 'jsa');

    const submitForReview = useCallback(async () => {
        setActionLoading(true);
        setActionError(null);
        try {
            await axios.post(`/api/document-system/jsa/${id}/submit-review`);
            broadcastDatatableReload({ type: 'jsa', action: 'submit-review', id });
            await fetchJsaDetails(true);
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
    }, [id, fetchJsaDetails]);

    const approveDocument = useCallback(async (notes = '') => {
        setActionLoading(true);
        setActionError(null);
        try {
            await axios.post(`/api/document-system/jsa/${id}/approve`, { notes });
            broadcastDatatableReload({ type: 'jsa', action: 'approve', id });
            await fetchJsaDetails(true);
            return true;
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal menyetujui dokumen.';
            setActionError(msg);
            return false;
        } finally {
            setActionLoading(false);
        }
    }, [id, fetchJsaDetails]);

    const rejectDocument = useCallback(async (notes, files = []) => {
        setActionLoading(true);
        setActionError(null);
        try {
            const formData = new FormData();
            formData.append('description', notes);
            files.forEach((file, index) => {
                formData.append(`files[${index}]`, file);
            });

            await axios.post(`/api/document-system/jsa/${id}/reject`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            broadcastDatatableReload({ type: 'jsa', action: 'reject', id });
            await fetchJsaDetails(true);
            return true;
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal menolak dokumen.';
            setActionError(msg);
            return false;
        } finally {
            setActionLoading(false);
        }
    }, [id, fetchJsaDetails]);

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
        refresh: fetchJsaDetails,
    };
}

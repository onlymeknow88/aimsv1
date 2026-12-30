import { useState, useEffect, useCallback } from 'react';
import axios from 'axios';
import { broadcastDatatableReload, useDatatableReload } from '@DS/Utils/datatableReload';

export default function useDetail(id) {
    const [document, setDocument] = useState(null);
    const [canApproveL1, setCanApproveL1] = useState(false);
    const [canApproveL2, setCanApproveL2] = useState(false);
    const [canRevise, setCanRevise] = useState(false);
    const [loadingData, setLoadingData] = useState(true);
    const [notes, setNotes] = useState('');
    const [loadingApprove, setLoadingApprove] = useState(false);
    const [loadingRouting, setLoadingRouting] = useState(false);
    const [loadingReject, setLoadingReject] = useState(false);
    const [loadingMessage, setLoadingMessage] = useState('');
    const [isRejectModalOpen, setIsRejectModalOpen] = useState(false);
    const [isConfirmRoutingOpen, setIsConfirmRoutingOpen] = useState(false);
    const [rejectFiles, setRejectFiles] = useState([]);
    const [errorModal, setErrorModal] = useState({
        isOpen: false,
        title: '',
        message: '',
    });

    // Dokumen legacy (ID numerik) tidak mengikuti aturan masa berlaku 4 tahun.
    const isLegacyDocument = (target) => /^\d+$/.test(String(target?.id ?? ''));

    const isDocumentExpired = useCallback((doc) => {
        const target = doc || document;
        if (!target || !target.doc_created) return false;
        if (isLegacyDocument(target)) return false;
        try {
            const d = new Date(target.doc_created);
            if (isNaN(d.getTime())) return false;
            const exp = new Date(d);
            exp.setFullYear(exp.getFullYear() + 4);
            exp.setHours(23, 59, 59, 999);
            return exp < new Date();
        } catch {
            return false;
        }
    }, [document]);

    const getDocumentExpiryFormatted = useCallback((doc) => {
        const target = doc || document;
        if (!target || !target.doc_created) return '-';
        if (isLegacyDocument(target)) return '-';
        try {
            const d = new Date(target.doc_created);
            if (isNaN(d.getTime())) return '-';
            const exp = new Date(d);
            exp.setFullYear(exp.getFullYear() + 4);
            return exp.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
        } catch {
            return '-';
        }
    }, [document]);

    const showErrorModal = useCallback((message, title = 'Tidak Dapat Melakukan Approve to Publish') => {
        setErrorModal({
            isOpen: true,
            title,
            message,
        });
    }, []);

    const closeErrorModal = useCallback(() => {
        setErrorModal({
            isOpen: false,
            title: '',
            message: '',
        });
    }, []);

    // silent = true: refresh status tanpa layar "Loading document details..."
    const fetchDocumentDetails = useCallback(async (silent = false) => {
        if (!silent) setLoadingData(true);
        try {
            const res = await axios.get(`/api/document-system/documents/${id}?_t=${Date.now()}`);
            const data = res.data?.result;
            if (data) {
                setDocument(data.document);
                setCanApproveL1(data.canApproveL1);
                setCanApproveL2(data.canApproveL2);
                setCanRevise(Boolean(data.canRevise));
            }
        } catch (err) {
            console.error("Error loading document details", err);
        } finally {
            if (!silent) setLoadingData(false);
        }
    }, [id]);

    useEffect(() => {
        fetchDocumentDetails();
    }, [fetchDocumentDetails]);

    // Sinkron status saat user lain approve/route/return (event lintas tab + polling 5 detik)
    useDatatableReload(() => fetchDocumentDetails(true), 'document');

    const handleApprove = useCallback(async () => {
        if (!document) return;

        // Validasi: Masa berlaku 4 tahun dari tanggal pembuatan tidak boleh lewat dari hari ini
        if (isDocumentExpired(document)) {
            const expFormatted = getDocumentExpiryFormatted(document);
            showErrorModal(
                `Tanggal dokumen masa berlaku tidak dapat lebih rendah dari tanggal penguploadan/hari ini karena sudah masuk kategori obsolete (masa berlaku 4 tahun telah berakhir pada ${expFormatted}). Dokumen ini tidak dapat dilakukan Approve to Publish. Silakan buat revisi baru atau perbarui tanggal dokumen.`,
                'Masa Berlaku Kedaluwarsa (Obsolete)'
            );
            return;
        }

        setLoadingApprove(true);
        setLoadingMessage('Memproses watermark & menerbitkan dokumen...');
        try {
            const res = await axios.post(`/api/document-system/documents/approve/${document.id}`, { level: 1, notes });
            if (res.data?.result) {
                setDocument(prev => ({ ...prev, ...res.data.result }));
            }
            broadcastDatatableReload({ type: 'document', action: 'approve', id: document.id });
            await fetchDocumentDetails(true);
        } catch (err) {
            const msg = err.response?.data?.message || err.response?.data?.meta?.message || 'Gagal memproses persetujuan.';
            showErrorModal(msg, 'Gagal Approve to Publish');
            console.error(err);
        } finally {
            setLoadingApprove(false);
            setLoadingMessage('');
            setNotes('');
        }
    }, [document, notes, isDocumentExpired, getDocumentExpiryFormatted, showErrorModal, fetchDocumentDetails]);

    const handleRouting = useCallback(async (comment = '', files = []) => {
        if (!document) return;
        setLoadingRouting(true);
        setLoadingMessage('Memproses Approved by DC IMS...');

        const formData = new FormData();
        formData.append('notes', comment || notes || '');
        formData.append('comment', comment || notes || '');
        (files || []).forEach((file, index) => {
            formData.append(`files[${index}]`, file);
        });

        try {
            const res = await axios.post(`/api/document-system/documents/route/${document.id}`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            if (res.data?.result) {
                setDocument(prev => ({ ...prev, ...res.data.result }));
            }
            broadcastDatatableReload({ type: 'document', action: 'route', id: document.id });
            await fetchDocumentDetails(true);
            setIsConfirmRoutingOpen(false);
        } catch (err) {
            const msg = err?.response?.data?.message || err?.response?.data?.meta?.message || 'Gagal memproses Approved by DC IMS.';
            showErrorModal(msg, 'Gagal Approved by DC IMS');
            console.error(err);
        } finally {
            setLoadingRouting(false);
            setLoadingMessage('');
            setNotes('');
        }
    }, [document, notes, fetchDocumentDetails, showErrorModal]);

    const handleReject = useCallback(async () => {
        if (!document) return;
        if (!notes.trim()) {
            alert('Catatan/Alasan return wajib diisi untuk menolak dokumen.');
            return;
        }
        setLoadingReject(true);

        const formData = new FormData();
        formData.append('reason', notes);
        rejectFiles.forEach((file, index) => {
            formData.append(`files[${index}]`, file);
        });

        try {
            const res = await axios.post(`/api/document-system/documents/reject/${document.id}`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            if (res.data?.result) {
                setDocument(prev => ({ ...prev, ...res.data.result }));
            }
            broadcastDatatableReload({ type: 'document', action: 'reject', id: document.id });
            await fetchDocumentDetails(true);
            setRejectFiles([]);
            setIsRejectModalOpen(false);
        } catch (err) {
            const msg = err?.response?.data?.message || err?.response?.data?.meta?.message || 'Gagal memproses penolakan.';
            alert(msg);
            console.error(err);
        } finally {
            setLoadingReject(false);
            setNotes('');
        }
    }, [document, notes, rejectFiles, fetchDocumentDetails]);

    const [loadingAttachmentId, setLoadingAttachmentId] = useState(null);
    const [isUploadingAttachment, setIsUploadingAttachment] = useState(false);

    const showApproval = document ? (
        (canApproveL1 && (String(document.status) === '1' || String(document.status) === '3')) ||
        (canApproveL2 && String(document.status) === '6')
    ) : false;

    const handleDeleteAttachment = useCallback(async (attachmentId, skipConfirm = false) => {
        if (!skipConfirm && !window.confirm('Apakah Anda yakin ingin menghapus lampiran ini? Alur persetujuan dokumen tidak akan diulang.')) {
            return false;
        }

        setLoadingAttachmentId(attachmentId);
        try {
            await axios.post(`/api/document-system/attachments/${attachmentId}/delete`, {});
            await fetchDocumentDetails(true);
            return true;
        } catch (err) {
            console.error('Failed to delete attachment:', err);
            const msg = err.response?.data?.meta?.message || err.response?.data?.message || 'Gagal menghapus lampiran.';
            alert(msg);
            return false;
        } finally {
            setLoadingAttachmentId(null);
        }
    }, [fetchDocumentDetails]);

    const handleReplaceAttachment = useCallback(async (attachmentId, file) => {
        if (!file) return;
        setLoadingAttachmentId(attachmentId);
        const formData = new FormData();
        formData.append('file', file);

        try {
            await axios.post(`/api/document-system/attachments/${attachmentId}/replace`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            await fetchDocumentDetails(true);
        } catch (err) {
            console.error('Failed to replace attachment:', err);
            const msg = err.response?.data?.meta?.message || err.response?.data?.message || 'Gagal mengganti berkas lampiran.';
            alert(msg);
            throw err;
        } finally {
            setLoadingAttachmentId(null);
        }
    }, [fetchDocumentDetails]);

    const handleAddAttachment = useCallback(async (files) => {
        if (!files || !document) return;
        setIsUploadingAttachment(true);
        const formData = new FormData();
        if (Array.isArray(files) || files instanceof FileList) {
            Array.from(files).forEach((f, idx) => {
                formData.append(`files[${idx}]`, f);
            });
        } else {
            formData.append('file', files);
        }

        try {
            await axios.post(`/api/document-system/documents/${document.id}/attachments`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            await fetchDocumentDetails(true);
        } catch (err) {
            console.error('Failed to add attachment:', err);
            const msg = err.response?.data?.meta?.message || err.response?.data?.message || 'Gagal menambahkan berkas lampiran.';
            alert(msg);
            throw err;
        } finally {
            setIsUploadingAttachment(false);
        }
    }, [document, fetchDocumentDetails]);

    return {
        document,
        canApproveL1,
        canApproveL2,
        canRevise,
        loadingData,
        notes,
        setNotes,
        loadingApprove,
        loadingRouting,
        loadingReject,
        loadingMessage,
        isRejectModalOpen,
        setIsRejectModalOpen,
        isConfirmRoutingOpen,
        setIsConfirmRoutingOpen,
        rejectFiles,
        setRejectFiles,
        handleApprove,
        handleRouting,
        handleReject,
        showApproval,
        handleDeleteAttachment,
        handleReplaceAttachment,
        handleAddAttachment,
        loadingAttachmentId,
        isUploadingAttachment,
        errorModal,
        showErrorModal,
        closeErrorModal,
        isDocumentExpired,
        getDocumentExpiryFormatted,
    };
}

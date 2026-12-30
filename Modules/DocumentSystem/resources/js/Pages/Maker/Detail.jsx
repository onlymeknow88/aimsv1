import { ArrowLeft, Building, Calendar, Clock, Download, Edit, Eye, FileText, Info, Layers, MapPin, User, Users, Trash2, Upload, Plus, CheckCircle2, X } from 'lucide-react';
import React, { useEffect, useState, useRef } from 'react';
import axios from 'axios';

import BlobPreviewModal from '@/Components/BlobPreviewModal';
import ConfirmationModal from '@/Components/ConfirmationModal';
import RoutingModal from '../Approval/Partials/RoutingModal';
import { Head, usePage } from '@inertiajs/react';
import StatusTimeline from '../OnGoing/Partials/Components/StatusTimeline';
import useDetail from './Hooks/useDetail';

export default function Detail({ id }) {
    const [previewAttachment, setPreviewAttachment] = useState(null);
    const [isConfirmRenewOpen, setIsConfirmRenewOpen] = useState(false);
    const [isConfirmApproveOpen, setIsConfirmApproveOpen] = useState(false);
    const [isMobile, setIsMobile] = useState(false);
    const replaceInputRef = useRef(null);
    const addInputRef = useRef(null);
    const [targetAttachmentId, setTargetAttachmentId] = useState(null);
    const [deleteTargetAtt, setDeleteTargetAtt] = useState(null);
    const [isDeleteModalOpen, setIsDeleteModalOpen] = useState(false);
    const [downloadToast, setDownloadToast] = useState(null);
    const [downloadingId, setDownloadingId] = useState(null);

    const handleDownloadFile = async (e, url, fileName, downloadId = null) => {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        try {
            if (downloadId) setDownloadingId(downloadId);
            const now = new Date();
            const dateStr = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
            const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
            setDownloadToast({ fileName: fileName || 'Dokumen', date: dateStr, time: timeStr });
            setTimeout(() => setDownloadToast(null), 7000);

            const downloadTargetUrl = url.includes('?') ? `${url}&_t=${Date.now()}` : `${url}?_t=${Date.now()}`;
            const response = await axios.get(downloadTargetUrl, {
                responseType: 'blob',
            });
            const blobUrl = window.URL.createObjectURL(new Blob([response.data]));
            const link = window.document.createElement('a');
            link.href = blobUrl;
            link.setAttribute('download', fileName || 'Dokumen');
            window.document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(blobUrl);
        } catch (err) {
            console.error('Download error:', err);
            setDownloadToast(null);
            alert('Gagal mengunduh berkas. Silakan periksa koneksi atau coba lagi.');
        } finally {
            if (downloadId) setDownloadingId(null);
        }
    };

    useEffect(() => {
        const handleResize = () => setIsMobile(window.innerWidth <= 768);
        handleResize();
        window.addEventListener('resize', handleResize);
        return () => window.removeEventListener('resize', handleResize);
    }, []);
    const {
        document,
        loadingData,
        notes,
        setNotes,
        loadingApprove,
        loadingRouting,
        loadingReject,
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
        canRevise: canReviseApi,
    } = useDetail(id);

    const { auth, dsRoles = [] } = usePage().props;
    const currentUserId = auth?.user?.id;
    const currentUserDeptId = auth?.user?.department_id || auth?.user?.employee?.department_id;
    const isCreator = Boolean(currentUserId && (currentUserId === document?.user_id || currentUserId === document?.created_by));
    const isSuper = dsRoles.includes('super_admin') || dsRoles.includes('system_admin');
    const isDcIms = dsRoles.includes('approval_dc_ims');
    const isSameDeptDc = dsRoles.includes('document_control') && (
        !document?.department_id ||
        (Boolean(currentUserDeptId) && currentUserDeptId === document?.department_id)
    );
    const canRevise = isCreator || isSuper || isSameDeptDc || isDcIms || Boolean(canReviseApi);
    const canShowApproval = showApproval;

    const canEditDocument = (isSuper || isDcIms)
        ? ['1', '2', '3', '4', '6'].includes(String(document?.status))
        : (isCreator || isSameDeptDc) && ['2', '4', '6'].includes(String(document?.status));

    // Pada status Draft ('2') & Revisi ('4'): Pembuat Dokumen (Creator), DC IMS, DC Satu Departemen, atau Super Admin
    // Pada status Review ('1', '3') & Prepare Approval ('6'): Hanya Approval DC IMS atau Super Admin yang dapat replace/delete langsung di Detail
    const hasDcRole = dsRoles.includes('document_control') || dsRoles.includes('approval_dc_ims');
    const canManageAttachments = isSuper || (
        ['2', '4'].includes(String(document?.status))
            ? (isCreator || hasDcRole || isSameDeptDc)
            : (['1', '3', '6'].includes(String(document?.status)) && isDcIms)
    );

    const handleFileReplaceChange = (e) => {
        const file = e.target.files?.[0];
        if (file && targetAttachmentId) {
            handleReplaceAttachment(targetAttachmentId, file);
        }
        e.target.value = '';
    };

    const handleAddNewFilesChange = (e) => {
        const files = e.target.files;
        if (files && files.length > 0) {
            handleAddAttachment(files);
        }
        e.target.value = '';
    };

    useEffect(() => {
        if (!loadingData && document && showApproval) {
            const params = new URLSearchParams(window.location.search);
            const action = params.get('action');
            if (action === 'approve') {
                if (isDocumentExpired(document)) {
                    showErrorModal(
                        `Tanggal dokumen masa berlaku tidak dapat lebih rendah dari tanggal penguploadan/hari ini karena sudah masuk kategori obsolete (masa berlaku 4 tahun telah berakhir pada ${getDocumentExpiryFormatted(document)}). Dokumen ini tidak dapat dilakukan Approve to Publish. Silakan buat revisi baru atau perbarui tanggal dokumen.`,
                        'Masa Berlaku Kedaluwarsa (Obsolete)'
                    );
                } else {
                    setIsConfirmApproveOpen(true);
                }
            } else if (action === 'reject') {
                setIsRejectModalOpen(true);
            }
        }
    }, [loadingData, document, showApproval, isDocumentExpired, getDocumentExpiryFormatted, showErrorModal]);

    if (loadingData || !document) {
        return (
            <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                <p style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>Loading document details...</p>
            </div>
        );
    }

    const getInitials = (name) => {
        return name ? name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2) : '?';
    };

    const getCompanyCode = (doc) => {
        return doc.company?.company_name || doc.company?.document_code || '-';
    };

    const getStatusColors = (status) => {
        const s = status ? String(status) : '2';
        switch (s) {
            case '1': return { bg: 'rgba(255, 140, 36, 0.1)', text: 'var(--accent)', name: 'WAITING REVIEW' };
            case '2': return { bg: 'rgba(45, 127, 249, 0.08)', text: 'var(--info)', name: 'DRAFT' };
            case '3': return { bg: 'rgba(79, 70, 229, 0.1)', text: '#4f46e5', name: 'ROOTING APPROVAL' };
            case '4': return { bg: 'rgba(239, 68, 68, 0.08)', text: 'var(--danger)', name: 'REVISION' };
            case '5': return { bg: 'rgba(47, 191, 113, 0.08)', text: 'var(--success)', name: 'ACTIVE' };
            case '6': return { bg: 'rgba(147, 51, 234, 0.1)', text: '#9333ea', name: 'PREPARE APPROVAL' };
            case '7': return { bg: 'rgba(239, 68, 68, 0.08)', text: 'var(--danger)', name: 'EXPIRED' };
            case '8': return { bg: 'rgba(239, 68, 68, 0.08)', text: 'var(--danger)', name: 'OBSOLETE' };
            default: return { bg: 'rgba(45, 127, 249, 0.08)', text: 'var(--info)', name: 'DRAFT' };
        }
    };

    const statusColors = getStatusColors(document.status);

    const getDepartmentHeadName = (doc) => {
        if (!doc) return '-';
        return (
            doc.business_process?.head?.user?.name ||
            doc.business_process?.head?.name ||
            doc.area_manager?.user?.name ||
            doc.area_manager?.name ||
            doc.department?.head?.user?.name ||
            doc.department?.head?.name ||
            '-'
        );
    };

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px' }}>
            <Head title={`Detail Dokumen: ${document.title}`} />

            {/* Top Bar Header */}
            <div style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                marginBottom: '24px',
                borderBottom: '1px solid var(--border-color)',
                paddingBottom: '12px'
            }}>
                <a href="/document-system/active" style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '8px',
                    color: 'var(--primary)',
                    fontWeight: 700,
                    textDecoration: 'none',
                    fontSize: '12px'
                }}>
                    <ArrowLeft size={16} /> Kembali ke Active Document
                </a>

                {canEditDocument && (
                    <a href={`/document-system/active/edit/${document.id}`} style={{
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '6px',
                        backgroundColor: 'var(--primary)',
                        color: '#fff',
                        borderRadius: '6px',
                        padding: '6px 14px',
                        fontSize: '11px',
                        fontWeight: 700,
                        textDecoration: 'none'
                    }}>
                        <Edit size={12} /> Edit Dokumen
                    </a>
                )}

                {canRevise && ['5', '7'].includes(String(document.status)) && !document.is_obsolate && (
                    <button
                        onClick={() => setIsConfirmRenewOpen(true)}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            backgroundColor: 'var(--primary)',
                            color: '#fff',
                            borderRadius: '6px',
                            padding: '6px 14px',
                            fontSize: '11px',
                            fontWeight: 700,
                            border: 'none',
                            cursor: 'pointer'
                        }}
                    >
                        <Edit size={12} /> Update Document (Revisi)
                    </button>
                )}
            </div>

            {/* 3-Column Grid Layout */}
            <div style={{
                display: 'grid',
                gridTemplateColumns: isMobile ? '1fr' : '260px 1fr 280px',
                gap: isMobile ? '16px' : '24px',
                alignItems: 'start'
            }}>

                {/* LEFT SIDEBAR: Metadata Owner */}
                <aside style={{ display: 'flex', flexDirection: 'column', gap: '16px', order: isMobile ? 2 : 1 }}>
                    <div style={{
                        backgroundColor: 'var(--card-bg)',
                        border: '1px solid var(--border-color)',
                        borderRadius: '12px',
                        padding: '16px',
                        boxShadow: 'var(--shadow-sm)'
                    }}>
                        <h4 style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginBottom: '12px', textTransform: 'uppercase' }}>Owner Info</h4>

                        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px', fontSize: '12px' }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                                <div style={{
                                    width: '32px', height: '32px', borderRadius: '50%',
                                    background: 'linear-gradient(135deg, var(--primary), #2563EB)',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                    color: '#fff', fontWeight: 700, fontSize: '12px'
                                }}>
                                    {getInitials(getDepartmentHeadName(document))}
                                </div>
                                <div>
                                    <span style={{ fontWeight: 600, color: 'var(--text-primary)', display: 'block' }}>{getDepartmentHeadName(document)}</span>
                                    <span style={{ fontSize: '9px', color: 'var(--text-muted)', fontWeight: 600 }}>PENANGGUNG JAWAB</span>
                                </div>
                            </div>

                            <div style={{ display: 'flex', alignItems: 'flex-start', gap: '8px', color: 'var(--text-secondary)' }}>
                                <Building size={14} style={{ marginTop: '2px', flexShrink: 0 }} />
                                <div>
                                    <span style={{ fontSize: '10px', display: 'block', fontWeight: 700 }}>COMPANY</span>
                                    <span style={{ fontWeight: 600, color: 'var(--text-primary)' }}>{document.company?.company_name || '-'}</span>
                                </div>
                            </div>

                            <div style={{ display: 'flex', alignItems: 'flex-start', gap: '8px', color: 'var(--text-secondary)' }}>
                                <Layers size={14} style={{ marginTop: '2px', flexShrink: 0 }} />
                                <div>
                                    <span style={{ fontSize: '10px', display: 'block', fontWeight: 700 }}>BISNIS PROSES</span>
                                    <span style={{ fontWeight: 600, color: 'var(--text-primary)' }}>{document.business_process?.name || '-'}</span>
                                </div>
                            </div>

                            <div style={{ display: 'flex', alignItems: 'flex-start', gap: '8px', color: 'var(--text-secondary)' }}>
                                <Building size={14} style={{ marginTop: '2px', flexShrink: 0 }} />
                                <div>
                                    <span style={{ fontSize: '10px', display: 'block', fontWeight: 700 }}>DEPARTMENT</span>
                                    <span style={{ fontWeight: 600, color: 'var(--text-primary)' }}>{document.department?.name || '-'}</span>
                                </div>
                            </div>

                            <div style={{ display: 'flex', alignItems: 'flex-start', gap: '8px', color: 'var(--text-secondary)' }}>
                                <User size={14} style={{ marginTop: '2px', flexShrink: 0 }} />
                                <div>
                                    <span style={{ fontSize: '10px', display: 'block', fontWeight: 700 }}>CREATED BY</span>
                                    <span style={{ fontWeight: 600, color: 'var(--text-primary)' }}>{document.creator?.name || document.owner?.name || '-'}</span>
                                </div>
                            </div>

                            <div style={{ display: 'flex', alignItems: 'flex-start', gap: '8px', color: 'var(--text-secondary)' }}>
                                <Calendar size={14} style={{ marginTop: '2px', flexShrink: 0 }} />
                                <div>
                                    <span style={{ fontSize: '10px', display: 'block', fontWeight: 700 }}>CREATED AT</span>
                                    <span style={{ fontWeight: 600, color: 'var(--text-primary)' }}>
                                        {document.doc_created ? new Date(document.doc_created).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '-'}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>

                {/* CENTER COLUMN: Document Details */}
                <main style={{ display: 'flex', flexDirection: 'column', gap: '20px', order: isMobile ? 1 : 2 }}>
                    {/* Detail Card */}
                    <div style={{
                        backgroundColor: 'var(--card-bg)',
                        border: '1px solid var(--border-color)',
                        borderRadius: '12px',
                        padding: '24px',
                        boxShadow: 'var(--shadow-sm)'
                    }}>
                        <div style={{ marginBottom: '16px' }}>
                            <span style={{
                                fontSize: '11px',
                                fontWeight: 700,
                                backgroundColor: statusColors.bg,
                                color: statusColors.text,
                                padding: '2px 8px',
                                borderRadius: '10px',
                                display: 'inline-block',
                                marginBottom: '8px'
                            }}>
                                {statusColors.name}
                            </span>
                            <h2 style={{ fontSize: '18px', fontWeight: 800, color: 'var(--primary)', margin: '4px 0 0 0' }}>{document.title}</h2>
                        </div>

                        {/* Metadata Rows */}
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '10px', borderTop: '1px solid var(--border-color)', paddingTop: '16px', fontSize: '12px' }}>
                            <div style={{ display: 'flex', borderBottom: '1px solid #f8fafc', paddingBottom: '8px' }}>
                                <span style={{ width: '150px', fontWeight: 600, color: 'var(--text-secondary)' }}>No. Dokumen</span>
                                <span style={{ fontWeight: 700, color: 'var(--primary)' }}>{document.document_number || (String(document.status) === '2' ? 'DRAFT' : '-')}</span>
                            </div>
                            <div style={{ display: 'flex', borderBottom: '1px solid #f8fafc', paddingBottom: '8px' }}>
                                <span style={{ width: '150px', fontWeight: 600, color: 'var(--text-secondary)' }}>Level Dokumen</span>
                                <span><span style={{ fontSize: '10px', fontWeight: 700, backgroundColor: '#f1f5f9', padding: '2px 8px', borderRadius: '4px' }}>{document.document_level || '-'}</span></span>
                            </div>
                            <div style={{ display: 'flex', borderBottom: '1px solid #f8fafc', paddingBottom: '8px' }}>
                                <span style={{ width: '150px', fontWeight: 600, color: 'var(--text-secondary)' }}>Modul / Kategori</span>
                                <span>
                                    {(() => {
                                        const mod = document.module || document.mapping?.category?.module;
                                        const cat = document.category || document.mapping?.category;
                                        const modText = mod ? `${mod.index ? `${mod.index}. ` : ''}${mod.name}` : '-';
                                        const catText = cat ? `${cat.index ? `${cat.index}. ` : ''}${cat.name}` : '-';
                                        return `${modText} / ${catText}`;
                                    })()}
                                </span>
                            </div>
                            <div style={{ display: 'flex', borderBottom: '1px solid #f8fafc', paddingBottom: '8px' }}>
                                <span style={{ width: '150px', fontWeight: 600, color: 'var(--text-secondary)' }}>Mapping Target</span>
                                <span>
                                    {document.mapping?.index ? `${document.mapping.index}. ` : ''}
                                    {document.mapping?.name || '-'}
                                </span>
                            </div>
                            <div style={{ display: 'flex', paddingBottom: '8px' }}>
                                <span style={{ width: '150px', fontWeight: 600, color: 'var(--text-secondary)' }}>Tipe Upload</span>
                                <span style={{ fontWeight: 600 }}>{document.upload_type || '-'}</span>
                            </div>
                            {/* UAT P2-8: kolom masa berlaku 4 tahun dari doc_created */}
                            <div style={{ display: 'flex', paddingBottom: '8px' }}>
                                <span style={{ width: '150px', fontWeight: 600, color: 'var(--text-secondary)' }}>Masa Berlaku</span>
                                <span style={{ fontWeight: 600, color: isDocumentExpired(document) ? '#dc2626' : 'inherit' }}>
                                    {getDocumentExpiryFormatted(document)}
                                    {isDocumentExpired(document) && (
                                        <span style={{ marginLeft: '8px', fontSize: '10px', color: '#b91c1c', backgroundColor: '#fee2e2', padding: '2px 8px', borderRadius: '4px', fontWeight: 700 }}>
                                            KEDALUWARSA / OBSOLETE
                                        </span>
                                    )}
                                </span>
                            </div>
                        </div>
                    </div>

                    {/* Description Card */}
                    <div style={{
                        backgroundColor: 'var(--card-bg)',
                        border: '1px solid var(--border-color)',
                        borderRadius: '12px',
                        padding: '24px',
                        boxShadow: 'var(--shadow-sm)'
                    }}>
                        <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary)', marginBottom: '12px' }}>Deskripsi Dokumen</h4>
                        <div
                            style={{ fontSize: '12px', color: 'var(--text-secondary)', lineHeight: '1.6' }}
                            dangerouslySetInnerHTML={{ __html: document.description || 'Tidak ada deskripsi.' }}
                        />
                    </div>

                    {/* Reviewers Card */}
                    {document.invited_people && document.invited_people.length > 0 && (
                        <div style={{
                            backgroundColor: 'var(--card-bg)',
                            border: '1px solid var(--border-color)',
                            borderRadius: '12px',
                            padding: '24px',
                            boxShadow: 'var(--shadow-sm)'
                        }}>
                            <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary)', marginBottom: '12px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                                <Users size={16} /> Mengetahui
                            </h4>
                            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
                                {document.invited_people.map(p => (
                                    <span key={p.id} style={{ fontSize: '11px', fontWeight: 600, backgroundColor: 'rgba(21, 59, 115, 0.05)', border: '1px solid rgba(21, 59, 115, 0.12)', color: 'var(--primary)', padding: '4px 10px', borderRadius: '100px' }}>
                                        {p.user?.name ? `${p.user.name} (${p.email})` : p.email}
                                    </span>
                                ))}
                            </div>
                        </div>
                    )}

                    {/* Attachments Card */}
                    {/* Active documents (status 5/7): show uncontrolled watermarked copy if available */}
                    {/* Attachments Card */}
                    {/* Active documents (status 5/7): show uncontrolled watermarked copy if available */}
                    {['5', '7'].includes(String(document.status)) && document.uncontrolled_file_path && (
                        <div style={{
                            backgroundColor: 'var(--card-bg)',
                            border: '1px solid var(--border-color)',
                            borderRadius: '12px',
                            padding: '24px',
                            boxShadow: 'var(--shadow-sm)',
                            marginBottom: '20px'
                        }}>
                            <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary)', marginBottom: '4px' }}>Dokumen Resmi</h4>
                            <p style={{ fontSize: '11px', color: 'var(--text-secondary)', marginBottom: '12px' }}>
                                Ini adalah salinan <strong>Uncontrolled</strong> dari dokumen aktif (sudah diberi watermark).
                            </p>
                            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '10px 12px', border: '1px solid var(--border-color)', borderRadius: '8px', backgroundColor: '#fafbfc' }}>
                                <span
                                    onClick={() => {
                                        const ext = (document.uncontrolled_file_path ? document.uncontrolled_file_path.split('.').pop() : 'pdf').toLowerCase();
                                        const fileName = document.uncontrolled_file_path ? document.uncontrolled_file_path.split('/').pop() : `FINAL-${document.document_number} ${document.title}.${ext}`;
                                        setPreviewAttachment({
                                            id: 'uncontrolled',
                                            file_name: fileName,
                                            file_type: ext,
                                            path: document.uncontrolled_file_path,
                                            type: 'uncontrolled'
                                        });
                                    }}
                                    style={{ fontSize: '12px', fontWeight: 600, color: 'var(--primary)', cursor: 'pointer', textDecoration: 'underline' }}
                                    title="Klik untuk preview dokumen"
                                >
                                    {document.uncontrolled_file_path ? document.uncontrolled_file_path.split('/').pop() : `FINAL-${document.document_number} ${document.title}`}
                                </span>
                                <button
                                    type="button"
                                    onClick={(e) => handleDownloadFile(
                                        e,
                                        `/api/document-system/attachments/uncontrolled/download?type=uncontrolled&path=${encodeURIComponent(document.uncontrolled_file_path)}`,
                                        document.uncontrolled_file_path ? document.uncontrolled_file_path.split('/').pop() : `FINAL-${document.document_number}.pdf`,
                                        'uncontrolled'
                                    )}
                                    disabled={downloadingId === 'uncontrolled'}
                                    style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', textDecoration: 'none', fontSize: '11px', fontWeight: 700, color: 'var(--primary)', background: 'none', border: 'none', cursor: downloadingId === 'uncontrolled' ? 'wait' : 'pointer', padding: 0 }}
                                    title="Unduh berkas resmi uncontrolled"
                                >
                                    <Download size={12} className={downloadingId === 'uncontrolled' ? 'animate-bounce' : ''} /> {downloadingId === 'uncontrolled' ? 'Mengunduh...' : 'Download'}
                                </button>
                            </div>
                        </div>
                    )}

                    {(!(['5', '7'].includes(String(document.status)) && document.uncontrolled_file_path)) && (
                        <div style={{
                            backgroundColor: 'var(--card-bg)',
                            border: '1px solid var(--border-color)',
                            borderRadius: '12px',
                            padding: '24px',
                            boxShadow: 'var(--shadow-sm)'
                        }}>
                            {/* Hidden file inputs for replace and add */}
                            <input
                                type="file"
                                ref={replaceInputRef}
                                style={{ display: 'none' }}
                                onChange={handleFileReplaceChange}
                            />
                            <input
                                type="file"
                                ref={addInputRef}
                                multiple
                                style={{ display: 'none' }}
                                onChange={handleAddNewFilesChange}
                            />

                            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px', flexWrap: 'wrap', gap: '8px' }}>
                                <div>
                                    <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary)', margin: 0 }}>Attachment Lampiran</h4>
                                    <span style={{ fontSize: '11px', color: 'var(--text-secondary)' }}>
                                        {canManageAttachments ? 'Lampiran dapat diganti atau dihapus tanpa mengulang alur persetujuan.' : 'Daftar berkas lampiran pendukung.'}
                                    </span>
                                </div>
                                {canManageAttachments && (
                                    <button
                                        type="button"
                                        disabled={isUploadingAttachment}
                                        onClick={() => addInputRef.current?.click()}
                                        style={{
                                            display: 'inline-flex',
                                            alignItems: 'center',
                                            gap: '5px',
                                            backgroundColor: 'var(--primary)',
                                            color: '#fff',
                                            border: 'none',
                                            borderRadius: '6px',
                                            padding: '6px 12px',
                                            fontSize: '11px',
                                            fontWeight: 600,
                                            cursor: isUploadingAttachment ? 'not-allowed' : 'pointer',
                                            opacity: isUploadingAttachment ? 0.7 : 1
                                        }}
                                        title="Tambah berkas lampiran baru"
                                    >
                                        {isUploadingAttachment ? (
                                            <>
                                                <span style={{ display: 'inline-block', width: '11px', height: '11px', border: '2px solid #fff', borderTopColor: 'transparent', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
                                                <span>Mengunggah...</span>
                                            </>
                                        ) : (
                                            <>
                                                <Plus size={13} /> Tambah Lampiran
                                            </>
                                        )}
                                    </button>
                                )}
                            </div>

                            {document.attachments && document.attachments.length > 0 ? (
                                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                                    {document.attachments.map(att => (
                                        <div key={att.id} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '10px 14px', border: '1px solid var(--border-color)', borderRadius: '8px', backgroundColor: '#fafbfc', flexWrap: 'wrap', gap: '8px' }}>
                                            <span
                                                onClick={() => setPreviewAttachment({ ...att, type: att.type || 'document' })}
                                                style={{ fontSize: '12px', fontWeight: 600, color: 'var(--primary)', cursor: 'pointer', textDecoration: 'underline', maxWidth: isMobile ? '100%' : '50%', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}
                                                title="Klik untuk preview lampiran"
                                            >
                                                {att.file_name || (att.path ? att.path.split('/').pop() : 'Unnamed File')}
                                            </span>

                                            <div style={{ display: 'inline-flex', alignItems: 'center', gap: '8px' }}>
                                                {/* Download Button */}
                                                <button
                                                    type="button"
                                                    disabled={downloadingId === att.id}
                                                    onClick={(e) => handleDownloadFile(
                                                        e,
                                                        `/api/document-system/attachments/${att.id}/download`,
                                                        att.file_name || (att.path ? att.path.split('/').pop() : 'Lampiran'),
                                                        att.id
                                                    )}
                                                    style={{
                                                        display: 'inline-flex',
                                                        alignItems: 'center',
                                                        gap: '4px',
                                                        border: 'none',
                                                        fontSize: '11px',
                                                        fontWeight: 600,
                                                        color: 'var(--primary)',
                                                        backgroundColor: 'rgba(21, 59, 115, 0.06)',
                                                        padding: '4px 10px',
                                                        borderRadius: '6px',
                                                        cursor: downloadingId === att.id ? 'wait' : 'pointer',
                                                        opacity: downloadingId === att.id ? 0.7 : 1,
                                                    }}
                                                    title="Unduh berkas lampiran"
                                                >
                                                    <Download size={12} className={downloadingId === att.id ? 'animate-bounce' : ''} /> {downloadingId === att.id ? 'Mengunduh...' : 'Download'}
                                                </button>

                                                {/* Replace / Upload Button */}
                                                {canManageAttachments && (
                                                    <button
                                                        type="button"
                                                        disabled={loadingAttachmentId === att.id}
                                                        onClick={() => {
                                                            setTargetAttachmentId(att.id);
                                                            replaceInputRef.current?.click();
                                                        }}
                                                        style={{
                                                            display: 'inline-flex',
                                                            alignItems: 'center',
                                                            gap: '4px',
                                                            border: '1px solid #FCD34D',
                                                            fontSize: '11px',
                                                            fontWeight: 600,
                                                            color: '#B45309',
                                                            backgroundColor: '#FEF3C7',
                                                            padding: '4px 10px',
                                                            borderRadius: '6px',
                                                            cursor: loadingAttachmentId === att.id ? 'not-allowed' : 'pointer',
                                                            opacity: loadingAttachmentId === att.id ? 0.7 : 1,
                                                        }}
                                                        title="Ganti berkas ini tanpa mengulang alur persetujuan"
                                                    >
                                                        {loadingAttachmentId === att.id ? (
                                                            <>
                                                                <span style={{ display: 'inline-block', width: '10px', height: '10px', border: '2px solid #B45309', borderTopColor: 'transparent', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
                                                                <span>Replacing...</span>
                                                            </>
                                                        ) : (
                                                            <>
                                                                <Upload size={12} /> Replace
                                                            </>
                                                        )}
                                                    </button>
                                                )}

                                                {/* Delete Button */}
                                                {canManageAttachments && (
                                                    <button
                                                        type="button"
                                                        disabled={loadingAttachmentId === att.id}
                                                        onClick={() => {
                                                            setDeleteTargetAtt(att);
                                                            setIsDeleteModalOpen(true);
                                                        }}
                                                        style={{
                                                            display: 'inline-flex',
                                                            alignItems: 'center',
                                                            gap: '4px',
                                                            border: '1px solid #FECACA',
                                                            fontSize: '11px',
                                                            fontWeight: 600,
                                                            color: '#DC2626',
                                                            backgroundColor: '#FEE2E2',
                                                            padding: '4px 10px',
                                                            borderRadius: '6px',
                                                            cursor: loadingAttachmentId === att.id ? 'not-allowed' : 'pointer',
                                                            opacity: loadingAttachmentId === att.id ? 0.7 : 1,
                                                        }}
                                                        title="Hapus berkas ini tanpa mengulang alur persetujuan"
                                                    >
                                                        <Trash2 size={12} /> Delete
                                                    </button>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <div style={{ textAlign: 'center', padding: '16px', color: 'var(--text-secondary)', fontSize: '12px', border: '1px dashed var(--border-color)', borderRadius: '8px' }}>
                                    Belum ada berkas lampiran pendukung.
                                </div>
                            )}
                        </div>
                    )}
                    {/* Document Action (Approval) */}
                    {canShowApproval && (
                        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', marginTop: '16px' }}>
                            <button
                                onClick={() => setIsRejectModalOpen(true)}
                                disabled={loadingApprove || loadingRouting || loadingReject}
                                style={{ border: '1px solid var(--danger)', color: 'var(--danger)', background: '#fff', borderRadius: '6px', padding: '8px 16px', cursor: 'pointer', fontSize: '11px', fontWeight: 700 }}
                            >
                                {loadingReject ? 'Processing...' : 'Reject & Return'}
                            </button>
                            {['1', '3'].includes(String(document.status)) && (
                                <button
                                    onClick={() => setIsConfirmRoutingOpen(true)}
                                    disabled={loadingApprove || loadingRouting || loadingReject}
                                    style={{ border: '1px solid var(--primary)', color: 'var(--primary)', background: '#fff', borderRadius: '6px', padding: '8px 16px', cursor: (loadingApprove || loadingRouting || loadingReject) ? 'not-allowed' : 'pointer', fontSize: '11px', fontWeight: 700, display: 'inline-flex', alignItems: 'center', gap: '6px' }}
                                >
                                    {loadingRouting ? (
                                        <>
                                            <svg style={{ animation: 'spin 1s linear infinite', width: '12px', height: '12px' }} fill="none" viewBox="0 0 24 24">
                                                <circle style={{ opacity: 0.25 }} cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                                <path style={{ opacity: 0.75 }} fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                                            </svg>
                                            <span>Processing...</span>
                                        </>
                                    ) : 'Approved by DC IMS'}
                                </button>
                            )}
                            {['1', '3', '6'].includes(String(document.status)) && (
                                <button
                                    onClick={() => {
                                        if (isDocumentExpired(document)) {
                                            showErrorModal(
                                                `Tanggal dokumen masa berlaku tidak dapat lebih rendah dari tanggal penguploadan/hari ini karena sudah masuk kategori obsolete (masa berlaku 4 tahun telah berakhir pada ${getDocumentExpiryFormatted(document)}). Dokumen ini tidak dapat dilakukan Approve to Publish. Silakan buat revisi baru atau perbarui tanggal dokumen.`,
                                                'Masa Berlaku Kedaluwarsa (Obsolete)'
                                            );
                                            return;
                                        }
                                        setIsConfirmApproveOpen(true);
                                    }}
                                    disabled={loadingApprove || loadingRouting || loadingReject}
                                    style={{
                                        border: 'none',
                                        color: '#fff',
                                        backgroundColor: 'var(--primary)',
                                        borderRadius: '6px',
                                        padding: '8px 16px',
                                        cursor: (loadingApprove || loadingRouting || loadingReject) ? 'not-allowed' : 'pointer',
                                        opacity: loadingApprove ? 0.7 : 1,
                                        fontSize: '11px',
                                        fontWeight: 700,
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        gap: '6px'
                                    }}
                                >
                                    {loadingApprove ? (
                                        <>
                                            <svg style={{ animation: 'spin 1s linear infinite', width: '12px', height: '12px', color: '#fff' }} fill="none" viewBox="0 0 24 24">
                                                <circle style={{ opacity: 0.25 }} cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                                <path style={{ opacity: 0.75 }} fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                                            </svg>
                                            <span>Processing...</span>
                                        </>
                                    ) : 'Approve to Publish'}
                                </button>
                            )}
                        </div>
                    )}
                </main>                {/* Modal Reject & Return */}
                {isRejectModalOpen && (
                    <div style={{
                        position: 'fixed',
                        top: 0, left: 0, right: 0, bottom: 0,
                        backgroundColor: 'rgba(15, 23, 42, 0.4)',
                        backdropFilter: 'blur(4px)',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        zIndex: 9999
                    }}>
                        <div style={{
                            backgroundColor: 'var(--card-bg)',
                            border: '1px solid var(--border-color)',
                            borderRadius: '16px',
                            padding: '28px',
                            width: '90%',
                            maxWidth: '520px',
                            boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)'
                        }}>
                            <h3 style={{ fontSize: '15px', fontWeight: 700, color: 'var(--text-primary)', marginBottom: '8px' }}>
                                Reject & Return Revision
                            </h3>
                            <p style={{ fontSize: '11.5px', color: 'var(--text-secondary)', marginBottom: '16px', lineHeight: '1.5' }}>
                                Dokumen akan ditolak dan dikembalikan ke pembuat (Draft). Silakan berikan alasan atau catatan revisi di bawah ini.
                            </p>
                            <div style={{ marginBottom: '20px' }}>
                                <label style={{ fontSize: '10px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px', textTransform: 'uppercase' }}>
                                    Alasan Return / Catatan Revisi <span style={{ color: 'var(--danger)' }}>*</span>
                                </label>
                                <textarea
                                    value={notes}
                                    onChange={e => setNotes(e.target.value)}
                                    placeholder="Tulis alasan revisi/return secara detail..."
                                    style={{ width: '100%', minHeight: '120px', padding: '10px 12px', border: '1px solid var(--border-color)', borderRadius: '8px', fontSize: '11.5px', outline: 'none' }}
                                    required
                                />
                            </div>

                            {/* File Upload Evidence */}
                            <div style={{ marginBottom: '20px' }}>
                                <label style={{ fontSize: '10px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px', textTransform: 'uppercase' }}>
                                    Lampiran Bukti / Evidence (Optional)
                                </label>
                                <div style={{ border: '2px dashed var(--border-color)', borderRadius: '8px', padding: '16px', textAlign: 'center', backgroundColor: '#f8fafc' }}>
                                    <input
                                        type="file"
                                        multiple
                                        id="reject-files-input"
                                        onChange={e => {
                                            const newFiles = Array.from(e.target.files || []);
                                            setRejectFiles(prev => [...prev, ...newFiles]);
                                        }}
                                        style={{ display: 'none' }}
                                    />
                                    <label htmlFor="reject-files-input" style={{ cursor: 'pointer', display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '6px' }}>
                                        <span style={{ fontSize: '11px', fontWeight: 600, color: 'var(--primary)', textDecoration: 'underline' }}>
                                            Pilih File Evidence
                                        </span>
                                        <span style={{ fontSize: '9px', color: 'var(--text-secondary)' }}>
                                            .docx,.pdf,.jpg,.png (Max 20MB per file)
                                        </span>
                                    </label>
                                </div>
                                {rejectFiles.length > 0 && (
                                    <div style={{ marginTop: '10px', display: 'flex', flexDirection: 'column', gap: '6px' }}>
                                        {rejectFiles.map((file, idx) => (
                                            <div key={idx} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', backgroundColor: '#fff', border: '1px solid var(--border-color)', borderRadius: '4px', padding: '4px 8px', fontSize: '10px' }}>
                                                <span style={{ fontWeight: 600, color: 'var(--text-primary)', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', maxWidth: '350px' }}>
                                                    {file.name}
                                                </span>
                                                <button
                                                    onClick={() => setRejectFiles(prev => prev.filter((_, i) => i !== idx))}
                                                    style={{ border: 'none', background: 'none', color: 'var(--danger)', cursor: 'pointer', fontSize: '10px', fontWeight: 700 }}
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>

                            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px' }}>
                                <button
                                    onClick={() => {
                                        setIsRejectModalOpen(false);
                                        setNotes('');
                                        setRejectFiles([]);
                                    }}
                                    disabled={loadingReject}
                                    style={{ border: '1px solid var(--border-color)', color: 'var(--text-secondary)', background: '#fff', borderRadius: '6px', padding: '8px 16px', cursor: 'pointer', fontSize: '11px', fontWeight: 700 }}
                                >
                                    Batal
                                </button>
                                <button
                                    onClick={handleReject}
                                    disabled={loadingReject}
                                    style={{ border: 'none', color: '#fff', backgroundColor: 'var(--danger)', borderRadius: '6px', padding: '8px 16px', cursor: loadingReject ? 'not-allowed' : 'pointer', fontSize: '11px', fontWeight: 700, display: 'inline-flex', alignItems: 'center', gap: '6px' }}
                                >
                                    {loadingReject ? (
                                        <>
                                            <svg style={{ animation: 'spin 1s linear infinite', width: '12px', height: '12px', color: '#fff' }} fill="none" viewBox="0 0 24 24">
                                                <circle style={{ opacity: 0.25 }} cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                                <path style={{ opacity: 0.75 }} fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                                            </svg>
                                            <span>Processing...</span>
                                        </>
                                    ) : (
                                        'Return'
                                    )}
                                </button>
                            </div>
                        </div>
                    </div>
                )}

                {/* RIGHT SIDEBAR: Progress Alur Timeline */}
                <aside style={{ display: 'flex', flexDirection: 'column', gap: '16px', order: isMobile ? 3 : 3 }}>
                    <div style={{
                        backgroundColor: 'var(--card-bg)',
                        border: '1px solid var(--border-color)',
                        borderRadius: '12px',
                        padding: '16px',
                        boxShadow: 'var(--shadow-sm)'
                    }}>
                        <h4 style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginBottom: '12px', textTransform: 'uppercase' }}>Alur Persetujuan</h4>
                        <StatusTimeline status={document.status} document={document} />
                    </div>

                    <div style={{
                        backgroundColor: 'var(--card-bg)',
                        border: '1px solid var(--border-color)',
                        borderRadius: '12px',
                        padding: '16px',
                        boxShadow: 'var(--shadow-sm)'
                    }}>
                        <h4 style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginBottom: '12px', textTransform: 'uppercase' }}>Aktivitas Dokumen</h4>

                        {document.activities && document.activities.length > 0 ? (
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                                {[...document.activities]
                                    .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
                                    .map(act => (
                                    <div key={act.id} style={{ borderBottom: '1px solid #f8fafc', paddingBottom: '8px', fontSize: '11px' }}>
                                        <div style={{ fontWeight: 700, color: 'var(--text-primary)' }}>{act.user?.name || 'System'}</div>
                                        <div style={{ color: 'var(--text-secondary)', marginTop: '2px', whiteSpace: 'pre-line' }}>{act.activity}</div>
                                        {act.attachments && act.attachments.length > 0 && (
                                            <div style={{ display: 'flex', flexDirection: 'column', gap: '4px', marginTop: '6px', borderLeft: '2px solid var(--border-color)', paddingLeft: '8px' }}>
                                                {act.attachments.map(file => (
                                                    <span
                                                        key={file.id}
                                                        onClick={() => setPreviewAttachment({ ...file, id: file.id, file_name: file.name, type: 'activity' })}
                                                        style={{ display: 'flex', alignItems: 'center', gap: '4px', color: 'var(--primary)', textDecoration: 'underline', textDecorationStyle: 'dotted', cursor: 'pointer', fontSize: '10px' }}
                                                    >
                                                        <FileText size={10} />
                                                        {file.name}
                                                    </span>
                                                ))}
                                            </div>
                                        )}
                                        <div style={{ fontSize: '9px', color: 'var(--text-muted)', marginTop: '4px', display: 'flex', alignItems: 'center', gap: '4px' }}>
                                            <Clock size={10} /> {new Date(act.created_at).toLocaleString('id-ID', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: 'short' })}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <div style={{ textAlign: 'center', padding: '16px', color: 'var(--text-muted)', fontSize: '11px' }}>
                                Belum ada riwayat aktivitas.
                            </div>
                        )}
                    </div>
                </aside>

            </div>

            {previewAttachment && (
                <BlobPreviewModal
                    attachment={previewAttachment}
                    onClose={() => setPreviewAttachment(null)}
                />
            )}

            <ConfirmationModal
                isOpen={isConfirmRenewOpen}
                type="generic"
                title="Perbarui Dokumen (Revisi)?"
                description="Apakah Anda yakin ingin memperbarui dokumen ini? Dokumen baru versi revisi akan dibuat sebagai Draft."
                confirmText="Ya, Perbarui"
                cancelText="Batal"
                onConfirm={() => {
                    setIsConfirmRenewOpen(false);
                    window.location.href = `/document-system/active/edit/${document.id}`;
                }}
                onCancel={() => setIsConfirmRenewOpen(false)}
            />

            <RoutingModal
                isOpen={isConfirmRoutingOpen}
                title="Approved by DC IMS"
                description="Dokumen disetujui oleh DC IMS untuk dilanjutkan ke alur persetujuan berikutnya. Anda dapat menambahkan catatan dan mengunggah dokumen/lampiran pendukung."
                onClose={() => setIsConfirmRoutingOpen(false)}
                onSubmit={(comment, files) => handleRouting(comment, files)}
                loading={loadingRouting}
            />

            <ConfirmationModal
                isOpen={isConfirmApproveOpen}
                type="generic"
                title="Approve to Publish?"
                description="Dokumen akan diteruskan ke proses persetujuan dan diterbitkan dengan masa berlaku 4 tahun."
                confirmText="Yes"
                cancelText="Cancel"
                onConfirm={() => {
                    setIsConfirmApproveOpen(false);
                    handleApprove();
                }}
                onCancel={() => setIsConfirmApproveOpen(false)}
            />

            <ConfirmationModal
                isOpen={isDeleteModalOpen}
                type="danger"
                title="Hapus Lampiran Dokumen?"
                description={`Apakah Anda yakin ingin menghapus berkas lampiran "${deleteTargetAtt?.file_name || 'ini'}"? Status persetujuan dokumen tidak akan diubah atau diulang.`}
                confirmText="Hapus Lampiran"
                cancelText="Batal"
                onConfirm={async () => {
                    if (deleteTargetAtt) {
                        await handleDeleteAttachment(deleteTargetAtt.id, true);
                        setDeleteTargetAtt(null);
                        setIsDeleteModalOpen(false);
                    }
                }}
                onCancel={() => {
                    setDeleteTargetAtt(null);
                    setIsDeleteModalOpen(false);
                }}
            />

            <ConfirmationModal
                isOpen={errorModal.isOpen}
                type="error"
                title={errorModal.title}
                description={errorModal.message}
                cancelText="Tutup"
                onCancel={closeErrorModal}
            />

            {/* Download Notification Toast */}
            {downloadToast && (
                <div style={{
                    position: 'fixed',
                    bottom: '24px',
                    right: '24px',
                    backgroundColor: '#0f172a',
                    color: '#fff',
                    borderRadius: '12px',
                    padding: '14px 18px',
                    boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.25)',
                    zIndex: 99999,
                    display: 'flex',
                    alignItems: 'center',
                    gap: '12px',
                    maxWidth: '420px',
                    animation: 'fadeIn 0.2s ease-out'
                }}>
                    <div style={{ width: '32px', height: '32px', borderRadius: '50%', backgroundColor: 'rgba(34, 197, 94, 0.2)', color: '#22c55e', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
                        <CheckCircle2 size={18} />
                    </div>
                    <div style={{ flex: 1, fontSize: '11px', lineHeight: 1.4 }}>
                        <div style={{ fontWeight: 700, color: '#fff', marginBottom: '2px' }}>Berkas Sedang Diunduh</div>
                        <div style={{ color: '#94a3b8', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', maxWidth: '300px' }}>{downloadToast.fileName}</div>
                        <div style={{ color: '#4ade80', fontSize: '10.5px', marginTop: '3px', fontWeight: 600 }}>
                            Diunduh: {downloadToast.date}, pukul {downloadToast.time}
                        </div>
                    </div>
                    <button onClick={() => setDownloadToast(null)} style={{ background: 'none', border: 'none', color: '#64748b', cursor: 'pointer', padding: '4px' }}>
                        <X size={14} />
                    </button>
                </div>
            )}
        </div>
    );
}

import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import { ArrowLeft, X, FileText, Loader2, AlertCircle } from 'lucide-react';
import axios from 'axios';
import SearchableSelect from '../Maker/Partials/Components/SearchableSelect';
import SummernoteEditor from '../Maker/Partials/Components/SummernoteEditor';
import InvitedPeopleInput from '../Maker/Partials/Components/InvitedPeopleInput';
import FileDropzone from '@/Components/FileDropzone';
import ConfirmationModal from '@/Components/ConfirmationModal';
import useMaker from '../Maker/Hooks/useMaker';
import BlobPreviewModal from '@/Components/BlobPreviewModal';

export default function Create({ document = null }) {
    const isEdit = !!document;
    const [confirmModal, setConfirmModal] = useState({ isOpen: false, type: 'draft' });
    const [existingAttachments, setExistingAttachments] = useState(document?.attachments || []);
    const [previewAttachment, setPreviewAttachment] = useState(null);
    const [saving, setSaving] = useState(false);
    const [validationErrors, setValidationErrors] = useState({});

    const {
        loading,
        companies, businessProcesses, departments, pjs, employees,
        company, setCompany,
        businessProcess, setBusinessProcess,
        department, setDepartment,
        pj, setPj,
        title, setTitle,
        description, setDescription,
        invitedEmails, setInvitedEmails,
        files, setFiles,
        docCreated, setDocCreated,
        handleSave,
        hasRestoredDraft,
        dismissRestoredDraft,
        clearDraft
    } = useMaker(document, 'jsa');

    const [documentNumber, setDocumentNumber] = useState(document?.document_number || '');
    const [detailLocation, setDetailLocation] = useState(document?.detail_location || '');
    const [employeeList, setEmployeeList] = useState([]);

    useEffect(() => {
        if (company || department) {
            const params = new URLSearchParams();
            if (company) params.append('company_id', company);
            if (department) params.append('department_id', department);

            axios.get(`/api/document-system/employees?${params.toString()}`).then(res => {
                setEmployeeList(res.data?.result || []);
            }).catch(() => {
                setEmployeeList([]);
            });
        } else {
            setEmployeeList([]);
        }
    }, [company, department]);

    const activeEmployees = (employeeList.length > 0 ? employeeList : employees) || [];

    const [saveError, setSaveError] = useState('');

    // Override handleSave for JSA API
    const handleJsaSave = async (statusType) => {
        setSaving(true);
        setSaveError('');
        const formData = new FormData();
        formData.append('title', title);
        formData.append('work_type', title);
        formData.append('location', detailLocation);
        formData.append('document_number', documentNumber);
        formData.append('status', '1'); // Always save as Draft first
        formData.append('description', description);
        formData.append('doc_created', docCreated);
        formData.append('business_process_id', businessProcess || '');
        formData.append('department_id', department || '');
        formData.append('company_id', company);
        formData.append('area_manager_id', pj);

        setValidationErrors({});
        formData.append('has_invited_emails', '1');
        invitedEmails.forEach((email, index) => {
            formData.append(`invited_emails[${index}]`, email);
        });

        files.forEach((file, index) => {
            formData.append(`files[${index}]`, file);
        });

        try {
            const url = isEdit 
                ? `/api/document-system/jsa/${document.id}` 
                : '/api/document-system/jsa';
            
            const res = await axios.post(url, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });

            // If submit mode: auto-submit for review in one step, then go to list
            if (statusType === 'submit') {
                const docId = res.data?.result?.id || document?.id;
                if (docId) {
                    await axios.post(`/api/document-system/jsa/${docId}/submit-review`);
                }
            }

            // Bersihkan draft localStorage setelah simpan berhasil
            if (clearDraft) {
                clearDraft();
            }

            window.location.href = statusType === 'submit' ? '/document-system/jsa/ongoing?tab=review' : '/document-system/jsa/ongoing?tab=draft';
        } catch (err) {
            console.error('Failed to save JSA', err);
            const data = err.response?.data;
            if (data?.errors) {
                const errs = { ...data.errors };
                if (errs.detail_location && !errs.location) {
                    errs.location = errs.detail_location;
                }
                if (errs.location && !errs.detail_location) {
                    errs.detail_location = errs.location;
                }
                Object.keys(data.errors).forEach(key => {
                    if (key.startsWith('files.')) {
                        errs.files = (errs.files || []).concat(data.errors[key]);
                    }
                });
                setValidationErrors(errs);
            }
            const errorMsg = data?.meta?.message || data?.message || 'Gagal menyimpan JSA. Mohon periksa kembali formulir.';
            setSaveError(typeof errorMsg === 'string' ? errorMsg : 'Terdapat kesalahan pada formulir.');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            throw err;
        } finally {
            setSaving(false);
        }
    };


    const handleDeleteAttachment = async (id) => {
        if (!confirm('Apakah Anda yakin ingin menghapus lampiran ini?')) return;
        try {
            await axios.post(`/api/document-system/jsa/attachments/${id}/delete`, {});
            const updated = existingAttachments.filter(att => att.id !== id);
            setExistingAttachments(updated);
            if (updated.length === 0 && files.length === 0) {
                setValidationErrors(v => ({ ...v, files: ['Berkas dokumen / lampiran wajib diunggah sebelum menyimpan.'] }));
            }
        } catch (err) {
            console.error('Failed to delete JSA attachment', err);
            alert('Gagal menghapus lampiran.');
        }
    };

    const handleFilesAdded = (newFiles) => {
        const allowedExts = ['pdf', 'docx', 'xlsx', 'png', 'jpg', 'jpeg'];
        const maxSize = 50 * 1024 * 1024; // 50MB
        const invalidFiles = [];
        const validFiles = [];

        newFiles.forEach(file => {
            const ext = file.name.split('.').pop().toLowerCase();
            if (!allowedExts.includes(ext)) {
                invalidFiles.push(`Berkas "${file.name}" memiliki ekstensi .${ext} yang tidak didukung (hanya: ${allowedExts.join(', ')}).`);
            } else if (file.size > maxSize) {
                invalidFiles.push(`Berkas "${file.name}" melebihi ukuran maksimum 50 MB.`);
            } else {
                validFiles.push(file);
            }
        });

        if (invalidFiles.length > 0) {
            setValidationErrors(prev => ({ ...prev, files: invalidFiles }));
            setSaveError(invalidFiles[0]);
        } else {
            setValidationErrors(prev => ({ ...prev, files: null }));
        }

        if (validFiles.length > 0) {
            setFiles(prev => [...prev, ...validFiles]);
            setValidationErrors(prev => ({ ...prev, files: null }));
        }
    };

    const handleConfirmSave = async () => {
        try {
            await handleJsaSave(confirmModal.type);
            setConfirmModal(prev => ({ ...prev, isOpen: false }));
        } catch (err) {
            // Biarkan modal tertutup agar error banner terlihat
            setConfirmModal(prev => ({ ...prev, isOpen: false }));
        }
    };

    const triggerSave = (type) => {
        setSaveError('');
        const errors = {};

        if (!company) errors.company_id = ['Perusahaan wajib dipilih.'];
        if (!title || !title.trim()) errors.title = ['Judul JSA wajib diisi.'];
        if (!detailLocation || !detailLocation.trim()) {
            errors.location = ['Detail Lokasi wajib diisi.'];
        }

        // Validasi lampiran wajib saat simpan draft maupun submit
        if (files.length === 0 && existingAttachments.length === 0) {
            errors.files = [
                type === 'submit'
                    ? 'Berkas dokumen / lampiran utama wajib diunggah sebelum mengajukan review.'
                    : 'Berkas dokumen / lampiran wajib diunggah sebelum menyimpan.'
            ];
        }

        if (Object.keys(errors).length > 0) {
            setValidationErrors(errors);
            setSaveError('Mohon lengkapi seluruh field wajib bertanda bintang (*) sebelum menyimpan.');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        setValidationErrors({});
        setConfirmModal({ isOpen: true, type });
    };

    const handleCancel = () => {
        if (clearDraft) {
            clearDraft();
        }
        window.location.href = '/document-system/jsa';
    };

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px' }}>
            <Head title={isEdit ? "Edit JSA" : "Create New JSA"} />

            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '24px', borderBottom: '1px solid var(--border-color)', paddingBottom: '12px', maxWidth: '800px', margin: '0 auto 24px auto' }}>
                <button 
                    type="button" 
                    onClick={handleCancel} 
                    style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px', background: 'none', border: 'none', cursor: 'pointer', padding: 0 }}
                >
                    <ArrowLeft size={16} /> Kembali ke JSA
                </button>
                <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>Siklus Pembuatan JSA Baru</span>
            </div>

            <div style={{ display: 'flex', justifyContent: 'center' }}>
                <div style={{ width: '100%', maxWidth: '800px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px', boxShadow: 'var(--shadow-premium)' }}>

                    {/* Alert Banner for Save / Validation Errors */}
                    {(saveError || Object.keys(validationErrors).length > 0) && (
                        <div style={{
                            backgroundColor: '#fef2f2',
                            border: '1.5px solid #f87171',
                            borderRadius: '12px',
                            padding: '16px 20px',
                            marginBottom: '24px',
                            display: 'flex',
                            flexDirection: 'column',
                            gap: '4px',
                        }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#b91c1c', fontWeight: 700, fontSize: '13px' }}>
                                <AlertCircle size={18} />
                                <span>Perhatian: Formulir belum lengkap atau terdapat kesalahan</span>
                            </div>
                            <p style={{ fontSize: '12px', color: '#dc2626', margin: '2px 0 0 26px', lineHeight: 1.5 }}>
                                {saveError || 'Mohon lengkapi seluruh field wajib bertanda bintang (*) sebelum menyimpan.'}
                            </p>
                        </div>
                    )}

                    {/* Owner Info */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Owner Information
                        </h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                    COMPANY <span style={{ color: '#ef4444' }}>*</span>
                                </label>
                                <SearchableSelect 
                                    options={companies} 
                                    value={company} 
                                    onChange={(val) => { setCompany(val); setValidationErrors(prev => ({ ...prev, company_id: null })); }} 
                                    placeholder="Pilih Perusahaan..." 
                                    hasError={!!validationErrors.company_id}
                                />
                                {validationErrors.company_id && (
                                    <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                        {Array.isArray(validationErrors.company_id) ? validationErrors.company_id[0] : validationErrors.company_id}
                                    </span>
                                )}
                            </div>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>BISNIS PROSES</label>
                                <SearchableSelect 
                                    options={businessProcesses} 
                                    value={businessProcess} 
                                    onChange={(val) => { setBusinessProcess(val); setValidationErrors(prev => ({ ...prev, business_process_id: null })); }} 
                                    placeholder="Pilih Bisnis Proses..." 
                                    hasError={!!validationErrors.business_process_id}
                                />
                                {validationErrors.business_process_id && (
                                    <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                        {Array.isArray(validationErrors.business_process_id) ? validationErrors.business_process_id[0] : validationErrors.business_process_id}
                                    </span>
                                )}
                            </div>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>DEPARTMENT</label>
                                <SearchableSelect 
                                    options={departments} 
                                    value={department} 
                                    onChange={(val) => { setDepartment(val); setValidationErrors(prev => ({ ...prev, department_id: null })); }} 
                                    placeholder="Pilih Departemen..." 
                                    hasError={!!validationErrors.department_id}
                                />
                                {validationErrors.department_id && (
                                    <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                        {Array.isArray(validationErrors.department_id) ? validationErrors.department_id[0] : validationErrors.department_id}
                                    </span>
                                )}
                            </div>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>PENANGGUNG JAWAB</label>
                                <SearchableSelect 
                                    options={pjs} 
                                    value={pj} 
                                    onChange={(val) => { setPj(val); setValidationErrors(prev => ({ ...prev, area_manager_id: null })); }} 
                                    placeholder="Pilih Penanggung Jawab..." 
                                    hasError={!!validationErrors.area_manager_id}
                                />
                                {validationErrors.area_manager_id && (
                                    <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                        {Array.isArray(validationErrors.area_manager_id) ? validationErrors.area_manager_id[0] : validationErrors.area_manager_id}
                                    </span>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Detailed Document */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Detailed Document
                        </h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                    TITLE <span style={{ color: '#ef4444' }}>*</span>
                                </label>
                                <input 
                                    type="text" 
                                    value={title} 
                                    onChange={e => { setTitle(e.target.value); setValidationErrors(prev => ({ ...prev, title: null })); }} 
                                    placeholder="Masukkan Judul Dokumen..." 
                                    style={{ 
                                        width: '100%', 
                                        height: '40px', 
                                        border: validationErrors.title ? '1.5px solid #ef4444' : '1px solid var(--border-color)', 
                                        borderRadius: '8px', 
                                        padding: '0 12px', 
                                        fontSize: '12px', 
                                        outline: 'none',
                                        backgroundColor: '#fff'
                                    }}
                                />
                                {validationErrors.title && (
                                    <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                        {Array.isArray(validationErrors.title) ? validationErrors.title[0] : validationErrors.title}
                                    </span>
                                )}
                            </div>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                    DATE OF CREATE DOCUMENT <span style={{ color: '#ef4444' }}>*</span>
                                </label>
                                <input 
                                    type="date" 
                                    value={docCreated} 
                                    onChange={e => { setDocCreated(e.target.value); setValidationErrors(prev => ({ ...prev, doc_created: null })); }} 
                                    style={{ 
                                        width: '100%', 
                                        height: '40px', 
                                        border: validationErrors.doc_created ? '1.5px solid #ef4444' : '1px solid var(--border-color)', 
                                        borderRadius: '8px', 
                                        padding: '0 12px', 
                                        fontSize: '12px', 
                                        outline: 'none',
                                        backgroundColor: '#fff'
                                    }}
                                />
                                {validationErrors.doc_created && (
                                    <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                        {Array.isArray(validationErrors.doc_created) ? validationErrors.doc_created[0] : validationErrors.doc_created}
                                    </span>
                                )}
                            </div>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>DOCUMENT NUMBER (OPTIONAL)</label>
                                <input 
                                    type="text" 
                                    value={documentNumber} 
                                    onChange={e => { setDocumentNumber(e.target.value); setValidationErrors(prev => ({ ...prev, document_number: null })); }} 
                                    placeholder="Masukkan Nomor Dokumen..." 
                                    style={{ 
                                        width: '100%', 
                                        height: '40px', 
                                        border: validationErrors.document_number ? '1.5px solid #ef4444' : '1px solid var(--border-color)', 
                                        borderRadius: '8px', 
                                        padding: '0 12px', 
                                        fontSize: '12px', 
                                        outline: 'none',
                                        backgroundColor: '#fff'
                                    }}
                                />
                                {validationErrors.document_number && (
                                    <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                        {Array.isArray(validationErrors.document_number) ? validationErrors.document_number[0] : validationErrors.document_number}
                                    </span>
                                )}
                            </div>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                    DETAIL LOCATION <span style={{ color: '#ef4444' }}>*</span>
                                </label>
                                <input 
                                    type="text" 
                                    value={detailLocation} 
                                    onChange={e => { setDetailLocation(e.target.value); setValidationErrors(prev => ({ ...prev, location: null, detail_location: null })); }} 
                                    placeholder="Masukkan Detail Lokasi..." 
                                    style={{ 
                                        width: '100%', 
                                        height: '40px', 
                                        border: (validationErrors.location || validationErrors.detail_location) ? '1.5px solid #ef4444' : '1px solid var(--border-color)', 
                                        borderRadius: '8px', 
                                        padding: '0 12px', 
                                        fontSize: '12px', 
                                        outline: 'none',
                                        backgroundColor: '#fff'
                                    }}
                                />
                                {(validationErrors.location || validationErrors.detail_location) && (
                                    <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                        {Array.isArray(validationErrors.location || validationErrors.detail_location) 
                                            ? (validationErrors.location || validationErrors.detail_location)[0] 
                                            : (validationErrors.location || validationErrors.detail_location)}
                                    </span>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Section: Mengetahui / Invited People */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Mengetahui
                        </h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                            <div>
                                <SearchableSelect 
                                    options={activeEmployees} 
                                    value={invitedEmails} 
                                    onChange={setInvitedEmails} 
                                    placeholder="Select Employee" 
                                    isMulti={true} 
                                />
                            </div>
                            <div>
                                <InvitedPeopleInput value={invitedEmails} onChange={setInvitedEmails} />
                                <p style={{ fontSize: '10px', color: 'var(--text-muted)', marginTop: '4px' }}>Dapat menambahkan email mitra non-demomining manual (contoh: demo.user15@example.com).</p>
                            </div>
                        </div>
                    </div>

                    {/* Description */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Description
                        </h3>
                        <SummernoteEditor value={description} onChange={setDescription} />
                    </div>

                    {/* Attachment */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Attachment <span style={{ color: '#ef4444' }}>*</span>
                        </h3>
                        <FileDropzone onFileDrop={handleFilesAdded} hasError={!!validationErrors.files} />
                        {validationErrors.files && (
                            <span style={{ color: '#ef4444', fontSize: '10.5px', marginTop: '6px', display: 'block', fontWeight: 600 }}>
                                {Array.isArray(validationErrors.files) ? validationErrors.files[0] : validationErrors.files}
                            </span>
                        )}
                        {files.length > 0 && (
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '6px', marginTop: '8px' }}>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)' }}>FILE YANG AKAN DI-UPLOAD</label>
                                {files.map((file, idx) => (
                                    <div key={idx} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '8px 12px', border: '1px dashed var(--success)', borderRadius: '6px', backgroundColor: 'rgba(47, 191, 113, 0.03)' }}>
                                        <span style={{ fontSize: '11px', fontWeight: 600, color: 'var(--success)' }}>
                                            ✓ {file.name}
                                        </span>
                                        <button 
                                            type="button" 
                                            onClick={() => {
                                                setFiles(prev => {
                                                    const updated = prev.filter((_, i) => i !== idx);
                                                    if (updated.length === 0 && existingAttachments.length === 0) {
                                                        setValidationErrors(v => ({ ...v, files: ['Berkas dokumen / lampiran wajib diunggah sebelum menyimpan.'] }));
                                                    } else {
                                                        setValidationErrors(v => ({ ...v, files: null }));
                                                    }
                                                    return updated;
                                                });
                                            }}
                                            style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', border: 'none', background: 'transparent', cursor: 'pointer', color: 'var(--danger)', padding: '4px' }}
                                            title="Batalkan Upload"
                                        >
                                            <X size={14} />
                                        </button>
                                    </div>
                                ))}
                            </div>
                        )}
                        {existingAttachments.length > 0 && (
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', marginTop: '12px' }}>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)' }}>FILE LAMPIRAN SAAT INI</label>
                                {existingAttachments.map(att => {
                                    const fileName = att.file_name || att.file_path?.split('/').pop() || 'Unnamed File';
                                    return (
                                        <div key={att.id} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', backgroundColor: '#f8fafc' }}>
                                            <span
                                                onClick={() => setPreviewAttachment({ ...att, file_name: fileName, type: 'jsa' })}
                                                style={{ fontSize: '11px', fontWeight: 600, color: 'var(--primary)', cursor: 'pointer', textDecoration: 'underline' }}
                                                title="Klik untuk preview lampiran"
                                            >
                                                {fileName}
                                            </span>
                                            <button 
                                                type="button" 
                                                onClick={() => handleDeleteAttachment(att.id)}
                                                style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', border: 'none', background: 'transparent', cursor: 'pointer', color: 'var(--danger)', padding: '4px' }}
                                                title="Hapus Lampiran"
                                            >
                                                <X size={14} />
                                            </button>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </div>

                    {/* Actions */}
                    <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '12px', borderTop: '1px solid var(--border-color)', paddingTop: '24px' }}>
                        <button 
                            type="button" 
                            onClick={handleCancel} 
                            style={{ display: 'inline-flex', alignItems: 'center', height: '40px', padding: '0 20px', border: '1px solid var(--border-color)', borderRadius: '8px', textDecoration: 'none', color: 'var(--text-secondary)', fontSize: '12px', fontWeight: 600, background: '#fff', cursor: 'pointer' }}
                        >
                            Cancel
                        </button>
                        <button onClick={() => triggerSave('draft')} disabled={saving} style={{ height: '40px', padding: '0 20px', backgroundColor: '#e2e8f0', border: 'none', borderRadius: '8px', color: 'var(--text-primary)', fontSize: '12px', fontWeight: 600, cursor: saving ? 'not-allowed' : 'pointer' }}>
                            Save as Draft
                        </button>
                        <button onClick={() => triggerSave('submit')} disabled={saving} style={{ height: '40px', padding: '0 20px', backgroundColor: 'var(--primary)', border: 'none', borderRadius: '8px', color: '#fff', fontSize: '12px', fontWeight: 600, cursor: saving ? 'not-allowed' : 'pointer', display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
                            {saving ? <><Loader2 size={14} /> Saving...</> : 'Submit for Review'}
                        </button>
                    </div>

                </div>
            </div>

            <ConfirmationModal 
                isOpen={confirmModal.isOpen} 
                type={confirmModal.type} 
                title={confirmModal.type === 'submit' ? 'Kirim JSA untuk Review?' : 'Simpan JSA sebagai Draft?'}
                description={confirmModal.type === 'submit'
                    ? 'Dokumen JSA akan dikirim ke reviewer untuk proses verifikasi dan persetujuan.'
                    : 'Dokumen JSA akan disimpan sebagai draft terlebih dahulu dan dapat diedit kembali nanti.'}
                confirmText={confirmModal.type === 'submit' ? 'Ya, Kirim Review' : 'Simpan Draft'}
                cancelText="Batal"
                loading={saving}
                onCancel={() => setConfirmModal(prev => ({ ...prev, isOpen: false }))} 
                onConfirm={handleConfirmSave} 
            />

            {previewAttachment && (
                <BlobPreviewModal
                    attachment={previewAttachment}
                    onClose={() => setPreviewAttachment(null)}
                />
            )}
        </div>
    );
}

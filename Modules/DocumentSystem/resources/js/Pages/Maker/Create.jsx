import { AlertCircle, ArrowLeft, X, Info } from 'lucide-react';
import React, { useState } from 'react';

import BlobPreviewModal from '@/Components/BlobPreviewModal';
import ConfirmationModal from '@/Components/ConfirmationModal';
import FileDropzone from '@/Components/FileDropzone';
import { Head } from '@inertiajs/react';
import InvitedPeopleInput from './Partials/Components/InvitedPeopleInput';
import SearchableSelect from './Partials/Components/SearchableSelect';
import SummernoteEditor from './Partials/Components/SummernoteEditor';
import axios from 'axios';
import useMaker from './Hooks/useMaker';
import { validateMakerForm } from './Utils/makerFormRules';

const cleanSopCode = (raw) => {
    if (!raw) return '';
    const clean = String(raw).replace(/^(SOP|WIN|FORM|F)-/i, '');
    const match = clean.match(/^([A-Z0-9]+(?:-[A-Z0-9]+)*-\d+)/i);
    return match ? match[1] : clean;
};

export default function Create({ document = null, canDirectPublish = false }) {
    const [existingAttachments, setExistingAttachments] = useState(document?.attachments || []);
    const [previewAttachment, setPreviewAttachment] = useState(null);
    const [confirmModal, setConfirmModal] = useState({ isOpen: false, type: 'draft' });

    const handleDeleteAttachment = async (attId) => {
        if (!window.confirm('Apakah Anda yakin ingin menghapus lampiran ini?')) return;
        try {
            await axios.post(`/api/document-system/attachments/${attId}/delete`, {});
            setExistingAttachments(prev => prev.filter(att => att.id !== attId));
        } catch (err) {
            console.error('Failed to delete attachment', err);
            alert('Gagal menghapus lampiran.');
        }
    };

    const {
        loading,
        saveError, setSaveError,
        validationErrors, setValidationErrors,
        isPolicy,
        isDeptEmployeesPj,
        companies, businessProcesses, departments, pjs, employees, modules, categories, mappings, activeSops,
        company, setCompany,
        businessProcess, setBusinessProcess,
        department, setDepartment,
        pj, setPj,
        module, setModule,
        category, setCategory,
        mapping, setMapping,
        uploadType, setUploadType,
        documentLevel, setDocumentLevel,
        manualDocNumber, setManualDocNumber,
        sopNumber, setSopNumber,
        winNumber, setWinNumber,
        formNumber, setFormNumber,
        title, setTitle,
        revision, setRevision,
        description, setDescription,
        invitedEmails, setInvitedEmails,
        files, setFiles,
        parentDocumentId, setParentDocumentId,
        docCreated, setDocCreated,
        handleSave,
        hasRestoredDraft,
        dismissRestoredDraft,
        clearDraft
    } = useMaker(document, 'standard', canDirectPublish);

    const triggerSave = (type) => {
        setSaveError('');
        const errors = validateMakerForm({
            isPolicy,
            company,
            businessProcess,
            department,
            uploadType,
            documentLevel,
            title,
            docCreated,
            parentDocumentId,
            sopNumber,
            winNumber,
            formNumber,
            filesCount: files.length,
            existingAttachmentsCount: existingAttachments.length,
            saveType: type,
            existingValidationErrors: validationErrors,
        });

        if (Object.keys(errors).length > 0) {
            setValidationErrors(errors);
            const firstErrMsg = errors.sop_number?.[0] || errors.sop_add_win?.[0] || errors.sop_add_form?.[0] || errors.files?.[0] || 'Mohon lengkapi seluruh field wajib bertanda bintang (*) sebelum menyimpan.';
            setSaveError(firstErrMsg);
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        setValidationErrors({});
        setConfirmModal({ isOpen: true, type });
    };

    const handleConfirmSave = async () => {
        try {
            await handleSave(confirmModal.type);
        } catch (err) {
            console.error('Save failed:', err);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } finally {
            setConfirmModal(prev => ({ ...prev, isOpen: false }));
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
        }
    };

    const isEdit = !!document;

    const handleCancel = (e) => {
        e?.preventDefault();
        if (clearDraft) {
            clearDraft();
        }
        window.location.href = '/document-system/active';
    };

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px' }}>
            <Head title={isEdit ? "Edit Document" : "Create New Document"} />

            {/* Header Navigation */}
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '24px', borderBottom: '1px solid var(--border-color)', paddingBottom: '12px',  margin: '0 auto 24px auto' }}>
                <a href="/document-system/active" onClick={handleCancel} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px', cursor: 'pointer' }}>
                    <ArrowLeft size={16} /> Kembali ke Active Document
                </a>
                <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>{isEdit ? "Siklus Pembaharuan Dokumen" : "Siklus Pembuatan Dokumen Baru"}</span>
            </div>

            <div style={{ display: 'flex', justifyContent: 'center' }}>
                <div style={{ width: '100%', maxWidth: '800px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px', boxShadow: 'var(--shadow-premium)' }}>

                    {/* Alert Banner for Validation / Save Errors */}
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



                    {/* Section 1: Mapping Info */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Mapping Information
                        </h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>MODULE</label>
                                <SearchableSelect options={modules} value={module} onChange={setModule} placeholder="Pilih Modul..." />
                            </div>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>CATEGORY</label>
                                <SearchableSelect options={categories} value={category} onChange={setCategory} placeholder="Pilih Kategori..." />
                            </div>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>MAPPING</label>
                                <SearchableSelect options={mappings} value={mapping} onChange={setMapping} placeholder="Pilih Mapping..." />
                            </div>
                        </div>
                    </div>

                    {/* Section 2: Owner Info */}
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
                            {!isPolicy && (
                                <div>
                                    <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                        BISNIS PROSES <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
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
                            )}
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                    DEPARTMENT <span style={{ color: '#ef4444' }}>*</span>
                                </label>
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
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                    PENANGGUNG JAWAB
                                    {isPolicy && <span style={{ marginLeft: '6px', fontSize: '10px', color: '#0369a1', fontWeight: 600 }}>• KTT Company</span>}
                                    {!isPolicy && isDeptEmployeesPj && <span style={{ marginLeft: '6px', fontSize: '10px', color: '#0369a1', fontWeight: 600 }}>• Karyawan Department</span>}
                                </label>
                                <SearchableSelect
                                    options={pjs}
                                    value={pj}
                                    onChange={setPj}
                                    placeholder={
                                        isPolicy
                                            ? 'Otomatis dari KTT Company...'
                                            : (isDeptEmployeesPj ? 'Pilih Karyawan Department...' : 'Pilih Penanggung Jawab...')
                                    }
                                />
                                {isPolicy && company && pjs.length === 0 && (
                                    <span style={{ color: '#d97706', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                        KTT / PJO belum diset pada Master Company yang dipilih.
                                    </span>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Section 3: Document Content */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Document
                        </h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                            <div>
                                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                    JENIS UPLOAD <span style={{ color: '#ef4444' }}>*</span>
                                </label>
                                <select
                                    value={uploadType}
                                    onChange={e => { setUploadType(e.target.value); setValidationErrors(prev => ({ ...prev, upload_type: null })); }}
                                    style={{
                                        width: '100%',
                                        padding: '8px 12px',
                                        border: validationErrors.upload_type ? '1.5px solid #ef4444' : '1px solid var(--border-color)',
                                        borderRadius: '6px',
                                        fontSize: '11px',
                                        backgroundColor: '#fff'
                                    }}
                                >
                                    <option value="">Select Jenis Upload</option>
                                    <option value="document">Dokumen</option>
                                    <option value="record">Rekaman</option>
                                </select>
                                {validationErrors.upload_type && (
                                    <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                        {Array.isArray(validationErrors.upload_type) ? validationErrors.upload_type[0] : validationErrors.upload_type}
                                    </span>
                                )}
                            </div>
                            {!isPolicy && (
                                <div>
                                    <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                        DOCUMENT LEVEL <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <select
                                        value={documentLevel}
                                        onChange={e => { setDocumentLevel(e.target.value); setValidationErrors(prev => ({ ...prev, document_level: null })); }}
                                        style={{
                                            width: '100%',
                                            padding: '8px 12px',
                                            border: validationErrors.document_level ? '1.5px solid #ef4444' : '1px solid var(--border-color)',
                                            borderRadius: '6px',
                                            fontSize: '11px',
                                            backgroundColor: '#fff'
                                        }}
                                    >
                                        <option value="">Select Document Level</option>
                                        <option value="SOP">SOP (Standard Operating Procedure)</option>
                                        <option value="TS">TS (Technical Standard)</option>
                                        <option value="MN">MN (Manual)</option>
                                        <option value="WIN">WIN (Work Instruction)</option>
                                        <option value="FORM">FORM (Formulir)</option>
                                    </select>
                                    {validationErrors.document_level && (
                                        <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                            {Array.isArray(validationErrors.document_level) ? validationErrors.document_level[0] : validationErrors.document_level}
                                        </span>
                                    )}
                                </div>
                            )}

                            {isPolicy && (
                                <div>
                                    <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                        DOCUMENT NUMBER (OPSIONAL / MANUAL)
                                    </label>
                                    <input
                                        value={manualDocNumber}
                                        onChange={e => setManualDocNumber(e.target.value)}
                                        placeholder="Masukkan nomor dokumen manual jika ada (opsional)..."
                                        style={{
                                            width: '100%',
                                            padding: '8px 12px',
                                            border: '1px solid var(--border-color)',
                                            borderRadius: '6px',
                                            fontSize: '11px',
                                            backgroundColor: '#fff',
                                            boxSizing: 'border-box',
                                        }}
                                    />
                                </div>
                            )}

                            {!isPolicy && uploadType === 'document' && (documentLevel === 'WIN' || documentLevel === 'FORM') && (
                                <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                                    <div>
                                        <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px' }}>
                                            SOP NUMBER <span style={{ color: '#ef4444' }}>*</span>
                                            {mapping && <span style={{ marginLeft: '6px', fontSize: '10px', color: '#16a34a', fontWeight: 600 }}>✓ Disesuaikan dengan Mapping terpilih</span>}
                                        </label>
                                        <SearchableSelect
                                            options={activeSops.map(s => {
                                                const ccowTag = s.company_code ? `[${s.company_code}] ` : '';
                                                return {
                                                    id: s.id,
                                                    name: `${ccowTag}${cleanSopCode(s.clean_code || s.document_number || s.full_code)} — ${s.title}`,
                                                    code: cleanSopCode(s.clean_code || s.document_number || s.full_code),
                                                    title: s.title,
                                                    sop_number: s.sop_number
                                                };
                                            })}
                                            value={parentDocumentId}
                                            onChange={(selectedId) => {
                                                setParentDocumentId(selectedId);
                                                setValidationErrors(prev => ({ ...prev, parent_document: null }));
                                                const selectedSop = activeSops.find(s => String(s.id) === String(selectedId));
                                                if (selectedSop) {
                                                    // Ambil dari No. Dokumen (clean_code / document_number) sebagai nomor acuan SOP
                                                    const rawCode = selectedSop.clean_code || selectedSop.document_number || selectedSop.full_code || selectedSop.sop_number || '';
                                                    setSopNumber(cleanSopCode(rawCode));
                                                } else {
                                                    setSopNumber('');
                                                }
                                            }}
                                            placeholder={!company ? 'Pilih CCOW / Perusahaan terlebih dahulu...' : (activeSops.length > 0 ? `Pilih / Cari Dokumen SOP (${activeSops.length} dokumen tersedia)...` : 'Pilih Dokumen SOP...')}
                                            hasError={!!validationErrors.parent_document}
                                        />
                                        {activeSops.length === 0 && (
                                            <span style={{ fontSize: '10px', color: '#64748b', marginTop: '4px', display: 'block' }}>
                                                {!company
                                                    ? 'Pilih CCOW (Company) terlebih dahulu untuk memfilter SOP yang relevan.'
                                                    : (mapping
                                                        ? 'Tidak ditemukan SOP aktif pada CCOW dan Mapping ini.'
                                                        : 'Pilih Bisnis Proses / Mapping di atas untuk memfilter SOP yang relevan.')}
                                            </span>
                                        )}
                                        {validationErrors.parent_document && (
                                            <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                                {Array.isArray(validationErrors.parent_document) ? validationErrors.parent_document[0] : validationErrors.parent_document}
                                            </span>
                                        )}
                                        {parentDocumentId && activeSops.find(s => String(s.id) === String(parentDocumentId)) && (
                                            <div style={{ marginTop: '6px', padding: '6px 10px', backgroundColor: 'rgba(21, 59, 115, 0.04)', border: '1px solid rgba(21, 59, 115, 0.12)', borderRadius: '6px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                                                <span style={{ fontSize: '10px', fontWeight: 700, color: 'var(--text-secondary)' }}>Document No:</span>
                                                <span style={{ fontSize: '11px', fontWeight: 700, color: 'var(--primary)' }}>
                                                    {cleanSopCode(activeSops.find(s => String(s.id) === String(parentDocumentId))?.clean_code || activeSops.find(s => String(s.id) === String(parentDocumentId))?.document_number || activeSops.find(s => String(s.id) === String(parentDocumentId))?.full_code)}
                                                </span>
                                            </div>
                                        )}
                                    </div>

                                    <div style={{ backgroundColor: '#f8fafc', padding: '16px', borderRadius: '8px', border: validationErrors.sop_add_win || validationErrors.sop_add_form ? '1.5px solid #ef4444' : '1px solid var(--border-color)' }}>
                                        <label style={{ fontSize: '10px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '4px' }}>
                                            {documentLevel === 'WIN' ? 'WIN NUMBER' : 'FORM NUMBER'} <span style={{ color: '#ef4444' }}>*</span>
                                        </label>
                                        <div style={{ display: 'flex', alignItems: 'stretch', border: '1px solid var(--border-color)', borderRadius: '6px', backgroundColor: '#fff', overflow: 'hidden' }}>
                                            <span style={{ display: 'flex', alignItems: 'center', padding: '0 12px', backgroundColor: '#e2e8f0', color: '#475569', fontSize: '11px', fontWeight: 600, borderRight: '1px solid var(--border-color)', whiteSpace: 'nowrap' }}>
                                                {parentDocumentId && activeSops.find(s => s.id == parentDocumentId)
                                                    ? `${documentLevel === 'FORM' ? 'F' : documentLevel}-${cleanSopCode(activeSops.find(s => s.id == parentDocumentId)?.clean_code || activeSops.find(s => s.id == parentDocumentId)?.document_number || activeSops.find(s => s.id == parentDocumentId)?.full_code)}-`
                                                    : `${documentLevel === 'FORM' ? 'F' : documentLevel}-${companies.find(c => c.id === company)?.document_code || companies.find(c => c.id === company)?.code || 'MAC'}-${businessProcesses.find(d => d.id === businessProcess)?.document_code || businessProcesses.find(d => d.id === businessProcess)?.code || ''}-`
                                                }
                                            </span>
                                            <input
                                                value={documentLevel === 'WIN' ? winNumber : formNumber}
                                                onChange={e => {
                                                    if (documentLevel === 'WIN') {
                                                        setWinNumber(e.target.value);
                                                        setValidationErrors(prev => ({ ...prev, sop_add_win: null }));
                                                    } else {
                                                        setFormNumber(e.target.value);
                                                        setValidationErrors(prev => ({ ...prev, sop_add_form: null }));
                                                    }
                                                }}
                                                placeholder="Number"
                                                style={{ width: '100%', padding: '10px 12px', border: 'none', outline: 'none', fontSize: '11px' }}
                                            />
                                        </div>
                                        {(validationErrors.sop_add_win || validationErrors.sop_add_form) && (
                                            <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                                {documentLevel === 'WIN' ? (Array.isArray(validationErrors.sop_add_win) ? validationErrors.sop_add_win[0] : validationErrors.sop_add_win) : (Array.isArray(validationErrors.sop_add_form) ? validationErrors.sop_add_form[0] : validationErrors.sop_add_form)}
                                            </span>
                                        )}
                                    </div>
                                </div>
                            )}

                            {!isPolicy && uploadType === 'document' && (documentLevel === 'SOP' || documentLevel === 'TS' || documentLevel === 'MN') && (
                                <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
                                    <div style={{ backgroundColor: '#f8fafc', padding: '16px', borderRadius: '8px', border: validationErrors.sop_number ? '1.5px solid #ef4444' : '1px solid var(--border-color)' }}>
                                        <label style={{ fontSize: '10px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '4px' }}>
                                            DOCUMENT NUMBER <span style={{ color: '#ef4444' }}>*</span>
                                        </label>
                                        <div style={{ display: 'flex', alignItems: 'stretch', border: '1px solid var(--border-color)', borderRadius: '6px', backgroundColor: '#fff', overflow: 'hidden' }}>
                                            <span style={{ display: 'flex', alignItems: 'center', padding: '0 12px', backgroundColor: '#e2e8f0', color: '#475569', fontSize: '11px', fontWeight: 600, borderRight: '1px solid var(--border-color)', whiteSpace: 'nowrap' }}>
                                                {documentLevel === 'TS' ? 'TS-' : documentLevel === 'MN' ? 'MN-' : ''}{companies.find(c => c.id === company)?.document_code || companies.find(c => c.id === company)?.code || 'MAC'}-{businessProcesses.find(d => d.id === businessProcess)?.document_code || businessProcesses.find(d => d.id === businessProcess)?.code || ''}-
                                            </span>
                                            <input
                                                value={sopNumber}
                                                onChange={e => { setSopNumber(e.target.value); setValidationErrors(prev => ({ ...prev, sop_number: null })); }}
                                                placeholder={documentLevel === 'TS' || documentLevel === 'MN' ? "e.g. 01" : "e.g. 01"}
                                                style={{ width: '100%', padding: '10px 12px', border: 'none', outline: 'none', fontSize: '11px' }}
                                            />
                                        </div>
                                        {validationErrors.sop_number && (
                                            <span style={{ color: '#ef4444', fontSize: '10px', marginTop: '4px', display: 'block', fontWeight: 600 }}>
                                                {Array.isArray(validationErrors.sop_number) ? validationErrors.sop_number[0] : validationErrors.sop_number}
                                            </span>
                                        )}
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                    {/* Section 3: Detailed Document */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Detailed Document
                        </h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                            <div>
                                <div style={{ display: 'grid', gridTemplateColumns: '200px 1fr', alignItems: 'center', gap: '16px' }}>
                                    <label style={{ fontSize: '11px', fontWeight: 600, color: '#475569' }}>
                                        Title <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <input
                                        value={title}
                                        onChange={e => { setTitle(e.target.value); setValidationErrors(prev => ({ ...prev, title: null })); }}
                                        placeholder="Document title"
                                        style={{
                                            width: '100%',
                                            padding: '8px 12px',
                                            border: validationErrors.title ? '1.5px solid #ef4444' : '1px solid var(--border-color)',
                                            borderRadius: '6px',
                                            fontSize: '11px',
                                            backgroundColor: '#fff'
                                        }}
                                    />
                                </div>
                                {validationErrors.title && (
                                    <div style={{ display: 'grid', gridTemplateColumns: '200px 1fr', gap: '16px', marginTop: '4px' }}>
                                        <div></div>
                                        <span style={{ color: '#ef4444', fontSize: '10px', fontWeight: 600 }}>
                                            {Array.isArray(validationErrors.title) ? validationErrors.title[0] : validationErrors.title}
                                        </span>
                                    </div>
                                )}
                            </div>

                            <div>
                                <div style={{ display: 'grid', gridTemplateColumns: '200px 1fr', alignItems: 'center', gap: '16px' }}>
                                    <label style={{ fontSize: '11px', fontWeight: 600, color: '#475569' }}>
                                        Date of Create Document <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <input
                                        type="date"
                                        value={docCreated}
                                        onChange={e => { setDocCreated(e.target.value); setValidationErrors(prev => ({ ...prev, doc_created: null })); }}
                                        style={{
                                            width: '100%',
                                            padding: '8px 12px',
                                            border: validationErrors.doc_created ? '1.5px solid #ef4444' : '1px solid var(--border-color)',
                                            borderRadius: '6px',
                                            fontSize: '11px',
                                            backgroundColor: '#fff'
                                        }}
                                    />
                                </div>
                                {validationErrors.doc_created && (
                                    <div style={{ display: 'grid', gridTemplateColumns: '200px 1fr', gap: '16px', marginTop: '4px' }}>
                                        <div></div>
                                        <span style={{ color: '#ef4444', fontSize: '10px', fontWeight: 600 }}>
                                            {Array.isArray(validationErrors.doc_created) ? validationErrors.doc_created[0] : validationErrors.doc_created}
                                        </span>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Section 4: Mengetahui */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Mengetahui
                        </h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                            <div>
                                <SearchableSelect options={employees} value={invitedEmails} onChange={setInvitedEmails} placeholder="Select Employee" isMulti={true} />
                            </div>
                            {/* UAT P2-9: dukung email non-demomining manual */}
                            <div>
                                <InvitedPeopleInput value={invitedEmails} onChange={setInvitedEmails} />
                                <p style={{ fontSize: '10px', color: 'var(--text-muted)', marginTop: '4px' }}>Dapat menambahkan email mitra non-demomining manual (contoh: demo.user15@example.com).</p>
                            </div>
                        </div>
                    </div>

                    {/* Section 5: Description */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Description
                        </h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                            <SummernoteEditor value={description} onChange={setDescription} placeholder="Tuliskan deskripsi singkat mengenai isi dokumen..." />
                        </div>
                    </div>

                    {/* Section 6: Upload File */}
                    <div style={{ marginBottom: '32px' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px' }}>
                            Upload File Lampiran
                        </h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                            <div>
                                <FileDropzone onFileDrop={handleFilesAdded} hasError={!!validationErrors.files} />
                                {validationErrors.files && (
                                    <span style={{ color: '#ef4444', fontSize: '10.5px', marginTop: '6px', display: 'block', fontWeight: 600 }}>
                                        {Array.isArray(validationErrors.files) ? validationErrors.files[0] : validationErrors.files}
                                    </span>
                                )}
                            </div>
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
                                                        if (updated.length > 0 || existingAttachments.length > 0) {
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
                                    {existingAttachments.map(att => (
                                        <div key={att.id} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', backgroundColor: '#f8fafc' }}>
                                            <span
                                                onClick={() => setPreviewAttachment(att)}
                                                style={{ fontSize: '11px', fontWeight: 600, color: 'var(--primary)', cursor: 'pointer', textDecoration: 'underline' }}
                                                title="Klik untuk preview lampiran"
                                            >
                                                {att.file_name || (att.path ? att.path.split('/').pop() : 'Unnamed File')}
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
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Submit Section */}
                    <div style={{ borderTop: '1px solid var(--border-color)', paddingTop: '24px', display: 'flex', justifyContent: 'flex-end', gap: '12px' }}>
                        <button
                            type="button"
                            onClick={handleCancel}
                            style={{
                                padding: '10px 20px',
                                border: '1px solid var(--border-color)',
                                borderRadius: '8px',
                                color: 'var(--text-secondary)',
                                backgroundColor: '#fff',
                                textDecoration: 'none',
                                fontSize: '11px',
                                fontWeight: 600,
                                cursor: 'pointer'
                            }}
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            onClick={() => triggerSave('draft')}
                            disabled={loading}
                            style={{
                                padding: '10px 20px',
                                border: '1px solid var(--primary)',
                                background: '#fff',
                                color: 'var(--primary)',
                                borderRadius: '8px',
                                fontSize: '11px',
                                fontWeight: 700,
                                cursor: loading ? 'not-allowed' : 'pointer',
                                opacity: loading ? 0.6 : 1
                            }}
                        >
                            {isEdit ? "Update Draft" : "Save as Draft"}
                        </button>
                        {!isPolicy && (
                            <button
                                type="button"
                                onClick={() => triggerSave('review')}
                                disabled={loading}
                                style={{
                                    padding: '10px 24px',
                                    border: 'none',
                                    background: 'var(--primary)',
                                    color: '#fff',
                                    borderRadius: '8px',
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    cursor: loading ? 'not-allowed' : 'pointer',
                                    opacity: loading ? 0.6 : 1
                                }}
                            >
                                {isEdit ? "Update & Submit" : "Submit for Review"}
                            </button>
                        )}
                        {canDirectPublish && (
                            <button
                                type="button"
                                onClick={() => triggerSave('publish')}
                                disabled={loading}
                                style={{
                                    padding: '10px 24px',
                                    border: 'none',
                                    background: '#16a34a',
                                    color: '#fff',
                                    borderRadius: '8px',
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    cursor: loading ? 'not-allowed' : 'pointer',
                                    opacity: loading ? 0.6 : 1
                                }}
                            >
                                {isPolicy ? "Approve to Publish" : "Submit & Publish"}
                            </button>
                        )}
                    </div>

                </div>
            </div>

            {previewAttachment && (
                <BlobPreviewModal
                    attachment={previewAttachment}
                    onClose={() => setPreviewAttachment(null)}
                />
            )}

            <ConfirmationModal
                isOpen={confirmModal.isOpen}
                type={confirmModal.type}
                title={
                    confirmModal.type === 'publish'
                        ? 'Publikasikan Dokumen Langsung (Tanpa Alur)?'
                        : (confirmModal.type === 'review' ? 'Lanjutkan ke Reviewer & Approval DC IMS?' : 'Simpan sebagai Draft?')
                }
                description={
                    confirmModal.type === 'publish'
                        ? 'Dokumen akan langsung berstatus Active / Published tanpa melalui proses review dan approval berjenjang.'
                        : (confirmModal.type === 'review'
                            ? 'Dokumen akan dilanjutkan ke Reviewer (daftar Mengetahui) dan Approval DC IMS untuk proses verifikasi dan persetujuan.'
                            : 'Dokumen akan disimpan sebagai draft terlebih dahulu dan dapat diedit kembali nanti.')
                }
                confirmText={
                    confirmModal.type === 'publish'
                        ? 'Ya, Publish Sekarang'
                        : (confirmModal.type === 'review' ? 'Ya, Lanjutkan' : 'Simpan Draft')
                }
                cancelText="Batal"
                loading={loading}
                onConfirm={handleConfirmSave}
                onCancel={() => setConfirmModal(prev => ({ ...prev, isOpen: false }))}
            />
        </div>
    );
}

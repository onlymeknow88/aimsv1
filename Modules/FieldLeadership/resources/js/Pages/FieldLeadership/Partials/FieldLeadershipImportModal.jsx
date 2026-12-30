import React, { useState, useRef } from 'react';
import { UploadCloud, FileSpreadsheet, X, AlertCircle, CheckCircle2, Download } from 'lucide-react';
import axios from 'axios';

export default function FieldLeadershipImportModal({ isOpen, onClose, onSuccess }) {
    const [file, setFile] = useState(null);
    const [uploading, setUploading] = useState(false);
    const [downloadingTemplate, setDownloadingTemplate] = useState(false);
    const [error, setError] = useState(null);
    const [result, setResult] = useState(null);
    const fileInputRef = useRef(null);

    if (!isOpen) return null;

    const handleFileChange = (e) => {
        const selected = e.target.files?.[0];
        if (selected) {
            setFile(selected);
            setError(null);
            setResult(null);
        }
    };

    const handleDrop = (e) => {
        e.preventDefault();
        const dropped = e.dataTransfer.files?.[0];
        if (dropped && (dropped.name.endsWith('.xlsx') || dropped.name.endsWith('.xls') || dropped.name.endsWith('.csv'))) {
            setFile(dropped);
            setError(null);
            setResult(null);
        } else {
            setError('Format berkas harus berupa Excel (.xlsx atau .xls).');
        }
    };

    const handleDownloadTemplate = async () => {
        try {
            setDownloadingTemplate(true);
            const response = await axios.get('/api/field-leadership/template', {
                responseType: 'blob',
            });
            const url = window.URL.createObjectURL(new Blob([response.data]));
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', 'Template_Import_Field_Leadership.xlsx');
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            console.error('Download template failed', err);
            window.location.href = '/api/field-leadership/template';
        } finally {
            setDownloadingTemplate(false);
        }
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (!file) {
            setError('Silakan pilih berkas Excel terlebih dahulu.');
            return;
        }

        setUploading(true);
        setError(null);
        setResult(null);

        const formData = new FormData();
        formData.append('file', file);

        try {
            const res = await axios.post('/api/field-leadership/import', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });

            const data = res.data?.result || res.data?.data;
            if (data) {
                setResult(data);
                if (onSuccess) {
                    onSuccess();
                }
            }
        } catch (err) {
            const resData = err.response?.data;
            const msg = resData?.meta?.message || resData?.message || err.message || 'Gagal mengunggah berkas.';
            setError(msg);
            const errorPayload = resData?.errors || resData?.result || resData?.data;
            if (errorPayload && (errorPayload.errors || errorPayload.failed !== undefined)) {
                setResult(errorPayload);
            }
        } finally {
            setUploading(false);
        }
    };

    const handleClose = () => {
        setFile(null);
        setError(null);
        setResult(null);
        onClose();
    };

    return (
        <div style={{
            position: 'fixed',
            top: 0, left: 0, right: 0, bottom: 0,
            backgroundColor: 'rgba(15, 23, 42, 0.45)',
            backdropFilter: 'blur(4px)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            zIndex: 9999,
            padding: '20px'
        }}>
            <div style={{
                backgroundColor: '#fff',
                borderRadius: '16px',
                border: '1px solid #e2e8f0',
                width: '100%',
                maxWidth: '560px',
                maxHeight: '90vh',
                display: 'flex',
                flexDirection: 'column',
                boxShadow: '0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04)',
                overflow: 'hidden'
            }}>
                {/* Modal Header */}
                <div style={{
                    padding: '18px 24px',
                    borderBottom: '1px solid #e2e8f0',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    background: '#f8fafc'
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                        <div style={{
                            width: '36px', height: '36px',
                            borderRadius: '8px',
                            backgroundColor: '#e0f2fe',
                            color: '#0284c7',
                            display: 'flex', alignItems: 'center', justifyContent: 'center'
                        }}>
                            <FileSpreadsheet size={20} />
                        </div>
                        <div>
                            <h3 style={{ margin: 0, fontSize: '16px', fontWeight: 700, color: '#0f172a' }}>
                                Import Field Leadership Excel
                            </h3>
                            <p style={{ margin: 0, fontSize: '12px', color: '#64748b' }}>
                                Unggah data observasi secara massal menggunakan file Excel (.xlsx / .xls)
                            </p>
                        </div>
                    </div>
                    <button
                        onClick={handleClose}
                        style={{
                            background: 'none',
                            border: 'none',
                            cursor: 'pointer',
                            color: '#94a3b8',
                            padding: '4px',
                            display: 'flex',
                            alignItems: 'center',
                            borderRadius: '6px'
                        }}
                    >
                        <X size={20} />
                    </button>
                </div>

                {/* Modal Body */}
                <div style={{ padding: '24px', overflowY: 'auto', flex: 1 }}>
                    {/* Unduh Template Banner */}
                    <div style={{
                        backgroundColor: '#f0fdf4',
                        border: '1px solid #bbf7d0',
                        borderRadius: '10px',
                        padding: '12px 16px',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        marginBottom: '20px'
                    }}>
                        <div>
                            <div style={{ fontSize: '13px', fontWeight: 600, color: '#166534' }}>
                                Belum memiliki format data?
                            </div>
                            <div style={{ fontSize: '11px', color: '#15803d' }}>
                                Unduh template resmi beserta panduan nama departemen, section, dan PJA.
                            </div>
                        </div>
                        <button
                            type="button"
                            onClick={handleDownloadTemplate}
                            disabled={downloadingTemplate}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                padding: '8px 12px',
                                borderRadius: '6px',
                                backgroundColor: '#16a34a',
                                color: '#fff',
                                fontSize: '11px',
                                fontWeight: 600,
                                border: 'none',
                                cursor: downloadingTemplate ? 'wait' : 'pointer'
                            }}
                        >
                            <Download size={13} /> {downloadingTemplate ? 'Mengunduh...' : 'Download Template'}
                        </button>
                    </div>

                    {/* Alert Error */}
                    {error && (
                        <div style={{
                            padding: '12px 14px',
                            backgroundColor: '#fef2f2',
                            border: '1px solid #fecaca',
                            borderRadius: '8px',
                            marginBottom: '16px',
                            display: 'flex',
                            gap: '10px',
                            alignItems: 'flex-start'
                        }}>
                            <AlertCircle size={16} color="#dc2626" style={{ flexShrink: 0, marginTop: '2px' }} />
                            <div style={{ fontSize: '12px', color: '#b91c1c', lineHeight: 1.4 }}>
                                {error}
                            </div>
                        </div>
                    )}

                    {/* Alert Hasil Import */}
                    {result && (
                        <div style={{
                            padding: '14px',
                            backgroundColor: result.created > 0 ? '#f0fdf4' : '#fffbeb',
                            border: `1px solid ${result.created > 0 ? '#bbf7d0' : '#fde68a'}`,
                            borderRadius: '8px',
                            marginBottom: '16px'
                        }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
                                <CheckCircle2 size={16} color={result.created > 0 ? '#16a34a' : '#d97706'} />
                                <span style={{ fontSize: '13px', fontWeight: 700, color: result.created > 0 ? '#15803d' : '#b45309' }}>
                                    {result.message}
                                </span>
                            </div>
                            <div style={{ fontSize: '11px', color: '#475569', display: 'flex', gap: '16px' }}>
                                <span>Total Diproses: <b>{result.total_rows}</b></span>
                                <span style={{ color: '#16a34a' }}>Berhasil: <b>{result.created}</b></span>
                                {result.failed > 0 && <span style={{ color: '#dc2626' }}>Gagal/Dilewati: <b>{result.failed}</b></span>}
                            </div>

                            {/* Rincian baris error */}
                            {result.errors && result.errors.length > 0 && (
                                <div style={{ marginTop: '12px', maxHeight: '140px', overflowY: 'auto' }}>
                                    <div style={{ fontSize: '11px', fontWeight: 700, color: '#dc2626', marginBottom: '4px' }}>
                                        Daftar Baris Bermasalah:
                                    </div>
                                    <ul style={{ margin: 0, paddingLeft: '16px', fontSize: '11px', color: '#b91c1c' }}>
                                        {result.errors.map((err, i) => (
                                            <li key={i}>
                                                Baris {err.row}: {err.error}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </div>
                    )}

                    {/* Form Upload & Dropzone */}
                    {!result?.created && (
                        <form onSubmit={handleSubmit}>
                            <div
                                onDragOver={(e) => e.preventDefault()}
                                onDrop={handleDrop}
                                onClick={() => fileInputRef.current?.click()}
                                style={{
                                    border: '2px dashed #cbd5e1',
                                    borderRadius: '12px',
                                    padding: '32px 20px',
                                    textAlign: 'center',
                                    backgroundColor: '#f8fafc',
                                    cursor: 'pointer',
                                    transition: 'all 0.2s',
                                    marginBottom: '20px'
                                }}
                            >
                                <input
                                    type="file"
                                    ref={fileInputRef}
                                    onChange={handleFileChange}
                                    accept=".xlsx, .xls, .csv"
                                    style={{ display: 'none' }}
                                />
                                <div style={{
                                    width: '44px', height: '44px',
                                    borderRadius: '50%',
                                    backgroundColor: '#e2e8f0',
                                    color: '#475569',
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                    marginBottom: '10px'
                                }}>
                                    <UploadCloud size={24} />
                                </div>
                                <div style={{ fontSize: '13px', fontWeight: 600, color: '#1e293b', marginBottom: '4px' }}>
                                    {file ? file.name : 'Klik untuk memilih berkas atau seret file ke sini'}
                                </div>
                                <div style={{ fontSize: '11px', color: '#64748b' }}>
                                    Format berkas: <b>.xlsx</b> atau <b>.xls</b> (Maksimal 10 MB)
                                </div>
                            </div>

                            {/* Tombol Aksi */}
                            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px' }}>
                                <button
                                    type="button"
                                    onClick={handleClose}
                                    style={{
                                        padding: '9px 18px',
                                        borderRadius: '8px',
                                        border: '1px solid #cbd5e1',
                                        backgroundColor: '#fff',
                                        color: '#475569',
                                        fontSize: '13px',
                                        fontWeight: 600,
                                        cursor: 'pointer'
                                    }}
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={!file || uploading}
                                    style={{
                                        padding: '9px 20px',
                                        borderRadius: '8px',
                                        border: 'none',
                                        backgroundColor: (!file || uploading) ? '#93c5fd' : '#153B73',
                                        color: '#fff',
                                        fontSize: '13px',
                                        fontWeight: 700,
                                        cursor: (!file || uploading) ? 'not-allowed' : 'pointer',
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        gap: '6px'
                                    }}
                                >
                                    {uploading ? (
                                        <>
                                            <span style={{
                                                display: 'inline-block',
                                                width: '12px',
                                                height: '12px',
                                                border: '2px solid #fff',
                                                borderTopColor: 'transparent',
                                                borderRadius: '50%',
                                                animation: 'spin 1s linear infinite'
                                            }} />
                                            Mengimpor...
                                        </>
                                    ) : (
                                        <>
                                            <UploadCloud size={15} /> Mulai Import
                                        </>
                                    )}
                                </button>
                            </div>
                        </form>
                    )}

                    {result?.created > 0 && (
                        <div style={{ display: 'flex', justifyContent: 'flex-end', marginTop: '16px' }}>
                            <button
                                type="button"
                                onClick={handleClose}
                                style={{
                                    padding: '9px 20px',
                                    borderRadius: '8px',
                                    border: 'none',
                                    backgroundColor: '#153B73',
                                    color: '#fff',
                                    fontSize: '13px',
                                    fontWeight: 700,
                                    cursor: 'pointer'
                                }}
                            >
                                Selesai &amp; Tutup
                            </button>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}

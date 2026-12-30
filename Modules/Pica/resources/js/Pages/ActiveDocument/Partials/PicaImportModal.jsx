import React, { useState, useRef } from 'react';
import { UploadCloud, FileSpreadsheet, Download, AlertCircle, CheckCircle2, Loader2, X } from 'lucide-react';
import axios from 'axios';

export default function PicaImportModal({ isOpen, onClose, onSuccess }) {
    const [file, setFile] = useState(null);
    const [isDragging, setIsDragging] = useState(false);
    const [uploading, setUploading] = useState(false);
    const [downloadingTemplate, setDownloadingTemplate] = useState(false);
    const [error, setError] = useState(null);
    const [importResult, setImportResult] = useState(null);
    const fileInputRef = useRef(null);

    if (!isOpen) return null;

    const handleDownloadTemplate = async () => {
        try {
            setDownloadingTemplate(true);
            setError(null);
            const response = await axios.get('/api/pica/template', {
                responseType: 'blob',
            });

            const filename = 'Template_Input_PICA.xlsx';
            const url = window.URL.createObjectURL(new Blob([response.data]));
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', filename);
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            console.error('Download template error:', err);
            setError('Gagal mengunduh template Excel. Pastikan server terhubung.');
        } finally {
            setDownloadingTemplate(false);
        }
    };

    const handleFileChange = (e) => {
        const selectedFile = e.target.files[0];
        if (selectedFile) {
            validateAndSetFile(selectedFile);
        }
    };

    const validateAndSetFile = (f) => {
        setError(null);
        setImportResult(null);
        const validExtensions = ['.xlsx', '.xls', '.csv'];
        const fileName = f.name.toLowerCase();
        const isValid = validExtensions.some((ext) => fileName.endsWith(ext));

        if (!isValid) {
            setError('Format file tidak didukung. Harap unggah file .xlsx, .xls, atau .csv');
            return;
        }

        if (f.size > 10 * 1024 * 1024) {
            setError('Ukuran file melebihi batas maksimal 10MB');
            return;
        }

        setFile(f);
    };

    const handleDragOver = (e) => {
        e.preventDefault();
        setIsDragging(true);
    };

    const handleDragLeave = () => {
        setIsDragging(false);
    };

    const handleDrop = (e) => {
        e.preventDefault();
        setIsDragging(false);
        if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            validateAndSetFile(e.dataTransfer.files[0]);
        }
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (!file) {
            setError('Silakan pilih berkas Excel terlebih dahulu.');
            return;
        }

        try {
            setUploading(true);
            setError(null);
            setImportResult(null);

            const formData = new FormData();
            formData.append('file', file);

            const res = await axios.post('/api/pica/import', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data',
                },
            });

            if (res.data && res.data.meta && res.data.meta.code === 200) {
                setImportResult(res.data.data);
                if (onSuccess) {
                    onSuccess(res.data.data);
                }
            } else {
                setError(res.data?.meta?.message || 'Gagal memproses berkas import.');
            }
        } catch (err) {
            console.error('Import error:', err);
            const msg = err.response?.data?.meta?.message || err.response?.data?.message || err.message || 'Terjadi kesalahan saat mengunggah berkas.';
            setError(msg);
        } finally {
            setUploading(false);
        }
    };

    const handleClose = () => {
        setFile(null);
        setError(null);
        setImportResult(null);
        onClose();
    };

    return (
        <div style={{
            position: 'fixed',
            inset: 0,
            zIndex: 9999,
            backgroundColor: 'rgba(15, 23, 42, 0.6)',
            backdropFilter: 'blur(4px)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px',
        }}>
            <div style={{
                backgroundColor: '#ffffff',
                borderRadius: '12px',
                boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)',
                width: '100%',
                maxWidth: '560px',
                maxHeight: '90vh',
                overflowY: 'auto',
                border: '1px solid #e2e8f0',
                display: 'flex',
                flexDirection: 'column',
            }}>
                {/* Header */}
                <div style={{
                    padding: '16px 20px',
                    borderBottom: '1px solid #e2e8f0',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                        <div style={{
                            width: '36px',
                            height: '36px',
                            borderRadius: '8px',
                            backgroundColor: '#eff6ff',
                            color: '#2563eb',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                        }}>
                            <UploadCloud size={20} />
                        </div>
                        <div>
                            <h3 style={{ margin: 0, fontSize: '15px', fontWeight: 800, color: '#0f172a' }}>
                                Import Dokumen PICA
                            </h3>
                            <p style={{ margin: 0, fontSize: '12px', color: '#64748b' }}>
                                Unggah berkas spreadsheet Excel untuk menambah data PICA secara massal
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={handleClose}
                        style={{
                            background: 'transparent',
                            border: 'none',
                            color: '#94a3b8',
                            cursor: 'pointer',
                            padding: '4px',
                            borderRadius: '6px',
                        }}
                    >
                        <X size={18} />
                    </button>
                </div>

                {/* Body */}
                <div style={{ padding: '20px', display: 'flex', flexDirection: 'column', gap: '16px' }}>
                    {/* Download Template Banner */}
                    <div style={{
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        padding: '12px 14px',
                        backgroundColor: '#eff6ff',
                        border: '1px solid #bfdbfe',
                        borderRadius: '8px',
                        gap: '10px',
                    }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                            <FileSpreadsheet size={18} style={{ color: '#2563eb', flexShrink: 0 }} />
                            <div>
                                <div style={{ fontSize: '12px', fontWeight: 700, color: '#1e40af' }}>
                                    Template Excel PICA
                                </div>
                                <div style={{ fontSize: '11px', color: '#3b82f6' }}>
                                    Dilengkapi sheet master referensi & dropdown validasi
                                </div>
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
                                padding: '6px 12px',
                                backgroundColor: '#2563eb',
                                color: '#ffffff',
                                border: 'none',
                                borderRadius: '6px',
                                fontSize: '11px',
                                fontWeight: 700,
                                cursor: downloadingTemplate ? 'not-allowed' : 'pointer',
                                whiteSpace: 'nowrap',
                            }}
                        >
                            {downloadingTemplate ? (
                                <Loader2 size={13} className="animate-spin" />
                            ) : (
                                <Download size={13} />
                            )}
                            <span>Unduh Template</span>
                        </button>
                    </div>

                    {/* Drag and Drop Zone */}
                    <div
                        onDragOver={handleDragOver}
                        onDragLeave={handleDragLeave}
                        onDrop={handleDrop}
                        onClick={() => fileInputRef.current?.click()}
                        style={{
                            border: `2px dashed ${isDragging ? '#2563eb' : '#cbd5e1'}`,
                            borderRadius: '10px',
                            padding: '24px 16px',
                            textAlign: 'center',
                            backgroundColor: isDragging ? '#eff6ff' : '#fafafa',
                            cursor: 'pointer',
                            transition: 'all 0.15s ease',
                        }}
                    >
                        <input
                            ref={fileInputRef}
                            type="file"
                            accept=".xlsx,.xls,.csv"
                            onChange={handleFileChange}
                            style={{ display: 'none' }}
                        />
                        <div style={{
                            width: '44px',
                            height: '44px',
                            borderRadius: '50%',
                            backgroundColor: '#e2e8f0',
                            color: '#475569',
                            display: 'inline-flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            marginBottom: '10px',
                        }}>
                            <UploadCloud size={22} />
                        </div>
                        <div style={{ fontSize: '13px', fontWeight: 700, color: '#334155' }}>
                            {file ? file.name : 'Klik untuk memilih file atau seret file ke sini'}
                        </div>
                        <div style={{ fontSize: '11px', color: '#94a3b8', marginTop: '4px' }}>
                            Mendukung file .xlsx, .xls, .csv (Maksimal 10MB)
                        </div>
                    </div>

                    {/* Result Info */}
                    {importResult && (
                        <div style={{
                            padding: '12px',
                            borderRadius: '8px',
                            backgroundColor: '#f0fdf4',
                            border: '1px solid #bbf7d0',
                            fontSize: '12px',
                            color: '#166534',
                        }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '6px', fontWeight: 700, marginBottom: '4px' }}>
                                <CheckCircle2 size={15} style={{ color: '#16a34a' }} />
                                <span>Import Berhasil Disimpan</span>
                            </div>
                            <div>Total baris diproses: {importResult.total_rows}</div>
                            <div>Dokumen berhasil dibuat: {importResult.success_count}</div>
                            {importResult.failed_count > 0 && (
                                <div style={{ marginTop: '4px', color: '#b91c1c' }}>
                                    Gagal diproses: {importResult.failed_count}
                                </div>
                            )}
                            {importResult.errors?.length > 0 && (
                                <div style={{ marginTop: '6px', fontSize: '11px', color: '#b91c1c', maxHeight: '100px', overflowY: 'auto' }}>
                                    {importResult.errors.map((err, idx) => (
                                        <div key={idx}>• {err}</div>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}

                    {/* Error message */}
                    {error && (
                        <div style={{
                            padding: '10px 12px',
                            borderRadius: '8px',
                            backgroundColor: '#fef2f2',
                            border: '1px solid #fecaca',
                            fontSize: '12px',
                            color: '#dc2626',
                            display: 'flex',
                            alignItems: 'center',
                            gap: '6px',
                        }}>
                            <AlertCircle size={15} style={{ flexShrink: 0 }} />
                            <span>{error}</span>
                        </div>
                    )}
                </div>

                {/* Footer */}
                <div style={{
                    padding: '14px 20px',
                    borderTop: '1px solid #e2e8f0',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'flex-end',
                    gap: '10px',
                    backgroundColor: '#f8fafc',
                }}>
                    <button
                        type="button"
                        onClick={handleClose}
                        disabled={uploading}
                        style={{
                            padding: '8px 16px',
                            borderRadius: '6px',
                            border: '1px solid #cbd5e1',
                            backgroundColor: '#ffffff',
                            color: '#475569',
                            fontSize: '12px',
                            fontWeight: 700,
                            cursor: uploading ? 'not-allowed' : 'pointer',
                        }}
                    >
                        Tutup
                    </button>
                    <button
                        type="button"
                        onClick={handleSubmit}
                        disabled={uploading || !file}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            padding: '8px 18px',
                            borderRadius: '6px',
                            border: 'none',
                            backgroundColor: uploading || !file ? '#93c5fd' : '#2563eb',
                            color: '#ffffff',
                            fontSize: '12px',
                            fontWeight: 700,
                            cursor: uploading || !file ? 'not-allowed' : 'pointer',
                        }}
                    >
                        {uploading && <Loader2 size={13} className="animate-spin" />}
                        <span>{uploading ? 'Mengimpor...' : 'Mulai Import'}</span>
                    </button>
                </div>
            </div>
        </div>
    );
}

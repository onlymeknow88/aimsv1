import React, { useState, useRef } from 'react';
import { UploadCloud, FileSpreadsheet, X, AlertCircle, CheckCircle2, Download } from 'lucide-react';
import axios from 'axios';

export default function ImportUserEmployeeModal({ isOpen, onClose, onSuccess }) {
    const [file, setFile] = useState(null);
    const [uploading, setUploading] = useState(false);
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
        if (dropped && (dropped.name.endsWith('.xlsx') || dropped.name.endsWith('.xls'))) {
            setFile(dropped);
            setError(null);
            setResult(null);
        } else {
            setError('Format berkas harus berupa Excel (.xlsx atau .xls).');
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
            const res = await axios.post('/api/admin/users/import', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });

            if (res.data?.result) {
                setResult(res.data.result);
                if (onSuccess) {
                    onSuccess();
                }
            }
        } catch (err) {
            const msg = err.response?.data?.meta?.message || err.response?.data?.message || err.message || 'Gagal mengunggah berkas.';
            setError(msg);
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
                maxWidth: '540px',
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
                            width: '32px', height: '32px', borderRadius: '8px',
                            backgroundColor: 'rgba(37, 99, 235, 0.1)',
                            display: 'flex', alignItems: 'center', justifyContent: 'center',
                            color: '#2563eb'
                        }}>
                            <FileSpreadsheet size={18} />
                        </div>
                        <div>
                            <h3 style={{ fontSize: '15px', fontWeight: 800, color: '#0f172a', margin: 0 }}>
                                Import User &amp; Employee
                            </h3>
                            <p style={{ fontSize: '11.5px', color: '#64748b', margin: '2px 0 0 0' }}>
                                Unggah berkas Excel template untuk menambah atau memperbarui data
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={handleClose}
                        style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#94a3b8', padding: '4px' }}
                    >
                        <X size={18} />
                    </button>
                </div>

                {/* Modal Body */}
                <div style={{ padding: '24px' }}>
                    {/* Tautan unduh template */}
                    <div style={{
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        backgroundColor: '#f0f9ff',
                        border: '1px solid #bae6fd',
                        borderRadius: '8px',
                        padding: '10px 14px',
                        marginBottom: '16px',
                        fontSize: '12px'
                    }}>
                        <span style={{ color: '#0369a1' }}>
                            Belum memiliki format template Excel?
                        </span>
                        <a
                            href="/admin/users/download-template"
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '4px',
                                color: '#0284c7',
                                fontWeight: 700,
                                textDecoration: 'none'
                            }}
                        >
                            <Download size={13} /> Unduh Template
                        </a>
                    </div>

                    {error && (
                        <div style={{
                            backgroundColor: '#fef2f2',
                            border: '1px solid #fecaca',
                            borderRadius: '8px',
                            padding: '12px 14px',
                            color: '#b91c1c',
                            fontSize: '12px',
                            marginBottom: '16px',
                            display: 'flex',
                            gap: '8px',
                            alignItems: 'flex-start'
                        }}>
                            <AlertCircle size={16} style={{ flexShrink: 0, marginTop: '2px' }} />
                            <div>{error}</div>
                        </div>
                    )}

                    {result && (
                        <div style={{
                            backgroundColor: '#f0fdf4',
                            border: '1px solid #bbf7d0',
                            borderRadius: '8px',
                            padding: '14px',
                            marginBottom: '16px'
                        }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#15803d', fontWeight: 700, fontSize: '13px', marginBottom: '8px' }}>
                                <CheckCircle2 size={16} /> Import Berhasil Diselesaikan!
                            </div>
                            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: '8px', fontSize: '12px' }}>
                                <div style={{ backgroundColor: '#fff', padding: '8px 10px', borderRadius: '6px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ color: '#64748b' }}>Total Baris:</span> <strong>{result.total_rows}</strong>
                                </div>
                                <div style={{ backgroundColor: '#fff', padding: '8px 10px', borderRadius: '6px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ color: '#64748b' }}>User Baru:</span> <strong style={{ color: '#2563eb' }}>{result.users_created}</strong>
                                </div>
                                <div style={{ backgroundColor: '#fff', padding: '8px 10px', borderRadius: '6px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ color: '#64748b' }}>User Diperbarui:</span> <strong style={{ color: '#0ea5e9' }}>{result.users_updated}</strong>
                                </div>
                                <div style={{ backgroundColor: '#fff', padding: '8px 10px', borderRadius: '6px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ color: '#64748b' }}>Employee Baru:</span> <strong style={{ color: '#16a34a' }}>{result.employees_created}</strong>
                                </div>
                                <div style={{ backgroundColor: '#fff', padding: '8px 10px', borderRadius: '6px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ color: '#64748b' }}>Employee Diperbarui:</span> <strong style={{ color: '#059669' }}>{result.employees_updated}</strong>
                                </div>
                                <div style={{ backgroundColor: '#fff', padding: '8px 10px', borderRadius: '6px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ color: '#64748b' }}>Gagal/Lewat:</span> <strong style={{ color: result.failed > 0 ? '#dc2626' : '#64748b' }}>{result.failed}</strong>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* Drag and Drop Zone */}
                    <div
                        onDragOver={(e) => e.preventDefault()}
                        onDrop={handleDrop}
                        onClick={() => fileInputRef.current?.click()}
                        style={{
                            border: '2px dashed #cbd5e1',
                            borderRadius: '12px',
                            padding: '30px 20px',
                            textAlign: 'center',
                            cursor: 'pointer',
                            backgroundColor: file ? '#f0fdf4' : '#f8fafc',
                            borderColor: file ? '#86efac' : '#cbd5e1',
                            transition: 'all 0.2s ease',
                        }}
                    >
                        <input
                            type="file"
                            ref={fileInputRef}
                            accept=".xlsx, .xls"
                            style={{ display: 'none' }}
                            onChange={handleFileChange}
                        />

                        <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '8px' }}>
                            <div style={{
                                width: '48px', height: '48px', borderRadius: '50%',
                                backgroundColor: file ? 'rgba(22, 163, 74, 0.1)' : 'rgba(37, 99, 235, 0.1)',
                                color: file ? '#16a34a' : '#2563eb',
                                display: 'flex', alignItems: 'center', justifyContent: 'center'
                            }}>
                                <UploadCloud size={24} />
                            </div>

                            {file ? (
                                <div>
                                    <span style={{ fontSize: '13px', fontWeight: 700, color: '#0f172a', display: 'block' }}>
                                        {file.name}
                                    </span>
                                    <span style={{ fontSize: '11px', color: '#64748b' }}>
                                        {(file.size / 1024).toFixed(1)} KB — Klik untuk mengganti berkas
                                    </span>
                                </div>
                            ) : (
                                <div>
                                    <span style={{ fontSize: '13px', fontWeight: 700, color: '#0f172a', display: 'block' }}>
                                        Pilih berkas Excel (.xlsx) atau seret ke sini
                                    </span>
                                    <span style={{ fontSize: '11.5px', color: '#64748b' }}>
                                        Maksimal ukuran berkas 50 MB
                                    </span>
                                </div>
                            )}
                        </div>
                    </div>

                    <div style={{ marginTop: '14px', fontSize: '11px', color: '#64748b', lineHeight: 1.5 }}>
                        * Data akan dicocokkan otomatis berdasarkan <strong>Nama Lengkap</strong> dan <strong>Email</strong> untuk User, serta <strong>NRP / Nama</strong> untuk Employee. Kolom yang bernilai <code>null</code> atau kosong akan diabaikan tanpa error.
                    </div>
                </div>

                {/* Modal Footer */}
                <div style={{
                    padding: '16px 24px',
                    borderTop: '1px solid #e2e8f0',
                    display: 'flex',
                    justifyContent: 'flex-end',
                    gap: '10px',
                    background: '#f8fafc'
                }}>
                    <button
                        type="button"
                        onClick={handleClose}
                        style={{
                            padding: '8px 16px',
                            borderRadius: '8px',
                            border: '1px solid #cbd5e1',
                            background: '#fff',
                            color: '#475569',
                            fontSize: '13px',
                            fontWeight: 600,
                            cursor: 'pointer'
                        }}
                    >
                        Tutup
                    </button>

                    <button
                        type="button"
                        disabled={uploading || !file}
                        onClick={handleSubmit}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            padding: '8px 20px',
                            borderRadius: '8px',
                            border: 'none',
                            background: 'linear-gradient(135deg, #1d4ed8, #153B73)',
                            color: '#fff',
                            fontSize: '13px',
                            fontWeight: 700,
                            cursor: (uploading || !file) ? 'not-allowed' : 'pointer',
                            opacity: (uploading || !file) ? 0.6 : 1,
                        }}
                    >
                        {uploading ? (
                            <>
                                <span style={{ display: 'inline-block', width: '12px', height: '12px', border: '2px solid #fff', borderTopColor: 'transparent', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
                                <span>Mengimpor...</span>
                            </>
                        ) : (
                            <span>Mulai Import</span>
                        )}
                    </button>
                </div>
            </div>
        </div>
    );
}

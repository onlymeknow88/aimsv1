import React, { useState, useRef } from 'react';
import { UploadCloud, FileSpreadsheet, X, AlertCircle, CheckCircle2, Download, Bell } from 'lucide-react';
import axios from 'axios';

export default function ImportEventModal({ isOpen, onClose, onSuccess }) {
    const [file, setFile] = useState(null);
    const [sendNotification, setSendNotification] = useState(false);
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
            const response = await axios.get('/api/coe/events/download-template', {
                responseType: 'blob',
            });
            const url = window.URL.createObjectURL(new Blob([response.data]));
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', 'Template_Import_Agenda_COE.xlsx');
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            console.error('Download template failed', err);
            window.location.href = '/coe/events/download-template';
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
        formData.append('send_notification', sendNotification ? '1' : '0');

        try {
            const res = await axios.post('/api/coe/events/import', formData, {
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
            if (err.response?.data?.result?.errors) {
                setResult(err.response.data.result);
            }
        } finally {
            setUploading(false);
        }
    };

    const handleClose = () => {
        setFile(null);
        setError(null);
        setResult(null);
        setSendNotification(false);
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
                    background: '#f8fafc',
                    flexShrink: 0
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
                                Import Agenda COE
                            </h3>
                            <p style={{ fontSize: '11.5px', color: '#64748b', margin: '2px 0 0 0' }}>
                                Unggah berkas Excel template untuk menambah agenda pertemuan massal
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
                <div style={{ padding: '24px', overflowY: 'auto', flexGrow: 1 }}>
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
                        <button
                            type="button"
                            onClick={handleDownloadTemplate}
                            disabled={downloadingTemplate}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '4px',
                                color: '#0284c7',
                                fontWeight: 700,
                                background: 'none',
                                border: 'none',
                                cursor: downloadingTemplate ? 'wait' : 'pointer',
                                padding: 0
                            }}
                        >
                            <Download size={13} /> {downloadingTemplate ? 'Mengunduh...' : 'Unduh Template'}
                        </button>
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
                            <AlertCircle size={16} style={{ flexShrink: 0, marginTop: '1px' }} />
                            <div>{error}</div>
                        </div>
                    )}

                    {result && (
                        <div style={{
                            backgroundColor: result.created > 0 ? '#f0fdf4' : '#fff7ed',
                            border: `1px solid ${result.created > 0 ? '#bbf7d0' : '#fed7aa'}`,
                            borderRadius: '8px',
                            padding: '14px 16px',
                            marginBottom: '16px',
                            fontSize: '12.5px',
                        }}>
                            <div style={{
                                display: 'flex',
                                alignItems: 'center',
                                gap: '8px',
                                fontWeight: 700,
                                color: result.created > 0 ? '#15803d' : '#c2410c',
                                marginBottom: '8px'
                            }}>
                                <CheckCircle2 size={16} />
                                <span>{result.message}</span>
                            </div>

                            <div style={{
                                display: 'grid',
                                gridTemplateColumns: 'repeat(3, 1fr)',
                                gap: '8px',
                                textAlign: 'center',
                                marginTop: '10px',
                                borderTop: `1px dashed ${result.created > 0 ? '#bbf7d0' : '#fed7aa'}`,
                                paddingTop: '10px'
                            }}>
                                <div style={{ backgroundColor: '#fff', padding: '6px', borderRadius: '6px' }}>
                                    <div style={{ fontSize: '11px', color: '#64748b' }}>Total Baris</div>
                                    <div style={{ fontSize: '15px', fontWeight: 800, color: '#0f172a' }}>{result.total_rows || 0}</div>
                                </div>
                                <div style={{ backgroundColor: '#fff', padding: '6px', borderRadius: '6px' }}>
                                    <div style={{ fontSize: '11px', color: '#16a34a' }}>Berhasil</div>
                                    <div style={{ fontSize: '15px', fontWeight: 800, color: '#16a34a' }}>{result.created || 0}</div>
                                </div>
                                <div style={{ backgroundColor: '#fff', padding: '6px', borderRadius: '6px' }}>
                                    <div style={{ fontSize: '11px', color: '#dc2626' }}>Gagal/Lewat</div>
                                    <div style={{ fontSize: '15px', fontWeight: 800, color: '#dc2626' }}>{result.failed || 0}</div>
                                </div>
                            </div>

                            {/* Daftar Error Rinci jika ada */}
                            {result.errors && result.errors.length > 0 && (
                                <div style={{ marginTop: '12px' }}>
                                    <span style={{ fontSize: '11px', fontWeight: 700, color: '#b91c1c', display: 'block', marginBottom: '4px' }}>
                                        Rincian Kesalahan:
                                    </span>
                                    <div style={{
                                        maxHeight: '120px',
                                        overflowY: 'auto',
                                        backgroundColor: '#fff',
                                        borderRadius: '6px',
                                        border: '1px solid #fecaca',
                                        padding: '8px'
                                    }}>
                                        {result.errors.map((errItem, idx) => (
                                            <div key={idx} style={{ fontSize: '11px', color: '#991b1b', marginBottom: '4px', borderBottom: '1px dashed #fee2e2', paddingBottom: '3px' }}>
                                                {errItem.row ? <strong>Baris {errItem.row}: </strong> : null}
                                                {errItem.title && errItem.title !== '-' ? <em>"{errItem.title}" — </em> : null}
                                                <span>{errItem.error}</span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </div>
                    )}

                    {!result?.created && (
                        <form onSubmit={handleSubmit}>
                            {/* Area Upload File */}
                            <div
                                onDragOver={(e) => e.preventDefault()}
                                onDrop={handleDrop}
                                onClick={() => fileInputRef.current?.click()}
                                style={{
                                    border: file ? '2px solid #2563eb' : '2px dashed #cbd5e1',
                                    borderRadius: '12px',
                                    padding: '28px 16px',
                                    textAlign: 'center',
                                    backgroundColor: file ? '#eff6ff' : '#f8fafc',
                                    cursor: 'pointer',
                                    transition: 'all 0.15s ease',
                                    marginBottom: '16px'
                                }}
                            >
                                <input
                                    ref={fileInputRef}
                                    type="file"
                                    accept=".xlsx, .xls, .csv"
                                    onChange={handleFileChange}
                                    style={{ display: 'none' }}
                                />

                                <UploadCloud
                                    size={36}
                                    style={{
                                        color: file ? '#2563eb' : '#94a3b8',
                                        margin: '0 auto 8px auto',
                                        display: 'block'
                                    }}
                                />

                                {file ? (
                                    <div>
                                        <p style={{ fontSize: '13px', fontWeight: 700, color: '#1e40af', margin: '0 0 2px 0' }}>
                                            {file.name}
                                        </p>
                                        <p style={{ fontSize: '11.5px', color: '#64748b', margin: 0 }}>
                                            Ukuran: {(file.size / 1024).toFixed(1)} KB (Klik untuk mengganti berkas)
                                        </p>
                                    </div>
                                ) : (
                                    <div>
                                        <p style={{ fontSize: '13px', fontWeight: 600, color: '#0f172a', margin: '0 0 4px 0' }}>
                                            Pilih atau tarik berkas Excel ke sini
                                        </p>
                                        <p style={{ fontSize: '11.5px', color: '#64748b', margin: 0 }}>
                                            Mendukung format .xlsx atau .xls (Maksimal 10 MB)
                                        </p>
                                    </div>
                                )}
                            </div>

                            {/* Opsi Kirim Notifikasi Email */}
                            <label style={{
                                display: 'flex',
                                alignItems: 'flex-start',
                                gap: '8px',
                                padding: '10px 12px',
                                backgroundColor: '#f8fafc',
                                border: '1px solid #e2e8f0',
                                borderRadius: '8px',
                                fontSize: '12px',
                                color: '#334155',
                                cursor: 'pointer',
                                marginBottom: '20px'
                            }}>
                                <input
                                    type="checkbox"
                                    checked={sendNotification}
                                    onChange={(e) => setSendNotification(e.target.checked)}
                                    style={{ marginTop: '2px', accentColor: '#2563eb' }}
                                />
                                <div>
                                    <div style={{ fontWeight: 600, color: '#0f172a', display: 'flex', alignItems: 'center', gap: '4px' }}>
                                        <Bell size={13} color="#2563eb" /> Kirim notifikasi email ke peserta undangan
                                    </div>
                                    <div style={{ fontSize: '11px', color: '#64748b', marginTop: '2px' }}>
                                        Hanya dikirim untuk agenda berstatus <code>Scheduled</code> atau <code>Cancelled</code>. Biarkan tidak dicentang jika hanya ingin mengunggah data jadwal.
                                    </div>
                                </div>
                            </label>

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
                                        backgroundColor: (!file || uploading) ? '#93c5fd' : '#2563eb',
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
                                    backgroundColor: '#2563eb',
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

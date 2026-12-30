import React, { useState, useRef, useEffect } from 'react';
import { UploadCloud, FileSpreadsheet, Download, AlertCircle, CheckCircle2, Loader2, X, Building2 } from 'lucide-react';
import axios from 'axios';

export default function AttendanceImportModal({ isOpen, onClose, currentYear, currentMonth, onSuccess }) {
    const [file, setFile] = useState(null);
    const [year, setYear] = useState(currentYear || new Date().getFullYear());
    const [month, setMonth] = useState(currentMonth || 0); // 0 = Full Year
    const [departments, setDepartments] = useState([]);
    const [departmentId, setDepartmentId] = useState('');
    const [isDragging, setIsDragging] = useState(false);
    const [uploading, setUploading] = useState(false);
    const [downloadingTemplate, setDownloadingTemplate] = useState(false);
    const [error, setError] = useState(null);
    const [importResult, setImportResult] = useState(null);
    const fileInputRef = useRef(null);

    useEffect(() => {
        if (isOpen) {
            axios.get('/api/field-leadership/masters/departments')
                .then((res) => {
                    const list = res.data?.result || res.data || [];
                    setDepartments(Array.isArray(list) ? list : []);
                })
                .catch(() => {});
        }
    }, [isOpen]);

    if (!isOpen) return null;

    const handleDownloadTemplate = async () => {
        try {
            setDownloadingTemplate(true);
            setError(null);
            const params = { year, month };
            if (departmentId) {
                params.department_id = departmentId;
            }
            const response = await axios.get('/api/field-leadership/sap/attendance/template', {
                params,
                responseType: 'blob',
            });

            const monthSuffix = month > 0 ? `_Bulan_${month}` : '_FullYear';
            const filename = `Template_Roster_Kehadiran_SAP_${year}${monthSuffix}.xlsx`;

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
            formData.append('year', year);
            formData.append('month', month);

            const res = await axios.post('/api/field-leadership/sap/attendance/import', formData, {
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
                maxWidth: '600px',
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
                                Import Roster & Kehadiran SAP
                            </h3>
                            <p style={{ margin: 0, fontSize: '12px', color: '#64748b' }}>
                                Perbarui status hadir harian karyawan via berkas spreadsheet Excel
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
                    {/* Filter Period / Template Options */}
                    <div style={{
                        display: 'grid',
                        gridTemplateColumns: 'repeat(auto-fit, minmax(160px, 1fr))',
                        gap: '12px',
                        backgroundColor: '#f8fafc',
                        padding: '12px',
                        borderRadius: '8px',
                        border: '1px solid #e2e8f0',
                    }}>
                        <div>
                            <label style={{ display: 'block', fontSize: '11px', fontWeight: 700, color: '#475569', marginBottom: '4px' }}>
                                Tahun Roster
                            </label>
                            <select
                                value={year}
                                onChange={(e) => setYear(Number(e.target.value))}
                                disabled={uploading}
                                style={{
                                    width: '100%',
                                    height: '34px',
                                    borderRadius: '6px',
                                    border: '1px solid #cbd5e1',
                                    padding: '0 8px',
                                    fontSize: '12px',
                                    fontWeight: 600,
                                    backgroundColor: '#fff',
                                }}
                            >
                                {[2024, 2025, 2026, 2027].map((y) => (
                                    <option key={y} value={y}>{y}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label style={{ display: 'block', fontSize: '11px', fontWeight: 700, color: '#475569', marginBottom: '4px' }}>
                                Lingkup Bulan
                            </label>
                            <select
                                value={month}
                                onChange={(e) => setMonth(Number(e.target.value))}
                                disabled={uploading}
                                style={{
                                    width: '100%',
                                    height: '34px',
                                    borderRadius: '6px',
                                    border: '1px solid #cbd5e1',
                                    padding: '0 8px',
                                    fontSize: '12px',
                                    fontWeight: 600,
                                    backgroundColor: '#fff',
                                }}
                            >
                                <option value={0}>Setahun Penuh (12 Bulan / Day 1-365)</option>
                                <option value={1}>Januari</option>
                                <option value={2}>Februari</option>
                                <option value={3}>Maret</option>
                                <option value={4}>April</option>
                                <option value={5}>Mei</option>
                                <option value={6}>Juni</option>
                                <option value={7}>Juli</option>
                                <option value={8}>Agustus</option>
                                <option value={9}>September</option>
                                <option value={10}>Oktober</option>
                                <option value={11}>November</option>
                                <option value={12}>Desember</option>
                            </select>
                        </div>
                        <div>
                            <label style={{ display: 'block', fontSize: '11px', fontWeight: 700, color: '#475569', marginBottom: '4px' }}>
                                Filter Departemen
                            </label>
                            <select
                                value={departmentId}
                                onChange={(e) => setDepartmentId(e.target.value)}
                                disabled={uploading}
                                style={{
                                    width: '100%',
                                    height: '34px',
                                    borderRadius: '6px',
                                    border: '1px solid #cbd5e1',
                                    padding: '0 8px',
                                    fontSize: '12px',
                                    fontWeight: 600,
                                    backgroundColor: '#fff',
                                }}
                            >
                                <option value="">Semua Departemen</option>
                                {departments.map((d) => (
                                    <option key={d.id} value={d.id}>
                                        {d.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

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
                                    Template Excel Kehadiran & Roster
                                </div>
                                <div style={{ fontSize: '11px', color: '#3b82f6' }}>
                                    Header 3-level: Bulan &gt; Week W1-W52 &gt; Hari & Tanggal 1-31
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
                                <span>Import Roster Berhasil</span>
                            </div>
                            <div>Total baris diproses: {importResult.total_rows}</div>
                            <div>Karyawan berhasil diperbarui: {importResult.updated_employees}</div>
                            {importResult.unmatched_employees?.length > 0 && (
                                <div style={{ marginTop: '6px', color: '#b45309', fontSize: '11px' }}>
                                    Catatan: {importResult.unmatched_employees.length} baris tidak cocok dengan NIK/Nama karyawan terdaftar.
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

                    {/* Notasi Panduan Pengisian */}
                    <div style={{
                        padding: '10px 12px',
                        borderRadius: '6px',
                        backgroundColor: '#f8fafc',
                        border: '1px solid #e2e8f0',
                        fontSize: '11px',
                        color: '#64748b',
                    }}>
                        <span style={{ fontWeight: 700, color: '#334155' }}>Nilai Status Yang Dikenali: </span>
                        <strong>1</strong> (Hadir Site), <strong>FB</strong> (Field Break), <strong>OFF</strong> (Libur), <strong>S</strong> (Sakit), <strong>DL</strong> (Dinas Luar). Kolom identifikasi mencocokkan NIK atau Nama Karyawan.
                    </div>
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

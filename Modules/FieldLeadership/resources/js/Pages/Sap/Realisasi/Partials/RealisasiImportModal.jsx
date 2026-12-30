import React, { useState, useEffect } from 'react';
import axios from 'axios';
import {
    X,
    UploadCloud,
    FileSpreadsheet,
    AlertCircle,
    CheckCircle2,
    Loader2,
    Info,
    Lock,
} from 'lucide-react';

export default function RealisasiImportModal({
    isOpen,
    onClose,
    onSuccess,
    availablePrograms = [],
    selectedProgram = 'ospek',
    year,
    startWeek,
    endWeek,
}) {
    const [programKey, setProgramKey] = useState(selectedProgram || 'ospek');
    const [file, setFile] = useState(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);
    const [result, setResult] = useState(null);

    useEffect(() => {
        if (selectedProgram) {
            setProgramKey(selectedProgram);
        } else if (availablePrograms.length > 0) {
            setProgramKey(availablePrograms[0].key);
        }
    }, [selectedProgram, availablePrograms, isOpen]);

    if (!isOpen) return null;

    const currentProgObj = availablePrograms.find((p) => p.key === programKey) || availablePrograms[0];

    const handleFileChange = (e) => {
        const selected = e.target.files?.[0];
        if (selected) {
            setFile(selected);
            setError(null);
            setResult(null);
        }
    };

    const handleUpload = async (e) => {
        e.preventDefault();
        if (!file) {
            setError('Silakan pilih berkas Excel (.xlsx, .xls) terlebih dahulu.');
            return;
        }

        setLoading(true);
        setError(null);
        setResult(null);

        const formData = new FormData();
        formData.append('file', file);
        formData.append('program', programKey);
        formData.append('year', year);

        try {
            const res = await axios.post('/api/field-leadership/sap/realisasi/import', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data',
                },
            });

            const resData = res.data?.result || res.data;
            setResult(resData);
            if (onSuccess) {
                onSuccess();
            }
        } catch (err) {
            console.error('Import realisasi error:', err);
            setError(err.response?.data?.meta?.message || err.response?.data?.message || 'Gagal mengimpor berkas realisasi.');
        } finally {
            setLoading(false);
        }
    };

    const handleResetModal = () => {
        setFile(null);
        setError(null);
        setResult(null);
        onClose();
    };

    return (
        <div style={{
            position: 'fixed',
            inset: 0,
            zIndex: 9999,
            backgroundColor: 'rgba(15, 23, 42, 0.55)',
            backdropFilter: 'blur(3px)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px',
        }}>
            <div style={{
                backgroundColor: '#ffffff',
                borderRadius: '12px',
                width: '100%',
                maxWidth: '540px',
                boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)',
                overflow: 'hidden',
                border: '1px solid #e2e8f0',
            }}>
                {/* Header Modal */}
                <div style={{
                    padding: '16px 20px',
                    borderBottom: '1px solid #f1f5f9',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    backgroundColor: '#f8fafc',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                        <div style={{
                            width: '36px',
                            height: '36px',
                            borderRadius: '8px',
                            backgroundColor: '#eff6ff',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            color: '#1d4ed8',
                        }}>
                            <FileSpreadsheet size={20} />
                        </div>
                        <div>
                            <h3 style={{ fontSize: '14px', fontWeight: 700, color: '#0f172a', margin: 0 }}>
                                Impor Realisasi Excel: {currentProgObj?.name || 'Program SAP'}
                            </h3>
                            <p style={{ fontSize: '11px', color: '#64748b', margin: '2px 0 0 0' }}>
                                Tahun {year} • W{startWeek} s/d W{endWeek}
                            </p>
                        </div>
                    </div>
                    <button
                        onClick={handleResetModal}
                        style={{
                            background: 'none',
                            border: 'none',
                            color: '#94a3b8',
                            cursor: 'pointer',
                            padding: '4px',
                            borderRadius: '4px',
                        }}
                    >
                        <X size={18} />
                    </button>
                </div>

                {/* Body Modal */}
                <form onSubmit={handleUpload} style={{ padding: '20px' }}>
                    {/* Notice Past Week Lock */}
                    <div style={{
                        padding: '10px 14px',
                        borderRadius: '6px',
                        backgroundColor: '#fffbeb',
                        border: '1px solid #fde68a',
                        display: 'flex',
                        alignItems: 'flex-start',
                        gap: '10px',
                        marginBottom: '16px',
                    }}>
                        <Lock size={15} style={{ color: '#d97706', marginTop: '2px', flexShrink: 0 }} />
                        <div style={{ fontSize: '11.5px', color: '#92400e', lineHeight: '1.4' }}>
                            <strong>Proteksi Minggu Lampau Aktif:</strong> Nilai minggu lampau tidak akan ditimpa atau diubah saat impor Excel, hanya minggu berjalan dan minggu mendatang yang akan diperbarui.
                        </div>
                    </div>

                    {/* Pilihan Program Target SAP */}
                    {availablePrograms && availablePrograms.length > 0 && (
                        <div style={{ marginBottom: '16px' }}>
                            <label style={{ display: 'block', fontSize: '12px', fontWeight: 700, color: '#1e293b', marginBottom: '6px' }}>
                                Program Target SAP:
                            </label>
                            <select
                                value={programKey}
                                onChange={(e) => setProgramKey(e.target.value)}
                                disabled={loading}
                                style={{
                                    width: '100%',
                                    height: '38px',
                                    borderRadius: '6px',
                                    border: '1px solid #cbd5e1',
                                    backgroundColor: '#ffffff',
                                    fontSize: '12.5px',
                                    fontWeight: 600,
                                    color: '#0f172a',
                                    padding: '0 12px',
                                    outline: 'none',
                                    cursor: 'pointer',
                                }}
                            >
                                {availablePrograms.map((p) => (
                                    <option key={p.key} value={p.key}>
                                        {p.name}
                                    </option>
                                ))}
                            </select>
                            <p style={{ fontSize: '11px', color: '#64748b', margin: '5px 0 0 0', lineHeight: '1.4' }}>
                                <em>Catatan: Program PTO, TTT, HR, dan JSA terintegrasi otomatis dari modul sistem dan tidak memerlukan impor template.</em>
                            </p>
                        </div>
                    )}

                    {/* File Dropzone */}
                    <div style={{
                        border: file ? '2px dashed #3b82f6' : '2px dashed #cbd5e1',
                        borderRadius: '8px',
                        padding: '24px 16px',
                        textAlign: 'center',
                        backgroundColor: file ? '#eff6ff' : '#f8fafc',
                        cursor: 'pointer',
                        transition: 'all 0.2s ease',
                    }}>
                        <input
                            type="file"
                            accept=".xlsx, .xls, .csv"
                            onChange={handleFileChange}
                            style={{ display: 'none' }}
                            id="realisasi-file-input"
                            disabled={loading}
                        />
                        <label htmlFor="realisasi-file-input" style={{ cursor: 'pointer', display: 'block' }}>
                            <UploadCloud size={36} style={{ color: file ? '#2563eb' : '#94a3b8', margin: '0 auto 8px auto' }} />
                            {file ? (
                                <div>
                                    <p style={{ fontSize: '13px', fontWeight: 700, color: '#1e293b', margin: 0 }}>
                                        {file.name}
                                    </p>
                                    <p style={{ fontSize: '11px', color: '#64748b', margin: '4px 0 0 0' }}>
                                        {(file.size / 1024).toFixed(1)} KB • Klik untuk ganti berkas
                                    </p>
                                </div>
                            ) : (
                                <div>
                                    <p style={{ fontSize: '13px', fontWeight: 600, color: '#334155', margin: 0 }}>
                                        Pilih berkas template Excel hasil pengisian
                                    </p>
                                    <p style={{ fontSize: '11px', color: '#94a3b8', margin: '4px 0 0 0' }}>
                                        Format didukung: .xlsx, .xls (Maks 10MB)
                                    </p>
                                </div>
                            )}
                        </label>
                    </div>

                    {/* Error Box */}
                    {error && (
                        <div style={{
                            marginTop: '14px',
                            padding: '10px 14px',
                            borderRadius: '6px',
                            backgroundColor: '#fef2f2',
                            border: '1px solid #fecaca',
                            display: 'flex',
                            alignItems: 'center',
                            gap: '8px',
                            fontSize: '12px',
                            color: '#b91c1c',
                        }}>
                            <AlertCircle size={16} style={{ flexShrink: 0 }} />
                            <span>{error}</span>
                        </div>
                    )}

                    {/* Success / Result Box */}
                    {result && (
                        <div style={{
                            marginTop: '14px',
                            padding: '12px 14px',
                            borderRadius: '6px',
                            backgroundColor: '#f0fdf4',
                            border: '1px solid #bbf7d0',
                        }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#15803d', fontWeight: 700, fontSize: '13px' }}>
                                <CheckCircle2 size={16} />
                                <span>{result.message || 'Impor data berhasil diproses!'}</span>
                            </div>
                            <div style={{ marginTop: '8px', fontSize: '11.5px', color: '#166534', lineHeight: '1.5' }}>
                                <div>• Baris diproses: <strong>{result.total_rows || 0}</strong></div>
                                <div>• Data berhasil diperbarui: <strong>{result.updated_count || 0}</strong> entri</div>
                                {result.skipped_locked > 0 && (
                                    <div style={{ color: '#b45309' }}>• Kolom minggu lampau dilewati: <strong>{result.skipped_locked}</strong> entri</div>
                                )}
                            </div>
                            {result.errors && result.errors.length > 0 && (
                                <div style={{ marginTop: '8px', padding: '6px 10px', backgroundColor: '#fef2f2', borderRadius: '4px', fontSize: '11px', color: '#b91c1c' }}>
                                    <div style={{ fontWeight: 600 }}>Catatan baris tidak diproses:</div>
                                    <ul style={{ margin: '4px 0 0 16px', padding: 0 }}>
                                        {result.errors.slice(0, 5).map((e, idx) => (
                                            <li key={idx}>{e}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </div>
                    )}

                    {/* Footer Actions */}
                    <div style={{
                        marginTop: '20px',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'flex-end',
                        gap: '10px',
                    }}>
                        <button
                            type="button"
                            onClick={handleResetModal}
                            disabled={loading}
                            style={{
                                height: '36px',
                                padding: '0 16px',
                                borderRadius: '6px',
                                border: '1px solid #cbd5e1',
                                backgroundColor: '#ffffff',
                                fontSize: '12px',
                                fontWeight: 600,
                                color: '#475569',
                                cursor: 'pointer',
                            }}
                        >
                            {result ? 'Selesai' : 'Batal'}
                        </button>
                        {!result && (
                            <button
                                type="submit"
                                disabled={loading || !file}
                                style={{
                                    height: '36px',
                                    padding: '0 18px',
                                    borderRadius: '6px',
                                    border: 'none',
                                    backgroundColor: loading || !file ? '#94a3b8' : 'var(--primary, #153B73)',
                                    color: '#ffffff',
                                    fontSize: '12px',
                                    fontWeight: 700,
                                    cursor: loading || !file ? 'not-allowed' : 'pointer',
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    transition: 'background-color 0.15s ease',
                                }}
                            >
                                {loading && <Loader2 size={14} className="animate-spin" />}
                                <span>{loading ? 'Mengimpor...' : 'Mulai Impor'}</span>
                            </button>
                        )}
                    </div>
                </form>
            </div>
        </div>
    );
}

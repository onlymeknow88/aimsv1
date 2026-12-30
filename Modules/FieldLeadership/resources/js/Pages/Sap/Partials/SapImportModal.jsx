import React from 'react';
import { X, FileSpreadsheet, Download, Upload } from 'lucide-react';

export default function SapImportModal({
    isOpen,
    onClose,
    year,
    handleDownloadTemplate,
    handleImportSubmit,
    importFile,
    setImportFile,
    importing,
    importResult,
}) {
    if (!isOpen) return null;

    return (
        <div style={{
            position: 'fixed',
            inset: 0,
            backgroundColor: 'rgba(15, 23, 42, 0.5)',
            backdropFilter: 'blur(3px)',
            zIndex: 100,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px',
        }}>
            <div style={{
                backgroundColor: '#fff',
                borderRadius: '8px',
                maxWidth: '520px',
                width: '100%',
                padding: '24px',
                boxShadow: 'var(--shadow-lg, 0 10px 15px -3px rgba(0, 0, 0, 0.1))',
                border: '1px solid var(--border-color, #E7ECF3)',
            }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <FileSpreadsheet size={20} style={{ color: '#0284c7' }} />
                        <h3 style={{ fontSize: '16px', fontWeight: 700, color: 'var(--text-primary, #0f172a)', margin: 0 }}>
                            Impor Target SAP ({year})
                        </h3>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: 'var(--text-muted, #94a3b8)' }}
                    >
                        <X size={18} />
                    </button>
                </div>

                <p style={{ fontSize: '13px', color: 'var(--text-secondary, #64748b)', marginBottom: '16px', lineHeight: 1.5 }}>
                    Unggah dokumen Excel untuk mengisi target tahunan atau bulanan seluruh personil sekaligus.
                </p>

                {/* Download Template Banner */}
                <div style={{
                    backgroundColor: '#f0f9ff',
                    border: '1px solid #bae6fd',
                    borderRadius: '6px',
                    padding: '12px 14px',
                    marginBottom: '18px',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    gap: '12px',
                }}>
                    <div>
                        <div style={{ fontSize: '12px', fontWeight: 700, color: '#0369a1' }}>
                            Belum punya format file?
                        </div>
                        <div style={{ fontSize: '11px', color: '#0284c7', marginTop: '2px' }}>
                            Unduh template Excel berisi daftar personil aktif.
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={handleDownloadTemplate}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '5px',
                            padding: '6px 12px',
                            backgroundColor: '#0284c7',
                            color: '#fff',
                            border: 'none',
                            borderRadius: '5px',
                            fontSize: '11px',
                            fontWeight: 600,
                            cursor: 'pointer',
                            whiteSpace: 'nowrap',
                        }}
                    >
                        <Download size={13} />
                        Unduh Template
                    </button>
                </div>

                {/* Form Upload */}
                <form onSubmit={handleImportSubmit}>
                    <div style={{ marginBottom: '16px' }}>
                        <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: '#334155', marginBottom: '6px' }}>
                            Pilih File Excel / CSV
                        </label>
                        <input
                            type="file"
                            accept=".xlsx,.xls,.csv"
                            onChange={(e) => setImportFile(e.target.files?.[0] || null)}
                            style={{
                                width: '100%',
                                padding: '10px',
                                borderRadius: '6px',
                                border: '1px dashed #cbd5e1',
                                backgroundColor: '#f8fafc',
                                fontSize: '12px',
                                cursor: 'pointer',
                                boxSizing: 'border-box',
                            }}
                            required
                        />
                        <span style={{ fontSize: '11px', color: '#94a3b8', marginTop: '4px', display: 'block' }}>
                            Format: .xlsx, .xls, atau .csv (Maksimal 10MB)
                        </span>
                    </div>

                    {/* Hasil Impor */}
                    {importResult && (
                        <div style={{
                            backgroundColor: importResult.failed_count > 0 ? '#fffbeb' : '#f0fdf4',
                            border: `1px solid ${importResult.failed_count > 0 ? '#fde68a' : '#bbf7d0'}`,
                            borderRadius: '6px',
                            padding: '10px 12px',
                            marginBottom: '16px',
                            fontSize: '12px',
                        }}>
                            <div style={{ fontWeight: 700, color: '#15803d', marginBottom: '2px' }}>
                                Berhasil diimpor: {importResult.success_count} personil
                            </div>
                            {importResult.failed_count > 0 && (
                                <div style={{ color: '#b45309', fontWeight: 600, marginBottom: '4px' }}>
                                    Gagal: {importResult.failed_count} baris
                                </div>
                            )}
                            {importResult.errors?.length > 0 && (
                                <ul style={{ margin: 0, paddingLeft: '16px', color: '#dc2626', fontSize: '11px' }}>
                                    {importResult.errors.map((err, i) => (
                                        <li key={i}>{err}</li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    )}

                    <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', marginTop: '20px' }}>
                        <button
                            type="button"
                            onClick={onClose}
                            style={{
                                padding: '8px 16px',
                                borderRadius: '6px',
                                border: '1px solid #cbd5e1',
                                backgroundColor: '#fff',
                                fontSize: '12px',
                                fontWeight: 600,
                                color: '#64748b',
                                cursor: 'pointer',
                            }}
                        >
                            Tutup
                        </button>
                        <button
                            type="submit"
                            disabled={importing || !importFile}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                padding: '8px 16px',
                                borderRadius: '6px',
                                border: 'none',
                                backgroundColor: '#0284c7',
                                fontSize: '12px',
                                fontWeight: 600,
                                color: '#fff',
                                cursor: (importing || !importFile) ? 'not-allowed' : 'pointer',
                                opacity: (importing || !importFile) ? 0.7 : 1,
                            }}
                        >
                            <Upload size={13} />
                            {importing ? 'Memproses...' : 'Unggah & Proses'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

import React, { useState, useEffect } from 'react';
import {
    X,
    Download,
    FileSpreadsheet,
    AlertCircle,
    Loader2,
    Info,
    Calendar,
    Layers,
} from 'lucide-react';

export default function RealisasiDownloadModal({
    isOpen,
    onClose,
    availablePrograms = [],
    selectedProgram = 'ospek',
    year,
    startWeek,
    endWeek,
    onDownload,
    downloading = false,
}) {
    const [progKey, setProgKey] = useState(selectedProgram || 'ospek');
    const [error, setError] = useState(null);

    useEffect(() => {
        if (selectedProgram) {
            setProgKey(selectedProgram);
        } else if (availablePrograms.length > 0) {
            setProgKey(availablePrograms[0].key);
        }
        setError(null);
    }, [selectedProgram, availablePrograms, isOpen]);

    if (!isOpen) return null;

    const currentProgObj = availablePrograms.find((p) => p.key === progKey) || availablePrograms[0];

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError(null);
        try {
            if (onDownload) {
                await onDownload(progKey);
                onClose();
            }
        } catch (err) {
            console.error('Download modal error:', err);
            setError('Gagal mengunduh berkas template Excel.');
        }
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
                maxWidth: '520px',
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
                            <Download size={20} />
                        </div>
                        <div>
                            <h3 style={{ fontSize: '14px', fontWeight: 700, color: '#0f172a', margin: 0 }}>
                                Unduh Template Realisasi SAP
                            </h3>
                            <p style={{ fontSize: '11px', color: '#64748b', margin: '2px 0 0 0' }}>
                                Format pengisian berkas Excel realisasi mingguan
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        disabled={downloading}
                        style={{
                            background: 'none',
                            border: 'none',
                            color: '#94a3b8',
                            cursor: downloading ? 'not-allowed' : 'pointer',
                            padding: '4px',
                            borderRadius: '4px',
                        }}
                    >
                        <X size={18} />
                    </button>
                </div>

                {/* Body Form */}
                <form onSubmit={handleSubmit} style={{ padding: '20px' }}>
                    {/* 1. Dropdown Pilihan Program Target SAP */}
                    <div style={{ marginBottom: '16px' }}>
                        <label style={{
                            display: 'block',
                            fontSize: '12px',
                            fontWeight: 700,
                            color: '#1e293b',
                            marginBottom: '6px',
                        }}>
                            Pilih Program Target SAP:
                        </label>
                        <div style={{ position: 'relative' }}>
                            <select
                                value={progKey}
                                onChange={(e) => setProgKey(e.target.value)}
                                disabled={downloading}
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
                        </div>
                        {currentProgObj?.description && (
                            <p style={{ fontSize: '11px', color: '#64748b', margin: '5px 0 0 0', lineHeight: '1.4' }}>
                                {currentProgObj.description}
                            </p>
                        )}
                    </div>

                    {/* 2. Informasi Periode Template */}
                    <div style={{
                        padding: '12px 14px',
                        borderRadius: '8px',
                        backgroundColor: '#f8fafc',
                        border: '1px solid #e2e8f0',
                        marginBottom: '16px',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                    }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                            <Calendar size={15} style={{ color: '#0284c7' }} />
                            <span style={{ fontSize: '12px', color: '#334155', fontWeight: 600 }}>
                                Periode:
                            </span>
                        </div>
                        <div style={{ fontSize: '12px', fontWeight: 700, color: '#0f172a' }}>
                            Tahun {year} • Minggu {startWeek} s/d {endWeek}
                        </div>
                    </div>

                    {/* 3. Keterangan Program Modul Otomatis */}
                    <div style={{
                        padding: '10px 12px',
                        borderRadius: '6px',
                        backgroundColor: '#f0fdf4',
                        border: '1px solid #bbf7d0',
                        display: 'flex',
                        alignItems: 'flex-start',
                        gap: '8px',
                        marginBottom: '16px',
                    }}>
                        <Info size={15} style={{ color: '#16a34a', marginTop: '2px', flexShrink: 0 }} />
                        <div style={{ fontSize: '11.5px', color: '#166534', lineHeight: '1.45' }}>
                            <strong>Catatan:</strong> Program <strong>PTO</strong>, <strong>TTT</strong>, <strong>HR</strong>, dan <strong>JSA</strong> tidak tersedia dalam template ini karena datanya terintegrasi otomatis dari modul sistem.
                        </div>
                    </div>

                    {/* Alert Error Box */}
                    {error && (
                        <div style={{
                            marginBottom: '16px',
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

                    {/* Footer Actions */}
                    <div style={{
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'flex-end',
                        gap: '10px',
                        paddingTop: '6px',
                    }}>
                        <button
                            type="button"
                            onClick={onClose}
                            disabled={downloading}
                            style={{
                                height: '36px',
                                padding: '0 16px',
                                borderRadius: '6px',
                                border: '1px solid #cbd5e1',
                                backgroundColor: '#ffffff',
                                fontSize: '12px',
                                fontWeight: 600,
                                color: '#475569',
                                cursor: downloading ? 'not-allowed' : 'pointer',
                            }}
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={downloading}
                            style={{
                                height: '36px',
                                padding: '0 18px',
                                borderRadius: '6px',
                                border: 'none',
                                backgroundColor: downloading ? '#94a3b8' : 'var(--primary, #153B73)',
                                color: '#ffffff',
                                fontSize: '12px',
                                fontWeight: 700,
                                cursor: downloading ? 'not-allowed' : 'pointer',
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                transition: 'background-color 0.15s ease',
                            }}
                        >
                            {downloading ? (
                                <Loader2 size={14} className="animate-spin" />
                            ) : (
                                <Download size={14} />
                            )}
                            <span>{downloading ? 'Mengunduh...' : 'Unduh Berkas Excel'}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

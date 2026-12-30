import React, { useState } from 'react';
import { X, UploadCloud, Trash2, FileText, Send } from 'lucide-react';

export default function RoutingModal({
    isOpen,
    onClose,
    onSubmit,
    loading = false,
    title = 'Approved by DC IMS',
    description = 'Dokumen disetujui oleh DC IMS untuk dilanjutkan ke alur persetujuan berikutnya. Anda dapat menambahkan catatan dan mengunggah dokumen/lampiran pendukung.',
}) {
    const [comment, setComment] = useState('');
    const [files, setFiles] = useState([]);

    const handleClose = () => {
        if (!loading) {
            setComment('');
            setFiles([]);
            onClose();
        }
    };

    if (!isOpen) return null;

    const handleFileChange = (e) => {
        const selected = Array.from(e.target.files || []);
        if (selected.length > 0) {
            setFiles((prev) => [...prev, ...selected]);
        }
        e.target.value = '';
    };

    const handleRemoveFile = (index) => {
        setFiles((prev) => prev.filter((_, idx) => idx !== index));
    };

    const handleSubmit = (e) => {
        if (e && typeof e.preventDefault === 'function') {
            e.preventDefault();
        }
        if (onSubmit) {
            onSubmit(comment, files);
        }
    };

    const formatBytes = (bytes) => {
        if (!bytes) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return `${parseFloat((bytes / Math.pow(k, i)).toFixed(1))} ${sizes[i]}`;
    };

    return (
        <div
            style={{
                position: 'fixed',
                inset: 0,
                backgroundColor: 'rgba(15, 23, 42, 0.5)',
                backdropFilter: 'blur(6px)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                zIndex: 99999,
                padding: '20px',
                animation: 'fadeIn 0.2s ease-out',
            }}
        >
            <style>{`
                @keyframes fadeIn {
                    from { opacity: 0; }
                    to { opacity: 1; }
                }
                @keyframes scaleUp {
                    from { transform: scale(0.96); opacity: 0; }
                    to { transform: scale(1); opacity: 1; }
                }
            `}</style>
            <div
                style={{
                    backgroundColor: 'var(--card-bg, #ffffff)',
                    border: '1px solid var(--border-color, #e2e8f0)',
                    borderRadius: '16px',
                    padding: '28px',
                    width: '100%',
                    maxWidth: '520px',
                    maxHeight: '90vh',
                    overflowY: 'auto',
                    boxShadow: '0 25px 50px -12px rgba(0, 0, 0, 0.15)',
                    display: 'flex',
                    flexDirection: 'column',
                    animation: 'scaleUp 0.25s cubic-bezier(0.16, 1, 0.3, 1)',
                }}
            >
                {/* Header */}
                <div
                    style={{
                        display: 'flex',
                        alignItems: 'flex-start',
                        justifyContent: 'space-between',
                        marginBottom: '16px',
                    }}
                >
                    <div>
                        <h3
                            style={{
                                fontSize: '16px',
                                fontWeight: 800,
                                color: 'var(--text-primary, #0f172a)',
                                margin: '0 0 4px 0',
                            }}
                        >
                            {title}
                        </h3>
                        <p
                            style={{
                                fontSize: '12px',
                                color: 'var(--text-secondary, #64748b)',
                                margin: 0,
                                lineHeight: '1.5',
                            }}
                        >
                            {description}
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={handleClose}
                        disabled={loading}
                        style={{
                            background: 'none',
                            border: 'none',
                            cursor: loading ? 'not-allowed' : 'pointer',
                            color: 'var(--text-secondary, #94a3b8)',
                            padding: '4px',
                            display: 'flex',
                            alignItems: 'center',
                            borderRadius: '6px',
                        }}
                    >
                        <X size={18} />
                    </button>
                </div>

                <form onSubmit={handleSubmit}>
                    {/* Comment Field */}
                    <div style={{ marginBottom: '18px' }}>
                        <label
                            style={{
                                fontSize: '11px',
                                fontWeight: 700,
                                color: 'var(--text-secondary, #475569)',
                                display: 'block',
                                marginBottom: '6px',
                                textTransform: 'uppercase',
                                letterSpacing: '0.04em',
                            }}
                        >
                            Catatan / Komentar (Opsional)
                        </label>
                        <textarea
                            value={comment}
                            onChange={(e) => setComment(e.target.value)}
                            placeholder="Tuliskan catatan, instruksi, atau keterangan tambahan untuk DC-IMS..."
                            rows={4}
                            disabled={loading}
                            style={{
                                width: '100%',
                                padding: '10px 12px',
                                border: '1.5px solid var(--border-color, #e2e8f0)',
                                borderRadius: '8px',
                                fontSize: '12px',
                                outline: 'none',
                                boxSizing: 'border-box',
                                fontFamily: 'inherit',
                                color: 'var(--text-primary, #0f172a)',
                                backgroundColor: '#fff',
                                resize: 'vertical',
                            }}
                        />
                    </div>

                    {/* File Attachment Upload */}
                    <div style={{ marginBottom: '24px' }}>
                        <label
                            style={{
                                fontSize: '11px',
                                fontWeight: 700,
                                color: 'var(--text-secondary, #475569)',
                                display: 'block',
                                marginBottom: '6px',
                                textTransform: 'uppercase',
                                letterSpacing: '0.04em',
                            }}
                        >
                            Upload Dokumen / Lampiran (Opsional)
                        </label>
                        <div
                            style={{
                                border: '2px dashed var(--border-color, #cbd5e1)',
                                borderRadius: '10px',
                                padding: '16px',
                                textAlign: 'center',
                                backgroundColor: 'var(--bg-subtle, #f8fafc)',
                                transition: 'all 0.2s',
                            }}
                        >
                            <input
                                type="file"
                                id="routing-files-input"
                                multiple
                                disabled={loading}
                                onChange={handleFileChange}
                                style={{ display: 'none' }}
                            />
                            <label
                                htmlFor="routing-files-input"
                                style={{
                                    cursor: loading ? 'not-allowed' : 'pointer',
                                    display: 'flex',
                                    flexDirection: 'column',
                                    alignItems: 'center',
                                    gap: '6px',
                                }}
                            >
                                <UploadCloud size={24} style={{ color: 'var(--primary, #2563eb)' }} />
                                <span
                                    style={{
                                        fontSize: '12px',
                                        fontWeight: 700,
                                        color: 'var(--primary, #2563eb)',
                                        textDecoration: 'underline',
                                    }}
                                >
                                    Klik untuk memilih file lampiran
                                </span>
                                <span style={{ fontSize: '10px', color: 'var(--text-muted, #94a3b8)' }}>
                                    Mendukung PDF, Word, Excel, gambar, atau arsip
                                </span>
                            </label>
                        </div>

                        {/* Selected Files List */}
                        {files.length > 0 && (
                            <div
                                style={{
                                    display: 'flex',
                                    flexDirection: 'column',
                                    gap: '6px',
                                    marginTop: '10px',
                                    maxHeight: '140px',
                                    overflowY: 'auto',
                                }}
                            >
                                {files.map((file, idx) => (
                                    <div
                                        key={idx}
                                        style={{
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'space-between',
                                            padding: '8px 12px',
                                            backgroundColor: '#fff',
                                            border: '1px solid var(--border-color, #e2e8f0)',
                                            borderRadius: '6px',
                                            fontSize: '11px',
                                        }}
                                    >
                                        <div
                                            style={{
                                                display: 'flex',
                                                alignItems: 'center',
                                                gap: '8px',
                                                overflow: 'hidden',
                                            }}
                                        >
                                            <FileText size={14} style={{ color: 'var(--primary, #2563eb)', flexShrink: 0 }} />
                                            <span
                                                style={{
                                                    fontWeight: 600,
                                                    color: 'var(--text-primary, #0f172a)',
                                                    whiteSpace: 'nowrap',
                                                    overflow: 'hidden',
                                                    textOverflow: 'ellipsis',
                                                    maxWidth: '320px',
                                                }}
                                            >
                                                {file.name}
                                            </span>
                                            <span style={{ fontSize: '10px', color: 'var(--text-secondary, #64748b)' }}>
                                                ({formatBytes(file.size)})
                                            </span>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => handleRemoveFile(idx)}
                                            disabled={loading}
                                            style={{
                                                background: 'none',
                                                border: 'none',
                                                cursor: loading ? 'not-allowed' : 'pointer',
                                                color: '#ef4444',
                                                padding: '2px',
                                                display: 'flex',
                                                alignItems: 'center',
                                            }}
                                        >
                                            <Trash2 size={13} />
                                        </button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>

                    {/* Actions */}
                    <div
                        style={{
                            display: 'flex',
                            gap: '10px',
                            justifyContent: 'flex-end',
                            borderTop: '1px solid var(--border-color, #f1f5f9)',
                            paddingTop: '16px',
                        }}
                    >
                        <button
                            type="button"
                            onClick={handleClose}
                            disabled={loading}
                            style={{
                                padding: '10px 16px',
                                border: '1.5px solid var(--border-color, #e2e8f0)',
                                borderRadius: '8px',
                                backgroundColor: '#fff',
                                color: '#475569',
                                fontSize: '12px',
                                fontWeight: 600,
                                cursor: loading ? 'not-allowed' : 'pointer',
                            }}
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={loading}
                            style={{
                                padding: '10px 18px',
                                border: 'none',
                                borderRadius: '8px',
                                backgroundColor: 'var(--primary, #1d4ed8)',
                                color: '#fff',
                                fontSize: '12px',
                                fontWeight: 700,
                                cursor: loading ? 'not-allowed' : 'pointer',
                                opacity: loading ? 0.7 : 1,
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                boxShadow: '0 4px 6px -1px rgba(29, 78, 216, 0.25)',
                            }}
                        >
                            {loading ? (
                                <>
                                    <svg
                                        style={{ animation: 'spin 1s linear infinite', width: '13px', height: '13px', color: '#fff' }}
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle style={{ opacity: 0.25 }} cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                        <path
                                            style={{ opacity: 0.75 }}
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                        />
                                    </svg>
                                    <span>Memproses...</span>
                                </>
                            ) : (
                                <>
                                    <Send size={13} />
                                    <span>Approved by DC IMS</span>
                                </>
                            )}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

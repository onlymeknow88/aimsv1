import React from 'react';
import { AlertCircle, CheckCircle2 } from 'lucide-react';

export default function ConfirmationModal({ 
    isOpen, 
    type, // 'draft', 'review', 'error', or 'generic'
    title,
    description,
    confirmText = 'Submit',
    cancelText = 'Cancel',
    onConfirm, 
    onCancel, 
    loading,
    maxWidth,
    children,
}) {
    if (!isOpen) return null;

    const isDraft = type === 'draft';
    const isReview = type === 'review';
    const isError = type === 'error';
    const defaultMaxWidth = children ? '540px' : '420px';
    const resolvedMaxWidth = maxWidth || defaultMaxWidth;

    return (
        <div style={{
            position: 'fixed',
            inset: 0,
            backgroundColor: 'rgba(15, 23, 42, 0.4)',
            backdropFilter: 'blur(8px)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            zIndex: 99999,
            padding: '20px',
            animation: 'fadeIn 0.2s ease-out'
        }}>
            <style>{`
                @keyframes fadeIn {
                    from { opacity: 0; }
                    to { opacity: 1; }
                }
                @keyframes scaleUp {
                    from { transform: scale(0.95); opacity: 0; }
                    to { transform: scale(1); opacity: 1; }
                }
            `}</style>
            <div style={{
                backgroundColor: 'var(--card-bg)',
                border: isError ? '1.5px solid rgba(239, 68, 68, 0.3)' : '1px solid rgba(226, 232, 240, 0.8)',
                borderRadius: '16px',
                padding: '32px',
                width: '100%',
                maxWidth: resolvedMaxWidth,
                maxHeight: '90vh',
                overflowY: 'auto',
                boxShadow: '0 25px 50px -12px rgba(0, 0, 0, 0.08), 0 0 0 1px rgba(0, 0, 0, 0.02)',
                display: 'flex',
                flexDirection: 'column',
                alignItems: 'center',
                textAlign: 'center',
                animation: 'scaleUp 0.25s cubic-bezier(0.16, 1, 0.3, 1)'
            }}>
                {/* Icon Wrapper */}
                <div style={{
                    width: '56px',
                    height: '56px',
                    borderRadius: '50%',
                    backgroundColor: isError
                        ? 'rgba(239, 68, 68, 0.1)'
                        : (isDraft
                            ? 'rgba(59, 130, 246, 0.08)'
                            : (isReview ? 'rgba(16, 185, 129, 0.08)' : 'rgba(251, 191, 36, 0.08)')),
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    marginBottom: '20px',
                    color: isError
                        ? 'rgb(239, 68, 68)'
                        : (isDraft ? 'rgb(59, 130, 246)' : (isReview ? 'rgb(16, 185, 129)' : 'rgb(245, 158, 11)'))
                }}>
                    {isDraft ? <AlertCircle size={28} /> : (isReview ? <CheckCircle2 size={28} /> : <AlertCircle size={28} />)}
                </div>

                {/* Content */}
                <h3 style={{
                    fontSize: '16px',
                    fontWeight: 700,
                    color: isError ? '#b91c1c' : '#0f172a',
                    margin: '0 0 8px 0'
                }}>
                    {title || (isDraft ? 'Simpan sebagai Draft?' : (isReview ? 'Lanjutkan ke Reviewer & Approval DC IMS?' : 'Konfirmasi'))}
                </h3>
                <p style={{
                    fontSize: '12px',
                    color: 'var(--text-secondary)',
                    lineHeight: '1.6',
                    margin: children ? '0 0 16px 0' : '0 0 28px 0'
                }}>
                    {description || (isDraft 
                        ? 'Dokumen akan disimpan sebagai draft terlebih dahulu dan dapat diedit kembali nanti.' 
                        : (isReview
                        ? 'Dokumen akan dilanjutkan ke Reviewer (daftar Mengetahui) dan Approval DC IMS untuk proses verifikasi.'
                        : ''))}
                </p>

                {children && (
                    <div style={{ width: '100%', textAlign: 'left', marginBottom: '24px' }}>
                        {children}
                    </div>
                )}

                {/* Action Buttons */}
                {isError && !onConfirm ? (
                    <button
                        onClick={onCancel}
                        style={{
                            width: '100%',
                            padding: '10px 16px',
                            border: 'none',
                            borderRadius: '8px',
                            backgroundColor: '#ef4444',
                            color: '#fff',
                            fontSize: '12px',
                            fontWeight: 700,
                            cursor: 'pointer',
                            transition: 'all 0.2s',
                            outline: 'none',
                            boxShadow: '0 4px 6px -1px rgba(239, 68, 68, 0.25)',
                        }}
                        onMouseEnter={(e) => e.currentTarget.style.filter = 'brightness(0.92)'}
                        onMouseLeave={(e) => e.currentTarget.style.filter = 'none'}
                    >
                        {cancelText || 'Tutup'}
                    </button>
                ) : (
                    <div style={{
                        display: 'flex',
                        width: '100%',
                        gap: '10px'
                    }}>
                        <button
                            onClick={onCancel}
                            disabled={loading}
                            style={{
                                flex: 1,
                                padding: '10px 16px',
                                border: '1px solid #e2e8f0',
                                borderRadius: '8px',
                                backgroundColor: 'var(--card-bg)',
                                color: '#475569',
                                fontSize: '12px',
                                fontWeight: 600,
                                cursor: 'pointer',
                                transition: 'all 0.2s',
                                outline: 'none'
                            }}
                            onMouseEnter={(e) => e.currentTarget.style.backgroundColor = '#f8fafc'}
                            onMouseLeave={(e) => e.currentTarget.style.backgroundColor = '#fff'}
                        >
                            {cancelText}
                        </button>
                        <button
                            onClick={onConfirm}
                            disabled={loading}
                            style={{
                                flex: 1,
                                padding: '10px 16px',
                                border: 'none',
                                borderRadius: '8px',
                                backgroundColor: isError ? '#ef4444' : (isDraft ? 'rgb(59, 130, 246)' : (isReview ? 'var(--primary)' : 'rgb(245, 158, 11)')),
                                color: '#fff',
                                fontSize: '12px',
                                fontWeight: 600,
                                cursor: loading ? 'not-allowed' : 'pointer',
                                transition: 'all 0.2s',
                                outline: 'none',
                                boxShadow: '0 4px 6px -1px rgba(0, 0, 0, 0.05)',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                gap: '6px'
                            }}
                            onMouseEnter={(e) => {
                                if (!loading) e.currentTarget.style.filter = 'brightness(0.95)';
                            }}
                            onMouseLeave={(e) => {
                                if (!loading) e.currentTarget.style.filter = 'none';
                            }}
                        >
                            {loading ? (
                                <>
                                    <svg style={{ animation: 'spin 1s linear infinite', width: '14px', height: '14px', color: '#fff' }} fill="none" viewBox="0 0 24 24">
                                        <circle style={{ opacity: 0.25 }} cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                        <path style={{ opacity: 0.75 }} fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                                    </svg>
                                    <style>{`
                                        @keyframes spin {
                                            from { transform: rotate(0deg); }
                                            to { transform: rotate(360deg); }
                                        }
                                    `}</style>
                                    <span>Processing...</span>
                                </>
                            ) : (
                                confirmText || (isDraft ? 'Simpan Draft' : (isReview ? 'Ya, Lanjutkan' : 'Submit'))
                            )}
                        </button>
                    </div>
                )}
            </div>
        </div>
    );
}

import { Download, FileText, X, Clock, CheckCircle2 } from 'lucide-react';
import React, { useState, useEffect, useMemo } from 'react';
import axios from 'axios';

export default function BlobPreviewModal({ attachment, onClose }) {
    const [officeSasUrl, setOfficeSasUrl] = useState(null);
    const [officeSasLoading, setOfficeSasLoading] = useState(false);
    const [downloadInfo, setDownloadInfo] = useState(null);

    const [downloading, setDownloading] = useState(false);

    const handleDownloadClick = async (e) => {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const now = new Date();
        const dateStr = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
        const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
        const fileName = attachment?.file_name || attachment?.name || 'Dokumen';
        const pathBaseName = (attachment?.path || '').split('/').pop() || '';
        const shouldShowDownloadStamp = isUncontrolled
            || fileName.toUpperCase().startsWith('FINAL_')
            || pathBaseName.toUpperCase().startsWith('FINAL_');

        if (shouldShowDownloadStamp) {
            setDownloadInfo({
                date: dateStr,
                time: timeStr,
                fileName: fileName
            });
        } else {
            setDownloadInfo(null);
        }

        if (!downloadUrl) return;

        try {
            setDownloading(true);
            const response = await axios.get(downloadUrl, {
                responseType: 'blob',
            });
            const blobUrl = window.URL.createObjectURL(new Blob([response.data]));
            const link = window.document.createElement('a');
            link.href = blobUrl;
            link.setAttribute('download', fileName);
            window.document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(blobUrl);
        } catch (err) {
            console.error('Download error:', err);
            alert('Gagal mengunduh berkas. Silakan periksa koneksi atau coba lagi.');
        } finally {
            setDownloading(false);
        }
    };

    const isActivity        = attachment?.type === 'activity';
    const isJsa             = attachment?.type === 'jsa';
    const isJsaActivity     = attachment?.type === 'jsa_activity';
    const isPtw             = attachment?.type === 'ptw';
    const isUncontrolled    = attachment?.type === 'uncontrolled';
    const isFlRisk          = attachment?.type === 'fl_risk';
    const isFlActivity      = attachment?.type === 'fl_activity';
    const isCsmsChecklist   = attachment?.type === 'csms_checklist';
    const isCsmsPjoFile     = attachment?.type === 'csms_pjo_file';
    const isCsmsMemoKttFile = attachment?.type === 'csms_memo_ktt_file';
    const isCsmsLetterFile  = attachment?.type === 'csms_letter_file';
    const isKoIssue         = attachment?.type === 'ko_issue';
    const isKoProposal      = attachment?.type === 'ko_proposal' || attachment?.type === 'ko_attachment';
    const isPicaFile        = attachment?.type === 'pica_file' || attachment?.type === 'pica';
    const isPicaActivity    = attachment?.type === 'pica_activity';

    const timestamp = useMemo(() => {
        return attachment?.updated_at ? new Date(attachment.updated_at).getTime() : Date.now();
    }, [attachment?.id, attachment?.path, attachment?.updated_at]);
    const params = [];
    if (isActivity)        params.push('type=activity');
    else if (isJsa)        params.push('type=jsa');
    else if (isJsaActivity) params.push('type=jsa_activity');
    else if (isPtw)        params.push('type=ptw');
    else if (isUncontrolled) params.push('type=uncontrolled');

    if (attachment?.path) {
        params.push(`path=${encodeURIComponent(attachment.path)}`);
    }
    params.push(`_t=${timestamp}`);

    const queryString  = `?${params.join('&')}`;
    const attachmentId = attachment?.id || 'none';

    const appendCacheBuster = (url) => {
        if (!url) return url;
        if (url.includes('_t=')) return url;
        return url.includes('?') ? `${url}&_t=${timestamp}` : `${url}?_t=${timestamp}`;
    };

    const rawPreviewUrl = attachment?.previewUrl || attachment?.preview_url || (
        isFlRisk
            ? `/api/field-leadership/risk-files/${attachmentId}/preview`
            : isFlActivity
                ? `/api/field-leadership/activity-files/${attachmentId}/preview`
                : isPicaFile
                    ? `/api/pica/files/${attachmentId}/stream`
                    : isPicaActivity
                        ? `/api/pica/activity-files/${attachmentId}/stream`
                        : isCsmsChecklist
                            ? `/api/csms/checklist-attachments/${attachmentId}/preview`
                            : isCsmsPjoFile
                                ? `/api/csms/pjo-files/${attachmentId}/preview`
                                : isCsmsMemoKttFile
                                    ? `/api/csms/memo-ktt-files/${attachmentId}/preview`
                                    : isCsmsLetterFile
                                        ? `/api/csms/letter-files/${attachmentId}/preview`
                                        : isKoIssue
                                            ? `/api/ko/issue-attachments/${attachmentId}/preview`
                                            : isKoProposal
                                                ? `/api/ko/proposal-attachments/preview${queryString}`
                                                : `/api/document-system/attachments/${attachmentId}/preview${queryString}`
    );
    const previewUrl = appendCacheBuster(rawPreviewUrl);

    const rawDownloadUrl = attachment?.downloadUrl || attachment?.download_url || (
        isFlRisk
            ? `/api/field-leadership/risk-files/${attachmentId}/download`
            : isFlActivity
                ? `/api/field-leadership/activity-files/${attachmentId}/download`
                : isPicaFile
                    ? `/api/pica/files/${attachmentId}/download`
                    : isPicaActivity
                        ? `/api/pica/activity-files/${attachmentId}/download`
                        : isCsmsChecklist
                            ? `/api/csms/checklist-attachments/${attachmentId}/download`
                            : isCsmsPjoFile
                                ? `/api/csms/pjo-files/${attachmentId}/download`
                                : isCsmsMemoKttFile
                                    ? `/api/csms/memo-ktt-files/${attachmentId}/download`
                                    : isCsmsLetterFile
                                        ? `/api/csms/letter-files/${attachmentId}/download`
                                        : isKoIssue
                                            ? `/api/ko/issue-attachments/${attachmentId}/download`
                                            : isKoProposal
                                                ? `/api/ko/proposal-attachments/download${queryString}`
                                                : `/api/document-system/attachments/${attachmentId}/download${queryString}`
    );
    const downloadUrl = appendCacheBuster(rawDownloadUrl);

    const sasUrl = isFlRisk
        ? `/api/field-leadership/risk-files/${attachmentId}/sas-url`
        : isFlActivity
            ? `/api/field-leadership/activity-files/${attachmentId}/sas-url`
            : isPicaFile
                ? `/api/pica/files/${attachmentId}/preview`
                : isPicaActivity
                    ? `/api/pica/activity-files/${attachmentId}/preview`
                    : (isCsmsChecklist || isCsmsPjoFile || isCsmsMemoKttFile || isCsmsLetterFile || isKoIssue || isKoProposal)
                        ? null
                        : `/api/document-system/attachments/${attachmentId}/sas-url${queryString}`;

    const fileExtension = (() => {
        let raw = (
            attachment?.file_type ||
            (attachment?.file_name ? attachment.file_name.split('.').pop() : '') ||
            (attachment?.name      ? attachment.name.split('.').pop()      : '') ||
            (attachment?.file_path ? attachment.file_path.split('.').pop() : '') ||
            (attachment?.path      ? attachment.path.split('.').pop()      : '') ||
            ''
        ).toLowerCase().trim();

        if (raw.includes('/')) raw = raw.split('/').pop();
        if (raw.includes('.')) raw = raw.split('.').pop();
        return raw;
    })();

    const isImage  = ['png', 'jpg', 'jpeg', 'gif', 'webp'].includes(fileExtension);
    const isPdf    = fileExtension === 'pdf';
    const isOffice = ['docx', 'doc', 'xlsx', 'xls', 'pptx', 'ppt'].includes(fileExtension);

    const isLocalUrl = officeSasUrl ? (
        officeSasUrl.includes('localhost') ||
        officeSasUrl.includes('127.0.0.1') ||
        officeSasUrl.includes('.test') ||
        officeSasUrl.includes('.local')
    ) : false;

    // Fetch SAS URL fresh setiap kali modal dibuka untuk Office files.
    // SAS URL tidak disimpan permanen di DB karena akan expired.
    // blob_url di attachment adalah bare blobUri — kita fetch SAS fresh via /sas-url.
    useEffect(() => {
        if (!attachment || !isOffice) return;
        setOfficeSasLoading(true);
        setOfficeSasUrl(null);

        if (!sasUrl) {
            setOfficeSasLoading(false);
            return;
        }

        axios.get(sasUrl)
            .then(res => {
                const url = res.data?.result?.url ?? res.data?.url ?? null;
                setOfficeSasUrl(url);
            })
            .catch(() => setOfficeSasUrl(null))
            .finally(() => setOfficeSasLoading(false));
    }, [attachment?.id, attachment?.path, isOffice]);

    if (!attachment) return null;

    return (
        <div style={{
            position: 'fixed',
            inset: 0,
            backgroundColor: 'rgba(15, 23, 42, 0.7)',
            backdropFilter: 'blur(5px)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            zIndex: 9999,
            padding: '12px'
        }}>
            <div style={{
                backgroundColor: 'var(--card-bg)',
                borderRadius: '16px',
                width: '96vw',
                maxWidth: '1440px',
                height: '94vh',
                maxHeight: '94vh',
                display: 'flex',
                flexDirection: 'column',
                boxShadow: '0 25px 50px -12px rgba(0, 0, 0, 0.25)',
                overflow: 'hidden'
            }}>
                {/* Header */}
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    padding: '14px 20px',
                    borderBottom: '1px solid #f1f5f9'
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                        <FileText size={18} style={{ color: 'var(--primary)' }} />
                        <div>
                            <h3 style={{ fontSize: '14px', fontWeight: 700, color: '#1e293b', margin: 0 }}>
                                Preview Dokumen / Lampiran
                            </h3>
                            <p style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: '2px 0 0 0' }}>
                                {attachment.file_name || 'Unnamed File'}
                            </p>
                        </div>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        {downloadInfo && (
                            <div style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                backgroundColor: '#f0fdf4',
                                border: '1px solid #bbf7d0',
                                color: '#15803d',
                                borderRadius: '100px',
                                padding: '4px 12px',
                                fontSize: '11px',
                                fontWeight: 600
                            }}>
                                <CheckCircle2 size={13} />
                                <span>Diunduh: {downloadInfo.date}, pukul {downloadInfo.time}</span>
                            </div>
                        )}
                        <button
                            onClick={onClose}
                            style={{
                                border: 'none',
                                background: 'transparent',
                                cursor: 'pointer',
                                color: 'var(--text-secondary)',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                padding: '6px',
                                borderRadius: '50%',
                                transition: 'background-color 0.2s'
                            }}
                            onMouseEnter={(e) => e.currentTarget.style.backgroundColor = '#f1f5f9'}
                            onMouseLeave={(e) => e.currentTarget.style.backgroundColor = 'transparent'}
                        >
                            <X size={18} />
                        </button>
                    </div>
                </div>

                {/* Content Area */}
                <div style={{
                    flex: 1,
                    backgroundColor: '#f8fafc',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    height: 'calc(94vh - 130px)',
                    maxHeight: 'calc(94vh - 130px)',
                    overflow: 'auto',
                    padding: '8px'
                }}>
                    {isPdf ? (
                        <iframe
                            src={previewUrl}
                            title="PDF Preview"
                            style={{
                                width: '100%',
                                height: '100%',
                                minHeight: 'calc(94vh - 150px)',
                                border: 'none',
                                borderRadius: '8px'
                            }}
                        />
                    ) : isImage ? (
                        <img
                            src={previewUrl}
                            alt={attachment.file_name}
                            style={{
                                maxWidth: '100%',
                                maxHeight: 'calc(94vh - 150px)',
                                objectFit: 'contain',
                                borderRadius: '8px',
                                boxShadow: '0 4px 6px -1px rgba(0, 0, 0, 0.1)'
                            }}
                        />
                    ) : isOffice ? (
                        officeSasLoading ? (
                            <div style={{ textAlign: 'center', padding: '40px', color: 'var(--text-secondary)', fontSize: '12px' }}>
                                <FileText size={32} style={{ color: 'var(--text-secondary)', marginBottom: '12px' }} />
                                <p>Memuat preview...</p>
                            </div>
                        ) : officeSasUrl && !isLocalUrl ? (
                            <iframe
                                src={`https://view.officeapps.live.com/op/embed.aspx?src=${encodeURIComponent(officeSasUrl)}`}
                                title="Office Document Preview"
                                style={{
                                    width: '100%',
                                    height: '100%',
                                    minHeight: 'calc(94vh - 150px)',
                                    border: 'none',
                                    borderRadius: '8px'
                                }}
                            />
                        ) : (
                            <div style={{ textAlign: 'center', padding: '40px' }}>
                                <FileText size={48} style={{ color: 'var(--text-secondary)', marginBottom: '16px' }} />
                                <p style={{ fontSize: '13px', fontWeight: 600, color: '#334155', margin: '0 0 8px 0' }}>
                                    Pratinjau Dokumen Office ({fileExtension.toUpperCase()})
                                </p>
                                <p style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: '0 0 20px 0', maxWidth: '420px', lineHeight: '1.5' }}>
                                    {isLocalUrl 
                                        ? 'Pratinjau online Office memerlukan URL server publik. Silakan unduh berkas untuk membukanya di aplikasi lokal.'
                                        : 'Tidak dapat memuat URL pratinjau. Silakan unduh berkas untuk membukanya.'}
                                </p>
                                <button
                                    type="button"
                                    onClick={handleDownloadClick}
                                    disabled={downloading}
                                    style={{
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        gap: '8px',
                                        backgroundColor: 'var(--primary)',
                                        color: '#fff',
                                        border: 'none',
                                        padding: '10px 20px',
                                        borderRadius: '8px',
                                        fontSize: '12px',
                                        fontWeight: 700,
                                        cursor: downloading ? 'wait' : 'pointer',
                                        opacity: downloading ? 0.7 : 1,
                                    }}
                                >
                                    <Download size={14} className={downloading ? 'animate-bounce' : ''} /> {downloading ? 'Mengunduh...' : 'Download File'}
                                </button>
                            </div>
                        )
                    ) : (
                        <div style={{ textAlign: 'center', padding: '40px' }}>
                            <FileText size={48} style={{ color: 'var(--text-secondary)', marginBottom: '16px' }} />
                            <p style={{ fontSize: '13px', fontWeight: 600, color: '#334155', margin: '0 0 8px 0' }}>
                                Pratinjau Tidak Tersedia
                            </p>
                            <p style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: '0 0 20px 0' }}>
                                Format file ({attachment.file_type || fileExtension || 'unknown'}) tidak mendukung pratinjau langsung. Silakan download untuk membukanya.
                            </p>
                            <button
                                type="button"
                                onClick={handleDownloadClick}
                                disabled={downloading}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '8px',
                                    backgroundColor: 'var(--primary)',
                                    color: '#fff',
                                    border: 'none',
                                    padding: '10px 20px',
                                    borderRadius: '8px',
                                    fontSize: '12px',
                                    fontWeight: 700,
                                    cursor: downloading ? 'wait' : 'pointer',
                                    opacity: downloading ? 0.7 : 1,
                                }}
                            >
                                <Download size={14} className={downloading ? 'animate-bounce' : ''} /> {downloading ? 'Mengunduh...' : 'Download File'}
                            </button>
                        </div>
                    )}
                </div>

                {/* Footer (Actions) */}
                {(isPdf || isImage || isOffice) && (
                    <div style={{
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        padding: '12px 20px',
                        borderTop: '1px solid #f1f5f9',
                        backgroundColor: 'var(--card-bg)'
                    }}>
                        <div>
                            {downloadInfo ? (
                                <span style={{ fontSize: '11px', color: '#16a34a', fontWeight: 600, display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
                                    <Clock size={12} />
                                    Diunduh pada {downloadInfo.date}, pukul {downloadInfo.time}
                                </span>
                            ) : (
                                <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>
                                    Klik tombol download untuk mengunduh salinan berkas ini.
                                </span>
                            )}
                        </div>
                        <button
                            type="button"
                            onClick={handleDownloadClick}
                            disabled={downloading}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '8px',
                                backgroundColor: 'var(--primary)',
                                color: '#fff',
                                border: 'none',
                                padding: '8px 16px',
                                borderRadius: '8px',
                                fontSize: '11px',
                                fontWeight: 700,
                                cursor: downloading ? 'wait' : 'pointer',
                                opacity: downloading ? 0.7 : 1,
                            }}
                        >
                            <Download size={14} className={downloading ? 'animate-bounce' : ''} /> {downloading ? 'Mengunduh...' : 'Download File'}
                        </button>
                    </div>
                )}
            </div>
        </div>
    );
}

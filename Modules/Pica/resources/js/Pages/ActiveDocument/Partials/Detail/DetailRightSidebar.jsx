import React, { useState } from 'react';
import {
    AlertTriangle,
    CheckCircle,
    CheckCircle2,
    Clock,
    FileText,
    History,
    Paperclip,
    RotateCcw,
    Send,
    ShieldCheck,
    UserCheck,
    X,
} from 'lucide-react';

const card = {
    backgroundColor: 'var(--card-bg)',
    border: '1px solid var(--border-color)',
    borderRadius: '12px',
    padding: '16px',
    boxShadow: 'var(--shadow-sm)',
};

const sectionTitle = {
    fontSize: '11px',
    fontWeight: 700,
    color: 'var(--text-secondary)',
    borderBottom: '1px solid var(--border-color)',
    paddingBottom: '8px',
    marginBottom: '12px',
    textTransform: 'uppercase',
    letterSpacing: '0.5px',
};

const btnBase = (bg, color = '#fff', border = 'none') => ({
    display: 'inline-flex',
    alignItems: 'center',
    justifyContent: 'center',
    gap: '6px',
    padding: '9px 14px',
    backgroundColor: bg,
    color,
    border,
    borderRadius: '6px',
    fontSize: '11px',
    fontWeight: 700,
    cursor: 'pointer',
    width: '100%',
    transition: 'all 0.15s ease',
});

const STATUS_STEPS = [
    { key: 'Draft',         label: 'Draft' },
    { key: 'On Review PJA', label: 'Review PJA' },
    { key: 'On Review CRS', label: 'Verifikasi CRS' },
    { key: 'Open',          label: 'Approved / Open' },
    { key: 'Closed',        label: 'Closed' },
];

const FL_STATUS_STEPS = [
    { key: 'Draft',         label: 'Diajukan di FL' },
    { key: 'On Review PJA', label: 'Review PJA (FL)' },
    { key: 'Open',          label: 'Tindakan Perbaikan' },
    { key: 'On Review CRS', label: 'Verifikasi OHS Ops' },
    { key: 'Closed',        label: 'Closed (Selesai)' },
];

function formatDt(dt) {
    if (!dt) return null;
    return new Date(dt).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function findActivity(activities, keywords) {
    const list = [...(activities ?? [])].reverse();
    return list.find(a => keywords.some(k => (a.description ?? '').toLowerCase().includes(k))) ?? null;
}

function ApprovalTimeline({ doc }) {
    if (!doc) return null;

    const isFromFl = doc.source === 'Field Leadership';
    const steps = isFromFl ? FL_STATUS_STEPS : STATUS_STEPS;

    const isReturn = doc.requested === 'Return Document' && (doc.status === 'Open' || doc.status === 'Overdue');
    let currentIdx = steps.findIndex(s => s.key === doc.status);
    if (doc.status === 'Overdue') {
        currentIdx = steps.findIndex(s => s.key === 'Open');
    }

    const lastRejection = isReturn
        ? [...(doc.activities ?? [])].reverse().find(a => (a.description || '').toLowerCase().includes('rejected by'))
        : null;

    const getStepDetails = (stepKey) => {
        const acts = doc.activities ?? [];

        switch (stepKey) {
            case 'Draft':
                return {
                    user: doc.created_by?.name || doc.createdBy?.name || doc.creator_name || doc.auditor_name || doc.auditor || null,
                    time: formatDt(doc.created_at),
                };

            case 'On Review PJA': {
                const a = findActivity(acts, ['submit', 'new request', 'diajukan']);
                const rej = findActivity(acts, ['rejected by pja']);
                const app = findActivity(acts, ['approved by pja', 'disetujui pja', 'diterbitkan otomatis']);
                const user = app?.user?.name || rej?.user?.name || a?.user?.name || (isFromFl && doc.pja?.user?.name ? doc.pja.user.name : null);
                const time = formatDt(app?.created_at || rej?.created_at || a?.created_at || (isFromFl ? doc.created_at : null));
                const pjaName = doc.pja?.user?.name;
                const note = rej ? rej.description.replace(/^Rejected by PJA \(Return Document\):\s*/i, '') : null;
                return {
                    user,
                    pjaName,
                    time,
                    note: note ? `Ditolak: ${note}` : null,
                };
            }

            case 'On Review CRS': {
                const rejCrs = findActivity(acts, ['rejected by crs']);
                const appCrs = findActivity(acts, ['diverifikasi & closed', 'approved by crs']);
                const user = appCrs?.user?.name || rejCrs?.user?.name || null;
                const time = formatDt(appCrs?.created_at || rejCrs?.created_at);
                const note = rejCrs ? rejCrs.description.replace(/^Rejected by CRS \(Return Document\):\s*/i, '') : null;
                return {
                    user,
                    time,
                    info: (!user && (doc.status === 'On Review CRS' || doc.status === 'Pending Verifikasi')) ? 'Menunggu Verifikasi OHS Ops' : null,
                    note: note ? `Ditolak: ${note}` : null,
                };
            }

            case 'Open': {
                const submitCorr = findActivity(acts, ['tindakan perbaikan dan bukti lampiran diajukan']);
                const a = findActivity(acts, ['approved by crs', 'approved', 'diterbitkan otomatis']);
                const user = submitCorr?.user?.name || (isFromFl && doc.pja?.user?.name ? doc.pja.user.name : (a?.user?.name || null));
                const time = formatDt(submitCorr?.created_at || (submitCorr ? null : a?.created_at));
                return {
                    user,
                    time,
                    info: (isFromFl && (doc.status === 'Open' || doc.status === 'Overdue') && !submitCorr) ? 'Menunggu tindakan perbaikan & bukti' : null,
                };
            }

            case 'Closed': {
                if (doc.status !== 'Closed') {
                    return null;
                }
                const a = findActivity(acts, ['diverifikasi & closed', 'closed', 'selesai']);
                return {
                    user: a?.user?.name || null,
                    time: formatDt(doc.settlement_date ?? a?.created_at),
                };
            }

            default:
                return null;
        }
    };

    return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 0 }}>
            {isReturn && (
                <div style={{
                    fontSize: '11px',
                    fontWeight: 700,
                    color: '#dc2626',
                    padding: '8px 10px',
                    backgroundColor: '#fef2f2',
                    border: '1px solid #fecaca',
                    borderRadius: '6px',
                    marginBottom: '12px',
                }}>
                    <div style={{ fontWeight: 800 }}>
                        ✗ Dikembalikan ({doc.rejected_by_stage === 'pja' ? 'Review PJA' : 'Verifikasi CRS'})
                    </div>
                    {lastRejection && (
                        <div style={{ marginTop: '4px', fontSize: '10.5px', color: '#7f1d1d', fontWeight: 500 }}>
                            <strong>Alasan:</strong> {lastRejection.description.replace(/^Rejected by (PJA|CRS) \(Return Document\):\s*/i, '')}
                        </div>
                    )}
                </div>
            )}

            {steps.map((step, idx) => {
                const done    = currentIdx === -1 ? false : idx < currentIdx;
                const active  = idx === currentIdx;
                const isReached = done || active;
                const rawDetails = getStepDetails(step.key);
                const details = isReached 
                    ? rawDetails 
                    : (rawDetails ? { pjaName: rawDetails.pjaName, info: rawDetails.info } : null);

                return (
                    <div key={step.key} style={{ display: 'flex', gap: '10px', alignItems: 'flex-start' }}>
                        <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', flexShrink: 0 }}>
                            <div style={{
                                width: '20px',
                                height: '20px',
                                borderRadius: '50%',
                                zIndex: 1,
                                backgroundColor: done ? 'var(--success)' : active ? 'var(--primary)' : '#e2e8f0',
                                border: `2px solid ${done ? 'var(--success)' : active ? 'var(--primary)' : '#e2e8f0'}`,
                                display: 'flex',
                                alignItems: 'center',
                                justifySelf: 'center',
                                justifyContent: 'center',
                            }}>
                                {done && <CheckCircle size={11} color="#fff" />}
                                {active && <div style={{ width: '8px', height: '8px', borderRadius: '50%', backgroundColor: '#fff' }} />}
                            </div>
                            {idx < steps.length - 1 && (
                                <div style={{
                                    width: '2px',
                                    height: '36px',
                                    backgroundColor: done ? 'var(--success)' : '#e2e8f0',
                                }} />
                            )}
                        </div>

                        <div style={{ paddingTop: '2px', paddingBottom: '14px' }}>
                            <div style={{
                                fontSize: '11px',
                                fontWeight: active ? 700 : 600,
                                color: done ? 'var(--success)' : active ? 'var(--primary)' : 'var(--text-muted)',
                            }}>
                                {step.label}
                            </div>
                            {details && (details.user || details.time || details.note || details.pjaName || details.info) && (
                                <div style={{
                                    fontSize: '9px',
                                    color: 'var(--text-muted)',
                                    marginTop: '2px',
                                    display: 'flex',
                                    flexDirection: 'column',
                                    gap: '1px',
                                }}>
                                    {details.user && <span style={{ fontWeight: 600, color: 'var(--text-primary)' }}>By: {details.user}</span>}
                                    {details.pjaName && <span>Assigned PJA: {details.pjaName}</span>}
                                    {details.info && <span style={{ color: 'var(--text-secondary)' }}>{details.info}</span>}
                                    {details.note && <span style={{ fontStyle: 'italic', color: '#b91c1c' }}>{details.note}</span>}
                                    {details.time && <span>{details.time}</span>}
                                </div>
                            )}
                        </div>
                    </div>
                );
            })}
        </div>
    );
}

export default function DetailRightSidebar({
    doc,
    onOpenModal,
    actionLoading = false,
    onPreviewFile,
}) {
    if (!doc) return null;

    const activities = doc.activities ?? [];
    const isReturn = doc.requested === 'Return Document';
    const hasCorrective = Boolean(doc.corrective_action && doc.corrective_action.trim());
    const canReviewPja = Boolean(doc.can_review_pja);
    const canReviewCrs = Boolean(doc.can_review_crs);
    const canSubmitCorrective = Boolean(doc.can_submit_corrective);
    const canClose = Boolean(doc.can_close);
    const canSubmit = Boolean(doc.is_creator) || Boolean(doc.can_edit);

    return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>

            {/* CARD 1: ALUR PERSETUJUAN */}
            <div style={card}>
                <h4 style={sectionTitle}>Alur Persetujuan</h4>

                {/* Timeline Stepper */}
                <ApprovalTimeline doc={doc} />

                {/* Action Buttons Section */}
                <div style={{
                    borderTop: '1px solid var(--border-color)',
                    paddingTop: '14px',
                    marginTop: '8px',
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '8px',
                }}>
                    {doc.status === 'Draft' && (
                        canSubmit ? (
                            <button
                                type="button"
                                onClick={() => onOpenModal({
                                    action: 'submit',
                                    title: 'Ajukan Review PICA',
                                    message: 'Dokumen akan diajukan ke Penanggung Jawab Area (PJA) untuk tahap review awal.',
                                    requireNote: false,
                                    notePlaceholder: 'Catatan pengajuan (opsional)...',
                                    confirmLabel: 'Submit for Review',
                                    confirmBg: 'var(--primary)',
                                })}
                                disabled={Boolean(actionLoading)}
                                style={{ ...btnBase('var(--primary)'), opacity: actionLoading ? 0.7 : 1 }}
                            >
                                <Send size={12} /> Submit for Review
                            </button>
                        ) : (
                            <div style={{ fontSize: '11px', color: 'var(--text-muted)', textAlign: 'center', padding: '6px', backgroundColor: '#f8fafc', borderRadius: '6px' }}>
                                Dokumen draft hanya dapat diajukan oleh pembuat dokumen atau Admin.
                            </div>
                        )
                    )}

                    {doc.status === 'On Review PJA' && (
                        <>
                            {canReviewPja ? (
                                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                                    <button
                                        type="button"
                                        onClick={() => onOpenModal({
                                            action: 'approve_pja',
                                            title: 'Persetujuan Review PJA',
                                            message: 'Dokumen akan disetujui oleh PJA dan diteruskan ke tim CRS untuk tahap verifikasi lanjutan.',
                                            showRootCauseAndAction: true,
                                            requireNote: false,
                                            notePlaceholder: 'Catatan persetujuan PJA (opsional)...',
                                            confirmLabel: 'Ya, Setujui PJA',
                                            confirmBg: '#15803d',
                                        })}
                                        disabled={Boolean(actionLoading)}
                                        style={{ ...btnBase('#15803d'), opacity: actionLoading ? 0.7 : 1 }}
                                    >
                                        <CheckCircle2 size={12} /> Setujui PJA
                                    </button>

                                    <button
                                        type="button"
                                        onClick={() => onOpenModal({
                                            action: 'reject_pja',
                                            title: 'Tolak Dokumen PICA (Review PJA)',
                                            message: 'Dokumen akan dikembalikan ke Maker dengan status Open (Return Document). Alasan penolakan wajib diisi.',
                                            requireNote: true,
                                            allowFiles: true,
                                            notePlaceholder: 'Tuliskan alasan penolakan dan instruksi perbaikan untuk pembuat...',
                                            confirmLabel: 'Tolak & Kembalikan',
                                            confirmBg: '#dc2626',
                                        })}
                                        disabled={Boolean(actionLoading)}
                                        style={{ ...btnBase('#fff', '#dc2626', '1px solid #dc2626'), opacity: actionLoading ? 0.7 : 1 }}
                                    >
                                        <X size={12} /> Tolak Review PJA
                                    </button>
                                </div>
                            ) : (
                                <div style={{ fontSize: '11px', color: 'var(--text-muted)', textAlign: 'center', padding: '6px', backgroundColor: '#f8fafc', borderRadius: '6px' }}>
                                    Menunggu review oleh PJA yang ditugaskan.
                                </div>
                            )}
                        </>
                    )}

                    {doc.status === 'On Review CRS' && (
                        <>
                            {canReviewCrs ? (
                                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                                    <button
                                        type="button"
                                        onClick={() => onOpenModal({
                                            action: 'close',
                                            title: 'Verifikasi & Selesaikan (Close) Dokumen PICA',
                                            message: 'Pastikan bukti tindakan perbaikan lapangan telah diperiksa dan sesuai standar keselamatan. Dokumen PICA dan temuan Field Leadership akan ditandai Selesai (Closed).',
                                            requireNote: false,
                                            allowFiles: true,
                                            requireFiles: false,
                                            fileLabel: 'Lampiran Tambahan Verifikasi (opsional)',
                                            notePlaceholder: 'Catatan verifikasi penutupan (opsional)...',
                                            confirmLabel: 'Ya, Verifikasi & Close Dokumen',
                                            confirmBg: '#15803d',
                                        })}
                                        disabled={Boolean(actionLoading)}
                                        style={{ ...btnBase('#15803d'), opacity: actionLoading ? 0.7 : 1 }}
                                    >
                                        <ShieldCheck size={12} /> Verifikasi & Close Dokumen
                                    </button>

                                    <button
                                        type="button"
                                        onClick={() => onOpenModal({
                                            action: 'reject_crs',
                                            title: 'Tolak Dokumen PICA (Review CRS)',
                                            message: 'Dokumen akan dikembalikan ke PJA Area untuk dilengkapi bukti/perbaikannya. Alasan penolakan wajib diisi.',
                                            requireNote: true,
                                            allowFiles: true,
                                            notePlaceholder: 'Tuliskan alasan penolakan dan instruksi perbaikan untuk PJA...',
                                            confirmLabel: 'Tolak & Kembalikan ke PJA',
                                            confirmBg: '#dc2626',
                                        })}
                                        disabled={Boolean(actionLoading)}
                                        style={{ ...btnBase('#fff', '#dc2626', '1px solid #dc2626'), opacity: actionLoading ? 0.7 : 1 }}
                                    >
                                        <X size={12} /> Tolak Review CRS
                                    </button>
                                </div>
                            ) : (
                                <div style={{ fontSize: '11px', color: 'var(--text-muted)', textAlign: 'center', padding: '6px', backgroundColor: '#f8fafc', borderRadius: '6px' }}>
                                    Menunggu verifikasi oleh tim OHS / CRS Evaluator.
                                </div>
                            )}
                        </>
                    )}

                    {(doc.status === 'Open' || doc.status === 'Overdue') && isReturn && (
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                            <div style={{
                                padding: '8px 10px',
                                backgroundColor: '#fffbeb',
                                border: '1px solid #fde68a',
                                borderRadius: '6px',
                                fontSize: '11px',
                                color: '#92400e',
                                lineHeight: '1.4',
                            }}>
                                Dokumen dikembalikan. Perbaiki tindakan perbaikan dan unggah ulang lampiran bukti, lalu kirim ulang ke OHS Evaluator.
                            </div>
                            {canSubmitCorrective ? (
                                <button
                                    type="button"
                                    onClick={() => onOpenModal({
                                        action: 'submit_corrective',
                                        title: 'Kirim Ulang Bukti Tindakan Perbaikan',
                                        message: 'Periksa atau perbarui akar masalah dan tindakan perbaikan, lalu unggah bukti pendukung untuk diverifikasi oleh OHS Evaluator.',
                                        showRootCauseAndAction: true,
                                        requireNote: false,
                                        allowFiles: true,
                                        requireFiles: true,
                                        fileLabel: 'Lampiran Bukti Perbaikan Baru (Wajib)',
                                        notePlaceholder: 'Catatan perbaikan ulang...',
                                        confirmLabel: 'Kirim Perbaikan ke Evaluator',
                                        confirmBg: 'var(--primary)',
                                    })}
                                    disabled={Boolean(actionLoading)}
                                    style={{ ...btnBase('var(--primary)'), opacity: actionLoading ? 0.7 : 1 }}
                                >
                                    <Send size={12} /> Kirim Perbaikan ke Evaluator
                                </button>
                            ) : (
                                <div style={{ fontSize: '11px', color: 'var(--text-muted)', textAlign: 'center', padding: '6px', backgroundColor: '#f8fafc', borderRadius: '6px' }}>
                                    Menunggu perbaikan oleh PJA Area atau Pengawas.
                                </div>
                            )}
                        </div>
                    )}

                    {(doc.status === 'Open' || doc.status === 'Overdue') && !isReturn && (
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                            {canSubmitCorrective && (
                                <button
                                    type="button"
                                    onClick={() => onOpenModal({
                                        action: 'submit_corrective',
                                        title: 'Unggah Bukti & Ajukan Verifikasi',
                                        message: 'Lengkapi akar masalah dan tindakan perbaikan (jika belum ada/perlu disesuaikan), serta unggah lampiran bukti (foto/dokumen) pelaksanaan perbaikan di area kerja.',
                                        showRootCauseAndAction: true,
                                        requireNote: false,
                                        allowFiles: true,
                                        requireFiles: true,
                                        fileLabel: 'Lampiran Bukti Tindakan Perbaikan (Wajib minimal 1 file)',
                                        notePlaceholder: 'Uraian atau catatan tindakan perbaikan yang telah dilaksanakan...',
                                        confirmLabel: 'Kirim ke OHS Evaluator',
                                        confirmBg: 'var(--primary)',
                                    })}
                                    disabled={Boolean(actionLoading)}
                                    style={{ ...btnBase('var(--primary)'), opacity: actionLoading ? 0.7 : 1 }}
                                >
                                    <Send size={12} /> Unggah Bukti & Ajukan Verifikasi
                                </button>
                            )}

                            {canClose && (
                                <>
                                    {(() => {
                                        const isPositiveOnly = doc.source === 'Field Leadership' && doc.non_compliance === 'Temuan Positif';
                                        return isPositiveOnly ? (
                                            <button
                                                type="button"
                                                onClick={() => onOpenModal({
                                                    action: 'close',
                                                    title: 'Selesaikan Dokumen PICA (Temuan Positif)',
                                                    message: 'Dokumen PICA akan ditandai selesai dan berstatus Closed.',
                                                    requireNote: false,
                                                    allowFiles: false,
                                                    confirmLabel: 'Ya, Selesaikan Dokumen',
                                                    confirmBg: '#15803d',
                                                })}
                                                disabled={Boolean(actionLoading)}
                                                style={{ ...btnBase('#15803d'), opacity: actionLoading ? 0.7 : 1 }}
                                            >
                                                <CheckCircle2 size={12} /> Selesaikan Dokumen
                                            </button>
                                        ) : null;
                                    })()}
                                </>
                            )}

                            {!canSubmitCorrective && !canClose && (
                                <div style={{ fontSize: '11px', color: 'var(--text-muted)', textAlign: 'center', padding: '6px', backgroundColor: '#f8fafc', borderRadius: '6px' }}>
                                    Menunggu tindakan perbaikan dan unggahan bukti lampiran dari PJA Area atau Pengawas.
                                </div>
                            )}
                        </div>
                    )}

                    {doc.status === 'Closed' && (
                        <div style={{
                            fontSize: '11.5px',
                            color: 'var(--success)',
                            fontWeight: 700,
                            textAlign: 'center',
                            padding: '10px 8px',
                            backgroundColor: 'rgba(34,197,94,0.08)',
                            border: '1px solid rgba(34,197,94,0.2)',
                            borderRadius: '6px',
                        }}>
                            ✓ Dokumen PICA telah ditutup (Closed)
                        </div>
                    )}
                </div>
            </div>

            {/* CARD 2: RIWAYAT AKTIVITAS */}
            <div style={card}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginBottom: '12px' }}>
                    <h4 style={{ ...sectionTitle, borderBottom: 'none', paddingBottom: 0, marginBottom: 0 }}>
                        Riwayat Aktivitas
                    </h4>
                    <span style={{ fontSize: '10px', fontWeight: 800, padding: '2px 8px', borderRadius: '10px', backgroundColor: '#f1f5f9', color: 'var(--text-secondary)' }}>
                        {activities.length}
                    </span>
                </div>

                {!activities.length ? (
                    <div style={{ textAlign: 'center', padding: '16px 0', color: 'var(--text-muted)', fontSize: '11px' }}>
                        Belum ada aktivitas.
                    </div>
                ) : (
                    <div style={{
                        display: 'flex',
                        flexDirection: 'column',
                        gap: '12px',
                        maxHeight: '440px',
                        overflowY: 'auto',
                        paddingRight: '4px',
                    }}>
                        {[...activities].reverse().map(act => {
                            const descLower = (act.description || '').toLowerCase();
                            const isRejected = descLower.includes('rejected by');
                            const isApproved = descLower.includes('approved by');

                            return (
                                <div
                                    key={act.id}
                                    style={{
                                        borderBottom: '1px solid #f1f5f9',
                                        paddingBottom: '10px',
                                        fontSize: '11px',
                                    }}
                                >
                                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '6px', marginBottom: '3px' }}>
                                        <span style={{ fontWeight: 700, color: 'var(--text-primary)', fontSize: '11.5px' }}>
                                            {act.user?.name ?? 'Sistem'}
                                        </span>
                                        {isRejected ? (
                                            <span style={{ fontSize: '9px', fontWeight: 800, padding: '1px 6px', borderRadius: '4px', backgroundColor: '#fee2e2', color: '#b91c1c' }}>
                                                DITOLAK
                                            </span>
                                        ) : isApproved ? (
                                            <span style={{ fontSize: '9px', fontWeight: 800, padding: '1px 6px', borderRadius: '4px', backgroundColor: '#dcfce7', color: '#15803d' }}>
                                                DISETUJUI
                                            </span>
                                        ) : null}
                                    </div>

                                    <div style={{
                                        color: isRejected ? '#991b1b' : 'var(--text-primary)',
                                        lineHeight: '1.45',
                                        wordBreak: 'break-word',
                                        backgroundColor: isRejected ? '#fef2f2' : 'transparent',
                                        padding: isRejected ? '6px 8px' : '0',
                                        borderRadius: isRejected ? '4px' : '0',
                                    }}>
                                        {act.description}
                                    </div>

                                    {/* Lampiran aktivitas bila ada */}
                                    {act.files?.length > 0 && (
                                        <div style={{ display: 'flex', flexDirection: 'column', gap: '4px', marginTop: '6px' }}>
                                            {act.files.map(f => (
                                                <button
                                                    key={f.id}
                                                    type="button"
                                                    onClick={() => onPreviewFile && onPreviewFile(f, 'activity')}
                                                    style={{
                                                        background: 'none',
                                                        border: 'none',
                                                        cursor: 'pointer',
                                                        display: 'inline-flex',
                                                        alignItems: 'center',
                                                        gap: '4px',
                                                        color: 'var(--primary)',
                                                        fontSize: '10px',
                                                        padding: 0,
                                                        textAlign: 'left',
                                                    }}
                                                >
                                                    <Paperclip size={10} />
                                                    <span style={{ textDecoration: 'underline' }}>{f.file?.split('/').pop() ?? f.id}</span>
                                                </button>
                                            ))}
                                        </div>
                                    )}

                                    <div style={{ fontSize: '9.5px', color: 'var(--text-muted)', display: 'flex', alignItems: 'center', gap: '4px', marginTop: '4px' }}>
                                        <Clock size={10} />
                                        <span>{formatDt(act.created_at)}</span>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>
        </div>
    );
}

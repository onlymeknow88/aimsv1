import { AlertTriangle, CheckCircle, Clock, Paperclip, RotateCcw, Send, ShieldCheck, UserCheck, X } from 'lucide-react';
import React, { useEffect, useMemo, useState } from 'react';
import axios from 'axios';

import BlobPreviewModal from '@/Components/BlobPreviewModal';
import ConfirmationModal from '@/Components/ConfirmationModal';
import SearchableSelect from '@/Components/SearchableSelect';
import { canReturn } from '../Hooks/useApproval';

function parseUtcDate(dt) {
    if (!dt) return null;
    if (dt instanceof Date) return dt;
    if (typeof dt !== 'string') return new Date(dt);
    const s = dt.trim();
    if (!s) return null;
    if (!s.endsWith('Z') && !/[+-]\d{2}:?\d{2}$/.test(s)) {
        return new Date(s.replace(' ', 'T') + 'Z');
    }
    return new Date(s);
}

function formatDt(dt) {
    const d = parseUtcDate(dt);
    if (!d || isNaN(d.getTime())) return null;
    const formatted = d.toLocaleString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
    return `${formatted} WIB`;
}

function ApprovalTimeline({ currentStatus, obs, hasRisks = false }) {
    const isSpecial = ['Not Followed Up'].includes(currentStatus);

    // Step On Review CRS hanya muncul bila PJA tidak menyetujui temuan (status On Review CRS/Pending CRS atau ada alasan penolakan/return PJA)
    const hasCrsReview = ['On Review CRS', 'Pending CRS'].includes(currentStatus)
        || Boolean(obs.pja_change_reason)
        || obs.return_origin === 'PJA';

    let steps = [];
    let currentIdx = 0;

    if (!hasRisks) {
        // Alur Observasi Temuan Murni Positif (Tanpa Risiko):
        // Maker Diajukan -> Review PJA -> Closed (Case Closed)
        // (Tidak melalui Evaluator OHS Ops)
        steps = [
            { key: 'Open',          label: 'Diajukan Maker' },
            { key: 'On Review PJA', label: 'Review PJA' },
            { key: 'Closed',        label: 'Closed (Case Closed)' },
        ];

        if (currentStatus === 'Closed') {
            currentIdx = 2;
        } else if (currentStatus === 'On Review PJA') {
            currentIdx = 1;
        } else {
            currentIdx = 0;
        }
    } else {
        // Alur Observasi Temuan Berisiko (Terdapat Risiko KTA/TTA):
        // Maker Diajukan -> Review PJA -> [On Review CRS bila salah area] -> Tindak Lanjut PICA -> Verifikasi Evaluator -> Closed
        steps = [
            { key: 'Open',               label: 'Diajukan Maker' },
            { key: 'On Review PJA',      label: 'Review PJA' },
            ...(hasCrsReview ? [{ key: 'On Review CRS', label: 'On Review CRS' }] : []),
            { key: 'Pica',               label: 'Tindak Lanjut PICA' },
            { key: 'Pending Verifikasi', label: 'Verifikasi Evaluator' },
            { key: 'Closed',             label: 'Closed' },
        ];

        if (currentStatus === 'Closed') {
            currentIdx = steps.findIndex(s => s.key === 'Closed');
        } else if (currentStatus === 'Pending Verifikasi') {
            currentIdx = steps.findIndex(s => s.key === 'Pending Verifikasi');
        } else if (currentStatus === 'On Review CRS' || currentStatus === 'Pending CRS') {
            currentIdx = steps.findIndex(s => s.key === 'On Review CRS');
        } else if (currentStatus === 'On Review PJA') {
            currentIdx = steps.findIndex(s => s.key === 'On Review PJA');
        } else if (currentStatus === 'Open') {
            currentIdx = obs.pja_reviewed_at 
                ? steps.findIndex(s => s.key === 'Pica') 
                : 0;
        } else {
            currentIdx = 0;
        }
        if (currentIdx === -1) currentIdx = 0;
    }

    const getStepDetails = (stepKey) => {
        switch (stepKey) {
            case 'Open':
                return {
                    user: obs.created_by_name || '—',
                    time: formatDt(obs.submitted_at || obs.created_at),
                };
            case 'On Review PJA':
                return {
                    user: obs.pja_name || '—',
                    time: formatDt(obs.pja_reviewed_at),
                };
            case 'On Review CRS':
                if (currentStatus === 'On Review CRS' || currentStatus === 'Pending CRS') {
                    return {
                        user: 'Evaluator OHS Ops',
                        note: obs.pja_change_reason ? `Alasan PJA: ${obs.pja_change_reason}` : null,
                        time: formatDt(obs.pja_reviewed_at || obs.updated_at),
                    };
                }
                if (obs.pja_change_reason) {
                    return {
                        user: 'Evaluator OHS Ops',
                        note: `Alasan PJA: ${obs.pja_change_reason}`,
                        time: formatDt(obs.pja_reviewed_at),
                    };
                }
                if (obs.crs_approved_at && !obs.pja_reviewed_at) {
                    return {
                        user: 'Evaluator OHS Ops',
                        time: formatDt(obs.crs_approved_at),
                    };
                }
                return null;
            case 'Pica':
                if (currentStatus === 'Open' && obs.pja_reviewed_at) {
                    return {
                        note: 'Pelaksanaan tindakan perbaikan di modul PICA',
                    };
                }
                return {
                    note: 'Tindakan perbaikan selesai di PICA',
                };
            case 'Pending Verifikasi':
                if (currentStatus === 'Pending Verifikasi') {
                    return {
                        user: 'Evaluator OHS Ops',
                        note: 'Menunggu Verifikasi Evaluator',
                        time: null,
                    };
                }
                if (obs.crs_approved_at) {
                    return {
                        user: 'Evaluator OHS Ops',
                        time: formatDt(obs.crs_approved_at),
                    };
                }
                return null;
            case 'Closed':
                return {
                    user: !hasRisks 
                        ? (obs.pja_name || 'PJA') 
                        : (obs.crs_approved_at ? 'Evaluator OHS Ops' : 'System'),
                    time: formatDt(obs.closed_at),
                };
            default:
                return null;
        }
    };

    return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 0 }}>
            {obs.return_origin && (
                <div style={{ fontSize: '11px', fontWeight: 700, color: '#b45309', padding: '6px 10px', backgroundColor: '#fffbeb', border: '1px solid #fef3c7', borderRadius: '6px', marginBottom: '10px' }}>
                    ↩ Dikembalikan oleh {obs.return_origin} ke {obs.return_target === 'maker' ? 'Pembuat (Maker)' : 'PJA'}
                </div>
            )}
            {isSpecial && (
                <div style={{ fontSize: '11px', fontWeight: 700, color: '#dc2626', padding: '6px 10px', backgroundColor: '#fef2f2', borderRadius: '6px', marginBottom: '8px' }}>
                    ✗ Tidak Ditindaklanjuti
                </div>
            )}
            {steps.map((step, idx) => {
                const done    = idx < currentIdx;
                const active  = idx === currentIdx;
                const details = (done || active) ? getStepDetails(step.key) : null;

                return (
                    <div key={step.key} style={{ display: 'flex', gap: '10px', alignItems: 'flex-start' }}>
                        <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', flexShrink: 0 }}>
                            <div style={{
                                width: '20px', height: '20px', borderRadius: '50%', zIndex: 1,
                                backgroundColor: done ? 'var(--success)' : active ? 'var(--primary)' : '#e2e8f0',
                                border: `2px solid ${done ? 'var(--success)' : active ? 'var(--primary)' : '#e2e8f0'}`,
                                display: 'flex', alignItems: 'center', justifyContent: 'center',
                            }}>
                                {done && <CheckCircle size={11} color="#fff" />}
                                {active && <div style={{ width: '8px', height: '8px', borderRadius: '50%', backgroundColor: '#fff' }} />}
                            </div>
                            {idx < steps.length - 1 && (
                                <div style={{ width: '2px', height: '36px', backgroundColor: done ? 'var(--success)' : '#e2e8f0' }} />
                            )}
                        </div>
                        <div style={{ paddingTop: '2px', paddingBottom: '14px' }}>
                            <div style={{ fontSize: '11px', fontWeight: active ? 700 : 600, color: done ? 'var(--success)' : active ? 'var(--primary)' : 'var(--text-muted)' }}>
                                {step.label}
                            </div>
                            {details && (details.user || details.time || details.note) && (
                                <div style={{ fontSize: '9px', color: 'var(--text-muted)', marginTop: '2px', display: 'flex', flexDirection: 'column', gap: '1px' }}>
                                    {details.user && <span style={{ fontWeight: 600, color: 'var(--text-primary)' }}>By: {details.user}</span>}
                                    {details.note && <span style={{ fontStyle: 'italic', color: '#b45309' }}>{details.note}</span>}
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

const btnBase = (bg, color = '#fff', border = 'none') => ({
    display: 'inline-flex', alignItems: 'center', justifyContent: 'center', gap: '6px',
    padding: '9px 14px', backgroundColor: bg, color, border,
    borderRadius: '6px', fontSize: '11px', fontWeight: 700, cursor: 'pointer', width: '100%',
});

export default function DetailRightSidebar({
    obs,
    activities,
    approval,
    risks = [],
    canPjaReview = false,
    isPja = false,
    isCrs = false,
    canApproval = false,
    isCreator = false,
    canEdit = false,
    onScrollToRisks,
}) {
    const [returnComment,   setReturnComment]   = useState('');
    const [returnTarget,    setReturnTarget]    = useState('pja');
    const [returnFiles,     setReturnFiles]     = useState([]);
    const [showReturnModal, setShowReturnModal] = useState(false);
    const [previewFile,     setPreviewFile]     = useState(null);
    // PJA Review
    const [showApproveModal, setShowApproveModal] = useState(false);
    const [showRejectModal,  setShowRejectModal]  = useState(false);
    const [rejectComment,    setRejectComment]    = useState('');
    const [pjaAreaSuitable,  setPjaAreaSuitable]  = useState(true);
    const [pjaReason,        setPjaReason]        = useState('');
    const [riskDueDates,     setRiskDueDates]     = useState({});
    const [dueDatesError,    setDueDatesError]    = useState('');
    const [showDueDatesMissingModal, setShowDueDatesMissingModal] = useState(false);
    const [missingDueDatesCount, setMissingDueDatesCount] = useState(0);

    useEffect(() => {
        if (risks && risks.length > 0) {
            const initial = {};
            risks.forEach(r => {
                initial[r.id] = r.due_date ? String(r.due_date).split('T')[0] : '';
            });
            setRiskDueDates(initial);
        }
    }, [risks]);
    // CRS Action
    const [crsAction, setCrsAction] = useState('approve');
    const [crsReason, setCrsReason] = useState('');
    // Evaluator OHS Ops Verify
    const [crsVerifyAction, setCrsVerifyAction] = useState('approve');
    const [crsVerifyReason, setCrsVerifyReason] = useState('');
    const [selectedPjaNew,   setSelectedPjaNew]   = useState('');
    const [pjaOptions,       setPjaOptions]       = useState([]);
    const [loadingPja,       setLoadingPja]       = useState(false);

    const hasRisks = (Array.isArray(risks) && risks.length > 0) || Number(obs.risks_count || 0) > 0 || obs.type === 'Hazard Report';

    useEffect(() => {
        if (approval.crsVerifyModal) {
            const areaNotSuitable = obs.is_area_suitable === false || obs.is_area_suitable === 0 || obs.is_area_suitable === '0';
            if (areaNotSuitable) {
                setCrsVerifyAction('reassign_pja');
            } else {
                setCrsVerifyAction('approve');
            }
            setCrsVerifyReason('');
            setSelectedPjaNew('');
        }
    }, [approval.crsVerifyModal, obs.is_area_suitable]);

    useEffect(() => {
        if (approval.crsVerifyModal && crsVerifyAction === 'reassign_pja' && !pjaOptions.length && !loadingPja) {
            setLoadingPja(true);
            axios.get('/api/field-leadership/masters/pja')
                .then(res => {
                    setPjaOptions(res.data?.result ?? []);
                })
                .catch(() => {})
                .finally(() => setLoadingPja(false));
        }
    }, [approval.crsVerifyModal, crsVerifyAction, pjaOptions.length, loadingPja]);

    const handleReturn = async () => {
        if (!returnComment.trim()) { alert('Catatan pengembalian wajib diisi.'); return; }
        await approval.returnWithComment(obs.status, returnComment, returnFiles, returnTarget);
        setShowReturnModal(false);
        setReturnComment('');
        setReturnFiles([]);
    };

    const card = {
        backgroundColor: 'var(--card-bg)',
        border: '1px solid var(--border-color)',
        borderRadius: '12px',
        padding: '16px',
        boxShadow: 'var(--shadow-sm)',
    };
    const sectionTitle = {
        fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)',
        borderBottom: '1px solid var(--border-color)', paddingBottom: '8px',
        marginBottom: '12px', textTransform: 'uppercase',
    };
    const modalOverlay = {
        position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.45)',
        backdropFilter: 'blur(4px)', display: 'flex', alignItems: 'center',
        justifyContent: 'center', zIndex: 9999, padding: '16px',
    };
    const modalBox = {
        backgroundColor: '#fff', borderRadius: '14px', width: '100%',
        maxWidth: '480px', boxShadow: '0 20px 40px rgba(0,0,0,0.15)',
    };
    const modalHeader = {
        display: 'flex', justifyContent: 'space-between', alignItems: 'center',
        padding: '18px 20px', borderBottom: '1px solid var(--border-color)',
    };
    const modalBody   = { padding: '20px', display: 'flex', flexDirection: 'column', gap: '14px' };
    const modalFooter = { display: 'flex', justifyContent: 'flex-end', gap: '8px', padding: '12px 20px', borderTop: '1px solid var(--border-color)' };
    const labelSm     = { fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)', display: 'block', marginBottom: '6px', textTransform: 'uppercase' };
    const textareaStyle = { width: '100%', padding: '8px 10px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', resize: 'vertical', boxSizing: 'border-box' };
    const btnCancel   = { padding: '8px 16px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', cursor: 'pointer', backgroundColor: '#fff' };

    return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>

            {/* Alur Persetujuan */}
            <div style={card}>
                <h4 style={sectionTitle}>Alur Persetujuan</h4>
                <ApprovalTimeline currentStatus={obs.status} obs={obs} hasRisks={hasRisks} />
            </div>

            {/* Aksi */}
            <div style={card}>
                <h4 style={sectionTitle}>Aksi</h4>
                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>

                    {((obs.status === 'Open' && !obs.pja_reviewed_at) || obs.status === 'Draft') && (
                        <button onClick={() => approval.requestSubmit()} disabled={approval.loading}
                            style={{ ...btnBase('var(--primary)'), opacity: approval.loading ? 0.7 : 1 }}>
                            <Send size={12} /> Submit untuk Review
                        </button>
                    )}

                    {obs.status === 'Open' && obs.pja_reviewed_at && (
                        <div style={{
                            padding: '12px',
                            backgroundColor: '#f0fdf4',
                            border: '1px solid #bbf7d0',
                            borderRadius: '8px',
                            display: 'flex',
                            flexDirection: 'column',
                            gap: '8px',
                        }}>
                            <div style={{ fontSize: '12px', fontWeight: 700, color: '#166534', display: 'flex', alignItems: 'center', gap: '6px' }}>
                                <Clock size={13} /> Menunggu Perbaikan di PICA
                            </div>
                            <p style={{ fontSize: '11px', color: '#15803d', margin: 0, lineHeight: 1.4 }}>
                                Temuan risiko aktif di PICA. Menunggu pengawas menyelesaikan perbaikan dan menutup temuan di dokumen PICA terkait.
                            </p>
                            <a
                                href="/pica"
                                style={{
                                    ...btnBase('#16a34a'),
                                    textDecoration: 'none',
                                    textAlign: 'center',
                                    marginTop: '2px',
                                }}
                            >
                                Buka Modul PICA
                            </a>
                        </div>
                    )}

                    {obs.status === 'On Review PJA' && (
                        (canPjaReview && canApproval) ? (
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                                <button
                                    onClick={() => {
                                        if (hasRisks && risks && risks.length > 0) {
                                            const missing = risks.filter(r => !r.due_date && !riskDueDates[r.id]);
                                            if (missing.length > 0) {
                                                setMissingDueDatesCount(missing.length);
                                                setShowDueDatesMissingModal(true);
                                                return;
                                            }
                                        }
                                        setShowApproveModal(true);
                                    }}
                                    disabled={approval.loading}
                                    style={{ ...btnBase('var(--success)'), opacity: approval.loading ? 0.7 : 1 }}
                                >
                                    <CheckCircle size={12} /> Setujui Temuan
                                </button>
                                <button
                                    onClick={() => setShowRejectModal(true)}
                                    disabled={approval.loading}
                                    style={{ ...btnBase('#fff', 'var(--danger)', '1px solid var(--danger)'), opacity: approval.loading ? 0.7 : 1 }}
                                >
                                    <X size={12} /> Tidak Setuju
                                </button>
                            </div>
                        ) : (
                            <div style={{
                                padding: '12px',
                                backgroundColor: '#eff6ff',
                                border: '1px solid #bfdbfe',
                                borderRadius: '8px',
                                display: 'flex',
                                flexDirection: 'column',
                                gap: '6px',
                            }}>
                                <div style={{ fontSize: '12px', fontWeight: 700, color: '#1e40af', display: 'flex', alignItems: 'center', gap: '6px' }}>
                                    <Clock size={13} /> Menunggu Review PJA
                                </div>
                                <p style={{ fontSize: '11px', color: '#1e3a8a', margin: 0, lineHeight: 1.4 }}>
                                    Dokumen sedang dalam tahap review oleh Penanggung Jawab Area ({obs.pja_name || 'PJA Terkait'}).
                                </p>
                            </div>
                        )
                    )}

                    {obs.status === 'Pending CRS' && isCrs && (
                        <button onClick={() => approval.requestCrsAction()} disabled={approval.loading}
                            style={{ ...btnBase('#7c3aed'), opacity: approval.loading ? 0.7 : 1 }}>
                            <ShieldCheck size={12} /> Aksi CRS
                        </button>
                    )}

                    {obs.status === 'On Review CRS' && (
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                            {obs.pja_change_reason && (
                                <div style={{
                                    padding: '10px 12px',
                                    backgroundColor: '#fffbeb',
                                    border: '1px solid #fde68a',
                                    borderRadius: '6px',
                                    fontSize: '11px',
                                    color: '#92400e',
                                }}>
                                    <div style={{ fontWeight: 700, marginBottom: '2px' }}>⚠️ Alasan Penolakan PJA:</div>
                                    <div>{obs.pja_change_reason}</div>
                                </div>
                            )}

                            {isCrs ? (
                                <button
                                    onClick={() => approval.requestCrsVerify()}
                                    disabled={approval.loading}
                                    style={{ ...btnBase('var(--primary)'), opacity: approval.loading ? 0.7 : 1 }}
                                >
                                    <ShieldCheck size={12} /> Verifikasi Review CRS
                                </button>
                            ) : (
                                <div style={{
                                    padding: '12px',
                                    backgroundColor: '#eff6ff',
                                    border: '1px solid #bfdbfe',
                                    borderRadius: '8px',
                                    display: 'flex',
                                    flexDirection: 'column',
                                    gap: '6px',
                                }}>
                                    <div style={{ fontSize: '12px', fontWeight: 700, color: '#1e40af', display: 'flex', alignItems: 'center', gap: '6px' }}>
                                        <Clock size={13} /> Menunggu Evaluator OHS Ops
                                    </div>
                                    <p style={{ fontSize: '11px', color: '#1e3a8a', margin: 0, lineHeight: 1.4 }}>
                                        Dokumen sedang dalam peninjauan oleh Evaluator OHS Ops untuk perbaikan area atau penunjukan PJA baru.
                                    </p>
                                </div>
                            )}
                        </div>
                    )}

                    {obs.status === 'Pending Verifikasi' && (
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                            <div style={{
                                padding: '10px 12px',
                                backgroundColor: '#f0fdf4',
                                border: '1px solid #bbf7d0',
                                borderRadius: '6px',
                                fontSize: '11px',
                                color: '#166534',
                            }}>
                                <div style={{ fontWeight: 700, marginBottom: '2px' }}>✓ Perbaikan Selesai di PICA</div>
                                <div>Tindakan perbaikan telah di-close oleh Pengawas. Menunggu verifikasi akhir Evaluator OHS Ops.</div>
                            </div>
                            {isCrs && (
                                <button onClick={() => approval.requestCrsVerify()} disabled={approval.loading}
                                    style={{ ...btnBase('var(--success)'), opacity: approval.loading ? 0.7 : 1 }}>
                                    <ShieldCheck size={12} /> Verifikasi Evaluator OHS Ops
                                </button>
                            )}
                        </div>
                    )}

                    {canReturn(obs.status) && isCrs && (
                        <button onClick={() => setShowReturnModal(true)} disabled={approval.loading}
                            style={{ ...btnBase('#fff', 'var(--danger)', '1px solid var(--danger)'), opacity: approval.loading ? 0.7 : 1 }}>
                            <RotateCcw size={12} /> Return with Comment
                        </button>
                    )}

                    {obs.status === 'Not Followed Up' && (
                        <div style={{ fontSize: '12px', color: '#64748b', fontWeight: 600, textAlign: 'center', padding: '8px', backgroundColor: '#f1f5f9', borderRadius: '6px' }}>
                            ✗ Perbaikan tidak ditindaklanjuti
                        </div>
                    )}

                    {obs.status === 'Closed' && (
                        <div style={{ fontSize: '12px', color: 'var(--success)', fontWeight: 600, textAlign: 'center', padding: '8px', backgroundColor: 'rgba(34,197,94,0.08)', borderRadius: '6px' }}>
                            ✓ Field Leadership telah ditutup (Case Closed)
                        </div>
                    )}

                    {approval.error && (
                        <div style={{ fontSize: '11px', color: 'var(--danger)', padding: '6px 8px', backgroundColor: 'rgba(239,68,68,0.08)', borderRadius: '6px' }}>
                            {approval.error}
                        </div>
                    )}
                </div>
            </div>

            {/* Activity Log */}
            <div style={card}>
                <h4 style={sectionTitle}>Riwayat Aktivitas</h4>
                {!activities?.length ? (
                    <div style={{ textAlign: 'center', padding: '16px 0', color: 'var(--text-muted)', fontSize: '11px' }}>Belum ada aktivitas.</div>
                ) : (
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                        {activities.map(act => (
                            <div key={act.id} style={{ borderBottom: '1px solid #f8fafc', paddingBottom: '10px', fontSize: '11px' }}>
                                <div style={{ fontWeight: 700, color: 'var(--text-primary)', marginBottom: '2px' }}>{act.description}</div>
                                <div style={{ fontSize: '9px', color: 'var(--text-muted)', display: 'flex', alignItems: 'center', gap: '4px', marginTop: '4px' }}>
                                    <Clock size={9} />
                                    {act.created_at ? formatDt(act.created_at) : ''}
                                </div>
                                {act.files?.length > 0 && (
                                    <div style={{ marginTop: '6px', display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                        {act.files.map(f => (
                                            <button key={f.id} type="button"
                                                onClick={() => setPreviewFile({ id: f.id, type: 'fl_activity', file_name: f.file ? f.file.split('/').pop() : 'Lampiran', file_type: f.type_file || '' })}
                                                style={{ display: 'inline-flex', alignItems: 'center', gap: '5px', fontSize: '10px', fontWeight: 600, color: 'var(--primary)', background: 'rgba(21,59,115,0.05)', cursor: 'pointer', border: '1px solid rgba(21,59,115,0.15)', padding: '3px 8px', borderRadius: '4px' }}>
                                                <Paperclip size={9} />
                                                {f.file ? f.file.split('/').pop() : 'Lampiran'}
                                                {f.size ? ` (${f.size})` : ''}
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {/* ── Missing Due Date Information Modal ── */}
            {showDueDatesMissingModal && (
                <div style={modalOverlay}>
                    <div style={{ ...modalBox, maxWidth: '420px' }}>
                        <div style={modalHeader}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                <div style={{
                                    width: '28px', height: '28px', borderRadius: '50%',
                                    backgroundColor: '#fef3c7', display: 'flex', alignItems: 'center', justifyContent: 'center',
                                    color: '#d97706', flexShrink: 0
                                }}>
                                    <AlertTriangle size={16} />
                                </div>
                                <h3 style={{ fontSize: '13.5px', fontWeight: 700, margin: 0, color: 'var(--text-primary)' }}>
                                    Lengkapi Due Date Terlebih Dahulu
                                </h3>
                            </div>
                            <button onClick={() => setShowDueDatesMissingModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer' }}><X size={16} /></button>
                        </div>
                        <div style={modalBody}>
                            <p style={{ fontSize: '12.5px', color: 'var(--text-secondary)', margin: 0, lineHeight: 1.6 }}>
                                Terdapat <strong style={{ color: '#d97706' }}>{missingDueDatesCount} temuan kondisi berisiko</strong> yang belum ditentukan batas waktu perbaikannya (Due Date).
                            </p>
                            <p style={{ fontSize: '12px', color: 'var(--text-secondary)', marginTop: '8px', lineHeight: 1.5 }}>
                                Sesuai prosedur, PJA wajib menentukan Due Date pada masing-masing temuan kondisi berisiko di detail sebelum menyetujui dokumen ini agar target penyelesaian tercatat dengan benar.
                            </p>
                            <div style={{ marginTop: '12px', padding: '10px 12px', backgroundColor: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '8px', fontSize: '11.5px', color: 'var(--text-secondary)' }}>
                                💡 <em>Silakan tentukan Due Date langsung pada bagian <strong>Kondisi Beresiko</strong> di halaman detail.</em>
                            </div>
                        </div>
                        <div style={modalFooter}>
                            <button onClick={() => setShowDueDatesMissingModal(false)} style={btnCancel}>Tutup</button>
                            <button
                                onClick={() => {
                                    setShowDueDatesMissingModal(false);
                                    if (onScrollToRisks) onScrollToRisks();
                                }}
                                style={{
                                    padding: '8px 16px', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 700,
                                    cursor: 'pointer', backgroundColor: 'var(--primary)', color: '#fff',
                                    display: 'inline-flex', alignItems: 'center', gap: '6px'
                                }}
                            >
                                Lengkapi di Kondisi Berisiko ↓
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ── PJA Approve Confirmation Modal ── */}
            {showApproveModal && (
                <div style={modalOverlay}>
                    <div style={{ ...modalBox, maxWidth: '440px' }}>
                        <div style={modalHeader}>
                            <h3 style={{ fontSize: '14px', fontWeight: 700, margin: 0, color: 'var(--text-primary)' }}>
                                Konfirmasi Persetujuan Temuan
                            </h3>
                            <button onClick={() => setShowApproveModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer' }}><X size={16} /></button>
                        </div>
                        <div style={modalBody}>
                            <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: 0, lineHeight: 1.5 }}>
                                {hasRisks ? (
                                    <>
                                        Apakah Anda yakin ingin menyetujui temuan observasi ini?
                                        <br /><br />
                                        <span style={{ color: '#b45309', fontWeight: 600 }}>
                                            ⚠️ Terdapat temuan risiko: Dokumen PICA akan diterbitkan (Open) dan dokumen Field Leadership berstatus Open menunggu tindakan perbaikan oleh Pengawas di PICA.
                                        </span>
                                    </>
                                ) : (
                                    <>
                                        Apakah Anda yakin ingin menyetujui temuan observasi ini?
                                        <br /><br />
                                        <span style={{ color: '#16a34a', fontWeight: 600 }}>
                                            ✓ Temuan murni positif: Dokumen Field Leadership akan langsung ditutup (Case Closed).
                                        </span>
                                    </>
                                )}
                            </p>

                            {hasRisks && risks.length > 0 && (
                                <div style={{ marginTop: '14px', display: 'flex', flexDirection: 'column', gap: '8px' }}>
                                    <div style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-primary)' }}>
                                        Ringkasan Batas Waktu (Due Date) Temuan:
                                    </div>
                                    {risks.map((r, i) => {
                                        const dDate = r.due_date || riskDueDates[r.id];
                                        return (
                                            <div key={r.id} style={{ padding: '8px 10px', backgroundColor: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '6px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                                                <div style={{ fontSize: '11px', fontWeight: 600, color: 'var(--text-primary)', flex: 1, paddingRight: '8px' }}>
                                                    #{i + 1} {r.risk_condition || r.description}
                                                </div>
                                                <div style={{ fontSize: '11px', fontWeight: 700, color: 'var(--primary)', flexShrink: 0 }}>
                                                    {dDate ? new Date(dDate).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'}
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            )}
                        </div>
                        <div style={modalFooter}>
                            <button onClick={() => setShowApproveModal(false)} style={btnCancel}>Batal</button>
                            <button
                                onClick={async () => {
                                    setShowApproveModal(false);
                                    await approval.confirmPjaApprove({ due_dates: riskDueDates });
                                }}
                                disabled={approval.loading}
                                style={{
                                    padding: '8px 16px', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 700,
                                    cursor: 'pointer', backgroundColor: 'var(--success)', color: '#fff',
                                    opacity: approval.loading ? 0.7 : 1,
                                }}
                            >
                                {approval.loading ? 'Memproses...' : 'Ya, Setujui Temuan'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ── PJA Reject Modal ── */}
            {showRejectModal && (
                <div style={modalOverlay}>
                    <div style={{ ...modalBox, maxWidth: '460px' }}>
                        <div style={modalHeader}>
                            <h3 style={{ fontSize: '14px', fontWeight: 700, margin: 0, color: 'var(--danger)' }}>
                                Penolakan Temuan Observasi
                            </h3>
                            <button onClick={() => setShowRejectModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer' }}><X size={16} /></button>
                        </div>
                        <div style={modalBody}>
                            <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: 0 }}>
                                Dokumen akan dikembalikan ke status <strong>On Review CRS</strong> untuk ditindaklanjuti perbaikan area atau penunjukan PJA baru.
                            </p>
                            <div>
                                <label style={labelSm}>
                                    Alasan / Catatan Penolakan <span style={{ color: 'var(--danger)' }}>*</span>
                                </label>
                                <textarea
                                    value={rejectComment}
                                    onChange={e => setRejectComment(e.target.value)}
                                    rows={3}
                                    placeholder="Tuliskan alasan mengapa temuan tidak disetujui (misal: area tidak sesuai wewenang PJA)..."
                                    style={textareaStyle}
                                />
                            </div>
                        </div>
                        <div style={modalFooter}>
                            <button onClick={() => setShowRejectModal(false)} style={btnCancel}>Batal</button>
                            <button
                                onClick={async () => {
                                    if (!rejectComment.trim()) {
                                        alert('Alasan / catatan penolakan wajib diisi.');
                                        return;
                                    }
                                    setShowRejectModal(false);
                                    await approval.confirmPjaReject(rejectComment);
                                    setRejectComment('');
                                }}
                                disabled={approval.loading || !rejectComment.trim()}
                                style={{
                                    padding: '8px 16px', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 700,
                                    cursor: !rejectComment.trim() ? 'not-allowed' : 'pointer',
                                    backgroundColor: 'var(--danger)', color: '#fff',
                                    opacity: (approval.loading || !rejectComment.trim()) ? 0.6 : 1,
                                }}
                            >
                                {approval.loading ? 'Memproses...' : 'Kirim Penolakan'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ── PJA Review Modal (Legacy) ── */}
            {approval.pjaReviewModal && (
                <div style={modalOverlay}>
                    <div style={modalBox}>
                        <div style={modalHeader}>
                            <h3 style={{ fontSize: '14px', fontWeight: 700, margin: 0 }}>Review PJA</h3>
                            <button onClick={() => approval.cancelPjaReview()} style={{ background: 'none', border: 'none', cursor: 'pointer' }}><X size={16} /></button>
                        </div>
                        <div style={modalBody}>
                            <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: 0 }}>Apakah area kerja sesuai dengan PJA yang ditunjuk?</p>
                            <div style={{ display: 'flex', gap: '16px' }}>
                                <label style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12px', cursor: 'pointer' }}>
                                    <input type="radio" checked={pjaAreaSuitable === true} onChange={() => setPjaAreaSuitable(true)} /> Ya, area sesuai
                                </label>
                                <label style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12px', cursor: 'pointer' }}>
                                    <input type="radio" checked={pjaAreaSuitable === false} onChange={() => setPjaAreaSuitable(false)} /> Tidak sesuai
                                </label>
                            </div>
                            {!pjaAreaSuitable && (
                                <div>
                                    <label style={labelSm}>Alasan / Catatan</label>
                                    <textarea value={pjaReason} onChange={e => setPjaReason(e.target.value)} rows={3}
                                        placeholder="Jelaskan mengapa area tidak sesuai PJA..." style={textareaStyle} />
                                </div>
                            )}
                        </div>
                        <div style={modalFooter}>
                            <button onClick={() => approval.cancelPjaReview()} style={btnCancel}>Batal</button>
                            <button onClick={() => approval.confirmPjaReview(pjaAreaSuitable, pjaReason)} disabled={approval.loading}
                                style={{ padding: '8px 16px', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 700, cursor: 'pointer', backgroundColor: '#2d7ff9', color: '#fff', opacity: approval.loading ? 0.7 : 1 }}>
                                {approval.loading ? 'Memproses...' : 'Konfirmasi Review'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ── CRS Action Modal ── */}
            {approval.crsActionModal && (
                <div style={modalOverlay}>
                    <div style={modalBox}>
                        <div style={modalHeader}>
                            <h3 style={{ fontSize: '14px', fontWeight: 700, margin: 0 }}>Aksi CRS — Pergantian PJA</h3>
                            <button onClick={() => approval.cancelCrsAction()} style={{ background: 'none', border: 'none', cursor: 'pointer' }}><X size={16} /></button>
                        </div>
                        <div style={modalBody}>
                            <div style={{ display: 'flex', gap: '16px' }}>
                                <label style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12px', cursor: 'pointer' }}>
                                    <input type="radio" checked={crsAction === 'approve'} onChange={() => setCrsAction('approve')} /> Setujui & Ganti PJA
                                </label>
                                <label style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12px', cursor: 'pointer' }}>
                                    <input type="radio" checked={crsAction === 'reject'} onChange={() => setCrsAction('reject')} /> Tidak ditindaklanjuti
                                </label>
                            </div>
                            <div>
                                <label style={labelSm}>Alasan / Catatan</label>
                                <textarea value={crsReason} onChange={e => setCrsReason(e.target.value)} rows={3}
                                    placeholder="Tuliskan alasan atau catatan CRS..." style={textareaStyle} />
                            </div>
                        </div>
                        <div style={modalFooter}>
                            <button onClick={() => approval.cancelCrsAction()} style={btnCancel}>Batal</button>
                            <button onClick={() => approval.confirmCrsAction(crsAction, null, crsReason)} disabled={approval.loading}
                                style={{ padding: '8px 16px', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 700, cursor: 'pointer', backgroundColor: crsAction === 'approve' ? '#7c3aed' : 'var(--danger)', color: '#fff', opacity: approval.loading ? 0.7 : 1 }}>
                                {approval.loading ? 'Memproses...' : (crsAction === 'approve' ? 'Setujui' : 'Tidak Ditindaklanjuti')}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ── Evaluator OHS Ops Verify Modal ── */}
            {approval.crsVerifyModal && (
                <div style={modalOverlay}>
                    <div style={{ ...modalBox, maxWidth: '520px' }}>
                        <div style={modalHeader}>
                            <h3 style={{ fontSize: '14px', fontWeight: 700, margin: 0 }}>
                                {obs.status === 'Pending Verifikasi'
                                    ? 'Verifikasi Evaluator OHS Ops'
                                    : `Verifikasi Review CRS — ${(!obs.is_area_suitable || obs.is_area_suitable === '0' || obs.is_area_suitable === 0) ? 'Tindak Lanjut Salah Area' : 'Perbaikan Sesuai?'}`
                                }
                            </h3>
                            <button onClick={() => approval.cancelCrsVerify()} style={{ background: 'none', border: 'none', cursor: 'pointer' }}><X size={16} /></button>
                        </div>
                        <div style={modalBody}>
                            {obs.status === 'Pending Verifikasi' ? (
                                <>
                                    <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: 0 }}>
                                        Tindakan perbaikan di PICA telah selesai di-close oleh Pengawas. Apakah hasil verifikasi sudah sesuai?
                                    </p>
                                    <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', marginTop: '6px' }}>
                                        <label style={{
                                            display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12px', cursor: 'pointer',
                                            padding: '8px 12px', borderRadius: '6px',
                                            border: crsVerifyAction === 'approve' ? '1px solid var(--success)' : '1px solid var(--border-color)',
                                            backgroundColor: crsVerifyAction === 'approve' ? 'rgba(34,197,94,0.06)' : '#fff',
                                        }}>
                                            <input
                                                type="radio"
                                                name="crsVerifyAction"
                                                checked={crsVerifyAction === 'approve'}
                                                onChange={() => setCrsVerifyAction('approve')}
                                            />
                                            <span style={{ fontWeight: crsVerifyAction === 'approve' ? 700 : 500, color: crsVerifyAction === 'approve' ? 'var(--success)' : 'var(--text-primary)' }}>
                                                Ya, sesuai - Close
                                            </span>
                                        </label>
                                        <label style={{
                                            display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12px', cursor: 'pointer',
                                            padding: '8px 12px', borderRadius: '6px',
                                            border: crsVerifyAction === 'reject' ? '1px solid var(--danger)' : '1px solid var(--border-color)',
                                            backgroundColor: crsVerifyAction === 'reject' ? 'rgba(239,68,68,0.06)' : '#fff',
                                        }}>
                                            <input
                                                type="radio"
                                                name="crsVerifyAction"
                                                checked={crsVerifyAction === 'reject'}
                                                onChange={() => setCrsVerifyAction('reject')}
                                            />
                                            <span style={{ fontWeight: crsVerifyAction === 'reject' ? 700 : 500, color: crsVerifyAction === 'reject' ? 'var(--danger)' : 'var(--text-primary)' }}>
                                                Tidak, kembalikan pja
                                            </span>
                                        </label>
                                    </div>
                                    <div>
                                        <label style={labelSm}>Catatan (opsional)</label>
                                        <textarea
                                            value={crsVerifyReason}
                                            onChange={e => setCrsVerifyReason(e.target.value)}
                                            rows={3}
                                            placeholder="Tuliskan catatan verifikasi..."
                                            style={textareaStyle}
                                        />
                                    </div>
                                </>
                            ) : (!obs.is_area_suitable || obs.is_area_suitable === '0' || obs.is_area_suitable === 0) ? (
                                <>
                                    <div style={{ padding: '12px 14px', backgroundColor: '#fffbeb', border: '1px solid #fde68a', borderRadius: '8px', fontSize: '12px' }}>
                                        <div style={{ fontWeight: 700, color: '#b45309', marginBottom: '4px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                                            ⚠️ PJA Menyatakan Area Tidak Sesuai
                                        </div>
                                        <div style={{ color: '#78350f', fontSize: '11px', lineHeight: 1.5 }}>
                                            <strong>Catatan PJA:</strong> {obs.pja_change_reason || 'Tidak ada catatan alasan.'}
                                        </div>
                                    </div>

                                    <div>
                                        <label style={labelSm}>Pilih Tindakan Evaluator</label>
                                        <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', marginTop: '4px' }}>
                                            <label style={{ display: 'flex', alignItems: 'flex-start', gap: '8px', fontSize: '12px', cursor: 'pointer', padding: '8px 10px', borderRadius: '6px', border: crsVerifyAction === 'reassign_pja' ? '1px solid var(--primary)' : '1px solid var(--border-color)', backgroundColor: crsVerifyAction === 'reassign_pja' ? 'rgba(21,59,115,0.04)' : '#fff' }}>
                                                <input type="radio" name="crsVerifyAction" checked={crsVerifyAction === 'reassign_pja'} onChange={() => setCrsVerifyAction('reassign_pja')} style={{ marginTop: '2px' }} />
                                                <div>
                                                    <div style={{ fontWeight: 700, color: 'var(--text-primary)' }}>Tunjuk PJA Pengganti</div>
                                                    <div style={{ fontSize: '11px', color: 'var(--text-secondary)' }}>Alihkan dokumen ke PJA baru untuk ditinjau ulang</div>
                                                </div>
                                            </label>

                                            <label style={{ display: 'flex', alignItems: 'flex-start', gap: '8px', fontSize: '12px', cursor: 'pointer', padding: '8px 10px', borderRadius: '6px', border: crsVerifyAction === 'approve' ? '1px solid var(--success)' : '1px solid var(--border-color)', backgroundColor: crsVerifyAction === 'approve' ? 'rgba(34,197,94,0.04)' : '#fff' }}>
                                                <input type="radio" name="crsVerifyAction" checked={crsVerifyAction === 'approve'} onChange={() => setCrsVerifyAction('approve')} style={{ marginTop: '2px' }} />
                                                <div>
                                                    <div style={{ fontWeight: 700, color: 'var(--text-primary)' }}>Tetap Selesaikan (Selesai)</div>
                                                    <div style={{ fontSize: '11px', color: 'var(--text-secondary)' }}>Verifikasi mandiri selesai dan observasi ditutup</div>
                                                </div>
                                            </label>

                                            <label style={{ display: 'flex', alignItems: 'flex-start', gap: '8px', fontSize: '12px', cursor: 'pointer', padding: '8px 10px', borderRadius: '6px', border: crsVerifyAction === 'not_followed_up' ? '1px solid var(--danger)' : '1px solid var(--border-color)', backgroundColor: crsVerifyAction === 'not_followed_up' ? 'rgba(239,68,68,0.04)' : '#fff' }}>
                                                <input type="radio" name="crsVerifyAction" checked={crsVerifyAction === 'not_followed_up'} onChange={() => setCrsVerifyAction('not_followed_up')} style={{ marginTop: '2px' }} />
                                                <div>
                                                    <div style={{ fontWeight: 700, color: 'var(--text-primary)' }}>Tidak Ditindaklanjuti</div>
                                                    <div style={{ fontSize: '11px', color: 'var(--text-secondary)' }}>Batalkan kasus dan hentikan tindak lanjut observasi</div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    {crsVerifyAction === 'reassign_pja' && (
                                        <div>
                                            <label style={labelSm}>
                                                Pilih PJA Pengganti <span style={{ color: 'var(--danger)' }}>*</span>
                                            </label>
                                            <SearchableSelect
                                                options={pjaOptions.map(p => ({
                                                    id: p.id,
                                                    name: `${p.name}${p.area_name ? ` — Area: ${p.area_name}` : ''}`,
                                                }))}
                                                value={selectedPjaNew}
                                                onChange={setSelectedPjaNew}
                                                placeholder={loadingPja ? 'Memuat daftar PJA...' : '-- Pilih PJA Pengganti --'}
                                            />
                                        </div>
                                    )}

                                    <div>
                                        <label style={labelSm}>Catatan Evaluator (opsional)</label>
                                        <textarea
                                            value={crsVerifyReason}
                                            onChange={e => setCrsVerifyReason(e.target.value)}
                                            rows={3}
                                            placeholder="Tuliskan arahan atau catatan untuk PJA / Maker..."
                                            style={textareaStyle}
                                        />
                                    </div>
                                </>
                            ) : (
                                <>
                                    <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: 0 }}>
                                        Apakah hasil verifikasi tindakan perbaikan sudah sesuai?
                                    </p>
                                    <div style={{ display: 'flex', gap: '16px', marginTop: '6px' }}>
                                        <label style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12px', cursor: 'pointer' }}>
                                            <input type="radio" checked={crsVerifyAction === 'approve'} onChange={() => setCrsVerifyAction('approve')} />
                                            Ya, sesuai - Close
                                        </label>
                                        <label style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12px', cursor: 'pointer' }}>
                                            <input type="radio" checked={crsVerifyAction === 'reject'} onChange={() => setCrsVerifyAction('reject')} />
                                            Tidak, kembalikan pja
                                        </label>
                                    </div>
                                    <div>
                                        <label style={labelSm}>Catatan (opsional)</label>
                                        <textarea
                                            value={crsVerifyReason}
                                            onChange={e => setCrsVerifyReason(e.target.value)}
                                            rows={3}
                                            placeholder="Tuliskan catatan verifikasi..."
                                            style={textareaStyle}
                                        />
                                    </div>
                                </>
                            )}
                        </div>
                        <div style={modalFooter}>
                            <button onClick={() => approval.cancelCrsVerify()} style={btnCancel}>Batal</button>
                            <button
                                onClick={() => approval.confirmCrsVerify(crsVerifyAction, crsVerifyReason, crsVerifyAction === 'reassign_pja' ? selectedPjaNew : null)}
                                disabled={approval.loading || (crsVerifyAction === 'reassign_pja' && !selectedPjaNew)}
                                style={{
                                    padding: '8px 16px', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 700,
                                    cursor: (crsVerifyAction === 'reassign_pja' && !selectedPjaNew) ? 'not-allowed' : 'pointer',
                                    backgroundColor: crsVerifyAction === 'approve' ? 'var(--success)' : crsVerifyAction === 'reassign_pja' ? 'var(--primary)' : 'var(--danger)',
                                    color: '#fff',
                                    opacity: (approval.loading || (crsVerifyAction === 'reassign_pja' && !selectedPjaNew)) ? 0.6 : 1,
                                }}
                            >
                                {approval.loading ? 'Memproses...' : (
                                    crsVerifyAction === 'approve' ? 'Selesai' :
                                    crsVerifyAction === 'reassign_pja' ? 'Tunjuk PJA & Kirim' :
                                    crsVerifyAction === 'not_followed_up' ? 'Tidak Ditindaklanjuti' :
                                    'Kembalikan ke PJA'
                                )}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ── Return with Comment Modal ── */}
            {showReturnModal && (
                <div style={modalOverlay}>
                    <div style={{ ...modalBox, maxWidth: '500px' }}>
                        <div style={modalHeader}>
                            <div>
                                <h3 style={{ fontSize: '14px', fontWeight: 700, color: 'var(--text-primary)', margin: 0 }}>Return with Comment</h3>
                                <p style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: '2px 0 0' }}>Dokumen akan dikembalikan ke langkah sebelumnya.</p>
                            </div>
                            <button onClick={() => setShowReturnModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: 'var(--text-muted)', padding: '4px' }}>
                                <X size={16} />
                            </button>
                        </div>
                        <div style={{ padding: '20px' }}>
                            {['On Review CRS', 'Pending CRS', 'Pending Verifikasi'].includes(obs.status) && (
                                <div style={{ marginBottom: '16px', padding: '12px', backgroundColor: '#f8fafc', borderRadius: '8px', border: '1px solid var(--border-color)' }}>
                                    <label style={labelSm}>Kembalikan Dokumen Kepada <span style={{ color: 'var(--danger)' }}>*</span></label>
                                    <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', marginTop: '6px' }}>
                                        <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12px', cursor: 'pointer', color: 'var(--text-primary)' }}>
                                            <input
                                                type="radio"
                                                name="returnTargetOption"
                                                value="pja"
                                                checked={returnTarget === 'pja'}
                                                onChange={() => setReturnTarget('pja')}
                                            />
                                            Penanggung Jawab Area (PJA)
                                        </label>
                                        <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12px', cursor: 'pointer', color: 'var(--text-primary)' }}>
                                            <input
                                                type="radio"
                                                name="returnTargetOption"
                                                value="maker"
                                                checked={returnTarget === 'maker'}
                                                onChange={() => setReturnTarget('maker')}
                                            />
                                            Pembuat Dokumen (Maker)
                                        </label>
                                    </div>
                                </div>
                            )}

                            <div style={{ marginBottom: '16px' }}>
                                <label style={labelSm}>Catatan Pengembalian <span style={{ color: 'var(--danger)' }}>*</span></label>
                                <textarea value={returnComment} onChange={e => setReturnComment(e.target.value)} rows={5}
                                    placeholder="Tulis alasan atau catatan pengembalian secara detail..."
                                    style={{ ...textareaStyle, padding: '10px 12px', outline: 'none' }} />
                            </div>
                            <div style={{ marginBottom: '20px' }}>
                                <label style={labelSm}>Lampiran Bukti (Opsional)</label>
                                <div style={{ border: '2px dashed var(--border-color)', borderRadius: '8px', padding: '14px', textAlign: 'center', backgroundColor: '#f8fafc' }}>
                                    <input type="file" multiple id="return-files"
                                        onChange={e => setReturnFiles(prev => [...prev, ...Array.from(e.target.files || [])])}
                                        style={{ display: 'none' }} />
                                    <label htmlFor="return-files" style={{ cursor: 'pointer', display: 'inline-flex', alignItems: 'center', gap: '6px', fontSize: '12px', color: 'var(--primary)', fontWeight: 600 }}>
                                        <Paperclip size={13} /> Pilih File
                                    </label>
                                    <div style={{ fontSize: '10px', color: 'var(--text-muted)', marginTop: '4px' }}>PDF, Gambar, dll.</div>
                                </div>
                                {returnFiles.length > 0 && (
                                    <div style={{ marginTop: '8px', display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                        {returnFiles.map((f, i) => (
                                            <div key={i} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '4px 8px', backgroundColor: '#f1f5f9', borderRadius: '4px', fontSize: '11px' }}>
                                                <span style={{ color: 'var(--text-primary)', fontWeight: 600 }}>{f.name}</span>
                                                <button onClick={() => setReturnFiles(prev => prev.filter((_, idx) => idx !== i))}
                                                    style={{ background: 'none', border: 'none', color: 'var(--danger)', cursor: 'pointer', fontSize: '11px', fontWeight: 700 }}>×</button>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </div>
                        <div style={modalFooter}>
                            <button onClick={() => { setShowReturnModal(false); setReturnComment(''); setReturnFiles([]); }} disabled={approval.loading} style={btnCancel}>
                                Batal
                            </button>
                            <button onClick={handleReturn} disabled={approval.loading || !returnComment.trim()}
                                style={{ padding: '8px 16px', border: 'none', borderRadius: '6px', backgroundColor: approval.loading || !returnComment.trim() ? '#94a3b8' : 'var(--danger)', color: '#fff', fontSize: '12px', fontWeight: 700, cursor: (approval.loading || !returnComment.trim()) ? 'not-allowed' : 'pointer' }}>
                                {approval.loading ? 'Memproses...' : 'Return Dokumen'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {previewFile && (
                <BlobPreviewModal attachment={previewFile} onClose={() => setPreviewFile(null)} />
            )}

            {/* Confirmation Modal untuk Submit */}
            {approval.pendingApproval && (
                <ConfirmationModal
                    isOpen={!!approval.pendingApproval}
                    type="review"
                    title="Submit untuk Review?"
                    description="Dokumen akan dikirim ke reviewer. Pastikan semua data sudah benar sebelum melanjutkan."
                    confirmText="Submit"
                    cancelText="Batal"
                    loading={approval.loading}
                    onConfirm={() => approval.confirmApproval()}
                    onCancel={() => approval.cancelApproval()}
                />
            )}
        </div>
    );
}

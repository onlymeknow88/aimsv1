import { AlertCircle, Calendar, CheckCircle2, ClipboardList, Download, Paperclip, Users } from 'lucide-react';
import React, { useState } from 'react';
import axios from 'axios';

import BlobPreviewModal from '@/Components/BlobPreviewModal';

const cardStyle = {
    backgroundColor: 'var(--card-bg)',
    border: '1px solid var(--border-color)',
    borderRadius: '12px',
    padding: '24px',
    boxShadow: 'var(--shadow-sm)',
};

function SectionCard({ icon: Icon, iconColor, title, children }) {
    return (
        <div style={cardStyle}>
            <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-primary)', marginBottom: '12px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                <Icon size={15} style={{ color: iconColor || 'var(--primary)' }} />
                {title}
            </h4>
            {children}
        </div>
    );
}

function InfoRow({ label, value, valueStyle }) {
    return (
        <div style={{ display: 'flex', borderBottom: '1px solid #f8fafc', paddingBottom: '8px', marginBottom: '8px', fontSize: '12px' }}>
            <span style={{ width: '200px', flexShrink: 0, fontWeight: 600, color: 'var(--text-secondary)' }}>{label}</span>
            <span style={{ fontWeight: 500, color: 'var(--text-primary)', ...valueStyle }}>{value || '—'}</span>
        </div>
    );
}

function RiskFiles({ files, type, label, badge, picaInfo, onPreview }) {
    const filtered = (files || []).filter(f => f.type === type);
    if (!filtered.length) return null;
    const isPica = type === 'Tindakan Perbaikan (PICA)';
    const defaultLabel = type === 'Temuan Risiko'
        ? 'Lampiran Temuan'
        : (type === 'Kondisi Positif' ? 'Lampiran Kondisi Positif' : 'Lampiran Tindakan Perbaikan');

    return (
        <div style={{ marginTop: '8px' }}>
            <div style={{
                fontSize: '10px',
                fontWeight: 700,
                color: isPica ? '#15803d' : 'var(--text-muted)',
                textTransform: 'uppercase',
                marginBottom: '4px',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                flexWrap: 'wrap',
                gap: '6px',
            }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                    <span>{label || defaultLabel}</span>
                    {badge && (
                        <span style={{ fontSize: '9px', fontWeight: 700, padding: '1px 6px', borderRadius: '4px', backgroundColor: '#dcfce7', color: '#166534', textTransform: 'none' }}>
                            {badge}
                        </span>
                    )}
                </div>
                {isPica && picaInfo?.id && (
                    <a
                        href={`/pica/detail/${picaInfo.id}`}
                        target="_blank"
                        rel="noopener noreferrer"
                        style={{ fontSize: '10px', fontWeight: 700, color: 'var(--primary)', textDecoration: 'underline', textTransform: 'none' }}
                    >
                        Dokumen PICA #{picaInfo.identity_id || ''} ↗
                    </a>
                )}
            </div>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                {filtered.map(f => (
                    <div
                        key={f.id}
                        style={{
                            display: 'flex',
                            justifyContent: 'space-between',
                            alignItems: 'center',
                            padding: '5px 10px',
                            backgroundColor: isPica ? '#f0fdf4' : '#f8fafc',
                            border: `1px solid ${isPica ? '#bbf7d0' : 'var(--border-color)'}`,
                            borderRadius: '6px',
                        }}
                    >
                        <button
                            type="button"
                            onClick={() => onPreview(f)}
                            style={{
                                background: 'none',
                                border: 'none',
                                cursor: 'pointer',
                                display: 'flex',
                                alignItems: 'center',
                                gap: '6px',
                                color: isPica ? '#15803d' : 'var(--primary)',
                                fontSize: '11px',
                                fontWeight: 600,
                                textDecoration: 'underline',
                                padding: 0,
                            }}
                        >
                            <Paperclip size={11} />
                            {f.file ? f.file.split('/').pop() : 'File'}
                        </button>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                            {f.size && <span style={{ fontSize: '10px', color: 'var(--text-muted)' }}>{f.size}</span>}
                            <a
                                href={`/api/field-leadership/risk-files/${f.id}/download`}
                                target="_blank"
                                rel="noopener noreferrer"
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '4px',
                                    fontSize: '10px',
                                    fontWeight: 700,
                                    color: isPica ? '#15803d' : 'var(--primary)',
                                    textDecoration: 'none',
                                }}
                            >
                                <Download size={11} />
                            </a>
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}

export default function DetailCenter({ obs, members, positives, risks, questionPtos, canPjaReview, isPja, isCrs, canApproval, onRiskUpdated }) {
    const [previewFile, setPreviewFile] = useState(null);
    const [editingDueDate, setEditingDueDate] = useState({});
    const [editingMode, setEditingMode] = useState({});
    const [savingRiskId, setSavingRiskId] = useState(null);
    const [errorRiskId, setErrorRiskId] = useState({});
    const [saveSuccessRiskId, setSaveSuccessRiskId] = useState(null);

    const isPjaReviewStage = obs?.status === 'On Review PJA' && (canPjaReview || isPja || canApproval);
    const canEditDueDate = Boolean(isCrs || isPjaReviewStage);

    const handleSaveDueDate = async (riskId) => {
        const val = editingDueDate[riskId];
        if (!val) {
            setErrorRiskId(prev => ({ ...prev, [riskId]: 'Pilih tanggal batas waktu (Due Date) terlebih dahulu.' }));
            return;
        }
        setSavingRiskId(riskId);
        setErrorRiskId(prev => ({ ...prev, [riskId]: null }));
        try {
            await axios.put(`/api/field-leadership/risks/${riskId}`, {
                due_date: val,
            });
            setSaveSuccessRiskId(riskId);
            setEditingMode(prev => ({ ...prev, [riskId]: false }));
            setTimeout(() => setSaveSuccessRiskId(null), 3000);
            if (onRiskUpdated) onRiskUpdated();
        } catch (err) {
            setErrorRiskId(prev => ({
                ...prev,
                [riskId]: err?.response?.data?.meta?.message || err?.response?.data?.message || 'Gagal menyimpan Due Date.',
            }));
        } finally {
            setSavingRiskId(null);
        }
    };

    const handlePreview = (f) => setPreviewFile({
        id: f.id,
        file_name: f.file ? f.file.split('/').pop() : 'File',
        type: 'fl_risk',
        path: f.file,
    });

    return (
        <>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>

                {/* Field Leadership Info */}
                <SectionCard icon={ClipboardList} title="Field Leadership">
                    <InfoRow label="Jenis Field Leadership" value={obs.type} valueStyle={{ fontWeight: 700 }} />
                    <InfoRow label="Tugas / SOP / WI yang Diamati" value={obs.job} />
                    <InfoRow label="Waktu Kunjungan" value={obs.visit_time ? `${obs.visit_time} Menit` : null} />
                    <InfoRow label="Jumlah Personil Diamati" value={obs.personil_on_review} />
                    <InfoRow label="Nama Personil Diamati" value={obs.personil_on_review_name} />
                    <InfoRow
                        label="Area Sesuai PJA"
                        value={obs.is_area_suitable ? 'Ya' : 'Tidak'}
                        valueStyle={{ color: obs.is_area_suitable ? 'var(--success)' : 'var(--danger)', fontWeight: 700 }}
                    />
                </SectionCard>

                {/* PTO Questions */}
                {questionPtos?.length > 0 && (
                    <SectionCard icon={ClipboardList} title="Pertanyaan PTO">
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
                            {questionPtos.map((q, idx) => (
                                <div key={q.id} style={{ backgroundColor: '#f8fafc', border: '1px solid var(--border-color)', borderRadius: '6px', padding: '10px 12px' }}>
                                    <div style={{ fontSize: '10px', fontWeight: 700, color: 'var(--text-muted)', marginBottom: '4px' }}>PERTANYAAN {idx + 1}</div>
                                    <div style={{ fontSize: '12px', fontWeight: 600, color: 'var(--text-primary)', marginBottom: '6px', lineHeight: 1.4 }}>{q.question}</div>
                                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
                                        {q.answer && (
                                            <span style={{ fontSize: '11px', fontWeight: 700, padding: '2px 10px', borderRadius: '12px', backgroundColor: q.answer === 'Ya' ? 'rgba(34,197,94,0.1)' : q.answer === 'Tidak' ? 'rgba(239,68,68,0.1)' : '#f1f5f9', color: q.answer === 'Ya' ? 'var(--success)' : q.answer === 'Tidak' ? 'var(--danger)' : 'var(--text-muted)' }}>
                                                {q.answer}
                                            </span>
                                        )}
                                        {q.description && <span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>{q.description}</span>}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </SectionCard>
                )}

                {/* Kondisi Positif */}
                {positives?.length > 0 && (
                    <SectionCard icon={CheckCircle2} iconColor="var(--success)" title={`Kondisi Positif (${positives.length})`}>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
                            {positives.map((p, idx) => (
                                <div key={p.id || idx} style={{ border: '1px solid #e2e8f0', borderRadius: '8px', padding: '12px 14px', backgroundColor: '#f8fafc' }}>
                                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: '10px', marginBottom: p.files?.length ? '8px' : 0 }}>
                                        <div style={{ fontSize: '12px', color: 'var(--text-primary)', lineHeight: 1.5, flex: 1, whiteSpace: 'pre-wrap', wordBreak: 'break-word' }}>
                                            <span style={{ fontWeight: 700, color: 'var(--success)', marginRight: '6px' }}>#{idx + 1}</span>
                                            {p.description}
                                        </div>
                                        {p.pica?.id && (
                                            <a
                                                href={`/pica/detail/${p.pica.id}`}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                style={{ fontSize: '10px', fontWeight: 700, color: 'var(--primary)', textDecoration: 'underline', flexShrink: 0 }}
                                            >
                                                Dokumen PICA #{p.pica.identity_id || ''} ↗
                                            </a>
                                        )}
                                    </div>
                                    {p.files?.length > 0 && (
                                        <RiskFiles files={p.files} type="Kondisi Positif" onPreview={handlePreview} />
                                    )}
                                </div>
                            ))}
                        </div>
                    </SectionCard>
                )}

                {/* Kondisi Beresiko */}
                {risks?.length > 0 ? (
                    <div id="section-kondisi-berisiko" style={{ scrollMarginTop: '20px', borderRadius: '12px', border: '1px solid transparent' }}>
                    <SectionCard icon={AlertCircle} iconColor="var(--danger)" title={`Kondisi Beresiko (${risks.length})`}>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                            {risks.map((r, idx) => (
                                <div key={r.id} style={{ border: '1px solid #e2e8f0', borderRadius: '8px', overflow: 'hidden' }}>
                                    {/* Risk header */}
                                    <div style={{ backgroundColor: '#f8fafc', padding: '10px 14px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', borderBottom: '1px solid #e2e8f0' }}>
                                        <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text-primary)', whiteSpace: 'pre-wrap', wordBreak: 'break-word' }}>#{idx + 1} {r.risk_condition}</span>
                                        {(() => {
                                            const isClosed = r.status === 'Closed';
                                            const label = isClosed ? 'CLOSED' : 'OPEN';
                                            return (
                                                <span style={{ fontSize: '10px', fontWeight: 700, padding: '2px 8px', borderRadius: '10px', color: isClosed ? 'var(--success)' : 'var(--accent)', backgroundColor: isClosed ? 'rgba(34,197,94,0.1)' : 'rgba(255,140,36,0.1)' }}>
                                                    {label}
                                                </span>
                                            );
                                        })()}
                                    </div>
                                    {/* Risk detail */}
                                    <div style={{ padding: '12px 14px', display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
                                        <div>
                                            <div style={{ fontSize: '10px', color: 'var(--text-muted)', fontWeight: 600, marginBottom: '2px' }}>Kategori</div>
                                            <div style={{ fontSize: '12px', color: 'var(--text-primary)' }}>{r.category_name || '—'}</div>
                                        </div>
                                        <div>
                                            <div style={{ fontSize: '10px', color: 'var(--text-muted)', fontWeight: 600, marginBottom: '2px' }}>Jenis KTA / TTA</div>
                                            <div style={{ fontSize: '12px', color: 'var(--text-primary)', display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap' }}>
                                                {r.kta_code && r.kta_code !== '—' && (
                                                    <span style={{ fontSize: '10px', fontWeight: 700, padding: '1px 6px', borderRadius: '4px', backgroundColor: '#f1f5f9', color: 'var(--primary)', border: '1px solid #cbd5e1' }}>
                                                        {r.kta_code}
                                                    </span>
                                                )}
                                                <span>{r.kta_name || '—'}</span>
                                            </div>
                                        </div>
                                        <div>
                                            <div style={{ fontSize: '10px', color: 'var(--text-muted)', fontWeight: 600, marginBottom: '2px' }}>Potensi / Konsekuensi</div>
                                            <div style={{ fontSize: '12px', color: 'var(--text-primary)' }}>{r.potency_name || '—'}</div>
                                        </div>
                                        <div>
                                            <div style={{ fontSize: '10px', color: 'var(--text-muted)', fontWeight: 600, marginBottom: '2px' }}>Due Date</div>
                                            {canEditDueDate ? (
                                                (!r.due_date || editingMode?.[r.id]) ? (
                                                    <div style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap' }}>
                                                            <input
                                                                type="date"
                                                                value={editingDueDate?.[r.id] ?? (r.due_date ? String(r.due_date).split('T')[0] : '')}
                                                                min={obs.date ? String(obs.date).split('T')[0] : new Date().toISOString().split('T')[0]}
                                                                onChange={(e) => {
                                                                    setEditingDueDate(prev => ({ ...prev, [r.id]: e.target.value }));
                                                                    setErrorRiskId(prev => ({ ...prev, [r.id]: null }));
                                                                }}
                                                                style={{
                                                                    padding: '4px 8px',
                                                                    border: '1px solid #f59e0b',
                                                                    borderRadius: '6px',
                                                                    fontSize: '11px',
                                                                    backgroundColor: '#fffbeb',
                                                                    color: 'var(--text-primary)',
                                                                    outline: 'none',
                                                                }}
                                                            />
                                                            <button
                                                                type="button"
                                                                disabled={savingRiskId === r.id}
                                                                onClick={() => handleSaveDueDate(r.id)}
                                                                style={{
                                                                    padding: '4px 10px',
                                                                    backgroundColor: 'var(--primary)',
                                                                    color: '#fff',
                                                                    border: 'none',
                                                                    borderRadius: '6px',
                                                                    fontSize: '11px',
                                                                    fontWeight: 600,
                                                                    cursor: savingRiskId === r.id ? 'not-allowed' : 'pointer',
                                                                    opacity: savingRiskId === r.id ? 0.7 : 1,
                                                                }}
                                                            >
                                                                {savingRiskId === r.id ? 'Menyimpan...' : 'Simpan'}
                                                            </button>
                                                            {r.due_date && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => setEditingMode(prev => ({ ...prev, [r.id]: false }))}
                                                                    style={{
                                                                        padding: '4px 8px',
                                                                        backgroundColor: '#e2e8f0',
                                                                        color: '#475569',
                                                                        border: 'none',
                                                                        borderRadius: '6px',
                                                                        fontSize: '11px',
                                                                        cursor: 'pointer',
                                                                    }}
                                                                >
                                                                    Batal
                                                                </button>
                                                            )}
                                                        </div>
                                                        {saveSuccessRiskId === r.id && (
                                                            <span style={{ fontSize: '10px', color: '#16a34a', fontWeight: 600 }}>✓ Due date tersimpan</span>
                                                        )}
                                                        {errorRiskId?.[r.id] && (
                                                            <span style={{ fontSize: '10px', color: '#ef4444' }}>{errorRiskId[r.id]}</span>
                                                        )}
                                                        {!r.due_date && saveSuccessRiskId !== r.id && (
                                                            <span style={{ fontSize: '10px', color: '#b45309', fontWeight: 600 }}>
                                                                ⚠️ Belum ditentukan {isCrs ? '(Dapat diatur oleh CRS/OHS)' : '(Wajib dipilih PJA)'}
                                                            </span>
                                                        )}
                                                    </div>
                                                ) : (
                                                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                                        <span style={{ fontSize: '12px', fontWeight: 600, color: 'var(--text-primary)' }}>
                                                            {new Date(r.due_date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}
                                                        </span>
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                setEditingDueDate(prev => ({ ...prev, [r.id]: String(r.due_date).split('T')[0] }));
                                                                setEditingMode(prev => ({ ...prev, [r.id]: true }));
                                                            }}
                                                            style={{
                                                                fontSize: '10.5px',
                                                                color: 'var(--primary)',
                                                                background: 'none',
                                                                border: 'none',
                                                                cursor: 'pointer',
                                                                padding: '0',
                                                                textDecoration: 'underline',
                                                            }}
                                                        >
                                                            Ubah
                                                        </button>
                                                    </div>
                                                )
                                            ) : (
                                                <div style={{ fontSize: '12px', color: r.due_date ? 'var(--text-primary)' : 'var(--text-muted)' }}>
                                                    {r.due_date ? new Date(r.due_date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'}
                                                </div>
                                            )}
                                        </div>
                                        {r.repair_action && (
                                            <>
                                                <div>
                                                    <div style={{ fontSize: '10px', color: 'var(--text-muted)', fontWeight: 600, marginBottom: '2px' }}>Supervisor PIC</div>
                                                    <div style={{ fontSize: '12px', color: 'var(--text-primary)' }}>{r.supervisor || '—'}</div>
                                                </div>
                                                <div>
                                                    <div style={{ fontSize: '10px', color: 'var(--text-muted)', fontWeight: 600, marginBottom: '2px' }}>Jenis Tindakan Perbaikan</div>
                                                    <div style={{ fontSize: '12px', color: 'var(--text-primary)' }}>{r.type_action || '—'}</div>
                                                </div>
                                                <div style={{ gridColumn: '1 / -1' }}>
                                                    <div style={{ fontSize: '10px', color: 'var(--text-muted)', fontWeight: 600, marginBottom: '4px' }}>Tindakan Perbaikan</div>
                                                    <div style={{ fontSize: '12px', color: 'var(--text-primary)', backgroundColor: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '5px', padding: '8px 10px', whiteSpace: 'pre-wrap', wordBreak: 'break-word', lineHeight: 1.5 }}>{r.repair_action}</div>
                                                </div>
                                            </>
                                        )}
                                    </div>
                                    {/* File attachments */}
                                    <div style={{ padding: '0 14px 12px' }}>
                                        <RiskFiles files={r.files} type="Temuan Risiko"      onPreview={handlePreview} />
                                        <RiskFiles files={r.files} type="Tindakan Perbaikan" onPreview={handlePreview} />
                                        <RiskFiles
                                            files={r.files}
                                            type="Tindakan Perbaikan (PICA)"
                                            label="Lampiran Tindakan Perbaikan (dari PICA)"
                                            badge="PICA"
                                            picaInfo={r.pica}
                                            onPreview={handlePreview}
                                        />
                                    </div>
                                </div>
                            ))}
                        </div>
                    </SectionCard>
                    </div>
                ) : (
                    obs?.type !== 'Hazard Report' && (
                        <SectionCard icon={AlertCircle} iconColor="var(--text-muted)" title="Perilaku / Kondisi Beresiko yang Diamati">
                            <span style={{ fontSize: '12px', color: 'var(--text-muted)', fontStyle: 'italic' }}>
                                Tidak ada perilaku / kondisi berisiko yang diamati.
                            </span>
                        </SectionCard>
                    )
                )}

                {/* Anggota Tim */}
                {members?.length > 0 && (
                    <SectionCard icon={Users} title={`Anggota Tim (${members.length})`}>
                        <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
                            {members.map(m => (
                                <div key={m.id} style={{ display: 'flex', alignItems: 'center', gap: '8px', padding: '7px 12px', backgroundColor: '#f8fafc', border: '1px solid var(--border-color)', borderRadius: '8px' }}>
                                    <div style={{ width: '26px', height: '26px', borderRadius: '50%', backgroundColor: 'var(--primary, #153B73)', color: '#fff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '10px', fontWeight: 700, flexShrink: 0 }}>
                                        {(m.employee_name || '?')[0]?.toUpperCase()}
                                    </div>
                                    <div>
                                        <div style={{ fontSize: '11px', fontWeight: 600, color: 'var(--text-primary)' }}>{m.employee_name || '—'}</div>
                                        <div style={{ fontSize: '10px', color: 'var(--text-muted)' }}>{m.type}</div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </SectionCard>
                )}
            </div>

            {previewFile && (
                <BlobPreviewModal
                    attachment={previewFile}
                    onClose={() => setPreviewFile(null)}
                />
            )}
        </>
    );
}

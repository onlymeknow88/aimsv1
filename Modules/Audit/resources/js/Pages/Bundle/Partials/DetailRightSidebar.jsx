import { Circle } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';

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

// Right sidebar halaman Detail Audit ala DocumentSystem Maker/Detail:
// kartu tahapan (navigasi) + kartu status. 2 kolom bersama konten utama.
export function auditSubNav(category, base, id) {
    const isSMKP = (category || '').toUpperCase() === 'SMKP';
    return [
        { seg: '', label: 'Informasi Umum' },
        ...(isSMKP ? [{ seg: 'location', label: 'Master Lokasi' }] : []),
        { seg: 'plan', label: 'Rencana Audit' },
        { seg: 'schedule', label: 'Susunan Kegiatan' },
        ...(isSMKP ? [
            { seg: 'report', label: 'Berita Acara Tahap Awal' },
            { seg: 'method', label: 'Metode dan Sampel' },
        ] : []),
        { seg: 'criteria', label: 'Kriteria Audit' },
        { seg: 'conformance', label: 'Kesesuaian' },
        { seg: 'non-conformance', label: 'Ketidaksesuaian' },
        { seg: 'fix-plan', label: 'Rencana Tindak Lanjut' },
        { seg: 'fix-recommendation', label: 'Rekomendasi dan OFI' },
        ...(isSMKP ? [
            { seg: 'notice-letter', label: 'Surat Pemberitahuan' },
            { seg: 'opening', label: 'Daftar Hadir Pembukaan' },
            { seg: 'closing', label: 'Daftar Hadir Penutupan' },
            { seg: 'response', label: 'Respon Audit' },
            { seg: 'report-result', label: 'Laporan Hasil' },
            { seg: 'attachment', label: 'Lampiran Lainnya' },
        ] : [
            { seg: 'notice-letter', label: 'Surat Pemberitahuan' },
            { seg: 'response-audit', label: 'Respon Audit' },
            { seg: 'report-result', label: 'Laporan Hasil' },
            { seg: 'opening-attendance', label: 'Daftar Hadir Pembukaan' },
            { seg: 'closing-attendance', label: 'Daftar Hadir Penutupan' },
            { seg: 'another-attachment', label: 'Lampiran Lainnya' },
        ]),
    ].map((n) => ({
        ...n,
        href: n.seg ? `${base}/detail/${id}/${n.seg}` : `${base}/detail/${id}`,
    }));
}

export default function DetailRightSidebar({ category, base, id, audit: auditProp, activeSeg = '', progress: progressProp, statusText = '', statusColor = '#64748b', statusBg = '#f1f5f9' }) {
    const nav = auditSubNav(category, base, id);
    const [fetched, setFetched] = useState(null);
    const [showStages, setShowStages] = useState(false);

    useEffect(() => {
        if (!auditProp) {
            axios.get(`/api/audit/bundles/${id}`)
                .then((res) => setFetched(res.data?.result ?? null))
                .catch(() => {});
        }
    }, [id, auditProp]);

    const audit = auditProp ?? fetched;
    const progress = progressProp ?? audit?.progress ?? 0;

    return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
            <div style={card}>
                <h4 style={sectionTitle}>Status Audit</h4>
                <div style={{ display: 'flex', flexDirection: 'column', gap: '10px', fontSize: '12px' }}>
                    <span style={{ fontSize: '11px', fontWeight: 700, backgroundColor: statusBg, color: statusColor, padding: '4px 10px', borderRadius: '12px', alignSelf: 'flex-start' }}>
                        {statusText || audit?.status}
                    </span>
                    <div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '11px', color: 'var(--text-secondary)', marginBottom: '4px' }}>
                            <span>Progress</span>
                            <strong style={{ color: 'var(--text-primary)' }}>{progress} %</strong>
                        </div>
                        <div style={{ height: '6px', borderRadius: '3px', backgroundColor: '#f1f5f9', overflow: 'hidden' }}>
                            <div style={{ width: `${Math.min(100, Math.max(0, Number(progress) || 0))}%`, height: '100%', backgroundColor: 'var(--primary)' }} />
                        </div>
                        {(audit?.progress_detail ?? []).length > 0 && (
                            <div style={{ marginTop: '6px' }}>
                                <button onClick={() => setShowStages((v) => !v)} style={{ background: 'none', border: 'none', cursor: 'pointer', fontSize: '10px', fontWeight: 700, color: 'var(--primary)', padding: 0 }}>
                                    {showStages ? 'Sembunyikan rincian' : 'Lihat rincian per tahapan'}
                                </button>
                                {showStages && (
                                    <div style={{ display: 'flex', flexDirection: 'column', gap: '3px', marginTop: '6px' }}>
                                        {(audit.progress_detail ?? []).filter((s) => s.pct !== null && s.pct !== undefined).map((s) => (
                                            <div key={s.key} style={{ display: 'flex', justifyContent: 'space-between', fontSize: '10px', color: 'var(--text-secondary)' }}>
                                                <span>{s.label}</span>
                                                <strong style={{ color: Number(s.pct) === 100 ? 'var(--success)' : 'var(--text-primary)' }}>{s.pct} %</strong>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                    <div style={{ fontSize: '11px', color: 'var(--text-secondary)' }}>
                        {audit?.company?.company_name ?? '-'}
                    </div>
                </div>
            </div>

            <div style={card}>
                <h4 style={sectionTitle}>Tahapan Audit</h4>
                <div style={{ display: 'flex', flexDirection: 'column', gap: 0 }}>
                    {nav.map((n, idx) => {
                        const active = (n.seg || '') === (activeSeg || '');
                        return (
                            <div key={n.seg || 'info'} style={{ display: 'flex', gap: '10px', alignItems: 'flex-start' }}>
                                <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', flexShrink: 0 }}>
                                    <div style={{
                                        width: '20px', height: '20px', borderRadius: '50%', zIndex: 1,
                                        backgroundColor: active ? 'var(--primary)' : '#e2e8f0',
                                        border: '2px solid ' + (active ? 'var(--primary)' : '#e2e8f0'),
                                        display: 'flex', alignItems: 'center', justifyContent: 'center',
                                    }}>
                                        {active
                                            ? <div style={{ width: '8px', height: '8px', borderRadius: '50%', backgroundColor: '#fff' }} />
                                            : <Circle size={8} color="#94a3b8" />}
                                    </div>
                                    {idx < nav.length - 1 && (
                                        <div style={{ width: '2px', height: '18px', backgroundColor: '#e2e8f0' }} />
                                    )}
                                </div>
                                <div style={{ paddingBottom: '10px' }}>
                                    <a
                                        href={n.href}
                                        aria-current={active ? 'page' : undefined}
                                        style={{ fontSize: '11px', fontWeight: active ? 700 : 500, color: active ? 'var(--primary)' : 'var(--text-secondary)', textDecoration: 'none' }}
                                    >
                                        {n.label}
                                    </a>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}

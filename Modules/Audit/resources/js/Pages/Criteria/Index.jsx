import { Head, router } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import React, { useEffect, useMemo, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';

const roman = (n) => {
    const map = [[10, 'X'], [9, 'IX'], [5, 'V'], [4, 'IV'], [1, 'I']];
    let out = '';
    let num = n;
    map.forEach(([v, s]) => { while (num >= v) { out += s; num -= v; } });
    return out;
};

const codeOf = (title) => (title ?? '').split(' ')[0];
const nameOf = (title) => (title ?? '').split(' ').slice(1).join(' ');

// Status persis blade criteria-audit/index.blade.php:441-497 (murni, tanpa side-effect).
// Rekursif agar level ISO ke-4+ ikut terhitung.
const descendants = (s) => {
    const out = [];
    (s.children ?? []).forEach((k) => {
        out.push(k);
        out.push(...descendants(k));
    });
    return out;
};
const leafStatus = (s) => {
    const all = descendants(s);
    if (all.length > 0) {
        const scored = all.filter((k) => k.point !== null && k.point !== undefined);
        if (scored.length === 0) return '';
        if (all.some((k) => k.is_critical)) return 'Kritikal';
        const sumP = all.reduce((a, k) => a + Number(k.point ?? 0), 0);
        const sumM = all.reduce((a, k) => a + Number(k.max_point ?? 0), 0);
        if (sumP === sumM) return '';
        if (sumM !== 0 && (sumP / sumM) * 100 > 50) return 'Minor';
        return 'Mayor';
    }
    if (s.is_critical) return 'Kritikal';
    if (s.point === null || s.point === undefined) return '';
    if (Number(s.point) === Number(s.max_point)) return '';
    if (Number(s.max_point) !== 0 && (Number(s.point) / Number(s.max_point)) * 100 < 50) return 'Mayor';
    const locs = s.locations ?? [];
    if (locs.length > 0) {
        const non = locs.filter((l) => (l.status ?? '').toLowerCase() === 'non confirmance').length;
        if ((non / locs.length) * 100 > 30) return 'Mayor';
    }
    return 'Minor';
};

export default function CriteriaIndex({ category, base, id }) {
    const [payload, setPayload] = useState(null);
    const [audit, setAudit] = useState(null);
    const [loading, setLoading] = useState(true);
    const isSMKP = category === 'SMKP';

    const fetchAll = React.useCallback(() => {
        Promise.all([
            axios.get(`/api/audit/bundles/${id}/criteria`),
            axios.get(`/api/audit/bundles/${id}`),
        ]).then(([critRes, bundleRes]) => {
            setPayload(critRes.data?.result);
            setAudit(bundleRes.data?.result);
        }).finally(() => setLoading(false));
    }, [id]);

    useEffect(() => {
        fetchAll();
        // Navigasi balik Inertia tidak me-remount halaman (efek [id] tidak
        // refire) sehingga daftar basi; muat ulang saat tab kembali fokus.
        // (Regresi UAT: nilai tidak berubah sampai refresh manual.)
        const onVisible = () => { if (document.visibilityState === 'visible') fetchAll(); };
        const onPageShow = () => fetchAll();
        document.addEventListener('visibilitychange', onVisible);
        window.addEventListener('pageshow', onPageShow);
        return () => {
            document.removeEventListener('visibilitychange', onVisible);
            window.removeEventListener('pageshow', onPageShow);
        };
    }, [fetchAll]);

    const computed = useMemo(() => {
        let totalMax = 0, totalVal = 0, totalPoint = 0, totalScore = 0;
        let critical = 0, mayor = 0, minor = 0;
        const rows = (payload?.criteria ?? []).map((c, ci) => {
            let cMax = 0, cPoint = 0, rowCount = 1;
            (c.sub_criteria ?? []).forEach((s) => {
                // rowspan blade = elements()->count()+1, di mana elements =
                // SEMUA sub (termasuk children), bukan cuma top-level
                rowCount += 1 + descendants(s).length;
                const all = descendants(s);
                if (all.length > 0) {
                    all.forEach((k) => {
                        cMax += Number(k.target_point ?? 0);
                        cPoint += Number(k.point ?? 0);
                    });
                } else {
                    cMax += Number(s.target_point ?? 0);
                    cPoint += Number(s.point ?? 0);
                }
                const st = leafStatus(s);
                if (st === 'Kritikal') critical += 1;
                else if (st === 'Mayor') mayor += 1;
                else if (st === 'Minor') minor += 1;
            });
            const score = cMax !== 0 ? (cPoint / cMax) * Number(c.element_value ?? 0) : 0;
            totalMax += cMax;
            totalVal += Number(c.element_value ?? 0);
            totalPoint += cPoint;
            totalScore += score;
            return { c, ci, cMax, cPoint, score, rowCount };
        });
        return { rows, totalMax, totalVal, totalPoint, totalScore, critical, mayor, minor };
    }, [payload]);

    if (loading) {
        return (<><Head title="Kriteria Audit" /><PageLoader title="Memuat kriteria..." /></>);
    }

    const goTo = (subId) => router.visit(`${base}/detail/${id}/criteria/${subId}`);
    const { rows, totalMax, totalVal, totalPoint, totalScore, critical, mayor, minor } = computed;
    const r2 = (n) => Math.round(n * 100) / 100;

    // Agregat rekursif poin (max_point/point) dari seluruh turunan node,
    // sejajar computed. Leaf menampilkan nilainya sendiri.
    const isLeaf = (node) => ((node.children ?? []).length === 0);
    const sumField = (node, field) => {
        const kids = node.children ?? [];
        if (kids.length === 0) return node[field] ?? null;
        return kids.reduce((a, k) => a + (Number(sumField(k, field)) || 0), 0);
    };
    const hasScored = (node) => {
        const kids = node.children ?? [];
        return isLeaf(node) ? (node.point !== null && node.point !== undefined) : kids.some(hasScored);
    };

    // Baris child rekursif (ISO mencapai level 4+); layout sel persis blade.
    // Tombol nilai hanya di leaf (tanpa anak) ber-has_point — intermediate
    // bersifat agregat (ditolak guard API).
    const renderChildRows = (kids) => (kids ?? []).flatMap((k) => {
        const leaf = isLeaf(k);
        return [
            <tr key={k.id}>
                <td style={td}>{codeOf(k.title)}</td>
                <td style={td}>
                    {nameOf(k.title)}{' '}
                    {leaf && !!k.has_point && (
                        <button onClick={() => goTo(k.id)} style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: 'var(--primary)' }} aria-label="Nilai">
                            <Pencil size={13} />
                        </button>
                    )}
                </td>
                <td style={td} />
                <td style={td} />
                <td style={{ ...td, textAlign: 'center' }}>{sumField(k, 'max_point') ?? '-'}</td>
                <td style={td} />
                <td style={{ ...td, textAlign: 'center' }}>{hasScored(k) ? sumField(k, 'point') : '-'}</td>
                <td style={td} />
                <td style={td} />
                <td style={td} />
            </tr>,
            ...renderChildRows(k.children ?? []),
        ];
    });

    const infoRow = (label, value) => (
        <div style={{ display: 'grid', gridTemplateColumns: '160px 1fr', fontSize: '12px', padding: '2px 0' }}>
            <span>{label}</span>
            <span>: {value}</span>
        </div>
    );

    const th = { padding: '8px', textAlign: 'center', backgroundColor: '#F5F5F5', border: '1px solid #ddd', fontSize: '11px' };
    const td = { padding: '6px 8px', border: '1px solid #ddd', fontSize: '12px', verticalAlign: 'top' };
    const dateFmt = (v) => (v ? new Date(v).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '-');

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="criteria">
            <Head title="Kriteria Audit" />
            <h3 style={{ textAlign: 'center', fontSize: '17px', fontWeight: 800, margin: '0 0 16px' }}>PEMENUHAN TERHADAP POIN {category}</h3>
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'auto', marginBottom: '16px' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                    <thead>
                        <tr>
                            <th style={th}>No</th>
                            <th style={th}>Elemen</th>
                            <th style={th}>Point Max</th>
                            <th style={th}>Bobot Elemen</th>
                            <th style={th}>Point Pemenuhan</th>
                            <th style={th}>Skor Audit</th>
                            <th style={th}>Persentase Pemenuhan Elemen</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map(({ c, ci, cMax, cPoint, score }) => (
                            <tr key={c.id}>
                                <td style={{ ...td, textAlign: 'center' }}>{isSMKP ? roman(ci + 1) : ci + 1}</td>
                                <td style={td}>{nameOf(c.title)}</td>
                                <td style={{ ...td, textAlign: 'center' }}>{cMax}</td>
                                <td style={{ ...td, textAlign: 'center' }}>{c.element_value}%</td>
                                <td style={{ ...td, textAlign: 'center' }}>{cPoint}</td>
                                <td style={{ ...td, textAlign: 'center' }}>{r2(score)}%</td>
                                <td style={{ ...td, textAlign: 'center' }}>{cMax !== 0 ? r2((cPoint / cMax) * 100) : 0}%</td>
                            </tr>
                        ))}
                        <tr>
                            <td style={td} colSpan={2}><strong>Total:</strong></td>
                            <td style={{ ...td, textAlign: 'center' }}>{totalMax}</td>
                            <td style={{ ...td, textAlign: 'center' }}>{totalVal}%</td>
                            <td style={{ ...td, textAlign: 'center' }}>{totalPoint}</td>
                            <td style={{ ...td, textAlign: 'center' }}>{r2(totalScore)}%</td>
                            <td style={td} />
                        </tr>
                    </tbody>
                </table>
            </div>

            <h3 style={{ textAlign: 'center', fontSize: '17px', fontWeight: 800, margin: '0 0 16px' }}>KRITERIA AUDIT</h3>
            {infoRow('Judul', audit?.title)}
            {infoRow('Nama Perusahaan', audit?.company?.company_name)}
            {infoRow('Tanggal Audit', `${dateFmt(audit?.start_at)} - ${dateFmt(audit?.end_at)}`)}
            {infoRow('Progress', `${audit?.progress ?? 0} %`)}

            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'auto', marginTop: '16px' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                    <thead>
                        <tr>
                            <th style={th} rowSpan={2}>No</th>
                            <th style={th} rowSpan={2} colSpan={3}>Kriteria</th>
                            <th style={th} rowSpan={2}>Nilai Elemen %</th>
                            <th style={th} rowSpan={2}>Nilai Sub Elemen</th>
                            <th style={th} rowSpan={2}>Nilai Sub sub Elemen</th>
                            <th style={th} colSpan={4}>Nilai Audit</th>
                            <th style={th} rowSpan={2}>Status</th>
                        </tr>
                        <tr>
                            <th style={th}>Nilai Sub Elemen</th>
                            <th style={th}>Nilai sub sub elemen</th>
                            <th style={th}>Total Nilai Elemen</th>
                            <th style={th}>Presentase Nilai Elemen</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map(({ c, ci, cMax, cPoint, rowCount }) => (
                            <React.Fragment key={c.id}>
                                <tr>
                                    <td style={{ ...td, textAlign: 'center' }} rowSpan={rowCount}>
                                        {isSMKP ? roman(ci + 1) : ci + 1}
                                    </td>
                                    <td style={td} colSpan={3}>{nameOf(c.title)}</td>
                                    <td style={{ ...td, textAlign: 'center' }}>{c.element_value}%</td>
                                    <td style={td} />
                                    <td style={td} />
                                    <td style={td} />
                                    <td style={td} />
                                    <td style={{ ...td, textAlign: 'center' }}>{cPoint}</td>
                                    <td style={{ ...td, textAlign: 'center' }}>{cMax !== 0 ? `${r2((cPoint / cMax) * 100)}%` : '0%'}</td>
                                    <td style={td} />
                                </tr>
                                {(c.sub_criteria ?? []).map((s) => {
                                    const kids = s.children ?? [];
                                    const descCount = descendants(s).length;
                                    return (
                                        <React.Fragment key={s.id}>
                                            <tr>
                                                <td style={td} rowSpan={descCount + 1}>{codeOf(s.title)}</td>
                                                <td style={td} colSpan={2}>
                                                    {nameOf(s.title)}{' '}
                                                    {isLeaf(s) && !!s.has_point && (
                                                        <button onClick={() => goTo(s.id)} style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: 'var(--primary)' }} aria-label="Nilai">
                                                            <Pencil size={13} />
                                                        </button>
                                                    )}
                                                </td>
                                                <td style={td} />
                                                <td style={{ ...td, textAlign: 'center' }}>
                                                    {sumField(s, 'max_point') ?? '-'}
                                                </td>
                                                <td style={td} />
                                                <td style={{ ...td, textAlign: 'center' }}>
                                                    {hasScored(s) ? sumField(s, 'point') : '-'}
                                                </td>
                                                <td style={td} />
                                                <td style={td} />
                                                <td style={td} />
                                                <td style={{ ...td, textAlign: 'center' }}>{leafStatus(s)}</td>
                                            </tr>
                                            {renderChildRows(kids)}
                                        </React.Fragment>
                                    );
                                })}
                            </React.Fragment>
                        ))}
                    </tbody>
                </table>
            </div>
            <div style={{ fontSize: '12px', marginTop: '12px', display: 'flex', flexDirection: 'column', gap: '4px' }}>
                <div style={{ display: 'grid', gridTemplateColumns: '160px 1fr' }}><span>Jumlah Temuan Kritikal</span><span>: {critical}</span></div>
                <div style={{ display: 'grid', gridTemplateColumns: '160px 1fr' }}><span>Jumlah Temuan Mayor</span><span>: {mayor}</span></div>
                <div style={{ display: 'grid', gridTemplateColumns: '160px 1fr' }}><span>Jumlah Temuan Minor</span><span>: {minor}</span></div>
            </div>
        </AuditDetailLayout>
    );
}

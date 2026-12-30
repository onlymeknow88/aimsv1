import { Head } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import SearchableSelect from '@/Components/SearchableSelect';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';

const S = {
    label: { fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' },
    input: { width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box' },
    title: { fontSize: '13px', fontWeight: 700, color: 'var(--primary)', marginBottom: '16px', borderBottom: '1px solid var(--border-color)', paddingBottom: '8px', marginTop: '24px' },
};
const grid2 = { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' };

const LAIK = [
    ['organizational_profile', 'Informasi untuk Pengembangan Program Audit: Profil Organisasi'],
    ['risk_profile', 'Informasi untuk Pengembangan Program Audit: Profil Risiko'],
    ['safety_performance_data', 'Informasi untuk Pengembangan Program Audit: Data Kinerja Keselamatan Pertambangan pada Periode Audit'],
    ['auditi_collaboration', 'Kerjasama dari Auditi'],
    ['time_availability', 'Ketersediaan Waktu'],
    ['other_resources_availability', 'Ketersediaan Sumberdaya lainnya'],
    ['fulfillment_of_safety', 'Pemenuhan Persyaratan Keselamatan dan Keamanan'],
];
const ELEMENTS = [
    [1, 'Elemen I Kebijakan'],
    [2, 'Elemen II Perencanaan'],
    [3, 'Elemen III Organisasi dan Personel'],
    [4, 'Elemen IV Implementasi'],
    [5, 'Elemen V Pemantauan, Evaluasi, dan Tindak Lanjut'],
    [6, 'Elemen VI Dokumentasi'],
    [7, 'Elemen VII Tinjauan Manajemen dan Peningkatan Kinerja'],
];
const YEAR_FIELDS = [
    ['risk_of_present_year', 'Tahun Risiko Kini'],
    ['risk_of_future_year', 'Tahun Risiko Mendatang'],
    ['trend_factor_year', 'Tahun Trend Faktor'],
    ['trend_location_year', 'Tahun Trend Lokasi'],
    ['trend_activity_year', 'Tahun Trend Kegiatan'],
    ['trend_position_year', 'Tahun Trend Jabatan'],
    ['trend_deviation_year', 'Tahun Trend Deviasi'],
    ['trend_factors_causing_year', 'Tahun Trend Penyebab'],
    ['mining_equipment_work_year', 'Tahun Kinerja Peralatan'],
    ['key_leading_indicator_year', 'Tahun Key Leading Indicator'],
    ['internal_audit_year', 'Tahun Audit Internal'],
    ['previous_period_year', 'Tahun Periode Sebelumnya'],
    ['internal_audit_verification_year', 'Tahun Verifikasi Audit Internal'],
    ['achievement_assessment_verification_year', 'Tahun Verifikasi Penilaian'],
];
const DOC_NUMBERS = [
    ['sampling_plan_number', 'Nomor Rencana Sampling'],
    ['audit_conformity_number', 'Nomor Kesesuaian Audit'],
    ['audit_non_conformity_number', 'Nomor Ketidaksesuaian Audit'],
    ['non_conformity_recapitulation_number', 'Nomor Rekap Ketidaksesuaian'],
    ['follow_up_plan_number', 'Nomor Rencana Tindak Lanjut'],
    ['recommendation_number', 'Nomor Rekomendasi'],
    ['meeting_recording_number', 'Nomor Berita Acara Rapat'],
];

// FIX-023/024 UAT (Ref 11-18): tabel dinamis Bagian B & Masukan Pemangku Kepentingan.
// Struktur disamakan persis dengan newaims Smkp/ImplementationReport.
const RISK_COLS = [['activity', 'Kegiatan'], ['risk', 'Risiko'], ['risk_value', 'Nilai Risiko']];
const DATA_TABLES = [
    { key: 'top_risks_present', title: 'Data Top Risks Aspek Keselamatan Pertambangan (Present)', cols: RISK_COLS },
    { key: 'top_risks_future', title: 'Data Top Risks Aspek Keselamatan Pertambangan (Future)', cols: RISK_COLS },
    { key: 'trend_faktor', title: 'Data Trend Faktor Penyebab Near Miss, Property Damage, Kejadian Berbahaya, dan/atau Kecelakaan', cols: [['factor', 'Faktor Penyebab Dominan']] },
    { key: 'trend_lokasi', title: 'Data Trend Lokasi Terjadinya Near Miss, Property Damage, Kejadian Berbahaya, dan/atau Kecelakaan', cols: [['location', 'Lokasi']] },
    { key: 'trend_kegiatan', title: 'Data Trend Jenis Kegiatan terkait Kejadian', cols: [['activity', 'Jenis Kegiatan']] },
    { key: 'trend_jabatan', title: 'Data Trend Jenis Jabatan terkait Kejadian', cols: [['position', 'Jenis Jabatan']] },
    { key: 'trend_deviasi', title: 'Data Trend Deviasi Keselamatan Pertambangan berdasarkan Hasil Temuan Inspeksi', cols: [['deviation', 'Deviasi Penerapan Keselamatan Pertambangan Hasil Inspeksi']] },
    { key: 'trend_pak', title: 'Data Trend Faktor Penyebab Kejadian Akibat Penyakit Tenaga Kerja dan/atau Penyakit Akibat Kerja', cols: [['causing', 'Faktor Penyebab Dominan']] },
    { key: 'equipment', title: 'Data Unjuk Kerja Peralatan Pertambangan', cols: [['equipment', 'Jenis Peralatan'], ['physical_availability', 'Physical Availability'], ['mechanical_availability', 'Mechanical Availability']] },
    { key: 'kli', title: 'Data Capaian Key Leading Indicator', cols: [['key_leading_indicator', 'Key Leading Indicator'], ['status', 'Status Pencapaian']] },
];
const STAKEHOLDER_TABLE = { key: 'stakeholder_inputs', title: 'Daftar Masukan Pemangku Kepentingan terkait Audit Internal SMKP', cols: [['stakeholder_input', 'Masukan dari Pemangku Kepentingan']] };
const STAKEHOLDER_HINTS = [
    'Perintah, Larangan, Petunjuk dari Inspektur Tambang yang dituliskan di Buku Tambang',
    'Masukan dari Kegiatan Pembinaan dari Direktorat Teknik dan Lingkungan Mineral dan Batubara',
    'Masukan dari Komite Keselamatan Pertambangan',
    'Masukan dari pemegang IUP selaku pemberi kerja (bagi pemegang IUJP)',
    'Masukan dari Serikat Pekerja',
    'Evaluasi terhadap Trend Pengaduan dari Masyarakat',
];
// Lampiran I: 5 baris baku Data Audit Internal (kolom Keterangan -> data_audit_1..5).
const PREV_AUDIT_ROWS = [
    [1, 'Capaian Nilai Audit'],
    [2, 'Status Penyelesaian Tindak Lanjut Audit untuk Ketidaksesuaian Kategori Kritikal'],
    [3, 'Status Penyelesaian Tindak Lanjut Audit untuk Ketidaksesuaian Kategori Mayor'],
    [4, 'Status Penyelesaian Tindak Lanjut Audit untuk Ketidaksesuaian Kategori Minor'],
    [5, 'Catatan Hasil Evaluasi dari Instansi Pembina Sektor'],
];

function RepeaterTable({ title, cols, rows, onChange }) {
    const list = rows ?? [];
    const setCell = (i, k, v) => onChange(list.map((r, j) => (j === i ? { ...r, [k]: v } : r)));
    return (
        <div style={{ marginTop: '16px' }}>
            <label style={{ ...S.label, fontSize: '12px' }}>{title} <span style={{ color: '#dc2626' }}>*</span></label>
            <div style={{ border: '1px solid var(--border-color)', borderRadius: '8px', overflow: 'hidden' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
                    <thead>
                        <tr style={{ backgroundColor: '#f8fafc', textAlign: 'left' }}>
                            <th style={{ padding: '8px 10px', width: '36px' }}>No</th>
                            {cols.map(([k, label]) => (<th key={k} style={{ padding: '8px 10px' }}>{label}</th>))}
                            <th style={{ padding: '8px 10px', width: '60px' }} />
                        </tr>
                    </thead>
                    <tbody>
                        {list.map((r, i) => (
                            <tr key={i} style={{ borderTop: '1px solid var(--border-color)' }}>
                                <td style={{ padding: '6px 8px', textAlign: 'center' }}>{i + 1}</td>
                                {cols.map(([k]) => (
                                    <td key={k} style={{ padding: '6px 8px' }}>
                                        <input value={r?.[k] ?? ''} onChange={(e) => setCell(i, k, e.target.value)} style={{ ...S.input, padding: '6px 10px' }} />
                                    </td>
                                ))}
                                <td style={{ padding: '6px 8px', textAlign: 'center' }}>
                                    <button type="button" onClick={() => onChange(list.filter((_, j) => j !== i))} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#ef4444', fontSize: '12px', fontWeight: 700 }}>Hapus</button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <button type="button" onClick={() => onChange([...list, {}])} style={{ marginTop: '8px', padding: '6px 12px', border: '1px solid var(--primary)', background: '#fff', color: 'var(--primary)', borderRadius: '6px', fontSize: '11px', fontWeight: 600, cursor: 'pointer' }}>
                + Tambah Baris
            </button>
        </div>
    );
}

const EMPTY_FORM = {
    company_id: '', permission_type: '', commodity_type: '',
    total_man_power: '', audit_risk_severity_id: '',
    head_company_id: '', appointment_letter_number: '', letter_date: '',
    audited_company_id: '', initial_contact_date: '', media: '',
    auditi_delegation: '', auditi_delegation_position: '',
    determination_of_eligibility_date: '', eligibility_status: '',
    adequacy_company_id: '', evaluation_of_documentation: '',
    audited_company_id_2: '', proven_by: '', company_form_number: '',
    initial_implementation_date: '',
};

export default function ReportIndex({ category, base, id }) {
    const [report, setReport] = useState(null);
    const [master, setMaster] = useState({ companies: [], risk_severities: [], safety_performances: [], adjustment_factors: [] });
    const [form, setForm] = useState(EMPTY_FORM);
    const [safetyVals, setSafetyVals] = useState({});
    const [adjVals, setAdjVals] = useState({});
    const [calc, setCalc] = useState(null);
    const [teamCount, setTeamCount] = useState(1);
    const [auditInfo, setAuditInfo] = useState({ start_at: '', end_at: '' });
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);

    const fetchAll = () => {
        Promise.all([
            axios.get(`/api/audit/bundles/${id}/report`),
            axios.get('/api/audit/master-data'),
            axios.get(`/api/audit/bundles/${id}`),
        ]).then(([reportRes, masterRes, bundleRes]) => {
            const mod = reportRes.data?.result;
            setReport(mod);
            const d = mod?.detail ?? {};
            const next = { ...EMPTY_FORM };
            Object.keys(EMPTY_FORM).forEach((k) => {
                const v = d[k];
                next[k] = (v === null || v === undefined) ? '' : (String(k).includes('date') && v ? String(v).substring(0, 10) : v);
            });
            YEAR_FIELDS.forEach(([k]) => { next[k] = d[k] ?? ''; });
            ELEMENTS.forEach(([i]) => { next[`element_${i}`] = d[`element_${i}`] ?? ''; });
            LAIK.forEach(([k]) => { next[k] = d[k] ?? ''; });
            next.tahap2_unlocked = !!d.tahap2_unlocked;
            next.certified_reduction = !!d.certified_reduction;
            for (let i = 1; i <= 5; i++) next[`data_audit_${i}`] = d[`data_audit_${i}`] ?? '';
            DOC_NUMBERS.forEach(([k]) => { next[k] = d[k] ?? ''; });
            setForm(next);
            const sv = {};
            (d.safety_performances ?? []).forEach((s) => { sv[s.id] = s.pivot?.value ?? ''; });
            setSafetyVals(sv);
            const av = {};
            (d.adjustment_factors ?? []).forEach((a) => { av[a.id] = a.pivot?.value ?? ''; });
            setAdjVals(av);
            setDataTables(d.data_tables ?? {});
            setMaster(masterRes.data?.result ?? {});
            setTeamCount(Math.max(1, (bundleRes.data?.result?.auditors ?? []).length));
            setAuditInfo({
                start_at: bundleRes.data?.result?.start_at ?? '',
                end_at: bundleRes.data?.result?.end_at ?? '',
            });
        }).finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, [id]);

    const set = (f, v) => setForm((p) => ({ ...p, [f]: v }));

    // FIX-025 UAT Ref 2: hitung otomatis saat Manpower / Kelas Risiko /
    // Faktor Penyesuaian berubah (tanpa tombol manual).
    useEffect(() => {
        if (!form.total_man_power || !form.audit_risk_severity_id) { setCalc(null); return; }
        const adjCount = Object.values(adjVals ?? {}).filter((v) => String(v) === '1').length;
        const t = setTimeout(() => {
            axios.get('/api/audit/manday-calc', {
                params: { manPower: form.total_man_power, severity: form.audit_risk_severity_id, auditor: teamCount, adjustment: adjCount, reduction: form.certified_reduction ? 1 : 0 },
            }).then((res) => setCalc(res.data?.result)).catch(() => setCalc(null));
        }, 500);
        return () => clearTimeout(t);
    }, [form.total_man_power, form.audit_risk_severity_id, form.certified_reduction, adjVals, teamCount]);

    const [notice, setNotice] = useState({ ok: '', err: '' });
    const [dataTables, setDataTables] = useState({});
    const setTableRows = (key, rows) => setDataTables((p) => ({ ...p, [key]: rows }));
    const savePayload = () => {
        const tables = {};
        Object.entries(dataTables ?? {}).forEach(([k, rows]) => {
            const kept = (rows ?? []).filter((r) => Object.values(r ?? {}).some((v) => (v ?? '') !== ''));
            if (kept.length > 0) tables[k] = kept;
        });
        return {
            ...form,
            total_man_power: form.total_man_power ? Number(form.total_man_power) : null,
            safety_values: safetyVals,
            adjustment_values: adjVals,
            data_tables: tables,
        };
    };
    // Tombol eksplisit Lanjut Audit Tahap 2 (Ref 9).
    const unlockTahap2 = () => {
        setSaving(true);
        setNotice({ ok: '', err: '' });
        axios.put(`/api/audit/bundles/${id}/report`, { ...savePayload(), unlock_tahap2: true })
            .then(() => { setNotice({ ok: 'Tahap 2 dibuka. Bagian 3 dapat dilengkapi.', err: '' }); fetchAll(); })
            .catch((e) => setNotice({ ok: '', err: e?.response?.data?.message ?? 'Gagal membuka Tahap 2' }))
            .finally(() => setSaving(false));
    };
    const save = () => {
        setSaving(true);
        setNotice({ ok: '', err: '' });
        axios.put(`/api/audit/bundles/${id}/report`, savePayload()).then(() => { setNotice({ ok: 'Tersimpan.', err: '' }); fetchAll(); })
            .catch((e) => setNotice({ ok: '', err: e?.response?.data?.message ?? 'Gagal menyimpan' }))
            .finally(() => setSaving(false));
    };

    if (loading) {
        return (<><Head title="Berita Acara Tahap Awal" /><PageLoader title="Memuat laporan..." /></>);
    }

    const companies = (master.companies ?? []).map((c) => ({ id: c.id, name: c.name }));
    const d = report?.detail ?? {};

    // FIX-010 UAT: status otomatis hanya tampil bila SELURUH dropdown
    // penentu sudah terisi; selama ada yang kosong -> '' (belum ditentukan).
    const laikVals = LAIK.map(([k]) => form[k] ?? '');
    const laikComplete = laikVals.every((v) => v !== '');
    const laikStatus = !laikComplete ? '' : (laikVals.includes('Tidak Tersedia') ? 'Tidak Layak' : 'Layak');
    const elVals = ELEMENTS.map(([i]) => form[`element_${i}`] ?? '');
    const elComplete = elVals.every((v) => v !== '');
    const evalStatus = !elComplete ? '' : (elVals.includes('Tidak Lengkap') ? 'Tidak Dapat Dilanjutkan' : 'Dapat Dilanjutkan');
    // Bagian 3 terkunci sampai tombol Lanjut Audit Tahap 2 diklik (Ref 9).
    const tahap2Unlocked = !!form.tahap2_unlocked;
    const part3Locked = !(tahap2Unlocked && evalStatus === 'Dapat Dilanjutkan');

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="report">
            <Head title="Berita Acara Tahap Awal" />
            <h1 style={{ fontSize: '18px', fontWeight: 800, color: 'var(--primary)', margin: '0 0 20px', textAlign: 'center' }}>BERITA ACARA HASIL PELAKSANAAN TAHAPAN AWAL AUDIT INTERNAL SMKP</h1>
            <div style={{ maxWidth: '960px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px' }}>
                <h4 style={S.title}>1. Informasi Pelaksanaan Audit SMKP</h4>
                <p style={{ fontSize: '11px', color: '#dc2626', fontWeight: 600, margin: '-8px 0 16px' }}>* Seluruh isian pada Tahap 1 (Bagian 1–2) wajib dilengkapi.</p>
                <h4 style={{ ...S.title, borderBottom: 'none', marginBottom: '8px' }}>A. Data Perusahaan Auditee</h4>
                <div style={grid2}>
                    <div>
                        <label style={S.label}>Perusahaan Auditee <span style={{ color: '#dc2626' }}>*</span></label>
                        <SearchableSelect options={companies} value={form.company_id} onChange={(v) => set('company_id', v)} placeholder="-- Pilih --" />
                    </div>
                    <div>
                        <label style={S.label}>Jenis Perizinan <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={form.permission_type} onChange={(e) => set('permission_type', e.target.value)} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Jenis Komoditas <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={form.commodity_type} onChange={(e) => set('commodity_type', e.target.value)} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Alamat Perusahaan</label>
                        <input value={(companies.find((c) => String(c.id) === String(form.company_id)) ?? {}).address ?? ''} disabled style={S.input} placeholder="Otomatis dari master perusahaan" />
                    </div>
                    <div>
                        <label style={S.label}>Periode Audit</label>
                        <input value={[auditInfo.start_at, auditInfo.end_at].filter(Boolean).map((v) => new Date(v).toLocaleDateString('id-ID')).join(' s.d. ') || ''} disabled style={S.input} placeholder="Otomatis dari jadwal audit" />
                    </div>
                </div>

                <h4 style={S.title}>Data Kinerja Keselamatan Pertambangan pada Periode Audit</h4>
                {(master.safety_performances ?? []).map((s) => (
                    <div key={s.id} style={{ marginBottom: '12px' }}>
                        <label style={S.label}>{s.name} <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={safetyVals[s.id] ?? ''} onChange={(e) => setSafetyVals((p) => ({ ...p, [s.id]: e.target.value }))} style={S.input} />
                    </div>
                ))}

                <h4 style={S.title}>Dasar Faktor Penyesuaian</h4>
                {(master.adjustment_factors ?? []).map((a) => (
                    <div key={a.id} style={{ marginBottom: '12px' }}>
                        <label style={S.label}>{a.name} <span style={{ color: '#dc2626' }}>*</span></label>
                        <select value={adjVals[a.id] ?? ''} onChange={(e) => setAdjVals((p) => ({ ...p, [a.id]: e.target.value }))} style={S.input}>
                            <option value="">-- Pilih --</option>
                            <option value="1">Ya</option>
                            <option value="0">Tidak</option>
                        </select>
                    </div>
                ))}

                <h4 style={S.title}>B. Perhitungan Hari Kerja Audit dan Jumlah Auditor</h4>
                <div style={{ marginBottom: '12px', padding: '10px 12px', backgroundColor: 'rgba(21,59,115,0.04)', border: '1px solid rgba(21,59,115,0.1)', borderRadius: '8px' }}>
                    <label style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontSize: '12px', color: 'var(--text-primary)' }}>
                        <input
                            type="checkbox"
                            checked={!!form.certified_reduction}
                            onChange={(e) => set('certified_reduction', e.target.checked)}
                        />
                        Perusahaan telah tersertifikasi SMKP sebelumnya (pengurang, maks 10%)
                    </label>
                </div>
                <div style={grid2}>
                    <div>
                        <label style={S.label}>Jumlah Pekerja Auditi (Manpower) <span style={{ color: '#dc2626' }}>*</span></label>
                        <input type="number" value={form.total_man_power} onChange={(e) => set('total_man_power', e.target.value)} style={S.input} placeholder="Jumlah Pekerja" />
                    </div>
                    <div>
                        <label style={S.label}>Kelas Risiko <span style={{ color: '#dc2626' }}>*</span></label>
                        <select value={form.audit_risk_severity_id} onChange={(e) => set('audit_risk_severity_id', e.target.value)} style={S.input}>
                            <option value="">-- Pilih --</option>
                            {(master.risk_severities ?? []).map((s) => (<option key={s.id} value={s.id}>{s.name}</option>))}
                        </select>
                    </div>
                </div>
                <p style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: '-4px 0 16px' }}>
                    Hasil di bawah terhitung otomatis mengikuti Manpower, Kelas Risiko, dan Faktor Penyesuaian.
                </p>
                <div style={{ display: 'grid', gridTemplateColumns: '1fr', gap: '16px', marginTop: '16px' }}>
                    <div>
                        <label style={S.label}>Nomor Kategori</label>
                        <input value={calc?.mandays_label ?? (d.audit_man_days ? `${d.audit_man_days.minimum_people}-${d.audit_man_days.maximum_people} orang` : (d.audit_man_days_id ?? ''))} disabled style={S.input} placeholder="Nomor Kategori" />
                    </div>
                    <div>
                        <label style={S.label}>Jumlah Auditor</label>
                        <input value={d.total_auditor ?? teamCount} disabled style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Mandays</label>
                        <input value={calc?.mandays ?? d.man_days ?? ''} disabled style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Faktor Penyesuaian (hari, neto)</label>
                        <input value={calc?.adjustment_factor ?? d.adjustment ?? ''} disabled style={S.input} />
                        {(calc?.adjustment_reduced > 0 || (form.certified_reduction && !calc)) && (
                            <div style={{ fontSize: '10px', color: 'var(--text-secondary)', marginTop: '4px' }}>
                                Termasuk pengurangan sertifikasi{calc?.adjustment_reduced > 0 ? ` ${calc.adjustment_reduced} hari` : ''} (maks 10%)
                            </div>
                        )}
                    </div>
                    <div>
                        <label style={S.label}>Total Mandays</label>
                        <input value={calc?.final ?? d.total_man_days ?? ''} disabled style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Alokasi Mandays untuk Tahap I Audit (Maksimal 10% dari Total)</label>
                        <input value={calc?.first_step ?? d.first_step_total_man_days ?? ''} disabled style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Alokasi Mandays untuk Tahap II Audit (Minimal 90% dari Total)</label>
                    </div>
                    <div>
                        <label style={S.label}>Hari Pelaksanaan (Total / Auditor)</label>
                        <input value={calc?.days ?? ((d.total_man_days && (d.total_auditor || teamCount)) ? Math.round((Number(d.total_man_days) / Number(d.total_auditor || teamCount)) * 10) / 10 : '')} disabled style={S.input} />
                        <input value={calc?.second_step ?? d.second_step_total_man_days ?? ''} disabled style={S.input} />
                    </div>
                </div>

                <h4 style={S.title}>2. Hasil Permulaan Audit dan Peninjauan Dokumen</h4>
                <p style={{ fontSize: '11px', color: '#dc2626', fontWeight: 600, margin: '-8px 0 16px' }}>* Seluruh pilihan dan isian pada Tahap 1 (Bagian 1–2) wajib dilengkapi.</p>
                <h4 style={{ ...S.title, borderBottom: 'none', marginBottom: '8px' }}>A. Penetapan Tim Audit Tahap I</h4>
                <div style={grid2}>
                    <div>
                        <label style={S.label}>Kepala Teknik Tambang PT <span style={{ color: '#dc2626' }}>*</span></label>
                        <SearchableSelect options={companies} value={form.head_company_id} onChange={(v) => set('head_company_id', v)} placeholder="-- Pilih --" />
                    </div>
                    <div>
                        <label style={S.label}>Nomor Surat Pengangkatan Auditor <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={form.company_form_number} onChange={(e) => set('company_form_number', e.target.value)} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Tanggal Surat <span style={{ color: '#dc2626' }}>*</span></label>
                        <input type="date" value={form.letter_date} onChange={(e) => set('letter_date', e.target.value)} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Perusahaan Di Audit <span style={{ color: '#dc2626' }}>*</span></label>
                        <SearchableSelect options={companies} value={form.audited_company_id} onChange={(v) => set('audited_company_id', v)} placeholder="-- Pilih --" />
                    </div>
                </div>

                <h4 style={S.title}>B. Pelaksanaan Kontak Awal dengan Auditi</h4>
                <div style={grid2}>
                    <div>
                        <label style={S.label}>Tanggal Kontak Awal <span style={{ color: '#dc2626' }}>*</span></label>
                        <input type="date" value={form.initial_contact_date} onChange={(e) => set('initial_contact_date', e.target.value)} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Media <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={form.media} onChange={(e) => set('media', e.target.value)} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Perwakilan Auditi <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={form.auditi_delegation} onChange={(e) => set('auditi_delegation', e.target.value)} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Jabatan Perwakilan Auditi <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={form.auditi_delegation_position} onChange={(e) => set('auditi_delegation_position', e.target.value)} style={S.input} />
                    </div>
                </div>

                <h4 style={S.title}>C. Penentuan Kelayakan Audit</h4>
                <div style={grid2}>
                    <div>
                        <label style={S.label}>Tanggal Penetapan Kelayakan <span style={{ color: '#dc2626' }}>*</span></label>
                        <input type="date" value={form.determination_of_eligibility_date} onChange={(e) => set('determination_of_eligibility_date', e.target.value)} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Status Kelayakan <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={laikStatus} disabled style={S.input} placeholder="Otomatis setelah semua isian dilengkapi" />
                    </div>
                </div>
                {LAIK.map(([k, label]) => (
                    <div key={k} style={{ marginTop: '12px' }}>
                        <label style={S.label}>{label} <span style={{ color: '#dc2626' }}>*</span></label>
                        <select value={form[k] ?? ''} onChange={(e) => set(k, e.target.value)} style={S.input}>
                            <option value="">-- Pilih --</option>
                            <option value="Tersedia">Tersedia</option>
                            <option value="Tidak Tersedia">Tidak Tersedia</option>
                        </select>
                    </div>
                ))}

                <h4 style={S.title}>D. Penentuan Kecukupan Dokumentasi</h4>
                <div style={grid2}>
                    <div>
                        <label style={S.label}>Perusahaan <span style={{ color: '#dc2626' }}>*</span></label>
                        <SearchableSelect options={companies} value={form.adequacy_company_id} onChange={(v) => set('adequacy_company_id', v)} placeholder="-- Pilih --" />
                    </div>
                    <div>
                        <label style={S.label}>Evaluasi Kecukupan Dokumentasi <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={evalStatus} disabled style={S.input} placeholder="Otomatis setelah semua isian dilengkapi" />
                    </div>
                </div>
                {ELEMENTS.map(([i, label]) => (
                    <div key={i} style={{ marginTop: '12px' }}>
                        <label style={S.label}>{label} <span style={{ color: '#dc2626' }}>*</span></label>
                        <select value={form[`element_${i}`] ?? ''} onChange={(e) => set(`element_${i}`, e.target.value)} style={S.input}>
                            <option value="">-- Pilih --</option>
                            <option value="Lengkap">Lengkap</option>
                            <option value="Tidak Lengkap">Tidak Lengkap</option>
                        </select>
                    </div>
                ))}

                <h4 style={S.title}>3. Persiapan Audit Lapangan</h4>
                <p style={{ fontSize: '11px', color: '#dc2626', fontWeight: 600, margin: '-8px 0 16px' }}>* Seluruh isian pada Tahap 2 wajib dilengkapi setelah tombol Lanjut Audit Tahap 2 diklik.</p>
                {part3Locked && (
                    <div style={{ backgroundColor: '#fef2f2', border: '1px solid #fca5a5', borderRadius: '8px', padding: '10px 14px', marginBottom: '16px', fontSize: '12px', color: '#991b1b' }}>
                        Bagian ini terkunci sampai tombol <strong>Lanjut Audit Tahap 2</strong> diklik.
                        {tahap2Unlocked
                            ? ' Evaluasi kecukupan berubah — simpan & pastikan bernilai Dapat Dilanjutkan.'
                            : (evalStatus === 'Dapat Dilanjutkan'
                                ? ' Evaluasi sudah Dapat Dilanjutkan — klik tombol di bawah.'
                                : ' Lengkapi seluruh isian Elemen I–VII hingga evaluasi bernilai Dapat Dilanjutkan.')}
                        <div style={{ marginTop: '10px' }}>
                            <button type="button" onClick={unlockTahap2} disabled={saving || tahap2Unlocked || evalStatus !== 'Dapat Dilanjutkan'} style={{ padding: '9px 20px', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 700, cursor: (saving || tahap2Unlocked || evalStatus !== 'Dapat Dilanjutkan') ? 'not-allowed' : 'pointer', backgroundColor: (tahap2Unlocked || evalStatus !== 'Dapat Dilanjutkan') ? '#94a3b8' : 'var(--primary)', color: '#fff', opacity: (saving || tahap2Unlocked || evalStatus !== 'Dapat Dilanjutkan') ? 0.7 : 1 }}>
                                {tahap2Unlocked ? 'Tahap 2 Sudah Dibuka' : 'Lanjut Audit Tahap 2'}
                            </button>
                        </div>
                    </div>
                )}
                <div style={part3Locked ? { pointerEvents: 'none', opacity: 0.55 } : {}}>
                <h4 style={{ ...S.title, borderBottom: 'none', marginBottom: '8px' }}>A. Penetapan Tim Audit Tahap II</h4>
                <div style={grid2}>
                    <div>
                        <label style={S.label}>Perusahaan Di Audit (Tahap II) <span style={{ color: '#dc2626' }}>*</span></label>
                        <SearchableSelect options={companies} value={form.audited_company_id_2} onChange={(v) => set('audited_company_id_2', v)} placeholder="-- Pilih --" />
                    </div>
                    <div>
                        <label style={S.label}>Dibuktikan Oleh <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={form.proven_by} onChange={(e) => set('proven_by', e.target.value)} style={S.input} />
                    </div>
                    <div>
                        <label style={S.label}>Nomor Formulir Perusahaan <span style={{ color: '#dc2626' }}>*</span></label>
                        <input value={form.company_form_number} onChange={(e) => set('company_form_number', e.target.value)} style={S.input} />
                    </div>
                </div>

                <h4 style={S.title}>B. Penyiapan Rencana Audit</h4>
                <div style={grid2}>
                    {YEAR_FIELDS.slice(0, 14).map(([k, label]) => (
                        <div key={k}>
                            <label style={S.label}>{label} <span style={{ color: '#dc2626' }}>*</span></label>
                            <input value={form[k] ?? ''} onChange={(e) => set(k, e.target.value)} placeholder="YYYY" style={S.input} />
                        </div>
                    ))}
                </div>
                {DATA_TABLES.map((t) => (
                    <RepeaterTable key={t.key} title={t.title} cols={t.cols} rows={dataTables[t.key]} onChange={(rows) => setTableRows(t.key, rows)} />
                ))}
                <div style={{ fontSize: '11px', color: 'var(--text-secondary)', margin: '4px 0 8px', lineHeight: 1.6 }}>
                    Masukan yang perlu diperhatikan, antara lain namun tidak terbatas kepada:
                    <ul style={{ margin: '6px 0 0', paddingLeft: '20px' }}>
                        {STAKEHOLDER_HINTS.map((h) => (<li key={h}>{h}</li>))}
                    </ul>
                </div>
                <RepeaterTable title={STAKEHOLDER_TABLE.title} cols={STAKEHOLDER_TABLE.cols} rows={dataTables[STAKEHOLDER_TABLE.key]} onChange={(rows) => setTableRows(STAKEHOLDER_TABLE.key, rows)} />

                <div style={{ marginTop: '16px' }}>
                    <label style={{ ...S.label, fontSize: '12px' }}>Data Audit Internal SMKP (Tahun Sebelumnya)</label>
                    <div style={{ border: '1px solid var(--border-color)', borderRadius: '8px', overflow: 'hidden' }}>
                        <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
                            <thead>
                                <tr style={{ backgroundColor: '#f8fafc', textAlign: 'left' }}>
                                    <th style={{ padding: '8px 10px', width: '36px' }}>No</th>
                                    <th style={{ padding: '8px 10px' }}>Data Audit Internal</th>
                                    <th style={{ padding: '8px 10px' }}>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                {PREV_AUDIT_ROWS.map(([n, label]) => (
                                    <tr key={n} style={{ borderTop: '1px solid var(--border-color)' }}>
                                        <td style={{ padding: '6px 8px', textAlign: 'center' }}>{n}</td>
                                        <td style={{ padding: '6px 8px' }}>{label}</td>
                                        <td style={{ padding: '6px 8px' }}>
                                            <textarea value={form[`data_audit_${n}`] ?? ''} onChange={(e) => set(`data_audit_${n}`, e.target.value)} rows={2} style={S.input} />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                <h4 style={S.title}>C. Penyiapan Dokumen Kerja</h4>
                <div style={grid2}>
                    {DOC_NUMBERS.map(([k, label]) => (
                        <div key={k}>
                            <label style={S.label}>{label} <span style={{ color: '#dc2626' }}>*</span></label>
                            <input value={form[k] ?? ''} onChange={(e) => set(k, e.target.value)} style={S.input} />
                        </div>
                    ))}
                    <div>
                        <label style={S.label}>Tanggal Pelaksanaan Awal <span style={{ color: '#dc2626' }}>*</span></label>
                        <input type="date" value={form.initial_implementation_date} onChange={(e) => set('initial_implementation_date', e.target.value)} style={S.input} />
                    </div>
                </div>

                </div>
                {/* tutup wrapper kunci Bagian 3 */}

                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '12px', paddingTop: '24px', flexWrap: 'wrap' }}>
                    <div style={{ display: 'flex', gap: '8px' }}>
                        <a href={`/api/audit/bundles/${id}/export/report/pdf`} style={{ padding: '9px 16px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', fontWeight: 600, backgroundColor: '#fff', color: 'var(--text-primary)', textDecoration: 'none' }}>Export PDF</a>
                        <a href={`/api/audit/bundles/${id}/export/report/doc`} style={{ padding: '9px 16px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', fontWeight: 600, backgroundColor: '#fff', color: 'var(--text-primary)', textDecoration: 'none' }}>Export Word</a>
                    </div>
                    {notice.ok && <span style={{ fontSize: '12px', color: 'var(--success, #16a34a)', fontWeight: 600 }}>{notice.ok}</span>}
                    {notice.err && <span style={{ fontSize: '12px', color: '#ef4444' }}>{notice.err}</span>}
                    <button onClick={save} disabled={saving} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '9px 20px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                        {saving && <Loader2 size={14} />} Simpan
                    </button>
                </div>
            </div>
        </AuditDetailLayout>
    );
}

import { Head } from '@inertiajs/react';
import { Loader2, Pencil, Plus, Trash2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import SearchableSelect from '@/Components/SearchableSelect';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';
import AuditInfoHeader from '../Components/AuditInfoHeader';
import RichText from '../Components/RichText';

const S = {
    label: { fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' },
    input: { width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', outline: 'none', backgroundColor: '#fff', boxSizing: 'border-box' },
};
const ACTIVITY_TYPES = ['pembukaan', 'aktivitas', 'isoma', 'keterangan bebas', 'penutupan'];

export default function ScheduleIndex({ category, base, id }) {
    const [activity, setActivity] = useState(null);
    const [loading, setLoading] = useState(true);
    const [master, setMaster] = useState({ companies: [], team_roles: [] });
    const [teams, setTeams] = useState([]);
    const [auditLocations, setAuditLocations] = useState([]);
    const [criteriaOpts, setCriteriaOpts] = useState([]);
    const [dateModal, setDateModal] = useState({ open: false, date: '' });
    const [schedModal, setSchedModal] = useState({ open: false, dateId: null, editId: null });
    const [sched, setSched] = useState({
        start_time: '', end_time: '', schedule_activity_type: 'aktivitas',
        title: '', description: '', location: '', location_ids: [], method: '', auditee: '',
        auditor_ids: [], criteria_ids: [],
    });
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState({});
    const [deleteError, setDeleteError] = useState('');

    const fetchAll = () => {
        setLoading(true);
        Promise.all([
            axios.get(`/api/audit/bundles/${id}/schedule`),
            axios.get('/api/audit/master-data'),
            axios.get(`/api/audit/bundles/${id}`),
            axios.get(`/api/audit/bundles/${id}/criteria`),
            axios.get(`/api/audit/bundles/${id}/locations`),
        ]).then(([schedRes, masterRes, bundleRes, critRes, locRes]) => {
            setActivity(schedRes.data?.result);
            setMaster(masterRes.data?.result ?? { companies: [], team_roles: [] });
            setTeams(bundleRes.data?.result?.auditors ?? []);
            setAuditLocations(locRes.data?.result ?? []);
            const flat = [];
            // Urutkan dari I, II, III... (roman) lalu numerik, agar dropdown selalu runtut.
            const romanVal = (r) => {
                const map = { I: 1, V: 5, X: 10, L: 50, C: 100, D: 500, M: 1000 };
                let v = 0, prev = 0;
                for (const ch of (r ?? '').toUpperCase()) {
                    const cur = map[ch] ?? 0;
                    v += cur > prev ? cur - 2 * prev : cur;
                    prev = cur;
                }
                return v;
            };
            const cmpSeg = (a, b) => {
                const ra = /^[IVXLCDM]+$/i.test(a ?? ''), rb = /^[IVXLCDM]+$/i.test(b ?? '');
                if (ra && rb) return romanVal(a) - romanVal(b);
                if (ra !== rb) return ra ? -1 : 1;
                const na = parseInt(a, 10), nb = parseInt(b, 10);
                if (!isNaN(na) && !isNaN(nb)) return na - nb;
                return String(a ?? '').localeCompare(String(b ?? ''));
            };
            const cmpCode = (ta, tb) => {
                const pa = ((ta ?? '').trim().split(/\s+/)[0] ?? '').split('.');
                const pb = ((tb ?? '').trim().split(/\s+/)[0] ?? '').split('.');
                const l = Math.max(pa.length, pb.length);
                for (let i = 0; i < l; i++) {
                    if (pa[i] === undefined) return -1;
                    if (pb[i] === undefined) return 1;
                    const d = cmpSeg(pa[i], pb[i]);
                    if (d !== 0) return d;
                }
                return 0;
            };
            const walk = (nodes, trail) => {
                const ordered = [...(nodes ?? [])].sort((a, b) => cmpCode(a.title, b.title));
                ordered.forEach((s) => {
                    const label = trail ? `${trail} › ${s.title}` : s.title;
                    flat.push({ id: s.id, name: label });
                    walk(s.children ?? [], label);
                });
            };
            [...(critRes.data?.result?.criteria ?? [])].sort((a, b) => cmpCode(a.title, b.title))
                .forEach((c) => walk(c.sub_criteria ?? [], c.title ?? ''));
            setCriteriaOpts(flat);
        }).finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, [id]);

    const saveDate = () => {
        setSaving(true);
        setErrors({});
        axios.post(`/api/audit/bundles/${id}/schedule/dates`, { date: dateModal.date })
            .then(() => { setDateModal({ open: false, date: '' }); fetchAll(); })
            .catch((err) => {
                if (err.response?.data?.errors) setErrors(err.response.data.errors);
                else if (err.response?.data?.message) setErrors({ date: [err.response.data.message] });
            })
            .finally(() => setSaving(false));
    };

    const blankSched = {
        start_time: '', end_time: '', schedule_activity_type: 'aktivitas',
        title: '', description: '', location: '', location_ids: [], method: '', auditee: '',
        auditor_ids: [], criteria_ids: [],
    };
    const startEditSchedule = (s) => {
        setErrors({});
        setSched({
            start_time: s.start_time ?? '',
            end_time: s.end_time ?? '',
            schedule_activity_type: s.schedule_activity_type ?? 'aktivitas',
            title: s.title ?? '',
            description: s.description ?? '',
            location: s.location ?? '',
            location_ids: (s.locations ?? []).map((l) => l.id),
            method: s.method ?? '',
            auditee: s.auditee ?? '',
            auditor_ids: (s.auditors ?? []).map((a) => a.id),
            criteria_ids: (s.sub_criteria ?? s.subCriteria ?? []).map((c) => c.id),
        });
        setSchedModal({ open: true, dateId: null, editId: s.id });
    };

    const saveSchedule = () => {
        setSaving(true);
        setErrors({});
        const req = schedModal.editId
            ? axios.put(`/api/audit/bundles/${id}/schedule/items/${schedModal.editId}`, { ...sched })
            : axios.post(`/api/audit/bundles/${id}/schedule/dates/${schedModal.dateId}/items`, { ...sched });
        req.then(() => {
            setSchedModal({ open: false, dateId: null, editId: null });
            setSched(blankSched);
            fetchAll();
        }).catch((err) => {
            if (err.response?.data?.errors) setErrors(err.response.data.errors);
            else if (err.response?.data?.message) setErrors({ form: [err.response.data.message] });
        }).finally(() => setSaving(false));
    };

    if (loading) {
        return (<><Head title="Susunan Kegiatan" /><PageLoader title="Memuat jadwal..." /></>);
    }

    const locationOpts = auditLocations.map((l) => ({ id: l.id, name: l.location }));
    const schedLocationNames = (s) => {
        const names = (s.locations ?? []).map((l) => l.location).filter(Boolean);
        if (names.length > 0) return names.join(', ');
        return s.location || '';
    };

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="schedule">
            <Head title="Susunan Kegiatan" />
            <AuditInfoHeader id={id} title="SUSUNAN KEGIATAN PELAKSANAAN AUDIT" />
            <div style={{ display: 'flex', gap: '8px', marginBottom: '16px' }}>
                <a href={`/api/audit/bundles/${id}/export/schedule/pdf`} style={{ padding: '6px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '11px', fontWeight: 600, backgroundColor: '#fff', color: 'var(--text-primary)', textDecoration: 'none' }}>Export PDF</a>
                <a href={`/api/audit/bundles/${id}/export/schedule/doc`} style={{ padding: '6px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '11px', fontWeight: 600, backgroundColor: '#fff', color: 'var(--text-primary)', textDecoration: 'none' }}>Export Word</a>
            </div>
            {deleteError && <p style={{ fontSize: '12px', color: '#ef4444', margin: '0 0 12px' }}>{deleteError}</p>}

            {(activity?.details ?? []).map((day, di) => (
                <div key={day.id} style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', marginBottom: '16px', overflow: 'hidden' }}>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '12px 16px', backgroundColor: '#f8fafc' }}>
                        <strong style={{ fontSize: '13px' }}>
                            Hari ke {di + 1} ({day.date ? new Date(day.date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '-'})
                        </strong>
                        <div style={{ display: 'flex', gap: '6px' }}>
                            <button onClick={() => axios.delete(`/api/audit/bundles/${id}/schedule/dates/${day.id}`).then(() => fetchAll()).catch((e) => setDeleteError(e?.response?.data?.message ?? 'Gagal menghapus jadwal'))} style={{ border: '1px solid #fca5a5', background: '#fef2f2', color: '#ef4444', borderRadius: '6px', padding: '4px 8px', cursor: 'pointer' }}>
                                <Trash2 size={13} />
                            </button>
                        </div>
                    </div>
                    <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
                        <thead>
                            <tr style={{ textAlign: 'left', color: 'var(--text-secondary)' }}>
                                <th style={{ padding: '8px 12px', width: '40px' }}>#</th>
                                <th style={{ padding: '8px 12px', width: '120px' }}>Waktu</th>
                                <th style={{ padding: '8px 12px' }}>Fungsi / Area / Kegiatan</th>
                                <th style={{ padding: '8px 12px', width: '150px' }}>Auditor</th>
                                <th style={{ padding: '8px 12px', width: '96px', textAlign: 'center' }}>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {(day.schedules ?? []).map((s, si) => (
                                <tr key={s.id} style={{ borderTop: '1px solid var(--border-color)' }}>
                                    <td style={{ padding: '8px 12px' }}>{si + 1}</td>
                                    <td style={{ padding: '8px 12px' }}>{s.start_time} - {s.end_time}</td>
                                    <td style={{ padding: '8px 12px' }}>
                                        <div style={{ fontWeight: 700 }}>{s.title || s.schedule_activity_type}</div>
                                        {s.description && <div className="rich-html" dangerouslySetInnerHTML={{ __html: s.description }} />}
                                        {schedLocationNames(s) !== '' && <div>Lokasi: {schedLocationNames(s)}</div>}
                                        {s.method && <div>Metode: {s.method}</div>}
                                        {s.auditee && <div>Auditee: {s.auditee}</div>}
                                    </td>
                                    <td style={{ padding: '8px 12px' }}>{(s.auditors ?? []).map((a) => a.name).join(', ')}</td>
                                    <td style={{ padding: '8px 12px', textAlign: 'center', whiteSpace: 'nowrap' }}>
                                        <div style={{ display: 'flex', gap: '6px', justifyContent: 'center', flexWrap: 'nowrap' }}>
                                            <button onClick={() => startEditSchedule(s)} title="Ubah" style={{ border: '1px solid #bfdbfe', background: '#eff6ff', color: '#1d4ed8', borderRadius: '6px', padding: '4px 8px', cursor: 'pointer' }}>
                                                <Pencil size={13} />
                                            </button>
                                            <button onClick={() => axios.delete(`/api/audit/bundles/${id}/schedule/items/${s.id}`).then(() => fetchAll()).catch((e) => setDeleteError(e?.response?.data?.message ?? 'Gagal menghapus jadwal'))} title="Hapus" style={{ border: '1px solid #fca5a5', background: '#fef2f2', color: '#ef4444', borderRadius: '6px', padding: '4px 8px', cursor: 'pointer' }}>
                                                <Trash2 size={13} />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colSpan={5} style={{ padding: '8px 12px' }}>
                                    <button onClick={() => setSchedModal({ open: true, dateId: day.id })} style={{ border: '1px solid var(--primary)', background: '#fff', color: 'var(--primary)', borderRadius: '6px', padding: '6px 12px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                                        + Tambah Jadwal
                                    </button>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            ))}

            <div style={{ display: 'flex', gap: '8px' }}>
                <button onClick={() => setDateModal({ open: true, date: '' })} style={{ border: '1px solid var(--primary)', background: '#fff', color: 'var(--primary)', borderRadius: '6px', padding: '8px 14px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                    + Tambah Kegiatan
                </button>
            </div>

            {dateModal.open && (
                <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.4)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 9999, padding: '20px' }}>
                    <div style={{ backgroundColor: '#fff', borderRadius: '12px', padding: '24px', width: '100%', maxWidth: '420px' }}>
                        <h3 style={{ fontSize: '15px', fontWeight: 800, margin: '0 0 16px' }}>Tanggal Kegiatan</h3>
                        <label style={S.label}>Tanggal</label>
                        <input type="date" value={dateModal.date} onChange={(e) => setDateModal((p) => ({ ...p, date: e.target.value }))} style={{ ...S.input, borderColor: errors.date ? '#ef4444' : 'var(--border-color)' }} />
                        {errors.date && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.date[0]}</span>}
                        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', marginTop: '20px' }}>
                            <button onClick={() => setDateModal({ open: false, date: '' })} style={{ padding: '8px 16px', border: '1px solid var(--border-color)', borderRadius: '6px', backgroundColor: '#fff', cursor: 'pointer', fontSize: '12px' }}>Batal</button>
                            <button onClick={saveDate} disabled={saving} style={{ padding: '8px 16px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: 600 }}>Simpan</button>
                        </div>
                    </div>
                </div>
            )}

            {schedModal.open && (
                <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.4)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 9999, padding: '20px' }}>
                    <div style={{ backgroundColor: '#fff', borderRadius: '12px', padding: '24px', width: '100%', maxWidth: '640px', maxHeight: '90vh', overflowY: 'auto' }}>
                        <h3 style={{ fontSize: '15px', fontWeight: 800, margin: '0 0 16px' }}>{schedModal.editId ? 'Ubah Jadwal Kegiatan' : 'Jadwal Kegiatan'}</h3>
                        {errors.form && <p style={{ fontSize: '12px', color: '#ef4444', backgroundColor: '#fef2f2', border: '1px solid #fecaca', borderRadius: '6px', padding: '8px 12px' }}>{errors.form[0]}</p>}
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' }}>
                            <div>
                                <label style={S.label}>Jam Mulai</label>
                                <input type="time" value={sched.start_time} onChange={(e) => setSched((p) => ({ ...p, start_time: e.target.value }))} style={{ ...S.input, borderColor: errors.start_time ? '#ef4444' : 'var(--border-color)' }} />
                                {errors.start_time && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.start_time[0]}</span>}
                            </div>
                            <div>
                                <label style={S.label}>Jam Selesai</label>
                                <input type="time" value={sched.end_time} onChange={(e) => setSched((p) => ({ ...p, end_time: e.target.value }))} style={{ ...S.input, borderColor: errors.end_time ? '#ef4444' : 'var(--border-color)' }} />
                                {errors.end_time && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.end_time[0]}</span>}
                            </div>
                        </div>
                        <div style={{ marginTop: '12px' }}>
                            <label style={S.label}>Tipe Kegiatan</label>
                            <select value={sched.schedule_activity_type} onChange={(e) => setSched((p) => ({ ...p, schedule_activity_type: e.target.value }))} style={{ ...S.input, borderColor: errors.schedule_activity_type ? '#ef4444' : 'var(--border-color)' }}>
                                {ACTIVITY_TYPES.map((t) => (<option key={t} value={t}>{t}</option>))}
                            </select>
                            {errors.schedule_activity_type && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.schedule_activity_type[0]}</span>}
                        </div>
                        <div style={{ marginTop: '12px' }}>
                            <label style={S.label}>Judul / Deskripsi</label>
                            <input value={sched.title} onChange={(e) => setSched((p) => ({ ...p, title: e.target.value }))} style={{ ...S.input, borderColor: errors.title ? '#ef4444' : 'var(--border-color)' }} placeholder="Judul kegiatan" />
                            {errors.title && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.title[0]}</span>}
                        </div>
                        {sched.schedule_activity_type === 'keterangan bebas' && (
                            <div style={{ marginTop: '12px' }}>
                                <label style={S.label}>Description</label>
                                <RichText value={sched.description} onChange={(v) => setSched((p) => ({ ...p, description: v }))} placeholder="Deskripsi kegiatan" />
                                {errors.description && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.description[0]}</span>}
                            </div>
                        )}
                        {(sched.schedule_activity_type === 'aktivitas' || sched.schedule_activity_type === 'pembukaan' || sched.schedule_activity_type === 'penutupan') && (
                            <div style={{ marginTop: '12px' }}>
                                <label style={S.label}>Lokasi (bisa pilih lebih dari satu)</label>
                                <SearchableSelect options={locationOpts} value={sched.location_ids} onChange={(v) => {
                                    const ids = Array.isArray(v) ? v : (v ? [v] : []);
                                    const names = ids.map((x) => (locationOpts.find((l) => String(l.id) === String(x)) ?? {}).name).filter(Boolean);
                                    setSched((p) => ({ ...p, location_ids: ids, location: names.join(', ') }));
                                }} placeholder="-- Pilih lokasi --" isMulti selectedUnit="Lokasi" />
                                {errors.location_ids && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.location_ids[0]}</span>}
                            </div>
                        )}
                        {sched.schedule_activity_type === 'aktivitas' && (
                            <>
                                <div style={{ marginTop: '12px' }}>
                                    <label style={S.label}>Metode</label>
                                    <input value={sched.method} onChange={(e) => setSched((p) => ({ ...p, method: e.target.value }))} style={{ ...S.input, borderColor: errors.method ? '#ef4444' : 'var(--border-color)' }} placeholder="Metode audit" />
                                    {errors.method && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.method[0]}</span>}
                                </div>
                                <div style={{ marginTop: '12px' }}>
                                    <label style={S.label}>Auditee</label>
                                    <input value={sched.auditee} onChange={(e) => setSched((p) => ({ ...p, auditee: e.target.value }))} style={{ ...S.input, borderColor: errors.auditee ? '#ef4444' : 'var(--border-color)' }} />
                                    {errors.auditee && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.auditee[0]}</span>}
                                </div>
                                <div style={{ marginTop: '12px' }}>
                                    <label style={S.label}>Cakupan Kriteria</label>
                                    <SearchableSelect options={criteriaOpts} value={sched.criteria_ids} onChange={(v) => setSched((p) => ({ ...p, criteria_ids: v }))} placeholder="-- Pilih kriteria --" isMulti selectedUnit="Kriteria" />
                                    {errors.criteria_ids && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.criteria_ids[0]}</span>}
                                </div>
                            </>
                        )}
                        <div style={{ marginTop: '12px' }}>
                            <label style={S.label}>Auditor</label>
                            <SearchableSelect options={teams.map((t) => ({ id: t.id, name: t.name }))} value={sched.auditor_ids} onChange={(v) => setSched((p) => ({ ...p, auditor_ids: v }))} placeholder="-- Pilih auditor --" isMulti />
                            {errors.auditor_ids && <span style={{ fontSize: '11px', color: '#ef4444' }}>{errors.auditor_ids[0]}</span>}
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', marginTop: '20px' }}>
                            <button onClick={() => { setSchedModal({ open: false, dateId: null, editId: null }); setSched(blankSched); }} style={{ padding: '8px 16px', border: '1px solid var(--border-color)', borderRadius: '6px', backgroundColor: '#fff', cursor: 'pointer', fontSize: '12px' }}>Batal</button>
                            <button onClick={saveSchedule} disabled={saving} style={{ padding: '8px 16px', backgroundColor: 'var(--primary)', color: '#fff', border: 'none', borderRadius: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: 600 }}>
                                {saving && <Loader2 size={14} />} Simpan
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AuditDetailLayout>
    );
}

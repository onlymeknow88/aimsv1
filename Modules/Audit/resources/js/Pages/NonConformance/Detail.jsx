import { Head } from '@inertiajs/react';
import { AlertCircle, ArrowLeft } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import PageLoader from '@/Components/PageLoader';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';
import { findNcr } from '../utils/auditNcr.js';

const Row = ({ label, value }) => (
    <div style={{ display: 'grid', gridTemplateColumns: '220px 16px 1fr', gap: '4px', fontSize: '12px', padding: '6px 0', borderBottom: '1px solid #f1f5f9' }}>
        <span style={{ fontWeight: 600, color: 'var(--text-secondary)' }}>{label}</span>
        <span>:</span>
        <span>{value || '-'}</span>
    </div>
);
const strip = (html) => (html ?? '').replace(/<[^>]*>/g, '');

export default function NonConformanceDetail({ category, base, id, ncrId }) {
    const [ncr, setNcr] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        axios.get(`/api/audit/bundles/${id}/criteria`)
            .then((res) => {
                setNcr(findNcr(res.data?.result?.criteria ?? [], ncrId));
            })
            .finally(() => setLoading(false));
    }, [id, ncrId]);

    if (loading) {
        return (<><Head title="Detail Ketidaksesuaian" /><PageLoader title="Memuat..." /></>);
    }
    if (!ncr) {
        return (
            <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
                <Head title="Detail Ketidaksesuaian" />
                <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', gap: '12px', padding: '60px 20px' }}>
                    <AlertCircle size={32} style={{ color: 'var(--danger)' }} />
                    <p style={{ fontSize: '14px', color: 'var(--text-secondary)' }}>Data ketidaksesuaian tidak ditemukan.</p>
                    <a href={`${base}/detail/${id}/non-conformance`} style={{ color: 'var(--primary)', fontSize: '13px' }}>← Kembali ke ketidaksesuaian</a>
                </div>
            </div>
        );
    }

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg="non-conformance">
            <Head title="Detail Ketidaksesuaian" />
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '12px', flexWrap: 'wrap', gap: '10px' }}>
                <a href={`${base}/detail/${id}/non-conformance`} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', color: 'var(--primary)', fontWeight: 700, textDecoration: 'none', fontSize: '12px' }}>
                    <ArrowLeft size={16} /> Kembali ke Ketidaksesuaian
                </a>
            </div>
            <h1 style={{ fontSize: '18px', fontWeight: 800, color: 'var(--primary)', margin: '0 0 4px' }}>
                Formulir Ketidaksesuaian dan Tindak Lanjut
            </h1>
            <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: '0 0 20px' }}>{ncr.non_confirmance_number}</p>
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px' }}>
                <Row label="Uraian Masalah" value={strip(ncr.problem_description)} />
                <Row label="Area / Lokasi & Departemen" value={strip(ncr.area_location_department)} />
                <Row label="Bukti" value={strip(ncr.proof)} />
                <Row label="Deskripsi" value={strip(ncr.non_confirmance_description)} />
                <Row label="Kategori" value={ncr.category} />
                <Row label="Batas Waktu Perbaikan" value={ncr.due_date ? new Date(ncr.due_date).toLocaleDateString('id-ID') : '-'} />
                <h4 style={{ fontSize: '13px', fontWeight: 700, color: 'var(--primary)', margin: '20px 0 8px' }}>Tindak Lanjut Audit</h4>
                <Row label="Investigasi Akar Masalah" value={strip(ncr.root_cause_investigation)} />
                <Row label="Tindakan Perbaikan" value={strip(ncr.fix_action)} />
                <Row label="Penanggung Jawab" value={ncr.auditee} />
            </div>
        </AuditDetailLayout>
    );
}

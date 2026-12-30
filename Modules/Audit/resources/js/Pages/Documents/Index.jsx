import { Head } from '@inertiajs/react';
import { Download, Eye, Loader2, Trash2 } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import BlobPreviewModal from '@/Components/BlobPreviewModal';
import FileDropzone from '@/Components/FileDropzone';
import PageLoader from '@/Components/PageLoader';
import AuditDetailLayout from '@Audit/Layouts/AuditDetailLayout';

export default function DocumentsIndex({ category, base, id, kind, title }) {
    const [docs, setDocs] = useState([]);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [preview, setPreview] = useState(null);
    // kind = jenis dokumen API; seg = segmen sidebar tahapan (beda untuk SMKP)
    const activeSeg = {
        'opening-attendance': 'opening',
        'closing-attendance': 'closing',
        'response-audit': 'response',
        'another-attachment': 'attachment',
    }[kind] ?? kind;

    const fetchAll = () => {
        setLoading(true);
        setListError('');
        axios.get(`/api/audit/bundles/${id}/docs/${kind}`)
            .then((res) => setDocs(res.data?.result ?? []))
            .catch((e) => setListError(e?.response?.data?.message ?? 'Gagal memuat'))
            .finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, [id, kind]);

    const [uploadError, setUploadError] = useState('');
    const [listError, setListError] = useState('');
    const upload = (files) => {
        if (!files?.length) return;
        setSaving(true);
        setUploadError('');
        const fd = new FormData();
        fd.append('doc', files[0]);
        axios.post(`/api/audit/bundles/${id}/docs/${kind}`, fd)
            .then(() => fetchAll())
            .catch((e) => setUploadError(e?.response?.data?.message ?? 'Gagal mengunggah'))
            .finally(() => setSaving(false));
    };

    const remove = (docId) => {
        axios.delete(`/api/audit/bundles/${id}/docs/${kind}/${docId}`)
            .then(() => fetchAll())
            .catch((e) => setListError(e?.response?.data?.message ?? 'Gagal menghapus'));
    };

    if (loading) {
        return (<><Head title={title} /><PageLoader title="Memuat dokumen..." /></>);
    }

    return (
        <AuditDetailLayout category={category} base={base} id={id} activeSeg={activeSeg}>
            <Head title={title} />
            <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: '0 0 20px', textTransform: 'uppercase' }}>{title}</h1>

            <div style={{ maxWidth: '900px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '32px', marginBottom: '16px' }}>
                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' }}>
                    Upload {title}
                </label>
                <FileDropzone onFileDrop={upload} accept=".pdf,.docx,.xlsx,.png,.jpg" />
                {saving && (
                    <p style={{ fontSize: '12px', color: 'var(--text-secondary)', display: 'flex', alignItems: 'center', gap: '6px' }}>
                        <Loader2 size={14} /> Mengunggah...
                    </p>
                )}
                {uploadError && <p style={{ fontSize: '12px', color: '#ef4444' }}>{uploadError}</p>}
            {listError && <p style={{ fontSize: '12px', color: '#ef4444', marginBottom: '12px' }}>{listError}</p>}
            </div>

            {docs.map((d) => (
                <div key={d.id} style={{ maxWidth: '900px', border: '1px solid var(--border-color)', borderRadius: '12px', padding: '16px', marginBottom: '12px', backgroundColor: 'var(--card-bg)' }}>
                    <h5 style={{ fontSize: '13px', margin: '0 0 4px' }}>Download File</h5>
                    <p style={{ fontSize: '12px', color: 'var(--text-secondary)', margin: '0 0 12px' }}>
                        {d.original_name} | {d.created_at ? new Date(d.created_at).toLocaleString('id-ID') : '-'}
                    </p>
                    <div style={{ display: 'flex', gap: '8px' }}>
                        <button onClick={() => setPreview({ id: d.id, type: 'audit_doc', previewUrl: `/api/audit/bundles/${id}/docs/${kind}/${d.id}/preview`, name: d.original_name })} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '6px 12px', backgroundColor: '#fff', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', cursor: 'pointer' }}>
                            <Eye size={14} /> Pratinjau
                        </button>
                        <a href={`/api/audit/bundles/${id}/docs/${kind}/${d.id}/download`} target="_blank" rel="noreferrer" style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '6px 12px', backgroundColor: '#fff', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', textDecoration: 'none', color: 'var(--text-primary)' }}>
                            <Download size={14} /> Unduh
                        </a>
                        <button onClick={() => remove(d.id)} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '6px 12px', backgroundColor: '#fef2f2', border: '1px solid #fca5a5', color: '#ef4444', borderRadius: '6px', fontSize: '12px', cursor: 'pointer' }}>
                            <Trash2 size={14} /> Hapus
                        </button>
                    </div>
                </div>
            ))}

            {preview && <BlobPreviewModal attachment={preview} onClose={() => setPreview(null)} />}
        </AuditDetailLayout>
    );
}

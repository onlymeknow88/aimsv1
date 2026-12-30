import { Head } from '@inertiajs/react';
import { Download, Loader2, Trash2, Eye } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';
import FileDropzone from '@/Components/FileDropzone';
import BlobPreviewModal from '@/Components/BlobPreviewModal';
import PageLoader from '@/Components/PageLoader';
import AuditLayout from '@Audit/Layouts/AuditLayout';

export default function GlossaryIndex({ category }) {
    const [docs, setDocs] = useState([]);
    const [loading, setLoading] = useState(true);
    const [name, setName] = useState('');
    const [saving, setSaving] = useState(false);
    const [preview, setPreview] = useState(null);

    const fetchAll = () => {
        setLoading(true);
        setListError('');
        axios.get('/api/audit/glossaries', { params: { category, limit: 50 } })
            .then((res) => setDocs(res.data?.result?.data ?? res.data?.result ?? []))
            .catch((e) => setListError(e?.response?.data?.message ?? 'Gagal memuat'))
            .finally(() => setLoading(false));
    };

    useEffect(() => { fetchAll(); }, [category]);

    const [uploadError, setUploadError] = useState('');
    const [listError, setListError] = useState('');
    const upload = (files) => {
        if (!files?.length) return;
        if (!name.trim()) {
            setUploadError('Isi Nama Dokumen terlebih dahulu sebelum mengunggah berkas.');
            return;
        }
        setSaving(true);
        setUploadError('');
        const fd = new FormData();
        fd.append('audit_category', category);
        fd.append('document_name', name);
        fd.append('doc', files[0]);
        axios.post('/api/audit/glossaries', fd)
            .then(() => { setName(''); fetchAll(); })
            .catch((e) => setUploadError(e?.response?.data?.message ?? 'Gagal mengunggah'))
            .finally(() => setSaving(false));
    };

    if (loading) {
        return (<><Head title={`Glossary ${category}`} /><PageLoader title="Memuat glossary..." /></>);
    }

    return (
        <AuditLayout category={category} base={`/audit/${category.toLowerCase()}`}>
            <Head title={`Glossary ${category}`} />
            <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: '0 0 20px' }}>
                Glossary {category}
            </h1>
            <div style={{ maxWidth: '720px', backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '16px', padding: '24px', marginBottom: '16px' }}>
                <label style={{ fontSize: '10.5px', fontWeight: 700, color: 'var(--text-secondary)', marginBottom: '6px', display: 'block' }}>Nama Dokumen</label>
                <input value={name} onChange={(e) => setName(e.target.value)} placeholder="Nama dokumen" style={{ width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '12px', boxSizing: 'border-box', marginBottom: '12px' }} />
                <FileDropzone onFileDrop={upload} accept=".pdf,.docx,.xlsx" />
                {saving && <p style={{ fontSize: '12px' }}><Loader2 size={14} /> Mengunggah...</p>}
                {uploadError && <p style={{ fontSize: '12px', color: '#ef4444' }}>{uploadError}</p>}
            {listError && <p style={{ fontSize: '12px', color: '#ef4444' }}>{listError}</p>}
            </div>
            <div style={{ backgroundColor: 'var(--card-bg)', border: '1px solid var(--border-color)', borderRadius: '12px', overflow: 'hidden', maxWidth: '720px' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
                    <thead>
                        <tr style={{ backgroundColor: '#f8fafc', textAlign: 'left' }}>
                            <th style={{ padding: '10px 12px', width: '40px' }}>#</th>
                            <th style={{ padding: '10px 12px' }}>Nama Dokumen</th>
                            <th style={{ padding: '10px 12px' }}>Waktu Input</th>
                            <th style={{ padding: '10px 12px' }}>Diinput Oleh</th>
                            <th style={{ padding: '10px 12px', width: '150px', textAlign: 'center' }}>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {docs.map((d, i) => (
                            <tr key={d.id} style={{ borderTop: '1px solid var(--border-color)' }}>
                                <td style={{ padding: '10px 12px' }}>{i + 1}</td>
                                <td style={{ padding: '10px 12px' }}>{d.document_name}</td>
                                <td style={{ padding: '10px 12px', whiteSpace: 'nowrap' }}>
                                    {d.created_at ? new Date(d.created_at).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-'}
                                </td>
                                <td style={{ padding: '10px 12px' }}>{d.creator?.name ?? '-'}</td>
                                <td style={{ padding: '10px 12px', textAlign: 'center', display: 'flex', gap: '8px', justifyContent: 'center' }}>
                                    <button onClick={() => setPreview({ id: d.id, type: 'audit_glossary', previewUrl: `/api/audit/glossaries/${d.id}/preview`, name: d.document_name })} title="Pratinjau" style={{ border: '1px solid var(--border-color)', background: '#fff', borderRadius: '8px', padding: '8px 10px', color: 'var(--text-primary)', cursor: 'pointer', marginRight: '4px', minWidth: '36px', minHeight: '36px', display: 'inline-flex', alignItems: 'center', justifyContent: 'center' }}>
                                        <Eye size={16} />
                                    </button>
                                    <a href={`/api/audit/glossaries/${d.id}/download`} target="_blank" rel="noreferrer" title="Unduh" style={{ border: '1px solid var(--border-color)', background: '#fff', borderRadius: '8px', padding: '8px 10px', color: 'var(--text-primary)', minWidth: '36px', minHeight: '36px', display: 'inline-flex', alignItems: 'center', justifyContent: 'center' }}>
                                        <Download size={16} />
                                    </a>
                                    <button onClick={() => axios.delete(`/api/audit/glossaries/${d.id}`).then(() => fetchAll()).catch((e) => setListError(e?.response?.data?.message ?? 'Gagal menghapus'))} title="Hapus" style={{ border: '1px solid #fca5a5', background: '#fef2f2', color: '#ef4444', borderRadius: '8px', padding: '8px 10px', cursor: 'pointer', minWidth: '36px', minHeight: '36px', display: 'inline-flex', alignItems: 'center', justifyContent: 'center' }}>
                                        <Trash2 size={16} />
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            {preview && <BlobPreviewModal attachment={preview} onClose={() => setPreview(null)} />}
        </AuditLayout>
    );
}

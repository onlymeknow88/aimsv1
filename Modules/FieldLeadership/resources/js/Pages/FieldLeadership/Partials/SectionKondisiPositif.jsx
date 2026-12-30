import React from 'react';
import { Plus, X, Trash2 } from 'lucide-react';
import FileDropzone from '@/Components/FileDropzone';

export default function SectionKondisiPositif({
    labelStyle, inputStyle, cardStyle, sectionTitleStyle,
    positiveConditions,
    addPositiveCondition,
    removePositiveCondition,
    updatePositiveCondition,
    maxPositive,
    errors = {},
}) {
    const atLimit = maxPositive > 0 && positiveConditions.length >= maxPositive;
    const activeLabelStyle = labelStyle || { fontSize: '11px', fontWeight: 600, color: 'var(--text-secondary)', marginBottom: '4px', display: 'block' };

    const filterFiles10MB = (files) => {
        const valid = [];
        (files || []).forEach(f => {
            if (f.size > 10 * 1024 * 1024) {
                alert(`Berkas "${f.name}" melebihi batas maksimal 10MB.`);
            } else {
                valid.push(f);
            }
        });
        return valid;
    };

    return (
        <div style={cardStyle}>
            <h3 style={sectionTitleStyle}>Perilaku / Kondisi Positif Yang Diamati <span style={{ color: 'var(--danger)' }}>*</span></h3>

            {errors.positives && (
                <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginBottom: '10px' }}>
                    {errors.positives[0]}
                </span>
            )}

            <div style={{ display: 'flex', flexDirection: 'column', gap: '14px', marginBottom: '12px' }}>
                {positiveConditions.map((pos, idx) => (
                    <div
                        key={idx}
                        style={{
                            border: '1px solid var(--border-color)',
                            borderRadius: '8px',
                            padding: '14px',
                            backgroundColor: '#fff',
                        }}
                    >
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
                            <span style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-primary)' }}>
                                Kondisi Positif #{idx + 1}
                            </span>
                            {positiveConditions.length > 1 && (
                                <button
                                    type="button"
                                    onClick={() => removePositiveCondition(idx)}
                                    style={{
                                        background: 'none',
                                        border: '1px solid var(--border-color)',
                                        borderRadius: '6px',
                                        padding: '4px 8px',
                                        cursor: 'pointer',
                                        color: 'var(--danger)',
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        gap: '4px',
                                        fontSize: '11px',
                                    }}
                                >
                                    <X size={13} /> Hapus
                                </button>
                            )}
                        </div>

                        <div style={{ marginBottom: '12px' }}>
                            <label style={activeLabelStyle}>
                                Deskripsi Kondisi Positif <span style={{ color: 'var(--danger)' }}>*</span>
                            </label>
                            <textarea
                                rows={3}
                                value={pos.description}
                                onChange={e => updatePositiveCondition(idx, 'description', e.target.value)}
                                placeholder={`Kondisi positif #${idx + 1}...`}
                                style={{ ...inputStyle, width: '100%', resize: 'vertical' }}
                            />
                            {errors[`positives.${idx}.description`] && (
                                <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                                    Deskripsi kondisi positif wajib diisi.
                                </span>
                            )}
                        </div>

                        {/* Upload Lampiran Kondisi Positif */}
                        <div>
                            <label style={activeLabelStyle}>
                                Lampiran Kondisi Positif (Maksimal 10MB per berkas, opsional)
                            </label>
                            <FileDropzone
                                accept=".pdf,.png,.jpeg,.jpg"
                                onFileDrop={files => updatePositiveCondition(idx, 'files', [...(pos.files || []), ...filterFiles10MB(files)])}
                            />

                            {/* Berkas Tersimpan Lama (Edit Mode) */}
                            {(pos.existingFiles || []).length > 0 && (
                                <div style={{ marginTop: '6px', display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                    {(pos.existingFiles || []).map((f) => (
                                        <div key={f.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '6px 10px', backgroundColor: '#e2e8f0', borderRadius: '4px', fontSize: '11px' }}>
                                            <div style={{ display: 'flex', alignItems: 'center', gap: '6px', overflow: 'hidden', maxWidth: '300px' }}>
                                                <span style={{ backgroundColor: '#0284c7', color: '#fff', fontSize: '9px', fontWeight: 700, padding: '2px 5px', borderRadius: '3px' }}>
                                                    Tersimpan
                                                </span>
                                                {f.blob_url ? (
                                                    <a href={f.blob_url} target="_blank" rel="noreferrer" style={{ color: 'var(--primary)', fontWeight: 600, textDecoration: 'underline', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                                                        {f.file || 'Berkas Lampiran'}
                                                    </a>
                                                ) : (
                                                    <span style={{ color: 'var(--text-primary)', fontWeight: 600, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                                                        {f.file || 'Berkas Lampiran'}
                                                    </span>
                                                )}
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => updatePositiveCondition(idx, 'existingFiles', (pos.existingFiles || []).filter(item => item.id !== f.id))}
                                                title="Hapus berkas tersimpan"
                                                style={{ background: 'none', border: 'none', color: 'var(--danger)', cursor: 'pointer', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', padding: '2px', flexShrink: 0 }}
                                            >
                                                <Trash2 size={16} />
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            )}

                            {/* Berkas Baru yang Diunggah */}
                            {(pos.files || []).length > 0 && (
                                <div style={{ marginTop: '6px', display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                    {(pos.files || []).map((f, fi) => (
                                        <div key={fi} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '6px 10px', backgroundColor: '#f1f5f9', borderRadius: '4px', fontSize: '11px' }}>
                                            <span style={{ color: 'var(--text-primary)', fontWeight: 600, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', maxWidth: '260px' }}>{f.name}</span>
                                            <button
                                                type="button"
                                                onClick={() => updatePositiveCondition(idx, 'files', (pos.files || []).filter((_, i) => i !== fi))}
                                                title="Hapus berkas baru"
                                                style={{ background: 'none', border: 'none', color: 'var(--danger)', cursor: 'pointer', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', padding: '2px', flexShrink: 0 }}
                                            >
                                                <Trash2 size={16} />
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            )}

                            {errors[`positives.${idx}.files`] && (
                                <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                                    {errors[`positives.${idx}.files`][0]}
                                </span>
                            )}
                        </div>
                    </div>
                ))}
            </div>

            <button
                type="button"
                onClick={addPositiveCondition}
                disabled={atLimit}
                style={{
                    display: 'inline-flex', alignItems: 'center', gap: '6px',
                    padding: '8px 14px', border: '1px solid var(--border-color)',
                    borderRadius: '6px', backgroundColor: '#fff',
                    fontSize: '11px', fontWeight: 600, color: 'var(--text-primary)',
                    cursor: atLimit ? 'not-allowed' : 'pointer',
                    opacity: atLimit ? 0.5 : 1,
                }}
            >
                <Plus size={13} />
                Tambah Kondisi Positif{maxPositive > 0 ? ` (${positiveConditions.length}/${maxPositive})` : ''}
            </button>
        </div>
    );
}

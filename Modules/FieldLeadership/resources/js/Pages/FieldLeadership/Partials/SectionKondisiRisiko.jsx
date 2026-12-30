import { Plus, X, Trash2 } from 'lucide-react';

import FileDropzone from '@/Components/FileDropzone';
import React from 'react';
import SearchableSelect from '@/Components/SearchableSelect';

export default function SectionKondisiRisiko({
    inputStyle, cardStyle, sectionTitleStyle,
    isHazardReport,
    hasRiskObserved,
    setHasRiskObserved,
    hasNegativePtoAnswer = false,
    riskConditions,
    addRiskCondition,
    removeRiskCondition,
    updateRiskCondition,
    categories,
    typeKtaTta,
    potencies,
    maxRisk,
    errors = {},
}) {
    const atLimit = maxRisk > 0 && riskConditions.length >= maxRisk;
    const labelStyle = { fontSize: '11px', fontWeight: 600, color: 'var(--text-secondary)', marginBottom: '4px', display: 'block' };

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
            {/* Pertanyaan YA / TIDAK (Hanya untuk PTO / TTT) */}
            {!isHazardReport && (
                <div style={{
                    backgroundColor: '#fff',
                    border: '1px solid var(--border-color)',
                    borderRadius: '8px',
                    padding: '16px',
                    marginBottom: hasRiskObserved ? '24px' : '0',
                }}>
                    <label style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text-primary)', marginBottom: '8px', display: 'block' }}>
                        Apakah ada Perilaku / Kondisi berisiko yang diamati? <span style={{ color: 'var(--danger)' }}>*</span>
                    </label>
                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
                        <button
                            type="button"
                            onClick={() => setHasRiskObserved(true)}
                            style={{
                                padding: '6px 20px',
                                borderRadius: '20px',
                                fontSize: '11px',
                                fontWeight: 700,
                                cursor: 'pointer',
                                border: `1.5px solid ${hasRiskObserved ? '#16a34a' : 'var(--border-color)'}`,
                                backgroundColor: hasRiskObserved ? '#f0fdf4' : '#fff',
                                color: hasRiskObserved ? '#16a34a' : 'var(--text-muted)',
                                transition: 'all 0.15s',
                            }}
                        >
                            YA
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                if (hasNegativePtoAnswer) return;
                                setHasRiskObserved(false);
                            }}
                            disabled={hasNegativePtoAnswer}
                            style={{
                                padding: '6px 20px',
                                borderRadius: '20px',
                                fontSize: '11px',
                                fontWeight: 700,
                                cursor: hasNegativePtoAnswer ? 'not-allowed' : 'pointer',
                                opacity: hasNegativePtoAnswer ? 0.5 : 1,
                                border: `1.5px solid ${!hasRiskObserved ? '#dc2626' : 'var(--border-color)'}`,
                                backgroundColor: !hasRiskObserved ? '#fef2f2' : '#fff',
                                color: !hasRiskObserved ? '#dc2626' : 'var(--text-muted)',
                                transition: 'all 0.15s',
                            }}
                        >
                            TIDAK
                        </button>
                    </div>
                </div>
            )}

            {/* Bagian Temuan Risiko (Muncul jika isHazardReport ATAU hasRiskObserved == true) */}
            {(isHazardReport || hasRiskObserved) && (
                <>
                    <h3 style={sectionTitleStyle}>
                        {isHazardReport ? 'Kondisi Beresiko yang Diamati' : 'Perilaku / Kondisi Beresiko yang Diamati'} <span style={{ color: 'var(--danger)' }}>*</span>
                    </h3>

                    {errors.risks && (
                        <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginBottom: '10px' }}>
                            {errors.risks[0]}
                        </span>
                    )}

                    <div style={{ display: 'flex', flexDirection: 'column', gap: '16px', marginBottom: '16px' }}>
                {riskConditions.map((risk, idx) => {
                    const selectedCat = categories.find(c => String(c.id) === String(risk.category_id));
                    const catName = selectedCat ? selectedCat.name : (isHazardReport ? 'Kondisi Tidak Aman' : '');
                    const filteredTypes = typeKtaTta.filter(t => {
                        const tType = String(t.type || '').toUpperCase();
                        if (catName === 'Kondisi Tidak Aman' || catName === 'KTA') {
                            return tType === 'KTA' || tType === 'KONDISI TIDAK AMAN';
                        }
                        if (catName === 'Tindakan Tidak Aman' || catName === 'TTA') {
                            return tType === 'TTA' || tType === 'TINDAKAN TIDAK AMAN';
                        }
                        return false;
                    });

                    return (
                        <div
                            key={idx}
                            style={{
                                backgroundColor: '#f8fafc',
                                border: '1px solid var(--border-color)',
                                borderRadius: '8px',
                                padding: '16px',
                            }}
                        >
                            {/* Row header */}
                            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' }}>
                                <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--primary)' }}>
                                    Temuan Risiko #{idx + 1}
                                </span>
                                {riskConditions.length > 1 && (
                                    <button
                                        type="button"
                                        onClick={() => removeRiskCondition(idx)}
                                        style={{
                                            background: 'none', border: 'none', cursor: 'pointer',
                                            color: 'var(--danger)', display: 'inline-flex',
                                            alignItems: 'center', gap: '4px', fontSize: '11px',
                                        }}
                                    >
                                        <X size={13} /> Hapus
                                    </button>
                                )}
                            </div>

                            {/* Deskripsi */}
                            <div style={{ marginBottom: '12px' }}>
                                <label style={labelStyle}>
                                    Deskripsi Temuan <span style={{ color: 'var(--danger)' }}>*</span>
                                </label>
                                <textarea
                                    rows={3}
                                    value={risk.description}
                                    onChange={e => updateRiskCondition(idx, 'description', e.target.value)}
                                    placeholder="Deskripsikan kondisi beresiko yang ditemukan..."
                                    style={{ ...inputStyle, resize: 'vertical' }}
                                />
                                {errors[`risks.${idx}.description`] && (
                                    <span style={{ color: 'var(--danger)', fontSize: '11px' }}>
                                        {errors[`risks.${idx}.description`][0]}
                                    </span>
                                )}
                            </div>

                            {/* Kategori + KTA/TTA + Potensi */}
                            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '12px', marginBottom: '12px' }}>
                                <div>
                                    <label style={labelStyle}>Kategori <span style={{ color: 'var(--danger)' }}>*</span></label>
                                    {isHazardReport ? (
                                        <input
                                            type="text"
                                            value="Kondisi Tidak Aman"
                                            disabled
                                            style={{ ...inputStyle, backgroundColor: '#e2e8f0', color: 'var(--text-muted)' }}
                                        />
                                    ) : (
                                        <SearchableSelect
                                            options={categories
                                                .filter(c => ['Kondisi Tidak Aman', 'Tindakan Tidak Aman'].includes(c.name))
                                                .map(c => ({ id: c.id, name: c.name }))
                                            }
                                            value={risk.category_id}
                                            onChange={val => {
                                                updateRiskCondition(idx, 'category_id', val);
                                                updateRiskCondition(idx, 'type_id', '');
                                            }}
                                            placeholder="— Pilih Kategori —"
                                        />
                                    )}
                                    {errors[`risks.${idx}.category_id`] && (
                                        <span style={{ color: 'var(--danger)', fontSize: '11px' }}>{errors[`risks.${idx}.category_id`][0]}</span>
                                    )}
                                </div>

                                <div>
                                    <label style={labelStyle}>Jenis KTA / TTA <span style={{ color: 'var(--danger)' }}>*</span></label>
                                    <SearchableSelect
                                        options={filteredTypes.map(t => ({
                                            id: t.id,
                                            name: t.code ? `${t.code} — ${t.name}` : t.name,
                                        }))}
                                        value={risk.type_id}
                                        onChange={val => updateRiskCondition(idx, 'type_id', val)}
                                        placeholder={(!risk.category_id && !isHazardReport) ? 'Pilih Kategori dulu' : (filteredTypes.length === 0 ? 'Tidak ada data' : '— Pilih Jenis —')}
                                    />
                                    {errors[`risks.${idx}.type_id`] && (
                                        <span style={{ color: 'var(--danger)', fontSize: '11px' }}>{errors[`risks.${idx}.type_id`][0]}</span>
                                    )}
                                </div>

                                <div>
                                    <label style={labelStyle}>Tingkat Risiko / Potensi <span style={{ color: 'var(--danger)' }}>*</span></label>
                                    <select
                                        value={risk.potency_id}
                                        onChange={e => updateRiskCondition(idx, 'potency_id', e.target.value)}
                                        style={inputStyle}
                                    >
                                        <option value="">— Pilih Potensi —</option>
                                        {potencies.map(p => <option key={p.id} value={p.id}>{p.name}</option>)}
                                    </select>
                                    {errors[`risks.${idx}.potency_id`] && (
                                        <span style={{ color: 'var(--danger)', fontSize: '11px' }}>{errors[`risks.${idx}.potency_id`][0]}</span>
                                    )}
                                </div>
                            </div>

                            {/* Upload Lampiran Temuan Risiko */}
                            <div style={{ marginBottom: '14px' }}>
                                <label style={labelStyle}>
                                    Lampiran Temuan Risiko (Maksimal 10MB per berkas) <span style={{ color: 'var(--danger)' }}>*</span>
                                </label>
                                <FileDropzone
                                    accept=".pdf,.png,.jpeg,.jpg"
                                    onFileDrop={files => updateRiskCondition(idx, 'files', [...(risk.files || []), ...filterFiles10MB(files)])}
                                />

                                {/* Berkas Tersimpan Lama (Edit Mode) */}
                                {(risk.existingFiles || []).length > 0 && (
                                    <div style={{ marginTop: '6px', display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                        {(risk.existingFiles || []).map((f) => (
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
                                                    onClick={() => updateRiskCondition(idx, 'existingFiles', (risk.existingFiles || []).filter(item => item.id !== f.id))}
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
                                {(risk.files || []).length > 0 && (
                                    <div style={{ marginTop: '6px', display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                        {(risk.files || []).map((f, fi) => (
                                            <div key={fi} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '6px 10px', backgroundColor: '#f1f5f9', borderRadius: '4px', fontSize: '11px' }}>
                                                <span style={{ color: 'var(--text-primary)', fontWeight: 600, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', maxWidth: '260px' }}>{f.name}</span>
                                                <button
                                                    type="button"
                                                    onClick={() => updateRiskCondition(idx, 'files', (risk.files || []).filter((_, i) => i !== fi))}
                                                    title="Hapus berkas baru"
                                                    style={{ background: 'none', border: 'none', color: 'var(--danger)', cursor: 'pointer', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', padding: '2px', flexShrink: 0 }}
                                                >
                                                    <Trash2 size={16} />
                                                </button>
                                            </div>
                                        ))}
                                    </div>
                                )}

                                {errors[`risks.${idx}.files`] && (
                                    <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                                        {errors[`risks.${idx}.files`][0]}
                                    </span>
                                )}
                            </div>

                            {/* Pilihan Perbaikan Langsung (Ya / Tidak) */}
                            {!isHazardReport && (
                                <div style={{ marginBottom: risk.repaired ? '14px' : '8px' }}>
                                    <label style={{ ...labelStyle, marginBottom: '6px' }}>
                                        Apakah Langsung Dilakukan Perbaikan?
                                    </label>
                                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
                                        <button
                                            type="button"
                                            onClick={() => updateRiskCondition(idx, 'repaired', true)}
                                            style={{
                                                padding: '5px 16px',
                                                borderRadius: '20px',
                                                fontSize: '11px',
                                                fontWeight: 700,
                                                cursor: 'pointer',
                                                border: `1.5px solid ${risk.repaired ? '#16a34a' : 'var(--border-color)'}`,
                                                backgroundColor: risk.repaired ? '#f0fdf4' : '#fff',
                                                color: risk.repaired ? '#16a34a' : 'var(--text-muted)',
                                                transition: 'all 0.15s',
                                            }}
                                        >
                                            Ya
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => updateRiskCondition(idx, 'repaired', false)}
                                            style={{
                                                padding: '5px 16px',
                                                borderRadius: '20px',
                                                fontSize: '11px',
                                                fontWeight: 700,
                                                cursor: 'pointer',
                                                border: `1.5px solid ${!risk.repaired ? '#dc2626' : 'var(--border-color)'}`,
                                                backgroundColor: !risk.repaired ? '#fef2f2' : '#fff',
                                                color: !risk.repaired ? '#dc2626' : 'var(--text-muted)',
                                                transition: 'all 0.15s',
                                            }}
                                        >
                                            Tidak
                                        </button>
                                    </div>
                                </div>
                            )}

                            {/* Repair detail (when repaired = true) */}
                            {risk.repaired && (
                                <div style={{
                                    backgroundColor: '#fff',
                                    border: '1px solid var(--border-color)',
                                    borderRadius: '6px',
                                    padding: '14px',
                                    marginTop: '8px',
                                }}>
                                    <div style={{ marginBottom: '12px' }}>
                                        <label style={labelStyle}>
                                            Tindakan Perbaikan <span style={{ color: 'var(--danger)' }}>*</span>
                                        </label>
                                        <textarea
                                            rows={3}
                                            value={risk.repair_action}
                                            onChange={e => updateRiskCondition(idx, 'repair_action', e.target.value)}
                                            placeholder="Deskripsikan tindakan perbaikan yang dilakukan..."
                                            style={{ ...inputStyle, resize: 'vertical' }}
                                        />
                                        {errors[`risks.${idx}.repair_action`] && (
                                            <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                                                {errors[`risks.${idx}.repair_action`][0]}
                                            </span>
                                        )}
                                    </div>

                                    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '12px', marginBottom: '12px' }}>
                                        <div>
                                            <label style={labelStyle}>Jenis Tindakan Perbaikan <span style={{ color: 'var(--danger)' }}>*</span></label>
                                            <select
                                                value={risk.type_action}
                                                onChange={e => updateRiskCondition(idx, 'type_action', e.target.value)}
                                                style={inputStyle}
                                            >
                                                <option value="">— Pilih Jenis —</option>
                                                <option value="Rekayasa Engineer (Eliminasi, Subsitusi, Isolasi)">Rekayasa Engineer (Eliminasi, Subsitusi, Isolasi)</option>
                                                <option value="Praktik Kerja">Praktik Kerja</option>
                                                <option value="administrasi">administrasi</option>
                                                <option value="Alat pelindung diri">Alat pelindung diri</option>
                                                {risk.type_action && ![
                                                    'Rekayasa Engineer (Eliminasi, Subsitusi, Isolasi)',
                                                    'Praktik Kerja',
                                                    'administrasi',
                                                    'Alat pelindung diri'
                                                ].includes(risk.type_action) && (
                                                    <option value={risk.type_action}>{risk.type_action}</option>
                                                )}
                                            </select>
                                            {errors[`risks.${idx}.type_action`] && (
                                                <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                                                    {errors[`risks.${idx}.type_action`][0]}
                                                </span>
                                            )}
                                        </div>
                                        <div>
                                            <label style={labelStyle}>Nama Pengawas (yang melakukan perbaikan) <span style={{ color: 'var(--danger)' }}>*</span></label>
                                            <input
                                                type="text"
                                                value={risk.supervisor}
                                                onChange={e => updateRiskCondition(idx, 'supervisor', e.target.value)}
                                                placeholder="Nama pengawas (yang melakukan perbaikan)"
                                                style={inputStyle}
                                            />
                                            {errors[`risks.${idx}.supervisor`] && (
                                                <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                                                    {errors[`risks.${idx}.supervisor`][0]}
                                                </span>
                                            )}
                                        </div>
                                    </div>

                                    {/* Upload Lampiran Tindakan Perbaikan */}
                                    <div>
                                        <label style={labelStyle}>
                                            Lampiran Tindakan Perbaikan (Maksimal 10MB per berkas) <span style={{ color: 'var(--danger)' }}>*</span>
                                        </label>
                                        <FileDropzone
                                            accept=".pdf,.png,.jpeg,.jpg"
                                            onFileDrop={files => updateRiskCondition(idx, 'filesCA', [...(risk.filesCA || []), ...filterFiles10MB(files)])}
                                        />

                                        {/* Berkas CA Lama Tersimpan */}
                                        {(risk.existingFilesCA || []).length > 0 && (
                                            <div style={{ marginTop: '6px', display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                                {(risk.existingFilesCA || []).map((f) => (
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
                                                            onClick={() => updateRiskCondition(idx, 'existingFilesCA', (risk.existingFilesCA || []).filter(item => item.id !== f.id))}
                                                            title="Hapus berkas tersimpan"
                                                            style={{ background: 'none', border: 'none', color: 'var(--danger)', cursor: 'pointer', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', padding: '2px', flexShrink: 0 }}
                                                        >
                                                            <Trash2 size={16} />
                                                        </button>
                                                    </div>
                                                ))}
                                            </div>
                                        )}

                                        {/* Berkas CA Baru yang Diunggah */}
                                        {(risk.filesCA || []).length > 0 && (
                                            <div style={{ marginTop: '6px', display: 'flex', flexDirection: 'column', gap: '4px' }}>
                                                {(risk.filesCA || []).map((f, fi) => (
                                                    <div key={fi} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '6px 10px', backgroundColor: '#f1f5f9', borderRadius: '4px', fontSize: '11px' }}>
                                                        <span style={{ color: 'var(--text-primary)', fontWeight: 600, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', maxWidth: '260px' }}>{f.name}</span>
                                                        <button
                                                            type="button"
                                                            onClick={() => updateRiskCondition(idx, 'filesCA', (risk.filesCA || []).filter((_, i) => i !== fi))}
                                                            title="Hapus berkas baru"
                                                            style={{ background: 'none', border: 'none', color: 'var(--danger)', cursor: 'pointer', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', padding: '2px', flexShrink: 0 }}
                                                        >
                                                            <Trash2 size={16} />
                                                        </button>
                                                    </div>
                                                ))}
                                            </div>
                                        )}

                                        {errors[`risks.${idx}.filesCA`] && (
                                            <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                                                {errors[`risks.${idx}.filesCA`][0]}
                                            </span>
                                        )}
                                    </div>
                                </div>
                            )}
                        </div>
                    );
                })}
            </div>

            <button
                type="button"
                onClick={addRiskCondition}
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
                Tambah Temuan Risiko{maxRisk > 0 ? ` (${riskConditions.length}/${maxRisk})` : ''}
            </button>
            </>
            )}
        </div>
    );
}

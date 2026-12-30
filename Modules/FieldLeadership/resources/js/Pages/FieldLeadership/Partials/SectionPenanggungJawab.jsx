import React from 'react';
import SearchableSelect from '@/Components/SearchableSelect';
import { AlertTriangle, CheckCircle2 } from 'lucide-react';

export default function SectionPenanggungJawab({
    labelStyle, inputStyle, cardStyle, sectionTitleStyle,
    pjaId, setPjaId, pjaList, sectionId,
    areaLocationId,
    isAreaSuitable, setIsAreaSuitable,
    isImmediateAction, setIsImmediateAction,
    type, setType,
    personilOnReview, setPersonilOnReview,
    personilOnReviewName, setPersonilOnReviewName,
    job, setJob,
    errors,
}) {
    return (
        <div style={cardStyle}>
            <h3 style={sectionTitleStyle}>Penanggung Jawab &amp; Field Leadership</h3>

            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, minmax(0, 1fr))', gap: '16px', marginBottom: '16px' }}>

                {/* PJA */}
                <div style={{ minWidth: 0 }}>
                    <label style={labelStyle}>
                        Penanggung Jawab Area (PJA) <span style={{ color: 'var(--danger)' }}>*</span>
                    </label>
                    <SearchableSelect
                        options={pjaList.map(p => ({
                            id: p.id,
                            name: p.name + (p.area_name && p.area_name !== '—' ? ` — ${p.area_name}` : ''),
                        }))}
                        value={pjaId}
                        onChange={setPjaId}
                        placeholder={!sectionId ? 'Pilih Section dulu' : '— Pilih PJA —'}
                    />
                    {!sectionId && (
                        <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>Pilih Section terlebih dahulu</span>
                    )}
                    {pjaId && areaLocationId && (
                        <div style={{
                            marginTop: '8px',
                            padding: '6px 10px',
                            borderRadius: '6px',
                            fontSize: '11px',
                            display: 'flex',
                            alignItems: 'center',
                            gap: '6px',
                            backgroundColor: isAreaSuitable ? 'rgba(34, 197, 94, 0.08)' : 'rgba(239, 68, 68, 0.08)',
                            border: `1px solid ${isAreaSuitable ? 'rgba(34, 197, 94, 0.25)' : 'rgba(239, 68, 68, 0.25)'}`,
                            color: isAreaSuitable ? 'var(--success)' : 'var(--danger)',
                            fontWeight: 600,
                        }}>
                            {isAreaSuitable ? (
                                <>
                                    <CheckCircle2 size={14} style={{ flexShrink: 0 }} />
                                    <span>Area kerja sesuai dengan PJA yang ditunjuk.</span>
                                </>
                            ) : (
                                <>
                                    <AlertTriangle size={14} style={{ flexShrink: 0 }} />
                                    <span>Area kerja tidak sesuai dengan PJA yang ditunjuk (salah area).</span>
                                </>
                            )}
                        </div>
                    )}
                    {errors.pja_id && <span style={{ color: 'var(--danger)', fontSize: '11px' }}>{errors.pja_id[0]}</span>}
                </div>

                {/* Jenis FL */}
                <div>
                    <label style={labelStyle}>
                        Jenis Field Leadership <span style={{ color: 'var(--danger)' }}>*</span>
                    </label>
                    <select value={type} onChange={e => setType(e.target.value)} style={inputStyle}>
                        <option value="Planned Task Observation">Planned Task Observation (PTO)</option>
                        <option value="Take Time Talk">Take Time Talk (TTT)</option>
                        <option value="Hazard Report">Hazard Report</option>
                    </select>
                    {errors.type && <span style={{ color: 'var(--danger)', fontSize: '11px' }}>{errors.type[0]}</span>}
                </div>

                {/* Jumlah Personil */}
                <div>
                    <label style={labelStyle}>Jumlah Personil Yang Diamati <span style={{ color: 'var(--danger)' }}>*</span></label>
                    <input
                        type="number"
                        min="0"
                        max="5"
                        value={personilOnReview}
                        onChange={e => setPersonilOnReview(e.target.value)}
                        placeholder="0"
                        style={inputStyle}
                    />
                    {errors.personil_on_review && (
                        <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                            {errors.personil_on_review[0]}
                        </span>
                    )}
                </div>

                {/* Nama Personil */}
                <div>
                    <label style={labelStyle}>Nama Personil Yang Diamati <span style={{ color: 'var(--danger)' }}>*</span></label>
                    <input
                        type="text"
                        value={personilOnReviewName}
                        onChange={e => setPersonilOnReviewName(e.target.value)}
                        placeholder="Nama personil yang diamati"
                        style={inputStyle}
                    />
                    {errors.personil_on_review_name && (
                        <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                            {errors.personil_on_review_name[0]}
                        </span>
                    )}
                </div>

            </div>

            {/* Checkbox: Tindak Lanjut Saat Itu */}
            {/* <div style={{ marginBottom: '12px' }}>
                <label style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontSize: '12px', color: 'var(--text-primary)' }}>
                    <input
                        type="checkbox"
                        checked={isImmediateAction}
                        onChange={e => setIsImmediateAction(e.target.checked)}
                    />
                    Apakah tindak lanjut dilakukan saat itu juga?
                </label>
                <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginTop: '3px', marginLeft: '20px' }}>
                    Centang jika tindakan korektif langsung dilakukan di tempat saat observasi.
                </div>
            </div> */}

            {/* Checkbox Area Suitable — tampil hanya jika is_immediate_action = true */}
            {/* {isImmediateAction && (
                <div style={{ marginBottom: '16px', padding: '10px 12px', backgroundColor: 'rgba(21,59,115,0.04)', borderRadius: '8px', border: '1px solid rgba(21,59,115,0.1)' }}>
                    <label style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontSize: '12px', color: 'var(--text-primary)' }}>
                        <input
                            type="checkbox"
                            checked={isAreaSuitable}
                            onChange={e => setIsAreaSuitable(e.target.checked)}
                        />
                        Apakah Area Kerja Sesuai dengan PJA yang Ditunjuk?
                    </label>
                    {!isAreaSuitable && (
                        <div style={{ marginTop: '6px', marginLeft: '20px', fontSize: '11px', color: 'var(--danger)', fontWeight: 600 }}>
                            ⚠ Area tidak sesuai — dokumen akan dikirim ke CRS untuk ganti PJA setelah disubmit.
                        </div>
                    )}
                </div>
            )} */}

            {/* Tugas / SOP */}
            <div>
                <label style={labelStyle}>Tugas / SOP / WI yang Diamati <span style={{ color: 'var(--danger)' }}>*</span></label>
                <textarea
                    rows={3}
                    value={job}
                    onChange={e => setJob(e.target.value)}
                    placeholder="Deskripsikan tugas, SOP, atau WI yang diamati..."
                    style={{ ...inputStyle, resize: 'vertical' }}
                />
                {errors.job && (
                    <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                        {errors.job[0]}
                    </span>
                )}
            </div>
        </div>
    );
}

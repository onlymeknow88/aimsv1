import React from 'react';

export default function SectionWaktuKunjungan({
    labelStyle, inputStyle, cardStyle, sectionTitleStyle,
    visitTime, setVisitTime,
    errors = {},
}) {
    return (
        <div style={cardStyle}>
            <h3 style={sectionTitleStyle}>Jumlah Waktu Kunjungan <span style={{ color: 'var(--danger)' }}>*</span></h3>
            <div style={{ display: 'flex', alignItems: 'center', maxWidth: '220px' }}>
                <input
                    type="number"
                    min="1"
                    max="30"
                    value={visitTime}
                    onChange={e => setVisitTime(e.target.value)}
                    placeholder="0"
                    style={{ ...inputStyle, borderRadius: '6px 0 0 6px', borderRight: 'none' }}
                />
                <span style={{
                    padding: '8px 14px',
                    border: '1px solid var(--border-color)',
                    borderRadius: '0 6px 6px 0',
                    backgroundColor: '#f8fafc',
                    fontSize: '12px',
                    color: 'var(--text-secondary)',
                    whiteSpace: 'nowrap',
                    flexShrink: 0,
                }}>
                    Menit
                </span>
            </div>
            {errors.visit_time && (
                <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '6px' }}>
                    {errors.visit_time[0]}
                </span>
            )}
        </div>
    );
}
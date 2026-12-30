import React from 'react';
import SearchableSelect from '@/Components/SearchableSelect';

export default function SectionInfoUmum({
    labelStyle, inputStyle, cardStyle, sectionTitleStyle,
    masterLoading,
    date, setDate,
    companyId, setCompanyId, companies = [],
    detailCompany,
    departmentId, setDepartmentId, departmentsList = [],
    sectionId, setSectionId, sectionsList = [],
    areaLocationId, setAreaLocationId, areaLocationsList = [],
    detailLocation, setDetailLocation,
    errors = {},
}) {
    return (
        <div style={cardStyle}>
            <h3 style={sectionTitleStyle}>Informasi Umum</h3>

            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, minmax(0, 1fr))', gap: '16px', marginBottom: '16px' }}>

                {/* Tanggal */}
                <div>
                    <label style={labelStyle}>Tanggal <span style={{ color: 'var(--danger)' }}>*</span></label>
                    <input
                        type="date"
                        value={date}
                        onChange={e => setDate(e.target.value)}
                        style={inputStyle}
                    />
                    {errors.date && <span style={{ color: 'var(--danger)', fontSize: '11px' }}>{errors.date[0]}</span>}
                </div>

                {/* Perusahaan Langsung */}
                <div>
                    <label style={labelStyle}>Perusahaan <span style={{ color: 'var(--danger)' }}>*</span></label>
                    <SearchableSelect
                        options={companies.map(c => ({ id: c.id, name: c.company_name || c.name }))}
                        value={companyId}
                        onChange={setCompanyId}
                        placeholder={masterLoading ? 'Memuat...' : '— Pilih Perusahaan —'}
                    />
                    {errors.company_id && <span style={{ color: 'var(--danger)', fontSize: '11px' }}>{errors.company_id[0]}</span>}
                </div>

                {/* Department (Wajib Isi dengan Kode Bisnis Proses) */}
                <div>
                    <label style={labelStyle}>Department <span style={{ color: 'var(--danger)' }}>*</span></label>
                    <SearchableSelect
                        options={departmentsList.map(d => ({
                            id: d.id,
                            name: d.display_name || (d.document_code ? `${d.document_code} - ${d.name}` : (d.code ? `${d.code} - ${d.name}` : d.name)),
                        }))}
                        value={departmentId}
                        onChange={setDepartmentId}
                        placeholder={masterLoading ? 'Memuat...' : '— Pilih Department —'}
                    />
                    {errors.department_id && <span style={{ color: 'var(--danger)', fontSize: '11px' }}>{errors.department_id[0]}</span>}
                </div>

                {/* Section */}
                <div>
                    <label style={labelStyle}>Section <span style={{ color: 'var(--danger)' }}>*</span></label>
                    <SearchableSelect
                        options={sectionsList.map(s => ({ id: s.id, name: s.name }))}
                        value={sectionId}
                        onChange={setSectionId}
                        placeholder={!departmentId ? 'Pilih Department dulu' : '— Pilih Section —'}
                    />
                    {errors.section_id && <span style={{ color: 'var(--danger)', fontSize: '11px' }}>{errors.section_id[0]}</span>}
                </div>

                {/* Area Location (Full width row) */}
                <div style={{ gridColumn: '1 / -1' }}>
                    <label style={labelStyle}>Area Lokasi <span style={{ color: 'var(--danger)' }}>*</span></label>
                    <SearchableSelect
                        options={areaLocationsList.map(l => ({ id: l.id, name: l.name }))}
                        value={areaLocationId}
                        onChange={setAreaLocationId}
                        placeholder={!sectionId ? 'Pilih Section dulu' : '— Pilih Area Lokasi —'}
                    />
                    {errors.area_location_id && <span style={{ color: 'var(--danger)', fontSize: '11px' }}>{errors.area_location_id[0]}</span>}
                </div>

            </div>

            {/* Detail Location */}
            <div>
                <label style={labelStyle}>Detail Lokasi <span style={{ color: 'var(--danger)' }}>*</span></label>
                <textarea
                    rows={3}
                    value={detailLocation}
                    onChange={e => setDetailLocation(e.target.value)}
                    placeholder="Deskripsi detail lokasi..."
                    style={{ ...inputStyle, resize: 'vertical' }}
                />
                {errors.detail_location && (
                    <span style={{ color: 'var(--danger)', fontSize: '11px', display: 'block', marginTop: '4px' }}>
                        {errors.detail_location[0]}
                    </span>
                )}
            </div>
        </div>
    );
}

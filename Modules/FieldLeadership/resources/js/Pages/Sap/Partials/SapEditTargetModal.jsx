import React from 'react';
import { X, AlertCircle } from 'lucide-react';

export default function SapEditTargetModal({
    selectedEmp,
    onClose,
    year,
    annualTargetInput,
    setAnnualTargetInput,
    submittingTarget,
    handleSaveTarget,
}) {
    if (!selectedEmp) return null;

    return (
        <div style={{
            position: 'fixed',
            inset: 0,
            backgroundColor: 'rgba(15, 23, 42, 0.5)',
            backdropFilter: 'blur(3px)',
            zIndex: 100,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px',
        }}>
            <div style={{
                backgroundColor: '#fff',
                borderRadius: '8px',
                maxWidth: '440px',
                width: '100%',
                padding: '24px',
                boxShadow: 'var(--shadow-lg, 0 10px 15px -3px rgba(0, 0, 0, 0.1))',
                border: '1px solid var(--border-color, #E7ECF3)',
            }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
                    <h3 style={{ fontSize: '16px', fontWeight: 700, color: 'var(--text-primary, #0f172a)', margin: 0 }}>
                        Atur Target Tahunan SAP
                    </h3>
                    <button
                        type="button"
                        onClick={onClose}
                        style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: 'var(--text-muted, #94a3b8)' }}
                    >
                        <X size={18} />
                    </button>
                </div>

                <p style={{ fontSize: '13px', color: 'var(--text-secondary, #64748b)', marginBottom: '16px' }}>
                    Personil: <strong style={{ color: 'var(--text-primary, #0f172a)' }}>{selectedEmp.name}</strong> ({selectedEmp.employee_number || 'Tanpa NIK'})
                </p>

                {selectedEmp.target_source === 'none' && (
                    <div style={{
                        display: 'flex',
                        alignItems: 'flex-start',
                        gap: '8px',
                        padding: '10px 12px',
                        marginBottom: '16px',
                        borderRadius: '6px',
                        backgroundColor: '#fffbeb',
                        border: '1px solid #fde68a',
                        fontSize: '12px',
                        color: '#92400e',
                        lineHeight: 1.5,
                    }}>
                        <AlertCircle size={14} style={{ flexShrink: 0, marginTop: '2px', color: '#d97706' }} />
                        <span>
                            Personil ini <strong>belum punya target</strong> karena belum dipetakan ke
                            kategori jabatan SAP dan belum ada data kehadiran. Isi target manual di
                            bawah, atau petakan grade-nya lebih dulu di tab <strong>Pemetaan Grade</strong>.
                        </span>
                    </div>
                )}

                {selectedEmp.target_source && selectedEmp.target_source !== 'manual' && selectedEmp.target_source !== 'none' && (
                    <div style={{
                        display: 'flex',
                        alignItems: 'flex-start',
                        gap: '8px',
                        padding: '10px 12px',
                        marginBottom: '16px',
                        borderRadius: '6px',
                        backgroundColor: '#f0f9ff',
                        border: '1px solid #bae6fd',
                        fontSize: '12px',
                        color: '#075985',
                        lineHeight: 1.5,
                    }}>
                        <AlertCircle size={14} style={{ flexShrink: 0, marginTop: '2px', color: '#0284c7' }} />
                        <span>
                            Target saat ini berasal dari{' '}
                            <strong>
                                {selectedEmp.target_source === 'grade-formula'
                                    ? 'formula bobot grade × kehadiran'
                                    : 'parameter tahunan default'}
                            </strong>
                            {selectedEmp.attendance?.total
                                ? ` (hadir ${selectedEmp.attendance.total} hari)`
                                : ''}
                            . Mengisi nilai di bawah akan menyimpannya sebagai target manual dan tidak akan ditimpa perhitungan otomatis.
                        </span>
                    </div>
                )}

                <form onSubmit={handleSaveTarget}>
                    <div style={{ marginBottom: '20px' }}>
                        <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: '#334155', marginBottom: '6px' }}>
                            Target Observasi Tahunan ({year})
                        </label>
                        <input
                            type="number"
                            min="0"
                            max="1000"
                            value={annualTargetInput}
                            onChange={(e) => setAnnualTargetInput(e.target.value)}
                            style={{
                                width: '100%',
                                height: '38px',
                                borderRadius: '6px',
                                border: '1px solid #cbd5e1',
                                padding: '0 12px',
                                fontSize: '13px',
                                fontWeight: 600,
                                boxSizing: 'border-box',
                            }}
                            required
                        />
                        <span style={{ fontSize: '11px', color: '#94a3b8', marginTop: '4px', display: 'block' }}>
                            Target bulanan otomatis dibagi rata ~{Math.ceil(annualTargetInput / 12)} per bulan.
                        </span>
                    </div>

                    <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px' }}>
                        <button
                            type="button"
                            onClick={onClose}
                            style={{
                                padding: '8px 16px',
                                borderRadius: '6px',
                                border: '1px solid #cbd5e1',
                                backgroundColor: '#fff',
                                fontSize: '12px',
                                fontWeight: 600,
                                color: '#64748b',
                                cursor: 'pointer',
                            }}
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={submittingTarget}
                            style={{
                                padding: '8px 16px',
                                borderRadius: '6px',
                                border: 'none',
                                backgroundColor: 'var(--primary, #153B73)',
                                fontSize: '12px',
                                fontWeight: 600,
                                color: '#fff',
                                cursor: submittingTarget ? 'not-allowed' : 'pointer',
                                opacity: submittingTarget ? 0.7 : 1,
                            }}
                        >
                            {submittingTarget ? 'Menyimpan...' : 'Simpan Target'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

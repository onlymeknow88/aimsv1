import React, { useState } from 'react';
import { X, Wrench, AlertCircle, Calendar } from 'lucide-react';
import { STATUS_CONFIG } from './DailyCell';

export default function CorrectiveModal({
    isOpen,
    onClose,
    onSave,
    employee,
    defaultDate,
    loading = false,
}) {
    const [startDate, setStartDate] = useState(defaultDate || new Date().toISOString().slice(0, 10));
    const [endDate, setEndDate] = useState(defaultDate || new Date().toISOString().slice(0, 10));
    const [status, setStatus] = useState('1');
    const [reason, setReason] = useState('');

    if (!isOpen || !employee) return null;

    const handleSubmit = (e) => {
        e.preventDefault();
        onSave({
            employee_id: employee.employee_id,
            start_date: startDate,
            end_date: endDate,
            status,
            reason,
        });
    };

    return (
        <div style={{
            position: 'fixed',
            top: 0,
            left: 0,
            width: '100vw',
            height: '100vh',
            zIndex: 9999,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            backgroundColor: 'rgba(15, 23, 42, 0.6)',
            backdropFilter: 'blur(3px)',
            padding: '16px',
            boxSizing: 'border-box',
        }}>
            <div style={{
                backgroundColor: '#fff',
                borderRadius: '12px',
                boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 8px 10px -6px rgba(0, 0, 0, 0.1)',
                maxWidth: '460px',
                width: '100%',
                overflow: 'hidden',
                border: '1px solid #e2e8f0',
            }}>
                {/* Header */}
                <div style={{
                    padding: '14px 18px',
                    backgroundColor: '#1e3a8a',
                    color: '#fff',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <div style={{ padding: '6px', backgroundColor: 'rgba(255,255,255,0.15)', borderRadius: '6px' }}>
                            <Wrench size={16} style={{ color: '#fde047' }} />
                        </div>
                        <div>
                            <h3 style={{ margin: 0, fontSize: '14px', fontWeight: 800 }}>Koreksi Jadwal Roster</h3>
                            <p style={{ margin: '2px 0 0', fontSize: '11px', color: '#bfdbfe' }}>
                                {employee.name} {employee.employee_number ? `(${employee.employee_number})` : ''}
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        disabled={loading}
                        style={{ border: 'none', background: 'transparent', color: '#fff', cursor: 'pointer', padding: '4px' }}
                    >
                        <X size={18} />
                    </button>
                </div>

                {/* Form */}
                <form onSubmit={handleSubmit} style={{ padding: '18px', display: 'flex', flexDirection: 'column', gap: '14px' }}>
                    {/* Date Range */}
                    <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
                        <div>
                            <label style={{ display: 'flex', alignItems: 'center', gap: '4px', fontSize: '11px', fontWeight: 700, color: '#334155', marginBottom: '4px' }}>
                                <Calendar size={12} style={{ color: '#64748b' }} />
                                Dari Tanggal
                            </label>
                            <input
                                type="date"
                                value={startDate}
                                onChange={(e) => setStartDate(e.target.value)}
                                required
                                style={{
                                    width: '100%',
                                    height: '34px',
                                    padding: '0 8px',
                                    fontSize: '11px',
                                    borderRadius: '6px',
                                    border: '1px solid #cbd5e1',
                                    boxSizing: 'border-box',
                                    backgroundColor: '#f8fafc',
                                    outline: 'none',
                                }}
                            />
                        </div>
                        <div>
                            <label style={{ display: 'flex', alignItems: 'center', gap: '4px', fontSize: '11px', fontWeight: 700, color: '#334155', marginBottom: '4px' }}>
                                <Calendar size={12} style={{ color: '#64748b' }} />
                                Sampai Tanggal
                            </label>
                            <input
                                type="date"
                                value={endDate}
                                min={startDate}
                                onChange={(e) => setEndDate(e.target.value)}
                                required
                                style={{
                                    width: '100%',
                                    height: '34px',
                                    padding: '0 8px',
                                    fontSize: '11px',
                                    borderRadius: '6px',
                                    border: '1px solid #cbd5e1',
                                    boxSizing: 'border-box',
                                    backgroundColor: '#f8fafc',
                                    outline: 'none',
                                }}
                            />
                        </div>
                    </div>

                    {/* Status Target */}
                    <div>
                        <label style={{ display: 'block', fontSize: '11px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>
                            Status Hasil Koreksi
                        </label>
                        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(5, 1fr)', gap: '6px' }}>
                            {['1', 'FB', 'S', 'DL', 'OFF'].map((st) => {
                                const cfg = STATUS_CONFIG[st];
                                const isSelected = status === st;

                                return (
                                    <button
                                        type="button"
                                        key={st}
                                        onClick={() => setStatus(st)}
                                        style={{
                                            padding: '8px 4px',
                                            borderRadius: '8px',
                                            border: isSelected ? '2px solid #2563eb' : '1px solid #e2e8f0',
                                            backgroundColor: isSelected ? '#eff6ff' : '#fff',
                                            cursor: 'pointer',
                                            display: 'flex',
                                            flexDirection: 'column',
                                            alignItems: 'center',
                                            gap: '4px',
                                        }}
                                    >
                                        <span style={{
                                            width: '24px',
                                            height: '24px',
                                            borderRadius: '4px',
                                            backgroundColor: cfg.bg,
                                            color: cfg.color,
                                            border: cfg.border,
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'center',
                                            fontSize: '10px',
                                            fontWeight: 800,
                                        }}>
                                            {cfg.label}
                                        </span>
                                        <span style={{ fontSize: '10px', fontWeight: 700, color: '#475569' }}>
                                            {st}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    {/* Reason */}
                    <div>
                        <label style={{ display: 'block', fontSize: '11px', fontWeight: 700, color: '#334155', marginBottom: '4px' }}>
                            Alasan Koreksi / Catatan Operasional
                        </label>
                        <textarea
                            value={reason}
                            onChange={(e) => setReason(e.target.value)}
                            placeholder="Contoh: Perpanjangan field break karena cuaca/pesawat, tukar shift crew B, dsb..."
                            rows={3}
                            style={{
                                width: '100%',
                                padding: '8px 10px',
                                fontSize: '11px',
                                borderRadius: '6px',
                                border: '1px solid #cbd5e1',
                                boxSizing: 'border-box',
                                backgroundColor: '#f8fafc',
                                outline: 'none',
                                resize: 'vertical',
                            }}
                        />
                    </div>

                    {/* Info */}
                    <div style={{
                        padding: '10px 12px',
                        backgroundColor: '#eff6ff',
                        borderRadius: '6px',
                        border: '1px solid #bfdbfe',
                        display: 'flex',
                        alignItems: 'flex-start',
                        gap: '8px',
                        fontSize: '11px',
                        color: '#1e40af',
                    }}>
                        <AlertCircle size={14} style={{ color: '#2563eb', flexShrink: 0, marginTop: '2px' }} />
                        <span>
                            Status seluruh tanggal dalam rentang akan diperbarui, total HE otomatis dihitung ulang, dan disinkronkan ke SAP.
                        </span>
                    </div>

                    {/* Actions */}
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'flex-end', gap: '8px', paddingTop: '8px', borderTop: '1px solid #f1f5f9' }}>
                        <button
                            type="button"
                            onClick={onClose}
                            disabled={loading}
                            style={{
                                padding: '6px 12px',
                                fontSize: '11px',
                                fontWeight: 600,
                                borderRadius: '6px',
                                border: 'none',
                                backgroundColor: 'transparent',
                                color: '#64748b',
                                cursor: 'pointer',
                            }}
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={loading}
                            style={{
                                padding: '7px 16px',
                                fontSize: '11px',
                                fontWeight: 800,
                                borderRadius: '6px',
                                border: 'none',
                                backgroundColor: '#1d4ed8',
                                color: '#fff',
                                cursor: loading ? 'not-allowed' : 'pointer',
                                opacity: loading ? 0.6 : 1,
                            }}
                        >
                            {loading ? 'Menyimpan...' : 'Simpan Koreksi'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

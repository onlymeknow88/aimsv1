import React, { useState } from 'react';
import {
    Camera,
    X,
    Check,
    CheckCircle2,
    Download,
    Loader2,
    LayoutGrid,
    FileImage,
    Files,
    BarChart3,
    PieChart,
    TrendingUp,
    ShieldAlert,
    Building2,
    MapPin,
    AlertTriangle,
    Activity,
    Clock,
} from 'lucide-react';
import {
    PICA_CHART_TARGETS,
    captureSelectedChartsCombined,
    batchCaptureElements,
    formatCaptureFileName,
} from '../../../Utils/picaCaptureHelper';

const ICON_MAP = {
    all_full: LayoutGrid,
    kpi_summary: Activity,
    status_dist: PieChart,
    monthly_trend: TrendingUp,
    subjects: BarChart3,
    top_companies: Building2,
    top_departments: Building2,
    top_locations: MapPin,
    aging: Clock,
    severity: ShieldAlert,
    top_overdue: AlertTriangle,
};

export default function PicaDashboardCaptureModal({ isOpen, onClose }) {
    const individualOptions = PICA_CHART_TARGETS.filter((t) => !t.isAllFull && !t.isAllBatch);
    const allIndividualIds = individualOptions.map((opt) => opt.id);

    // Multi-select state: secara default semua grafik individual tercentang
    const [selectedTargets, setSelectedTargets] = useState(allIndividualIds);
    // Mode pengunduhan: 'combined' (1 gambar/halaman) | 'separate' (file terpisah)
    const [captureMode, setCaptureMode] = useState('combined');
    const [capturing, setCapturing] = useState(false);
    const [progress, setProgress] = useState(null);
    const [statusMessage, setStatusMessage] = useState('');

    if (!isOpen) return null;

    const toggleTarget = (id) => {
        if (capturing) return;
        setSelectedTargets((prev) => {
            if (prev.includes(id)) {
                return prev.filter((item) => item !== id);
            } else {
                return [...prev, id];
            }
        });
    };

    const handleSelectAll = () => {
        if (capturing) return;
        setSelectedTargets(allIndividualIds);
    };

    const handleDeselectAll = () => {
        if (capturing) return;
        setSelectedTargets([]);
    };

    const handleExecuteCapture = async () => {
        if (selectedTargets.length === 0) {
            alert('Silakan pilih minimal satu grafik untuk diunduh.');
            return;
        }

        setCapturing(true);
        setStatusMessage('Menyiapkan gambar...');

        try {
            if (captureMode === 'combined') {
                setStatusMessage(`Menggabungkan ${selectedTargets.length} grafik ke dalam 1 halaman JPG...`);
                await captureSelectedChartsCombined(
                    selectedTargets,
                    formatCaptureFileName(selectedTargets.length === allIndividualIds.length ? 'Dashboard_Full_Report' : 'Dashboard_Custom_Report')
                );
            } else {
                const targetsToCapture = PICA_CHART_TARGETS.filter((t) => selectedTargets.includes(t.id));
                setStatusMessage('Memulai unduh batch grafik terpilih...');
                await batchCaptureElements(targetsToCapture, ({ current, total, target }) => {
                    setProgress({ current, total });
                    setStatusMessage(`Mengunduh (${current}/${total}): ${target.title}...`);
                });
            }

            setStatusMessage('Berhasil diunduh!');
            setTimeout(() => {
                setCapturing(false);
                setProgress(null);
                setStatusMessage('');
                onClose();
            }, 1000);
        } catch (err) {
            console.error('Gagal capture JPG:', err);
            setStatusMessage('Gagal mengambil gambar. Silakan coba lagi.');
            setCapturing(false);
        }
    };

    const isAllSelected = selectedTargets.length === allIndividualIds.length;

    return (
        <div style={{
            position: 'fixed',
            inset: 0,
            zIndex: 99999,
            backgroundColor: 'rgba(15, 23, 42, 0.65)',
            backdropFilter: 'blur(4px)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px',
        }}>
            <div style={{
                backgroundColor: '#ffffff',
                borderRadius: '14px',
                width: '100%',
                maxWidth: '680px',
                maxHeight: '90vh',
                display: 'flex',
                flexDirection: 'column',
                boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)',
                overflow: 'hidden',
                border: '1px solid #e2e8f0',
            }}>
                {/* Header Modal */}
                <div style={{
                    padding: '18px 22px',
                    borderBottom: '1px solid #f1f5f9',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                        <div style={{
                            width: '36px',
                            height: '36px',
                            borderRadius: '8px',
                            backgroundColor: 'rgba(21, 59, 115, 0.08)',
                            color: 'var(--primary, #153B73)',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                        }}>
                            <Camera size={18} />
                        </div>
                        <div>
                            <h3 style={{ fontSize: '15px', fontWeight: 800, color: 'var(--text-primary, #0f172a)', margin: 0 }}>
                                Capture Grafik Dashboard PICA ke JPG
                            </h3>
                            <p style={{ fontSize: '11px', color: 'var(--text-secondary, #64748b)', margin: '2px 0 0 0' }}>
                                Centang grafik yang ingin dimasukkan, lalu unduh dalam 1 halaman gambar utuh atau file terpisah.
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={onClose}
                        disabled={capturing}
                        style={{
                            border: 'none',
                            background: 'transparent',
                            cursor: capturing ? 'not-allowed' : 'pointer',
                            color: '#94a3b8',
                            padding: '4px',
                            borderRadius: '6px',
                        }}
                    >
                        <X size={18} />
                    </button>
                </div>

                {/* Body Content */}
                <div style={{ padding: '20px 22px', overflowY: 'auto', flex: 1, display: 'flex', flexDirection: 'column', gap: '16px' }}>
                    {/* Mode Pengunduhan: Gabung 1 Halaman vs Terpisah */}
                    <div style={{
                        display: 'grid',
                        gridTemplateColumns: '1fr 1fr',
                        gap: '10px',
                        backgroundColor: '#f8fafc',
                        padding: '6px',
                        borderRadius: '10px',
                        border: '1px solid #e2e8f0',
                    }}>
                        <button
                            type="button"
                            onClick={() => setCaptureMode('combined')}
                            disabled={capturing}
                            style={{
                                border: captureMode === 'combined' ? '1.5px solid var(--primary, #153B73)' : '1px solid transparent',
                                backgroundColor: captureMode === 'combined' ? '#ffffff' : 'transparent',
                                borderRadius: '8px',
                                padding: '8px 12px',
                                display: 'flex',
                                alignItems: 'center',
                                gap: '8px',
                                cursor: 'pointer',
                                textAlign: 'left',
                                boxShadow: captureMode === 'combined' ? '0 1px 3px rgba(0,0,0,0.06)' : 'none',
                                transition: 'all 0.15s ease',
                            }}
                        >
                            <div style={{
                                width: '28px',
                                height: '28px',
                                borderRadius: '6px',
                                backgroundColor: captureMode === 'combined' ? 'rgba(21, 59, 115, 0.1)' : '#e2e8f0',
                                color: captureMode === 'combined' ? 'var(--primary, #153B73)' : '#64748b',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                flexShrink: 0,
                            }}>
                                <FileImage size={15} />
                            </div>
                            <div>
                                <div style={{ fontSize: '12px', fontWeight: 800, color: captureMode === 'combined' ? 'var(--primary, #153B73)' : '#334155' }}>
                                    Gabung 1 Halaman Utuh
                                </div>
                                <div style={{ fontSize: '10px', color: '#64748b' }}>
                                    Semua grafik terpilih dalam 1 file JPG
                                </div>
                            </div>
                        </button>

                        <button
                            type="button"
                            onClick={() => setCaptureMode('separate')}
                            disabled={capturing}
                            style={{
                                border: captureMode === 'separate' ? '1.5px solid var(--primary, #153B73)' : '1px solid transparent',
                                backgroundColor: captureMode === 'separate' ? '#ffffff' : 'transparent',
                                borderRadius: '8px',
                                padding: '8px 12px',
                                display: 'flex',
                                alignItems: 'center',
                                gap: '8px',
                                cursor: 'pointer',
                                textAlign: 'left',
                                boxShadow: captureMode === 'separate' ? '0 1px 3px rgba(0,0,0,0.06)' : 'none',
                                transition: 'all 0.15s ease',
                            }}
                        >
                            <div style={{
                                width: '28px',
                                height: '28px',
                                borderRadius: '6px',
                                backgroundColor: captureMode === 'separate' ? 'rgba(21, 59, 115, 0.1)' : '#e2e8f0',
                                color: captureMode === 'separate' ? 'var(--primary, #153B73)' : '#64748b',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                flexShrink: 0,
                            }}>
                                <Files size={15} />
                            </div>
                            <div>
                                <div style={{ fontSize: '12px', fontWeight: 800, color: captureMode === 'separate' ? 'var(--primary, #153B73)' : '#334155' }}>
                                    File Terpisah (Batch)
                                </div>
                                <div style={{ fontSize: '10px', color: '#64748b' }}>
                                    Download masing-masing grafik satu per satu
                                </div>
                            </div>
                        </button>
                    </div>

                    {/* Toolbar Seleksi: Pilih Semua / Batal Semua */}
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '0 2px' }}>
                        <span style={{ fontSize: '12px', fontWeight: 700, color: '#334155' }}>
                            Daftar Grafik ({selectedTargets.length} dari {allIndividualIds.length} dipilih):
                        </span>
                        <div style={{ display: 'flex', gap: '8px' }}>
                            <button
                                type="button"
                                onClick={handleSelectAll}
                                disabled={capturing || isAllSelected}
                                style={{
                                    border: 'none',
                                    background: 'none',
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    color: isAllSelected ? '#94a3b8' : 'var(--primary, #153B73)',
                                    cursor: isAllSelected || capturing ? 'not-allowed' : 'pointer',
                                    padding: '2px 6px',
                                    borderRadius: '4px',
                                }}
                            >
                                Pilih Semua
                            </button>
                            <span style={{ color: '#cbd5e1' }}>|</span>
                            <button
                                type="button"
                                onClick={handleDeselectAll}
                                disabled={capturing || selectedTargets.length === 0}
                                style={{
                                    border: 'none',
                                    background: 'none',
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    color: selectedTargets.length === 0 ? '#94a3b8' : '#ef4444',
                                    cursor: selectedTargets.length === 0 || capturing ? 'not-allowed' : 'pointer',
                                    padding: '2px 6px',
                                    borderRadius: '4px',
                                }}
                            >
                                Batalkan Semua
                            </button>
                        </div>
                    </div>

                    {/* Grid Pilihan Grafik */}
                    <div style={{
                        display: 'grid',
                        gridTemplateColumns: '1fr',
                        gap: '8px',
                    }}>
                        {individualOptions.map((opt) => {
                            const isSelected = selectedTargets.includes(opt.id);
                            const IconComponent = ICON_MAP[opt.id] || BarChart3;

                            return (
                                <div
                                    key={opt.id}
                                    onClick={() => toggleTarget(opt.id)}
                                    style={{
                                        display: 'flex',
                                        alignItems: 'center',
                                        gap: '12px',
                                        padding: '10px 14px',
                                        borderRadius: '8px',
                                        border: isSelected ? '1.5px solid var(--primary, #153B73)' : '1px solid #e2e8f0',
                                        backgroundColor: isSelected ? 'rgba(21, 59, 115, 0.03)' : '#ffffff',
                                        cursor: capturing ? 'not-allowed' : 'pointer',
                                        transition: 'all 0.12s ease',
                                    }}
                                >
                                    {/* Checkbox box */}
                                    <div style={{
                                        width: '18px',
                                        height: '18px',
                                        borderRadius: '4px',
                                        border: isSelected ? '1.5px solid var(--primary, #153B73)' : '1.5px solid #cbd5e1',
                                        backgroundColor: isSelected ? 'var(--primary, #153B73)' : '#ffffff',
                                        display: 'flex',
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        color: '#ffffff',
                                        flexShrink: 0,
                                    }}>
                                        {isSelected && <Check size={12} strokeWidth={3} />}
                                    </div>

                                    {/* Icon */}
                                    <div style={{
                                        width: '32px',
                                        height: '32px',
                                        borderRadius: '6px',
                                        backgroundColor: isSelected ? 'rgba(21, 59, 115, 0.08)' : '#f1f5f9',
                                        color: isSelected ? 'var(--primary, #153B73)' : '#64748b',
                                        display: 'flex',
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        flexShrink: 0,
                                    }}>
                                        <IconComponent size={16} />
                                    </div>

                                    {/* Label & Description */}
                                    <div style={{ flex: 1, minWidth: 0 }}>
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                                            <span style={{ fontSize: '12px', fontWeight: 700, color: '#0f172a' }}>
                                                {opt.title}
                                            </span>
                                            {opt.category && (
                                                <span style={{
                                                    fontSize: '9px',
                                                    fontWeight: 600,
                                                    padding: '1px 6px',
                                                    borderRadius: '4px',
                                                    backgroundColor: '#f1f5f9',
                                                    color: '#475569',
                                                }}>
                                                    {opt.category}
                                                </span>
                                            )}
                                        </div>
                                        <div style={{ fontSize: '11px', color: '#64748b', marginTop: '2px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                                            {opt.subtitle}
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>

                {/* Footer Modal */}
                <div style={{
                    padding: '16px 22px',
                    borderTop: '1px solid #f1f5f9',
                    backgroundColor: '#f8fafc',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    gap: '12px',
                }}>
                    <div style={{ fontSize: '11px', color: '#64748b' }}>
                        {statusMessage ? (
                            <span style={{ fontWeight: 600, color: capturing ? 'var(--primary, #153B73)' : '#10b981', display: 'flex', alignItems: 'center', gap: '6px' }}>
                                {capturing && <Loader2 size={13} className="animate-spin" />}
                                {statusMessage}
                            </span>
                        ) : (
                            <span>Format keluaran: <b>JPEG (High-Res 2x)</b></span>
                        )}
                    </div>

                    <div style={{ display: 'flex', gap: '8px' }}>
                        <button
                            type="button"
                            onClick={onClose}
                            disabled={capturing}
                            style={{
                                padding: '8px 16px',
                                borderRadius: '8px',
                                border: '1px solid #cbd5e1',
                                backgroundColor: '#ffffff',
                                color: '#334155',
                                fontSize: '12px',
                                fontWeight: 600,
                                cursor: capturing ? 'not-allowed' : 'pointer',
                            }}
                        >
                            Tutup
                        </button>

                        <button
                            type="button"
                            onClick={handleExecuteCapture}
                            disabled={capturing || selectedTargets.length === 0}
                            style={{
                                padding: '8px 18px',
                                borderRadius: '8px',
                                border: 'none',
                                backgroundColor: 'var(--primary, #153B73)',
                                color: '#ffffff',
                                fontSize: '12px',
                                fontWeight: 700,
                                cursor: capturing || selectedTargets.length === 0 ? 'not-allowed' : 'pointer',
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                opacity: capturing || selectedTargets.length === 0 ? 0.7 : 1,
                                boxShadow: '0 1px 2px rgba(0,0,0,0.05)',
                            }}
                        >
                            {capturing ? (
                                <>
                                    <Loader2 size={14} className="animate-spin" />
                                    <span>Memproses...</span>
                                </>
                            ) : (
                                <>
                                    <Download size={14} />
                                    <span>Unduh JPG ({selectedTargets.length})</span>
                                </>
                            )}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}

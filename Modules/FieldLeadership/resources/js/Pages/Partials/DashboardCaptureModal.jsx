import React, { useState } from 'react';
import {
    Camera,
    X,
    Check,
    CheckCircle2,
    Download,
    Loader2,
    LayoutGrid,
    Files,
    FileImage,
    BarChart3,
    PieChart,
    TrendingUp,
    ShieldAlert,
    Building2,
    MapPin,
    Users,
    AlertTriangle,
    Activity,
} from 'lucide-react';
import {
    DASHBOARD_CHART_TARGETS,
    captureElementAsJpg,
    captureSelectedChartsCombined,
    batchCaptureElements,
    formatCaptureFileName,
} from '../../Utils/dashboardCaptureHelper';

const ICON_MAP = {
    all_full: LayoutGrid,
    kpi_summary: Activity,
    activity_dist: PieChart,
    monthly_trend: TrendingUp,
    findings_status: CheckCircle2,
    top_companies: Building2,
    top_locations: MapPin,
    top_departments: Building2,
    top_personnel: Users,
    risk_levels: ShieldAlert,
    top_kta: AlertTriangle,
    top_tta: ShieldAlert,
};

export default function DashboardCaptureModal({ isOpen, onClose }) {
    const individualOptions = DASHBOARD_CHART_TARGETS.filter((t) => !t.isAllFull && !t.isAllBatch);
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
                // Mode 1: Kompilasi semua grafik yang dipilih ke dalam 1 FILE JPG UTUH
                setStatusMessage(`Menggabungkan ${selectedTargets.length} grafik ke dalam 1 halaman JPG...`);
                await captureSelectedChartsCombined(
                    selectedTargets,
                    formatCaptureFileName(selectedTargets.length === allIndividualIds.length ? 'Dashboard_Full_Report' : 'Dashboard_Custom_Report')
                );
            } else {
                // Mode 2: Unduh masing-masing grafik sebagai file terpisah
                const targetsToCapture = DASHBOARD_CHART_TARGETS.filter((t) => selectedTargets.includes(t.id));
                setStatusMessage('Memulai unduh batch grafik terpilih...');
                await batchCaptureElements(targetsToCapture, ({ current, total, item }) => {
                    setProgress({ current, total });
                    setStatusMessage(`Mengunduh (${current}/${total}): ${item.title}...`);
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
                                Capture Grafik Dashboard ke JPG
                            </h3>
                            <p style={{ fontSize: '11px', color: 'var(--text-secondary, #64748b)', margin: '2px 0 0 0' }}>
                                Centang grafik yang ingin dimasukkan, lalu unduh dalam 1 halaman gambar utuh.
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
                                    Unduh File Terpisah
                                </div>
                                <div style={{ fontSize: '10px', color: '#64748b' }}>
                                    Masing-masing grafik jadi 1 file JPG
                                </div>
                            </div>
                        </button>
                    </div>

                    {/* Section Checklist Grafik */}
                    <div>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '8px' }}>
                            <span style={{ fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary, #64748b)', textTransform: 'uppercase', letterSpacing: '0.4px' }}>
                                Pilih Grafik yang Ingin Ditampilkan ({selectedTargets.length} dari {allIndividualIds.length} dipilih):
                            </span>

                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                <button
                                    type="button"
                                    onClick={handleSelectAll}
                                    disabled={capturing || isAllSelected}
                                    style={{
                                        border: 'none',
                                        background: 'none',
                                        color: isAllSelected ? '#94a3b8' : 'var(--primary, #153B73)',
                                        fontSize: '11px',
                                        fontWeight: 700,
                                        cursor: isAllSelected ? 'default' : 'pointer',
                                        padding: '2px 6px',
                                        borderRadius: '4px',
                                        textDecoration: 'underline',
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
                                        color: selectedTargets.length === 0 ? '#94a3b8' : '#ef4444',
                                        fontSize: '11px',
                                        fontWeight: 700,
                                        cursor: selectedTargets.length === 0 ? 'default' : 'pointer',
                                        padding: '2px 6px',
                                        borderRadius: '4px',
                                        textDecoration: 'underline',
                                    }}
                                >
                                    Batalkan Semua
                                </button>
                            </div>
                        </div>

                        {/* Grid Daftar Kartu Grafik Checklist */}
                        <div style={{
                            display: 'grid',
                            gridTemplateColumns: 'repeat(auto-fill, minmax(280px, 1fr))',
                            gap: '8px',
                            maxHeight: '290px',
                            overflowY: 'auto',
                            paddingRight: '4px',
                        }}>
                            {individualOptions.map((opt) => {
                                const isSelected = selectedTargets.includes(opt.id);
                                const IconComp = ICON_MAP[opt.id] || BarChart3;

                                return (
                                    <div
                                        key={opt.id}
                                        onClick={() => toggleTarget(opt.id)}
                                        style={{
                                            border: isSelected ? '1.5px solid var(--primary, #153B73)' : '1px solid #f1f5f9',
                                            borderRadius: '8px',
                                            padding: '9px 12px',
                                            backgroundColor: isSelected ? 'rgba(21, 59, 115, 0.04)' : '#ffffff',
                                            cursor: capturing ? 'not-allowed' : 'pointer',
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'space-between',
                                            gap: '10px',
                                            transition: 'all 0.12s ease',
                                        }}
                                    >
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '9px', minWidth: 0 }}>
                                            <div style={{
                                                width: '26px',
                                                height: '26px',
                                                borderRadius: '6px',
                                                backgroundColor: isSelected ? 'var(--primary, #153B73)' : '#f8fafc',
                                                color: isSelected ? '#ffffff' : '#64748b',
                                                display: 'flex',
                                                alignItems: 'center',
                                                justifyContent: 'center',
                                                flexShrink: 0,
                                            }}>
                                                <IconComp size={13} />
                                            </div>
                                            <div style={{ minWidth: 0 }}>
                                                <div style={{ fontSize: '12px', fontWeight: 700, color: isSelected ? 'var(--primary, #153B73)' : '#1e293b', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
                                                    {opt.title}
                                                </div>
                                                <div style={{ fontSize: '10px', color: '#94a3b8', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
                                                    {opt.category}
                                                </div>
                                            </div>
                                        </div>

                                        {/* Square Checklist Checkbox */}
                                        <div style={{
                                            width: '18px',
                                            height: '18px',
                                            borderRadius: '4px',
                                            border: isSelected ? 'none' : '1.5px solid #cbd5e1',
                                            backgroundColor: isSelected ? 'var(--primary, #153B73)' : '#ffffff',
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'center',
                                            color: '#ffffff',
                                            flexShrink: 0,
                                            transition: 'all 0.15s ease',
                                        }}>
                                            {isSelected && <Check size={12} strokeWidth={3} />}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    {/* Progress Bar & Status saat proses capture berjalan */}
                    {capturing && (
                        <div style={{
                            backgroundColor: '#f8fafc',
                            borderRadius: '8px',
                            padding: '12px',
                            border: '1px solid #e2e8f0',
                            display: 'flex',
                            flexDirection: 'column',
                            gap: '6px',
                        }}>
                            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', fontSize: '11px', fontWeight: 600, color: 'var(--primary, #153B73)' }}>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                                    <Loader2 size={13} className="animate-spin" />
                                    <span>{statusMessage}</span>
                                </div>
                                {progress && (
                                    <span>{progress.current} / {progress.total}</span>
                                )}
                            </div>

                            {progress && (
                                <div style={{ width: '100%', height: '5px', backgroundColor: '#e2e8f0', borderRadius: '999px', overflow: 'hidden' }}>
                                    <div style={{
                                        width: `${Math.round((progress.current / progress.total) * 100)}%`,
                                        height: '100%',
                                        backgroundColor: 'var(--primary, #153B73)',
                                        transition: 'width 0.2s ease',
                                    }} />
                                </div>
                            )}
                        </div>
                    )}
                </div>

                {/* Footer Modal */}
                <div style={{
                    padding: '14px 22px',
                    borderTop: '1px solid #f1f5f9',
                    backgroundColor: '#fafafa',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                }}>
                    <span style={{ fontSize: '11px', color: '#64748b' }}>
                        Mode: <strong>{captureMode === 'combined' ? '1 File JPG Gabungan (Satu Halaman)' : 'File Terpisah per Grafik'}</strong>
                    </span>

                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <button
                            type="button"
                            onClick={onClose}
                            disabled={capturing}
                            style={{
                                padding: '0 14px',
                                height: '34px',
                                borderRadius: '6px',
                                border: '1px solid #cbd5e1',
                                backgroundColor: '#ffffff',
                                color: '#475569',
                                fontSize: '12px',
                                fontWeight: 600,
                                cursor: capturing ? 'not-allowed' : 'pointer',
                            }}
                        >
                            Batal
                        </button>

                        <button
                            type="button"
                            onClick={handleExecuteCapture}
                            disabled={capturing || selectedTargets.length === 0}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                padding: '0 16px',
                                height: '34px',
                                borderRadius: '6px',
                                border: 'none',
                                backgroundColor: selectedTargets.length === 0 ? '#94a3b8' : 'var(--primary, #153B73)',
                                color: '#ffffff',
                                fontSize: '12px',
                                fontWeight: 700,
                                cursor: capturing || selectedTargets.length === 0 ? 'not-allowed' : 'pointer',
                                boxShadow: selectedTargets.length === 0 ? 'none' : '0 2px 4px rgba(21, 59, 115, 0.25)',
                                transition: 'all 0.15s ease',
                            }}
                        >
                            {capturing ? (
                                <Loader2 size={13} className="animate-spin" />
                            ) : (
                                <Download size={13} />
                            )}
                            <span>
                                {capturing
                                    ? 'Memproses...'
                                    : captureMode === 'combined'
                                    ? `Download JPG (1 Halaman / ${selectedTargets.length} Grafik)`
                                    : `Download Terpisah (${selectedTargets.length} File)`}
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}

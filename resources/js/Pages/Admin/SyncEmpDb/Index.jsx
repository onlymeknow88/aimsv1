import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import { RefreshCw, Play, CheckCircle2, Globe, ShieldAlert, History, Clock, Power, Terminal, AlertCircle, Download } from 'lucide-react';
import axios from 'axios';

export default function Index({ initialConfig }) {
    const [config, setConfig] = useState(initialConfig || {
        api_url: 'https://empdb.example.com/api/PublicApi/EmpNewUpdate',
        sender: 'HRC',
        public_key: '',
        last_sync: '2024-09-30T00:00:00'
    });

    const [formConfig, setFormConfig] = useState({
        sender: initialConfig?.sender || 'HRC',
        public_key: initialConfig?.public_key || '',
        last_sync: initialConfig?.last_sync || '2024-09-30T00:00:00',
    });

    const [selectedCcow, setSelectedCcow] = useState('all');
    const [showKey, setShowKey] = useState(false);
    const [savingConfig, setSavingConfig] = useState(false);
    const [syncing, setSyncing] = useState(false);
    const [syncResult, setSyncResult] = useState(null);
    const [syncError, setSyncError] = useState(null);
    const [history, setHistory] = useState([]);
    const [loadingHistory, setLoadingHistory] = useState(false);

    // Cron job state
    const [cronStatus, setCronStatus] = useState(null);
    const [loadingCron, setLoadingCron] = useState(false);
    const [operatingCron, setOperatingCron] = useState(false);
    const [cronAppPath, setCronAppPath] = useState('');
    const [cronPhpBin, setCronPhpBin] = useState('');

    const ccowOptions = [
        { code: 'all', label: 'Semua 7 CCOW & Primac Perkasa Indonesia' },
        { code: 'PPI', label: 'Primac Perkasa Indonesia (Contractor)' },
        { code: 'MAC', label: 'PT DemoSite Coal' },
        { code: 'AMI', label: 'DemoMining Minerals Indonesia (AMI)' },
        { code: 'LAC', label: 'PT Lahai Coal' },
        { code: 'JAC', label: 'PT Juloi Coal' },
        { code: 'KC',  label: 'PT Kalteng Coal' },
        { code: 'SBC', label: 'PT Sumber Barito Coal' },
        { code: 'RC',  label: 'PT Ratah Coal' },
    ];

    const fetchConfig = () => {
        axios.get('/api/admin/sync-empdb/config')
            .then(res => {
                if (res.data?.result) {
                    setConfig(res.data.result);
                    setFormConfig({
                        sender: res.data.result.sender || 'HRC',
                        public_key: res.data.result.public_key || '',
                        last_sync: res.data.result.last_sync || '2024-09-30T00:00:00',
                    });
                }
            })
            .catch(err => console.error('Fetch config failed', err));
    };

    const fetchHistory = () => {
        setLoadingHistory(true);
        axios.get('/api/admin/sync-empdb/history')
            .then(res => {
                if (res.data?.result) {
                    setHistory(res.data.result);
                }
            })
            .catch(err => console.error('Fetch history failed', err))
            .finally(() => setLoadingHistory(false));
    };

    const fetchCronStatus = () => {
        setLoadingCron(true);
        axios.get('/api/admin/sync-empdb/cron/status')
            .then(res => {
                if (res.data?.result) {
                    setCronStatus(res.data.result);
                    setCronAppPath(res.data.result.app_path || '');
                    setCronPhpBin(res.data.result.php_bin || 'php');
                }
            })
            .catch(err => console.error('Fetch cron status failed', err))
            .finally(() => setLoadingCron(false));
    };

    useEffect(() => {
        fetchHistory();
        fetchCronStatus();
    }, []);

    const handleSaveConfig = (e) => {
        e.preventDefault();
        setSavingConfig(true);
        axios.post('/api/admin/sync-empdb/config', formConfig)
            .then(res => {
                if (res.data?.result) {
                    setConfig(res.data.result);
                    alert('Konfigurasi sync EMPDB berhasil diperbarui.');
                }
            })
            .catch(err => {
                alert('Gagal memperbarui konfigurasi: ' + (err.response?.data?.message || err.message));
            })
            .finally(() => setSavingConfig(false));
    };

    const handleRunDirectSync = () => {
        const targetLabel = ccowOptions.find(c => c.code === selectedCcow)?.label || selectedCcow;
        if (!confirm(`Mulai Direct Sync EMPDB langsung ke tabel Users, Employees & Departments?\n\nTarget: [${targetLabel}]\nLastSync: "${formConfig.last_sync}"\n\nMekanisme Pencocokan:\n- Users: via email\n- Employees: via number (NRP/NIK) -> user_id -> name\n- Departments: auto-upsert & menghubungkan department_id karyawan.`)) {
            return;
        }

        setSyncing(true);
        setSyncResult(null);
        setSyncError(null);

        axios.post('/api/admin/sync-empdb/sync', {
            last_sync: formConfig.last_sync,
            sender: formConfig.sender,
            public_key: formConfig.public_key,
            ccow: selectedCcow,
        }, {
            timeout: 180000 // 3 minutes timeout
        })
            .then(res => {
                if (res.data?.result) {
                    setSyncResult(res.data.result);
                    fetchConfig();
                    fetchHistory();
                }
            })
            .catch(err => {
                let msg = err.response?.data?.meta?.message || err.response?.data?.message || err.message;
                if (err.response?.status === 504 || (err.message && err.message.includes('timeout'))) {
                    msg = 'Gateway Timeout (504): Server sedang memproses sejumlah besar data karyawan di background. Silakan tunggu sebentar dan klik Refresh, atau gunakan filter CCOW spesifik (misal: PPI, MAC, AMI).';
                }
                setSyncError(msg);
            })
            .finally(() => {
                setSyncing(false);
            });
    };

    // Toggle pasang/copot cronjob
    const handleToggleCron = () => {
        const isCurrentlyActive = cronStatus?.is_active;
        const endpoint = isCurrentlyActive ? '/api/admin/sync-empdb/cron/uninstall' : '/api/admin/sync-empdb/cron/install';
        const actionText = isCurrentlyActive ? 'Menonaktifkan' : 'Mengaktifkan';

        if (!confirm(`${actionText} otomatisasi cron job setiap jam 01:00?\n\nFolder Aplikasi: ${cronAppPath}\nPHP Executable: ${cronPhpBin}`)) {
            return;
        }

        setOperatingCron(true);
        axios.post(endpoint, {
            app_path: cronAppPath,
            php_bin:  cronPhpBin,
        })
            .then(res => {
                if (res.data?.result) {
                    setCronStatus(res.data.result.status);
                    setCronAppPath(res.data.result.status?.app_path || cronAppPath);
                    setCronPhpBin(res.data.result.status?.php_bin || cronPhpBin);
                    fetchHistory();
                    alert(res.data.result.message || 'Perubahan cron job berhasil.');
                }
            })
            .catch(err => {
                const msg = err.response?.data?.message || err.message;
                alert('Gagal memproses cron job: ' + msg);
            })
            .finally(() => {
                setOperatingCron(false);
            });
    };

    return (
        <AdminLayout title="Sync Employee DB">
            <div style={{ maxWidth: '1200px', margin: '0 auto', paddingBottom: '40px' }}>
                {/* Header Title */}
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px', flexWrap: 'wrap', gap: '16px' }}>
                    <div>
                        <h1 style={{ fontSize: '22px', fontWeight: 800, color: '#0f172a', margin: 0 }}>
                            Direct Sync Employee DB (EMPDB)
                        </h1>
                        <p style={{ fontSize: '13px', color: '#64748b', marginTop: '4px' }}>
                            Sinkronisasi otomatis langsung ke tabel <code>users</code> dan <code>employees</code> AIMSv3 serta kontrol crontab terjadwal jam 01:00.
                        </p>
                    </div>

                    <div style={{ display: 'flex', gap: '10px', alignItems: 'center' }}>
                        <a
                            href="/admin/users/download-template"
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                padding: '9px 14px',
                                borderRadius: '8px',
                                border: '1px solid #cbd5e1',
                                backgroundColor: '#fff',
                                color: '#0f172a',
                                fontSize: '13px',
                                fontWeight: 600,
                                textDecoration: 'none',
                                cursor: 'pointer',
                            }}
                            title="Unduh berkas template Excel untuk User dan Employee"
                        >
                            <Download size={14} color="#2563eb" /> Download Template Excel
                        </a>

                        <button
                            type="button"
                            onClick={() => { fetchConfig(); fetchHistory(); fetchCronStatus(); }}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                padding: '9px 16px',
                                borderRadius: '8px',
                                border: '1px solid #e2e8f0',
                                backgroundColor: '#fff',
                                color: '#475569',
                                fontSize: '13px',
                                fontWeight: 600,
                                cursor: 'pointer',
                            }}
                        >
                            <RefreshCw size={14} /> Refresh
                        </button>
                    </div>
                </div>

                {/* Banner Pengecualian Department & Aturan Pencocokan */}
                <div style={{
                    backgroundColor: '#eff6ff',
                    border: '1px solid #bfdbfe',
                    borderRadius: '10px',
                    padding: '14px 18px',
                    marginBottom: '20px',
                    color: '#1e40af',
                    fontSize: '12.5px',
                    lineHeight: 1.6
                }}>
                    <div style={{ display: 'flex', alignItems: 'flex-start', gap: '10px' }}>
                        <ShieldAlert size={20} style={{ flexShrink: 0, marginTop: '2px', color: '#2563eb' }} />
                        <div>
                            <strong>Aturan Direct Sync:</strong>
                            <ul style={{ margin: '4px 0 0 0', paddingLeft: '18px' }}>
                                <li><strong>Tabel Users:</strong> Dicocokkan berdasarkan <code>email</code>. Kolom: <code>name</code>, <code>username</code>, <code>department_id</code>, <code>is_active</code> (!is_disable), <code>role = "user"</code>.</li>
                                <li><strong>Tabel Employees:</strong> Dicocokkan bertahap berdasarkan <code>number</code> (NRP/NIK) &rarr; <code>user_id</code> &rarr; <code>name</code>. Kolom: <code>name</code>, <code>number</code>, <code>department_id</code>, <code>position</code>, <code>grade</code>, <code>gender</code>, <code>company_id</code>, <code>employee_status</code>, <code>resign_date</code>.</li>
                                <li><strong>Tabel Departments:</strong> Auto-upsert kode & nama departemen dari EMPDB, mengaitkan <code>department_id</code> karyawan secara otomatis.</li>
                                <li><strong>Whitelist:</strong> Hanya <strong>7 CCOW</strong> (AMI, DemoSite Coal, Lahai Coal, Juloi Coal, Kalteng Coal, Sumber Barito Coal, Ratah Coal) dan kontraktor <strong>Primac Perkasa Indonesia (PPI)</strong>.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                {/* ── SEKSI 1: KARTU PENGATURAN CRONJOB OTOMATIS (JAM 01:00) ── */}
                <div style={{
                    backgroundColor: '#fff',
                    border: '1px solid #e2e8f0',
                    borderRadius: '12px',
                    padding: '22px',
                    boxShadow: '0 1px 3px rgba(0,0,0,0.05)',
                    marginBottom: '24px'
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '16px', flexWrap: 'wrap', gap: '12px' }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                            <div style={{
                                width: '36px',
                                height: '36px',
                                borderRadius: '8px',
                                backgroundColor: cronStatus?.is_active ? 'rgba(22, 163, 74, 0.1)' : 'rgba(100, 116, 139, 0.1)',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: cronStatus?.is_active ? '#16a34a' : '#64748b'
                            }}>
                                <Clock size={20} />
                            </div>
                            <div>
                                <h3 style={{ fontSize: '15px', fontWeight: 800, color: '#0f172a', margin: 0 }}>
                                    Otomasi Cronjob Terjadwal (Pukul 01:00 Setiap Hari)
                                </h3>
                                <p style={{ fontSize: '12px', color: '#64748b', margin: '2px 0 0 0' }}>
                                    Server: <strong>{cronStatus?.platform?.name || 'Mendeteksi lingkungan...'}</strong>
                                </p>
                            </div>
                        </div>

                        <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                            <span style={{
                                fontSize: '11px',
                                fontWeight: 700,
                                padding: '4px 12px',
                                borderRadius: '20px',
                                backgroundColor: cronStatus?.is_active ? '#dcfce7' : '#f1f5f9',
                                color: cronStatus?.is_active ? '#15803d' : '#64748b',
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px'
                            }}>
                                <span style={{ width: '8px', height: '8px', borderRadius: '50%', backgroundColor: cronStatus?.is_active ? '#16a34a' : '#94a3b8' }} />
                                {cronStatus?.is_active ? 'CRONJOB AKTIF (JAM 01:00)' : 'CRONJOB NONAKTIF'}
                            </span>

                            <button
                                type="button"
                                disabled={operatingCron || loadingCron}
                                onClick={handleToggleCron}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '6px',
                                    padding: '8px 18px',
                                    borderRadius: '8px',
                                    border: 'none',
                                    backgroundColor: cronStatus?.is_active ? '#dc2626' : '#2563eb',
                                    color: '#fff',
                                    fontSize: '12px',
                                    fontWeight: 700,
                                    cursor: (operatingCron || loadingCron) ? 'not-allowed' : 'pointer',
                                    opacity: (operatingCron || loadingCron) ? 0.7 : 1,
                                    boxShadow: cronStatus?.is_active ? '0 2px 6px rgba(220,38,38,0.25)' : '0 2px 6px rgba(37,99,235,0.25)',
                                    transition: 'all 0.15s ease'
                                }}
                            >
                                <Power size={14} />
                                {operatingCron ? 'Memproses...' : (cronStatus?.is_active ? 'Nonaktifkan Cronjob' : 'Aktifkan Cronjob Jam 01:00')}
                            </button>
                        </div>
                    </div>

                    {/* Rincian Cron */}
                    <div style={{
                        backgroundColor: '#f8fafc',
                        border: '1px solid #e2e8f0',
                        borderRadius: '8px',
                        padding: '16px',
                        display: 'flex',
                        flexDirection: 'column',
                        gap: '12px',
                        fontSize: '12px'
                    }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: '8px' }}>
                            <span style={{ color: '#64748b' }}>Jadwal Eksekusi:</span>
                            <span style={{ fontWeight: 700, color: '#0f172a' }}>Setiap hari tepat pukul 01:00</span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: '8px' }}>
                            <span style={{ color: '#64748b' }}>Jadwal Eksekusi Berikutnya:</span>
                            <span style={{ fontWeight: 700, color: '#2563eb' }}>{cronStatus?.next_run_human || '-'}</span>
                        </div>

                        {/* Pengaturan Path Folder & Executable CLI */}
                        <div style={{ borderTop: '1px solid #e2e8f0', paddingTop: '10px', display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))', gap: '12px' }}>
                            <div>
                                <label style={{ fontSize: '11px', fontWeight: 700, color: '#475569', display: 'block', marginBottom: '4px' }}>
                                    Folder Aplikasi (cd):
                                </label>
                                <input
                                    type="text"
                                    value={cronAppPath}
                                    onChange={e => setCronAppPath(e.target.value)}
                                    placeholder="/home/site/wwwroot/aimsv3"
                                    style={{ width: '100%', padding: '6px 10px', fontSize: '11.5px', fontFamily: 'monospace', border: '1px solid #cbd5e1', borderRadius: '6px' }}
                                />
                                <div style={{ display: 'flex', gap: '6px', marginTop: '4px' }}>
                                    <button
                                        type="button"
                                        onClick={() => setCronAppPath('/home/site/wwwroot/aimsv3')}
                                        style={{ fontSize: '10px', padding: '2px 6px', background: '#e2e8f0', border: 'none', borderRadius: '4px', cursor: 'pointer' }}
                                    >
                                        Set Azure Path (/home/site/wwwroot/aimsv3)
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setCronAppPath('site/wwwroot/aimsv3')}
                                        style={{ fontSize: '10px', padding: '2px 6px', background: '#e2e8f0', border: 'none', borderRadius: '4px', cursor: 'pointer' }}
                                    >
                                        Set site/wwwroot/aimsv3
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label style={{ fontSize: '11px', fontWeight: 700, color: '#475569', display: 'block', marginBottom: '4px' }}>
                                    PHP CLI Executable (Bukan php-fpm):
                                </label>
                                <input
                                    type="text"
                                    value={cronPhpBin}
                                    onChange={e => setCronPhpBin(e.target.value)}
                                    placeholder="php"
                                    style={{ width: '100%', padding: '6px 10px', fontSize: '11.5px', fontFamily: 'monospace', border: '1px solid #cbd5e1', borderRadius: '6px' }}
                                />
                                <div style={{ display: 'flex', gap: '6px', marginTop: '4px', flexWrap: 'wrap' }}>
                                    <button
                                        type="button"
                                        onClick={() => setCronPhpBin('/usr/local/bin/php')}
                                        style={{ fontSize: '10px', padding: '2px 8px', background: '#dbeafe', color: '#1d4ed8', border: '1px solid #bfdbfe', borderRadius: '4px', cursor: 'pointer', fontWeight: 700 }}
                                    >
                                        Set Azure (/usr/local/bin/php)
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setCronPhpBin('php')}
                                        style={{ fontSize: '10px', padding: '2px 6px', background: '#e2e8f0', border: 'none', borderRadius: '4px', cursor: 'pointer' }}
                                    >
                                        Set CLI 'php' (Default Linux)
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div style={{ borderTop: '1px solid #e2e8f0', paddingTop: '8px' }}>
                            <span style={{ color: '#64748b', display: 'block', marginBottom: '4px' }}>Preview Baris Crontab yang Dihasilkan:</span>
                            <code style={{
                                display: 'block',
                                backgroundColor: '#0f172a',
                                color: '#38bdf8',
                                padding: '8px 12px',
                                borderRadius: '6px',
                                fontSize: '11px',
                                wordBreak: 'break-all',
                                fontFamily: 'monospace'
                            }}>
                                {`0 1 * * * cd ${cronAppPath || '/home/site/wwwroot/aimsv3'} && ${cronPhpBin || 'php'} artisan empdb:sync >> ${cronAppPath || '/home/site/wwwroot/aimsv3'}/storage/logs/cron-empdb.log 2>&1 # AIMS_SYNC_EMPDB`}
                            </code>
                        </div>
                    </div>
                </div>

                {/* ── SEKSI 2: PANEL DIRECT SYNC MANUAL ── */}
                <div style={{ backgroundColor: '#fff', border: '1px solid #e2e8f0', borderRadius: '12px', padding: '22px', boxShadow: '0 1px 3px rgba(0,0,0,0.05)', marginBottom: '24px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '16px' }}>
                        <div style={{ flex: '1 1 300px' }}>
                            <label style={{ fontSize: '11px', fontWeight: 700, color: '#475569', display: 'block', marginBottom: '6px', textTransform: 'uppercase' }}>
                                Jalankan Sync Manual Sekarang (Pilih Lingkup):
                            </label>
                            <select
                                value={selectedCcow}
                                onChange={e => setSelectedCcow(e.target.value)}
                                style={{ width: '100%', maxWidth: '420px', padding: '9px 12px', borderRadius: '8px', border: '1.5px solid #cbd5e1', fontSize: '13px', fontWeight: 600, color: '#0f172a', backgroundColor: '#f8fafc' }}
                            >
                                {ccowOptions.map(opt => (
                                    <option key={opt.code} value={opt.code}>{opt.label}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <button
                                type="button"
                                disabled={syncing}
                                onClick={handleRunDirectSync}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '8px',
                                    padding: '11px 24px',
                                    borderRadius: '8px',
                                    border: 'none',
                                    background: 'linear-gradient(135deg, #16a34a, #15803d)',
                                    color: '#fff',
                                    fontSize: '13px',
                                    fontWeight: 700,
                                    cursor: syncing ? 'not-allowed' : 'pointer',
                                    opacity: syncing ? 0.7 : 1,
                                    boxShadow: '0 4px 12px rgba(22,163,74,0.3)',
                                }}
                            >
                                {syncing ? (
                                    <>
                                        <span style={{ display: 'inline-block', width: '12px', height: '12px', border: '2px solid #fff', borderTopColor: 'transparent', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
                                        <span>Menyinkronkan langsung ke AIMSv3...</span>
                                    </>
                                ) : (
                                    <>
                                        <Play size={16} /> Jalankan Direct Sync Manual
                                    </>
                                )}
                            </button>
                        </div>
                    </div>

                    {/* Hasil Sync Langsung */}
                    {syncError && (
                        <div style={{ backgroundColor: '#fef2f2', border: '1px solid #fecaca', borderRadius: '8px', padding: '12px 16px', marginTop: '16px', color: '#b91c1c', fontSize: '12.5px' }}>
                            <strong>Sinkronisasi Gagal:</strong> {syncError}
                        </div>
                    )}

                    {syncResult && (
                        <div style={{ marginTop: '18px', paddingTop: '16px', borderTop: '1px solid #e2e8f0' }}>
                            <div style={{ backgroundColor: '#f0fdf4', border: '1px solid #bbf7d0', borderRadius: '8px', padding: '12px 16px', color: '#15803d', fontSize: '13px', fontWeight: 600, marginBottom: '14px' }}>
                                ✓ Direct sync berhasil diselesaikan dalam {syncResult.duration_sec} detik! (LastSync tersimpan: {syncResult.last_sync})
                            </div>
                            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(160px, 1fr))', gap: '12px' }}>
                                <div style={{ backgroundColor: '#f8fafc', padding: '12px 14px', borderRadius: '8px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ fontSize: '11px', color: '#64748b' }}>Total Diproses</span>
                                    <div style={{ fontSize: '20px', fontWeight: 800, color: '#0f172a' }}>{syncResult.total_processed ?? syncResult.total}</div>
                                </div>
                                <div style={{ backgroundColor: '#f8fafc', padding: '12px 14px', borderRadius: '8px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ fontSize: '11px', color: '#64748b' }}>Users Baru</span>
                                    <div style={{ fontSize: '20px', fontWeight: 800, color: '#2563eb' }}>{syncResult.users_created ?? syncResult.created}</div>
                                </div>
                                <div style={{ backgroundColor: '#f8fafc', padding: '12px 14px', borderRadius: '8px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ fontSize: '11px', color: '#64748b' }}>Users Diperbarui</span>
                                    <div style={{ fontSize: '20px', fontWeight: 800, color: '#0ea5e9' }}>{syncResult.users_updated ?? syncResult.updated}</div>
                                </div>
                                <div style={{ backgroundColor: '#f8fafc', padding: '12px 14px', borderRadius: '8px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ fontSize: '11px', color: '#64748b' }}>Employees Baru</span>
                                    <div style={{ fontSize: '20px', fontWeight: 800, color: '#16a34a' }}>{syncResult.employees_created ?? syncResult.created}</div>
                                </div>
                                <div style={{ backgroundColor: '#f8fafc', padding: '12px 14px', borderRadius: '8px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ fontSize: '11px', color: '#64748b' }}>Employees Diperbarui</span>
                                    <div style={{ fontSize: '20px', fontWeight: 800, color: '#059669' }}>{syncResult.employees_updated ?? syncResult.updated}</div>
                                </div>
                                <div style={{ backgroundColor: '#f8fafc', padding: '12px 14px', borderRadius: '8px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ fontSize: '11px', color: '#64748b' }}>Departments Baru</span>
                                    <div style={{ fontSize: '20px', fontWeight: 800, color: '#8b5cf6' }}>{syncResult.departments_created ?? 0}</div>
                                </div>
                                <div style={{ backgroundColor: '#f8fafc', padding: '12px 14px', borderRadius: '8px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ fontSize: '11px', color: '#64748b' }}>Terhubung Dept</span>
                                    <div style={{ fontSize: '20px', fontWeight: 800, color: '#6366f1' }}>{syncResult.departments_linked ?? 0}</div>
                                </div>
                                <div style={{ backgroundColor: '#f8fafc', padding: '12px 14px', borderRadius: '8px', border: '1px solid #e2e8f0' }}>
                                    <span style={{ fontSize: '11px', color: '#64748b' }}>Dikecualikan (Luar CCOW)</span>
                                    <div style={{ fontSize: '20px', fontWeight: 800, color: '#eab308' }}>{syncResult.excluded ?? 0}</div>
                                </div>
                            </div>
                        </div>
                    )}
                </div>

                {/* ── SEKSI 3: KONFIGURASI PARAMETER & RIWAYAT LOG ── */}
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(360px, 1fr))', gap: '20px' }}>
                    {/* Form Konfigurasi Parameter Sync */}
                    <div style={{ backgroundColor: '#fff', border: '1px solid #e2e8f0', borderRadius: '12px', padding: '20px', boxShadow: '0 1px 3px rgba(0,0,0,0.05)' }}>
                        <h3 style={{ fontSize: '14px', fontWeight: 700, color: '#0f172a', margin: '0 0 16px 0', display: 'flex', alignItems: 'center', gap: '8px' }}>
                            <Globe size={16} color="#2563eb" /> Konfigurasi Body Parameter (AppSetting)
                        </h3>

                        <form onSubmit={handleSaveConfig} style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
                            <div>
                                <label style={{ fontSize: '11px', fontWeight: 700, color: '#475569', display: 'block', marginBottom: '4px', textTransform: 'uppercase' }}>
                                    Target API URL
                                </label>
                                <input
                                    type="text"
                                    value={config.api_url}
                                    disabled
                                    style={{ width: '100%', padding: '8px 12px', borderRadius: '6px', border: '1px solid #e2e8f0', backgroundColor: '#f8fafc', color: '#64748b', fontSize: '12px' }}
                                />
                            </div>

                            <div>
                                <label style={{ fontSize: '11px', fontWeight: 700, color: '#475569', display: 'block', marginBottom: '4px', textTransform: 'uppercase' }}>
                                    Sender (sync_empdb_sender)
                                </label>
                                <input
                                    type="text"
                                    value={formConfig.sender}
                                    onChange={e => setFormConfig({ ...formConfig, sender: e.target.value })}
                                    required
                                    style={{ width: '100%', padding: '8px 12px', borderRadius: '6px', border: '1px solid #cbd5e1', fontSize: '13px' }}
                                />
                            </div>

                            <div>
                                <label style={{ fontSize: '11px', fontWeight: 700, color: '#475569', display: 'block', marginBottom: '4px', textTransform: 'uppercase' }}>
                                    PublicKey (sync_empdb_public_key)
                                </label>
                                <div style={{ display: 'flex', gap: '6px' }}>
                                    <input
                                        type={showKey ? 'text' : 'password'}
                                        value={formConfig.public_key}
                                        onChange={e => setFormConfig({ ...formConfig, public_key: e.target.value })}
                                        required
                                        style={{ flex: 1, padding: '8px 12px', borderRadius: '6px', border: '1px solid #cbd5e1', fontSize: '13px' }}
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowKey(!showKey)}
                                        style={{ padding: '8px 12px', fontSize: '11px', border: '1px solid #cbd5e1', borderRadius: '6px', background: '#f8fafc', cursor: 'pointer' }}
                                    >
                                        {showKey ? 'Sembunyikan' : 'Lihat'}
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label style={{ fontSize: '11px', fontWeight: 700, color: '#475569', display: 'block', marginBottom: '4px', textTransform: 'uppercase' }}>
                                    LastSync Parameter (ISO 8601)
                                </label>
                                <input
                                    type="text"
                                    value={formConfig.last_sync}
                                    onChange={e => setFormConfig({ ...formConfig, last_sync: e.target.value })}
                                    placeholder="2024-09-30T00:00:00"
                                    required
                                    style={{ width: '100%', padding: '8px 12px', borderRadius: '6px', border: '1px solid #cbd5e1', fontSize: '13px' }}
                                />
                                <span style={{ fontSize: '10.5px', color: '#94a3b8', marginTop: '2px', display: 'block' }}>
                                    Format: YYYY-MM-DDTHH:mm:ss. Nilai ini otomatis diperbarui setelah proses sync berhasil.
                                </span>
                            </div>

                            <button
                                type="submit"
                                disabled={savingConfig}
                                style={{
                                    alignSelf: 'flex-start',
                                    padding: '8px 16px',
                                    borderRadius: '6px',
                                    border: 'none',
                                    backgroundColor: '#0f172a',
                                    color: '#fff',
                                    fontSize: '12px',
                                    fontWeight: 600,
                                    cursor: savingConfig ? 'not-allowed' : 'pointer',
                                    opacity: savingConfig ? 0.7 : 1,
                                    marginTop: '4px'
                                }}
                            >
                                {savingConfig ? 'Menyimpan...' : 'Simpan Konfigurasi'}
                            </button>
                        </form>
                    </div>

                    {/* Tabel Riwayat Eksekusi Sinkronisasi */}
                    <div style={{ backgroundColor: '#fff', border: '1px solid #e2e8f0', borderRadius: '12px', padding: '20px', boxShadow: '0 1px 3px rgba(0,0,0,0.05)' }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '14px' }}>
                            <h3 style={{ fontSize: '14px', fontWeight: 700, color: '#0f172a', margin: 0, display: 'flex', alignItems: 'center', gap: '8px' }}>
                                <History size={16} color="#64748b" /> Riwayat Sinkronisasi Terakhir
                            </h3>
                            {loadingHistory && <span style={{ fontSize: '11px', color: '#94a3b8' }}>Memuat riwayat...</span>}
                        </div>

                        {history.length > 0 ? (
                            <div style={{ overflowX: 'auto', maxHeight: '340px', overflowY: 'auto' }}>
                                <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '11.5px', textAlign: 'left' }}>
                                    <thead>
                                        <tr style={{ borderBottom: '1px solid #e2e8f0', color: '#64748b' }}>
                                            <th style={{ padding: '8px 10px', fontWeight: 600 }}>Waktu</th>
                                            <th style={{ padding: '8px 10px', fontWeight: 600 }}>Admin</th>
                                            <th style={{ padding: '8px 10px', fontWeight: 600 }}>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {history.map((h, i) => (
                                            <tr key={i} style={{ borderBottom: '1px solid #f1f5f9' }}>
                                                <td style={{ padding: '8px 10px', whiteSpace: 'nowrap', color: '#475569' }}>{h.created_at}</td>
                                                <td style={{ padding: '8px 10px', fontWeight: 600, color: '#0f172a' }}>{h.admin_name}</td>
                                                <td style={{ padding: '8px 10px', color: '#334155' }}>{h.description}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <div style={{ textAlign: 'center', padding: '24px', color: '#94a3b8', fontSize: '12px' }}>
                                Belum ada riwayat aktivitas sinkronisasi yang tercatat.
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}

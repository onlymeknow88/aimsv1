import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    CheckCircle2,
    XCircle,
    RefreshCw,
    Send,
    Terminal,
    Copy,
    Check,
    ExternalLink,
    Clock,
    Key,
    Shield,
    Edit,
    AlertTriangle,
    Mail,
    Power,
    Globe,
    Trash2
} from 'lucide-react';
import axios from 'axios';

export default function Index({
    configs = [],
    recentLogs = '',
    cronStatus: initialCronStatus = null,
    cronCommand: initialCronCommand = '',
    masterSchedulerCommand: initialMasterCommand = '',
    appPath: initialAppPath = '',
    phpBin: initialPhpBin = 'php'
}) {
    const [configList, setConfigList] = useState(configs);
    const [refreshingId, setRefreshingId] = useState(null);
    const [actionMsg, setActionMsg] = useState(null);

    // Test email state
    const [testEmail, setTestEmail] = useState('demo.user2@example.com');
    const [sendingTest, setSendingTest] = useState(false);

    // Copy command feedback
    const [copiedDirect, setCopiedDirect] = useState(false);
    const [copiedMaster, setCopiedMaster] = useState(false);

    // Edit modal
    const [editModal, setEditModal] = useState(null);
    const [editForm, setEditForm] = useState({ client_id: '', client_secret: '', tenant_id: '', redirect_uri: '' });
    const [savingEdit, setSavingEdit] = useState(false);

    // Cron job state (mirip SyncEmpDb)
    const [cronStatus, setCronStatus] = useState(initialCronStatus);
    const [loadingCron, setLoadingCron] = useState(false);
    const [operatingCron, setOperatingCron] = useState(false);
    const [cronAppPath, setCronAppPath] = useState(initialCronStatus?.app_path || initialAppPath || '');
    const [cronPhpBin, setCronPhpBin] = useState(initialCronStatus?.php_bin || initialPhpBin || 'php');
    const [logs, setLogs] = useState(recentLogs);

    const fetchCronStatus = () => {
        setLoadingCron(true);
        axios.get('/api/admin/office365-settings/cron/status')
            .then(res => {
                if (res.data?.result) {
                    setCronStatus(res.data.result);
                    if (!cronAppPath) setCronAppPath(res.data.result.app_path);
                    if (!cronPhpBin) setCronPhpBin(res.data.result.php_bin);
                }
            })
            .catch(err => console.error('Fetch cron status failed', err))
            .finally(() => setLoadingCron(false));
    };

    const handleToggleCron = () => {
        setOperatingCron(true);
        setActionMsg(null);
        const isCurrentlyActive = cronStatus?.is_active;
        const endpoint = isCurrentlyActive
            ? '/api/admin/office365-settings/cron/uninstall'
            : '/api/admin/office365-settings/cron/install';

        const payload = isCurrentlyActive ? {} : {
            app_path: cronAppPath,
            php_bin: cronPhpBin,
        };

        axios.post(endpoint, payload)
            .then(res => {
                if (res.data?.result?.status) {
                    setCronStatus(res.data.result.status);
                }
                setActionMsg({
                    type: 'success',
                    text: isCurrentlyActive ? 'Cron job Office 365 berhasil dinonaktifkan.' : 'Cron job Office 365 berhasil dipasang (tiap 30 menit).'
                });
                fetchCronStatus();
            })
            .catch(err => {
                setActionMsg({
                    type: 'error',
                    text: err.response?.data?.message || err.response?.data?.meta?.message || 'Gagal mengubah status cron job.'
                });
            })
            .finally(() => setOperatingCron(false));
    };

    const [clearingLog, setClearingLog] = useState(false);
    const handleClearLog = async () => {
        setClearingLog(true);
        setActionMsg(null);
        try {
            await axios.post('/api/admin/office365-settings/cron/clear-log');
            setLogs('');
            setActionMsg({ type: 'success', text: 'Log eksekusi cron berhasil dibersihkan.' });
        } catch (err) {
            setActionMsg({ type: 'error', text: 'Gagal membersihkan file log.' });
        } finally {
            setClearingLog(false);
        }
    };

    // Manual Refresh Token
    const handleRefreshToken = async (id) => {
        setRefreshingId(id);
        setActionMsg(null);
        try {
            const res = await axios.post(`/api/admin/office365-settings/${id}/refresh`);
            if (res.data?.meta?.status === 'success' || res.data?.status === 'success') {
                const updated = res.data?.result || res.data?.data;
                setConfigList(prev => prev.map(c => c.id === id ? {
                    ...c,
                    is_valid: true,
                    has_token: true,
                    expires_at: updated?.expires_at || c.expires_at
                } : c));
                setActionMsg({ type: 'success', text: `Token Config ID ${id} berhasil di-refresh!` });
            } else {
                setActionMsg({ type: 'error', text: res.data?.meta?.message || 'Gagal refresh token.' });
            }
        } catch (e) {
            setActionMsg({
                type: 'error',
                text: e.response?.data?.meta?.message || e.response?.data?.message || 'Terjadi kesalahan saat refresh token.'
            });
        } finally {
            setRefreshingId(null);
        }
    };

    // Send Test Email
    const handleSendTestEmail = async (id = 3) => {
        if (!testEmail) return;
        setSendingTest(true);
        setActionMsg(null);
        try {
            const res = await axios.post(`/api/admin/office365-settings/${id}/test-email`, { email: testEmail });
            if (res.data?.meta?.status === 'success' || res.data?.status === 'success') {
                setActionMsg({ type: 'success', text: `Email test berhasil dikirim ke ${testEmail}!` });
            } else {
                setActionMsg({ type: 'error', text: res.data?.meta?.message || 'Gagal kirim email test.' });
            }
        } catch (e) {
            setActionMsg({
                type: 'error',
                text: e.response?.data?.meta?.message || e.response?.data?.message || 'Gagal kirim email test.'
            });
        } finally {
            setSendingTest(false);
        }
    };

    // Open Edit Modal
    const openEdit = (c) => {
        setEditModal(c);
        setEditForm({
            client_id: c.client_id || '',
            client_secret: '',
            tenant_id: c.tenant_id || '',
            redirect_uri: c.redirect_uri || 'https://aims.example.com/auth/azure/callback',
        });
    };

    // Save Edit Form
    const handleSaveEdit = async () => {
        if (!editModal) return;
        setSavingEdit(true);
        setActionMsg(null);
        try {
            const res = await axios.post(`/api/admin/office365-settings/${editModal.id}/update`, editForm);
            if (res.data?.meta?.status === 'success' || res.data?.status === 'success') {
                setConfigList(prev => prev.map(c => c.id === editModal.id ? {
                    ...c,
                    client_id: editForm.client_id,
                    tenant_id: editForm.tenant_id,
                    redirect_uri: editForm.redirect_uri,
                    has_secret: !!(editForm.client_secret || c.has_secret),
                } : c));
                setActionMsg({ type: 'success', text: `Konfigurasi ID ${editModal.id} berhasil diperbarui!` });
                setEditModal(null);
            } else {
                setActionMsg({ type: 'error', text: res.data?.meta?.message || 'Gagal menyimpan konfigurasi.' });
            }
        } catch (e) {
            setActionMsg({
                type: 'error',
                text: e.response?.data?.meta?.message || e.response?.data?.message || 'Gagal menyimpan konfigurasi.'
            });
        } finally {
            setSavingEdit(false);
        }
    };

    const copyToClipboard = (text, type) => {
        navigator.clipboard.writeText(text);
        if (type === 'direct') {
            setCopiedDirect(true);
            setTimeout(() => setCopiedDirect(false), 2000);
        } else {
            setCopiedMaster(true);
            setTimeout(() => setCopiedMaster(false), 2000);
        }
    };

    // Compute dynamic cron command based on input
    const effectiveAppPath = cronAppPath || cronStatus?.app_path || initialAppPath || '/home/site/wwwroot/aimsv3';
    const effectivePhpBin  = cronPhpBin || cronStatus?.php_bin || 'php';
    const dynamicDirectCron = `*/30 * * * * cd ${effectiveAppPath} && ${effectivePhpBin} artisan office365:refresh-token --config=3 >> ${effectiveAppPath}/storage/logs/cron-office365.log 2>&1 # AIMS_REFRESH_O365`;
    const dynamicMasterCron = `* * * * * cd ${effectiveAppPath} && ${effectivePhpBin} artisan schedule:run >> /dev/null 2>&1`;

    return (
        <AdminLayout title="Office 365 Mailer & Cronjob">
            <Head title="Office 365 Mailer - AIMS Admin" />

            <div style={{ maxWidth: '1200px', margin: '0 auto', paddingBottom: '40px' }}>
                {/* Header */}
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    flexWrap: 'wrap',
                    gap: '16px',
                    marginBottom: '24px'
                }}>
                    <div>
                        <h1 style={{ fontSize: '20px', fontWeight: 800, color: 'var(--primary)', margin: 0 }}>
                            Office 365 Mailer & Token Manager
                        </h1>
                        <p style={{ color: 'var(--text-secondary)', fontSize: '13px', margin: '4px 0 0 0' }}>
                            Monitoring token Microsoft 365, trigger otorisasi Get Code, dan otomatisasi cronjob refresh token.
                        </p>
                    </div>

                    <div style={{ display: 'flex', gap: '10px' }}>
                        <a
                            href="/getcode"
                            target="_blank"
                            rel="noreferrer"
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '8px',
                                background: 'linear-gradient(135deg, #0284c7, #0369a1)',
                                color: '#fff',
                                padding: '10px 18px',
                                borderRadius: '8px',
                                fontSize: '13px',
                                fontWeight: 700,
                                textDecoration: 'none',
                                boxShadow: '0 2px 8px rgba(3, 105, 161, 0.25)',
                            }}
                        >
                            <ExternalLink size={15} /> Login Otorisasi (Get Code)
                        </a>
                    </div>
                </div>

                {/* Feedback Notification */}
                {actionMsg && (
                    <div style={{
                        padding: '12px 18px',
                        borderRadius: '10px',
                        marginBottom: '20px',
                        fontSize: '13px',
                        fontWeight: 600,
                        display: 'flex',
                        alignItems: 'center',
                        gap: '10px',
                        backgroundColor: actionMsg.type === 'success' ? '#f0fdf4' : '#fef2f2',
                        color: actionMsg.type === 'success' ? '#166534' : '#991b1b',
                        border: `1px solid ${actionMsg.type === 'success' ? '#bbf7d0' : '#fecaca'}`
                    }}>
                        {actionMsg.type === 'success' ? <CheckCircle2 size={16} /> : <AlertTriangle size={16} />}
                        <span>{actionMsg.text}</span>
                    </div>
                )}

                {/* Config Cards Grid */}
                <div style={{
                    display: 'grid',
                    gridTemplateColumns: 'repeat(auto-fit, minmax(360px, 1fr))',
                    gap: '20px',
                    marginBottom: '28px'
                }}>
                    {configList.map((cfg) => {
                        const isMainMailer = cfg.id === 3;
                        return (
                            <div
                                key={cfg.id}
                                style={{
                                    backgroundColor: '#fff',
                                    borderRadius: '14px',
                                    border: isMainMailer ? '2px solid #3b82f6' : '1px solid #e2e8f0',
                                    boxShadow: '0 2px 10px rgba(0,0,0,0.04)',
                                    padding: '24px',
                                    display: 'flex',
                                    flexDirection: 'column',
                                    justifyContent: 'space-between',
                                }}
                            >
                                <div>
                                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '14px' }}>
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                            <span style={{
                                                fontSize: '12px',
                                                fontWeight: 800,
                                                padding: '3px 8px',
                                                borderRadius: '6px',
                                                backgroundColor: isMainMailer ? '#dbeafe' : '#f1f5f9',
                                                color: isMainMailer ? '#1d4ed8' : '#475569'
                                            }}>
                                                Config #{cfg.id} {isMainMailer && '• Mailer Utama'}
                                            </span>
                                        </div>

                                        <span style={{
                                            display: 'inline-flex',
                                            alignItems: 'center',
                                            gap: '5px',
                                            padding: '4px 10px',
                                            borderRadius: '999px',
                                            fontSize: '11.5px',
                                            fontWeight: 700,
                                            backgroundColor: cfg.is_valid ? '#dcfce7' : '#fee2e2',
                                            color: cfg.is_valid ? '#15803d' : '#b91c1c'
                                        }}>
                                            {cfg.is_valid ? <CheckCircle2 size={13} /> : <XCircle size={13} />}
                                            {cfg.is_valid ? 'Token Aktif' : 'Token Expired'}
                                        </span>
                                    </div>

                                    <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', fontSize: '12.5px', color: '#475569', marginBottom: '20px' }}>
                                        <div>
                                            <span style={{ color: '#94a3b8', display: 'block', fontSize: '11px' }}>Client ID:</span>
                                            <code style={{ fontSize: '11.5px', color: '#0f172a' }}>{cfg.client_id || '—'}</code>
                                        </div>
                                        <div>
                                            <span style={{ color: '#94a3b8', display: 'block', fontSize: '11px' }}>Tenant ID:</span>
                                            <code style={{ fontSize: '11.5px', color: '#0f172a' }}>{cfg.tenant_id || '—'}</code>
                                        </div>
                                        <div>
                                            <span style={{ color: '#94a3b8', display: 'block', fontSize: '11px' }}>Redirect URI:</span>
                                            <span style={{ fontSize: '11.5px', color: '#0f172a' }}>{cfg.redirect_uri || '—'}</span>
                                        </div>
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px', marginTop: '4px' }}>
                                            <Clock size={14} style={{ color: '#64748b' }} />
                                            <span>Kedaluwarsa: <strong>{cfg.expires_at || 'Belum ada token'}</strong></span>
                                        </div>
                                    </div>
                                </div>

                                <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', paddingTop: '16px', borderTop: '1px solid #f1f5f9' }}>
                                    <button
                                        type="button"
                                        onClick={() => handleRefreshToken(cfg.id)}
                                        disabled={refreshingId === cfg.id}
                                        style={{
                                            flex: 1,
                                            display: 'inline-flex',
                                            alignItems: 'center',
                                            justifyContent: 'center',
                                            gap: '6px',
                                            padding: '8px 14px',
                                            backgroundColor: '#eff6ff',
                                            color: '#1d4ed8',
                                            border: '1px solid #bfdbfe',
                                            borderRadius: '8px',
                                            fontSize: '12px',
                                            fontWeight: 700,
                                            cursor: refreshingId === cfg.id ? 'not-allowed' : 'pointer'
                                        }}
                                    >
                                        <RefreshCw size={13} className={refreshingId === cfg.id ? 'animate-spin' : ''} />
                                        {refreshingId === cfg.id ? 'Refreshing...' : 'Refresh Token'}
                                    </button>

                                    <button
                                        type="button"
                                        onClick={() => openEdit(cfg)}
                                        style={{
                                            display: 'inline-flex',
                                            alignItems: 'center',
                                            gap: '5px',
                                            padding: '8px 12px',
                                            backgroundColor: '#fff',
                                            color: '#475569',
                                            border: '1px solid #cbd5e1',
                                            borderRadius: '8px',
                                            fontSize: '12px',
                                            fontWeight: 600,
                                            cursor: 'pointer'
                                        }}
                                    >
                                        <Edit size={13} /> Edit
                                    </button>
                                </div>
                            </div>
                        );
                    })}
                </div>

                {/* ── SEKSI CRONJOB OTOMATIS (MIRIP SYNC EMPDB) ── */}
                <div style={{
                    backgroundColor: '#fff',
                    border: '1px solid #e2e8f0',
                    borderRadius: '14px',
                    padding: '24px',
                    boxShadow: '0 2px 10px rgba(0,0,0,0.04)',
                    marginBottom: '28px'
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '16px', flexWrap: 'wrap', gap: '12px' }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                            <div style={{
                                width: '38px',
                                height: '38px',
                                borderRadius: '10px',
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
                                    Otomasi Cronjob Refresh Token (Setiap 30 Menit)
                                </h3>
                                <p style={{ fontSize: '12px', color: '#64748b', margin: '2px 0 0 0' }}>
                                    Server: <strong>{cronStatus?.platform?.name || 'Linux'}</strong>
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
                                {cronStatus?.is_active ? 'CRONJOB AKTIF (TIAP 30 MENIT)' : 'CRONJOB NONAKTIF'}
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
                                {operatingCron ? 'Memproses...' : (cronStatus?.is_active ? 'Nonaktifkan Cronjob' : 'Aktifkan Cronjob Tiap 30 Menit')}
                            </button>
                        </div>
                    </div>

                    {/* Rincian Cron (Path Folder & Executable CLI mirip SyncEmpDb) */}
                    <div style={{
                        backgroundColor: '#f8fafc',
                        border: '1px solid #e2e8f0',
                        borderRadius: '10px',
                        padding: '16px',
                        display: 'flex',
                        flexDirection: 'column',
                        gap: '12px',
                        fontSize: '12px',
                        marginBottom: '20px'
                    }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: '8px' }}>
                            <span style={{ color: '#64748b' }}>Jadwal Eksekusi:</span>
                            <span style={{ fontWeight: 700, color: '#0f172a' }}>Setiap 30 Menit (*/30 * * * *)</span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: '8px' }}>
                            <span style={{ color: '#64748b' }}>Status di Crontab OS:</span>
                            <span style={{ fontWeight: 700, color: cronStatus?.is_in_crontab ? '#16a34a' : '#d97706' }}>
                                {cronStatus?.is_in_crontab ? 'Terdaftar di crontab Linux' : 'Jalan via Laravel Master Scheduler (schedule:run)'}
                            </span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: '8px' }}>
                            <span style={{ color: '#64748b' }}>Daemon Cron &amp; User:</span>
                            <span style={{ fontWeight: 700, color: cronStatus?.cron_daemon_running ? '#16a34a' : '#dc2626' }}>
                                {cronStatus?.cron_daemon_running ? 'Daemon berjalan' : 'Daemon tidak berjalan'} ({cronStatus?.crontab_user || '-'})
                            </span>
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
                                    style={{ width: '100%', padding: '6px 10px', fontSize: '11.5px', fontFamily: 'monospace', border: '1px solid #cbd5e1', borderRadius: '6px', boxSizing: 'border-box' }}
                                />
                                <div style={{ display: 'flex', gap: '6px', marginTop: '4px' }}>
                                    <button
                                        type="button"
                                        onClick={() => setCronAppPath('/home/site/wwwroot/aimsv3')}
                                        style={{ fontSize: '10px', padding: '2px 6px', background: '#e2e8f0', border: 'none', borderRadius: '4px', cursor: 'pointer' }}
                                    >
                                        Set Azure Path (/home/site/wwwroot/aimsv3)
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label style={{ fontSize: '11px', fontWeight: 700, color: '#475569', display: 'block', marginBottom: '4px' }}>
                                    PHP Binary Path:
                                </label>
                                <input
                                    type="text"
                                    value={cronPhpBin}
                                    onChange={e => setCronPhpBin(e.target.value)}
                                    placeholder="php"
                                    style={{ width: '100%', padding: '6px 10px', fontSize: '11.5px', fontFamily: 'monospace', border: '1px solid #cbd5e1', borderRadius: '6px', boxSizing: 'border-box' }}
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
                                        Set 'php' (Default CLI)
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Method 1: Master Laravel Scheduler */}
                    <div style={{ marginBottom: '16px' }}>
                        <span style={{ fontSize: '12px', fontWeight: 700, color: '#0f172a', display: 'block', marginBottom: '6px' }}>
                            Opsi 1: Master Laravel Scheduler (Cukup pasang 1 baris ini untuk semua scheduler)
                        </span>
                        <div style={{
                            backgroundColor: '#0f172a',
                            borderRadius: '8px',
                            padding: '10px 14px',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            gap: '12px'
                        }}>
                            <code style={{ color: '#38bdf8', fontSize: '11.5px', wordBreak: 'break-all' }}>
                                {dynamicMasterCron}
                            </code>
                            <button
                                type="button"
                                onClick={() => copyToClipboard(dynamicMasterCron, 'master')}
                                style={{
                                    backgroundColor: 'rgba(255,255,255,0.1)',
                                    color: '#fff',
                                    border: 'none',
                                    borderRadius: '6px',
                                    padding: '5px 10px',
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    cursor: 'pointer',
                                    display: 'flex',
                                    alignItems: 'center',
                                    gap: '4px'
                                }}
                            >
                                {copiedMaster ? <Check size={12} color="#4ade80" /> : <Copy size={12} />}
                                {copiedMaster ? 'Tersalin' : 'Copy'}
                            </button>
                        </div>
                    </div>

                    {/* Method 2: Dedicated Crontab Line */}
                    <div style={{ marginBottom: '20px' }}>
                        <span style={{ fontSize: '12px', fontWeight: 700, color: '#0f172a', display: 'block', marginBottom: '6px' }}>
                            Opsi 2: Dedicated Crontab Khusus Refresh Token Office 365
                        </span>
                        <div style={{
                            backgroundColor: '#0f172a',
                            borderRadius: '8px',
                            padding: '10px 14px',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            gap: '12px'
                        }}>
                            <code style={{ color: '#4ade80', fontSize: '11.5px', wordBreak: 'break-all' }}>
                                {dynamicDirectCron}
                            </code>
                            <button
                                type="button"
                                onClick={() => copyToClipboard(dynamicDirectCron, 'direct')}
                                style={{
                                    backgroundColor: 'rgba(255,255,255,0.1)',
                                    color: '#fff',
                                    border: 'none',
                                    borderRadius: '6px',
                                    padding: '5px 10px',
                                    fontSize: '11px',
                                    fontWeight: 700,
                                    cursor: 'pointer',
                                    display: 'flex',
                                    alignItems: 'center',
                                    gap: '4px'
                                }}
                            >
                                {copiedDirect ? <Check size={12} color="#4ade80" /> : <Copy size={12} />}
                                {copiedDirect ? 'Tersalin' : 'Copy'}
                            </button>
                        </div>
                    </div>

                    {/* Log Terminal */}
                    <div>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '8px' }}>
                            <span style={{ fontSize: '12px', fontWeight: 700, color: '#475569' }}>
                                Log Eksekusi (<code style={{ fontSize: '11px' }}>{cronStatus?.log_file || 'storage/logs/cron-office365.log'}</code>)
                            </span>
                            {logs && (
                                <button
                                    type="button"
                                    onClick={handleClearLog}
                                    disabled={clearingLog}
                                    style={{
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        gap: '4px',
                                        padding: '4px 10px',
                                        fontSize: '11px',
                                        fontWeight: 600,
                                        color: '#ef4444',
                                        background: '#fef2f2',
                                        border: '1px solid #fecaca',
                                        borderRadius: '6px',
                                        cursor: clearingLog ? 'not-allowed' : 'pointer',
                                    }}
                                    title="Bersihkan isi log eksekusi"
                                >
                                    <Trash2 size={12} />
                                    {clearingLog ? 'Membersihkan...' : 'Bersihkan Log'}
                                </button>
                            )}
                        </div>
                        <div style={{
                            backgroundColor: '#020617',
                            border: '1px solid #1e293b',
                            borderRadius: '8px',
                            padding: '12px 14px',
                            fontFamily: 'monospace',
                            fontSize: '11px',
                            color: '#94a3b8',
                            maxHeight: '160px',
                            overflowY: 'auto',
                            whiteSpace: 'pre-wrap'
                        }}>
                            {logs ? logs : 'Belum ada log eksekusi tercatat. Cronjob akan mengisi file ini saat berjalan.'}
                        </div>
                    </div>
                </div>

                {/* Test Email Section */}
                <div style={{
                    backgroundColor: '#fff',
                    borderRadius: '14px',
                    border: '1px solid #e2e8f0',
                    padding: '22px 24px',
                    boxShadow: '0 2px 10px rgba(0,0,0,0.04)'
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '10px' }}>
                        <Mail size={18} style={{ color: 'var(--primary)' }} />
                        <h2 style={{ fontSize: '15px', fontWeight: 800, margin: 0, color: '#0f172a' }}>
                            Uji Coba Pengiriman Email (Live Test)
                        </h2>
                    </div>
                    <p style={{ fontSize: '12.5px', color: '#64748b', margin: '0 0 16px 0' }}>
                        Kirimkan email uji coba langsung via Microsoft Graph API (Config ID #3) untuk memverifikasi bahwa access token dan mailer berfungsi.
                    </p>

                    <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'center' }}>
                        <input
                            type="email"
                            value={testEmail}
                            onChange={(e) => setTestEmail(e.target.value)}
                            placeholder="Alamat email penerima..."
                            style={{
                                padding: '9px 14px',
                                borderRadius: '8px',
                                border: '1.5px solid #cbd5e1',
                                fontSize: '13px',
                                width: '300px',
                                outline: 'none'
                            }}
                        />
                        <button
                            type="button"
                            onClick={() => handleSendTestEmail(3)}
                            disabled={sendingTest || !testEmail}
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                padding: '9px 18px',
                                backgroundColor: '#1d4ed8',
                                color: '#fff',
                                border: 'none',
                                borderRadius: '8px',
                                fontSize: '13px',
                                fontWeight: 700,
                                cursor: sendingTest ? 'not-allowed' : 'pointer',
                                opacity: sendingTest ? 0.7 : 1
                            }}
                        >
                            <Send size={14} className={sendingTest ? 'animate-spin' : ''} />
                            {sendingTest ? 'Mengirim...' : 'Kirim Email Test'}
                        </button>
                    </div>
                </div>
            </div>

            {/* Modal Edit Kredensial */}
            {editModal && (
                <div style={{
                    position: 'fixed',
                    inset: 0,
                    backgroundColor: 'rgba(15, 23, 42, 0.65)',
                    backdropFilter: 'blur(4px)',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    zIndex: 1000,
                    padding: '20px'
                }}>
                    <div style={{
                        backgroundColor: '#fff',
                        borderRadius: '16px',
                        width: '100%',
                        maxWidth: '520px',
                        boxShadow: '0 25px 50px -12px rgba(0,0,0,0.35)',
                        overflow: 'hidden'
                    }}>
                        <div style={{
                            padding: '18px 24px',
                            borderBottom: '1px solid #f1f5f9',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between'
                        }}>
                            <h3 style={{ fontSize: '15px', fontWeight: 800, margin: 0, color: '#0f172a' }}>
                                Edit Kredensial Office 365 #{editModal.id}
                            </h3>
                            <button
                                type="button"
                                onClick={() => setEditModal(null)}
                                style={{ background: 'none', border: 'none', fontSize: '18px', cursor: 'pointer', color: '#94a3b8' }}
                            >
                                ✕
                            </button>
                        </div>

                        <div style={{ padding: '24px', display: 'flex', flexDirection: 'column', gap: '14px' }}>
                            <div>
                                <label style={{ fontSize: '12px', fontWeight: 700, color: '#334155', display: 'block', marginBottom: '5px' }}>
                                    Client ID (App ID)
                                </label>
                                <input
                                    type="text"
                                    value={editForm.client_id}
                                    onChange={(e) => setEditForm({ ...editForm, client_id: e.target.value })}
                                    style={{ width: '100%', padding: '8px 12px', borderRadius: '7px', border: '1px solid #cbd5e1', fontSize: '12.5px', boxSizing: 'border-box' }}
                                />
                            </div>

                            <div>
                                <label style={{ fontSize: '12px', fontWeight: 700, color: '#334155', display: 'block', marginBottom: '5px' }}>
                                    Tenant ID (Directory ID)
                                </label>
                                <input
                                    type="text"
                                    value={editForm.tenant_id}
                                    onChange={(e) => setEditForm({ ...editForm, tenant_id: e.target.value })}
                                    style={{ width: '100%', padding: '8px 12px', borderRadius: '7px', border: '1px solid #cbd5e1', fontSize: '12.5px', boxSizing: 'border-box' }}
                                />
                            </div>

                            <div>
                                <label style={{ fontSize: '12px', fontWeight: 700, color: '#334155', display: 'block', marginBottom: '5px' }}>
                                    Redirect URI
                                </label>
                                <input
                                    type="text"
                                    value={editForm.redirect_uri}
                                    onChange={(e) => setEditForm({ ...editForm, redirect_uri: e.target.value })}
                                    style={{ width: '100%', padding: '8px 12px', borderRadius: '7px', border: '1px solid #cbd5e1', fontSize: '12.5px', boxSizing: 'border-box' }}
                                />
                            </div>

                            <div>
                                <label style={{ fontSize: '12px', fontWeight: 700, color: '#334155', display: 'block', marginBottom: '5px' }}>
                                    Client Secret (Kosongkan jika tidak diubah)
                                </label>
                                <input
                                    type="password"
                                    value={editForm.client_secret}
                                    onChange={(e) => setEditForm({ ...editForm, client_secret: e.target.value })}
                                    placeholder="Masukkan Client Secret Value baru..."
                                    style={{ width: '100%', padding: '8px 12px', borderRadius: '7px', border: '1px solid #cbd5e1', fontSize: '12.5px', boxSizing: 'border-box' }}
                                />
                            </div>
                        </div>

                        <div style={{
                            padding: '14px 24px',
                            backgroundColor: '#f8fafc',
                            borderTop: '1px solid #f1f5f9',
                            display: 'flex',
                            justifyContent: 'flex-end',
                            gap: '10px'
                        }}>
                            <button
                                type="button"
                                onClick={() => setEditModal(null)}
                                style={{ padding: '8px 16px', borderRadius: '7px', border: '1px solid #cbd5e1', backgroundColor: '#fff', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={handleSaveEdit}
                                disabled={savingEdit}
                                style={{ padding: '8px 18px', borderRadius: '7px', border: 'none', backgroundColor: '#1d4ed8', color: '#fff', fontSize: '12px', fontWeight: 700, cursor: savingEdit ? 'not-allowed' : 'pointer' }}
                            >
                                {savingEdit ? 'Menyimpan...' : 'Simpan Perubahan'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}

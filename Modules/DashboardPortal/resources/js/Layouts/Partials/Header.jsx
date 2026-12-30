import React from 'react';
import { Menu, X, LogOut } from 'lucide-react';
import { usePage } from '@inertiajs/react';
import axios from 'axios';

export default function Header({
    sidebarOpen,
    setSidebarOpen
}) {
    const { auth } = usePage().props;

    const handleLogout = async () => {
        try {
            await axios.post('/logout');
            window.location.href = '/login';
        } catch {
            window.location.href = '/login';
        }
    };

    return (
        <header style={{ height: '60px', backgroundColor: 'var(--card-bg)', borderBottom: '1px solid var(--border-color)', display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '0 24px', position: 'sticky', top: 0, zIndex: 90 }}>
            <button
                onClick={() => setSidebarOpen(!sidebarOpen)}
                style={{ background: 'transparent', border: 'none', cursor: 'pointer', color: 'var(--text-primary)' }}
            >
                {sidebarOpen ? <X size={20} /> : <Menu size={20} />}
            </button>
            <div style={{ marginLeft: 'auto', display: 'flex', alignItems: 'center', gap: '14px' }}>
                <span style={{ fontSize: '13px', fontWeight: 600, color: 'var(--text-secondary)' }}>Welcome to Dashboard Portal</span>
                {auth?.user && (
                    <button
                        type="button"
                        onClick={handleLogout}
                        title="Keluar dari sistem"
                        aria-label="Logout"
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            padding: '6px 12px',
                            borderRadius: '8px',
                            border: '1px solid #fee2e2',
                            backgroundColor: '#fef2f2',
                            color: '#dc2626',
                            fontSize: '12px',
                            fontWeight: 700,
                            cursor: 'pointer',
                            transition: 'all 0.15s ease',
                        }}
                        onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = '#fee2e2'; }}
                        onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = '#fef2f2'; }}
                    >
                        <LogOut size={13} aria-hidden="true" />
                        <span>Logout</span>
                    </button>
                )}
            </div>
        </header>
    );
}

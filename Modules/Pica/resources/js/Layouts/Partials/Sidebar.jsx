import React from 'react';
import {
    LayoutDashboard,
    ArrowLeft,
    AlertTriangle,
    ClipboardList,
    FileText,
    RotateCcw,
    SearchCheck,
} from 'lucide-react';
import { usePage } from '@inertiajs/react';

const iconMap = {
    'pica.dashboard':        LayoutDashboard,
    'pica.active-document':  ClipboardList,
    'pica.draft':            FileText,
    'pica.return-document':  RotateCcw,
    'pica.review-crs':       SearchCheck,
};

const pathMap = {
    'pica.dashboard':        '/pica/dashboard',
    'pica.active-document':  '/pica/active-document',
    'pica.draft':            '/pica/draft',
    'pica.return-document':  '/pica/return-document',
    'pica.review-crs':       '/pica/review-crs',
};

function isActivePath(slug, currentPath) {
    const url = pathMap[slug];
    if (!url) return false;
    if (slug === 'pica.dashboard') return currentPath === '/pica/dashboard';
    return currentPath === url || currentPath.startsWith(url + '/');
}

export default function Sidebar({ sidebarOpen, isMobile, currentPath }) {
    const { picaMenus = [] } = usePage().props;

    const renderHardcoded = () => {
        const items = [
            { slug: 'pica.dashboard', label: 'Dashboard', url: '/pica/dashboard', icon: LayoutDashboard },
            { slug: 'pica.active-document', label: 'Active Document', url: '/pica/active-document', icon: ClipboardList },
            { slug: 'pica.draft', label: 'Draft', url: '/pica/draft', icon: FileText },
            { slug: 'pica.return-document', label: 'Return Document', url: '/pica/return-document', icon: RotateCcw },
            { slug: 'pica.review-crs', label: 'Review CRS', url: '/pica/review-crs', icon: SearchCheck },
        ];

        return items.map((item) => {
            const active = isActivePath(item.slug, currentPath);
            const Icon = item.icon;

            return (
                <li key={item.slug} style={{ marginBottom: '4px' }}>
                    <a
                        href={item.url}
                        aria-current={active ? 'page' : undefined}
                        style={{
                            display: 'flex',
                            alignItems: 'center',
                            gap: '12px',
                            padding: '12px 16px',
                            minHeight: '44px',
                            borderRadius: '8px',
                            fontSize: '13px',
                            fontWeight: 500,
                            textDecoration: 'none',
                            color: active ? '#fff' : '#a3b1c6',
                            backgroundColor: active ? 'var(--primary)' : 'transparent',
                            transition: 'background-color 0.2s ease, color 0.2s ease',
                            whiteSpace: 'nowrap',
                        }}
                        className={active ? '' : 'pica-sidebar-link'}
                    >
                        <Icon
                            size={14}
                            aria-hidden="true"
                            style={{
                                color: active ? '#fff' : 'rgba(255,255,255,0.4)',
                                flexShrink: 0,
                            }}
                        />
                        {item.label}
                    </a>
                </li>
            );
        });
    };

    const renderDynamic = () => {
        const menus = picaMenus
            .filter((m) => !m.parent_id)
            .sort((a, b) => a.order_by - b.order_by);

        return menus.map((menu) => {
            const url = pathMap[menu.slug] || menu.custom_url || '#';
            const active = isActivePath(menu.slug, currentPath);
            const Icon = iconMap[menu.slug] || FileText;

            return (
                <li key={menu.id} style={{ marginBottom: '4px' }}>
                    <a
                        href={url}
                        aria-current={active ? 'page' : undefined}
                        style={{
                            display: 'flex',
                            alignItems: 'center',
                            gap: '12px',
                            padding: '12px 16px',
                            minHeight: '44px',
                            borderRadius: '8px',
                            fontSize: '13px',
                            fontWeight: 500,
                            textDecoration: 'none',
                            color: active ? '#fff' : '#a3b1c6',
                            backgroundColor: active ? 'var(--primary)' : 'transparent',
                            transition: 'background-color 0.2s ease, color 0.2s ease',
                            whiteSpace: 'nowrap',
                        }}
                        className={active ? '' : 'pica-sidebar-link'}
                    >
                        <Icon
                            size={14}
                            aria-hidden="true"
                            style={{
                                color: active ? '#fff' : 'rgba(255,255,255,0.4)',
                                flexShrink: 0,
                            }}
                        />
                        {menu.name}
                    </a>
                </li>
            );
        });
    };

    return (
        <nav
            id="pica-sidebar"
            aria-label="Navigasi PICA"
            style={{
                width: sidebarOpen ? '250px' : '0px',
                minWidth: sidebarOpen ? '250px' : '0px',
                transform: sidebarOpen ? 'translateX(0)' : 'translateX(-250px)',
                backgroundColor: 'var(--sidebar-bg, #10233F)',
                color: '#a9b9d0',
                display: 'flex',
                flexDirection: 'column',
                height: '100vh',
                position: isMobile ? 'fixed' : 'sticky',
                top: 0,
                left: 0,
                transition:
                    'width 0.3s cubic-bezier(0.4,0,0.2,1), min-width 0.3s cubic-bezier(0.4,0,0.2,1), transform 0.3s cubic-bezier(0.4,0,0.2,1)',
                borderRight: sidebarOpen ? '1px solid rgba(255,255,255,0.05)' : 'none',
                overflowX: 'hidden',
                overflowY: sidebarOpen ? 'auto' : 'hidden',
                zIndex: 100,
                flexShrink: 0,
            }}
        >
            {/* Logo / Header Modul */}
            <div
                style={{
                    padding: '24px 20px',
                    display: 'flex',
                    alignItems: 'center',
                    gap: '12px',
                    borderBottom: '1px solid rgba(255, 255, 255, 0.05)',
                    whiteSpace: 'nowrap',
                }}
            >
                <div
                    aria-hidden="true"
                    style={{
                        width: '40px',
                        height: '40px',
                        borderRadius: '8px',
                        backgroundColor: 'var(--primary)',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        color: '#fff',
                        flexShrink: 0,
                    }}
                >
                    <AlertTriangle size={20} />
                </div>
                <div>
                    <h1 style={{ color: '#fff', fontSize: '15px', fontWeight: 700, margin: 0 }}>
                        PICA
                    </h1>
                    <span style={{ fontSize: '11px', color: 'var(--text-secondary)', display: 'block' }}>
                        Problem Identification &amp; CA
                    </span>
                </div>
            </div>

            {/* Kembali ke Dashboard Utama */}
            <div style={{ padding: '12px 20px', borderBottom: '1px solid rgba(255, 255, 255, 0.05)' }}>
                <a
                    href="/"
                    aria-label="Kembali ke Home AIMS"
                    style={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: '8px',
                        color: '#a3b1c6',
                        fontSize: '13px',
                        textDecoration: 'none',
                        fontWeight: 600,
                        minHeight: '44px',
                    }}
                    className="pica-sidebar-link"
                >
                    <ArrowLeft size={12} aria-hidden="true" />
                    Home AIMS
                </a>
            </div>

            {/* Navigasi Menu */}
            <div style={{ flex: 1, padding: '16px 8px', overflowY: 'auto' }}>
                <ul role="list" style={{ listStyle: 'none', margin: 0, padding: 0 }}>
                    {picaMenus.length > 0 ? renderDynamic() : renderHardcoded()}
                </ul>
            </div>
        </nav>
    );
}

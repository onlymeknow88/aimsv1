import { ArrowLeft, ChevronDown, ChevronUp, ShieldCheck } from 'lucide-react';

import React, { useState } from 'react';
import { usePage } from '@inertiajs/react';

// Struktur persis sidebar.blade.php newaims: Dashboard, 5 standar
// (List + Dashboard), Master Mandays sebagai menu utama sendiri, Glossary 5 kategori.
// Slug aims_menus (AuditMenuSeeder) -> URL statis.
const SLUG_URL = {
    'audit.dashboard':  '/audit/dashboard',
    'audit.smkp':       '/audit/smkp/',
    'audit.smk3':       '/audit/smk3/',
    'audit.iso45001':   '/audit/iso45001/',
    'audit.iso9001':    '/audit/iso9001/',
    'audit.iso14001':   '/audit/iso14001/',
    'audit.mandays':    '/audit/mandays',
    'audit.glossary':   '/audit/glossary/SMKP',
};

const STANDARD_ORDER = ['audit.smkp', 'audit.smk3', 'audit.iso45001', 'audit.iso9001', 'audit.iso14001'];

const GLOSSARY_CATS = [
    { slug: 'audit.glossary.smkp', label: 'SMKP', url: '/audit/glossary/SMKP' },
    { slug: 'audit.glossary.smk3', label: 'SMK3', url: '/audit/glossary/SMK3' },
    { slug: 'audit.glossary.iso45001', label: 'ISO45001', url: '/audit/glossary/ISO45001' },
    { slug: 'audit.glossary.iso14001', label: 'ISO14001', url: '/audit/glossary/ISO14001' },
    { slug: 'audit.glossary.iso9001', label: 'ISO9001', url: '/audit/glossary/ISO9001' },
];

function isActivePath(slug, currentPath, currentSearch) {
    const url = SLUG_URL[slug];
    if (!url) return false;
    if (slug === 'audit.dashboard') return currentPath === '/audit/dashboard';
    if (url.includes('?')) {
        return `${currentPath}${currentSearch}` === url;
    }
    return currentPath === url || currentPath.startsWith(url.replace(/\/$/, ''));
}

function DropdownParent({ name, currentPath, items }) {
    const norm = (u) => (u || '').replace(/\/$/, '');
    const isItemActive = (url) => currentPath === url || currentPath.startsWith(`${norm(url)}/`);
    const active = items.some((i) => isItemActive(i.url));
    // Terbuka otomatis bila ada anak aktif (persis class show blade newaims)
    const [open, setOpen] = useState(active);
    return (
        <li style={{ marginBottom: '4px' }}>
            <button
                type="button"
                aria-expanded={open}
                onClick={() => setOpen(!open)}
                style={{
                    display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                    width: '100%', padding: '12px 16px', minHeight: '44px',
                    borderRadius: '8px', fontSize: '13px', fontWeight: active ? 700 : 500,
                    color: active ? '#fff' : '#a3b1c6',
                    backgroundColor: active ? 'var(--primary)' : 'transparent',
                    border: 'none', cursor: 'pointer', textAlign: 'left', whiteSpace: 'nowrap',
                }}
                className={active ? '' : 'audit-sidebar-link hover-link'}
            >
                <span>{name}</span>
                {open ? <ChevronUp size={12} /> : <ChevronDown size={12} />}
            </button>
            {open && (
                <ul role="list" style={{ listStyle: 'none', margin: '4px 0 0', paddingLeft: '28px' }}>
                    {items.map((item) => {
                        const childActive = currentPath === item.url || (item.url !== '/' && currentPath === item.url.replace(/\/$/, ''));
                        return (
                            <li key={item.url}>
                                <a
                                    href={item.url}
                                    aria-current={childActive ? 'page' : undefined}
                                    style={{
                                        display: 'flex', alignItems: 'center',
                                        padding: '10px 12px', minHeight: '44px',
                                        fontSize: '12px', color: childActive ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none', borderRadius: '6px',
                                    }}
                                    className="audit-sidebar-link hover-link"
                                >
                                    {item.label}
                                </a>
                            </li>
                        );
                    })}
                </ul>
            )}
        </li>
    );
}

export default function Sidebar({
    sidebarOpen,
    isMobile,
    currentPath,
    currentSearch,
}) {
    const { auditMenus = [] } = usePage().props;

    const bySlug = {};
    auditMenus.forEach((m) => { bySlug[m.slug] = m; });

    const parentMenus = auditMenus
        .filter((m) => !m.parent_id)
        .sort((a, b) => a.order_by - b.order_by);

    return (
        <nav
            id="audit-sidebar"
            aria-label="Navigasi Audit"
            style={{
                width: sidebarOpen ? '250px' : '0px',
                minWidth: sidebarOpen ? '250px' : '0px',
                transform: sidebarOpen ? 'translateX(0)' : 'translateX(-250px)',
                backgroundColor: 'var(--sidebar-bg, #0f172a)',
                color: 'var(--sidebar-text, #a9b9d0)',
                display: 'flex',
                flexDirection: 'column',
                height: '100vh',
                position: isMobile ? 'fixed' : 'sticky',
                top: 0,
                left: 0,
                transition: 'width 0.3s cubic-bezier(0.4,0,0.2,1), min-width 0.3s cubic-bezier(0.4,0,0.2,1), transform 0.3s cubic-bezier(0.4,0,0.2,1)',
                borderRight: sidebarOpen ? '1px solid rgba(255,255,255,0.05)' : 'none',
                overflowX: 'hidden',
                overflowY: sidebarOpen ? 'auto' : 'hidden',
                zIndex: 100,
                flexShrink: 0,
            }}
        >
            {/* Logo / Header Modul */}
            <div style={{ padding: '24px 20px', display: 'flex', alignItems: 'center', gap: '12px', borderBottom: '1px solid rgba(255, 255, 255, 0.05)', whiteSpace: 'nowrap' }}>
                <div aria-hidden="true" style={{ width: '40px', height: '40px', borderRadius: '8px', backgroundColor: 'var(--primary)', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#fff', flexShrink: 0 }}>
                    <ShieldCheck size={20} />
                </div>
                <div>
                    <p style={{ color: '#fff', fontSize: '15px', fontWeight: 700, margin: 0 }}>Audit</p>
                    <span style={{ fontSize: '11px', color: 'var(--text-secondary)', display: 'block' }}>Module Workspace</span>
                </div>
            </div>

            {/* Kembali ke Dashboard Utama */}
            <div style={{ padding: '12px 20px', borderBottom: '1px solid rgba(255, 255, 255, 0.05)' }}>
                <a href="/" aria-label="Kembali ke Home AIMS" style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#a3b1c6', fontSize: '13px', textDecoration: 'none', fontWeight: 600, minHeight: '44px' }} className="audit-sidebar-link hover-link">
                    <ArrowLeft size={12} aria-hidden="true" />
                    Home AIMS
                </a>
            </div>

            {/* Navigasi dari aims_menus via Inertia shared prop */}
            <div style={{ flex: 1, padding: '16px 8px', overflowY: 'auto' }}>
                <ul role="list" style={{ listStyle: 'none', margin: 0, padding: 0 }}>
                    {parentMenus.map((menu) => {
                        const url = SLUG_URL[menu.slug] ?? '#';
                        const active = isActivePath(menu.slug, currentPath, currentSearch);

                        // Dropdown standar: List + Dashboard
                        if (STANDARD_ORDER.includes(menu.slug)) {
                            return (
                                <DropdownParent
                                    key={menu.id}
                                    name={menu.name}
                                    currentPath={currentPath}
                                    items={[
                                        { label: 'List', url },
                                        { label: 'Dashboard', url: `${url.replace(/\/$/, '')}/dashboard` },
                                    ]}
                                />
                            );
                        }

                        // Dropdown Glossary: 5 kategori (hanya yang berizin)
                        if (menu.slug === 'audit.glossary') {
                            const cats = GLOSSARY_CATS.filter((c) => bySlug[c.slug]);
                            if (cats.length === 0) return null;
                            return (
                                <DropdownParent
                                    key={menu.id}
                                    name={menu.name}
                                    currentPath={currentPath}
                                    items={cats.map((c) => ({ label: c.label, url: c.url }))}
                                />
                            );
                        }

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
                                    className={active ? '' : 'audit-sidebar-link hover-link'}
                                >
                                    {menu.name}
                                </a>
                            </li>
                        );
                    })}
                </ul>
            </div>
        </nav>
    );
}

import {
    ChevronDown,
    FolderOpen,
    LogOut,
    Mail,
    Menu,
    Shield,
} from 'lucide-react';
import { Head, Link, usePage } from '@inertiajs/react';
import React, { useState } from 'react';

const MENU_META = {
    'admin.dashboard':           { url: '/admin/dashboard', icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>🏠</span> },
    'admin.business-entities':   { url: '/admin/business-entities', icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>🏬</span> },
    'admin.role-permissions':    { url: '/admin/role-permissions', icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>🛡️</span> },
    'admin.users':               { url: '/admin/users', icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>👥</span> },
    'admin.sync-empdb':          { url: '/admin/sync-empdb', icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>🔄</span> },
    'admin.logs':                { icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>📋</span>, isDropdown: true },
    'admin.login-logs':          { url: '/admin/login-logs', icon: () => <span aria-hidden="true" style={{ fontSize: '14px' }}>🗒️</span> },
    'admin.activity-logs':       { url: '/admin/activity-logs', icon: () => <span aria-hidden="true" style={{ fontSize: '14px' }}>📋</span> },
    'admin.user-activity-logs':  { url: '/admin/user-activity-logs', icon: () => <span aria-hidden="true" style={{ fontSize: '14px' }}>📝</span> },
    'admin.master':              { isSection: true },
    'admin.companies':           { url: '/admin/companies', icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>🏛️</span> },
    'admin.departments':         { url: '/admin/departments', icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>🏢</span> },
    'admin.business-processes':  { url: '/admin/business-processes', icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>🔄</span> },
    'admin.sections':            { url: '/admin/sections', icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>📁</span> },
    'admin.system':              { isSection: true },
    'admin.office365-settings':  { url: '/admin/office365-settings', icon: () => <Mail size={16} aria-hidden="true" /> },
    'admin.aims-menu':           { url: '/admin/aims-menu', icon: () => <FolderOpen size={16} aria-hidden="true" /> },
    'admin.modules':             { url: '/admin/modules', icon: () => <span aria-hidden="true" style={{ fontSize: '16px' }}>⚙️</span> },
};

const FALLBACK_MENUS = [
    { id: 1, parent_id: null, order_by: 1, name: 'Dashboard', slug: 'admin.dashboard' },
    { id: 2, parent_id: null, order_by: 2, name: 'Business Entities', slug: 'admin.business-entities' },
    { id: 3, parent_id: null, order_by: 3, name: 'Roles', slug: 'admin.role-permissions' },
    { id: 4, parent_id: null, order_by: 4, name: 'Users & Employee', slug: 'admin.users' },
    { id: 5, parent_id: null, order_by: 5, name: 'Sync Employee DB', slug: 'admin.sync-empdb' },
    { id: 6, parent_id: null, order_by: 6, name: 'Logs', slug: 'admin.logs' },
    { id: 7, parent_id: 6,    order_by: 1, name: 'Login Log', slug: 'admin.login-logs' },
    { id: 8, parent_id: 6,    order_by: 2, name: 'Activity Log', slug: 'admin.activity-logs' },
    { id: 9, parent_id: 6,    order_by: 3, name: 'User Activity Log', slug: 'admin.user-activity-logs' },
    { id: 10, parent_id: null, order_by: 7, name: 'Master Data', slug: 'admin.master' },
    { id: 11, parent_id: 10,   order_by: 1, name: 'Companies', slug: 'admin.companies' },
    { id: 12, parent_id: 10,   order_by: 2, name: 'Departments', slug: 'admin.departments' },
    { id: 13, parent_id: 10,   order_by: 3, name: 'Bisnis Proses', slug: 'admin.business-processes' },
    { id: 14, parent_id: 10,   order_by: 4, name: 'Sections', slug: 'admin.sections' },
    { id: 15, parent_id: null, order_by: 8, name: 'System', slug: 'admin.system' },
    { id: 16, parent_id: 15,   order_by: 1, name: 'Office 365 Mailer', slug: 'admin.office365-settings' },
    { id: 17, parent_id: 15,   order_by: 2, name: 'AIMS Menu', slug: 'admin.aims-menu' },
    { id: 18, parent_id: 15,   order_by: 3, name: 'AIMS Modules', slug: 'admin.modules' },
];

function getMenuUrl(slug) {
    if (MENU_META[slug]?.url) return MENU_META[slug].url;
    return '/' + slug.replace('.', '/').replace(/_/g, '-');
}

function getMenuIcon(slug, isSub = false) {
    if (MENU_META[slug]?.icon) return MENU_META[slug].icon;
    return () => <FolderOpen size={isSub ? 14 : 16} aria-hidden="true" />;
}

function isMenuActive(url, currentPath) {
    if (!url) return false;
    if (url === '/admin/dashboard') return currentPath === '/admin/dashboard';
    return currentPath === url || currentPath.startsWith(url + '/');
}

export default function AdminLayout({ children, title = "Backoffice Admin" }) {
    const { adminMenus = [], adminPermissions = {}, auth } = usePage().props;
    const [sidebarOpen, setSidebarOpen] = useState(true);
    const [userDropdown, setUserDropdown] = useState(false);
    const currentPath = typeof window !== 'undefined' ? window.location.pathname : '/admin/dashboard';

    const menusToUse = (adminMenus && adminMenus.length > 0) ? adminMenus : FALLBACK_MENUS;

    const canView = (slug) => {
        if (adminPermissions && typeof adminPermissions[slug] !== 'undefined') {
            return Boolean(adminPermissions[slug]?.can_view);
        }
        if (adminMenus && adminMenus.length > 0) {
            return adminMenus.some(m => m.slug === slug);
        }
        return true;
    };

    const permittedMenus = menusToUse.filter(m => canView(m.slug));

    const parentMenus = permittedMenus
        .filter(m => !m.parent_id)
        .sort((a, b) => a.order_by - b.order_by);

    const getChildren = (parentId) => permittedMenus
        .filter(m => String(m.parent_id) === String(parentId))
        .sort((a, b) => a.order_by - b.order_by);

    const isDropdownType = (parent) => {
        return MENU_META[parent.slug]?.isDropdown === true || parent.slug === 'admin.logs';
    };

    const [openDropdowns, setOpenDropdowns] = useState(() => {
        const initial = {};
        parentMenus.forEach(p => {
            if (isDropdownType(p)) {
                const children = getChildren(p.id);
                const hasActiveChild = children.some(c => isMenuActive(getMenuUrl(c.slug), currentPath));
                initial[p.slug] = hasActiveChild;
            }
        });
        return initial;
    });

    const toggleDropdown = (slug) => {
        setOpenDropdowns(prev => ({ ...prev, [slug]: !prev[slug] }));
    };

    return (
        <div style={{ display: 'flex', minHeight: '100vh', backgroundColor: '#f8fafc', color: '#1e293b', fontFamily: 'Inter, sans-serif' }}>
            <Head title={title} />

            {/* Sidebar Admin Custom */}
            <nav id="admin-sidebar" aria-label="Navigasi Admin" style={{
                width: sidebarOpen ? '260px' : '0px',
                minWidth: sidebarOpen ? '260px' : '0px',
                transform: sidebarOpen ? 'translateX(0)' : 'translateX(-260px)',
                backgroundColor: 'var(--sidebar-bg, #0a0a0c)',
                color: 'var(--sidebar-text, #a1a1aa)',
                display: 'flex',
                flexDirection: 'column',
                height: '100vh',
                position: 'sticky',
                top: 0,
                transition: 'transform 0.3s cubic-bezier(0.4,0,0.2,1), width 0.3s cubic-bezier(0.4,0,0.2,1)',
                borderRight: '1px solid #1f2937',
                overflowX: 'hidden',
                overflowY: sidebarOpen ? 'auto' : 'hidden',
                zIndex: 100,
                flexShrink: 0
            }}>
                {/* Header Brand */}
                <div style={{ padding: '20px', display: 'flex', alignItems: 'center', gap: '12px', borderBottom: '1px solid #1f2937' }}>
                    <img
                        src="/images/aims/aims-diagram-full-transparent.png"
                        alt="AIMS Logo"
                        width="36"
                        height="36"
                        style={{
                            width: '36px',
                            height: '36px',
                            borderRadius: '8px',
                            objectFit: 'contain',
                            backgroundColor: '#fff',
                            padding: '2px'
                        }}
                    />
                    <div>
                        <h1 style={{ color: '#fff', fontSize: '14px', fontWeight: 800, margin: 0, lineHeight: 1.2 }}>AIMS BACKOFFICE</h1>
                        <span style={{ fontSize: '10px', color: '#fff', display: 'block', marginTop: '2px' }}>DemoMining Integrated Management System</span>
                    </div>
                </div>

                {/* Dinamis Menu List dari aims_menus */}
                <div style={{ flex: 1, padding: '20px 12px', overflowY: 'auto' }}>
                    <ul style={{ listStyle: 'none', margin: 0, padding: 0 }}>
                        {parentMenus.map(parent => {
                            const children = getChildren(parent.id);

                            // Standalone link (tanpa anak)
                            if (children.length === 0) {
                                const url = getMenuUrl(parent.slug);
                                const active = isMenuActive(url, currentPath);
                                const Icon = getMenuIcon(parent.slug);

                                return (
                                    <li key={parent.id} style={{ marginBottom: '6px' }}>
                                        <Link
                                            href={url}
                                            aria-current={active ? 'page' : undefined}
                                            style={{
                                                display: 'flex',
                                                alignItems: 'center',
                                                gap: '12px',
                                                padding: '10px 16px',
                                                minHeight: '44px',
                                                borderRadius: '8px',
                                                fontSize: '14px',
                                                fontWeight: 600,
                                                textDecoration: 'none',
                                                color: active ? '#3b82f6' : '#a1a1aa',
                                                backgroundColor: active ? 'rgba(59, 130, 246, 0.1)' : 'transparent',
                                                transition: 'background-color 0.2s ease, color 0.2s ease'
                                            }}
                                            className={!active ? 'nav-hover' : ''}
                                        >
                                            <Icon />
                                            {parent.name}
                                        </Link>
                                    </li>
                                );
                            }

                            // Dropdown collapsible (seperti Logs)
                            if (isDropdownType(parent)) {
                                const isOpen = Boolean(openDropdowns[parent.slug]);
                                const isAnyChildActive = children.some(c => isMenuActive(getMenuUrl(c.slug), currentPath));
                                const Icon = getMenuIcon(parent.slug);

                                return (
                                    <li key={parent.id} style={{ marginBottom: '6px' }}>
                                        <button
                                            type="button"
                                            aria-expanded={isOpen}
                                            onClick={() => toggleDropdown(parent.slug)}
                                            style={{
                                                width: '100%',
                                                display: 'flex',
                                                alignItems: 'center',
                                                justifyContent: 'space-between',
                                                padding: '10px 16px',
                                                minHeight: '44px',
                                                borderRadius: '8px',
                                                fontSize: '14px',
                                                fontWeight: 600,
                                                color: isAnyChildActive ? '#3b82f6' : '#a1a1aa',
                                                backgroundColor: isAnyChildActive ? 'rgba(59, 130, 246, 0.05)' : 'transparent',
                                                border: 'none',
                                                cursor: 'pointer',
                                                transition: 'background-color 0.2s ease, color 0.2s ease',
                                                textAlign: 'left'
                                            }}
                                            className={!isAnyChildActive ? 'nav-hover' : ''}
                                        >
                                            <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                                                <Icon />
                                                <span>{parent.name}</span>
                                            </div>
                                            <ChevronDown size={14} style={{
                                                transform: isOpen ? 'rotate(180deg)' : 'rotate(0deg)',
                                                transition: 'transform 0.2s'
                                            }} />
                                        </button>

                                        {isOpen && (
                                            <ul role="list" style={{ listStyle: 'none', margin: '4px 0 0 0', padding: '0 0 0 16px' }}>
                                                {children.map(child => {
                                                    const childUrl = getMenuUrl(child.slug);
                                                    const childActive = isMenuActive(childUrl, currentPath);
                                                    const ChildIcon = getMenuIcon(child.slug, true);
                                                    return (
                                                        <li key={child.id} style={{ marginBottom: '4px' }}>
                                                            <Link
                                                                href={childUrl}
                                                                aria-current={childActive ? 'page' : undefined}
                                                                style={{
                                                                    display: 'flex',
                                                                    alignItems: 'center',
                                                                    gap: '12px',
                                                                    padding: '8px 16px',
                                                                    borderRadius: '8px',
                                                                    fontSize: '13px',
                                                                    fontWeight: 600,
                                                                    textDecoration: 'none',
                                                                    color: childActive ? '#3b82f6' : '#a1a1aa',
                                                                    backgroundColor: childActive ? 'rgba(59, 130, 246, 0.1)' : 'transparent',
                                                                    transition: 'all 0.2s'
                                                                }}
                                                                className={!childActive ? 'nav-hover' : ''}
                                                            >
                                                                <ChildIcon />
                                                                {child.name}
                                                            </Link>
                                                        </li>
                                                    );
                                                })}
                                            </ul>
                                        )}
                                    </li>
                                );
                            }

                            // Section grouping (seperti Master Data, System)
                            return (
                                <li key={parent.id} style={{ listStyle: 'none', margin: 0, padding: 0 }}>
                                    <div style={{ paddingLeft: '16px', fontSize: '13px', fontWeight: 700, color: '#3b82f6', textTransform: 'none', margin: '20px 0 10px 0' }}>
                                        {parent.name}
                                    </div>
                                    <ul style={{ listStyle: 'none', margin: 0, padding: 0 }}>
                                        {children.map(child => {
                                            const childUrl = getMenuUrl(child.slug);
                                            const childActive = isMenuActive(childUrl, currentPath);
                                            const ChildIcon = getMenuIcon(child.slug);
                                            return (
                                                <li key={child.id} style={{ marginBottom: '6px' }}>
                                                    <Link
                                                        href={childUrl}
                                                        aria-current={childActive ? 'page' : undefined}
                                                        style={{
                                                            display: 'flex',
                                                            alignItems: 'center',
                                                            gap: '12px',
                                                            padding: '10px 16px',
                                                            borderRadius: '8px',
                                                            fontSize: '14px',
                                                            fontWeight: 600,
                                                            textDecoration: 'none',
                                                            color: childActive ? '#3b82f6' : '#a1a1aa',
                                                            backgroundColor: childActive ? 'rgba(59, 130, 246, 0.1)' : 'transparent',
                                                            transition: 'all 0.2s'
                                                        }}
                                                        className={!childActive ? 'nav-hover' : ''}
                                                    >
                                                        <ChildIcon />
                                                        {child.name}
                                                    </Link>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                </li>
                            );
                        })}
                    </ul>

                    <style dangerouslySetInnerHTML={{__html: `
                        .nav-hover:hover {
                            background-color: rgba(255,255,255,0.03) !important;
                            color: #ffffff !important;
                        }
                        *:focus-visible {
                            outline: 2px solid var(--primary, #3b82f6);
                            outline-offset: 2px;
                        }
                        @media (prefers-reduced-motion: reduce) {
                            *, *::before, *::after {
                                animation-duration: 0.01ms !important;
                                transition-duration: 0.01ms !important;
                            }
                        }
                    `}} />
                </div>
            </nav>

            {/* Content Container */}
            <div style={{ flex: 1, display: 'flex', flexDirection: 'column', minWidth: 0 }}>
                {/* Navbar Header */}
                <header style={{
                    height: '64px',
                    backgroundColor: 'var(--card-bg)',
                    borderBottom: '1px solid #e2e8f0',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    padding: '0 24px',
                    position: 'sticky',
                    top: 0,
                    zIndex: 90
                }}>
                    <button
                        onClick={() => setSidebarOpen(!sidebarOpen)}
                        style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#475569' }}
                    >
                        <Menu size={20} />
                    </button>

                    {/* User Panel */}
                    <div style={{ position: 'relative' }}>
                        <button
                            onClick={() => setUserDropdown(!userDropdown)}
                            style={{ display: 'flex', alignItems: 'center', gap: '8px', background: 'none', border: 'none', cursor: 'pointer', color: '#334155', fontWeight: 600, fontSize: '13px' }}
                        >
                            {auth?.user?.name || 'Administrator'}
                            <ChevronDown size={14} />
                        </button>

                        {userDropdown && (
                            <div style={{ position: 'absolute', right: 0, marginTop: '8px', width: '200px', backgroundColor: 'var(--card-bg)', border: '1px solid #e2e8f0', borderRadius: '8px', boxShadow: '0 10px 15px -3px rgba(0,0,0,0.1)', overflow: 'hidden' }}>
                                <Link
                                    href={route('two-factor.setup')}
                                    style={{ width: '100%', display: 'flex', alignItems: 'center', gap: '8px', padding: '10px 16px', fontSize: '13px', color: '#334155', background: 'none', border: 'none', textAlign: 'left', cursor: 'pointer', textDecoration: 'none' }}
                                    onClick={() => setUserDropdown(false)}
                                >
                                    <Shield size={14} style={{ color: '#153B73' }} />
                                    Setup 2FA
                                </Link>
                                <div style={{ borderTop: '1px solid #e2e8f0' }} />
                                <Link
                                    href="/admin/logout"
                                    method="post"
                                    as="button"
                                    style={{ width: '100%', display: 'flex', alignItems: 'center', gap: '8px', padding: '10px 16px', fontSize: '13px', color: '#ef4444', background: 'none', border: 'none', textAlign: 'left', cursor: 'pointer' }}
                                >
                                    <LogOut size={14} />
                                    Keluar
                                </Link>
                            </div>
                        )}
                    </div>
                </header>

                {/* Content Panel Area */}
                <main style={{ flex: 1, padding: '24px' }}>
                    {children}
                </main>
            </div>
        </div>
    );
}

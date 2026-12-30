import React, { useState } from 'react';
import {
    LayoutDashboard,
    ArrowLeft,
    ChevronDown,
    ChevronUp,
    HardHat,
    ClipboardList,
    AlertTriangle,
    UserCheck,
    CheckSquare,
    Calendar,
    Database,
    FileText,
    Users,
    ClipboardCheck,
} from 'lucide-react';
import { usePage } from '@inertiajs/react';

const iconMap = {
    'fls.dashboard': LayoutDashboard,
    'fls.field-leadership': ClipboardList,
    'fls.risks': AlertTriangle,
    'fls.pja': UserCheck,
    'fls.approval-pja': CheckSquare,
    'fls.sap': Calendar,
    'fls.sap.grade': Users,
    'fls.realisasi': ClipboardCheck,
    'fls.master': Database,
};

const pathMap = {
    'fls.dashboard':                  '/field-leadership/dashboard',
    'fls.field-leadership':            '/field-leadership',
    'fls.risks':                      '/field-leadership/risks',
    'fls.pja':                        null,
    'fls.pja.request-review':         '/field-leadership/pja/request-review',
    'fls.pja.draft':                  '/field-leadership/pja/draft',
    'fls.approval-pja':               '/field-leadership/approval-pja',
    'fls.sap':                        '/field-leadership/sap',
    'fls.sap.matrix':                 '/field-leadership/sap',
    'fls.sap.kehadiran':              '/field-leadership/sap/attendance',
    'fls.sap.realisasi':              '/field-leadership/sap/realisasi',
    'fls.sap.grade':                  '/field-leadership/sap/grades',
    'fls.sap.setup':                  '/field-leadership/sap/setup',
    'fls.realisasi':                  '/field-leadership/sap/realisasi',
    'fls.master':                     '/field-leadership/master',
    'fls.master.limit-parameter':     '/field-leadership/master?tab=limit-parameter',
    'fls.master.jenis-kta-tta':       '/field-leadership/master?tab=jenis-kta-tta',
    'fls.master.potensi-konsekuensi': '/field-leadership/master?tab=potensi-konsekuensi',
};

function isActivePath(slug, currentPath, currentSearch) {
    const url = pathMap[slug];
    if (!url) return false;
    if (slug === 'fls.dashboard') return currentPath === '/field-leadership/dashboard';
    if (url.includes('?')) {
        return `${currentPath}${currentSearch}` === url;
    }
    return currentPath === url;
}

export default function Sidebar({
    sidebarOpen,
    isMobile,
    currentPath,
    currentSearch,
    openPja: propOpenPja,
    setOpenPja: propSetOpenPja,
    openSap: propOpenSap,
    setOpenSap: propSetOpenSap,
    openMaster: propOpenMaster,
    setOpenMaster: propSetOpenMaster,
}) {
    const { flsMenus = [] } = usePage().props;

    const [internalOpenPja, setInternalOpenPja] = useState(
        currentPath.includes('/pja')
    );
    const [internalOpenSap, setInternalOpenSap] = useState(
        currentPath.includes('/sap')
    );
    const [internalOpenRealisasi, setInternalOpenRealisasi] = useState(
        currentPath.includes('/realisasi')
    );
    const [internalOpenMaster, setInternalOpenMaster] = useState(
        currentPath.includes('/master')
    );

    const openPja = propOpenPja !== undefined ? propOpenPja : internalOpenPja;
    const setOpenPja = propSetOpenPja !== undefined ? propSetOpenPja : setInternalOpenPja;
    const openSap = propOpenSap !== undefined ? propOpenSap : internalOpenSap;
    const setOpenSap = propSetOpenSap !== undefined ? propSetOpenSap : setInternalOpenSap;
    const openRealisasi = internalOpenRealisasi;
    const setOpenRealisasi = setInternalOpenRealisasi;
    const openMaster = propOpenMaster !== undefined ? propOpenMaster : internalOpenMaster;
    const setOpenMaster = propSetOpenMaster !== undefined ? propSetOpenMaster : setInternalOpenMaster;

    const [expandedMenus, setExpandedMenus] = useState({
        'fls.pja': currentPath.includes('/pja'),
        'fls.sap': currentPath.includes('/sap'),
        'fls.realisasi': currentPath.includes('/realisasi'),
        'fls.master': currentPath.includes('/master'),
    });

    const toggleExpand = (slug) => {
        setExpandedMenus((prev) => ({
            ...prev,
            [slug]: !prev[slug],
        }));
    };

    const renderHardcoded = () => {
        return (
            <>
                {/* 1. Dashboard */}
                <li style={{ marginBottom: '4px' }}>
                    <a
                        href="/field-leadership/dashboard"
                        aria-current={currentPath === '/field-leadership/dashboard' ? 'page' : undefined}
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
                            color: currentPath === '/field-leadership/dashboard' ? '#fff' : '#a3b1c6',
                            backgroundColor: currentPath === '/field-leadership/dashboard' ? 'var(--primary)' : 'transparent',
                            transition: 'background-color 0.2s ease, color 0.2s ease',
                            whiteSpace: 'nowrap',
                        }}
                        className={currentPath !== '/field-leadership/dashboard' ? 'fls-sidebar-link' : ''}
                    >
                        <LayoutDashboard
                            size={14}
                            aria-hidden="true"
                            style={{
                                color: currentPath === '/field-leadership/dashboard' ? '#fff' : 'rgba(255,255,255,0.4)',
                                flexShrink: 0,
                            }}
                        />
                        Dashboard
                    </a>
                </li>

                {/* 2. Field Leadership */}
                <li style={{ marginBottom: '4px' }}>
                    <a
                        href="/field-leadership"
                        aria-current={currentPath === '/field-leadership' ? 'page' : undefined}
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
                            color: currentPath === '/field-leadership' ? '#fff' : '#a3b1c6',
                            backgroundColor: currentPath === '/field-leadership' ? 'var(--primary)' : 'transparent',
                            transition: 'background-color 0.2s ease, color 0.2s ease',
                            whiteSpace: 'nowrap',
                        }}
                        className={currentPath !== '/field-leadership' ? 'fls-sidebar-link' : ''}
                    >
                        <ClipboardList
                            size={14}
                            aria-hidden="true"
                            style={{
                                color: currentPath === '/field-leadership' ? '#fff' : 'rgba(255,255,255,0.4)',
                                flexShrink: 0,
                            }}
                        />
                        Field Leadership
                    </a>
                </li>

                {/* 3. Risk Finding */}
                <li style={{ marginBottom: '4px' }}>
                    <a
                        href="/field-leadership/risks"
                        aria-current={currentPath === '/field-leadership/risks' ? 'page' : undefined}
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
                            color: currentPath === '/field-leadership/risks' ? '#fff' : '#a3b1c6',
                            backgroundColor: currentPath === '/field-leadership/risks' ? 'var(--primary)' : 'transparent',
                            transition: 'background-color 0.2s ease, color 0.2s ease',
                            whiteSpace: 'nowrap',
                        }}
                        className={currentPath !== '/field-leadership/risks' ? 'fls-sidebar-link' : ''}
                    >
                        <AlertTriangle
                            size={14}
                            aria-hidden="true"
                            style={{
                                color: currentPath === '/field-leadership/risks' ? '#fff' : 'rgba(255,255,255,0.4)',
                                flexShrink: 0,
                            }}
                        />
                        Risk Finding
                    </a>
                </li>

                {/* 4. Penanggung Jawab Area (PJA) Collapsible */}
                <li style={{ marginBottom: '4px' }}>
                    <button
                        type="button"
                        aria-expanded={openPja}
                        aria-controls="fls-submenu-pja"
                        onClick={() => setOpenPja(!openPja)}
                        style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            width: '100%',
                            padding: '12px 16px',
                            minHeight: '44px',
                            borderRadius: '8px',
                            fontSize: '13px',
                            fontWeight: 500,
                            color: '#a3b1c6',
                            backgroundColor: 'transparent',
                            border: 'none',
                            cursor: 'pointer',
                            transition: 'background-color 0.2s ease, color 0.2s ease',
                            textAlign: 'left',
                        }}
                        className="fls-sidebar-link"
                    >
                        <span style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                            <UserCheck size={14} aria-hidden="true" style={{ color: 'rgba(255,255,255,0.4)', flexShrink: 0 }} />
                            Penanggung Jawab Area
                        </span>
                        {openPja ? <ChevronUp size={12} aria-hidden="true" /> : <ChevronDown size={12} aria-hidden="true" />}
                    </button>
                    {openPja && (
                        <ul id="fls-submenu-pja" role="list" style={{ listStyle: 'none', margin: '4px 0 0 0', paddingLeft: '28px' }}>
                            <li>
                                <a
                                    href="/field-leadership/pja/request-review"
                                    aria-current={currentPath === '/field-leadership/pja/request-review' ? 'page' : undefined}
                                    style={{
                                        display: 'block',
                                        padding: '10px 12px',
                                        minHeight: '44px',
                                        fontSize: '12px',
                                        color: currentPath === '/field-leadership/pja/request-review' ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none',
                                        lineHeight: '24px',
                                        borderRadius: '6px',
                                    }}
                                    className="fls-sidebar-link"
                                >
                                    Request Review
                                </a>
                            </li>
                            <li>
                                <a
                                    href="/field-leadership/pja/draft"
                                    aria-current={currentPath === '/field-leadership/pja/draft' ? 'page' : undefined}
                                    style={{
                                        display: 'block',
                                        padding: '10px 12px',
                                        minHeight: '44px',
                                        fontSize: '12px',
                                        color: currentPath === '/field-leadership/pja/draft' ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none',
                                        lineHeight: '24px',
                                        borderRadius: '6px',
                                    }}
                                    className="fls-sidebar-link"
                                >
                                    Draft
                                </a>
                            </li>
                        </ul>
                    )}
                </li>

                {/* 5. Approval PJA */}
                <li style={{ marginBottom: '4px' }}>
                    <a
                        href="/field-leadership/approval-pja"
                        aria-current={currentPath === '/field-leadership/approval-pja' ? 'page' : undefined}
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
                            color: currentPath === '/field-leadership/approval-pja' ? '#fff' : '#a3b1c6',
                            backgroundColor: currentPath === '/field-leadership/approval-pja' ? 'var(--primary)' : 'transparent',
                            transition: 'background-color 0.2s ease, color 0.2s ease',
                            whiteSpace: 'nowrap',
                        }}
                        className={currentPath !== '/field-leadership/approval-pja' ? 'fls-sidebar-link' : ''}
                    >
                        <CheckSquare
                            size={14}
                            aria-hidden="true"
                            style={{
                                color: currentPath === '/field-leadership/approval-pja' ? '#fff' : 'rgba(255,255,255,0.4)',
                                flexShrink: 0,
                            }}
                        />
                        Approval PJA
                    </a>
                </li>

                {/* 6. SAP Achievement Collapsible */}
                <li style={{ marginBottom: '4px' }}>
                    <button
                        type="button"
                        aria-expanded={openSap}
                        aria-controls="fls-submenu-sap"
                        onClick={() => setOpenSap(!openSap)}
                        style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            width: '100%',
                            padding: '12px 16px',
                            minHeight: '44px',
                            borderRadius: '8px',
                            fontSize: '13px',
                            fontWeight: 500,
                            color: '#a3b1c6',
                            backgroundColor: 'transparent',
                            border: 'none',
                            cursor: 'pointer',
                            transition: 'background-color 0.2s ease, color 0.2s ease',
                            textAlign: 'left',
                        }}
                        className="fls-sidebar-link"
                    >
                        <span style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                            <Calendar size={14} aria-hidden="true" style={{ color: 'rgba(255,255,255,0.4)', flexShrink: 0 }} />
                            SAP Achievement
                        </span>
                        {openSap ? <ChevronUp size={12} aria-hidden="true" /> : <ChevronDown size={12} aria-hidden="true" />}
                    </button>
                    {openSap && (
                        <ul id="fls-submenu-sap" role="list" style={{ listStyle: 'none', margin: '4px 0 0 0', paddingLeft: '28px' }}>
                            <li>
                                <a
                                    href="/field-leadership/sap"
                                    aria-current={currentPath === '/field-leadership/sap' ? 'page' : undefined}
                                    style={{
                                        display: 'block',
                                        padding: '10px 12px',
                                        minHeight: '44px',
                                        fontSize: '12px',
                                        color: currentPath === '/field-leadership/sap' ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none',
                                        lineHeight: '24px',
                                        borderRadius: '6px',
                                    }}
                                    className="fls-sidebar-link"
                                >
                                    Matrix Achievement
                                </a>
                            </li>
                            <li>
                                <a
                                    href="/field-leadership/sap/attendance"
                                    aria-current={currentPath === '/field-leadership/sap/attendance' ? 'page' : undefined}
                                    style={{
                                        display: 'block',
                                        padding: '10px 12px',
                                        minHeight: '44px',
                                        fontSize: '12px',
                                        color: currentPath === '/field-leadership/sap/attendance' ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none',
                                        lineHeight: '24px',
                                        borderRadius: '6px',
                                    }}
                                    className="fls-sidebar-link"
                                >
                                    Kehadiran SAP
                                </a>
                            </li>
                            <li>
                                <a
                                    href="/field-leadership/sap/realisasi"
                                    aria-current={currentPath === '/field-leadership/sap/realisasi' || currentPath.includes('/realisasi') ? 'page' : undefined}
                                    style={{
                                        display: 'block',
                                        padding: '10px 12px',
                                        minHeight: '44px',
                                        fontSize: '12px',
                                        color: currentPath === '/field-leadership/sap/realisasi' || currentPath.includes('/realisasi') ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none',
                                        lineHeight: '24px',
                                        borderRadius: '6px',
                                    }}
                                    className="fls-sidebar-link"
                                >
                                    Realisasi SAP
                                </a>
                            </li>
                            <li>
                                <a
                                    href="/field-leadership/sap/grades"
                                    aria-current={currentPath === '/field-leadership/sap/grades' ? 'page' : undefined}
                                    style={{
                                        display: 'block',
                                        padding: '10px 12px',
                                        minHeight: '44px',
                                        fontSize: '12px',
                                        color: currentPath === '/field-leadership/sap/grades' ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none',
                                        lineHeight: '24px',
                                        borderRadius: '6px',
                                    }}
                                    className="fls-sidebar-link"
                                >
                                    Pemetaan Grade
                                </a>
                            </li>
                            <li>
                                <a
                                    href="/field-leadership/sap/setup"
                                    aria-current={currentPath === '/field-leadership/sap/setup' ? 'page' : undefined}
                                    style={{
                                        display: 'block',
                                        padding: '10px 12px',
                                        minHeight: '44px',
                                        fontSize: '12px',
                                        color: currentPath === '/field-leadership/sap/setup' ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none',
                                        lineHeight: '24px',
                                        borderRadius: '6px',
                                    }}
                                    className="fls-sidebar-link"
                                >
                                    Setup Target SAP
                                </a>
                            </li>
                        </ul>
                    )}
                </li>

                {/* 7. Master Library Collapsible */}
                <li style={{ marginBottom: '4px' }}>
                    <button
                        type="button"
                        aria-expanded={openMaster}
                        aria-controls="fls-submenu-master"
                        onClick={() => setOpenMaster(!openMaster)}
                        style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            width: '100%',
                            padding: '12px 16px',
                            minHeight: '44px',
                            borderRadius: '8px',
                            fontSize: '13px',
                            fontWeight: 500,
                            color: '#a3b1c6',
                            backgroundColor: 'transparent',
                            border: 'none',
                            cursor: 'pointer',
                            transition: 'background-color 0.2s ease, color 0.2s ease',
                            textAlign: 'left',
                        }}
                        className="fls-sidebar-link"
                    >
                        <span style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                            <Database size={14} aria-hidden="true" style={{ color: 'rgba(255,255,255,0.4)', flexShrink: 0 }} />
                            Master Library
                        </span>
                        {openMaster ? <ChevronUp size={12} aria-hidden="true" /> : <ChevronDown size={12} aria-hidden="true" />}
                    </button>
                    {openMaster && (
                        <ul id="fls-submenu-master" role="list" style={{ listStyle: 'none', margin: '4px 0 0 0', paddingLeft: '28px' }}>
                            <li>
                                <a
                                    href="/field-leadership/master?tab=limit-parameter"
                                    aria-current={currentPath === '/field-leadership/master' && currentSearch.includes('tab=limit-parameter') ? 'page' : undefined}
                                    style={{
                                        display: 'block',
                                        padding: '10px 12px',
                                        minHeight: '44px',
                                        fontSize: '12px',
                                        color: currentPath === '/field-leadership/master' && currentSearch.includes('tab=limit-parameter') ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none',
                                        lineHeight: '24px',
                                        borderRadius: '6px',
                                    }}
                                    className="fls-sidebar-link"
                                >
                                    Limit Parameter
                                </a>
                            </li>
                            <li>
                                <a
                                    href="/field-leadership/master?tab=jenis-kta-tta"
                                    aria-current={currentPath === '/field-leadership/master' && currentSearch.includes('tab=jenis-kta-tta') ? 'page' : undefined}
                                    style={{
                                        display: 'block',
                                        padding: '10px 12px',
                                        minHeight: '44px',
                                        fontSize: '12px',
                                        color: currentPath === '/field-leadership/master' && currentSearch.includes('tab=jenis-kta-tta') ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none',
                                        lineHeight: '24px',
                                        borderRadius: '6px',
                                    }}
                                    className="fls-sidebar-link"
                                >
                                    Jenis KTA &amp; TTA
                                </a>
                            </li>
                            <li>
                                <a
                                    href="/field-leadership/master?tab=potensi-konsekuensi"
                                    aria-current={currentPath === '/field-leadership/master' && currentSearch.includes('tab=potensi-konsekuensi') ? 'page' : undefined}
                                    style={{
                                        display: 'block',
                                        padding: '10px 12px',
                                        minHeight: '44px',
                                        fontSize: '12px',
                                        color: currentPath === '/field-leadership/master' && currentSearch.includes('tab=potensi-konsekuensi') ? '#fff' : '#a3b1c6',
                                        textDecoration: 'none',
                                        lineHeight: '24px',
                                        borderRadius: '6px',
                                    }}
                                    className="fls-sidebar-link"
                                >
                                    Potensi Konsekuensi
                                </a>
                            </li>
                        </ul>
                    )}
                </li>
            </>
        );
    };

    const renderDynamic = () => {
        const parentMenus = flsMenus
            .filter((m) => !m.parent_id)
            .sort((a, b) => a.order_by - b.order_by);

        const childMenus = (parentId) =>
            flsMenus
                .filter((m) => String(m.parent_id) === String(parentId))
                .filter((m) => m.slug !== 'fls.sap.ospek' && !m.slug?.startsWith('fls.realisasi.'))
                .sort((a, b) => a.order_by - b.order_by);

        return parentMenus.map((parent) => {
            const hasKids = flsMenus.some((m) => String(m.parent_id) === String(parent.id));
            const IconComponent = iconMap[parent.slug] || FileText;

            if (hasKids) {
                const isOpen = expandedMenus[parent.slug] ?? false;
                const activeChildren = childMenus(parent.id);

                return (
                    <li key={parent.id} style={{ marginBottom: '4px' }}>
                        <button
                            type="button"
                            aria-expanded={isOpen}
                            aria-controls={`fls-submenu-${parent.slug}`}
                            onClick={() => toggleExpand(parent.slug)}
                            style={{
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'space-between',
                                width: '100%',
                                padding: '12px 16px',
                                minHeight: '44px',
                                borderRadius: '8px',
                                fontSize: '13px',
                                fontWeight: 500,
                                color: '#a3b1c6',
                                backgroundColor: 'transparent',
                                border: 'none',
                                cursor: 'pointer',
                                transition: 'background-color 0.2s ease, color 0.2s ease',
                                textAlign: 'left',
                            }}
                            className="fls-sidebar-link"
                        >
                            <span style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                                <IconComponent
                                    size={14}
                                    aria-hidden="true"
                                    style={{ color: 'rgba(255,255,255,0.4)', flexShrink: 0 }}
                                />
                                {parent.name}
                            </span>
                            {isOpen ? <ChevronUp size={12} aria-hidden="true" /> : <ChevronDown size={12} aria-hidden="true" />}
                        </button>

                        {isOpen && (
                            <ul
                                id={`fls-submenu-${parent.slug}`}
                                role="list"
                                style={{ listStyle: 'none', margin: '4px 0 0 0', paddingLeft: '28px' }}
                            >
                                {activeChildren.map((child) => {
                                    const subChildren = flsMenus
                                        .filter((m) => String(m.parent_id) === String(child.id))
                                        .filter((m) => !m.slug?.startsWith('fls.realisasi.'))
                                        .sort((a, b) => a.order_by - b.order_by);

                                    if (subChildren.length > 0) {
                                        const isSubOpen = expandedMenus[child.slug] ?? (currentPath.includes('/realisasi') || currentPath.includes('/ospek'));
                                        return (
                                            <li key={child.id || child.slug} style={{ marginTop: '2px' }}>
                                                <button
                                                    type="button"
                                                    onClick={() => toggleExpand(child.slug)}
                                                    style={{
                                                        display: 'flex',
                                                        alignItems: 'center',
                                                        justifyContent: 'space-between',
                                                        width: '100%',
                                                        padding: '8px 10px',
                                                        minHeight: '36px',
                                                        fontSize: '12px',
                                                        fontWeight: 600,
                                                        color: currentPath.includes('/realisasi') || currentPath.includes('/ospek') ? '#fff' : '#a3b1c6',
                                                        backgroundColor: currentPath.includes('/realisasi') || currentPath.includes('/ospek') ? 'rgba(255,255,255,0.06)' : 'transparent',
                                                        border: 'none',
                                                        cursor: 'pointer',
                                                        borderRadius: '6px',
                                                        textAlign: 'left',
                                                    }}
                                                    className="fls-sidebar-link"
                                                >
                                                    <span style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                                        <ClipboardCheck size={13} style={{ color: currentPath.includes('/realisasi') || currentPath.includes('/ospek') ? '#60a5fa' : 'rgba(255,255,255,0.4)', flexShrink: 0 }} />
                                                        {child.name}
                                                    </span>
                                                    {isSubOpen ? <ChevronUp size={11} /> : <ChevronDown size={11} />}
                                                </button>
                                                {isSubOpen && (
                                                    <ul style={{ listStyle: 'none', margin: '2px 0 0 0', paddingLeft: '14px' }}>
                                                        {subChildren.map((subChild) => {
                                                            const subUrl = subChild.custom_url || pathMap[subChild.slug] || '#';
                                                            const isSubActive = isActivePath(subChild.slug, currentPath, currentSearch);
                                                            return (
                                                                <li key={subChild.id || subChild.slug}>
                                                                    <a
                                                                        href={subUrl}
                                                                        aria-current={isSubActive ? 'page' : undefined}
                                                                        style={{
                                                                            display: 'block',
                                                                            padding: '6px 10px',
                                                                            minHeight: '34px',
                                                                            lineHeight: '22px',
                                                                            fontSize: '11.5px',
                                                                            color: isSubActive ? '#fff' : '#a3b1c6',
                                                                            textDecoration: 'none',
                                                                            borderRadius: '6px',
                                                                        }}
                                                                        className="fls-sidebar-link"
                                                                    >
                                                                        {subChild.name}
                                                                    </a>
                                                                </li>
                                                            );
                                                        })}
                                                    </ul>
                                                )}
                                            </li>
                                        );
                                    }

                                    const childUrl = child.custom_url || pathMap[child.slug] || '#';
                                    const isChildActive = child.custom_url
                                        ? currentPath === '/field-leadership/master' &&
                                          currentSearch.includes(child.custom_url.split('?')[1])
                                        : isActivePath(child.slug, currentPath, currentSearch);

                                    return (
                                        <li key={child.id || child.slug}>
                                            <a
                                                href={childUrl}
                                                aria-current={isChildActive ? 'page' : undefined}
                                                style={{
                                                    display: 'block',
                                                    padding: '10px 12px',
                                                    minHeight: '44px',
                                                    lineHeight: '24px',
                                                    fontSize: '12px',
                                                    color: isChildActive ? '#fff' : '#a3b1c6',
                                                    textDecoration: 'none',
                                                    borderRadius: '6px',
                                                }}
                                                className="fls-sidebar-link"
                                            >
                                                {child.name}
                                            </a>
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </li>
                );
            }

            const url = parent.custom_url || pathMap[parent.slug] || '#';
            const active = isActivePath(parent.slug, currentPath, currentSearch);

            return (
                <li key={parent.id} style={{ marginBottom: '4px' }}>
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
                        className={active ? '' : 'fls-sidebar-link'}
                    >
                        <IconComponent
                            size={14}
                            aria-hidden="true"
                            style={{
                                color: active ? '#fff' : 'rgba(255,255,255,0.4)',
                                flexShrink: 0,
                            }}
                        />
                        {parent.name}
                    </a>
                </li>
            );
        });
    };

    return (
        <nav
            id="fls-sidebar"
            aria-label="Navigasi Field Leadership"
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
                    <HardHat size={20} />
                </div>
                <div>
                    <p style={{ color: '#fff', fontSize: '15px', fontWeight: 700, margin: 0 }}>
                        Field Leadership
                    </p>
                    <span style={{ fontSize: '11px', color: 'var(--text-secondary)', display: 'block' }}>
                        Module Workspace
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
                    className="fls-sidebar-link"
                >
                    <ArrowLeft size={12} aria-hidden="true" />
                    Home AIMS
                </a>
            </div>

            {/* Navigasi Menu: fallback hardcoded jika dinamis kosong */}
            <div style={{ flex: 1, padding: '16px 8px', overflowY: 'auto' }}>
                <ul role="list" style={{ listStyle: 'none', margin: 0, padding: 0 }}>
                    {flsMenus.length > 0 ? renderDynamic() : renderHardcoded()}
                </ul>
            </div>
        </nav>
    );
}

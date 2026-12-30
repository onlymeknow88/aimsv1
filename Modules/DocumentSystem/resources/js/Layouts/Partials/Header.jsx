import React, { useState, useEffect, useRef } from "react";
import {
    Menu,
    X,
    LogOut,
    Bell,
    CheckCircle2,
    CheckCheck,
    Clock,
    FileText,
    HardHat,
    ShieldAlert,
} from "lucide-react";
import { router, usePage } from "@inertiajs/react";
import axios from "axios";

function formatRelativeTime(dateString) {
    if (!dateString) return "";
    const date = new Date(dateString);
    const now = new Date();
    const diffSec = Math.floor((now - date) / 1000);
    if (diffSec < 60) return "Baru saja";
    const diffMin = Math.floor(diffSec / 60);
    if (diffMin < 60) return `${diffMin}m lalu`;
    const diffHour = Math.floor(diffMin / 60);
    if (diffHour < 24) return `${diffHour}j lalu`;
    const diffDay = Math.floor(diffHour / 24);
    if (diffDay < 7) return `${diffDay}h lalu`;
    return date.toLocaleDateString("id-ID", { day: "numeric", month: "short" });
}

// ponytail: polling 10 detik + inertia router finish hook untuk realtime update. Upgrade ke WebSocket/Echo jika butuh push sub-detik.
export default function Header({ sidebarOpen, setSidebarOpen }) {
    const { auth } = usePage().props;
    const userName = auth?.user?.name;

    const [notifOpen, setNotifOpen] = useState(false);
    const [notifs, setNotifs] = useState([]);
    const [meta, setMeta] = useState({
        pending_submission_count: 0,
        submission_count: 0,
        approved_count: 0,
        total: 0,
    });
    const [notifLoading, setNotifLoading] = useState(true);
    const [activeTab, setActiveTab] = useState("all"); // 'all' | 'approved' | 'submission' | 'rejected'
    const notifRef = useRef(null);

    // ponytail: status "dibaca" disimpan di localStorage per user (tidak menyentuh DB). Tidak sinkron antar device; upgrade ke tabel read-state bila perlu.
    const readKey = `ds_notif_last_read_${auth?.user?.id ?? "guest"}`;
    const [lastReadAt, setLastReadAt] = useState(() => {
        try {
            return Number(localStorage.getItem(readKey)) || 0;
        } catch {
            return 0;
        }
    });
    const notifTime = (n) => (n?.date ? new Date(n.date).getTime() : 0);
    const isUnread = (n) => notifTime(n) > lastReadAt;
    const unreadCount = notifs.filter(isUnread).length;

    const markAllRead = () => {
        // Pakai waktu notifikasi terbaru agar tidak terpengaruh jam komputer yang tidak sinkron dengan server
        const stamp = Math.max(Date.now(), ...notifs.map(notifTime));
        try {
            localStorage.setItem(readKey, String(stamp));
        } catch {}
        setLastReadAt(stamp);
    };

    const fetchNotifications = async () => {
        try {
            const res = await axios.get("/api/document-system/notifications");
            if (res.data?.result) {
                setNotifs(res.data.result);
            }
            if (res.data?.meta) {
                setMeta(res.data.meta);
            }
        } catch (err) {
            console.error("Gagal memuat notifikasi:", err);
        } finally {
            setNotifLoading(false);
        }
    };

    // Realtime triggers: mount, polling 10 detik, window focus, tab visibility, dan inertia router finish
    useEffect(() => {
        fetchNotifications();

        const interval = setInterval(fetchNotifications, 10000);

        const onFocus = () => fetchNotifications();
        const onVisibility = () => {
            if (document.visibilityState === "visible") fetchNotifications();
        };
        const onCustomRefresh = () => fetchNotifications();

        window.addEventListener("focus", onFocus);
        document.addEventListener("visibilitychange", onVisibility);
        window.addEventListener("ds:refresh-notifications", onCustomRefresh);

        // Setiap aksi Inertia selesai (submit form, review, approve, routing), refresh badge seketika
        const removeRouterListener = router.on("finish", () => {
            fetchNotifications();
        });

        return () => {
            clearInterval(interval);
            window.removeEventListener("focus", onFocus);
            document.removeEventListener("visibilitychange", onVisibility);
            window.removeEventListener("ds:refresh-notifications", onCustomRefresh);
            if (typeof removeRouterListener === "function") {
                removeRouterListener();
            }
        };
    }, []);

    // Close popover on click outside or Escape
    useEffect(() => {
        const handleClickOutside = (e) => {
            if (notifRef.current && !notifRef.current.contains(e.target)) {
                setNotifOpen(false);
            }
        };
        const handleKeyDown = (e) => {
            if (e.key === "Escape") setNotifOpen(false);
        };
        if (notifOpen) {
            document.addEventListener("mousedown", handleClickOutside);
            document.addEventListener("keydown", handleKeyDown);
        }
        return () => {
            document.removeEventListener("mousedown", handleClickOutside);
            document.removeEventListener("keydown", handleKeyDown);
        };
    }, [notifOpen]);

    const handleItemClick = (item) => {
        setNotifOpen(false);
        window.location.href = item.url;
    };

    const handleLogout = async () => {
        try {
            await axios.post("/logout");
            window.location.href = "/login";
        } catch {
            window.location.href = "/login";
        }
    };

    // Tab "all" tampilkan semua; tab lain filter berdasarkan type (approved | submission | rejected)
    const filteredNotifs = activeTab === "all" ? notifs : notifs.filter((n) => n.type === activeTab);

    // Angka tab dihitung dari daftar yang sama dengan yang ditampilkan, agar konsisten
    const countByType = (type) => notifs.filter((n) => n.type === type).length;

    const getModuleIcon = (mod) => {
        if (mod === "JSA") return <HardHat size={12} />;
        if (mod === "PTW") return <ShieldAlert size={12} />;
        return <FileText size={12} />;
    };

    return (
        <header
            style={{
                height: "60px",
                backgroundColor: "var(--card-bg)",
                borderBottom: "1px solid var(--border-color)",
                display: "flex",
                alignItems: "center",
                justifyContent: "space-between",
                padding: "0 24px",
                position: "sticky",
                top: 0,
                zIndex: 90,
            }}
        >
            <button
                onClick={() => setSidebarOpen(!sidebarOpen)}
                aria-label={sidebarOpen ? "Tutup sidebar" : "Buka sidebar"}
                aria-expanded={sidebarOpen}
                style={{
                    background: "transparent",
                    border: "none",
                    cursor: "pointer",
                    color: "var(--text-primary)",
                    padding: "10px",
                    minWidth: "44px",
                    minHeight: "44px",
                    display: "inline-flex",
                    alignItems: "center",
                    justifyContent: "center",
                    borderRadius: "6px",
                }}
            >
                {sidebarOpen ? (
                    <X size={20} aria-hidden="true" />
                ) : (
                    <Menu size={20} aria-hidden="true" />
                )}
            </button>

            <div
                style={{
                    marginLeft: "auto",
                    display: "flex",
                    alignItems: "center",
                    gap: "14px",
                }}
            >
                <span
                    style={{
                        fontSize: "13px",
                        fontWeight: 600,
                        color: "var(--text-secondary)",
                    }}
                >
                    Welcome to Document System{userName ? `, ${userName}` : ""}
                </span>

                {/* Notification Bell Dropdown */}
                <div ref={notifRef} style={{ position: "relative" }}>
                    <button
                        type="button"
                        onClick={() => {
                            if (!notifOpen) {
                                fetchNotifications();
                            }
                            setNotifOpen(!notifOpen);
                        }}
                        aria-label={`Notifikasi Document System (${unreadCount} belum dibaca)`}
                        aria-expanded={notifOpen}
                        title={
                            unreadCount > 0
                                ? `${unreadCount} notifikasi belum dibaca`
                                : "Notifikasi Document System"
                        }
                        style={{
                            background: notifOpen ? "rgba(21, 59, 115, 0.08)" : "#fff",
                            border: "1px solid var(--border-color)",
                            cursor: "pointer",
                            color: notifOpen ? "var(--primary)" : "var(--text-primary)",
                            width: "38px",
                            height: "38px",
                            borderRadius: "8px",
                            display: "inline-flex",
                            alignItems: "center",
                            justifyContent: "center",
                            position: "relative",
                            transition: "all 0.15s ease",
                        }}
                    >
                        <Bell size={18} aria-hidden="true" />
                        {unreadCount > 0 && (
                            <span
                                style={{
                                    position: "absolute",
                                    top: "-5px",
                                    right: "-5px",
                                    backgroundColor: "#dc2626",
                                    color: "#ffffff",
                                    fontSize: "10px",
                                    fontWeight: 800,
                                    minWidth: "18px",
                                    height: "18px",
                                    borderRadius: "999px",
                                    display: "flex",
                                    alignItems: "center",
                                    justifyContent: "center",
                                    padding: "0 4px",
                                    border: "2px solid #ffffff",
                                    lineHeight: 1,
                                    boxShadow: "0 2px 4px rgba(220, 38, 38, 0.4)",
                                }}
                            >
                                {unreadCount > 99 ? "99+" : unreadCount}
                            </span>
                        )}
                    </button>

                    {/* Popover Dropdown */}
                    {notifOpen && (
                        <div
                            role="dialog"
                            aria-label="Daftar Notifikasi"
                            style={{
                                position: "absolute",
                                right: 0,
                                top: "46px",
                                width: "380px",
                                maxWidth: "calc(100vw - 32px)",
                                backgroundColor: "#ffffff",
                                border: "1px solid var(--border-color)",
                                borderRadius: "12px",
                                boxShadow: "0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.06)",
                                zIndex: 120,
                                display: "flex",
                                flexDirection: "column",
                                overflow: "hidden",
                            }}
                        >
                            {/* Header Panel */}
                            <div
                                style={{
                                    padding: "14px 16px",
                                    borderBottom: "1px solid var(--border-color)",
                                    display: "flex",
                                    alignItems: "center",
                                    justifyContent: "space-between",
                                    backgroundColor: "#f8fafc",
                                }}
                            >
                                <div style={{ display: "flex", alignItems: "center", gap: "8px" }}>
                                    <Bell size={15} style={{ color: "var(--primary)" }} />
                                    <span style={{ fontSize: "13px", fontWeight: 700, color: "var(--text-primary)" }}>
                                        Notifikasi Document System
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    onClick={markAllRead}
                                    disabled={unreadCount === 0}
                                    title="Tandai semua notifikasi sebagai sudah dibaca"
                                    style={{
                                        background: "none",
                                        border: "none",
                                        color: unreadCount === 0 ? "var(--text-muted)" : "var(--primary)",
                                        fontSize: "11px",
                                        fontWeight: 600,
                                        cursor: unreadCount === 0 ? "default" : "pointer",
                                        display: "inline-flex",
                                        alignItems: "center",
                                        gap: "4px",
                                        padding: "2px 4px",
                                    }}
                                >
                                    <CheckCheck size={12} aria-hidden="true" /> Tandai semua dibaca
                                </button>
                            </div>

                            {/* Filter Tabs */}
                            <div
                                style={{
                                    display: "flex",
                                    gap: "6px",
                                    padding: "8px 16px",
                                    borderBottom: "1px solid var(--border-color)",
                                    backgroundColor: "#ffffff",
                                }}
                            >
                                {[
                                    { key: "all", label: "Semua", count: notifs.length },
                                    { key: "submission", label: "Diajukan", count: countByType("submission") },
                                    { key: "approved", label: "Disetujui", count: countByType("approved") },
                                    { key: "rejected", label: "Ditolak", count: countByType("rejected") },
                                ].map((tab) => (
                                    <button
                                        key={tab.key}
                                        type="button"
                                        onClick={() => setActiveTab(tab.key)}
                                        style={{
                                            border: "none",
                                            backgroundColor: activeTab === tab.key ? "var(--primary)" : "#f1f5f9",
                                            color: activeTab === tab.key ? "#ffffff" : "var(--text-secondary)",
                                            padding: "4px 10px",
                                            borderRadius: "6px",
                                            fontSize: "11px",
                                            fontWeight: 700,
                                            cursor: "pointer",
                                            display: "inline-flex",
                                            alignItems: "center",
                                            gap: "5px",
                                            transition: "all 0.15s ease",
                                        }}
                                    >
                                        <span>{tab.label}</span>
                                        <span
                                            style={{
                                                fontSize: "10px",
                                                opacity: 0.9,
                                                backgroundColor: activeTab === tab.key ? "rgba(255,255,255,0.25)" : "#e2e8f0",
                                                color: activeTab === tab.key ? "#ffffff" : "#475569",
                                                padding: "1px 5px",
                                                borderRadius: "999px",
                                            }}
                                        >
                                            {tab.count}
                                        </span>
                                    </button>
                                ))}
                            </div>

                            {/* Notification Items List */}
                            <div
                                style={{
                                    maxHeight: "360px",
                                    overflowY: "auto",
                                    display: "flex",
                                    flexDirection: "column",
                                }}
                            >
                                {notifLoading ? (
                                    <div style={{ padding: "28px 16px", textAlign: "center", color: "var(--text-secondary)", fontSize: "12px" }}>
                                        Memuat notifikasi...
                                    </div>
                                ) : filteredNotifs.length > 0 ? (
                                    filteredNotifs.map((item, idx) => {
                                        const isApproved = item.type === "approved";
                                        const isRejected = item.type === "rejected";
                                        const isSubmission = item.type === "submission";
                                        const unread = isUnread(item);
                                        const rowBg = unread ? "#eff6ff" : "#ffffff";

                                        const badgeBg = isApproved
                                            ? "#dcfce7"
                                            : isRejected
                                            ? "#fee2e2"
                                            : "#dbeafe";
                                        const badgeColor = isApproved
                                            ? "#15803d"
                                            : isRejected
                                            ? "#dc2626"
                                            : "#1d4ed8";

                                        return (
                                            <button
                                                key={item.id ?? idx}
                                                type="button"
                                                onClick={() => handleItemClick(item)}
                                                style={{
                                                    display: "flex",
                                                    alignItems: "flex-start",
                                                    gap: "12px",
                                                    padding: "12px 16px",
                                                    border: "none",
                                                    borderBottom: "1px solid var(--border-color)",
                                                    backgroundColor: rowBg,
                                                    textAlign: "left",
                                                    cursor: "pointer",
                                                    width: "100%",
                                                    transition: "background-color 0.15s ease",
                                                }}
                                                onMouseEnter={(e) => {
                                                    e.currentTarget.style.backgroundColor = "#f1f5f9";
                                                }}
                                                onMouseLeave={(e) => {
                                                    e.currentTarget.style.backgroundColor = rowBg;
                                                }}
                                            >
                                                {/* Icon Bulat */}
                                                <div
                                                    style={{
                                                        width: "32px",
                                                        height: "32px",
                                                        borderRadius: "50%",
                                                        backgroundColor: badgeBg,
                                                        color: badgeColor,
                                                        display: "flex",
                                                        alignItems: "center",
                                                        justifyContent: "center",
                                                        flexShrink: 0,
                                                        marginTop: "2px",
                                                    }}
                                                >
                                                    {isApproved ? (
                                                        <CheckCircle2 size={16} />
                                                    ) : isRejected ? (
                                                        <X size={16} />
                                                    ) : (
                                                        <Clock size={16} />
                                                    )}
                                                </div>

                                                {/* Content */}
                                                <div style={{ flex: 1, minWidth: 0 }}>
                                                    <div style={{ display: "flex", alignItems: "center", gap: "6px", marginBottom: "3px" }}>
                                                        {/* Module Tag */}
                                                        <span
                                                            style={{
                                                                fontSize: "10px",
                                                                fontWeight: 700,
                                                                padding: "1px 6px",
                                                                borderRadius: "4px",
                                                                backgroundColor: "#f1f5f9",
                                                                color: "#475569",
                                                                display: "inline-flex",
                                                                alignItems: "center",
                                                                gap: "3px",
                                                            }}
                                                        >
                                                            {getModuleIcon(item.module)}
                                                            {item.module}
                                                        </span>

                                                        {/* Status Badge */}
                                                        <span
                                                            style={{
                                                                fontSize: "10px",
                                                                fontWeight: 700,
                                                                padding: "1px 6px",
                                                                borderRadius: "4px",
                                                                backgroundColor: badgeBg,
                                                                color: badgeColor,
                                                            }}
                                                        >
                                                            {item.status_label}
                                                        </span>

                                                        <span style={{ fontSize: "10px", color: "var(--text-secondary)", marginLeft: "auto", display: "inline-flex", alignItems: "center", gap: "5px" }}>
                                                            {formatRelativeTime(item.date)}
                                                            {unread && (
                                                                <span
                                                                    aria-label="Belum dibaca"
                                                                    style={{ width: "7px", height: "7px", borderRadius: "50%", backgroundColor: "var(--primary)" }}
                                                                />
                                                            )}
                                                        </span>
                                                    </div>

                                                    <p
                                                        style={{
                                                            fontSize: "12.5px",
                                                            fontWeight: isSubmission ? 700 : 600,
                                                            color: "var(--text-primary)",
                                                            margin: "0 0 2px 0",
                                                            lineHeight: 1.35,
                                                            overflow: "hidden",
                                                            textOverflow: "ellipsis",
                                                            whiteSpace: "nowrap",
                                                        }}
                                                    >
                                                        {item.title}
                                                    </p>

                                                    <div style={{ fontSize: "11px", color: "var(--text-secondary)", display: "flex", gap: "6px" }}>
                                                        {item.document_number && (
                                                            <span style={{ fontFamily: "monospace", fontWeight: 600 }}>
                                                                {item.document_number}
                                                            </span>
                                                        )}
                                                        <span>•</span>
                                                        <span>{item.message}</span>
                                                    </div>
                                                </div>
                                            </button>
                                        );
                                    })
                                ) : (
                                    <div style={{ padding: "36px 16px", textAlign: "center", color: "var(--text-secondary)", fontSize: "12px" }}>
                                        Tidak ada notifikasi {activeTab !== "all" ? `kategori ${activeTab}` : ""} saat ini.
                                    </div>
                                )}
                            </div>
                        </div>
                    )}
                </div>

                {auth?.user && (
                    <button
                        type="button"
                        onClick={handleLogout}
                        title="Keluar dari sistem"
                        aria-label="Logout"
                        style={{
                            display: "inline-flex",
                            alignItems: "center",
                            gap: "6px",
                            padding: "6px 12px",
                            borderRadius: "8px",
                            border: "1px solid #fee2e2",
                            backgroundColor: "#fef2f2",
                            color: "#dc2626",
                            fontSize: "12px",
                            fontWeight: 700,
                            cursor: "pointer",
                            transition: "all 0.15s ease",
                        }}
                        onMouseEnter={(e) => {
                            e.currentTarget.style.backgroundColor = "#fee2e2";
                        }}
                        onMouseLeave={(e) => {
                            e.currentTarget.style.backgroundColor = "#fef2f2";
                        }}
                    >
                        <LogOut size={13} aria-hidden="true" />
                        <span>Logout</span>
                    </button>
                )}
            </div>
        </header>
    );
}

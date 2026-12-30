import React from "react";
import {
    ClipboardCheck,
    AlertTriangle,
    ShieldAlert,
    CheckCircle2,
    Clock,
} from "lucide-react";
import FieldLeadershipMonthlyChart from "./FieldLeadershipMonthlyChart";
import FieldLeadershipDonutCharts from "./FieldLeadershipDonutCharts";
import FieldLeadershipTopRankings from "./FieldLeadershipTopRankings";

function SkeletonCard() {
    return (
        <div className="skeleton-dashboard" style={{
            height: '110px',
            backgroundColor: 'var(--card-bg, #fff)',
            borderRadius: '12px',
            border: '1px solid var(--border-color, #e2e8f0)',
        }} />
    );
}

export default function FieldLeadershipSummary({ stats, loading }) {
    const kpi = stats?.kpi || {};
    const findingsStatus = stats?.findings_status || {};

    const totalActivities = kpi.total_activities ?? 0;
    const ktaCount = kpi.kta ?? 0;
    const ttaCount = kpi.tta ?? 0;
    const closedCount = findingsStatus.closed ?? 0;
    const overdueCount = findingsStatus.overdue ?? 0;
    const completionRate = findingsStatus.completion_rate ?? 0;

    const cards = [
        {
            label: "Total Observasi",
            count: totalActivities,
            badge: `${kpi.pto ?? 0} PTO • ${kpi.ttt ?? 0} TTT`,
            desc: "Aktivitas kepemimpinan lapangan",
            icon: ClipboardCheck,
            iconBg: "rgba(21, 59, 115, 0.08)",
            iconColor: "#153B73",
            badgeBg: "rgba(21, 59, 115, 0.08)",
            badgeColor: "#153B73",
            badgeBorder: "rgba(21, 59, 115, 0.2)",
        },
        {
            label: "Temuan KTA",
            count: ktaCount,
            badge: "Kondisi Tidak Aman",
            desc: "Bahaya lingkungan & fasilitas",
            icon: AlertTriangle,
            iconBg: "rgba(217, 119, 6, 0.1)",
            iconColor: "#d97706",
            badgeBg: "rgba(217, 119, 6, 0.1)",
            badgeColor: "#b45309",
            badgeBorder: "rgba(217, 119, 6, 0.25)",
        },
        {
            label: "Temuan TTA",
            count: ttaCount,
            badge: "Tindakan Tidak Aman",
            desc: "Perilaku & kepatuhan kerja",
            icon: ShieldAlert,
            iconBg: "rgba(37, 99, 235, 0.1)",
            iconColor: "#2563eb",
            badgeBg: "rgba(37, 99, 235, 0.1)",
            badgeColor: "#1d4ed8",
            badgeBorder: "rgba(37, 99, 235, 0.25)",
        },
        {
            label: "Temuan Selesai",
            count: closedCount,
            badge: `${completionRate}% Selesai`,
            desc: "Tindakan perbaikan tuntas",
            icon: CheckCircle2,
            iconBg: "rgba(22, 163, 74, 0.1)",
            iconColor: "#16a34a",
            badgeBg: "rgba(22, 163, 74, 0.1)",
            badgeColor: "#15803d",
            badgeBorder: "rgba(22, 163, 74, 0.25)",
        },
        {
            label: "Temuan Overdue",
            count: overdueCount,
            badge: overdueCount > 0 ? "Perlu Tindakan" : "Terkendali",
            desc: "Melewati tanggal jatuh tempo",
            icon: Clock,
            iconBg: overdueCount > 0 ? "rgba(225, 29, 72, 0.1)" : "rgba(100, 116, 139, 0.1)",
            iconColor: overdueCount > 0 ? "#e11d48" : "#64748b",
            badgeBg: overdueCount > 0 ? "rgba(225, 29, 72, 0.1)" : "rgba(100, 116, 139, 0.1)",
            badgeColor: overdueCount > 0 ? "#be123c" : "#475569",
            badgeBorder: overdueCount > 0 ? "rgba(225, 29, 72, 0.25)" : "rgba(100, 116, 139, 0.2)",
        },
    ];

    return (
        <div style={{ display: "flex", flexDirection: "column", gap: "20px" }}>
            <style>{`
                .fls-mid-grid {
                    display: grid;
                    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
                    gap: 16px;
                    align-items: stretch;
                }
                @media (max-width: 1024px) {
                    .fls-mid-grid {
                        grid-template-columns: 1fr;
                    }
                }
            `}</style>

            {/* ── 1. Top KPI Summary Strip ─────────────────────────────────── */}
            <div style={{
                display: "grid",
                gridTemplateColumns: "repeat(auto-fit, minmax(180px, 1fr))",
                gap: "12px",
            }}>
                {loading ? (
                    [1, 2, 3, 4, 5].map((i) => <SkeletonCard key={i} />)
                ) : (
                    cards.map((c, i) => {
                        const Icon = c.icon;
                        return (
                            <div
                                key={i}
                                style={{
                                    backgroundColor: "var(--card-bg, #ffffff)",
                                    border: "1px solid var(--border-color, #e2e8f0)",
                                    borderRadius: "12px",
                                    padding: "16px 18px",
                                    boxShadow: "var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.04))",
                                    display: "flex",
                                    flexDirection: "column",
                                    justifyContent: "space-between",
                                    minHeight: "110px",
                                    gap: "8px",
                                    transition: "transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease",
                                }}
                                onMouseEnter={(e) => {
                                    e.currentTarget.style.transform = "translateY(-2px)";
                                    e.currentTarget.style.boxShadow = "var(--shadow-md, 0 4px 6px -1px rgba(0,0,0,0.07))";
                                    e.currentTarget.style.borderColor = "#cbd5e1";
                                }}
                                onMouseLeave={(e) => {
                                    e.currentTarget.style.transform = "translateY(0)";
                                    e.currentTarget.style.boxShadow = "var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.04))";
                                    e.currentTarget.style.borderColor = "var(--border-color, #e2e8f0)";
                                }}
                            >
                                <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", gap: "8px" }}>
                                    <span style={{
                                        fontSize: "11px",
                                        fontWeight: 700,
                                        color: "var(--text-secondary, #64748b)",
                                        textTransform: "uppercase",
                                        letterSpacing: "0.5px",
                                        whiteSpace: "nowrap",
                                        overflow: "hidden",
                                        textOverflow: "ellipsis",
                                    }}>
                                        {c.label}
                                    </span>
                                    <div style={{
                                        width: "30px",
                                        height: "30px",
                                        borderRadius: "8px",
                                        backgroundColor: c.iconBg,
                                        display: "flex",
                                        alignItems: "center",
                                        justifyContent: "center",
                                        color: c.iconColor,
                                        flexShrink: 0,
                                    }}>
                                        <Icon size={16} strokeWidth={2} />
                                    </div>
                                </div>

                                <div style={{ display: "flex", alignItems: "baseline", justifyContent: "space-between", gap: "8px", flexWrap: "wrap" }}>
                                    <span style={{
                                        fontSize: "26px",
                                        fontWeight: 800,
                                        color: "var(--text-primary, #0f172a)",
                                        lineHeight: 1.1,
                                        letterSpacing: "-0.3px",
                                    }}>
                                        {c.count.toLocaleString("id-ID")}
                                    </span>
                                    <span style={{
                                        fontSize: "10.5px",
                                        fontWeight: 700,
                                        backgroundColor: c.badgeBg,
                                        color: c.badgeColor,
                                        border: `1px solid ${c.badgeBorder}`,
                                        borderRadius: "9999px",
                                        padding: "2px 8px",
                                        lineHeight: 1.2,
                                        whiteSpace: "nowrap",
                                    }}>
                                        {c.badge}
                                    </span>
                                </div>

                                <span style={{
                                    fontSize: "11.5px",
                                    fontWeight: 500,
                                    color: "var(--text-secondary, #64748b)",
                                    lineHeight: 1.3,
                                    whiteSpace: "nowrap",
                                    overflow: "hidden",
                                    textOverflow: "ellipsis",
                                }}>
                                    {c.desc}
                                </span>
                            </div>
                        );
                    })
                )}
            </div>

            {/* ── 2. Middle Section: Trending Aktivitas & Donut Charts ───────── */}
            <div className="fls-mid-grid">
                {/* Kolom Kiri: Trending Aktivitas (Combo Line-Bar Chart) */}
                <FieldLeadershipMonthlyChart stats={stats} loading={loading} />

                {/* Kolom Kanan: Status Tindak Lanjut & Distribusi Program (Donut Charts) */}
                <FieldLeadershipDonutCharts stats={stats} loading={loading} />
            </div>

            {/* ── 3. Bottom Section: Top 10 KTA, Top 10 TTA, & Tingkat Risiko ─── */}
            <FieldLeadershipTopRankings stats={stats} loading={loading} />
        </div>
    );
}

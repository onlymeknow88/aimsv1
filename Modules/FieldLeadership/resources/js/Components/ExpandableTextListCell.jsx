import React, { useMemo, useState } from "react";
import { ChevronDown, ChevronUp } from "lucide-react";

const TEXT_STYLE = {
    fontSize: "12px",
    lineHeight: "1.4",
    margin: 0,
    whiteSpace: "pre-wrap",
    wordBreak: "break-word",
    color: "var(--text-primary)",
};

/**
 * Sel tabel untuk menampilkan 1 atau lebih teks multi-baris (menghormati Enter/\n)
 * dengan toggle expand/collapse saat item lebih dari satu.
 */
export default function ExpandableTextListCell({
    items = [],
    fallback = null,
    accentColor = "var(--danger)",
}) {
    const [expanded, setExpanded] = useState(false);

    const list = useMemo(() => {
        const cleaned = Array.isArray(items)
            ? items.filter((v) => v != null && String(v).trim() !== "")
            : [];
        if (cleaned.length > 0) return cleaned;
        if (fallback != null && String(fallback).trim() !== "") return [fallback];
        return [];
    }, [items, fallback]);

    if (list.length === 0) {
        return <span style={{ fontSize: "12px", color: "var(--text-muted)" }}>—</span>;
    }

    if (list.length === 1) {
        return (
            <div style={{ maxWidth: "340px", minWidth: "200px" }}>
                <p style={TEXT_STYLE}>{list[0]}</p>
            </div>
        );
    }

    return (
        <div style={{ maxWidth: "340px", minWidth: "200px" }}>
            {expanded ? (
                <div style={{ display: "flex", flexDirection: "column", gap: "6px" }}>
                    {list.map((text, idx) => (
                        <div
                            key={idx}
                            style={{
                                display: "flex",
                                gap: "6px",
                                alignItems: "flex-start",
                                fontSize: "12px",
                                lineHeight: "1.4",
                                color: "var(--text-primary)",
                            }}
                        >
                            <span style={{ fontWeight: 700, color: accentColor, flexShrink: 0 }}>
                                {idx + 1}.
                            </span>
                            <p style={TEXT_STYLE}>{text}</p>
                        </div>
                    ))}
                    <button
                        type="button"
                        onClick={() => setExpanded(false)}
                        style={{
                            alignSelf: "flex-start",
                            marginTop: "2px",
                            display: "inline-flex",
                            alignItems: "center",
                            gap: "3px",
                            fontSize: "11px",
                            color: "var(--text-secondary)",
                            fontWeight: 600,
                            background: "none",
                            border: "none",
                            cursor: "pointer",
                            padding: 0,
                        }}
                    >
                        <span>Sembunyikan</span>
                        <ChevronUp size={12} />
                    </button>
                </div>
            ) : (
                <div>
                    <p style={TEXT_STYLE}>{list[0]}</p>
                    <button
                        type="button"
                        onClick={() => setExpanded(true)}
                        style={{
                            marginTop: "4px",
                            display: "inline-flex",
                            alignItems: "center",
                            gap: "3px",
                            fontSize: "11px",
                            color: "var(--primary)",
                            fontWeight: 700,
                            background: "none",
                            border: "none",
                            cursor: "pointer",
                            padding: 0,
                        }}
                    >
                        <span>+{list.length - 1} lainnya</span>
                        <ChevronDown size={12} />
                    </button>
                </div>
            )}
        </div>
    );
}

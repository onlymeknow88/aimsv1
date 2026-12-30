import { ChevronDown, ChevronUp } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import axios from 'axios';

// Pohon Criteria → Sub → Child (→ ...) persis sidebar-*-criteria.blade.php +
// sidebar-smkp-sample.blade.php, gaya kartu ala FieldLeadership
// DetailRightSidebar (card + judul uppercase).
// `target` = 'criteria' | 'method'. Mendukung kedalaman N level (ISO 4 level).
const card = {
    backgroundColor: 'var(--card-bg)',
    border: '1px solid var(--border-color)',
    borderRadius: '12px',
    padding: '16px',
    boxShadow: 'var(--shadow-sm)',
};
const sectionTitle = {
    fontSize: '11px', fontWeight: 700, color: 'var(--text-secondary)',
    borderBottom: '1px solid var(--border-color)', paddingBottom: '8px',
    marginBottom: '12px', textTransform: 'uppercase',
};

export default function CriteriaTreeSidebar({ id, base, selected, target = 'criteria' }) {
    const [tree, setTree] = useState([]);
    const [open, setOpen] = useState({});

    useEffect(() => {
        axios.get(`/api/audit/bundles/${id}/criteria`)
            .then((res) => {
                const list = res.data?.result?.criteria ?? [];
                setTree(list);
                // Buka semua ancestor dari item terpilih (DFS)
                const init = {};
                const contains = (node) => {
                    if (node.id === selected) return true;
                    return (node.children ?? node.sub_criteria ?? []).some(contains);
                };
                list.forEach((c) => {
                    if (contains({ ...c, children: c.sub_criteria })) init[c.id] = true;
                    (c.sub_criteria ?? []).forEach((s) => {
                        if (contains(s)) init[s.id] = true;
                    });
                });
                setOpen(init);
            })
            .catch(() => {});
    }, [id, selected]);

    const toggle = (key) => setOpen((p) => ({ ...p, [key]: !p[key] }));
    const href = (subId) => `${base}/detail/${id}/${target === 'method' ? 'method' : 'criteria'}/${subId}`;

    const linkStyle = (active) => ({
        display: 'flex', alignItems: 'center', justifyContent: 'space-between',
        padding: '8px 12px', borderRadius: '6px', fontSize: '12px',
        textDecoration: 'none', color: active ? '#fff' : 'var(--text-primary)',
        backgroundColor: active ? 'var(--primary)' : 'transparent', fontWeight: active ? 700 : 400,
    });
    const toggleStyle = {
        display: 'flex', alignItems: 'center', justifyContent: 'space-between',
        width: '100%', padding: '8px 12px', borderRadius: '6px', fontSize: '12px',
        background: 'transparent', border: 'none', cursor: 'pointer',
        color: 'var(--text-primary)', textAlign: 'left',
    };

    // Node dengan anak bersifat agregat — hanya leaf (tanpa anak)
    // yang bisa dibuka form-nya (guard API menolak intermediate).
    const renderNode = (node, depth = 0) => {
        const kids = node.children ?? node.sub_criteria ?? [];
        if (kids.length === 0) {
            const active = node.id === selected;
            return (
                <li key={node.id}>
                    <a href={href(node.id)} aria-current={active ? 'page' : undefined} style={linkStyle(active)}>
                        <span>{node.title}</span>
                    </a>
                </li>
            );
        }
        return (
            <li key={node.id} style={{ marginBottom: '4px' }}>
                <button
                    type="button"
                    aria-expanded={!!open[node.id]}
                    onClick={() => toggle(node.id)}
                    style={toggleStyle}
                >
                    <span>{node.title}</span>
                    {open[node.id] ? <ChevronUp size={12} /> : <ChevronDown size={12} />}
                </button>
                {open[node.id] && (
                    <ul style={{ listStyle: 'none', margin: '4px 0 0', paddingLeft: '20px' }}>
                        {kids.map((k) => renderNode(k, depth + 1))}
                    </ul>
                )}
            </li>
        );
    };

    return (
        <div style={card}>
            <h4 style={sectionTitle}>Navigasi Kriteria</h4>
            <ul style={{ listStyle: 'none', margin: 0, padding: 0 }}>
                {tree.map((c) => (
                    <li key={c.id} style={{ marginBottom: '4px' }}>
                        <button
                            type="button"
                            aria-expanded={!!open[c.id]}
                            onClick={() => toggle(c.id)}
                            style={toggleStyle}
                        >
                            <span>{c.title}</span>
                            {open[c.id] ? <ChevronUp size={12} /> : <ChevronDown size={12} />}
                        </button>
                        {open[c.id] && (
                            <ul style={{ listStyle: 'none', margin: '4px 0 0', paddingLeft: '20px' }}>
                                {(c.sub_criteria ?? []).map((s) => renderNode(s, 1))}
                            </ul>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}

import React from 'react';
import { Calendar, LayoutGrid, BarChart3 } from 'lucide-react';

export default function ViewModeSwitcher({ viewMode, onChangeViewMode }) {
    const modes = [
        {
            key: 'monthlyFocus',
            label: 'Fokus Bulanan & K3',
            icon: BarChart3,
            color: '#1d4ed8',
        },
        {
            key: 'fullYear',
            label: 'Timeline 365 Hari',
            icon: Calendar,
            color: '#059669',
        },
        {
            key: 'annualSummary',
            label: 'Rekap 12 Bulan',
            icon: LayoutGrid,
            color: '#475569',
        },
    ];

    return (
        <div style={{
            display: 'inline-flex',
            alignItems: 'center',
            backgroundColor: '#f1f5f9',
            padding: '3px',
            borderRadius: '8px',
            border: '1px solid #e2e8f0',
        }}>
            {modes.map((m) => {
                const isActive = viewMode === m.key;
                const Icon = m.icon;

                return (
                    <button
                        type="button"
                        key={m.key}
                        onClick={() => onChangeViewMode(m.key)}
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            padding: '6px 12px',
                            borderRadius: '6px',
                            fontSize: '11px',
                            fontWeight: 700,
                            border: 'none',
                            cursor: 'pointer',
                            backgroundColor: isActive ? '#fff' : 'transparent',
                            color: isActive ? '#0f172a' : '#64748b',
                            boxShadow: isActive ? '0 1px 3px rgba(0,0,0,0.1)' : 'none',
                            transition: 'all 0.15s ease',
                        }}
                    >
                        <Icon size={14} style={{ color: isActive ? m.color : '#94a3b8' }} />
                        <span>{m.label}</span>
                    </button>
                );
            })}
        </div>
    );
}

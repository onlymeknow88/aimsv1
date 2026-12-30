import React from 'react';
import SummernoteEditor from '@/Components/SummernoteEditor';

// Padanan x-inputs.texteditor-custom(-audit) + texteditor-disabled blade:
// rich-text saat editable, HTML statis saat disabled/locked.
export default function RichText({ value, onChange, placeholder, disabled = false }) {
    if (disabled) {
        return (
            <div
                className="rich-html"
                style={{
                    width: '100%', padding: '8px 12px', border: '1px solid var(--border-color)',
                    borderRadius: '6px', fontSize: '12px', backgroundColor: '#f8fafc',
                    minHeight: '60px', color: 'var(--text-secondary)',
                }}
                dangerouslySetInnerHTML={{ __html: value || '-' }}
            />
        );
    }
    return <SummernoteEditor value={value ?? ''} onChange={onChange} placeholder={placeholder} />;
}

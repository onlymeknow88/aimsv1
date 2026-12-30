import React, { useCallback, useRef, useState } from 'react';

import { Upload } from 'lucide-react';

export default function FileDropzone({ onFileDrop, accept = '.pdf,.docx,.xlsx,.png,.jpg', hasError = false }) {
    const [dragging, setDragging] = useState(false);
    const dragCount = useRef(0);
    const handleDragEnter = (e) => { e.preventDefault(); dragCount.current += 1; setDragging(true); };
    const handleDragLeave = (e) => { e.preventDefault(); dragCount.current -= 1; if (dragCount.current <= 0) { dragCount.current = 0; setDragging(false); } };
    const handleDragOver = (e) => { e.preventDefault(); };
    const handleDrop = useCallback((e) => {
        e.preventDefault();
        dragCount.current = 0;
        setDragging(false);
        const files = Array.from(e.dataTransfer.files);
        if (files.length) onFileDrop(files);
    }, [onFileDrop]);
    const handleChange = (e) => {
        const files = Array.from(e.target.files);
        if (files.length) onFileDrop(files);
        e.target.value = '';
    };

    return (
        <label
            onDragEnter={handleDragEnter}
            onDragLeave={handleDragLeave}
            onDragOver={handleDragOver}
            onDrop={handleDrop}
            style={{
                display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center',
                border: `2px dashed ${hasError ? '#ef4444' : (dragging ? 'var(--primary)' : 'var(--border-color)')}`,
                borderRadius: '8px',
                padding: '24px', cursor: 'pointer',
                backgroundColor: hasError ? 'rgba(239, 68, 68, 0.04)' : (dragging ? 'rgba(21, 59, 115, 0.06)' : '#fafbfc'), gap: '8px',
                transition: 'background-color 0.15s ease, border-color 0.15s ease',
            }}
        >
            <Upload size={24} style={{ color: dragging ? 'var(--primary)' : 'var(--text-muted)' }} />
            <span style={{ fontSize: '11px', fontWeight: 600, color: 'var(--text-secondary)' }}>
                {dragging ? 'Lepaskan berkas di sini' : (<>Drag & drop berkas atau <span style={{ color: 'var(--primary)', textDecoration: 'underline' }}>pilih dari perangkat</span></>)}
            </span>
            <span style={{ fontSize: '10px', color: 'var(--text-muted)' }}>{accept}</span>
            <input type="file" hidden multiple accept={accept} onChange={handleChange} />
        </label>
    );
}

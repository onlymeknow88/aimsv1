import React, { useEffect, useRef, useState } from 'react';

export default function SummernoteEditor({ value, onChange, placeholder = 'Tulis deskripsi...' }) {
    const textareaRef = useRef(null);
    const lastEmittedRef = useRef(value ?? '');
    const valueRef = useRef(value ?? '');
    valueRef.current = value ?? '';
    const onChangeRef = useRef(onChange);
    onChangeRef.current = onChange;
    const placeholderRef = useRef(placeholder);
    const initDoneRef = useRef(false);
    const [editorReady, setEditorReady] = useState(false);

    useEffect(() => {
        let isMounted = true;

        const loadScript = (src, id) => {
            return new Promise((resolve, reject) => {
                if (document.getElementById(id)) {
                    return resolve();
                }
                const script = document.createElement('script');
                script.id = id;
                script.src = src;
                script.async = true;
                script.onload = () => resolve();
                script.onerror = (e) => reject(e);
                document.head.appendChild(script);
            });
        };

        const loadCss = (href, id) => {
            if (!document.getElementById(id)) {
                const link = document.createElement('link');
                link.id = id;
                link.rel = 'stylesheet';
                link.href = href;
                document.head.appendChild(link);
            }
        };

        const loadDependencies = async () => {
            try {
                // 1. Load jQuery
                if (!window.jQuery) {
                    await loadScript('https://code.jquery.com/jquery-3.6.0.min.js', 'jquery-script');
                }

                // 2. Load Summernote CSS
                loadCss('https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css', 'summernote-css');

                // 3. Load Summernote JS
                if (!window.jQuery?.fn?.summernote) {
                    await loadScript('https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js', 'summernote-js');
                    window.summernoteLoaded = true;
                }

                if (!isMounted) return;

                // 4. Initialize Summernote
                if (window.jQuery && textareaRef.current) {
                    const $el = window.jQuery(textareaRef.current);
                    if (initDoneRef.current || $el.next('.note-editor').length) {
                        setEditorReady(true);
                        return;
                    }
                    initDoneRef.current = true;
                    $el.summernote({
                        placeholder: placeholderRef.current,
                        tabsize: 2,
                        height: 180,
                        toolbar: [
                            ['style', ['style']],
                            ['font', ['bold', 'underline', 'clear']],
                            ['color', ['color']],
                            ['para', ['ul', 'ol', 'paragraph']],
                            ['table', ['table']],
                            ['insert', ['link']],
                            ['view', ['codeview']]
                        ],
                        callbacks: {
                            onChange: (contents) => {
                                lastEmittedRef.current = contents;
                                if (onChangeRef.current) {
                                    onChangeRef.current(contents);
                                }
                            }
                        }
                    });

                    // Set initial value
                    const initial = valueRef.current;
                    if (initial) {
                        lastEmittedRef.current = initial;
                        $el.summernote('code', initial);
                    }

                    setEditorReady(true);
                }
            } catch (err) {
                console.warn('Summernote dependencies failed to load, falling back to standard textarea:', err);
                if (isMounted) {
                    setEditorReady(false);
                }
            }
        };

        loadDependencies();

        return () => {
            isMounted = false;
            initDoneRef.current = false;
            if (window.jQuery && textareaRef.current) {
                try {
                    window.jQuery(textareaRef.current).summernote('destroy');
                } catch (e) {
                    // Ignore destroy error
                }
            }
        };
    }, []);

    // Sync state changes from outside if modified.
    // Jangan timpa isi saat user sedang mengetik (fokus di dalam editor),
    // kalau tidak kursor loncat / ketikan terasa ke-reset.
    useEffect(() => {
        if (!window.jQuery || !textareaRef.current || !initDoneRef.current) return;
        const next = value ?? '';
        // Abaikan echo dari ketikan sendiri
        if (next === lastEmittedRef.current) return;
        const $el = window.jQuery(textareaRef.current);
        try {
            if (!$el.next('.note-editor').length) return;
            const editable = $el.next('.note-editor').find('.note-editable')[0];
            if (editable && editable.contains(document.activeElement)) return;
            const current = $el.summernote('code');
            if (current !== next) {
                $el.summernote('code', next);
            }
        } catch (e) {
            // Ignore sync error
        }
    }, [value]);

    return (
        <div className="summernote-wrapper" style={{ width: '100%' }}>
            <textarea
                ref={textareaRef}
                value={value ?? ''}
                onChange={(e) => {
                    if (!initDoneRef.current && onChange) {
                        onChange(e.target.value);
                    }
                }}
                placeholder={placeholder}
                style={{
                    display: editorReady ? 'none' : 'block',
                    width: '100%',
                    minHeight: '180px',
                    padding: '10px 12px',
                    border: '1px solid #e2e8f0',
                    borderRadius: '8px',
                    fontSize: '13px',
                    color: '#0f172a',
                    backgroundColor: '#fff',
                    outline: 'none',
                    boxSizing: 'border-box'
                }}
            />
            <style>{`
                .note-editor.note-frame {
                    border: 1px solid #e2e8f0 !important;
                    border-radius: 8px !important;
                    overflow: hidden;
                    font-family: inherit;
                    background-color: #fff;
                }
                .note-toolbar {
                    background-color: #f8fafc !important;
                    border-bottom: 1px solid #e2e8f0 !important;
                }
                .note-editable {
                    font-size: 13px !important;
                    color: #0f172a !important;
                    min-height: 180px;
                }
                .note-editable ul {
                    list-style: disc !important;
                    padding-left: 24px !important;
                    margin: 4px 0 !important;
                }
                .note-editable ol {
                    list-style: decimal !important;
                    padding-left: 24px !important;
                    margin: 4px 0 !important;
                }
            `}</style>
        </div>
    );
}

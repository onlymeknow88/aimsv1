import React, { useState, useRef, useEffect, useMemo } from 'react';
import { ChevronDown, Search, X } from 'lucide-react';

export default function SearchableSelect({ options = [], value, onChange, placeholder = 'Pilih opsi...', isMulti = false, hasError = false }) {
    const [isOpen, setIsOpen] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const [activeIndex, setActiveIndex] = useState(0);
    const containerRef = useRef(null);
    const searchInputRef = useRef(null);
    const listRef = useRef(null);

    // Close dropdown on click outside
    useEffect(() => {
        const handleClickOutside = (event) => {
            if (containerRef.current && !containerRef.current.contains(event.target)) {
                setIsOpen(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    // Auto-focus input when opened & reset active index
    useEffect(() => {
        if (isOpen) {
            setActiveIndex(0);
            const timer = setTimeout(() => {
                searchInputRef.current?.focus();
            }, 50);
            return () => clearTimeout(timer);
        } else {
            setSearchQuery('');
            setActiveIndex(0);
        }
    }, [isOpen]);

    const filteredOptions = useMemo(() => {
        const q = searchQuery.trim().toLowerCase();
        if (!q) return options;
        return options.filter(opt =>
            opt.name?.toLowerCase().includes(q) ||
            opt.email?.toLowerCase().includes(q) ||
            opt.employee_name?.toLowerCase().includes(q) ||
            opt.department?.toLowerCase().includes(q) ||
            opt.company?.toLowerCase().includes(q) ||
            opt.code?.toLowerCase().includes(q) ||
            opt.document_code?.toLowerCase().includes(q)
        );
    }, [options, searchQuery]);

    const handleSelect = (opt) => {
        if (!opt || opt.disabled || opt.is_active === false || opt.is_active === 0) return;
        if (isMulti) {
            const currentValues = Array.isArray(value) ? value : [];
            const optIdStr = String(opt.id).trim().toLowerCase();
            const exists = currentValues.some(id => String(id).trim().toLowerCase() === optIdStr);
            if (exists) {
                onChange(currentValues.filter(id => String(id).trim().toLowerCase() !== optIdStr));
            } else {
                onChange([...currentValues, opt.id]);
            }
            setSearchQuery('');
            setActiveIndex(0);
        } else {
            onChange(opt.id);
            setIsOpen(false);
            setSearchQuery('');
            setActiveIndex(0);
        }
    };

    const handleKeyDown = (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (filteredOptions.length > 0) {
                const target = filteredOptions[activeIndex >= 0 && activeIndex < filteredOptions.length ? activeIndex : 0];
                if (target) {
                    handleSelect(target);
                }
            }
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActiveIndex(prev => {
                const next = Math.min(prev + 1, Math.max(0, filteredOptions.length - 1));
                const itemEl = listRef.current?.children[next];
                itemEl?.scrollIntoView({ block: 'nearest' });
                return next;
            });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActiveIndex(prev => {
                const next = Math.max(prev - 1, 0);
                const itemEl = listRef.current?.children[next];
                itemEl?.scrollIntoView({ block: 'nearest' });
                return next;
            });
        } else if (e.key === 'Escape') {
            e.preventDefault();
            setIsOpen(false);
        }
    };

    const isSelected = (optId) => {
        const optIdStr = String(optId).trim().toLowerCase();
        if (isMulti) {
            return Array.isArray(value) && value.some(v => String(v).trim().toLowerCase() === optIdStr);
        }
        if (!value && value !== 0) return false;
        return String(value).trim().toLowerCase() === optIdStr;
    };

    const getDisplayLabel = () => {
        if (isMulti) {
            const currentValues = Array.isArray(value) ? value : [];
            if (currentValues.length === 0) return placeholder;
            if (currentValues.length === 1) {
                const selected = options.find(opt => String(opt.id).trim().toLowerCase() === String(currentValues[0]).trim().toLowerCase());
                if (selected) {
                    return selected.name?.includes('(') ? selected.name : `${selected.name}${selected.email ? ` (${selected.email})` : ''}`;
                }
            }
            return `${currentValues.length} Orang Terpilih`;
        }
        if (!value && value !== 0) return placeholder;
        const valStr = String(value).trim().toLowerCase();
        const selected = options.find(opt => opt.id !== '' && opt.id !== null && opt.id !== undefined && String(opt.id).trim().toLowerCase() === valStr);
        return selected ? selected.name : placeholder;
    };

    return (
        <div ref={containerRef} style={{ position: 'relative', width: '100%' }}>
            {/* Display value box */}
            <div 
                onClick={() => setIsOpen(!isOpen)}
                style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    padding: '8px 12px',
                    border: hasError ? '1.5px solid #ef4444' : '1px solid var(--border-color)',
                    borderRadius: '6px',
                    fontSize: '11px',
                    backgroundColor: '#fff',
                    cursor: 'pointer',
                    userSelect: 'none',
                    minHeight: '32px'
                }}
            >
                <span style={{ 
                    color: (isMulti ? (Array.isArray(value) && value.length > 0) : value) ? 'var(--text-primary)' : 'var(--text-muted)', 
                    fontWeight: (isMulti ? (Array.isArray(value) && value.length > 0) : value) ? 600 : 400,
                    overflow: 'hidden',
                    textOverflow: 'ellipsis',
                    whiteSpace: 'nowrap',
                    marginRight: '8px'
                }}>
                    {getDisplayLabel()}
                </span>
                <ChevronDown size={14} style={{ color: 'var(--text-secondary)', transform: isOpen ? 'rotate(180deg)' : 'none', transition: 'transform 0.2s' }} />
            </div>

            {/* Dropdown panel */}
            {isOpen && (
                <div style={{
                    position: 'absolute',
                    top: 'calc(100% + 4px)',
                    left: 0,
                    width: '100%',
                    backgroundColor: '#fff',
                    border: '1px solid var(--border-color)',
                    borderRadius: '8px',
                    boxShadow: 'var(--shadow-md)',
                    zIndex: 200,
                    padding: '8px',
                    boxSizing: 'border-box'
                }}>
                    {/* Search Input inside dropdown */}
                    <div style={{ position: 'relative', marginBottom: '8px' }}>
                        <Search size={12} style={{ position: 'absolute', left: '8px', top: '9px', color: 'var(--text-muted)' }} />
                        <input
                            ref={searchInputRef}
                            type="text"
                            value={searchQuery}
                            onChange={e => {
                                setSearchQuery(e.target.value);
                                setActiveIndex(0);
                            }}
                            onKeyDown={handleKeyDown}
                            placeholder="Cari (ketik & tekan Enter)..."
                            style={{
                                width: '100%',
                                padding: '6px 8px 6px 26px',
                                border: '1px solid var(--border-color)',
                                borderRadius: '4px',
                                fontSize: '10.5px',
                                outline: 'none',
                                boxSizing: 'border-box'
                            }}
                        />
                        {searchQuery && (
                            <X 
                                size={12} 
                                onClick={() => {
                                    setSearchQuery('');
                                    setActiveIndex(0);
                                }}
                                style={{ position: 'absolute', right: '8px', top: '9px', color: 'var(--text-muted)', cursor: 'pointer' }} 
                            />
                        )}
                    </div>

                    {/* Options list container */}
                    <div ref={listRef} style={{ maxHeight: '200px', overflowY: 'auto' }}>
                        {filteredOptions.length > 0 ? (
                            filteredOptions.map((opt, idx) => {
                                const selected = isSelected(opt.id);
                                const isDisabled = opt.disabled === true || opt.is_active === false || opt.is_active === 0;
                                const isCurrentActive = !isDisabled && idx === activeIndex;
                                return (
                                    <div
                                        key={opt.id || idx}
                                        onClick={() => !isDisabled && handleSelect(opt)}
                                        aria-disabled={isDisabled}
                                        style={{
                                            padding: '8px 10px',
                                            borderRadius: '4px',
                                            fontSize: '11px',
                                            color: isDisabled ? '#94a3b8' : 'var(--text-primary)',
                                            cursor: isDisabled ? 'not-allowed' : 'pointer',
                                            opacity: isDisabled ? 0.65 : 1,
                                            backgroundColor: isDisabled
                                                ? '#f8fafc'
                                                : (selected
                                                    ? 'rgba(21, 59, 115, 0.08)'
                                                    : (isCurrentActive ? 'rgba(21, 59, 115, 0.04)' : 'transparent')),
                                            fontWeight: selected ? 700 : (isCurrentActive ? 600 : 400),
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'space-between'
                                        }}
                                        onMouseEnter={() => { if (!isDisabled) setActiveIndex(idx); }}
                                    >
                                        <span style={{ overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', paddingRight: '8px' }}>
                                            {opt.name?.includes('(') ? opt.name : `${opt.name}${opt.email ? ` (${opt.email})` : ''}`}
                                        </span>
                                        {!isDisabled && isMulti && selected && (
                                            <span style={{ color: 'var(--primary)', fontSize: '10px', fontWeight: 800, flexShrink: 0 }}>✓</span>
                                        )}
                                    </div>
                                );
                            })
                        ) : (
                            <div style={{ padding: '12px', textAlign: 'center', color: 'var(--text-muted)', fontSize: '10.5px' }}>
                                Opsi tidak ditemukan
                            </div>
                        )}
                    </div>
                </div>
            )}

            {/* Selected badges display for Multi-Select */}
            {isMulti && Array.isArray(value) && value.length > 0 && (
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px', marginTop: '8px' }}>
                    {value.map(id => {
                        // Fallback: nilai tersimpan (mis. email eksternal dari revisi)
                        // yang tidak ada di options tetap ditampilkan sebagai badge
                        const opt = options.find(o => String(o.id).trim().toLowerCase() === String(id).trim().toLowerCase()) || { id, name: id };
                        return (
                            <span key={id} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', backgroundColor: 'rgba(21, 59, 115, 0.06)', border: '1px solid rgba(21, 59, 115, 0.2)', borderRadius: '100px', padding: '3px 10px', fontSize: '10px', fontWeight: 600, color: 'var(--primary)' }}>
                                {opt.name}
                                <X size={10} style={{ cursor: 'pointer' }} onClick={() => handleSelect(opt)} />
                            </span>
                        );
                    })}
                </div>
            )}
        </div>
    );
}

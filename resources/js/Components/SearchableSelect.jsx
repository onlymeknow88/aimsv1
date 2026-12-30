import { ChevronDown, Search, X } from 'lucide-react';
import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { DebouncedInput } from '@/lib/utils';

export default function SearchableSelect({
    options = [],
    value,
    onChange,
    placeholder = 'Pilih opsi...',
    isMulti = false,
    portal = false,
    selectedUnit = 'Orang',
    style = {},
    triggerStyle = {},
    disabled = false,
    autoSelectOnSearch = false,
    compact = false,
    showBadges = true,
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const [activeIndex, setActiveIndex] = useState(0);
    const [coords, setCoords] = useState({ top: 0, left: 0, width: 0 });
    const containerRef = useRef(null);
    const searchInputRef = useRef(null);
    const uniqueIdRef = useRef(`portal-${Math.random().toString(36).substr(2, 9)}`);

    useEffect(() => {
        if (disabled) setIsOpen(false);
    }, [disabled]);

    const isSelected = (optId) => {
        if (isMulti) {
            return Array.isArray(value) && value.some(id => String(id).toLowerCase() === String(optId).toLowerCase());
        }
        if (!value && (optId === '' || optId === null || optId === undefined)) return true;
        if (!value || optId === '' || optId === null || optId === undefined) return false;
        return String(value).toLowerCase() === String(optId).toLowerCase();
    };

    const filteredOptions = useMemo(() => {
        const q = searchQuery.trim().toLowerCase();
        if (!q) return options;
        return options.filter(opt =>
            opt.name?.toLowerCase().includes(q) ||
            opt.email?.toLowerCase().includes(q)
        );
    }, [options, searchQuery]);

    // Close dropdown on click outside & focus search when open
    useEffect(() => {
        if (isOpen) {
            const selIdx = filteredOptions.findIndex(opt => isSelected(opt.id));
            setActiveIndex(selIdx >= 0 ? selIdx : 0);
            const timer = setTimeout(() => {
                searchInputRef.current?.focus();
            }, 50);
            return () => clearTimeout(timer);
        } else {
            setSearchQuery('');
            setActiveIndex(0);
        }
    }, [isOpen]);

    useEffect(() => {
        const handleClickOutside = (event) => {
            const portalEl = document.getElementById(uniqueIdRef.current);
            if (
                containerRef.current && 
                !containerRef.current.contains(event.target) &&
                (!portalEl || !portalEl.contains(event.target))
            ) {
                setIsOpen(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    // Update coordinates when dropdown is open and portal is true
    useEffect(() => {
        if (isOpen && portal && containerRef.current) {
            const updateCoords = () => {
                if (!containerRef.current) return;
                const rect = containerRef.current.getBoundingClientRect();
                const dropdownWidth = Math.max(rect.width, 220);
                const maxLeft = Math.max(8, window.scrollX + window.innerWidth - dropdownWidth - 12);
                const left = Math.min(rect.left + window.scrollX, maxLeft);
                setCoords({
                    top: rect.bottom + window.scrollY + 4,
                    left: Math.max(8, left),
                    width: dropdownWidth,
                });
            };
            updateCoords();
            window.addEventListener('resize', updateCoords);
            window.addEventListener('scroll', updateCoords, true);
            return () => {
                window.removeEventListener('resize', updateCoords);
                window.removeEventListener('scroll', updateCoords, true);
            };
        }
    }, [isOpen, portal]);

    const handleSelect = useCallback((opt) => {
        if (!opt) return;
        if (isMulti) {
            if (opt.id === '' || opt.id === null || opt.id === undefined) {
                onChange([]);
                return;
            }
            const currentValues = Array.isArray(value) ? value : [];
            const exists = currentValues.some(id => String(id) === String(opt.id));
            if (exists) {
                onChange(currentValues.filter(id => String(id) !== String(opt.id)));
            } else {
                onChange([...currentValues, opt.id]);
            }
        } else {
            onChange(opt.id);
            setIsOpen(false);
            setSearchQuery('');
        }
    }, [isMulti, value, onChange]);

    // Otomatis memilih opsi saat pencarian jika autoSelectOnSearch aktif
    useEffect(() => {
        if (!isOpen || !autoSelectOnSearch || isMulti) return;
        const q = searchQuery.trim().toLowerCase();
        if (!q) return;

        // 1. Exact match terhadap label name
        const exact = filteredOptions.find(opt => opt.name?.toLowerCase().trim() === q);
        if (exact) {
            handleSelect(exact);
            return;
        }

        // 2. Hanya ada 1 opsi non-placeholder tersisa
        const actionable = filteredOptions.filter(opt => opt.id !== '' && opt.id !== null && opt.id !== undefined);
        if (actionable.length === 1) {
            handleSelect(actionable[0]);
            return;
        }

        // 3. Hanya 1 opsi total tersisa (misal pencocokan 'Semua...')
        if (filteredOptions.length === 1) {
            handleSelect(filteredOptions[0]);
        }
    }, [searchQuery, isOpen, autoSelectOnSearch, isMulti, filteredOptions, handleSelect]);

    const handleKeyDown = (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const currentTyped = (e.target?.value || searchQuery).trim().toLowerCase();
            const matches = options.filter(opt =>
                opt.name?.toLowerCase().includes(currentTyped) ||
                opt.email?.toLowerCase().includes(currentTyped)
            );
            const target = matches.find(opt => opt.name?.toLowerCase().trim() === currentTyped)
                || matches[activeIndex >= 0 && activeIndex < matches.length ? activeIndex : 0];
            if (target) {
                handleSelect(target);
            }
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActiveIndex(prev => Math.min(prev + 1, Math.max(0, filteredOptions.length - 1)));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActiveIndex(prev => Math.max(prev - 1, 0));
        } else if (e.key === 'Escape') {
            e.preventDefault();
            setIsOpen(false);
        }
    };

    const getDisplayLabel = () => {
        if (isMulti) {
            const currentValues = Array.isArray(value) ? value : [];
            if (currentValues.length === 0) return placeholder;
            if (currentValues.length === 1) {
                const selected = options.find(opt => String(opt.id).toLowerCase() === String(currentValues[0]).toLowerCase());
                if (selected) return selected.name;
            }
            return `${currentValues.length} ${selectedUnit} Terpilih`;
        }
        if (!value) return placeholder;
        const selected = options.find(opt => opt.id !== '' && opt.id !== undefined && String(opt.id).toLowerCase() === String(value).toLowerCase());
        return selected ? selected.name : placeholder;
    };

    return (
        <div ref={containerRef} style={{ position: 'relative', width: '100%', minWidth: 0, ...style }}>
            {/* Display value box */}
            <div
                onClick={() => {
                    if (disabled) return;
                    setIsOpen(!isOpen);
                }}
                title={typeof getDisplayLabel() === 'string' && getDisplayLabel() !== placeholder ? getDisplayLabel() : undefined}
                style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    gap: compact ? '4px' : '8px',
                    padding: compact ? '4px 8px' : '9px 12px',
                    border: '1px solid var(--border-color, #e2e8f0)',
                    borderRadius: compact ? '4px' : '6px',
                    fontSize: '11px',
                    backgroundColor: disabled ? '#f8fafc' : 'var(--card-bg, #ffffff)',
                    cursor: disabled ? 'not-allowed' : 'pointer',
                    opacity: disabled ? 0.7 : 1,
                    userSelect: 'none',
                    minHeight: compact ? '28px' : '42px',
                    boxSizing: 'border-box',
                    width: '100%',
                    minWidth: 0,
                    ...triggerStyle,
                }}
            >
                <span style={{
                    flex: 1,
                    minWidth: 0,
                    color: (isMulti ? (Array.isArray(value) && value.length > 0) : value) ? 'var(--text-primary)' : 'var(--text-muted)',
                    fontWeight: (isMulti ? (Array.isArray(value) && value.length > 0) : value) ? 600 : 400,
                    overflow: 'hidden',
                    textOverflow: 'ellipsis',
                    whiteSpace: 'nowrap',
                }}>
                    {getDisplayLabel()}
                </span>
                <div style={{ display: 'flex', alignItems: 'center', gap: '4px', flexShrink: 0 }}>
                    {((isMulti ? (Array.isArray(value) && value.length > 0) : value)) && !disabled && (
                        <X
                            size={compact ? 12 : 13}
                            style={{ color: 'var(--text-secondary)', cursor: 'pointer' }}
                            onClick={(e) => {
                                e.stopPropagation();
                                onChange(isMulti ? [] : '');
                            }}
                            title="Hapus filter"
                        />
                    )}
                    <ChevronDown size={compact ? 12 : 14} style={{ color: 'var(--text-secondary)', transform: isOpen ? 'rotate(180deg)' : 'none', transition: 'transform 0.2s', flexShrink: 0 }} />
                </div>
            </div>

            {/* Dropdown panel */}
            {isOpen && (() => {
                const dropdownEl = (
                    <div 
                        id={uniqueIdRef.current}
                        className={portal ? 'searchable-select-portal-dropdown' : ''}
                        style={{
                            position: 'absolute',
                            top: portal ? `${coords.top}px` : 'calc(100% + 4px)',
                            left: portal ? `${coords.left}px` : 0,
                            width: portal ? `${coords.width}px` : '100%',
                            minWidth: '220px',
                            backgroundColor: 'var(--card-bg, #ffffff)',
                            border: '1px solid var(--border-color, #e2e8f0)',
                            borderRadius: '8px',
                            boxShadow: 'var(--shadow-md, 0 4px 6px -1px rgba(0, 0, 0, 0.1))',
                            zIndex: portal ? 99999 : 200,
                            padding: '9px',
                            boxSizing: 'border-box'
                        }}
                    >
                        {/* Search Input inside dropdown */}
                        <div style={{ position: 'relative', marginBottom: '8px' }}>
                            <Search size={12} style={{ position: 'absolute', left: '8px', top: '9px', color: 'var(--text-muted)' }} />
                            <DebouncedInput
                                ref={searchInputRef}
                                autoFocus={true}
                                type="text"
                                value={searchQuery}
                                onChange={val => {
                                    setSearchQuery(val);
                                    setActiveIndex(0);
                                }}
                                onKeyDown={handleKeyDown}
                                debounce={200}
                                placeholder="Cari..."
                                style={{
                                    width: '100%',
                                    padding: '6px 8px 6px 26px',
                                    border: '1px solid var(--border-color, #e2e8f0)',
                                    borderRadius: '4px',
                                    fontSize: '12px',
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

                        {/* Multi-Select quick actions */}
                        {isMulti && (
                            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '2px 4px 6px 4px', borderBottom: '1px solid var(--border-color, #f1f5f9)', marginBottom: '6px', fontSize: '11px' }}>
                                <button
                                    type="button"
                                    onClick={(e) => {
                                        e.stopPropagation();
                                        const allActionableIds = filteredOptions
                                            .map(o => o.id)
                                            .filter(id => id !== '' && id !== null && id !== undefined);
                                        const currentValues = Array.isArray(value) ? value : [];
                                        const merged = Array.from(new Set([...currentValues, ...allActionableIds]));
                                        onChange(merged);
                                    }}
                                    style={{ border: 'none', background: 'none', color: 'var(--primary, #153B73)', cursor: 'pointer', fontWeight: 600, padding: 0 }}
                                >
                                    Pilih Semua
                                </button>
                                {Array.isArray(value) && value.length > 0 && (
                                    <button
                                        type="button"
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            onChange([]);
                                        }}
                                        style={{ border: 'none', background: 'none', color: '#ef4444', cursor: 'pointer', fontWeight: 600, padding: 0 }}
                                    >
                                        Reset ({value.length})
                                    </button>
                                )}
                            </div>
                        )}

                        {/* Options list container */}
                        <div style={{ maxHeight: '180px', overflowY: 'auto' }}>
                            {filteredOptions.length > 0 ? (
                                filteredOptions.map((opt, idx) => {
                                    const selected = isSelected(opt.id);
                                    const highlighted = idx === activeIndex;
                                    return (
                                        <div
                                            key={opt.id ?? idx}
                                            onClick={() => handleSelect(opt)}
                                            onMouseEnter={() => setActiveIndex(idx)}
                                            title={opt.name}
                                            style={{
                                                padding: '7px 10px',
                                                borderRadius: '4px',
                                                fontSize: '11px',
                                                color: selected ? '#1d4ed8' : 'var(--text-primary, #1e293b)',
                                                cursor: 'pointer',
                                                backgroundColor: selected ? '#eff6ff' : highlighted ? '#f1f5f9' : 'transparent',
                                                fontWeight: selected ? 700 : 400,
                                                display: 'flex',
                                                alignItems: 'center',
                                                justifyContent: 'space-between',
                                                gap: '8px',
                                                minWidth: 0,
                                            }}
                                            onMouseLeave={e => {
                                                if (!selected && !highlighted) {
                                                    e.currentTarget.style.backgroundColor = 'transparent';
                                                }
                                            }}
                                        >
                                            <span style={{
                                                flex: 1,
                                                minWidth: 0,
                                                wordBreak: 'break-word',
                                                overflowWrap: 'anywhere',
                                                lineHeight: 1.4,
                                            }}>
                                                {opt.name} {opt.email ? `(${opt.email})` : ''}
                                            </span>
                                            {selected && (
                                                <span style={{ color: '#2563eb', fontSize: '12px', fontWeight: 800, flexShrink: 0 }}>✓</span>
                                            )}
                                        </div>
                                    );
                                })
                            ) : (
                                <div style={{ padding: '12px', textAlign: 'center', color: 'var(--text-muted)', fontSize: '12px' }}>
                                    Opsi tidak ditemukan
                                </div>
                            )}
                        </div>
                    </div>
                );

                if (portal) {
                    return createPortal(dropdownEl, document.body);
                }
                return dropdownEl;
            })()}

            {/* Selected badges display for Multi-Select */}
            {showBadges && isMulti && Array.isArray(value) && value.length > 0 && (
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px', marginTop: '8px' }}>
                    {value.map(id => {
                        const opt = options.find(o => String(o.id) === String(id));
                        if (!opt) return null;
                        return (
                            <span key={id} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', backgroundColor: 'rgba(21, 59, 115, 0.06)', border: '1px solid rgba(21, 59, 115, 0.2)', borderRadius: '100px', padding: '3px 10px', fontSize: '13px', fontWeight: 600, color: 'var(--primary)' }}>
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

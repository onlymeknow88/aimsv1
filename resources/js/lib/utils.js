import React, { useState, useEffect, useRef } from "react";
import { clsx } from "clsx";
import { twMerge } from "tailwind-merge"

export function cn(...inputs) {
  return twMerge(clsx(inputs));
}

export const DebouncedInput = React.forwardRef(function DebouncedInput({
    value: initialValue,
    onChange,
    debounce = 500,
    ...props
}, ref) {
    const [value, setValue] = useState(initialValue);
    const onChangeRef = useRef(onChange);
    const initialRef = useRef(initialValue);
    const isFirstRun = useRef(true);

    useEffect(() => {
        onChangeRef.current = onChange;
    }, [onChange]);

    useEffect(() => {
        initialRef.current = initialValue;
        setValue(initialValue);
    }, [initialValue]);

    useEffect(() => {
        // Jangan tembak onChange saat mount pertama — ini yang bikin
        // searchQuery / filter ke-reset dan memicu render loop.
        if (isFirstRun.current) {
            isFirstRun.current = false;
            return;
        }
        // Jangan panggil kalau tidak ada perubahan vs prop
        if (value === initialRef.current) return;
        const timeout = setTimeout(() => {
            initialRef.current = value;
            onChangeRef.current(value);
        }, debounce);

        return () => clearTimeout(timeout);
    }, [value, debounce]);

    return React.createElement("input", {
        ref,
        ...props,
        value: value,
        onChange: e => setValue(e.target.value)
    });
});

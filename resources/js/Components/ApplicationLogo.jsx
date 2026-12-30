import React from 'react';

// ponytail: pakai gambar PNG resmi AIMS 192x192. Upgrade ke SVG vector jika ada file .svg resmi.
export default function ApplicationLogo({ className = 'h-10 w-auto', ...props }) {
    return (
        <img
            src="/images/aims/aims-diagram-full-transparent.png"
            alt="AIMS Logo"
            className={className}
            {...props}
        />
    );
}

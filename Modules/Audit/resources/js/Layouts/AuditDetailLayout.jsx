import React from 'react';
import DetailRightSidebar from '../Pages/Bundle/Partials/DetailRightSidebar';

// Layout 2 kolom untuk semua sub-halaman detail audit:
// konten + right sidebar tahapan (ala DocumentSystem), tanpa sidebar modul.
export default function AuditDetailLayout({ category, base, id, activeSeg, children }) {
    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', boxSizing: 'border-box' }}>
            <div style={{ maxWidth: '1280px', margin: '0 auto' }}>
                <div style={{ display: 'flex', gap: '24px', alignItems: 'flex-start', flexWrap: 'wrap' }}>
                    <div style={{ flex: '1 1 600px', minWidth: 0 }}>
                        {children}
                    </div>
                    <aside style={{ flex: '0 0 280px', minWidth: '240px' }}>
                        <DetailRightSidebar
                            category={category}
                            base={base}
                            id={id}
                            activeSeg={activeSeg}
                        />
                    </aside>
                </div>
            </div>
        </div>
    );
}

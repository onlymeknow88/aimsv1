import { AlertCircle } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import { Head, router } from '@inertiajs/react';

import DetailCenter from './Partials/DetailCenter';
import DetailLeftSidebar from './Partials/DetailLeftSidebar';
import DetailRightSidebar from './Partials/DetailRightSidebar';
import useApproval from './Hooks/useApproval';

export default function DirectReview({ id, initialData = null, pjaActionUrl = '', crsActionUrl = '' }) {
    const [data, setData] = useState(initialData);
    const [isMobile, setIsMobile] = useState(false);

    useEffect(() => {
        setData(initialData);
    }, [initialData]);

    useEffect(() => {
        const check = () => setIsMobile(window.innerWidth <= 768);
        check();
        window.addEventListener('resize', check);
        return () => window.removeEventListener('resize', check);
    }, []);

    const reloadDirect = () => router.reload({ only: ['initialData'] });

    const approval = useApproval(id, {
        onSuccess: reloadDirect,
        endpoints: {
            pjaReview: pjaActionUrl,
            crsVerify: crsActionUrl,
        },
    });

    if (!data) {
        return (
            <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px', display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', gap: '12px' }}>
                <Head title="Direct Review Field Leadership" />
                <AlertCircle size={32} style={{ color: 'var(--danger)' }} />
                <p style={{ fontSize: '14px', color: 'var(--text-secondary)', textAlign: 'center', maxWidth: '420px' }}>
                    Field Leadership tidak ditemukan atau tautan sudah kedaluwarsa.
                </p>
            </div>
        );
    }

    const obs = data.observation ?? {};

    const scrollToRisks = () => {
        const el = document.getElementById('section-kondisi-berisiko');
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            el.style.transition = 'box-shadow 0.3s ease, border-color 0.3s ease';
            el.style.borderColor = '#f59e0b';
            el.style.boxShadow = '0 0 0 3px rgba(245, 158, 11, 0.3)';
            setTimeout(() => {
                el.style.borderColor = '';
                el.style.boxShadow = '';
            }, 2500);
        }
    };

    return (
        <div style={{ backgroundColor: 'var(--bg-color)', minHeight: '100vh', padding: '40px 20px' }}>
            <Head title={`Direct Review Field Leadership: ${obs.type ?? ''}`} />

            <div style={{
                display: 'grid',
                gridTemplateColumns: isMobile ? '1fr' : '260px 1fr 280px',
                gap: isMobile ? '16px' : '24px',
                alignItems: 'start',
            }}>
                <aside style={{ order: isMobile ? 2 : 1 }}>
                    <DetailLeftSidebar obs={obs} />
                </aside>

                <main style={{ order: isMobile ? 1 : 2 }}>
                    <DetailCenter
                        obs={obs}
                        members={data.members}
                        positives={data.positives}
                        risks={data.risks}
                        questionPtos={data.question_ptos}
                        canPjaReview={data.can_pja_review}
                        isPja={data.is_pja}
                        isCrs={Boolean(data.is_crs)}
                        canApproval={data.can_approval}
                        onRiskUpdated={reloadDirect}
                    />
                </main>

                <aside style={{ order: isMobile ? 3 : 3 }}>
                    <DetailRightSidebar
                        obs={obs}
                        activities={data.activities}
                        approval={approval}
                        risks={data.risks}
                        canPjaReview={data.can_pja_review}
                        isPja={data.is_pja}
                        isCrs={data.is_crs}
                        canApproval={data.can_approval}
                        isCreator={false}
                        canEdit={false}
                        onScrollToRisks={scrollToRisks}
                    />
                </aside>
            </div>
        </div>
    );
}

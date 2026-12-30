import React from 'react';
import { Bar } from 'react-chartjs-2';
import DashboardCard from './DashboardCard';

export default function DashboardKtaTtaCharts({
    isMobile,
    overview = {},
    topKtaData,
    topTtaData,
    horizontalBarOptions,
    getCaptureHandler,
}) {
    return (
        <div
            style={{
                display: 'grid',
                gridTemplateColumns: isMobile ? '1fr' : '1fr 1fr',
                gap: '16px',
                marginBottom: '24px',
            }}
        >
            {/* Top 10 Jenis KTA */}
            <DashboardCard
                id="card-top-kta"
                title="Top 10 Jenis KTA"
                subtitle="Jenis Kondisi Tidak Aman paling sering dilaporkan"
                onCapture={getCaptureHandler('card-top-kta', 'Top 10 Jenis KTA')}
            >
                <div style={{ height: '220px', position: 'relative' }}>
                    {(overview.top_kta || []).length === 0 ? (
                        <div
                            style={{
                                height: '100%',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: '#94a3b8',
                                fontSize: '12px',
                            }}
                        >
                            Tidak ada data temuan KTA
                        </div>
                    ) : (
                        <Bar data={topKtaData} options={horizontalBarOptions} />
                    )}
                </div>
            </DashboardCard>

            {/* Top 10 Jenis TTA */}
            <DashboardCard
                id="card-top-tta"
                title="Top 10 Jenis TTA"
                subtitle="Jenis Tindakan Tidak Aman paling sering diamati"
                onCapture={getCaptureHandler('card-top-tta', 'Top 10 Jenis TTA')}
            >
                <div style={{ height: '220px', position: 'relative' }}>
                    {(overview.top_tta || []).length === 0 ? (
                        <div
                            style={{
                                height: '100%',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: '#94a3b8',
                                fontSize: '12px',
                            }}
                        >
                            Tidak ada data temuan TTA
                        </div>
                    ) : (
                        <Bar data={topTtaData} options={horizontalBarOptions} />
                    )}
                </div>
            </DashboardCard>
        </div>
    );
}

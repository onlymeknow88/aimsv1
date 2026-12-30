import React from 'react';
import SapRealisasiIndex from './Realisasi/Index';

export default function SapOspek(props) {
    const defaultProg = {
        key: 'ospek',
        name: 'OSPEK',
        full_name: 'Observasi Pengendalian Kritis (OSPEK)',
        description: 'Input realisasi Observasi Pengendalian Kritis (OSPEK) per minggu (ISO 8601) dengan filter rentang YTD. Data otomatis diagregasikan ke Matriks SAP bulanan.',
    };

    return <SapRealisasiIndex {...props} program={props.program || defaultProg} />;
}

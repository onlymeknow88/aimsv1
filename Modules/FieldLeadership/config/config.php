<?php

return [
    'name' => 'FieldLeadership',
    'timezone' => env('FIELD_LEADERSHIP_TIMEZONE', env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta')),

    'sap' => [
        /*
         * Feature flag perhitungan target berbasis kehadiran + bobot grade.
         *
         * false (default) — perilaku lama: target hanya dari sap_monthly_target
         *                   atau fallback field_leadership_parameters.annual_target.
         * true            — target dihitung dari bobot grade x rasio kehadiran.
         *
         * Sengaja default false agar deploy pertama tidak mengubah angka apa pun.
         * Rollback cukup set false lalu `php artisan config:cache`; data kehadiran
         * tetap tersimpan, hanya tidak dipakai dalam perhitungan.
         */
        'attendance_enabled' => (bool) env('FL_SAP_ATTENDANCE_ENABLED', false),
    ],
];

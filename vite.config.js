import collectModuleAssetsPaths from './vite-module-loader.js';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig(async () => {
    const paths = await collectModuleAssetsPaths([], 'Modules');

    return {
        server: {
            host: '0.0.0.0',
            port: 5173,
            cors: true,
            hmr: {
                // Samakan dengan host di browser. Default aimsv3.test (= APP_URL).
                // Kalau buka via IP/HP: VITE_HMR_HOST=10.10.20.240 npm run dev
                host: process.env.VITE_HMR_HOST || 'aimsv3.test',
            },
        },
        plugins: [
            laravel({
                input: [
                    'resources/js/app.jsx',
                    ...paths,
                ],
                refresh: [
                    'resources/views/**',
                    'routes/**',
                    'Modules/*/resources/views/**',
                    'Modules/*/resources/js/**',
                ],
            }),
            react(),
        ],
        resolve: {
            alias: {
                '@': '/resources/js',
                '@DS': '/Modules/DocumentSystem/resources/js',
                '@FLS': '/Modules/FieldLeadership/resources/js',
                '@CSMS': '/Modules/CSMS/resources/js',
                '@PICA': '/Modules/Pica/resources/js',
                '@Audit': '/Modules/Audit/resources/js',
            },
            extensions: ['.jsx', '.js', '.tsx', '.ts'],
        },
    };
});

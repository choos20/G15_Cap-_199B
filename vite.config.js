import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/dashboard-analytics.js',
                'resources/js/count-up.js',
                'resources/js/csa-compliance.js',
                'resources/js/document-viewer.js',
                'resources/js/proposal-upload-preview.js',
                'resources/js/template-upload-preview.js',
                'resources/js/proposal-success-modal.js',
                'resources/js/account-profile.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});

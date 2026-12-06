import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/anu.css',
                'resources/js/app.js',
                'resources/js/homepage.js',
                'resources/js/login.js',
                'resources/js/register.js',
                'resources/js/forgot-password.js',
                'resources/js/reset-password.js',
                'resources/js/settings.js',
                'resources/js/shell.js',
                'resources/js/profile.js',
            ],
            refresh: true,
        }),
    ],
});
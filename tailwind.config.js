import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"DM Sans"', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                canvas: 'rgb(var(--tw-canvas) / <alpha-value>)',
                surface: 'rgb(var(--tw-surface) / <alpha-value>)',
                'surface-alt': 'rgb(var(--tw-surface-alt) / <alpha-value>)',
                ink: 'rgb(var(--tw-ink) / <alpha-value>)',
                'ink-strong': 'rgb(var(--tw-ink-strong) / <alpha-value>)',
                'ink-muted': 'rgb(var(--tw-ink-muted) / <alpha-value>)',
                accent: 'rgb(var(--tw-accent) / <alpha-value>)',
                'accent-soft': 'rgb(var(--tw-accent-soft) / <alpha-value>)',
                'accent-ink': 'rgb(var(--tw-accent-ink) / <alpha-value>)',
                hairline: 'rgb(var(--tw-hairline) / <alpha-value>)',
                danger: 'rgb(var(--tw-danger) / <alpha-value>)',
            },
        },
    },

    plugins: [forms],
};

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
                sans: ['Fira Sans', ...defaultTheme.fontFamily.sans],
                mono: ['Fira Code', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                paper: '#F4F4F1',
                shell: '#ECECE6',
                line: '#DCDCD4',
                ink: {
                    DEFAULT: '#151A21',
                    soft: '#39424E',
                },
                muted: '#5A6472',
                brand: {
                    DEFAULT: '#1D4ED8',
                    ink: '#1E3A8A',
                    soft: '#EEF2FF',
                },
                accent: '#C2410C',
            },
            boxShadow: {
                card: '0 1px 2px rgba(21, 26, 33, 0.04), 0 1px 3px rgba(21, 26, 33, 0.03)',
            },
        },
    },

    plugins: [forms],
};

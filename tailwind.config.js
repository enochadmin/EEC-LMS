import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // EEC brand teal. Mirrors the shade scale of the admin dashboard
                // reference so `bg-brand-500`, `text-brand-600`, ... behave the
                // same way they do in the template.
                brand: {
                    25: '#f4fbfb',
                    50: '#edf8f9',
                    100: '#d3eef0',
                    200: '#b7dfe2',
                    300: '#75c4ca',
                    400: '#28aeb8',
                    500: '#0d97a1',
                    600: '#087c86',
                    700: '#066a73',
                    800: '#08555c',
                    900: '#0a464c',
                    950: '#052d31',
                },
                success: {
                    50: '#ecfdf3',
                    100: '#d1fadf',
                    200: '#a6f4c5',
                    300: '#75e0a7',
                    300: '#75e0a7',
                    400: '#32d583',
                    500: '#12b76a',
                    600: '#039855',
                    700: '#027a48',
                    800: '#05603a',
                    800: '#05603a',
                },
                warning: {
                    50: '#fffaeb',
                    100: '#fef0c7',
                    200: '#fedf89',
                    300: '#fec84b',
                    300: '#fec84b',
                    400: '#fdb022',
                    500: '#f79009',
                    600: '#dc6803',
                    700: '#b54708',
                    800: '#93370d',
                    800: '#93370d',
                },
                error: {
                    50: '#fef3f2',
                    100: '#fee4e2',
                    200: '#fecdca',
                    300: '#fda29b',
                    300: '#fda29b',
                    400: '#f97066',
                    500: '#f04438',
                    600: '#d92d20',
                    700: '#b42318',
                    800: '#912018',
                    800: '#912018',
                },
            },
            boxShadow: {
                'theme-xs': '0px 1px 2px 0px rgba(16, 24, 40, 0.05)',
                'theme-sm': '0px 1px 3px 0px rgba(16, 24, 40, 0.1), 0px 1px 2px 0px rgba(16, 24, 40, 0.06)',
                'theme-md': '0px 4px 8px -2px rgba(16, 24, 40, 0.1), 0px 2px 4px -2px rgba(16, 24, 40, 0.06)',
                'theme-lg': '0px 12px 16px -4px rgba(16, 24, 40, 0.08), 0px 4px 6px -2px rgba(16, 24, 40, 0.03)',
            },
            fontSize: {
                'theme-xs': ['12px', { lineHeight: '18px' }],
                'theme-sm': ['14px', { lineHeight: '20px' }],
                'title-sm': ['30px', { lineHeight: '38px' }],
            },
        },
    },

    plugins: [forms],
};

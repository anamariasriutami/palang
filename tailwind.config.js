import forms from '@tailwindcss/forms';

/**
 * Palang design tokens (lihat docs/DESIGN.md).
 *
 * - Hitam tinta + putih, satu aksen kuning palang (fokus & logo).
 * - Warna lain hanya untuk status.
 * - Sudut siku: tidak ada border-radius di komponen.
 */

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './app/Support/**/*.php',
    ],

    // Warna mata kuliah dipilih saat runtime (App\\Support\\CourseColor).
    safelist: ['course-1', 'course-2', 'course-3', 'course-4', 'course-5', 'course-6'],

    theme: {
        // Sudut siku di semua tempat; 'full' hanya untuk titik kecil.
        borderRadius: {
            none: '0', sm: '0', DEFAULT: '0', md: '0', lg: '0', xl: '0', sheet: '0', full: '9999px',
        },
        extend: {
            colors: {
                paper: '#F3F2F1', // panel abu-abu
                sheet: '#FFFFFF',
                ink: {
                    DEFAULT: '#0B0C0C',
                    soft: '#454B4F', // 9:1 di atas putih
                    faint: '#5C6367', // 6:1 di atas putih
                },
                rule: {
                    DEFAULT: '#CFD3D5',
                    strong: '#8E9497',
                },
                link: { DEFAULT: '#1A5DA8', hover: '#0F3F75' },
                palang: '#FFD100',
                focus: '#FFD100',
                ok: { DEFAULT: '#00703C', bg: '#E5F1EA' },
                wait: { DEFAULT: '#7A4500', bg: '#FFF2D9' },
                no: { DEFAULT: '#B10E1E', bg: '#FAE8E9' },
            },
            fontFamily: {
                sans: ['"Atkinson Hyperlegible Next Variable"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                mono: ['"Atkinson Hyperlegible Mono Variable"', 'ui-monospace', 'monospace'],
            },
            fontSize: {
                xs: ['0.8125rem', { lineHeight: '1.15rem' }], // 13
                sm: ['0.90625rem', { lineHeight: '1.35rem' }], // 14.5
                base: ['1rem', { lineHeight: '1.55rem' }], // 16
                lg: ['1.1875rem', { lineHeight: '1.7rem' }], // 19
                xl: ['1.5rem', { lineHeight: '1.9rem' }], // 24
                '2xl': ['2.25rem', { lineHeight: '2.6rem' }], // 36
                '3xl': ['3rem', { lineHeight: '1.05' }], // 48
            },
        },
    },

    plugins: [forms],
};

import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { fontsource } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                // The Arabic letters come from the "arabic" subset; without it only the Latin letters and digits use these fonts.
                fontsource('Alexandria', {
                    weights: [500, 700, 800],
                    subsets: ['arabic', 'latin'],
                    preload: [{ weight: 700 }],
                }),
                fontsource('IBM Plex Sans Arabic', {
                    weights: [400, 500, 600],
                    subsets: ['arabic', 'latin'],
                    preload: [{ weight: 400 }],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});

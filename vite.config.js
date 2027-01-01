import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/tools/index.js'],
            refresh: true,
            fonts: [
                bunny('Archivo', {
                    weights: [400, 500, 600, 700],
                }),
                bunny('Archivo Narrow', {
                    weights: [500, 600, 700],
                }),
                // Studio theme
                bunny('Schibsted Grotesk', {
                    weights: [400, 500, 600, 700],
                }),
                // Sage theme (headings)
                bunny('Source Serif 4', {
                    weights: [600, 700],
                }),
                // Aubergine theme
                bunny('Sora', {
                    weights: [400, 500, 600, 700],
                }),
                // Graphite theme (headings)
                bunny('Bricolage Grotesque', {
                    weights: [600, 700],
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

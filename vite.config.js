import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Styling comes from the Spawell template (public/template/css) + public/css/innerspace.css.
// Vite only bundles the Alpine app (resources/js/app.js).
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.js'],
            refresh: true,
        }),
    ],
});

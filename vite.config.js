import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';



export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css', 
                'resources/js/app.js', 
                'resources/js/new-ticket.js', 
                'resources/js/software-ticket-details.js', 
                'resources/js/laser-engraving.js', 
                'resources/js/thermal-event.js',
                'resources/css/icons/themify-icons.css',
                'resources/js/invoice-exceptional.js',
                'resources/js/out-of-office.js',
                'resources/js/subk-management.js',
                'resources/js/spectre-crown-warehouse.js',
                'resources/js/loan-unit-part.js',
                'resources/js/ttex.js',
                'resources/js/user-profile.js',
                'resources/js/training-management.js',
                'resources/js/hps-warehouse.js',
                'resources/js/bbnt.js',
                'resources/js/scrap-request.js',
                'resources/js/test-fetch-xml.js',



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

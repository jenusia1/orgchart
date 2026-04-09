import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/app.js',
                'resources/scss/theme.scss',
                'resources/scss/bootstrap/bootstrap.scss',
                'resources/css/custom/main.css',
                'resources/css/custom/orgchart.css',
            ],
            refresh: true,
        }),
    ],
    css: {
        devSourcemap: true
    },
    resolve: {
        alias: {
            '@': '/resources/js',
            '@lib': '/resources/js/lib',
        },
    },
    server: {
        host: '0.0.0.0',          // Слушать все сетевые интерфейсы внутри контейнера
        port: 5173,                // Порт (можно не указывать, 5173 по умолчанию)
        hmr: {
            host: 'localhost',      // Адрес, по которому браузер будет обращаться к HMR
        },
        // watch: {                 // Раскомментируйте, если файлы не отслеживаются
        //     usePolling: true,    // Полезно для некоторых Docker-окружений
        // },
    },
});

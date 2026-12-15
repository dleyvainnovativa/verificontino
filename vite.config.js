import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import fs from 'node:fs';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');

    // LAN host for testing on a phone over the local network (e.g. 192.168.1.50).
    // Leave APP_DEV_HOST unset for normal localhost development.
    const host = env.APP_DEV_HOST || env.VITE_DEV_HOST || null;

    // Optional mkcert TLS — required so iOS/Android will grant camera access
    // on a LAN IP (getUserMedia needs a secure context). See
    // docs/local-mobile-testing.md.
    const certPath = env.VITE_TLS_CERT;
    const keyPath = env.VITE_TLS_KEY;
    const useHttps = certPath && keyPath && fs.existsSync(certPath) && fs.existsSync(keyPath);

    const server = {
        host: host || 'localhost',
        port: 5173,
        strictPort: true,
        watch: { ignored: ['**/storage/framework/views/**'] },
    };

    if (useHttps) {
        server.https = {
            cert: fs.readFileSync(certPath),
            key: fs.readFileSync(keyPath),
        };
    }

    if (host) {
        // Point HMR at the LAN host so the phone can reach the dev server.
        server.hmr = { host, protocol: useHttps ? 'wss' : 'ws' };
    }

    return {
        plugins: [
            laravel({
                input: [
                    'resources/js/app.js',
                    'resources/css/theme.css',
                    'resources/js/verification/flow.js',
                ],
            }),
        ],
        server,
    };
});

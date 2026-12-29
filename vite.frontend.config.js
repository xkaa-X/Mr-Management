import { readFileSync } from 'node:fs';
import { fileURLToPath, URL } from 'node:url';
import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue';

const projectFile = path => fileURLToPath(new URL(path, import.meta.url));
const staticFiles = [
    'manifest.webmanifest',
    'finance-sw.js',
    'offline.html',
    'app-icon.svg',
    'app-icon-192.png',
    'app-icon-512.png',
];

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, projectFile('./'), '');
    const backendUrl = env.VITE_API_BASE_URL?.trim() || 'https://mr-management-api.vercel.app';
    if (!backendUrl) {
        throw new Error('Set VITE_API_BASE_URL to the deployed Laravel origin before building for frontend.');
    }
    const parsed = new URL(backendUrl);
    if (!['http:', 'https:'].includes(parsed.protocol) || parsed.pathname !== '/' || parsed.search || parsed.hash) {
        throw new Error('VITE_API_BASE_URL must be an HTTP(S) origin without a path, query or fragment.');
    }

    return {
        root: projectFile('./frontend'),
        envDir: projectFile('./'),
        publicDir: false,
        define: { 'import.meta.env.VITE_FINANCE_MODE': JSON.stringify('live'), 'import.meta.env.VITE_API_BASE_URL': JSON.stringify(backendUrl) },
        plugins: [
            vue(),
            {
                name: 'copy-frontend-static-files',
                generateBundle() {
                    for (const file of staticFiles) {
                        this.emitFile({
                            type: 'asset',
                            fileName: file,
                            source: readFileSync(projectFile('./public/' + file)),
                        });
                    }
                },
            },
        ],
        build: {
            outDir: projectFile('./dist-frontend'),
            emptyOutDir: true,
        },
    };
});

import { defineConfig } from '@playwright/test';

const port = process.env.E2E_PORT ?? '8123';

export default defineConfig({
    testDir: 'tests/e2e',
    timeout: 90_000,
    use: {
        baseURL: `http://127.0.0.1:${port}`,
        viewport: { width: 1440, height: 900 },
        screenshot: 'only-on-failure',
    },
    webServer: {
        command: 'node tests/e2e/serve.mjs',
        url: `http://127.0.0.1:${port}/admin/login`,
        timeout: 180_000,
        reuseExistingServer: false,
    },
});

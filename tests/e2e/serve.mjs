// Chuẩn bị CSDL + storage tạm rồi chạy máy chủ PHP cho Playwright.
import { execFileSync, spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

const port = process.env.E2E_PORT ?? '8123';
const storage = fs.mkdtempSync(path.join(os.tmpdir(), 'camkhetravel-e2e-'));

for (const dir of ['app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs']) {
    fs.mkdirSync(path.join(storage, dir), { recursive: true });
}

const env = {
    ...process.env,
    APP_ENV: 'local',
    APP_URL: `http://127.0.0.1:${port}`,
    DB_DATABASE: 'camkhetravel_e2e',
    LARAVEL_STORAGE_PATH: storage,
    DEBUGBAR_ENABLED: 'false',
};

execFileSync('php', ['tests/e2e/prepare.php'], { env, stdio: 'inherit' });

// Không dùng `artisan serve`: variables_order mặc định thiếu "E" nên LARAVEL_STORAGE_PATH không tới được request web,
// máy chủ sẽ đọc ghi vào storage thật.
const root = process.cwd();
const server = spawn('php', [
    '-d', 'variables_order=EGPCS',
    '-S', `127.0.0.1:${port}`,
    path.join(root, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'),
], { cwd: path.join(root, 'public'), env, stdio: 'inherit' });

server.on('exit', (code) => process.exit(code ?? 0));

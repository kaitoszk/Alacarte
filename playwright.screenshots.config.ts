import { defineConfig, devices } from '@playwright/test';

/**
 * README 用のスクショを撮る専用の設定（`npm run screenshots`）。
 * 通常の E2E（`npm run test:e2e` / CI）では動かさないよう、ファイル名を *.spec.ts にせず testMatch で拾う。
 * Docker の開発DB（http://localhost:8080）をシード直後の状態で見る前提。
 */
export default defineConfig({
    testDir: './e2e/screenshots',
    testMatch: '*.screenshot.ts',
    fullyParallel: false,
    workers: 1,
    reporter: [['list']],
    use: {
        baseURL: 'http://localhost:8080',
    },
    projects: [
        {
            name: 'desktop',
            use: { ...devices['Desktop Chrome'], viewport: { width: 1280, height: 800 } },
            testIgnore: 'mobile.screenshot.ts',
        },
        {
            name: 'iphone',
            use: { ...devices['iPhone 13'] },
            testMatch: 'mobile.screenshot.ts',
        },
    ],
});

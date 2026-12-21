// Visual comparison of key storefront pages (docs/setup.md "Visual comparison").
//   BASE_URL  shop to screenshot (default: local DDEV shop)
//   SET       name of the baseline set to write or compare against (default: live)
import { defineConfig, devices } from '@playwright/test';

const set = process.env.SET ?? 'live';

export default defineConfig({
    testDir: '.',
    testMatch: 'visual.spec.js',
    outputDir: 'test-results',
    snapshotPathTemplate: `{testDir}/snapshots/${set}/{projectName}/{arg}{ext}`,
    fullyParallel: true,
    workers: 2,
    timeout: 120_000,
    reporter: [['list'], ['html', { outputFolder: 'report', open: 'never' }]],
    expect: {
        toHaveScreenshot: { maxDiffPixelRatio: 0.01, animations: 'disabled', caret: 'hide', timeout: 30_000 },
    },
    use: {
        baseURL: process.env.BASE_URL ?? 'https://quad-teile24.ddev.site',
        ignoreHTTPSErrors: true, // DDEV certificate
        locale: 'de-DE',
        timezoneId: 'Europe/Berlin',
    },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } } },
        { name: 'mobile', use: { ...devices['Pixel 7'] } },
    ],
});

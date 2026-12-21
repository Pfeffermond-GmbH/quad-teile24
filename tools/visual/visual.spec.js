import { test, expect } from '@playwright/test';
import { fileURLToPath } from 'node:url';
import { pages } from './pages.js';

const screenshotCss = fileURLToPath(new URL('./screenshot.css', import.meta.url));

// Hide the cookie banner without consenting to anything beyond technically required cookies.
test.beforeEach(async ({ context, baseURL }) => {
    await context.addCookies([{ name: 'cookie-preference', value: '1', url: baseURL }]);
});

for (const p of pages) {
    test(p.name, async ({ page }) => {
        const errors = [];
        page.on('pageerror', (e) => errors.push(e.message));
        page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));

        const response = await page.goto(p.path, { waitUntil: 'load' });
        expect(response?.status(), `HTTP status of ${p.path}`).toBeLessThan(400);
        await dismissCookieBar(page);
        if (p.wait) {
            // The ARI PartStream widget only loads on the live domain (ARI answers 400 for other hosts):
            // note its absence instead of failing, so local runs stay comparable with each other.
            await page
                .waitForFunction((sel) => (document.querySelector(sel)?.offsetHeight ?? 0) > 200, p.wait, { timeout: 20_000 })
                .catch(() => test.info().annotations.push({ type: 'not-rendered', description: p.wait }));
        }
        await page.waitForLoadState('networkidle', { timeout: 15_000 }).catch(() => {});
        await loadLazyContent(page);
        await freezeSliders(page);

        // JS errors are reported, not failed: live may already have some; compare the lists between runs.
        for (const e of errors) test.info().annotations.push({ type: 'js-error', description: e.slice(0, 300) });

        await expect(page).toHaveScreenshot(`${p.name}.png`, {
            fullPage: true,
            stylePath: screenshotCss,
            mask: (p.mask ?? []).map((s) => page.locator(s)),
        });
    });
}

// Since Shopware 6.7.17 the banner also needs a per-language `cookie-config-hash` cookie, so the
// `cookie-preference` cookie alone no longer hides it. If it still shows, choose "only technically required".
async function dismissCookieBar(page) {
    const button = page.locator('.cookie-permission-container .js-cookie-permission-button button');
    // The banner is shown asynchronously (after a request for the cookie groups), so wait briefly for it.
    const shown = await button.waitFor({ state: 'visible', timeout: 3_000 }).then(() => true, () => false);
    if (shown) {
        await button.click();
        await page.locator('.cookie-permission-container').waitFor({ state: 'hidden', timeout: 5_000 }).catch(() => {});
    }
}

// Scroll through the page so lazy-loaded images render, then back to the top.
async function loadLazyContent(page) {
    await page.evaluate(async () => {
        for (let y = 0; y < document.body.scrollHeight; y += window.innerHeight / 2) {
            window.scrollTo({ top: y, behavior: 'instant' });
            await new Promise((r) => setTimeout(r, 150));
        }
        window.scrollTo({ top: 0, behavior: 'instant' });
    });
    await page.waitForLoadState('networkidle', { timeout: 10_000 }).catch(() => {});
}

// Stop autoplaying sliders (Shopware/Horizon tiny-slider instances) on their first slide.
async function freezeSliders(page) {
    await page.evaluate(() => {
        const list = window.PluginManager?.getPluginList?.() ?? {};
        for (const name of Object.keys(list)) {
            for (const plugin of list[name]?.get?.('instances') ?? []) {
                const slider = plugin._slider;
                if (slider?.goTo) {
                    slider.pause?.();
                    slider.goTo(0);
                }
            }
        }
    });
    await page.waitForTimeout(500);
}

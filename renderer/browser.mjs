import fs from 'fs';
import { chromium } from 'playwright';

export async function openStage(runtimePath) {
    const source = fs.readFileSync(runtimePath, 'utf8');
    const browser = await chromium.launch({
        channel: 'chrome',
        headless: true,
        args: ['--font-render-hinting=none', '--disable-dev-shm-usage'],
    });
    const page = await browser.newPage({
        viewport: { width: 1920, height: 1080 },
        deviceScaleFactor: 1,
    });
    const errors = [];
    page.on('pageerror', (error) => errors.push(String(error)));
    const html = `<!DOCTYPE html><html><head><meta charset="utf-8"></head>
<body style="margin:0;background:#000"><canvas id="stage" width="1920" height="1080"></canvas>
<script type="module">
${source}
</script></body></html>`;
    await page.setContent(html, { waitUntil: 'load' });
    try {
        await page.waitForFunction(() => globalThis.StickReel, null, { timeout: 15000 });
    } catch (error) {
        await browser.close();
        throw new Error(`Component runtime did not start.\n${errors.join('\n')}\n${error.message}`);
    }

    return { browser, page };
}

import { chromium } from 'playwright';

const out = process.argv[2];
if (!out) {
    throw new Error('Usage: node blank-shot.mjs <png>');
}
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 320, height: 180 }, deviceScaleFactor: 1 });
await page.setContent('<!DOCTYPE html><html><body style="margin:0;background:#ffffff"></body></html>');
await page.screenshot({ path: out, type: 'png' });
await browser.close();

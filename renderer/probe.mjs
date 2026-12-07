import fs from 'fs';
import { openStage } from './browser.mjs';

function arg(name) {
    const index = process.argv.indexOf(name);
    if (index === -1 || !process.argv[index + 1]) {
        throw new Error(`Missing ${name}`);
    }
    return process.argv[index + 1];
}

const sceneDocument = JSON.parse(fs.readFileSync(arg('--document'), 'utf8'));
const scene = sceneDocument.scenes.find((item) => item.id === arg('--scene'));
if (!scene) {
    throw new Error('Scene not found in document');
}

const { browser, page } = await openStage(arg('--runtime'));
const frames = [];
let error = null;
for (const fraction of [0, 0.25, 0.5, 0.75, 1]) {
    const t = Math.min(Number(scene.duration_s) || 0, (Number(scene.duration_s) || 0) * fraction);
    const result = await page.evaluate(({ doc, scene: current, time }) => {
        const canvas = window.document.getElementById('stage');
        const stage = window.StickReel.createStage(canvas, doc);
        const rendered = stage.render(current, time);
        return { t: time, ...rendered, ...stage.stats() };
    }, { doc: sceneDocument, scene, time: t });
    frames.push(result);
    if (!result.ok && error === null) {
        error = result.error;
        break;
    }
}

if (process.argv.includes('--png')) {
    await page.locator('#stage').screenshot({ path: arg('--png'), type: 'png' });
}

fs.writeFileSync(arg('--out'), JSON.stringify({ ok: error === null, error, frames }));
await browser.close();

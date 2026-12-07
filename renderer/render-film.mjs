import fs from 'fs';
import path from 'path';
import { spawnSync } from 'child_process';
import { openStage } from './browser.mjs';

function arg(name) {
    const index = process.argv.indexOf(name);
    if (index === -1 || !process.argv[index + 1]) {
        throw new Error(`Missing ${name}`);
    }
    return process.argv[index + 1];
}

const sceneDocument = JSON.parse(fs.readFileSync(arg('--document'), 'utf8'));
const jobs = JSON.parse(fs.readFileSync(arg('--map'), 'utf8'));
const cache = arg('--cache');
const ffmpeg = arg('--ffmpeg');
const fps = Number(arg('--fps'));
const { browser, page } = await openStage(arg('--runtime'));

for (const job of jobs) {
    const scene = sceneDocument.scenes.find((item) => item.id === job.id);
    if (!scene) {
        throw new Error(`Scene missing from document: ${job.id}`);
    }
    const dir = path.join(cache, job.hash);
    const frameDir = path.join(dir, 'frames');
    fs.mkdirSync(frameDir, { recursive: true });
    const count = Math.max(1, Math.ceil((Number(scene.duration_s) || 0.1) * fps - 1e-6));
    for (let index = 0; index < count; index += 1) {
        const t = Math.min(Number(scene.duration_s) || 0, index / fps);
        await page.evaluate(({ doc, scene: current, time }) => {
            const canvas = window.document.getElementById('stage');
            const stage = window.StickReel.createStage(canvas, doc);
            stage.render(current, time);
        }, { doc: sceneDocument, scene, time: t });
        const file = path.join(frameDir, `${String(index + 1).padStart(4, '0')}.png`);
        await page.locator('#stage').screenshot({ path: file, type: 'png' });
    }
    const clip = path.join(dir, 'clip.mp4');
    const encoded = spawnSync(ffmpeg, [
        '-y',
        '-framerate', String(fps),
        '-start_number', '1',
        '-i', path.join(frameDir, '%04d.png'),
        '-c:v', 'libx264',
        '-pix_fmt', 'yuv420p',
        '-preset', 'veryfast',
        clip,
    ], { encoding: 'utf8' });
    if (encoded.status !== 0) {
        console.error(encoded.stderr || encoded.stdout);
        process.exit(1);
    }
    fs.rmSync(frameDir, { recursive: true, force: true });
}

await browser.close();
process.stdout.write(JSON.stringify({ ok: true, rendered: jobs.length }));

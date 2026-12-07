/**
 * StickReel Component API — Cinematic Stick runtime.
 * Scene code may call only the functions in API_CATALOG (plus plain JS math).
 * Every draw is a pure function of t. Seeded randomness goes through ctx.rand.
 */
export const LIBRARY_VERSION = '1.0.1';

export const PALETTES = {
    violet_dusk: { skyTop: '#1b1030', skyBottom: '#6d3d72', far: '#3c275c', mid: '#2a1844', near: '#1a102c', ground: '#100818', silhouette: '#07040e', glow: '#ffb15a' },
    amber_dawn: { skyTop: '#3a1848', skyBottom: '#f0a15a', far: '#c46a48', mid: '#8a3c30', near: '#4a2218', ground: '#28140c', silhouette: '#120804', glow: '#ffe0a0' },
    golden_day: { skyTop: '#6eadd8', skyBottom: '#f2d39a', far: '#c4a068', mid: '#8c7044', near: '#5c4a2c', ground: '#3a3018', silhouette: '#1a1408', glow: '#fff3c4' },
    deep_night: { skyTop: '#070b16', skyBottom: '#16203a', far: '#1a2748', mid: '#12182e', near: '#0c1222', ground: '#080a12', silhouette: '#03040a', glow: '#9ec0ff' },
    teal_tension: { skyTop: '#04242c', skyBottom: '#0e4a4e', far: '#0d4a4c', mid: '#083438', near: '#062226', ground: '#041416', silhouette: '#02080a', glow: '#7ef0d0' },
    rose_warm: { skyTop: '#4a2044', skyBottom: '#e2989c', far: '#c46874', mid: '#843e4a', near: '#542830', ground: '#30161c', silhouette: '#14080c', glow: '#ffd4c8' },
    grey_overcast: { skyTop: '#6a7278', skyBottom: '#b0b6b4', far: '#8e9698', mid: '#5c6468', near: '#3c4448', ground: '#2a3032', silhouette: '#121416', glow: '#f0f0e6' },
    blood_dark: { skyTop: '#160208', skyBottom: '#4a0c14', far: '#5a141c', mid: '#32080e', near: '#1c060a', ground: '#120206', silhouette: '#080102', glow: '#ff3a48' },
};

export const PALETTE_NAMES = Object.keys(PALETTES);

export const POSE_NAMES = ['stand', 'walk', 'sit', 'slump', 'kneel', 'lie', 'wave', 'point', 'reach', 'crouch', 'carry'];

export const ANIMAL_POSES = ['stand', 'walk', 'sit', 'lie', 'sniff'];

export const API_CATALOG = [
    { name: 'palette', signature: "ctx.palette(name) → { skyTop, skyBottom, far, mid, near, ground, silhouette, glow }", example: "const pal = ctx.palette('amber_dawn');" },
    { name: 'background', signature: "ctx.background(palette, kind)  kind: 'exterior' | 'interior' | 'abstract'", example: "ctx.background(pal, 'exterior');" },
    { name: 'layers', signature: 'ctx.layers(palette, [{ shapes, depth }])', example: "ctx.layers(pal, [{ shapes: ctx.hills(4, 'far'), depth: 0.3 }]);" },
    { name: 'hills', signature: "ctx.hills(seed, layer)  layer: 'far' | 'mid' | 'near'", example: "ctx.hills(7, 'mid')" },
    { name: 'skyline', signature: 'ctx.skyline(seed)', example: 'ctx.skyline(2)' },
    { name: 'treeline', signature: 'ctx.treeline(seed)', example: 'ctx.treeline(9)' },
    { name: 'shelves', signature: 'ctx.shelves()', example: 'ctx.shelves()' },
    { name: 'figure', signature: "ctx.figure(key, { x, y, scale, facing, pose, speed })", example: "ctx.figure('lucy', { x: 640, y: 900, facing: 'right', pose: 'walk', speed: 1.1 });" },
    { name: 'animal', signature: "ctx.animal(key, { x, y, scale, facing, pose, speed })", example: "ctx.animal('max', { x: 700, y: 900, facing: 'right', pose: 'stand' });" },
    { name: 'prop', signature: 'ctx.prop(name, { x, y, scale, flip })', example: "ctx.prop('acacia', { x: 1400, y: 900, scale: 1.4 });" },
    { name: 'rect', signature: "ctx.rect(x, y, w, h, tint)", example: "ctx.rect(80, 800, 200, 16, 'near');" },
    { name: 'circle', signature: 'ctx.circle(x, y, r, tint)', example: "ctx.circle(200, 200, 40, 'glow');" },
    { name: 'path', signature: 'ctx.path(points, tint, closed)', example: "ctx.path([[0, 900], [200, 840], [400, 900]], 'silhouette', false);" },
    { name: 'polygon', signature: 'ctx.polygon(points, tint)', example: "ctx.polygon([[100, 900], [160, 760], [220, 900]], 'near');" },
    { name: 'line', signature: 'ctx.line(x1, y1, x2, y2, tint, width)', example: "ctx.line(0, 900, 1920, 900, 'silhouette', 4);" },
    { name: 'glow', signature: 'ctx.glow(x, y, r, colour)', example: 'ctx.glow(1500, 280, 200, pal.glow);' },
    { name: 'caption', signature: 'ctx.caption(text)', example: "ctx.caption('Lucy');" },
    { name: 'overlay', signature: 'ctx.overlay(text)', example: "ctx.overlay('ETHIOPIA, 1974');" },
    { name: 'vignette', signature: 'ctx.vignette(strength)', example: 'ctx.vignette(0.4);' },
    { name: 'camera', signature: "ctx.camera({ move: 'push_in' | 'pan' | 'hold', from, to, start, dur })", example: "ctx.camera({ move: 'push_in', from: 1, to: 1.06, start: 0, dur: 4 });" },
    { name: 'rand', signature: 'ctx.rand(seed) → number in [0, 1)', example: 'const n = ctx.rand(12);' },
    { name: 'walkCycle', signature: 'ctx.walkCycle(t, speed) → joint angles', example: 'const pose = ctx.walkCycle(t, 1.2);' },
    { name: 'sway', signature: 'ctx.sway(t) → { torso, head }', example: 'ctx.sway(t)' },
    { name: 'bob', signature: 'ctx.bob(t) → pixel offset', example: 'const y = 900 + ctx.bob(t);' },
    { name: 'gestureArm', signature: 'ctx.gestureArm(t) → partial arm joints', example: 'ctx.gestureArm(t)' },
    { name: 'pose', signature: "ctx.pose(from, to, t, start, dur, easing)", example: "ctx.pose(ctx.walkCycle(0, 1), { shoulderR: 70, elbowR: 20 }, t, 0.4, 1.2, 'smooth');" },
];

const TINTS = ['skyTop', 'skyBottom', 'far', 'mid', 'near', 'ground', 'silhouette', 'glow'];

function hashSeed(seed) {
    const s = String(seed);
    let h = 2166136261;
    for (let i = 0; i < s.length; i++) {
        h = Math.imul(h ^ s.charCodeAt(i), 16777619);
    }
    return h >>> 0;
}

function mulberry32(seed) {
    let a = seed >>> 0;
    return function rand() {
        a |= 0;
        a = (a + 0x6d2b79f5) | 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

function clamp(n, a, b) {
    return Math.max(a, Math.min(b, n));
}

function dest(x, y, deg, len) {
    const standard = Math.PI / 2 - (deg * Math.PI) / 180;
    return { x: x + Math.cos(standard) * len, y: y + Math.sin(standard) * len };
}

function smoothstep(u) {
    const x = clamp(u, 0, 1);
    return x * x * (3 - 2 * x);
}

const STAND = { head: 0, torso: 2, shoulderL: -6, elbowL: 8, shoulderR: 10, elbowR: 12, hipL: 3, kneeL: 2, hipR: -2, kneeR: 4, root: 0 };

function namedPose(name, t, speed) {
    const walk = walkCycle(t, speed ?? 1.15);
    switch (name) {
        case 'stand':
            return { ...STAND };
        case 'walk':
            return walk;
        case 'sit':
            return { head: 6, torso: 8, shoulderL: 14, elbowL: 36, shoulderR: 22, elbowR: 40, hipL: 78, kneeL: 8, hipR: 74, kneeR: 6, root: 0.46 };
        case 'slump':
            return { head: 22, torso: 16, shoulderL: 8, elbowL: 18, shoulderR: 6, elbowR: 14, hipL: 8, kneeL: 6, hipR: 4, kneeR: 10, root: 0.06 };
        case 'kneel':
            return { head: 8, torso: 12, shoulderL: 16, elbowL: 24, shoulderR: 28, elbowR: 20, hipL: 86, kneeL: 4, hipR: 80, kneeR: 2, root: 0.28 };
        case 'lie':
            return { ...STAND, root: 0, lie: 1 };
        case 'wave':
            return { ...STAND, ...gestureArm(t), shoulderR: 150, elbowR: 20 + Math.sin(t * 8) * 18 };
        case 'point':
            return { ...STAND, shoulderR: 78, elbowR: 8, head: -6 };
        case 'reach':
            return { ...STAND, torso: 10, shoulderR: 110, elbowR: 16, shoulderL: 40, elbowL: 20 };
        case 'crouch':
            return { head: 10, torso: 18, shoulderL: 20, elbowL: 30, shoulderR: 24, elbowR: 28, hipL: 58, kneeL: 18, hipR: 50, kneeR: 22, root: 0.22 };
        case 'carry':
            return { ...STAND, shoulderL: 70, elbowL: 40, shoulderR: 74, elbowR: 36, torso: 6 };
        default:
            throw new Error('Unknown pose: ' + name + '. Known: ' + POSE_NAMES.join(', '));
    }
}

function walkCycle(t, speed = 1) {
    const phase = t * speed * Math.PI * 2;
    const s = Math.sin(phase);
    const o = Math.sin(phase + Math.PI);
    const shin = (swing) => (swing > 0 ? swing * 0.25 : swing * 0.65);
    return {
        head: s * 3,
        torso: 4 + s * 2,
        hipL: s * 32,
        kneeL: shin(s) * 28,
        hipR: o * 32,
        kneeR: shin(o) * 28,
        shoulderL: o * 26,
        elbowL: 14 + (o > 0 ? 8 : 0),
        shoulderR: s * 26,
        elbowR: 14 + (s > 0 ? 8 : 0),
        root: 0,
    };
}

function sway(t) {
    return { torso: Math.sin(t * 1.4) * 4, head: Math.sin(t * 1.4 + 0.5) * 6 };
}

function bob(t) {
    return Math.sin(t * 2.4) * 7;
}

function gestureArm(t) {
    return { shoulderR: 148 + Math.sin(t * 3) * 8, elbowR: 16 + Math.sin(t * 6) * 14 };
}

function pose(from, to, t, start = 0, dur = 1, easing = 'linear') {
    let u = dur <= 0 ? 1 : (t - start) / dur;
    u = easing === 'smooth' ? smoothstep(u) : clamp(u, 0, 1);
    const keys = new Set([...Object.keys(from || {}), ...Object.keys(to || {})]);
    const out = {};
    for (const key of keys) {
        const a = from?.[key] ?? 0;
        const b = to?.[key] ?? 0;
        out[key] = a + (b - a) * u;
    }
    return out;
}

function bone(g, x, y, deg, len, width) {
    const end = dest(x, y, deg, len);
    g.lineWidth = width;
    g.beginPath();
    g.moveTo(x, y);
    g.lineTo(end.x, end.y);
    g.stroke();
    return end;
}

function drawHair(g, style, cx, cy, r) {
    g.beginPath();
    if (style === 'none' || !style) {
        return;
    }
    if (style === 'curly_short') {
        const blobs = [[-0.2, -0.85], [-0.75, -0.35], [-0.9, 0.15], [-0.4, -1.05], [0.05, -1.0], [-1.0, -0.1]];
        for (const [bx, by] of blobs) {
            g.moveTo(cx + bx * r + r * 0.55, cy + by * r);
            g.arc(cx + bx * r, cy + by * r, r * 0.58, 0, Math.PI * 2);
        }
    } else if (style === 'short') {
        g.arc(cx - r * 0.1, cy - r * 0.15, r * 1.05, Math.PI * 0.95, Math.PI * 1.85);
        g.arc(cx, cy, r, Math.PI * 1.15, Math.PI * 1.9);
    } else if (style === 'long') {
        g.ellipse(cx - r * 1.05, cy + r * 0.35, r * 0.38, r * 1.05, -0.2, 0, Math.PI * 2);
        g.moveTo(cx, cy);
        g.arc(cx - r * 0.08, cy - r * 0.2, r * 1.02, Math.PI * 0.9, Math.PI * 1.95);
    } else if (style === 'bun') {
        g.arc(cx - r * 0.15, cy - r * 0.2, r * 1.02, Math.PI, Math.PI * 2);
        g.moveTo(cx - r * 0.2, cy - r * 1.7);
        g.arc(cx - r * 0.35, cy - r * 1.15, r * 0.48, 0, Math.PI * 2);
    } else if (style === 'afro') {
        g.arc(cx - r * 0.1, cy - r * 0.1, r * 1.65, 0, Math.PI * 2);
    } else if (style === 'braid') {
        g.ellipse(cx - r * 1.1, cy + r * 1.3, r * 0.28, r * 1.5, 0.3, 0, Math.PI * 2);
        g.arc(cx - r * 0.1, cy - r * 0.15, r * 1.05, Math.PI, Math.PI * 2);
    } else {
        throw new Error('Unknown hair: ' + style);
    }
    g.fill();
}

function drawAccent(g, accent, neckX, neckY, height) {
    if (!accent || accent.type === 'none' || !accent.type) {
        return;
    }
    const colour = accent.colour || accent.color;
    if (!colour) {
        throw new Error('Accent is missing a colour');
    }
    g.save();
    g.fillStyle = colour;
    g.strokeStyle = colour;
    if (accent.type === 'collar' || accent.type === 'band') {
        g.fillRect(neckX - height * 0.06, neckY - height * 0.01, height * 0.12, height * 0.035);
        if (accent.tag) {
            g.fillStyle = accent.tag;
            g.beginPath();
            g.arc(neckX + height * 0.02, neckY + height * 0.045, height * 0.018, 0, Math.PI * 2);
            g.fill();
        }
    } else if (accent.type === 'scarf') {
        g.fillRect(neckX - height * 0.07, neckY, height * 0.14, height * 0.03);
        g.fillRect(neckX + height * 0.01, neckY, height * 0.03, height * 0.12);
    } else if (accent.type === 'hat') {
        g.fillRect(neckX - height * 0.09, neckY - height * 0.16, height * 0.2, height * 0.035);
        g.fillRect(neckX - height * 0.055, neckY - height * 0.22, height * 0.12, height * 0.07);
    } else if (accent.type === 'badge') {
        g.beginPath();
        g.arc(neckX + height * 0.06, neckY + height * 0.08, height * 0.02, 0, Math.PI * 2);
        g.fill();
    } else {
        g.restore();
        throw new Error('Unknown accent type: ' + accent.type);
    }
    g.restore();
}

function drawHuman(g, spec, x, feetY, height, facing, joints, color) {
    const build = spec.build ?? 1;
    const H = height;
    const upperLeg = H * 0.26;
    const lowerLeg = H * 0.24;
    const torsoLen = H * 0.3;
    const upperArm = H * 0.18;
    const lowerArm = H * 0.16;
    const headR = H * 0.085;
    const thick = H * 0.055 * build;
    const drop = (joints.root || 0) * H;

    g.save();
    g.translate(x, feetY + drop);
    g.scale(facing === 'left' ? -1 : 1, 1);
    if (joints.lie) {
        g.rotate(-Math.PI / 2);
    }
    g.lineCap = 'round';
    g.lineJoin = 'round';
    g.strokeStyle = color;
    g.fillStyle = color;

    const hipY = -(upperLeg + lowerLeg);
    const lean = ((joints.torso || 0) * Math.PI) / 180;
    const shoulder = { x: Math.sin(lean) * torsoLen, y: hipY - Math.cos(lean) * torsoLen };
    const neck = { x: shoulder.x + Math.sin(lean) * H * 0.03, y: shoulder.y - Math.cos(lean) * H * 0.03 };
    const headC = { x: neck.x + Math.sin(lean) * headR * 0.3, y: neck.y - Math.cos(lean) * (headR + H * 0.01) };

    const hipL = { x: -H * 0.02, y: hipY };
    const hipR = { x: H * 0.045, y: hipY };
    bone(g, hipL.x, hipL.y, joints.hipL || 0, upperLeg, thick * 1.15);
    const kneeL = dest(hipL.x, hipL.y, joints.hipL || 0, upperLeg);
    bone(g, kneeL.x, kneeL.y, joints.kneeL || 0, lowerLeg, thick);
    bone(g, hipR.x, hipR.y, joints.hipR || 0, upperLeg, thick * 1.25);
    const kneeR = dest(hipR.x, hipR.y, joints.hipR || 0, upperLeg);
    bone(g, kneeR.x, kneeR.y, joints.kneeR || 0, lowerLeg, thick * 1.1);

    g.beginPath();
    const hw = H * 0.09 * build;
    const sw = H * 0.13 * build;
    g.moveTo(hipL.x - hw, hipY);
    g.lineTo(hipR.x + hw * 0.3, hipY);
    g.lineTo(shoulder.x + sw, shoulder.y);
    g.lineTo(shoulder.x - sw * 0.7, shoulder.y);
    g.closePath();
    g.fill();

    const shL = { x: shoulder.x - sw * 0.55, y: shoulder.y + H * 0.02 };
    const shR = { x: shoulder.x + sw * 0.35, y: shoulder.y + H * 0.015 };
    bone(g, shL.x, shL.y, joints.shoulderL || 0, upperArm, thick);
    const elL = dest(shL.x, shL.y, joints.shoulderL || 0, upperArm);
    bone(g, elL.x, elL.y, joints.elbowL || 0, lowerArm, thick * 0.85);
    bone(g, shR.x, shR.y, joints.shoulderR || 0, upperArm, thick * 1.05);
    const elR = dest(shR.x, shR.y, joints.shoulderR || 0, upperArm);
    bone(g, elR.x, elR.y, joints.elbowR || 0, lowerArm, thick * 0.9);

    g.beginPath();
    g.arc(headC.x, headC.y, headR, 0, Math.PI * 2);
    g.fill();
    drawHair(g, spec.hair || 'short', headC.x, headC.y, headR);
    drawAccent(g, spec.accent, neck.x, neck.y + H * 0.02, H);
    g.restore();
}

function drawDog(g, spec, x, feetY, height, facing, poseName, t, speed, color) {
    const H = height;
    const phase = t * (speed ?? 1.2) * Math.PI * 2;
    const wag = Math.sin(t * 5) * 12;
    let leg = [6, -4, 8, -6];
    let headDown = 0;
    let mode = 'stand';
    if (poseName === 'walk') {
        const s = Math.sin(phase);
        const o = Math.sin(phase + Math.PI);
        leg = [s * 26, o * 26, o * 22, s * 22];
    } else if (poseName === 'sit') {
        mode = 'sit';
    } else if (poseName === 'lie') {
        mode = 'lie';
    } else if (poseName === 'sniff') {
        mode = 'stand';
        headDown = 22;
        leg = [10, 6, -4, -2];
    } else if (poseName !== 'stand') {
        throw new Error('Unknown animal pose: ' + poseName + '. Known: ' + ANIMAL_POSES.join(', '));
    }

    g.save();
    g.translate(x, feetY);
    g.scale(facing === 'left' ? -1 : 1, 1);
    g.fillStyle = color;
    g.strokeStyle = color;
    g.lineCap = 'round';
    g.lineJoin = 'round';

    const legLen = mode === 'lie' ? H * 0.16 : H * 0.46;
    const bodyCy = mode === 'lie' ? -H * 0.28 : mode === 'sit' ? -H * 0.58 : -legLen - H * 0.16;
    const bodyRx = H * 0.62;
    const bodyRy = mode === 'lie' ? H * 0.2 : H * 0.24;

    if (mode !== 'sit') {
        [-bodyRx * 0.72, -bodyRx * 0.28, bodyRx * 0.22, bodyRx * 0.62].forEach((hx, index) => {
            bone(g, hx, bodyCy + bodyRy * 0.4, leg[index] || 0, legLen, H * 0.07);
        });
    } else {
        g.fillRect(-bodyRx * 0.9, bodyCy, bodyRx * 0.55, H * 0.58);
        bone(g, bodyRx * 0.25, bodyCy + bodyRy * 0.2, 8, H * 0.5, H * 0.07);
        bone(g, bodyRx * 0.5, bodyCy + bodyRy * 0.2, -2, H * 0.5, H * 0.065);
    }

    g.beginPath();
    g.ellipse(0, bodyCy, bodyRx, bodyRy, 0, 0, Math.PI * 2);
    g.fill();

    const headX = bodyRx * 0.78;
    const headY = bodyCy - bodyRy * 0.35 + headDown;
    g.beginPath();
    g.ellipse(headX, headY, H * 0.22, H * 0.2, 0, 0, Math.PI * 2);
    g.fill();
    g.beginPath();
    g.ellipse(headX + H * 0.2, headY + H * 0.08 + headDown * 0.15, H * 0.16, H * 0.09, 0.2, 0, Math.PI * 2);
    g.fill();
    g.beginPath();
    g.ellipse(headX - H * 0.02, headY - H * 0.02, H * 0.08, H * 0.16, -0.5, 0, Math.PI * 2);
    g.fill();

    g.lineWidth = H * 0.045;
    const tail = dest(-bodyRx * 0.85, bodyCy, mode === 'lie' ? 8 : 50 + wag, H * 0.38);
    g.beginPath();
    g.moveTo(-bodyRx * 0.8, bodyCy - bodyRy * 0.2);
    g.quadraticCurveTo(-bodyRx - H * 0.1, bodyCy - H * 0.35, tail.x, tail.y);
    g.stroke();

    const accent = spec.accent;
    if (accent && accent.type === 'collar') {
        g.fillStyle = accent.colour || accent.color;
        g.fillRect(headX - H * 0.12, headY + H * 0.1, H * 0.18, H * 0.06);
        if (accent.tag) {
            g.fillStyle = accent.tag;
            g.beginPath();
            g.arc(headX - H * 0.02, headY + H * 0.22, H * 0.035, 0, Math.PI * 2);
            g.fill();
        }
    }
    g.restore();
}

function propDrawers() {
    return {
        desk(g) {
            g.fillRect(-150, -78, 300, 16);
            g.fillRect(-130, -62, 14, 62);
            g.fillRect(116, -62, 14, 62);
            g.fillRect(-150, -92, 18, 18);
        },
        chair(g) {
            g.fillRect(-46, -18, 92, 12);
            g.fillRect(-40, -18, 10, 70);
            g.fillRect(30, -18, 10, 70);
            g.fillRect(-46, -110, 12, 92);
            g.fillRect(-46, -120, 70, 12);
        },
        table(g) {
            g.fillRect(-170, -70, 340, 14);
            g.fillRect(-150, -56, 12, 56);
            g.fillRect(138, -56, 12, 56);
        },
        bed(g) {
            g.fillRect(-180, -70, 360, 48);
            g.fillRect(-180, -150, 28, 110);
            g.fillRect(-150, -110, 90, 28);
        },
        lamp(g, pal) {
            g.fillRect(-6, -150, 12, 150);
            g.beginPath();
            g.moveTo(-40, -150);
            g.lineTo(40, -150);
            g.lineTo(24, -110);
            g.lineTo(-24, -110);
            g.closePath();
            g.fill();
            g.fillStyle = pal.glow;
            g.globalAlpha = 0.35;
            g.fillRect(-18, -108, 36, 8);
            g.globalAlpha = 1;
        },
        window(g, pal) {
            g.fillStyle = pal.skyBottom;
            g.globalAlpha = 0.85;
            g.fillRect(-70, -220, 140, 180);
            g.globalAlpha = 1;
            g.fillStyle = pal.silhouette;
            g.fillRect(-82, -232, 164, 16);
            g.fillRect(-82, -40, 164, 18);
            g.fillRect(-82, -232, 16, 210);
            g.fillRect(66, -232, 16, 210);
            g.fillRect(-8, -220, 10, 180);
            g.fillRect(-70, -130, 140, 10);
            g.fillRect(-110, -36, 220, 14);
        },
        door(g, pal) {
            g.fillRect(-55, -240, 110, 240);
            g.fillStyle = pal.near;
            g.fillRect(-42, -220, 84, 150);
            g.fillStyle = pal.silhouette;
            g.beginPath();
            g.arc(32, -100, 5, 0, Math.PI * 2);
            g.fill();
        },
        shelf(g) {
            g.fillRect(-120, -160, 16, 160);
            g.fillRect(104, -160, 16, 160);
            g.fillRect(-120, -160, 240, 10);
            g.fillRect(-120, -100, 240, 10);
            g.fillRect(-120, -40, 240, 10);
        },
        tree(g) {
            g.fillRect(-10, -120, 20, 120);
            g.beginPath();
            g.arc(0, -170, 70, 0, Math.PI * 2);
            g.arc(-40, -130, 48, 0, Math.PI * 2);
            g.arc(42, -128, 46, 0, Math.PI * 2);
            g.fill();
        },
        acacia(g) {
            g.fillRect(-8, -150, 16, 150);
            g.beginPath();
            g.ellipse(10, -175, 150, 28, 0, 0, Math.PI * 2);
            g.ellipse(-20, -160, 90, 18, 0, 0, Math.PI * 2);
            g.fill();
        },
        rock(g) {
            g.beginPath();
            g.moveTo(-70, 0);
            g.lineTo(-60, -30);
            g.lineTo(-20, -58);
            g.lineTo(30, -46);
            g.lineTo(74, -16);
            g.lineTo(60, 0);
            g.closePath();
            g.fill();
        },
        car(g, pal) {
            g.fillRect(-120, -50, 240, 40);
            g.fillRect(-70, -90, 130, 44);
            g.fillStyle = pal.ground;
            g.beginPath();
            g.arc(-70, -8, 22, 0, Math.PI * 2);
            g.arc(70, -8, 22, 0, Math.PI * 2);
            g.fill();
        },
        clock(g, pal) {
            g.beginPath();
            g.arc(0, -70, 46, 0, Math.PI * 2);
            g.fill();
            g.fillStyle = pal.ground;
            g.fillRect(-3, -70, 6, 28);
            g.fillRect(-3, -74, 22, 6);
        },
        laptop(g) {
            g.fillRect(-70, -14, 140, 12);
            g.fillRect(-60, -70, 110, 58);
        },
        book(g) {
            g.fillRect(-28, -16, 56, 16);
            g.fillRect(-28, -18, 4, 18);
        },
        shovel(g) {
            g.fillRect(-4, -160, 8, 140);
            g.beginPath();
            g.moveTo(-22, -20);
            g.lineTo(22, -20);
            g.lineTo(14, 8);
            g.lineTo(-14, 8);
            g.closePath();
            g.fill();
        },
        bones(g) {
            g.translate(0, -20);
            g.rotate(0.5);
            g.fillRect(-50, -6, 100, 12);
            g.rotate(-1);
            g.fillRect(-50, -6, 100, 12);
            g.rotate(0.5);
            g.beginPath();
            g.arc(0, -28, 16, 0, Math.PI * 2);
            g.fill();
        },
        tent(g) {
            g.beginPath();
            g.moveTo(-110, 0);
            g.lineTo(0, -150);
            g.lineTo(110, 0);
            g.closePath();
            g.fill();
            g.fillRect(-16, -70, 32, 70);
        },
        crate(g, pal) {
            g.fillRect(-50, -80, 100, 80);
            g.strokeStyle = pal.ground;
            g.lineWidth = 4;
            g.beginPath();
            g.moveTo(-50, -80);
            g.lineTo(50, 0);
            g.moveTo(50, -80);
            g.lineTo(-50, 0);
            g.stroke();
        },
        barrel(g) {
            g.fillRect(-36, -80, 72, 80);
            g.beginPath();
            g.ellipse(0, -80, 36, 12, 0, 0, Math.PI * 2);
            g.fill();
        },
        fence(g) {
            for (let i = -2; i <= 2; i++) {
                g.fillRect(i * 48 - 4, -70, 8, 70);
            }
            g.fillRect(-110, -58, 220, 6);
            g.fillRect(-110, -28, 220, 6);
        },
        sign(g) {
            g.fillRect(-4, -130, 8, 130);
            g.fillRect(-70, -150, 140, 48);
        },
        counter(g) {
            g.fillRect(-180, -90, 360, 20);
            g.fillRect(-180, -70, 360, 70);
        },
        fridge(g, pal) {
            g.fillRect(-50, -180, 100, 180);
            g.fillStyle = pal.ground;
            g.fillRect(-40, -96, 80, 4);
        },
        shutter(g) {
            for (let i = 0; i < 9; i++) {
                g.fillRect(-90, -200 + i * 22, 180, 8);
            }
            g.fillRect(-100, -210, 10, 210);
            g.fillRect(90, -210, 10, 210);
        },
        grass_tuft(g) {
            g.fillRect(-2, -36, 4, 36);
            g.fillRect(-14, -28, 4, 28);
            g.fillRect(10, -24, 4, 24);
        },
        mountain(g) {
            g.beginPath();
            g.moveTo(-220, 0);
            g.lineTo(-40, -260);
            g.lineTo(40, -180);
            g.lineTo(180, 0);
            g.closePath();
            g.fill();
        },
        sun(g, pal) {
            g.fillStyle = pal.glow;
            g.beginPath();
            g.arc(0, -40, 46, 0, Math.PI * 2);
            g.fill();
        },
        moon(g, pal) {
            g.fillStyle = pal.skyBottom;
            g.beginPath();
            g.arc(0, -40, 36, 0, Math.PI * 2);
            g.fill();
            g.fillStyle = pal.skyTop;
            g.beginPath();
            g.arc(14, -48, 30, 0, Math.PI * 2);
            g.fill();
        },
        stars(g, pal) {
            const rnd = mulberry32(hashSeed('stars'));
            g.fillStyle = pal.glow;
            for (let i = 0; i < 28; i++) {
                const x = (rnd() - 0.5) * 360;
                const y = -40 - rnd() * 220;
                g.fillRect(x, y, rnd() > 0.8 ? 3 : 2, rnd() > 0.8 ? 3 : 2);
            }
        },
    };
}

export const PROP_NAMES = Object.keys(propDrawers());

function rejectForeignCode(code) {
    const banned = [
        [/\bMath\s*\.\s*random\s*\(/, 'Math.random is not allowed — use ctx.rand(seed)'],
        [/\bfetch\s*\(/, 'fetch is not allowed in scene code'],
        [/\beval\s*\(/, 'eval is not allowed in scene code'],
        [/\bFunction\s*\(/, 'Function is not allowed in scene code'],
        [/\bimport\s*\(/, 'import is not allowed in scene code'],
        [/\bXMLHttpRequest\b/, 'network calls are not allowed in scene code'],
        [/\bWebSocket\b/, 'network calls are not allowed in scene code'],
    ];
    for (const [re, message] of banned) {
        if (re.test(code)) {
            throw new Error(message);
        }
    }
}

function compileDraw(code) {
    if (typeof code !== 'string' || !code.trim()) {
        throw new Error('Scene code is empty');
    }
    rejectForeignCode(code);
    let draw;
    try {
        draw = new Function(`${code}\n; return (typeof draw === 'function') ? draw : null;`)();
    } catch (error) {
        throw new Error('Scene code failed to parse: ' + error.message);
    }
    if (typeof draw !== 'function') {
        throw new Error('Scene code must define function draw(ctx, t)');
    }
    return draw;
}

function wrapText(g, text, x, y, maxWidth, lineHeight) {
    const words = String(text).split(/\s+/);
    let line = '';
    let yy = y;
    for (const word of words) {
        const test = line ? line + ' ' + word : word;
        if (g.measureText(test).width > maxWidth && line) {
            g.fillText(line, x, yy);
            line = word;
            yy += lineHeight;
        } else {
            line = test;
        }
    }
    if (line) {
        g.fillText(line, x, yy);
    }
}

export function createStage(canvas, sceneDocument = {}) {
    const g = canvas.getContext('2d', { willReadFrequently: true });
    const width = canvas.width;
    const height = canvas.height;
    const characters = sceneDocument.characters || {};
    const props = propDrawers();
    let active = null;
    let tGlobal = 0;
    let camera = { zoom: 1, pan: 0 };

    function applyCamera() {
        const z = camera.zoom;
        const pan = camera.pan;
        g.setTransform(z, 0, 0, z, (width / 2) * (1 - z) + pan, (height / 2) * (1 - z));
    }

    function screen() {
        g.setTransform(1, 0, 0, 1, 0, 0);
    }

    function requirePalette() {
        if (!active) {
            throw new Error('Call ctx.palette() and ctx.background() before drawing');
        }
        return active;
    }

    function assertPaletteObject(pal) {
        const known = Object.values(PALETTES).some((item) => item.skyTop === pal?.skyTop && item.silhouette === pal?.silhouette && item.glow === pal?.glow);
        if (!known) {
            throw new Error('That palette is not part of Cinematic Stick');
        }
        active = pal;
        return pal;
    }

    function tintColour(name) {
        const pal = requirePalette();
        if (!TINTS.includes(name)) {
            throw new Error('Unknown palette tint: ' + name);
        }
        return pal[name];
    }

    function pointsOf(input) {
        if (!Array.isArray(input) || input.length < 2) {
            throw new Error('A path needs at least two points');
        }
        return input.map((point) => {
            if (Array.isArray(point)) {
                return [point[0], point[1]];
            }
            return [point.x, point.y];
        });
    }

    function paintShape(shape, color) {
        if (Array.isArray(shape)) {
            shape.forEach((item) => paintShape(item, color));
            return;
        }
        g.fillStyle = color;
        if (shape.kind === 'poly') {
            g.beginPath();
            shape.points.forEach((point, index) => (index ? g.lineTo(point[0], point[1]) : g.moveTo(point[0], point[1])));
            g.closePath();
            g.fill();
        } else if (shape.kind === 'rects') {
            for (const [x, y, w, h] of shape.rects) {
                g.fillRect(x, y, w, h);
            }
        } else if (shape.kind === 'circles') {
            for (const [x, y, r] of shape.circles) {
                g.beginPath();
                g.arc(x, y, r, 0, Math.PI * 2);
                g.fill();
            }
        } else {
            throw new Error('Unknown scenery shape');
        }
    }

    const ctx = {
        palette(name) {
            if (!PALETTES[name]) {
                throw new Error('Unknown palette: ' + name + '. Known: ' + PALETTE_NAMES.join(', '));
            }
            active = PALETTES[name];
            return active;
        },
        background(pal, kind) {
            assertPaletteObject(pal);
            if (!['exterior', 'interior', 'abstract'].includes(kind)) {
                throw new Error("Unknown background kind: " + kind + ". Use exterior, interior, or abstract");
            }
            applyCamera();
            const gradient = g.createLinearGradient(0, 0, 0, height);
            if (kind === 'interior') {
                gradient.addColorStop(0, pal.mid);
                gradient.addColorStop(0.62, pal.near);
                gradient.addColorStop(0.78, pal.ground);
                gradient.addColorStop(1, pal.ground);
            } else if (kind === 'abstract') {
                gradient.addColorStop(0, pal.skyTop);
                gradient.addColorStop(1, pal.skyBottom);
            } else {
                gradient.addColorStop(0, pal.skyTop);
                gradient.addColorStop(0.46, pal.skyBottom);
                gradient.addColorStop(0.62, pal.far);
                gradient.addColorStop(0.8, pal.ground);
                gradient.addColorStop(1, pal.ground);
            }
            g.fillStyle = gradient;
            g.fillRect(-width, -height, width * 3, height * 3);
        },
        layers(pal, items) {
            assertPaletteObject(pal);
            if (!Array.isArray(items)) {
                throw new Error('layers() expects an array');
            }
            applyCamera();
            for (const item of items) {
                const depth = item.depth ?? 0.5;
                const color = depth < 0.35 ? pal.far : depth < 0.7 ? pal.mid : pal.near;
                paintShape(item.shapes, color);
            }
        },
        hills(seed, layer = 'mid') {
            const rnd = mulberry32(hashSeed(String(seed) + ':' + layer));
            const base = layer === 'far' ? height * 0.6 : layer === 'mid' ? height * 0.72 : height * 0.82;
            const amp = layer === 'far' ? height * 0.08 : layer === 'mid' ? height * 0.12 : height * 0.07;
            const steps = 10;
            const points = [];
            for (let i = 0; i <= steps; i++) {
                points.push([(width * i) / steps, base - Math.pow(rnd(), 1.2) * amp - rnd() * amp * 0.3]);
            }
            points.push([width, height + 40], [0, height + 40]);
            return { kind: 'poly', points };
        },
        skyline(seed) {
            const rnd = mulberry32(hashSeed('skyline:' + seed));
            const rects = [];
            let x = -20;
            while (x < width + 20) {
                const w = 70 + rnd() * 150;
                const h = 90 + rnd() * 320;
                const baseline = height * 0.78;
                rects.push([x, baseline - h, w + 2, h + height]);
                if (rnd() > 0.55) {
                    rects.push([x + w * 0.2, baseline - h - 30 - rnd() * 40, 8, 40]);
                }
                x += w * 0.92;
            }
            return { kind: 'rects', rects };
        },
        treeline(seed) {
            const rnd = mulberry32(hashSeed('trees:' + seed));
            const circles = [];
            const rects = [];
            let x = 20;
            while (x < width) {
                const r = 28 + rnd() * 36;
                const ground = height * 0.8;
                rects.push([x - 4, ground - 70, 8, 80]);
                circles.push([x, ground - 80, r]);
                circles.push([x - r * 0.6, ground - 60, r * 0.7]);
                x += r * 1.7 + 20;
            }
            return [{ kind: 'rects', rects }, { kind: 'circles', circles }];
        },
        shelves() {
            const rects = [];
            for (let row = 0; row < 4; row++) {
                const y = height * 0.28 + row * height * 0.12;
                rects.push([width * 0.08, y, width * 0.84, 10]);
                for (let col = 0; col < 8; col++) {
                    const h = 18 + ((row * 3 + col) % 5) * 8;
                    rects.push([width * 0.12 + col * (width * 0.09), y - h, 36, h]);
                }
            }
            return { kind: 'rects', rects };
        },
        figure(key, opts = {}) {
            const spec = characters[key];
            if (!spec) {
                throw new Error('Undeclared character: ' + key);
            }
            if (spec.species) {
                throw new Error(key + ' is a ' + spec.species + ' — draw them with ctx.animal()');
            }
            const pal = requirePalette();
            const facing = opts.facing === 'left' ? 'left' : 'right';
            const scale = opts.scale ?? 1;
            const heightPx = height * 0.62 * (spec.height ?? 0.62) * scale;
            let joints;
            if (typeof opts.pose === 'string') {
                joints = namedPose(opts.pose, tGlobal, opts.speed);
            } else if (opts.pose && typeof opts.pose === 'object') {
                joints = { ...STAND, ...opts.pose };
            } else {
                joints = { ...STAND };
            }
            applyCamera();
            drawHuman(g, spec, opts.x ?? width / 2, opts.y ?? height * 0.86, heightPx, facing, joints, pal.silhouette);
        },
        animal(key, opts = {}) {
            const spec = characters[key];
            if (!spec) {
                throw new Error('Undeclared character: ' + key);
            }
            if (!spec.species) {
                throw new Error(key + ' has no species — draw them with ctx.figure()');
            }
            const pal = requirePalette();
            if (opts.pose !== undefined && typeof opts.pose !== 'string') {
                throw new Error('Animal pose must be a name: ' + ANIMAL_POSES.join(', '));
            }
            const poseName = opts.pose ?? 'stand';
            const scale = opts.scale ?? 1;
            const heightPx = height * 0.145 * ((spec.height ?? 0.5) / 0.5) * scale;
            applyCamera();
            drawDog(g, spec, opts.x ?? width / 2, opts.y ?? height * 0.86, heightPx, opts.facing === 'left' ? 'left' : 'right', poseName, tGlobal, opts.speed ?? 1, pal.silhouette);
        },
        prop(name, opts = {}) {
            const draw = props[name];
            if (!draw) {
                throw new Error('Unknown prop: ' + name + '. Known: ' + PROP_NAMES.join(', '));
            }
            const pal = requirePalette();
            applyCamera();
            g.save();
            g.translate(opts.x ?? 0, opts.y ?? 0);
            const scale = opts.scale ?? 1;
            g.scale((opts.flip ? -1 : 1) * scale, scale);
            g.fillStyle = pal.silhouette;
            g.strokeStyle = pal.silhouette;
            g.lineJoin = 'round';
            g.lineCap = 'round';
            draw(g, pal);
            g.restore();
        },
        rect(x, y, w, h, tint) {
            applyCamera();
            g.fillStyle = tintColour(tint);
            g.fillRect(x, y, w, h);
        },
        circle(x, y, r, tint) {
            applyCamera();
            g.fillStyle = tintColour(tint);
            g.beginPath();
            g.arc(x, y, r, 0, Math.PI * 2);
            g.fill();
        },
        path(points, tint, closed = false) {
            const pts = pointsOf(points);
            applyCamera();
            g.strokeStyle = tintColour(tint);
            g.lineWidth = 4;
            g.beginPath();
            pts.forEach((point, index) => (index ? g.lineTo(point[0], point[1]) : g.moveTo(point[0], point[1])));
            if (closed) {
                g.closePath();
            }
            g.stroke();
        },
        polygon(points, tint) {
            const pts = pointsOf(points);
            applyCamera();
            g.fillStyle = tintColour(tint);
            g.beginPath();
            pts.forEach((point, index) => (index ? g.lineTo(point[0], point[1]) : g.moveTo(point[0], point[1])));
            g.closePath();
            g.fill();
        },
        line(x1, y1, x2, y2, tint, strokeWidth = 4) {
            applyCamera();
            g.strokeStyle = tintColour(tint);
            g.lineWidth = strokeWidth;
            g.beginPath();
            g.moveTo(x1, y1);
            g.lineTo(x2, y2);
            g.stroke();
        },
        glow(x, y, r, colour) {
            const pal = requirePalette();
            if (!Object.values(pal).includes(colour)) {
                throw new Error('Glow colour must be taken from the active palette');
            }
            applyCamera();
            const gradient = g.createRadialGradient(x, y, r * 0.08, x, y, r);
            gradient.addColorStop(0, colour);
            gradient.addColorStop(0.35, colour);
            gradient.addColorStop(1, 'rgba(0,0,0,0)');
            g.save();
            g.globalCompositeOperation = 'screen';
            g.fillStyle = gradient;
            g.beginPath();
            g.arc(x, y, r, 0, Math.PI * 2);
            g.fill();
            g.restore();
        },
        caption(text) {
            if (!text) {
                return;
            }
            screen();
            g.font = '600 42px "Segoe UI", sans-serif';
            const pad = 36;
            const label = String(text);
            const boxW = Math.min(g.measureText(label).width + 48, width * 0.6);
            g.fillStyle = 'rgba(8,6,4,0.72)';
            g.fillRect(pad, height - 150, boxW, 64);
            g.fillStyle = active?.glow || '#f4efe6';
            g.fillRect(pad, height - 150, 6, 64);
            g.fillStyle = '#f4efe6';
            g.fillText(label, pad + 24, height - 108);
            applyCamera();
        },
        overlay(text) {
            if (!text) {
                return;
            }
            screen();
            g.font = '500 28px "Segoe UI", sans-serif';
            g.fillStyle = '#f4efe6';
            g.textAlign = 'center';
            if ('letterSpacing' in g) {
                g.letterSpacing = '0.42em';
            }
            g.fillText(String(text).toUpperCase(), width / 2, 92);
            g.textAlign = 'left';
            if ('letterSpacing' in g) {
                g.letterSpacing = '0px';
            }
            applyCamera();
        },
        vignette(strength = 0.4) {
            const amount = clamp(strength, 0, 1);
            screen();
            const gradient = g.createRadialGradient(width / 2, height / 2, height * 0.3, width / 2, height / 2, height * 0.78);
            gradient.addColorStop(0, 'rgba(0,0,0,0)');
            gradient.addColorStop(1, `rgba(0,0,0,${0.35 + amount * 0.55})`);
            g.fillStyle = gradient;
            g.fillRect(0, 0, width, height);
            applyCamera();
        },
        camera(opts = {}) {
            const move = opts.move || 'hold';
            if (!['push_in', 'pan', 'hold'].includes(move)) {
                throw new Error("Unknown camera move: " + move);
            }
            const dur = opts.dur ?? 1;
            let u = dur <= 0 ? 1 : (tGlobal - (opts.start ?? 0)) / dur;
            u = smoothstep(u);
            if (move === 'push_in') {
                const from = opts.from ?? 1;
                const to = opts.to ?? 1.06;
                camera = { zoom: from + (to - from) * u, pan: 0 };
            } else if (move === 'pan') {
                const from = opts.from ?? 0;
                const to = opts.to ?? 80;
                camera = { zoom: opts.zoom ?? 1, pan: from + (to - from) * u };
            } else {
                camera = { zoom: opts.zoom ?? 1, pan: opts.pan ?? 0 };
            }
            applyCamera();
        },
        rand(seed) {
            return mulberry32(hashSeed(seed))();
        },
        walkCycle,
        sway,
        bob,
        gestureArm,
        pose,
    };

    for (const entry of API_CATALOG) {
        if (typeof ctx[entry.name] !== 'function') {
            throw new Error('Component API is missing ' + entry.name);
        }
    }

    function paintError(message) {
        screen();
        g.fillStyle = '#1a0c10';
        g.fillRect(0, 0, width, height);
        g.fillStyle = '#e15b64';
        g.fillRect(0, 0, 12, height);
        g.font = '700 54px "Segoe UI", sans-serif';
        g.fillStyle = '#ffb4b8';
        g.fillText('SCENE ERROR', 72, 160);
        g.font = '32px "Segoe UI", sans-serif';
        g.fillStyle = '#f4efe6';
        wrapText(g, message, 72, 230, width - 140, 44);
    }

    function render(scene, t) {
        tGlobal = Number(t) || 0;
        camera = { zoom: 1, pan: 0 };
        active = null;
        screen();
        g.clearRect(0, 0, width, height);
        g.fillStyle = '#ff00aa';
        g.fillRect(0, 0, width, height);
        try {
            const draw = compileDraw(scene.code);
            draw(ctx, tGlobal);
            return { ok: true, error: null };
        } catch (error) {
            paintError(error.message);
            return { ok: false, error: error.message };
        }
    }

    function stats() {
        const data = g.getImageData(0, 0, width, height).data;
        const step = 4 * 20;
        let sum = 0;
        let sum2 = 0;
        let dark = 0;
        let n = 0;
        for (let i = 0; i < data.length; i += step) {
            const luma = 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
            sum += luma;
            sum2 += luma * luma;
            n += 1;
            if (luma < 32) {
                dark += 1;
            }
        }
        const mean = sum / n;
        const variance = sum2 / n - mean * mean;
        return {
            mean,
            std: Math.sqrt(Math.max(0, variance)),
            silhouetteShare: dark / n,
        };
    }

    return { render, stats, paintError };
}

globalThis.StickReel = {
    createStage,
    LIBRARY_VERSION,
    API_CATALOG,
    PALETTE_NAMES,
    PROP_NAMES,
    POSE_NAMES,
    ANIMAL_POSES,
};

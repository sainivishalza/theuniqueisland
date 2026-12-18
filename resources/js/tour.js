// 360 photo tour. Loaded only when a visitor presses "Explore in 360" (see app.js), so it adds nothing to normal page loads.
import { Viewer } from '@photo-sphere-viewer/core';
import { MarkersPlugin } from '@photo-sphere-viewer/markers-plugin';
import { VirtualTourPlugin } from '@photo-sphere-viewer/virtual-tour-plugin';
import { GyroscopePlugin } from '@photo-sphere-viewer/gyroscope-plugin';
import '@photo-sphere-viewer/core/index.css';
import '@photo-sphere-viewer/markers-plugin/index.css';
import '@photo-sphere-viewer/virtual-tour-plugin/index.css';

let viewer = null;
let opener = null;
let drift = 0;

function hasWebGl() {
    try {
        const canvas = document.createElement('canvas');
        return Boolean(canvas.getContext('webgl2') || canvas.getContext('webgl'));
    } catch {
        return false;
    }
}

function close() {
    const overlay = document.getElementById('tour-overlay');
    cancelAnimationFrame(drift);
    viewer?.destroy(); // frees the GPU textures
    viewer = null;
    overlay.hidden = true;
    document.documentElement.classList.remove('overflow-hidden');
    document.removeEventListener('keydown', onKey);
    opener?.focus();
}

function onKey(event) {
    if (event.key === 'Escape' && !document.fullscreenElement) close();
    if (event.key !== 'Tab') return;
    // Keep keyboard focus inside the dialog.
    const items = [...document.querySelectorAll('#tour-overlay button, #tour-overlay [tabindex="0"]')].filter((el) => el.offsetParent);
    const edge = event.shiftKey ? items[0] : items.at(-1);
    if (document.activeElement === edge) {
        event.preventDefault();
        (event.shiftKey ? items.at(-1) : items[0]).focus();
    }
}

/** The view turns slowly until the visitor takes over. */
function startDrift() {
    const step = () => {
        const { yaw, pitch } = viewer.getPosition();
        viewer.rotate({ yaw: yaw + 0.0009, pitch });
        drift = requestAnimationFrame(step);
    };
    drift = requestAnimationFrame(step);
}

function mark(data, id) {
    document.getElementById('tour-title').textContent = data.panoramas.find((p) => String(p.id) === id)?.label ?? '';
    document.querySelectorAll('#tour-scenes [data-scene-id]').forEach((b) => b.setAttribute('aria-current', String(b.dataset.sceneId === id)));
}

/** Builds the scene list from the page's own data: arrows only point at photos that exist. */
function nodesFrom(panoramas) {
    return panoramas.map((p) => ({
        id: String(p.id),
        panorama: p.url,
        thumbnail: p.preview ?? undefined,
        name: p.label,
        caption: p.label,
        links: p.hotspots.map((h) => ({ nodeId: String(h.target), name: h.label || undefined, position: { yaw: `${h.yaw}deg`, pitch: `${h.pitch}deg` } })),
    }));
}

export function openTour(trigger) {
    const overlay = document.getElementById('tour-overlay');
    const data = JSON.parse(document.getElementById('tour-data').textContent);

    if (!hasWebGl()) {
        document.getElementById('tour-fallback').hidden = false; // the normal photos stay on the page
        return;
    }

    opener = trigger;
    overlay.hidden = false;
    document.documentElement.classList.add('overflow-hidden');
    document.addEventListener('keydown', onKey);
    document.getElementById('tour-close').onclick = close;
    document.getElementById('tour-close').focus();

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const first = data.panoramas.find((p) => String(p.id) === trigger.dataset.start) ?? data.panoramas[0];

    viewer = new Viewer({
        container: document.getElementById('tour-viewer'),
        navbar: ['zoom', 'gyroscope', 'fullscreen'],
        defaultYaw: `${first.yaw}deg`,
        defaultPitch: `${first.pitch}deg`,
        touchmoveTwoFingers: false,
        plugins: [
            MarkersPlugin,
            GyroscopePlugin,
            [VirtualTourPlugin, {
                positionMode: 'manual',
                renderMode: '2d',
                startNodeId: String(first.id),
                nodes: nodesFrom(data.panoramas),
                transitionOptions: { effect: reduceMotion ? 'none' : 'fade', rotation: !reduceMotion, showLoader: true },
            }],
        ],
    });

    // Each photo opens looking the way its owner chose.
    const tour = viewer.getPlugin(VirtualTourPlugin);
    const hint = document.getElementById('tour-hint');
    hint.style.opacity = '1';
    mark(data, String(first.id));

    const takeOver = () => {
        cancelAnimationFrame(drift);
        hint.style.opacity = '0';
    };
    ['pointerdown', 'wheel', 'keydown'].forEach((type) => document.getElementById('tour-viewer').addEventListener(type, takeOver, { once: true, passive: true }));
    viewer.addEventListener('ready', () => {
        if (!reduceMotion) startDrift();
        setTimeout(() => { hint.style.opacity = '0'; }, 5000);
    }, { once: true });

    document.querySelectorAll('#tour-scenes [data-scene-id]').forEach((button) => {
        button.onclick = () => { takeOver(); tour.setCurrentNode(button.dataset.sceneId); };
    });

    tour.addEventListener('node-changed', ({ node }) => {
        mark(data, node.id);
        const own = data.panoramas.find((p) => String(p.id) === node.id);
        if (own && !reduceMotion) viewer.rotate({ yaw: `${own.yaw}deg`, pitch: `${own.pitch}deg` });
    });
}

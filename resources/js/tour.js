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
    viewer?.destroy(); // frees the GPU textures
    viewer = null;
    overlay.hidden = true;
    document.documentElement.classList.remove('overflow-hidden');
    document.removeEventListener('keydown', onKey);
    opener?.focus();
}

function onKey(event) {
    if (event.key === 'Escape' && !document.fullscreenElement) close();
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
        navbar: ['zoom', 'move', 'caption', 'nodesList', 'gyroscope', 'fullscreen'],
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
    tour.addEventListener('node-changed', ({ node }) => {
        const own = data.panoramas.find((p) => String(p.id) === node.id);
        if (own && !reduceMotion) viewer.rotate({ yaw: `${own.yaw}deg`, pitch: `${own.pitch}deg` });
    });
}

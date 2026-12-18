// 3D model viewer with AR. Loaded only when someone presses "View the 3D scan" (see app.js).
import '@google/model-viewer';

export function openModel() {
    const stage = document.getElementById('model-stage');

    if (!stage.dataset.ready) {
        const viewer = document.createElement('model-viewer');
        const attrs = {
            src: stage.dataset.src, alt: stage.dataset.alt, poster: stage.dataset.poster || null,
            'camera-controls': '', 'touch-action': 'pan-y', ar: '', 'ar-modes': 'webxr scene-viewer quick-look', 'shadow-intensity': '1', 'interaction-prompt': 'auto',
        };
        Object.entries(attrs).forEach(([k, v]) => v !== null && viewer.setAttribute(k, v));
        viewer.className = 'block h-[60vh] w-full rounded-2xl bg-sand';

        const ar = document.createElement('button');
        ar.slot = 'ar-button';
        ar.type = 'button';
        ar.className = 'btn-primary absolute bottom-3 right-3';
        ar.textContent = stage.dataset.ar;
        viewer.append(ar);

        JSON.parse(stage.dataset.labels || '[]').forEach((label, i) => {
            const pin = document.createElement('button');
            pin.type = 'button';
            pin.slot = `hotspot-${i}`;
            pin.dataset.position = label.position;
            pin.className = 'rounded-full bg-navy px-3 py-1 text-xs font-semibold text-white shadow';
            pin.textContent = label.text;
            viewer.append(pin);
        });

        // On the host's page a click on the model fills in the spot for a new label.
        const spot = document.querySelector('input[data-model-spot]');
        if (spot) {
            viewer.addEventListener('click', (event) => {
                const hit = viewer.positionAndNormalFromPoint(event.clientX, event.clientY);
                if (hit) spot.value = [hit.position.x, hit.position.y, hit.position.z].map((n) => n.toFixed(3)).join(' ');
            });
        }

        stage.append(viewer);
        stage.dataset.ready = '1';
    }

    stage.hidden = false;
    stage.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
}

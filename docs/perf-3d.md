# Performance of the 3D features

Measured 2026-12-30 with Lighthouse 12, mobile emulation (simulated slow 4G, 4x CPU), headless Chrome, production-style config cache, local PHP with a compression proxy standing in for the host's gzip. Demo island with 3 360 scenes and a 3D model. Same method as `docs/perf.md`.

| Page | Perf | A11y | Best practices | SEO | FCP | LCP | TBT | CLS | Transfer |
|---|---|---|---|---|---|---|---|---|---|
| Home | **97** | 100 | 100 | 100 | 1.8 s | 2.1 s | 100 ms | 0 | 176 KiB |
| Island page (with tour and model buttons) | **98** | 100 | 100 | 100 | 1.8 s | 2.1 s | 60 ms | 0 | 169 KiB |
| Island Story | **94** | 100 | 100 | 100 | 2.1 s | 2.3 s | 130 ms | 0.001 | 242 KiB |

Targets: normal pages >= 90 (met), story >= 75 (met), non-3D pages unchanged (the home page was 99 in Phase 5, 97 now: within run-to-run variation, the main script is the same size plus two tiny click handlers).

## Lazy files (gzip)
| File | Loaded when | Size |
|---|---|---|
| `story` script + styles | only on `/island/{slug}/story` | 51 KB (budget 300 KB) |
| `tour` (360 viewer) | the visitor presses "Explore in 360" | 181 KB |
| `model` (3D viewer) | the visitor presses "View the 3D scan" | 224 KB |

## Tested
- Phone 375 wide: story (hero name fits, scenes, counters, 360 scene, legal, editorial), 360 viewer (open, arrow to next scene, Esc closes, focus returns, scroll unlocked, GPU memory freed), 3D model loads, satellite and fly-to.
- Tablet 768 and desktop 1920: story hero and loader.
- WebGL disabled: the 360 button shows a note, nothing opens, the page keeps working.

## Not tested
- A real phone (gyroscope and AR need one), slow 3G, reduced motion and data saver in a live browser (the code path skips all motion and the page is server-rendered complete; covered by reading, not by a run).
- Real photographs: only generated demo artwork was used. A 4096 px panorama weighs about 1 to 3 MB; the viewer is loaded only on demand.
- On the real host (Hostinger), after deploy.

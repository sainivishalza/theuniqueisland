# 3D / immersive viewing: how it works and how to add a tour

Branch `feature/3d`. All 3D code is lazy: normal pages download nothing extra. Every view is labelled honestly on the island page.

## What visitors get
| Label | Needs | Where |
|---|---|---|
| **360 photo tour** | 1 to 8 equirectangular 360 photos | "Explore in 360" on the island page and in the story. Arrows between photos, gyroscope on phones, fullscreen, Esc to close. |
| **Drone video** | a video link: `.mp4`/`.webm` (plays quietly while on screen) or YouTube/Vimeo (click to play) | Video section and the story |
| **Real 3D scan** | a `.glb` file AND the owner chose "Real 3D scan (I scanned the real island)" | "View the 3D scan", AR button on phones that support it |
| **Illustrated 3D** | the owner chose it, or a `.glb` that is not attested as a real scan | always explained as artwork, never as a photo |

A label appears only when the material exists. Without WebGL the 360 button shows a note and the normal photos stay; with reduced motion or data saver the story is a plain stack of sections.

Also: satellite layer with a "Fly to the island" button on the map, distances next to the map, a "Virtual tour available" filter (website and API `tour=1`), card badges (360, Video, 3D model), the cinematic **Island Story** page at `/island/{slug}/story`, and a `tour` object in the island API.

## How to add a tour (admin)
Admin, Islands, edit an island, tab **3D / Tour**: main view, "Show the Island Story page", up to 8 360 photos (2:1, at least 2000 px wide, at most 12 MB; checked on upload), the arrows between photos (save the photos first, then choose where each arrow leads: left/right -180 to 180, up/down -90 to 90), the 3D scan (.glb, at most 25 MB, checked by content) and the order, on/off and captions of the story scenes. The video link is on the **Media** tab.

## How hosts add a tour
Host dashboard, island row, **3D / Tour**. Same controls, with a phone how-to for shooting a 360 photo. Only the island's owner (or an admin) can change it.

## Story scenes
Hero, approach (drone video or a second photo), 360 scenes, analysis (numbers and price per hectare against similar listings, never an appraisal), ownership and legal (always shown, with the scam warning), editorial panels, call to action. A scene is built only when the island has material for it; owners can switch scenes off, reorder them and set captions.

## Not included, on purpose
- **Three.js depth plane in the story hero.** The story uses GSAP scroll-linked layers instead: far smaller, no WebGL needed, and it works on every phone. Add it later only if wanted.
- **Gaussian-splat viewer.** Only `.glb` models are supported.

## Files
`app/Support/Tour.php`, `StoryScenes.php`; `app/Actions/Tours/AddPanorama.php`; `app/Rules/EquirectangularImage.php`, `GlbFile.php`; `app/Http/Controllers/Host/TourController.php`, `Web/StoryController.php`; `resources/js/tour.js`, `model.js`, `story.js` (each a separate lazy file); views `islands/story*`, `host/tour.blade.php`; `php artisan tours:demo` (local only) adds three generated demo scenes and a demo model to a demo island.

## Changelog (feature/3d)
- Data: `tour_mode`, `story_enabled`, `story_scenes` on islands; `island_panoramas` table; `model` media collection.
- Admin and host tour screens; API `tour` object; `tour=1` filter.
- 360 viewer (Photo Sphere Viewer, lazy), 3D viewer with AR (model-viewer, lazy), satellite layer and fly-to, lazy drone video.
- Island Story page, sitemap entries, honest-label rules, translations for the new text (drafts, need a native-speaker review).
- New packages: `@photo-sphere-viewer/*` (4), `@google/model-viewer`, `gsap`, `lenis`.

# Design system

How the look of the public site is built, so it can change in one place and stay accessible. The code lives in
`resources/css/app.css` (tokens and component classes) and `resources/views/components/` (Blade components).

## Three layers of tokens

| Layer | What it is | Where | Rule |
|---|---|---|---|
| **Primitive** | Raw values: the four brand colours, the feedback colours, fonts, easing | `:root` in `app.css` (`--c-navy`, `--c-teal`, `--c-sand`, `--c-gold`, `--c-danger`) | Brand colours are **overwritten at runtime** from Admin → Site settings (the layout injects `--c-*`). Never hard-code their hex values anywhere else. |
| **Semantic** | A meaning, not a colour | `@theme inline` in `app.css` (`teal-ink`, `gold-ink`, `success`, `success-surface`, `danger`, `danger-surface`) | Templates use these: `text-danger`, `bg-success-surface`. Never `text-red-700` or `bg-green-50`. |
| **Component** | A ready-made piece | `@layer components` (`.btn-primary`, `.btn-gold`, `.btn-ghost`, `.card`, `.badge`, `.field`, `.alert`, `.alert-success`, `.alert-error`, `.gold-rule`, `.skeleton`) | Use the class instead of repeating a string of utilities. If the same 5+ utilities appear 3 times, make a component class. |

Because every brand colour is a CSS variable, the admin can re-theme the site and every token (including the darkened text variants,
which are derived with `color-mix`) follows. There is no second copy of the palette to keep in sync.

## Why there are "ink" colours

The raw brand teal (`#1AA6B7`) and gold (`#C9A24B`) fail WCAG AA contrast (4.5:1) as text or button fill on white and sand.
`teal-ink` and `gold-ink` are the same hues darkened with `color-mix(... black)` so they pass:

* Use **`text-teal-ink`**, **`bg-teal-ink`** (buttons with white text) and **`text-gold-ink`** on light backgrounds.
* Use the raw **`teal`**, **`gold`** for decoration (rules, badges with navy text, focus rings) and on the navy background.
* `tests/Feature/DesignSystemTest.php` and `HardeningTest.php` recompute these ratios, so a palette change that breaks contrast fails the tests.

## Rules for templates

1. **Colours:** only brand tokens (`navy`, `teal`, `sand`, `gold`, `*-ink`) and semantic tokens (`success*`, `danger*`). No raw Tailwind colour scales (`red-500`, `gray-200`) and no hex values in Blade views. (The standalone error pages in `errors/brand.blade.php` are the one exception: they must render with no CSS build.)
2. **Form controls:** `class="field"`. It adds width, radius and border colour on top of the base input styling (padding, focus ring, placeholder colour) defined in the `base` layer.
3. **Messages:** `class="alert alert-success"` or `class="alert alert-error"`, always with `role="status"` / visible text. Never colour alone.
4. **Buttons:** `.btn-primary` (main action), `.btn-gold` (promotion), `.btn-ghost` (secondary). Minimum height 44 px is built in. Use the `<x-button>` component for links styled as buttons.
5. **Focus:** never remove outlines. The global `:focus-visible` ring (gold with a navy edge) works on light and dark backgrounds.
6. **Motion:** use the `--ease-out` token and AOS defaults; everything must stop under `prefers-reduced-motion` (the base layer already forces this).
7. **Type:** `Playfair Display` for headings (`font-display`, applied to `h1`-`h3` automatically), `Inter` for everything else. Both are self-hosted.
8. **Spacing and radius:** Tailwind's scale only. Cards and fields use `rounded-2xl` / `rounded-xl`, buttons and badges are pills.

## Adding to the system

* **A new colour:** add a primitive to `:root` only if it is a brand colour the admin should control (then also add the field in `ManageSite` and the layout's `<style>` line). Otherwise add a semantic token in `@theme inline` that points at an existing primitive.
* **A new component class:** add it under `@layer components`, use it in at least two places, and list it in the table above.
* After any CSS or view change run `npm run build` and commit `public/build` (the deploy script refuses uncommitted changes, and CI fails if the committed build is stale).

## Dark mode (not built)

The site is light only; the original brief called dark mode optional. The structure is ready for it: because templates use semantic names
(`text-danger`, `bg-success-surface`) and brand tokens, a dark theme means defining the same semantic tokens under `.dark { ... }` or
`@media (prefers-color-scheme: dark)` and swapping `bg-white` / `text-navy` for semantic `surface` / `text` tokens, which do not exist yet.
Doing that properly is a project of its own (see backlog) and needs a visual check of every page.

## Known gaps

* `bg-white`, `text-navy` and `text-navy/70` are used directly in many places; they should become semantic `surface`, `text`, `text-muted` tokens before dark mode.
* The admin panel (Filament) has its own theme; only the primary colour is aligned with the brand teal. The public design system does not apply there.
* Component classes are documented here by hand; there is no living style guide page.

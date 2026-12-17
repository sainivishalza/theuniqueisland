<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** Files under resources/views, as [relative path => contents with \r removed]. */
function viewFiles(): array
{
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->getExtension() === 'php') {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(resource_path('views')) + 1));
            $out[$relative] = str_replace("\r", '', file_get_contents($file->getPathname()));
        }
    }

    return $out;
}

function css(): string
{
    return str_replace("\r", '', file_get_contents(resource_path('css/app.css')));
}

function luminance(array $rgb): float
{
    [$r, $g, $b] = array_map(fn ($c) => ($c /= 255) <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $rgb);

    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
}

function contrast(array $a, array $b): float
{
    return (max(luminance($a), luminance($b)) + 0.05) / (min(luminance($a), luminance($b)) + 0.05);
}

function rgb(string $hex): array
{
    return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
}

it('defines the three token layers in the stylesheet', function () {
    $css = css();

    foreach (['--c-navy', '--c-teal', '--c-sand', '--c-gold', '--c-danger', '--c-danger-surface'] as $primitive) {
        expect($css)->toContain($primitive.':');
    }
    foreach (['--color-success', '--color-success-surface', '--color-danger', '--color-danger-surface', '--color-teal-ink', '--color-gold-ink'] as $semantic) {
        expect($css)->toContain($semantic.':');
    }
    foreach (['.field', '.alert', '.alert-success', '.alert-error', '.btn-primary', '.btn-gold', '.btn-ghost', '.card', '.badge'] as $component) {
        expect($css)->toContain($component.' {');
    }
});

it('keeps raw colours out of templates: no hex values and no raw Tailwind colour scales', function () {
    foreach (viewFiles() as $path => $html) {
        if ($path === 'errors/brand.blade.php' || str_starts_with($path, 'admin/') || str_starts_with($path, 'embed/')) {
            continue; // standalone error page and embeddable card (both must work without the site's CSS, the card inside other people's websites), and the Filament modal
        }

        expect(preg_match('/#[0-9A-Fa-f]{6}\b/', $html))->toBe(0, "{$path} contains a hex colour: use a token");
        expect(preg_match('/\b(?:bg|text|border|ring|fill|stroke)-(?:red|green|blue|gray|grey|slate|zinc|neutral|stone|yellow|amber|orange|emerald|indigo|purple|pink)-\d{2,3}\b/', $html))->toBe(0, "{$path} uses a raw colour scale: use a semantic token");
    }
});

it('uses the component classes instead of repeating their utilities', function () {
    foreach (viewFiles() as $path => $html) {
        expect($html)->not->toContain('w-full rounded-xl border-navy/20', "{$path} repeats the .field style")
            ->not->toContain('rounded-xl bg-danger-surface p-3', "{$path} repeats the .alert-error style")
            ->not->toContain('rounded-xl bg-red-50', "{$path} repeats the .alert-error style");
    }
});

it('renders form fields and messages with the component classes', function () {
    $page = $this->from('/login')->followingRedirects()->post('/login', ['email' => 'nobody@example.test', 'password' => 'wrong-password']); // real validation error

    $page->assertOk()->assertSee('alert alert-error', false)->assertSee('do not match our records')->assertSee('class="field"', false);
    $this->get('/register')->assertSee('class="field"', false);
});

it('keeps feedback colours accessible on their surfaces and on white', function () {
    $danger = rgb('#B42318');
    $dangerSurface = rgb('#FEF3F2');
    $white = [255, 255, 255];
    $tealInk = array_map(fn ($v) => $v * 0.68, rgb('#1AA6B7'));
    $successSurface = array_map(fn ($c) => $c * 0.1 + 255 * 0.9, rgb('#1AA6B7')); // color-mix(teal 10%, white)

    expect(contrast($danger, $dangerSurface))->toBeGreaterThanOrEqual(4.5)
        ->and(contrast($danger, $white))->toBeGreaterThanOrEqual(4.5)
        ->and(contrast($white, $danger))->toBeGreaterThanOrEqual(4.5) // white text on a danger banner
        ->and(contrast($tealInk, $successSurface))->toBeGreaterThanOrEqual(4.5);
});

it('documents the system and every component class listed there exists', function () {
    $doc = str_replace("\r", '', file_get_contents(base_path('docs/design-system.md')));

    foreach (['Primitive', 'Semantic', 'Component', 'teal-ink', 'Dark mode (not built)', 'Known gaps'] as $heading) {
        expect($doc)->toContain($heading);
    }
    foreach (['.btn-primary', '.btn-gold', '.btn-ghost', '.card', '.badge', '.field', '.alert', '.alert-success', '.alert-error'] as $class) {
        expect($doc)->toContain($class)->and(css())->toContain($class.' {');
    }
});
